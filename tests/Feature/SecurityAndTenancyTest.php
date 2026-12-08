<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\ChartOfAccount;
use App\Models\College;
use App\Models\Course;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Exam;
use App\Models\ExamRegistration;
use App\Models\FeePayment;
use App\Models\LmsAssignment;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\CollegeErpSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityAndTenancyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CollegeErpSeeder::class);
    }

    public function test_role_based_login_redirects_for_accountant_and_librarian(): void
    {
        $this->post('/login', [
            'email' => 'accountant@campus.uptoware.com',
            'password' => 'password',
        ])->assertRedirect('/fees');
        $this->get('/fees')->assertStatus(200);
        $this->post('/logout');

        $this->post('/login', [
            'email' => 'librarian@campus.uptoware.com',
            'password' => 'password',
        ])->assertRedirect('/library');
        $this->get('/library')->assertStatus(200);
        $this->post('/logout');

        $this->post('/login', [
            'email' => 'superadmin@uptoware.com',
            'password' => 'password',
        ])->assertRedirect('/dashboard');
    }

    public function test_strict_tenant_isolation_between_two_institutions(): void
    {
        $college2 = College::where('code', 'UCPS')->firstOrFail();
        $instAdminRole = Role::where('slug', 'institution_admin')->firstOrFail();

        $adminCollege2 = User::create([
            'name' => 'College 2 Admin',
            'email' => 'admin2@campus.uptoware.com',
            'password' => Hash::make('password'),
            'role_id' => $instAdminRole->id,
            'campus_id' => $college2->campus_id,
            'college_id' => $college2->id,
            'status' => 'Active',
        ]);

        $studentFromCollege1 = Student::firstOrFail();
        $paymentFromCollege1 = FeePayment::firstOrFail();
        $certFromCollege1 = Certificate::firstOrFail();

        $this->actingAs($adminCollege2);

        // TenantScope blocks reading or route-model-binding records from College 1
        $this->get("/students/{$studentFromCollege1->id}")->assertStatus(404);
        $this->get("/students/{$studentFromCollege1->id}/id-card")->assertStatus(404);
        $this->get("/fees/payments/{$paymentFromCollege1->id}/receipt")->assertStatus(404);
        $this->get("/certificates/{$certFromCollege1->id}/print")->assertStatus(404);
    }

    public function test_idor_protection_on_printable_documents_and_no_get_writes_on_admit_card(): void
    {
        $college1 = College::where('code', 'UCIT')->firstOrFail();
        $studentRole = Role::where('slug', 'student')->firstOrFail();
        $parentRole = Role::where('slug', 'parent')->firstOrFail();

        $otherStudentUser = User::create([
            'name' => 'Other Student',
            'email' => 'other.student@campus.uptoware.com',
            'password' => Hash::make('password'),
            'role_id' => $studentRole->id,
            'campus_id' => $college1->campus_id,
            'college_id' => $college1->id,
            'status' => 'Active',
        ]);

        $unlinkedParentUser = User::create([
            'name' => 'Unlinked Parent',
            'email' => 'unlinked.parent@campus.uptoware.com',
            'password' => Hash::make('password'),
            'role_id' => $parentRole->id,
            'campus_id' => $college1->campus_id,
            'college_id' => $college1->id,
            'status' => 'Active',
        ]);

        $targetStudent = Student::where('email', 'student@campus.uptoware.com')->firstOrFail();
        $otherStudent = Student::where('email', '!=', 'student@campus.uptoware.com')->firstOrFail();
        $payment = FeePayment::where('student_id', $targetStudent->id)->firstOrFail();
        $cert = Certificate::where('student_id', $targetStudent->id)->firstOrFail();
        $exam = Exam::firstOrFail();

        // Owner student can view their own documents
        $ownStudentUser = User::where('email', 'student@campus.uptoware.com')->firstOrFail();
        $this->actingAs($ownStudentUser);
        $this->get("/students/{$targetStudent->id}/id-card")->assertStatus(200);
        $this->get("/students/{$targetStudent->id}/marksheet")->assertStatus(200);
        $this->get("/fees/payments/{$payment->id}/receipt")->assertStatus(200);
        $this->get("/certificates/{$cert->id}/print")->assertStatus(200);

        // Other student gets 403
        $this->actingAs($otherStudentUser);
        $this->get("/students/{$targetStudent->id}/id-card")->assertStatus(403);
        $this->get("/students/{$targetStudent->id}/marksheet")->assertStatus(403);
        $this->get("/exams/{$exam->id}/admit-card/{$targetStudent->id}")->assertStatus(403);
        $this->get("/fees/payments/{$payment->id}/receipt")->assertStatus(403);
        $this->get("/certificates/{$cert->id}/print")->assertStatus(403);

        // Unlinked parent gets 403
        $this->actingAs($unlinkedParentUser);
        $this->get("/students/{$targetStudent->id}/id-card")->assertStatus(403);
        $this->get("/fees/payments/{$payment->id}/receipt")->assertStatus(403);

        // Ensure GET admitCard does not write an ExamRegistration when missing
        $admin = User::where('email', 'admin@campus.uptoware.com')->firstOrFail();
        ExamRegistration::where('exam_id', $exam->id)->where('student_id', $otherStudent->id)->delete();
        $this->actingAs($admin);
        $this->get("/exams/{$exam->id}/admit-card/{$otherStudent->id}")->assertStatus(404);
        $this->assertDatabaseMissing('exam_registrations', [
            'exam_id' => $exam->id,
            'student_id' => $otherStudent->id,
        ]);
    }

    public function test_non_teaching_staff_cannot_get_super_admin_role(): void
    {
        $instAdmin = User::where('email', 'admin@campus.uptoware.com')->firstOrFail();
        $dept = Department::firstOrFail();

        $this->actingAs($instAdmin);

        // Auto-role for Non-Teaching defaults to 'staff', never 'super_admin'
        $this->post('/hr/employees', [
            'college_id' => $instAdmin->college_id,
            'department_id' => $dept->id,
            'full_name' => 'Non Teaching Clerk',
            'email' => 'clerk@campus.uptoware.com',
            'phone' => '9876511111',
            'employee_type' => 'Non-Teaching',
            'designation' => 'Office Clerk',
            'experience_years' => 2,
            'joining_date' => now()->toDateString(),
            'basic_salary' => 25000,
        ])->assertRedirect();

        $clerkUser = User::where('email', 'clerk@campus.uptoware.com')->firstOrFail();
        $this->assertSame('staff', $clerkUser->role->slug);
        $this->assertTrue($clerkUser->must_change_password);

        // Institution admin attempting to assign super_admin is rejected with 403
        $this->post('/hr/employees', [
            'college_id' => $instAdmin->college_id,
            'department_id' => $dept->id,
            'full_name' => 'Escalation Attempt',
            'email' => 'escalate@campus.uptoware.com',
            'phone' => '9876522222',
            'employee_type' => 'Non-Teaching',
            'role' => 'super_admin',
            'designation' => 'Admin',
            'experience_years' => 1,
            'joining_date' => now()->toDateString(),
            'basic_salary' => 30000,
        ])->assertStatus(403);
    }

    public function test_double_entry_voucher_updates_balances_by_account_type(): void
    {
        $accountant = User::where('email', 'accountant@campus.uptoware.com')->firstOrFail();
        $this->actingAs($accountant);

        $collegeId = $accountant->college_id;
        $cashAsset = ChartOfAccount::create([
            'college_id' => $collegeId,
            'code' => 'TEST-1001',
            'name' => 'Test Cash',
            'account_type' => 'Asset',
            'balance' => 10000,
        ]);
        $tuitionIncome = ChartOfAccount::create([
            'college_id' => $collegeId,
            'code' => 'TEST-4001',
            'name' => 'Test Income',
            'account_type' => 'Income',
            'balance' => 5000,
        ]);

        // Receipt: Debit Cash (Asset +2500), Credit Tuition Income (Income +2500)
        $this->post('/finance/vouchers', [
            'voucher_type' => 'Receipt',
            'voucher_date' => now()->toDateString(),
            'debit_account_id' => $cashAsset->id,
            'credit_account_id' => $tuitionIncome->id,
            'amount' => 2500,
            'narration' => 'Fee receipt entry',
        ])->assertRedirect();

        $this->assertEquals(12500, (float) $cashAsset->fresh()->balance);
        $this->assertEquals(7500, (float) $tuitionIncome->fresh()->balance);

        // Payment: Debit Expense (+1000), Credit Cash Asset (-1000)
        $expense = ChartOfAccount::create([
            'college_id' => $collegeId,
            'code' => 'TEST-5001',
            'name' => 'Test Expense',
            'account_type' => 'Expense',
            'balance' => 2000,
        ]);

        $this->post('/finance/vouchers', [
            'voucher_type' => 'Payment',
            'voucher_date' => now()->toDateString(),
            'debit_account_id' => $expense->id,
            'credit_account_id' => $cashAsset->id,
            'amount' => 1000,
            'narration' => 'Utility bill payment',
        ])->assertRedirect();

        $this->assertEquals(3000, (float) $expense->fresh()->balance);
        $this->assertEquals(11500, (float) $cashAsset->fresh()->balance);
    }

    public function test_portal_post_idor_and_private_upload_and_subscription_lock(): void
    {
        Storage::fake('local');

        $studentUser = User::where('email', 'student@campus.uptoware.com')->firstOrFail();
        $ownStudent = Student::where('user_id', $studentUser->id)->firstOrFail();
        $otherStudent = Student::where('id', '!=', $ownStudent->id)->firstOrFail();
        $assignment = LmsAssignment::firstOrFail();

        // POST IDOR: even if attacker passes another student_id, submission belongs to authenticated student
        $this->actingAs($studentUser);
        $this->post('/portal/student/submit-assignment', [
            'lms_assignment_id' => $assignment->id,
            'student_id' => $otherStudent->id,
            'submission_url' => 'https://example.com/my-work',
        ])->assertRedirect();

        $this->assertDatabaseHas('lms_submissions', [
            'lms_assignment_id' => $assignment->id,
            'student_id' => $ownStudent->id,
            'submission_url' => 'https://example.com/my-work',
        ]);

        // Private file upload on local disk
        $instAdmin = User::where('email', 'admin@campus.uptoware.com')->firstOrFail();
        $this->actingAs($instAdmin);
        $file = UploadedFile::fake()->create('bonafide.pdf', 100, 'application/pdf');
        $this->post("/students/{$ownStudent->id}/documents", [
            'document_type' => 'Bonafide',
            'document_file' => $file,
        ])->assertRedirect();

        $doc = $ownStudent->documents()->latest()->firstOrFail();
        Storage::disk('local')->assertExists($doc->file_path);

        // Subscription soft-lock blocks institution user, allows Platform Super Admin
        $college = College::findOrFail($instAdmin->college_id);
        $college->update(['subscription_status' => 'Suspended']);

        $this->actingAs($instAdmin);
        $this->get('/dashboard')->assertRedirect('/subscription-expired');

        $platformAdmin = User::where('email', 'superadmin@uptoware.com')->firstOrFail();
        $this->actingAs($platformAdmin);
        $this->get('/settings')->assertStatus(200);
    }

    public function test_public_slug_admission_stores_only_aadhaar_last4_and_pure_php_backup_works(): void
    {
        $college = College::where('slug', 'demo-college')->firstOrFail();
        $course = Course::firstOrFail();

        $this->post("/apply/{$college->slug}", [
            'course_id' => $course->id,
            'full_name' => 'Public Applicant',
            'email' => 'public.applicant@example.com',
            'phone' => '9876543219',
            'gender' => 'Female',
            'category' => 'General',
            'aadhaar_last4' => '6789',
            'aadhaar_consent' => '1',
            'class_12_percentage' => 91.5,
        ])->assertRedirect();

        $this->assertDatabaseHas('admission_applications', [
            'email' => 'public.applicant@example.com',
            'college_id' => $college->id,
            'aadhaar_last4' => '6789',
            'aadhaar_consent' => 1,
        ]);

        $platformAdmin = User::where('email', 'superadmin@uptoware.com')->firstOrFail();
        $this->actingAs($platformAdmin);
        $backupResp = $this->get('/settings/backup');
        $backupResp->assertStatus(200);
    }
}
