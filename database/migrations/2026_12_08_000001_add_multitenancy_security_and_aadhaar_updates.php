<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected array $tenantTables = [
        'academic_years',
        'financial_years',
        'academic_sessions',
        'system_settings',
        'audit_logs',
        'courses',
        'subjects',
        'academic_calendars',
        'admission_enquiries',
        'enquiry_followups',
        'admission_applications',
        'student_guardians',
        'student_documents',
        'employee_leaves',
        'employee_evaluations',
        'salary_structures',
        'payrolls',
        'class_sections',
        'subject_allocations',
        'timetable_slots',
        'student_attendances',
        'employee_attendances',
        'attendance_corrections',
        'exams',
        'exam_schedules',
        'exam_registrations',
        'exam_marks',
        'library_books',
        'library_issues',
        'fee_structures',
        'student_fee_accounts',
        'fee_payments',
        'chart_of_accounts',
        'financial_vouchers',
        'department_budgets',
        'fixed_assets',
        'vendors',
        'purchase_requisitions',
        'purchase_orders',
        'inventory_items',
        'hostels',
        'hostel_rooms',
        'hostel_allocations',
        'hostel_activities',
        'transport_vehicles',
        'transport_routes',
        'transport_allocations',
        'lms_materials',
        'lms_assignments',
        'lms_submissions',
        'lms_discussions',
        'placement_companies',
        'placement_drives',
        'placement_applications',
        'scholarships',
        'scholarship_applications',
        'certificates',
        'grievances',
        'disciplinary_records',
        'campus_events',
        'event_registrations',
        'alumni',
        'accreditation_records',
        'research_records',
        'announcements',
        'notification_logs',
    ];

    public function up(): void
    {
        Schema::table('colleges', function (Blueprint $table) {
            $table->string('slug', 100)->nullable()->unique()->after('code');
            $table->string('custom_domain', 255)->nullable()->unique()->after('slug');
            $table->string('institution_type', 20)->default('college')->after('custom_domain');
            $table->string('student_id_prefix', 10)->default('UC')->after('institution_type');
            $table->string('logo_path', 255)->nullable()->after('student_id_prefix');
            $table->string('subscription_status', 20)->default('Active')->after('is_active');
            $table->date('subscription_expires_at')->nullable()->after('subscription_status');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('must_change_password')->default(false)->after('status');
            $table->boolean('two_factor_enabled')->default(false)->after('must_change_password');
            $table->string('two_factor_code', 255)->nullable()->after('two_factor_enabled');
            $table->timestamp('two_factor_expires_at')->nullable()->after('two_factor_code');
        });

        Schema::table('admission_applications', function (Blueprint $table) {
            $table->string('aadhaar_last4', 4)->nullable()->after('category');
            $table->dropColumn('aadhaar_number');
        });

        Schema::table('system_settings', function (Blueprint $table) {
            $table->dropUnique(['key']);
        });

        foreach ($this->tenantTables as $tableName) {
            if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'college_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->foreignId('college_id')->nullable()->after('id')->constrained('colleges')->cascadeOnDelete();
                });
            }
        }

        Schema::table('system_settings', function (Blueprint $table) {
            $table->unique(['college_id', 'key']);
        });

        Schema::create('tenant_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->nullable()->constrained('colleges')->cascadeOnDelete();
            $table->string('sequence_key', 60);
            $table->integer('year');
            $table->unsignedBigInteger('last_value')->default(0);
            $table->timestamps();
            $table->unique(['college_id', 'sequence_key', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_sequences');

        Schema::table('system_settings', function (Blueprint $table) {
            $table->dropUnique(['college_id', 'key']);
        });

        foreach (array_reverse($this->tenantTables) as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'college_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropConstrainedForeignId('college_id');
                });
            }
        }

        Schema::table('system_settings', function (Blueprint $table) {
            $table->unique('key');
        });

        Schema::table('admission_applications', function (Blueprint $table) {
            $table->string('aadhaar_number', 12)->nullable()->after('category');
            $table->dropColumn('aadhaar_last4');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'must_change_password',
                'two_factor_enabled',
                'two_factor_code',
                'two_factor_expires_at',
            ]);
        });

        Schema::table('colleges', function (Blueprint $table) {
            $table->dropColumn([
                'slug',
                'custom_domain',
                'institution_type',
                'student_id_prefix',
                'logo_path',
                'subscription_status',
                'subscription_expires_at',
            ]);
        });
    }
};
