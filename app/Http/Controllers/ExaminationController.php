<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\Course;
use App\Models\Employee;
use App\Models\Exam;
use App\Models\ExamMark;
use App\Models\ExamRegistration;
use App\Models\ExamSchedule;
use App\Models\Student;
use App\Models\StudentReportRemark;
use App\Models\Subject;
use App\Services\GradingEngine;
use App\Services\PdfService;
use App\Support\TenantContext;
use App\Support\Terminology;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExaminationController extends Controller
{
    public function index(Request $request): View
    {
        $exams = Exam::with(['course', 'academicSession', 'schedules.subject', 'schedules.invigilator'])
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%' . $request->search . '%'))
            ->latest()
            ->paginate(25, ['*'], 'exams_page')
            ->withQueryString();
        $courses = Course::all();
        $sessions = AcademicSession::all();
        $subjects = Subject::all();
        $faculty = Employee::where('employee_type', 'Faculty')->get();
        $students = Student::with('course')->where('status', 'Active')->get();
        $marks = ExamMark::with(['exam', 'subject', 'student'])
            ->latest()
            ->paginate(25, ['*'], 'marks_page')
            ->withQueryString();

        return view('exams.index', compact('exams', 'courses', 'sessions', 'subjects', 'faculty', 'students', 'marks'));
    }

    public function storeExam(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'exam_type' => 'required|in:Internal,Mid-Semester,End-Semester,Practical,Supplementary,Backlog,Unit Test,Term 1,Half-Yearly,Term 2,Annual,Pre-Board',
            'academic_session_id' => 'required|exists:academic_sessions,id',
            'course_id' => 'required|exists:courses,id',
            'semester' => 'required|integer|min:1|max:12',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);
        Exam::create($data);

        return back()->with('success', 'Examination created.');
    }

    public function storeSchedule(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'exam_id' => 'required|exists:exams,id',
            'subject_id' => 'required|exists:subjects,id',
            'exam_date' => 'required|date',
            'start_time' => 'required',
            'end_time' => 'required|after:start_time',
            'room_no' => 'required|string|max:30',
            'invigilator_id' => 'nullable|exists:employees,id',
            'max_marks' => 'required|integer|min:10|max:200',
            'passing_marks' => 'required|integer|min:5|max:100',
            'question_paper_code' => 'nullable|string|max:40',
        ]);
        ExamSchedule::create($data);

        return back()->with('success', 'Exam schedule & invigilator assigned.');
    }

    public function storeMark(Request $request, GradingEngine $grading): RedirectResponse
    {
        $data = $request->validate([
            'exam_id' => 'required|exists:exams,id',
            'subject_id' => 'required|exists:subjects,id',
            'student_id' => 'required|exists:students,id',
            'internal_marks' => 'required|numeric|min:0|max:50',
            'external_marks' => 'required|numeric|min:0|max:100',
            'discipline_grade' => 'nullable|string|max:10',
            'sports_grade' => 'nullable|string|max:10',
            'art_grade' => 'nullable|string|max:10',
            'teacher_remarks' => 'nullable|string|max:255',
        ]);

        $subject = Subject::findOrFail($data['subject_id']);
        $total = $data['internal_marks'] + $data['external_marks'];
        $maxTotal = max(1, ($subject->max_internal_marks ?? 30) + ($subject->max_external_marks ?? 70));
        $percentage = min(100, round(($total / $maxTotal) * 100, 2));

        $college = app(TenantContext::class)->getCollege();
        $scheme = $college?->grading_scheme ?? ($college?->isSchool() ? 'cbse_9' : 'cbcs_10');

        [$grade, $gp, $status] = $grading->evaluate($scheme, $percentage);

        ExamMark::updateOrCreate(
            ['exam_id' => $data['exam_id'], 'subject_id' => $data['subject_id'], 'student_id' => $data['student_id']],
            [
                'internal_marks' => $data['internal_marks'],
                'external_marks' => $data['external_marks'],
                'total_marks' => $total,
                'grade' => $grade,
                'grade_point' => $gp,
                'credits' => $subject->credits,
                'result_status' => $status,
                'is_verified' => true,
            ]
        );

        if (! empty($data['discipline_grade']) || ! empty($data['sports_grade']) || ! empty($data['art_grade']) || ! empty($data['teacher_remarks'])) {
            StudentReportRemark::updateOrCreate(
                ['exam_id' => $data['exam_id'], 'student_id' => $data['student_id']],
                [
                    'discipline_grade' => $data['discipline_grade'] ?? null,
                    'sports_grade' => $data['sports_grade'] ?? null,
                    'art_grade' => $data['art_grade'] ?? null,
                    'teacher_remarks' => $data['teacher_remarks'] ?? null,
                ]
            );
        }

        return back()->with('success', "Marks saved ({$scheme})! Grade: {$grade} ({$status}).");
    }

    public function togglePublish(Exam $exam): RedirectResponse
    {
        $exam->update(['is_published' => ! $exam->is_published]);

        return back()->with('success', 'Result publication status updated.');
    }

    public function admitCard(Exam $exam, Student $student): View
    {
        $this->authorize('view', $student);
        $exam->load('schedules.subject', 'course');
        $registration = ExamRegistration::where('exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->first();

        abort_if(! $registration, 404, 'Admit card has not been issued for this student.');

        return view('exams.admit_card', compact('exam', 'student', 'registration'));
    }

    public function marksheet(Student $student): View
    {
        $this->authorize('view', $student);
        $student->load('course.department.college', 'examMarks.subject', 'examMarks.exam');
        $marks = $student->examMarks;
        $totalCredits = $marks->sum('credits');
        $weightedGp = $marks->sum(fn ($m) => $m->credits * $m->grade_point);
        $sgpa = $totalCredits > 0 ? round($weightedGp / $totalCredits, 2) : 0;

        return view('exams.marksheet', compact('student', 'marks', 'sgpa', 'totalCredits'));
    }

    public function admitCardPdf(Exam $exam, Student $student, PdfService $pdf)
    {
        $this->authorize('view', $student);
        $exam->load('schedules.subject', 'course');
        $registration = ExamRegistration::where('exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->first();

        abort_if(! $registration, 404, 'Admit card has not been issued for this student.');

        return $pdf->download('pdf.admit_card', compact('exam', 'student', 'registration'), "admit_card_{$student->unique_student_id}.pdf");
    }

    public function marksheetPdf(Student $student, PdfService $pdf, GradingEngine $grading)
    {
        $this->authorize('view', $student);
        $student->load('college', 'course.department.college', 'examMarks.subject', 'examMarks.exam', 'attendances');
        $marks = $student->examMarks;
        $totalCredits = $marks->sum('credits');
        $weightedGp = $marks->sum(fn ($m) => $m->credits * $m->grade_point);
        $sgpa = $totalCredits > 0 ? round($weightedGp / $totalCredits, 2) : 0;

        $totalMarks = $marks->sum('total_marks');
        $maxPossible = max(1, $marks->count() * 100);
        $overallPct = $marks->isNotEmpty() ? round(($totalMarks / $maxPossible) * 100, 2) : 0;

        $attTotal = $student->attendances->count();
        $attPresent = $student->attendances->whereIn('status', ['Present', 'Late'])->count();
        $attendancePct = $attTotal > 0 ? round(($attPresent / $attTotal) * 100, 1) : 100;

        $college = $student->college;
        $terms = Terminology::forCollege($college);
        $division = $grading->divisionLabel($overallPct);
        $coScholastic = StudentReportRemark::where('student_id', $student->id)->latest()->first();

        $filename = ($terms['is_school'] ? 'report_card_' : 'marksheet_') . $student->unique_student_id . '.pdf';

        return $pdf->download('pdf.marksheet', compact(
            'student',
            'marks',
            'sgpa',
            'totalCredits',
            'overallPct',
            'attendancePct',
            'college',
            'terms',
            'division',
            'coScholastic'
        ), $filename);
    }
}

