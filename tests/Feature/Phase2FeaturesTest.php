<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\College;
use App\Models\Course;
use App\Models\Exam;
use App\Models\FeePayment;
use App\Models\InstitutionIntegration;
use App\Models\Payroll;
use App\Models\Role;
use App\Models\Student;
use App\Models\StudentFeeAccount;
use App\Models\User;
use Database\Seeders\CollegeErpSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Phase2FeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CollegeErpSeeder::class);
    }

    public function test_public_admission_and_certificate_verification_work_without_login(): void
    {
        $college = College::where('slug', 'demo-college')->firstOrFail();
        $course = Course::firstOrFail();

        // Public GET /apply/{slug}
        $this->get("/apply/{$college->slug}")
            ->assertStatus(200)
            ->assertSee($college->name);

        // Honeypot blocks spam
        $this->post("/apply/{$college->slug}", [
            'course_id' => $course->id,
            'full_name' => 'Bot Applicant',
            'email' => 'bot@example.com',
            'phone' => '9876543210',
            'gender' => 'Male',
            'category' => 'General',
            'website' => 'http://spam.example.com',
        ])->assertStatus(422);

        // Valid public POST /apply/{slug}
        $this->post("/apply/{$college->slug}", [
            'course_id' => $course->id,
            'full_name' => 'Public Phase2 Applicant',
            'email' => 'phase2.pub@example.com',
            'phone' => '9876543299',
            'gender' => 'Female',
            'category' => 'General',
            'aadhaar_last4' => '1234',
            'class_12_percentage' => 92.0,
        ])->assertRedirect();

        // Public track application
        $this->get("/track-application/{$college->slug}?application_no=APP-2026-1001")
            ->assertStatus(200)
            ->assertSee('APP-2026-1001');

        // Public certificate QR verification without login
        $cert = Certificate::firstOrFail();
        $this->get("/verify-certificate/{$cert->verification_token}")
            ->assertStatus(200)
            ->assertSee($cert->certificate_no)
            ->assertSee($college->name)
            ->assertDontSee($cert->student->phone)
            ->assertDontSee($cert->student->email);
    }

    public function test_server_generated_pdfs_return_pdf_and_enforce_ownership(): void
    {
        $studentUser = User::where('email', 'student@campus.uptoware.com')->firstOrFail();
        $ownStudent = Student::where('user_id', $studentUser->id)->firstOrFail();
        $payment = FeePayment::where('student_id', $ownStudent->id)->firstOrFail();
        $cert = Certificate::where('student_id', $ownStudent->id)->firstOrFail();
        $exam = Exam::firstOrFail();
        $payroll = Payroll::firstOrFail();

        $this->actingAs($studentUser);
        $this->get("/students/{$ownStudent->id}/id-card/pdf")
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/pdf');
        $this->get("/students/{$ownStudent->id}/marksheet/pdf")
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/pdf');
        $this->get("/exams/{$exam->id}/admit-card/{$ownStudent->id}/pdf")
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/pdf');
        $this->get("/fees/payments/{$payment->id}/receipt/pdf")
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/pdf');
        $this->get("/certificates/{$cert->id}/pdf")
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/pdf');

        // Another student gets 403 on PDFs
        $studentRole = Role::where('slug', 'student')->firstOrFail();
        $otherStudentUser = User::create([
            'name' => 'Other Student',
            'email' => 'other.pdf@campus.uptoware.com',
            'password' => Hash::make('password'),
            'role_id' => $studentRole->id,
            'campus_id' => $ownStudent->college->campus_id,
            'college_id' => $ownStudent->college_id,
            'status' => 'Active',
        ]);
        $this->actingAs($otherStudentUser);
        $this->get("/fees/payments/{$payment->id}/receipt/pdf")->assertStatus(403);
        $this->get("/certificates/{$cert->id}/pdf")->assertStatus(403);

        // Payslip PDF for admin
        $admin = User::where('email', 'admin@campus.uptoware.com')->firstOrFail();
        $this->actingAs($admin);
        $this->get("/payroll/{$payroll->id}/payslip/pdf")
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_encrypted_integrations_and_idempotent_razorpay_webhook(): void
    {
        $admin = User::where('email', 'admin@campus.uptoware.com')->firstOrFail();
        $college = College::findOrFail($admin->college_id);
        $this->actingAs($admin);

        $this->post('/settings/integrations', [
            'razorpay_enabled' => '1',
            'razorpay_key_id' => 'rzp_test_12345',
            'razorpay_key_secret' => 'super_secret_key_abc',
            'razorpay_webhook_secret' => 'whsec_test_secret',
            'smtp_enabled' => '1',
            'smtp_host' => 'smtp.example.com',
            'smtp_port' => 587,
            'smtp_username' => 'mailer@example.com',
            'smtp_password' => 'smtp_pass_xyz',
            'smtp_encryption' => 'tls',
            'smtp_from_name' => 'Uptoware Test',
            'smtp_from_email' => 'noreply@example.com',
        ])->assertRedirect();

        $integration = InstitutionIntegration::where('college_id', $college->id)->firstOrFail();
        $this->assertNotEquals('super_secret_key_abc', $integration->razorpay_key_secret_encrypted);
        $this->assertSame('super_secret_key_abc', Crypt::decryptString($integration->razorpay_key_secret_encrypted));
        $this->assertSame('whsec_test_secret', $integration->getRazorpayWebhookSecret());

        // Masked in settings UI
        $this->get('/settings')
            ->assertStatus(200)
            ->assertDontSee('super_secret_key_abc')
            ->assertDontSee('whsec_test_secret')
            ->assertDontSee('smtp_pass_xyz');

        // Razorpay Webhook: invalid signature rejected
        $account = StudentFeeAccount::where('balance_amount', '>', 0)->firstOrFail();
        $initialBalance = (float) $account->balance_amount;

        $payload = json_encode([
            'event' => 'payment.captured',
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id' => 'pay_test_999001',
                        'amount' => 300000, // Rs 3,000.00
                        'notes' => [
                            'student_fee_account_id' => $account->id,
                        ],
                    ],
                ],
            ],
        ]);

        $this->call('POST', "/webhooks/razorpay/{$college->slug}", [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => 'invalid_sig',
        ], $payload)->assertStatus(400);

        // Valid signature processes payment
        $validSig = hash_hmac('sha256', $payload, 'whsec_test_secret');
        $this->call('POST', "/webhooks/razorpay/{$college->slug}", [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => $validSig,
        ], $payload)->assertStatus(200)->assertJson(['status' => 'processed']);

        $this->assertEquals($initialBalance - 3000, (float) $account->fresh()->balance_amount);

        // Duplicate webhook is idempotent
        $this->call('POST', "/webhooks/razorpay/{$college->slug}", [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => $validSig,
        ], $payload)->assertStatus(200)->assertJson(['status' => 'already_processed']);

        $this->assertEquals($initialBalance - 3000, (float) $account->fresh()->balance_amount);
    }

    public function test_ca_tally_csv_exports_and_safe_crud_deletion_guards(): void
    {
        $accountant = User::where('email', 'accountant@campus.uptoware.com')->firstOrFail();
        $this->actingAs($accountant);

        $this->get('/fees/export-register?month=' . now()->month . '&year=' . now()->year)
            ->assertStatus(200);
        $this->get('/finance/export-register?month=' . now()->month . '&year=' . now()->year)
            ->assertStatus(200);
        $this->get('/payroll/export-register?month=' . now()->month . '&year=' . now()->year)
            ->assertStatus(200);

        // Safe delete blocks deleting course linked to students
        $admin = User::where('email', 'admin@campus.uptoware.com')->firstOrFail();
        $this->actingAs($admin);
        $course = Course::firstOrFail();
        $this->delete("/academics/courses/{$course->id}")
            ->assertSessionHasErrors('delete');
        $this->assertDatabaseHas('courses', ['id' => $course->id]);
    }
}
