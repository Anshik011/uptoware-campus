<?php

use App\Http\Controllers\AcademicController;
use App\Http\Controllers\AdmissionController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CampusCommunityController;
use App\Http\Controllers\CareerComplianceController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExaminationController;
use App\Http\Controllers\FacilityLmsController;
use App\Http\Controllers\FeeFinanceController;
use App\Http\Controllers\HrPayrollController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\PlatformController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\SchoolController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

// Guest & Public Routes
Route::get('/', [AuthController::class, 'showLogin'])->name('home');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.post');

// Email-OTP 2FA Verification
Route::get('/2fa/verify', [AuthController::class, 'showTwoFactor'])->name('2fa.show');
Route::post('/2fa/verify', [AuthController::class, 'verifyTwoFactor'])->middleware('throttle:5,1')->name('2fa.verify');

// Standard Password Reset Routes
Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');

// Public Institution-Specific Admission & Verification Portals (Outside Auth, Rate-Limited)
Route::get('/apply/{college:slug}', [AdmissionController::class, 'publicApply'])
    ->middleware('throttle:10,1')
    ->name('admission.public.slug');
Route::post('/apply/{college:slug}', [AdmissionController::class, 'submitPublicApplication'])
    ->middleware('throttle:10,1')
    ->name('admission.public.slug.store');
Route::get('/track-application/{college:slug}', [AdmissionController::class, 'trackApplication'])
    ->middleware('throttle:20,1')
    ->name('admission.track.slug');
Route::get('/verify-certificate/{token}', [CareerComplianceController::class, 'verifyCertificate'])
    ->middleware('throttle:30,1')
    ->name('certificates.verify');

// Public Razorpay Webhook (CSRF-exempt)
Route::post('/webhooks/razorpay/{college:slug}', [WebhookController::class, 'razorpay'])
    ->name('webhooks.razorpay');

