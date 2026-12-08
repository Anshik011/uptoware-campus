<?php

namespace App\Http\Controllers;

use App\Models\Alumnus;
use App\Models\AuditLog;
use App\Models\ClassSection;
use App\Models\Course;
use App\Models\Employee;
use App\Models\PtmSchedule;
use App\Models\SchoolHomework;
use App\Models\Student;
use App\Models\Subject;
use App\Services\IntegrationService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SchoolController extends Controller
{
    public function promotionIndex(Request $request): View
    {
        $courses = Course::all();
        $sections = ClassSection::with('course')->get();
        $sourceCourseId = $request->input('source_course_id', $courses->first()?->id);
        $students = $sourceCourseId
            ? Student::with(['course', 'classSection', 'examMarks'])
                ->where('course_id', $sourceCourseId)
                ->where('status', 'Active')
                ->get()
            : collect();

        return view('school.promotion', compact('courses', 'sections', 'students', 'sourceCourseId'));
    }

    public function promoteStudents(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'student_ids' => 'required|array|min:1',
            'student_ids.*' => 'exists:students,id',
            'action_type' => 'required|in:promote,graduate',
            'target_course_id' => 'required_if:action_type,promote|nullable|exists:courses,id',
            'target_section_id' => 'nullable|exists:class_sections,id',
        ]);

        $count = DB::transaction(function () use ($data): int {
            $students = Student::whereIn('id', $data['student_ids'])->get();

            foreach ($students as $student) {
                if ($data['action_type'] === 'graduate') {
                    $student->update(['status' => 'Passed Out']);
                    Alumnus::firstOrCreate(
                        ['student_id' => $student->id],
                        [
                            'college_id' => $student->college_id,
                            'full_name' => $student->full_name,
                            'email' => $student->email,
                            'phone' => $student->phone,
                            'graduation_year' => (int) date('Y'),
                            'course_id' => $student->course_id,
                        ]
                    );
                } else {
                    $student->update([
                        'course_id' => $data['target_course_id'],
                        'class_section_id' => $data['target_section_id'] ?? null,
                        'current_semester' => $student->current_semester + 1,
                    ]);
                }
            }

            AuditLog::create([
                'user_id' => Auth::id(),
                'college_id' => app(TenantContext::class)->getCollegeId(),
                'action' => $data['action_type'] === 'graduate' ? 'BULK_GRADUATION' : 'BULK_PROMOTION',
                'module' => 'Promotion',
                'description' => "Processed {$students->count()} student(s) via {$data['action_type']}.",
                'ip_address' => request()->ip(),
            ]);

            return $students->count();
        });

        return back()->with('success', "Successfully processed {$count} student(s).");
    }

    public function homeworkIndex(): View
    {
        $homeworks = SchoolHomework::with(['classSection.course', 'subject', 'faculty'])
            ->latest('homework_date')
            ->paginate(25)
            ->withQueryString();
        $sections = ClassSection::with('course')->get();
        $subjects = Subject::all();
        $faculty = Employee::where('status', 'Active')->get();

        return view('school.homework', compact('homeworks', 'sections', 'subjects', 'faculty'));
    }

    public function storeHomework(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'class_section_id' => 'required|exists:class_sections,id',
            'subject_id' => 'nullable|exists:subjects,id',
            'faculty_id' => 'nullable|exists:employees,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'homework_date' => 'required|date',
            'due_date' => 'nullable|date|after_or_equal:homework_date',
        ]);

        SchoolHomework::create($data);

        return back()->with('success', 'Daily homework posted to School Diary.');
    }

    public function ptmIndex(): View
    {
        $ptms = PtmSchedule::with('classSection.course')
            ->latest('meeting_date')
            ->paginate(25)
            ->withQueryString();
        $sections = ClassSection::with('course')->get();

        return view('school.ptm', compact('ptms', 'sections'));
    }

    public function storePtm(Request $request, IntegrationService $integrations): RedirectResponse
    {
        $data = $request->validate([
            'class_section_id' => 'nullable|exists:class_sections,id',
            'title' => 'required|string|max:255',
            'meeting_date' => 'required|date',
            'start_time' => 'required|string|max:10',
            'end_time' => 'required|string|max:10',
            'venue' => 'required|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $ptm = PtmSchedule::create($data);

        $students = Student::with('guardians')
            ->where('status', 'Active')
            ->when($data['class_section_id'] ?? null, fn ($q, $secId) => $q->where('class_section_id', $secId))
            ->take(20)
            ->get();

        foreach ($students as $stu) {
            $guardian = $stu->guardians->first();
            if ($guardian && $guardian->email) {
                $integrations->sendNotification(
                    $stu->college_id,
                    $guardian->name,
                    $guardian->email,
                    'Email',
                    "PTM Scheduled: {$ptm->title}",
                    "Dear {$guardian->name}, a Parent-Teacher Meeting ({$ptm->title}) is scheduled on {$ptm->meeting_date} ({$ptm->start_time} - {$ptm->end_time}) at {$ptm->venue}."
                );
            }
        }

        return back()->with('success', 'PTM scheduled and parent notifications dispatched.');
    }
}
