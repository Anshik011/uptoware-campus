<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('colleges', function (Blueprint $table) {
            $table->string('board_or_affiliation', 100)->nullable()->after('university_affiliation');
            $table->string('grading_scheme', 30)->default('cbcs_10')->after('board_or_affiliation');
            $table->json('module_toggles')->nullable()->after('grading_scheme');
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->unsignedBigInteger('department_id')->nullable()->change();
            $table->string('level', 40)->default('Undergraduate')->change();
        });

        Schema::table('students', function (Blueprint $table) {
            $table->unsignedBigInteger('department_id')->nullable()->change();
        });

        Schema::table('fee_structures', function (Blueprint $table) {
            $table->string('billing_cycle', 20)->default('Semester')->after('category');
        });

        Schema::table('exams', function (Blueprint $table) {
            $table->string('exam_type', 40)->default('End-Semester')->change();
        });

        Schema::table('admission_applications', function (Blueprint $table) {
            $table->string('previous_school_name')->nullable()->after('previous_qualification');
            $table->string('tc_number', 60)->nullable()->after('previous_school_name');
            $table->string('birth_certificate_path')->nullable()->after('signature_path');
        });

        Schema::create('school_homeworks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->foreignId('class_section_id')->constrained('class_sections')->cascadeOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
            $table->foreignId('faculty_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('homework_date');
            $table->date('due_date')->nullable();
            $table->timestamps();
        });

        Schema::create('ptm_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->foreignId('class_section_id')->nullable()->constrained('class_sections')->nullOnDelete();
            $table->string('title');
            $table->date('meeting_date');
            $table->string('start_time', 10);
            $table->string('end_time', 10);
            $table->string('venue')->default('Main Hall / Classroom');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('student_report_remarks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('discipline_grade', 10)->nullable();
            $table->string('sports_grade', 10)->nullable();
            $table->string('art_grade', 10)->nullable();
            $table->string('teacher_remarks')->nullable();
            $table->timestamps();
            $table->unique(['exam_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_report_remarks');
        Schema::dropIfExists('ptm_schedules');
        Schema::dropIfExists('school_homeworks');

        Schema::table('admission_applications', function (Blueprint $table) {
            $table->dropColumn(['previous_school_name', 'tc_number', 'birth_certificate_path']);
        });

        Schema::table('fee_structures', function (Blueprint $table) {
            $table->dropColumn('billing_cycle');
        });

        Schema::table('colleges', function (Blueprint $table) {
            $table->dropColumn(['board_or_affiliation', 'grading_scheme', 'module_toggles']);
        });
    }
};