// Everything below requires authentication
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Password Change & 2FA Toggle
    Route::get('/change-password', [AuthController::class, 'showChangePassword'])->name('password.change');
    Route::post('/change-password', [AuthController::class, 'changePassword'])->name('password.change.post');
    Route::post('/2fa/toggle', [AuthController::class, 'toggleTwoFactor'])->name('2fa.toggle');

    // Subscription Soft-Lock Notice
    Route::get('/subscription-expired', fn () => view('auth.subscription_expired'))->name('subscription.expired');

    // Role Portals
    Route::get('/portal/student', [PortalController::class, 'studentPortal'])
        ->middleware('role:super_admin,institution_admin,student')
        ->name('portal.student');
    Route::post('/portal/student/submit-assignment', [PortalController::class, 'submitAssignment'])
        ->middleware('role:super_admin,institution_admin,student')
        ->name('portal.student.submit');

    Route::get('/portal/faculty', [PortalController::class, 'facultyPortal'])
        ->middleware('role:super_admin,institution_admin,faculty')
        ->name('portal.faculty');
    Route::post('/portal/faculty/apply-leave', [PortalController::class, 'applyLeave'])
        ->middleware('role:super_admin,institution_admin,faculty')
        ->name('portal.faculty.leave');

    Route::get('/portal/parent', [PortalController::class, 'parentPortal'])
        ->middleware('role:super_admin,institution_admin,parent')
        ->name('portal.parent');

    // Printable & PDF Routes (Policy-authorized + Tenant-scoped)
    Route::get('/students/{student}/id-card', [StudentController::class, 'idCard'])->name('students.id_card');
    Route::get('/students/{student}/id-card/pdf', [StudentController::class, 'idCardPdf'])->name('students.id_card.pdf');
    Route::get('/students/{student}/marksheet', [ExaminationController::class, 'marksheet'])->name('exams.marksheet');
    Route::get('/students/{student}/marksheet/pdf', [ExaminationController::class, 'marksheetPdf'])->name('exams.marksheet.pdf');
    Route::get('/exams/{exam}/admit-card/{student}', [ExaminationController::class, 'admitCard'])->name('exams.admit_card');
    Route::get('/exams/{exam}/admit-card/{student}/pdf', [ExaminationController::class, 'admitCardPdf'])->name('exams.admit_card.pdf');
    Route::get('/fees/payments/{payment}/receipt', [FeeFinanceController::class, 'feeReceipt'])->name('fees.receipt');
    Route::get('/fees/payments/{payment}/receipt/pdf', [FeeFinanceController::class, 'feeReceiptPdf'])->name('fees.receipt.pdf');
    Route::get('/certificates/{certificate}/print', [CareerComplianceController::class, 'printCertificate'])->name('certificates.print');
    Route::get('/certificates/{certificate}/pdf', [CareerComplianceController::class, 'printCertificatePdf'])->name('certificates.pdf');
    Route::get('/files/student-documents/{document}', [StudentController::class, 'downloadDocument'])->name('files.student_document');

    // Faculty & Academic Staff accessible modules
    Route::middleware('role:super_admin,institution_admin,faculty')->group(function () {
        Route::get('/timetable', [AcademicController::class, 'timetable'])->name('timetable.index');
        Route::post('/timetable/sections', [AcademicController::class, 'storeSection'])->name('timetable.sections.store');
        Route::put('/timetable/sections/{section}', [AcademicController::class, 'updateSection'])->name('timetable.sections.update');
        Route::delete('/timetable/sections/{section}', [AcademicController::class, 'deleteSection'])->name('timetable.sections.delete');
        Route::post('/timetable/slots', [AcademicController::class, 'storeTimetableSlot'])->name('timetable.slots.store');

        Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::post('/attendance/students', [AttendanceController::class, 'markStudentAttendance'])->name('attendance.students.mark');
        Route::post('/attendance/mark-all-present', [AttendanceController::class, 'markAllPresent'])->name('attendance.mark_all_present');
        Route::post('/attendance/employees', [AttendanceController::class, 'markEmployeeAttendance'])->name('attendance.employees.mark');
        Route::post('/attendance/shortage-alerts', [AttendanceController::class, 'sendShortageAlerts'])->name('attendance.shortage_alerts');
        Route::post('/attendance/corrections/{correction}', [AttendanceController::class, 'updateCorrection'])->name('attendance.corrections.update');

        Route::get('/exams', [ExaminationController::class, 'index'])->name('exams.index');
        Route::post('/exams', [ExaminationController::class, 'storeExam'])->name('exams.store');
        Route::post('/exams/schedules', [ExaminationController::class, 'storeSchedule'])->name('exams.schedules.store');
        Route::post('/exams/marks', [ExaminationController::class, 'storeMark'])->name('exams.marks.store');
        Route::post('/exams/{exam}/publish', [ExaminationController::class, 'togglePublish'])->name('exams.publish');

        Route::get('/lms', [FacilityLmsController::class, 'lms'])->name('lms.index');
        Route::post('/lms/materials', [FacilityLmsController::class, 'storeMaterial'])->name('lms.materials.store');
        Route::post('/lms/assignments', [FacilityLmsController::class, 'storeAssignment'])->name('lms.assignments.store');
        Route::post('/lms/discussions', [FacilityLmsController::class, 'storeDiscussion'])->name('lms.discussions.store');
        Route::post('/lms/submissions/{submission}/grade', [FacilityLmsController::class, 'gradeSubmission'])->name('lms.submissions.grade');

        Route::get('/school/homework', [SchoolController::class, 'homeworkIndex'])->name('school.homework');
        Route::post('/school/homework', [SchoolController::class, 'storeHomework'])->name('school.homework.store');
        Route::get('/school/ptm', [SchoolController::class, 'ptmIndex'])->name('school.ptm');
        Route::post('/school/ptm', [SchoolController::class, 'storePtm'])->name('school.ptm.store');
    });

    // Library module (Admin, Librarian, Faculty)
    Route::middleware('role:super_admin,institution_admin,librarian,faculty')->group(function () {
        Route::get('/library', [LibraryController::class, 'index'])->name('library.index');
        Route::post('/library/books', [LibraryController::class, 'storeBook'])->name('library.books.store');
        Route::put('/library/books/{book}', [LibraryController::class, 'updateBook'])->name('library.books.update');
        Route::delete('/library/books/{book}', [LibraryController::class, 'deleteBook'])->name('library.books.delete');
        Route::post('/library/issue', [LibraryController::class, 'issueBook'])->name('library.issue');
        Route::post('/library/issues/{issue}/return', [LibraryController::class, 'returnBook'])->name('library.return');
        Route::post('/library/issues/{issue}/renew', [LibraryController::class, 'renewBook'])->name('library.renew');
    });

    // Finance & Fee Accountant modules (Admin, Accountant)
    Route::middleware('role:super_admin,institution_admin,accountant')->group(function () {
        Route::get('/fees', [FeeFinanceController::class, 'fees'])->name('fees.index');
        Route::post('/fees/structures', [FeeFinanceController::class, 'storeFeeStructure'])->name('fees.structures.store');
        Route::put('/fees/structures/{structure}', [FeeFinanceController::class, 'updateFeeStructure'])->name('fees.structures.update');
        Route::delete('/fees/structures/{structure}', [FeeFinanceController::class, 'deleteFeeStructure'])->name('fees.structures.delete');
        Route::post('/fees/accounts/{account}/collect', [FeeFinanceController::class, 'collectFee'])->name('fees.collect');
        Route::post('/fees/bulk-generate', [FeeFinanceController::class, 'bulkGenerateFees'])->name('fees.bulk_generate');
        Route::get('/fees/export-register', [FeeFinanceController::class, 'exportFeeRegisterCsv'])->name('fees.export_register');

        Route::get('/finance', [FeeFinanceController::class, 'finance'])->name('finance.index');
        Route::post('/finance/vouchers', [FeeFinanceController::class, 'storeVoucher'])->name('finance.vouchers.store');
        Route::get('/finance/export-register', [FeeFinanceController::class, 'exportVoucherRegisterCsv'])->name('finance.export_register');

        Route::get('/procurement', [FeeFinanceController::class, 'procurement'])->name('procurement.index');
        Route::post('/procurement/requisitions', [FeeFinanceController::class, 'storeRequisition'])->name('procurement.requisitions.store');
        Route::post('/procurement/orders', [FeeFinanceController::class, 'storePurchaseOrder'])->name('procurement.orders.store');

        Route::get('/payroll', [HrPayrollController::class, 'payroll'])->name('payroll.index');
        Route::post('/payroll/process', [HrPayrollController::class, 'processPayroll'])->name('payroll.process');
        Route::get('/payroll/export-register', [HrPayrollController::class, 'exportPayrollCsv'])->name('payroll.export_register');
        Route::get('/payroll/{payroll}/payslip', [HrPayrollController::class, 'payslip'])->name('payroll.payslip');
        Route::get('/payroll/{payroll}/payslip/pdf', [HrPayrollController::class, 'payslipPdf'])->name('payroll.payslip.pdf');
    });

    // Platform Super Admin Only Routes
    Route::middleware('role:super_admin')->group(function () {
        Route::post('/platform/switch-tenant', [PlatformController::class, 'switchTenant'])->name('platform.switch_tenant');
        Route::post('/platform/colleges/{college}/subscription', [PlatformController::class, 'updateSubscription'])->name('platform.colleges.subscription');
        Route::post('/settings/campuses', [SettingsController::class, 'storeCampus'])->name('settings.campuses.store');
        Route::post('/settings/campuses/{campus}', [SettingsController::class, 'updateCampus'])->name('settings.campuses.update');
        Route::post('/settings/colleges', [SettingsController::class, 'storeCollege'])->name('settings.colleges.store');
        Route::get('/settings/backup', [SettingsController::class, 'backupDatabase'])->name('settings.backup');
    });

    // Institution Admin & Platform Super Admin ERP Modules
    Route::middleware('role:super_admin,institution_admin')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/apply', [AdmissionController::class, 'publicApply'])->name('admission.public');
        Route::post('/apply', [AdmissionController::class, 'submitPublicApplication'])->name('admission.public.store');
        Route::get('/track-application', [AdmissionController::class, 'trackApplication'])->name('admission.track');

        Route::get('/admissions', [AdmissionController::class, 'index'])->name('admissions.index');
        Route::post('/admissions/merit-list', [AdmissionController::class, 'generateMeritList'])->name('admissions.merit');
        Route::post('/admissions/{application}/status', [AdmissionController::class, 'updateStatus'])->name('admissions.status');
        Route::get('/admissions/{application}/receipt', [AdmissionController::class, 'receipt'])->name('admissions.receipt');
        Route::get('/files/admissions/{application}/{type}', [AdmissionController::class, 'downloadFile'])->name('files.admission');

        Route::get('/enquiries', [AdmissionController::class, 'enquiries'])->name('enquiries.index');
        Route::post('/enquiries', [AdmissionController::class, 'storeEnquiry'])->name('enquiries.store');
        Route::post('/enquiries/{enquiry}/followup', [AdmissionController::class, 'addFollowup'])->name('enquiries.followup');
        Route::post('/enquiries/bulk-notify', [AdmissionController::class, 'bulkNotifyEnquiries'])->name('enquiries.bulk_notify');

        Route::get('/students', [StudentController::class, 'index'])->name('students.index');
        Route::post('/students', [StudentController::class, 'store'])->name('students.store');
        Route::get('/students/{student}', [StudentController::class, 'show'])->name('students.show');
        Route::post('/students/{student}/status', [StudentController::class, 'updateStatus'])->name('students.status');
        Route::post('/students/{student}/documents', [StudentController::class, 'uploadDocument'])->name('students.documents');

        Route::get('/academics', [AcademicController::class, 'index'])->name('academics.index');
        Route::get('/school/promotion', [SchoolController::class, 'promotionIndex'])->name('school.promotion');
        Route::post('/school/promotion', [SchoolController::class, 'promoteStudents'])->name('school.promotion.store');
        Route::post('/academics/departments', [AcademicController::class, 'storeDepartment'])->name('academics.departments.store');
        Route::put('/academics/departments/{department}', [AcademicController::class, 'updateDepartment'])->name('academics.departments.update');
        Route::delete('/academics/departments/{department}', [AcademicController::class, 'deleteDepartment'])->name('academics.departments.delete');
        Route::post('/academics/courses', [AcademicController::class, 'storeCourse'])->name('academics.courses.store');
        Route::put('/academics/courses/{course}', [AcademicController::class, 'updateCourse'])->name('academics.courses.update');
        Route::delete('/academics/courses/{course}', [AcademicController::class, 'deleteCourse'])->name('academics.courses.delete');
        Route::post('/academics/subjects', [AcademicController::class, 'storeSubject'])->name('academics.subjects.store');
        Route::put('/academics/subjects/{subject}', [AcademicController::class, 'updateSubject'])->name('academics.subjects.update');
        Route::delete('/academics/subjects/{subject}', [AcademicController::class, 'deleteSubject'])->name('academics.subjects.delete');
        Route::post('/academics/calendar', [AcademicController::class, 'storeCalendar'])->name('academics.calendar.store');

        Route::get('/hr', [HrPayrollController::class, 'index'])->name('hr.index');
        Route::post('/hr/employees', [HrPayrollController::class, 'storeEmployee'])->name('hr.employees.store');
        Route::put('/hr/employees/{employee}', [HrPayrollController::class, 'updateEmployee'])->name('hr.employees.update');
        Route::delete('/hr/employees/{employee}', [HrPayrollController::class, 'deleteEmployee'])->name('hr.employees.delete');
        Route::post('/hr/leaves/{leave}', [HrPayrollController::class, 'updateLeave'])->name('hr.leaves.update');

        Route::get('/hostel', [FacilityLmsController::class, 'hostel'])->name('hostel.index');
        Route::post('/hostel/allocate', [FacilityLmsController::class, 'allocateHostel'])->name('hostel.allocate');
        Route::post('/hostel/activities', [FacilityLmsController::class, 'storeHostelActivity'])->name('hostel.activities.store');
        Route::put('/hostel/{hostel}', [FacilityLmsController::class, 'updateHostel'])->name('hostel.update');
        Route::delete('/hostel/{hostel}', [FacilityLmsController::class, 'deleteHostel'])->name('hostel.delete');

        Route::get('/transport', [FacilityLmsController::class, 'transport'])->name('transport.index');
        Route::post('/transport/allocate', [FacilityLmsController::class, 'allocateTransport'])->name('transport.allocate');
        Route::put('/transport/routes/{route}', [FacilityLmsController::class, 'updateTransportRoute'])->name('transport.routes.update');
        Route::delete('/transport/routes/{route}', [FacilityLmsController::class, 'deleteTransportRoute'])->name('transport.routes.delete');

        Route::get('/placements', [CareerComplianceController::class, 'placements'])->name('placements.index');
        Route::post('/placements/drives', [CareerComplianceController::class, 'storeDrive'])->name('placements.drives.store');
        Route::post('/placements/apply', [CareerComplianceController::class, 'applyDrive'])->name('placements.apply');
        Route::post('/placements/applications/{application}/status', [CareerComplianceController::class, 'updatePlacementStatus'])->name('placements.status');

        Route::get('/scholarships', [CareerComplianceController::class, 'scholarships'])->name('scholarships.index');
        Route::post('/scholarships/apply', [CareerComplianceController::class, 'applyScholarship'])->name('scholarships.apply');
        Route::post('/scholarships/applications/{application}/status', [CareerComplianceController::class, 'updateScholarshipStatus'])->name('scholarships.status');
        Route::put('/scholarships/{scholarship}', [CareerComplianceController::class, 'updateScholarship'])->name('scholarships.update');
        Route::delete('/scholarships/{scholarship}', [CareerComplianceController::class, 'deleteScholarship'])->name('scholarships.delete');

        Route::get('/certificates', [CareerComplianceController::class, 'certificates'])->name('certificates.index');
        Route::post('/certificates', [CareerComplianceController::class, 'issueCertificate'])->name('certificates.store');

        Route::get('/grievances', [CareerComplianceController::class, 'grievances'])->name('grievances.index');
        Route::post('/grievances', [CareerComplianceController::class, 'storeGrievance'])->name('grievances.store');
        Route::post('/grievances/{grievance}/resolve', [CareerComplianceController::class, 'resolveGrievance'])->name('grievances.resolve');
        Route::post('/disciplinary', [CareerComplianceController::class, 'storeDisciplinary'])->name('disciplinary.store');

        Route::get('/events-alumni', [CampusCommunityController::class, 'eventsAlumni'])->name('community.events_alumni');
        Route::post('/events', [CampusCommunityController::class, 'storeEvent'])->name('events.store');
        Route::post('/alumni', [CampusCommunityController::class, 'storeAlumnus'])->name('alumni.store');

        Route::get('/accreditation-research', [CampusCommunityController::class, 'accreditationResearch'])->name('community.accreditation_research');
        Route::post('/accreditation', [CampusCommunityController::class, 'storeAccreditation'])->name('accreditation.store');
        Route::post('/research', [CampusCommunityController::class, 'storeResearch'])->name('research.store');

        Route::get('/communication', [CampusCommunityController::class, 'communication'])->name('community.communication');
        Route::post('/announcements', [CampusCommunityController::class, 'storeAnnouncement'])->name('announcements.store');

        Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::post('/settings/colleges/{college}', [SettingsController::class, 'updateCollege'])->name('settings.colleges.update');
        Route::post('/settings/update', [SettingsController::class, 'updateSetting'])->name('settings.update');
        Route::post('/settings/integrations', [SettingsController::class, 'updateIntegrations'])->name('settings.integrations.update');
        Route::post('/settings/integrations/test-email', [SettingsController::class, 'sendTestEmail'])->name('settings.integrations.test_email');
        Route::get('/settings/export-students', [SettingsController::class, 'exportStudentsCsv'])->name('settings.export_students');
    });
});
