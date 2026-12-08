<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\AdmissionApplication;
use App\Models\AdmissionEnquiry;
use App\Models\College;
use App\Models\Course;
use App\Models\EnquiryFollowup;
use App\Models\FeeStructure;
use App\Models\NotificationLog;
use App\Models\Role;
use App\Models\Student;
use App\Models\StudentFeeAccount;
use App\Models\User;
use App\Services\IntegrationService;
use App\Support\SequenceGenerator;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View as ViewFacade;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdmissionController extends Controller
{
    // Public Online Admission Portal
    public function publicApply(?College $college = null): View
    {
        if ($college && $college->exists) {
            app(TenantContext::class)->setCollege($college);
            ViewFacade::share('currentCollege', $college);
        }

        $courses = Course::with('department')->where('is_active', true)->get();
        $sessions = AcademicSession::where('is_active', true)->get();

        return view('admissions.public_apply', compact('courses', 'sessions', 'college'));
    }

    public function submitPublicApplication(Request $request, ?College $college = null, IntegrationService $integrations = null): RedirectResponse
    {
        if ($college && $college->exists) {
            app(TenantContext::class)->setCollege($college);
        }

        if ($request->filled('website')) {
            abort(422, 'Spam submission detected.');
        }

        $data = $request->validate([
            'course_id' => 'required|exists:courses,id',
            'academic_session_id' => 'nullable|exists:academic_sessions,id',
            'full_name' => 'required|string|max:255',
            'email' => 'required|email',
            'phone' => 'required|string|max:20',
            'dob' => 'nullable|date',
            'gender' => 'required|in:Male,Female,Other',
            'category' => 'required|in:General,OBC,SC,ST,EWS',
            'aadhaar_last4' => 'nullable|digits:4',
            'aadhaar_consent' => 'nullable|boolean',
            'father_name' => 'nullable|string|max:255',
            'mother_name' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'class_10_board' => 'nullable|string|max:80',
            'class_10_percentage' => 'nullable|numeric|min:0|max:100',
            'class_12_board' => 'nullable|string|max:80',
            'class_12_percentage' => 'nullable|numeric|min:0|max:100',
            'previous_qualification' => 'nullable|string|max:255',
            'previous_school_name' => 'nullable|string|max:255',
            'tc_number' => 'nullable|string|max:60',
            'entrance_exam_name' => 'nullable|string|max:80',
            'entrance_score' => 'nullable|numeric|min:0|max:100',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'signature' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'birth_certificate' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $course = Course::with('department')->findOrFail($data['course_id']);
        $collegeId = $college?->id ?? $course->department?->college_id ?? app(TenantContext::class)->getCollegeId();

        $appNo = SequenceGenerator::format('APP', 'admission_app', $collegeId, 4);
        $meritScore = round((($data['class_12_percentage'] ?? 60) * 0.5) + (($data['entrance_score'] ?? ($data['class_12_percentage'] ?? 60)) * 0.5), 2);

        $photoPath = $request->hasFile('photo') ? $request->file('photo')->store('admissions/photos', 'local') : null;
        $sigPath = $request->hasFile('signature') ? $request->file('signature')->store('admissions/signatures', 'local') : null;
        $birthCertPath = $request->hasFile('birth_certificate') ? $request->file('birth_certificate')->store('admissions/birth_certificates', 'local') : null;

        $app = AdmissionApplication::create([
            'college_id' => $collegeId,
            'application_no' => $appNo,
            'academic_session_id' => $data['academic_session_id'] ?? AcademicSession::where('is_active', true)->value('id'),
            'course_id' => $data['course_id'],
            'full_name' => $data['full_name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'dob' => $data['dob'] ?? null,
            'gender' => $data['gender'],
            'category' => $data['category'],
            'aadhaar_last4' => $data['aadhaar_last4'] ?? null,
            'aadhaar_consent' => (bool) ($data['aadhaar_consent'] ?? false),
            'father_name' => $data['father_name'] ?? null,
            'mother_name' => $data['mother_name'] ?? null,
            'address' => $data['address'] ?? null,
            'class_10_board' => $data['class_10_board'] ?? null,
            'class_10_percentage' => $data['class_10_percentage'] ?? null,
            'class_12_board' => $data['class_12_board'] ?? null,
            'class_12_percentage' => $data['class_12_percentage'] ?? null,
            'previous_qualification' => $data['previous_qualification'] ?? null,
            'previous_school_name' => $data['previous_school_name'] ?? null,
            'tc_number' => $data['tc_number'] ?? null,
            'entrance_exam_name' => $data['entrance_exam_name'] ?? null,
            'entrance_score' => $data['entrance_score'] ?? null,
            'merit_score' => $meritScore,
            'photo_path' => $photoPath,
            'signature_path' => $sigPath,
            'birth_certificate_path' => $birthCertPath,
            'application_fee_status' => 'Paid',
            'payment_txn_id' => 'UPI-' . strtoupper(substr(md5($appNo), 0, 10)),
            'status' => 'Submitted',
        ]);

        $integrations = $integrations ?? app(IntegrationService::class);
        $integrations->sendNotification(
            $collegeId,
            $app->full_name,
            $app->phone,
            'WhatsApp',
            'Application Received: ' . $app->application_no,
            "Dear {$app->full_name}, your application {$app->application_no} is submitted successfully."
        );

        if ($college && $college->exists) {
            return redirect()->route('admission.track.slug', ['college' => $college->slug, 'application_no' => $app->application_no])
                ->with('success', "Application submitted! Your Application Number is {$app->application_no}.");
        }

        if (Auth::check()) {
            return redirect()->route('admission.track', ['application_no' => $app->application_no])
                ->with('success', "Application submitted! Your Application Number is {$app->application_no}.");
        }

        return back()->with('success', "Application submitted! Your Application Number is {$app->application_no}.");
    }

    public function trackApplication(Request $request, ?College $college = null): View
    {
        if ($college && $college->exists) {
            app(TenantContext::class)->setCollege($college);
            ViewFacade::share('currentCollege', $college);
        }

        $application = null;
        if ($request->filled('application_no')) {
            $application = AdmissionApplication::with('course.department')
                ->where('application_no', trim($request->application_no))
                ->first();
        }

        return view('admissions.track', compact('application', 'college'));
    }

    // Admin Admission Management
    public function index(Request $request): View
    {
        $query = AdmissionApplication::with(['course', 'academicSession'])->latest();
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('course_id')) {
            $query->where('course_id', $request->course_id);
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(fn ($q) => $q->where('full_name', 'like', "%{$s}%")->orWhere('application_no', 'like', "%{$s}%"));
        }
        $applications = $query->paginate(25)->withQueryString();
        $courses = Course::all();

        return view('admissions.index', compact('applications', 'courses'));
    }

    public function generateMeritList(Request $request): RedirectResponse
    {
        $courseId = $request->input('course_id');
        $apps = AdmissionApplication::whereIn('status', ['Submitted', 'Verified', 'Waiting List'])
            ->when($courseId, fn ($q) => $q->where('course_id', $courseId))
            ->orderByDesc('merit_score')
            ->get();

        $rank = 1;
        foreach ($apps as $app) {
            $cutoff = $app->course->cutoff_percentage ?? 50;
            $status = ($app->merit_score >= $cutoff) ? 'Merit Listed' : 'Waiting List';
            $app->update([
                'merit_rank' => $rank++,
                'status' => $status,
            ]);
        }

        return back()->with('success', 'Merit list & waiting list generated based on course cut-off percentages.');
    }

    public function updateStatus(Request $request, AdmissionApplication $application): RedirectResponse
    {
        $status = $request->validate(['status' => 'required|in:Verified,Merit Listed,Waiting List,Approved,Rejected,Confirmed,Cancelled'])['status'];
        $regNo = $application->registration_number;
        $tempPassword = null;

        DB::transaction(function () use ($request, $application, $status, &$regNo, &$tempPassword): void {
            if ($status === 'Confirmed' && ! $regNo) {
                $course = $application->course;
                $collegeId = $application->college_id ?? $course->department->college_id;
                $college = College::findOrFail($collegeId);
                $prefix = strtoupper($college->student_id_prefix ?: 'UC');
                $studentRole = Role::where('slug', 'student')->first();

                $regNo = 'REG-' . date('Y') . '-' . str_pad((string) $application->id, 4, '0', STR_PAD_LEFT);

                $user = User::where('email', $application->email)->first();
                if (! $user) {
                    $tempPassword = Str::password(12);
                    $user = User::create([
                        'name' => $application->full_name,
                        'email' => $application->email,
                        'password' => Hash::make($tempPassword),
                        'role_id' => $studentRole?->id,
                        'phone' => $application->phone,
                        'college_id' => $collegeId,
                        'status' => 'Active',
                        'must_change_password' => true,
                    ]);
                }

                $seq = SequenceGenerator::next('student_id', $collegeId);
                $padded3 = str_pad((string) $seq, 3, '0', STR_PAD_LEFT);

                $student = Student::firstOrCreate(
                    ['email' => $application->email],
                    [
                        'user_id' => $user->id,
                        'college_id' => $collegeId,
                        'department_id' => $course->department_id,
                        'course_id' => $course->id,
                        'current_semester' => 1,
                        'unique_student_id' => $prefix . date('y') . strtoupper(substr($course->code, 0, 2)) . $padded3,
                        'admission_number' => SequenceGenerator::format('ADM', 'admission_no', $collegeId, 4),
                        'registration_number' => $regNo,
                        'full_name' => $application->full_name,
                        'phone' => $application->phone,
                        'dob' => $application->dob,
                        'gender' => $application->gender,
                        'category' => $application->category,
                        'aadhaar_last4' => $application->aadhaar_last4,
                        'permanent_address' => $application->address,
                        'admission_date' => now()->toDateString(),
                        'status' => 'Active',
                    ]
                );

                $feeStructure = FeeStructure::where('course_id', $course->id)->first();
                $totalFee = $feeStructure?->total_fee ?? 55000;
                StudentFeeAccount::firstOrCreate(
                    ['student_id' => $student->id, 'academic_session_id' => $application->academic_session_id],
                    [
                        'college_id' => $collegeId,
                        'fee_structure_id' => $feeStructure?->id,
                        'total_amount' => $totalFee,
                        'balance_amount' => $totalFee,
                        'due_date' => now()->addDays(30)->toDateString(),
                        'status' => 'Pending',
                    ]
                );
            }

            $refundAmount = $status === 'Cancelled' ? $application->application_fee_amount : $application->refund_amount;

            $application->update([
                'status' => $status,
                'registration_number' => $regNo,
                'refund_amount' => $refundAmount,
                'remarks' => $request->input('remarks', $application->remarks),
            ]);

            NotificationLog::create([
                'college_id' => $application->college_id,
                'recipient_name' => $application->full_name,
                'recipient_contact' => $application->email,
                'channel' => 'Email',
                'subject' => "Admission Status Updated: {$status}",
                'message' => "Your application {$application->application_no} status is now {$status}.",
                'status' => 'Sent',
                'sent_at' => now(),
            ]);
        });

        $msg = "Application {$application->application_no} updated to {$status}.";
        if ($tempPassword !== null) {
            $msg .= " Student temporary password (shown once): {$tempPassword}";
        }

        return back()->with('success', $msg);
    }

    public function receipt(AdmissionApplication $application): View
    {
        $application->load('course.department.college');

        return view('admissions.receipt', compact('application'));
    }

    public function downloadFile(AdmissionApplication $application, string $type): StreamedResponse
    {
        $path = match ($type) {
            'photo' => $application->photo_path,
            'signature' => $application->signature_path,
            default => null,
        };

        if (! $path || ! Storage::disk('local')->exists($path)) {
            abort(404, 'Requested file not found.');
        }

        return Storage::disk('local')->response($path);
    }

    // Module 3: Enquiry & Admission CRM
    public function enquiries(Request $request): View
    {
        $enquiries = AdmissionEnquiry::with(['course', 'counsellor', 'followups'])
            ->when($request->filled('search'), fn ($q) => $q->where('student_name', 'like', '%' . $request->search . '%')->orWhere('enquiry_no', 'like', '%' . $request->search . '%'))
            ->latest()
            ->paginate(25)
            ->withQueryString();
        $courses = Course::all();
        $collegeId = app(TenantContext::class)->getCollegeId();
        $counsellors = User::whereHas('role', fn ($q) => $q->whereIn('slug', ['institution_admin', 'faculty', 'staff']))
            ->when($collegeId, fn ($q) => $q->where('college_id', $collegeId))
            ->get();

        return view('admissions.enquiries', compact('enquiries', 'courses', 'counsellors'));
    }

    public function storeEnquiry(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'student_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email',
            'source' => 'required|in:Walk-in,Telephone,Online,Campaign,Referral',
            'campaign_name' => 'nullable|string|max:100',
            'course_id' => 'nullable|exists:courses,id',
            'counsellor_id' => 'nullable|exists:users,id',
            'next_followup_date' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        $collegeId = app(TenantContext::class)->getCollegeId();
        $data['enquiry_no'] = SequenceGenerator::format('ENQ', 'admission_enq', $collegeId, 4);
        $data['status'] = 'New';
        AdmissionEnquiry::create($data);

        return back()->with('success', 'Admission enquiry registered.');
    }

    public function addFollowup(Request $request, AdmissionEnquiry $enquiry): RedirectResponse
    {
        $data = $request->validate([
            'notes' => 'required|string',
            'outcome' => 'nullable|string|max:60',
            'status' => 'required|in:New,Follow-up,Converted,Lost',
            'lost_reason' => 'nullable|string|max:255',
            'next_followup_date' => 'nullable|date',
        ]);

        EnquiryFollowup::create([
            'college_id' => $enquiry->college_id,
            'admission_enquiry_id' => $enquiry->id,
            'user_id' => Auth::id(),
            'followup_at' => now(),
            'notes' => $data['notes'],
            'outcome' => $data['outcome'] ?? $data['status'],
        ]);

        $enquiry->update([
            'status' => $data['status'],
            'lost_reason' => $data['lost_reason'] ?? $enquiry->lost_reason,
            'next_followup_date' => $data['next_followup_date'] ?? $enquiry->next_followup_date,
        ]);

        return back()->with('success', 'Follow-up logged and enquiry status updated.');
    }

    public function bulkNotifyEnquiries(Request $request): RedirectResponse
    {
        $request->validate(['channel' => 'required|in:Email,SMS,WhatsApp', 'message' => 'required|string']);
        $enquiries = AdmissionEnquiry::whereIn('status', ['New', 'Follow-up'])->get();
        foreach ($enquiries as $enq) {
            NotificationLog::create([
                'college_id' => $enq->college_id,
                'recipient_name' => $enq->student_name,
                'recipient_contact' => $request->channel === 'Email' ? ($enq->email ?? $enq->phone) : $enq->phone,
                'channel' => $request->channel,
                'subject' => 'Admission Counselling Update',
                'message' => $request->message,
                'status' => 'Sent',
                'sent_at' => now(),
            ]);
        }

        return back()->with('success', "Bulk {$request->channel} sent to {$enquiries->count()} active enquiries.");
    }
}
