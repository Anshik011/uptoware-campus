<?php

namespace Tests\Feature;

use App\Models\College;
use App\Models\Course;
use App\Models\Exam;
use App\Models\FeeStructure;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Services\GradingEngine;
use Database\Seeders\CollegeErpSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase3SchoolModeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CollegeErpSeeder::class);
    }

    public function test_college_vs_school_dynamic_labels_and_sidebar_module_hiding(): void
    {
        // College Admin sees higher-ed modules, not school-only modules
        $collegeAdmin = User::where('email', 'admin@campus.uptoware.com')->firstOrFail();
        $this->actingAs($collegeAdmin);
        $this->get('/dashboard')
            ->assertStatus(200)
            ->assertSee('Courses &amp; Curriculum', false)
            ->assertSee('Placement &amp; Career', false)
            ->assertSee('NAAC/NIRF &amp; Research', false)
            ->assertDontSee('Daily Homework / Diary')
            ->assertDontSee('Bulk Class Promotion');

        // School Admin sees K-12 modules & labels, not college-only modules
        $schoolAdmin = User::where('email', 'school.admin@campus.uptoware.com')->firstOrFail();
        $this->actingAs($schoolAdmin);
        $this->get('/dashboard')
            ->assertStatus(200)
            ->assertSee('Classes &amp; Curriculum', false)
            ->assertSee('Daily Homework / Diary')
            ->assertSee('PTM Scheduler')
            ->assertSee('Bulk Class Promotion')
            ->assertDontSee('Placement &amp; Career')
            ->assertDontSee('NAAC/NIRF &amp; Research');
    }

    public function test_pluggable_grading_engine_and_dual_pdf_report_card(): void
    {
        $engine = app(GradingEngine::class);

        $this->assertSame(['O', 10.0, 'Pass'], $engine->evaluate('cbcs_10', 92));
        $this->assertSame(['A1', 10.0, 'Pass'], $engine->evaluate('cbse_9', 94));
        $this->assertSame(['E', 0.0, 'Fail'], $engine->evaluate('cbse_9', 28));
        $this->assertSame(['Distinction', 10.0, 'Pass'], $engine->evaluate('percentage', 78));

        // School admin enters marks -> graded using cbse_9
        $schoolAdmin = User::where('email', 'school.admin@campus.uptoware.com')->firstOrFail();
        $this->actingAs($schoolAdmin);

        $schoolStudent = Student::where('email', 'school.student@campus.uptoware.com')->firstOrFail();
        $exam = Exam::where('college_id', $schoolAdmin->college_id)->firstOrFail();
        $subject = Subject::where('college_id', $schoolAdmin->college_id)->firstOrFail();

        $this->post('/exams/marks', [
            'exam_id' => $exam->id,
            'subject_id' => $subject->id,
            'student_id' => $schoolStudent->id,
            'internal_marks' => 18,
            'external_marks' => 66,
            'discipline_grade' => 'A',
            'sports_grade' => 'A',
            'teacher_remarks' => 'Excellent conduct',
        ])->assertRedirect();

        $this->assertDatabaseHas('exam_marks', [
            'exam_id' => $exam->id,
            'student_id' => $schoolStudent->id,
            'grade' => 'A2', // 84% -> A2 under cbse_9
        ]);

        // School Report Card PDF
        $this->get("/students/{$schoolStudent->id}/marksheet/pdf")
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_bulk_fee_generation_and_bulk_class_promotion_and_school_isolation(): void
    {
        $schoolAdmin = User::where('email', 'school.admin@campus.uptoware.com')->firstOrFail();
        $this->actingAs($schoolAdmin);

        $structure = FeeStructure::where('college_id', $schoolAdmin->college_id)->firstOrFail();
        $schoolStudent = Student::where('email', 'school.student@campus.uptoware.com')->firstOrFail();

        $this->post('/fees/bulk-generate', [
            'fee_structure_id' => $structure->id,
            'due_date' => now()->addDays(10)->toDateString(),
            'sibling_discount_pct' => 10,
        ])->assertRedirect();

        $this->assertDatabaseHas('student_fee_accounts', [
            'student_id' => $schoolStudent->id,
            'fee_structure_id' => $structure->id,
            'concession_amount' => 500.00, // 10% of 5000
            'balance_amount' => 4500.00,
        ]);

        // Bulk Class Promotion from Class 10 to Class 11
        $class11 = Course::where('code', 'CLS-11')->firstOrFail();
        $this->post('/school/promotion', [
            'action_type' => 'promote',
            'target_course_id' => $class11->id,
            'student_ids' => [$schoolStudent->id],
        ])->assertRedirect();

        $this->assertEquals($class11->id, $schoolStudent->fresh()->course_id);

        // Tenant isolation: school admin cannot access demo-college student
        $collegeStudent = \App\Models\Scopes\TenantScope::class;
        $collegeAdmin = User::where('email', 'admin@campus.uptoware.com')->firstOrFail();
        $demoCollegeStudent = Student::withoutGlobalScope($collegeStudent)
            ->where('college_id', $collegeAdmin->college_id)
            ->firstOrFail();

        $this->get("/students/{$demoCollegeStudent->id}")->assertStatus(404);
    }

    public function test_dynamic_public_admission_form_for_demo_school(): void
    {
        $school = College::where('slug', 'demo-school')->firstOrFail();

        $this->get("/apply/{$school->slug}")
            ->assertStatus(200)
            ->assertSee($school->name)
            ->assertSee('Previous School Name')
            ->assertDontSee('Class 12 Board');
    }

    public function test_demo_credentials_panel_is_env_gated_on_login_page(): void
    {
        config(['app.demo_mode' => false]);
        $this->get('/login')
            ->assertStatus(200)
            ->assertDontSee('demo-accounts-panel')
            ->assertDontSee('superadmin@uptoware.com')
            ->assertDontSee('fillDemoAccount');

        config(['app.demo_mode' => true]);
        $this->get('/login')
            ->assertStatus(200)
            ->assertSee('demo-accounts-panel')
            ->assertSee('superadmin@uptoware.com')
            ->assertSee('school.teacher@campus.uptoware.com')
            ->assertSee('school.parent@campus.uptoware.com')
            ->assertSee('fillDemoAccount');
    }
}
