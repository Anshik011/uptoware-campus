<?php

namespace App\Http\Controllers;

use App\Models\ClassSection;
use App\Models\College;
use App\Models\Course;
use App\Models\Department;
use App\Models\Role;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\StudentGuardian;
use App\Models\User;
use App\Services\PdfService;
use App\Support\SequenceGenerator;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentController extends Controller
{
    public function index(Request $request): View
    {
        $query = Student::with(['course', 'department', 'classSection', 'guardians'])->latest();
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(fn ($q) => $q->where('full_name', 'like', "%{$s}%")
                ->orWhere('unique_student_id', 'like', "%{$s}%")
                ->orWhere('admission_number', 'like', "%{$s}%"));
        }
        if ($request->filled('course_id')) {
            $query->where('course_id', $request->course_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $students = $query->paginate(25)->withQueryString();
        $courses = Course::all();
        $departments = Department::all();
        $colleges = Auth::user()->isPlatformAdmin()
            ? College::all()
            : College::where('id', Auth::user()->college_id)->get();
        $sections = ClassSection::with('course')->get();

        return view('students.index', compact('students', 'courses', 'departments', 'colleges', 'sections'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'college_id' => 'required|exists:colleges,id',
            'department_id' => 'nullable|exists:departments,id',
            'course_id' => 'required|exists:courses,id',
            'current_semester' => 'required|integer|min:1|max:10',
            'class_section_id' => 'nullable|exists:class_sections,id',
            'full_name' => 'required|string|max:255',
            'email' => 'required|email|unique:students,email',
            'phone' => 'required|string|max:20',
            'dob' => 'nullable|date',
            'gender' => 'required|in:Male,Female,Other',
            'category' => 'required|in:General,OBC,SC,ST,EWS',
            'blood_group' => 'nullable|string|max:10',
            'permanent_address' => 'nullable|string',
            'emergency_contact_name' => 'nullable|string|max:255',
            'emergency_contact_phone' => 'nullable|string|max:20',
            'guardian_name' => 'nullable|string|max:255',
            'guardian_phone' => 'nullable|string|max:20',
        ]);

        $actor = Auth::user();
        $collegeId = $actor->isPlatformAdmin()
            ? (int) $data['college_id']
            : (int) ($actor->college_id ?? app(TenantContext::class)->getCollegeId());

        $college = College::findOrFail($collegeId);
        $prefix = strtoupper($college->student_id_prefix ?: 'UC');
        $studentRole = Role::where('slug', 'student')->first();
        $tempPassword = null;

        $student = DB::transaction(function () use ($data, $collegeId, $prefix, $studentRole, &$tempPassword): Student {
            $user = User::where('email', $data['email'])->first();
            if (! $user) {
                $tempPassword = Str::password(12);
                $user = User::create([
                    'name' => $data['full_name'],
                    'email' => $data['email'],
                    'password' => Hash::make($tempPassword),
                    'role_id' => $studentRole?->id,
                    'college_id' => $collegeId,
                    'phone' => $data['phone'],
                    'status' => 'Active',
                    'must_change_password' => true,
                ]);
            }

            $seq = SequenceGenerator::next('student_id', $collegeId);
            $padded3 = str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
            $padded4 = str_pad((string) $seq, 4, '0', STR_PAD_LEFT);

            $student = Student::create([
                'user_id' => $user->id,
                'college_id' => $collegeId,
                'department_id' => $data['department_id'],
                'course_id' => $data['course_id'],
                'current_semester' => $data['current_semester'],
                'class_section_id' => $data['class_section_id'] ?? null,
                'unique_student_id' => $prefix . date('y') . 'ST' . $padded3,
                'admission_number' => SequenceGenerator::format('ADM', 'admission_no', $collegeId, 4),
                'registration_number' => 'REG-' . date('Y') . '-' . $padded4,
                'roll_number' => 'R-' . $padded3,
                'full_name' => $data['full_name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'dob' => $data['dob'] ?? null,
                'gender' => $data['gender'],
                'category' => $data['category'],
                'blood_group' => $data['blood_group'] ?? null,
                'permanent_address' => $data['permanent_address'] ?? null,
                'emergency_contact_name' => $data['emergency_contact_name'] ?? null,
                'emergency_contact_phone' => $data['emergency_contact_phone'] ?? null,
                'admission_date' => now()->toDateString(),
                'status' => 'Active',
            ]);

            if (! empty($data['guardian_name'])) {
                StudentGuardian::create([
                    'college_id' => $collegeId,
                    'student_id' => $student->id,
                    'relation' => 'Father',
                    'name' => $data['guardian_name'],
                    'phone' => $data['guardian_phone'] ?? $data['phone'],
                ]);
            }

            return $student;
        });

        $msg = "Student {$student->full_name} ({$student->unique_student_id}) enrolled.";
        if ($tempPassword !== null) {
            $msg .= " Temporary password (shown once): {$tempPassword}";
        }

        return back()->with('success', $msg);
    }

    public function show(Student $student): View
    {
        $this->authorize('view', $student);
        $student->load([
            'college',
            'department',
            'course',
            'classSection',
            'guardians',
            'documents',
            'feeAccounts.payments',
            'examMarks.subject',
            'certificates',
            'attendances',
        ]);

        return view('students.show', compact('student'));
    }

    public function updateStatus(Request $request, Student $student): RedirectResponse
    {
        $data = $request->validate([
            'status' => 'required|in:Active,Passed Out,Suspended,Withdrawn',
            'current_semester' => 'nullable|integer|min:1|max:10',
            'transfer_migration_notes' => 'nullable|string',
        ]);

        $student->update([
            'status' => $data['status'],
            'current_semester' => $data['current_semester'] ?? $student->current_semester,
            'transfer_migration_notes' => $data['transfer_migration_notes'] ?? $student->transfer_migration_notes,
        ]);

        return back()->with('success', 'Student status & academic record updated.');
    }

    public function uploadDocument(Request $request, Student $student): RedirectResponse
    {
        $request->validate([
            'document_type' => 'required|string|max:80',
            'document_file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $path = $request->file('document_file')->store('students/documents', 'local');
        StudentDocument::create([
            'college_id' => $student->college_id,
            'student_id' => $student->id,
            'document_type' => $request->document_type,
            'file_path' => $path,
            'is_verified' => true,
        ]);

        return back()->with('success', 'Student document uploaded securely.');
    }

    public function downloadDocument(StudentDocument $document): StreamedResponse
    {
        $student = $document->student;
        if (! $student) {
            abort(404);
        }

        $this->authorize('viewDocument', $student);

        if (! Storage::disk('local')->exists($document->file_path)) {
            abort(404, 'Document file not found.');
        }

        return Storage::disk('local')->response($document->file_path);
    }

    public function idCard(Student $student): View
    {
        $this->authorize('view', $student);
        $student->load(['college.campus', 'department', 'course']);

        return view('students.id_card', compact('student'));
    }

    public function idCardPdf(Student $student, PdfService $pdf)
    {
        $this->authorize('view', $student);
        $student->load(['college.campus', 'department', 'course']);

        return $pdf->download('pdf.id_card', compact('student'), "id_card_{$student->unique_student_id}.pdf");
    }
}
