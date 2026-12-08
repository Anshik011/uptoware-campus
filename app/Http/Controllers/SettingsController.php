<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\Campus;
use App\Models\College;
use App\Models\FinancialYear;
use App\Models\InstitutionIntegration;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Student;
use App\Models\SystemSetting;
use App\Services\IntegrationService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class SettingsController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $isPlatformAdmin = $user->isPlatformAdmin();

        $campuses = Campus::with('colleges')->get();
        $colleges = $isPlatformAdmin
            ? College::with('campus')->get()
            : College::with('campus')->where('id', $user->college_id)->get();
        $academicYears = AcademicYear::all();
        $financialYears = FinancialYear::all();
        $roles = Role::with('permissions')->get();
        $permissions = Permission::all();
        $settings = SystemSetting::all();
        $auditLogs = AuditLog::with('user')->latest()->take(30)->paginate(25)->withQueryString();
        $collegeId = app(TenantContext::class)->getCollegeId();
        $integration = $collegeId ? InstitutionIntegration::where('college_id', $collegeId)->first() : null;

        return view('settings.index', compact(
            'campuses',
            'colleges',
            'academicYears',
            'financialYears',
            'roles',
            'permissions',
            'settings',
            'auditLogs',
            'isPlatformAdmin',
            'integration'
        ));
    }

    public function storeCampus(Request $request): RedirectResponse
    {
        if (! Auth::user()->isPlatformAdmin()) {
            abort(403, 'Only Platform Super Admins can create campuses.');
        }

        $data = $request->validate([
            'code' => 'required|string|max:20|unique:campuses,code',
            'name' => 'required|string|max:255',
            'city' => 'required|string|max:100',
            'state' => 'required|string|max:100',
            'address' => 'nullable|string',
        ]);
        Campus::create($data);

        return back()->with('success', 'Campus added.');
    }

    public function storeCollege(Request $request): RedirectResponse
    {
        if (! Auth::user()->isPlatformAdmin()) {
            abort(403, 'Only Platform Super Admins can create institutions.');
        }

        $data = $request->validate([
            'campus_id' => 'required|exists:campuses,id',
            'code' => 'required|string|max:20|unique:colleges,code',
            'slug' => 'nullable|string|max:100|unique:colleges,slug',
            'custom_domain' => 'nullable|string|max:255|unique:colleges,custom_domain',
            'institution_type' => 'nullable|in:college,school',
            'board_or_affiliation' => 'nullable|string|max:100',
            'grading_scheme' => 'nullable|in:cbcs_10,cbse_9,percentage',
            'student_id_prefix' => 'nullable|string|max:10',
            'name' => 'required|string|max:255',
            'university_affiliation' => 'nullable|string|max:255',
            'aishe_code' => 'nullable|string|max:30',
            'naac_grade' => 'nullable|string|max:10',
            'principal_name' => 'nullable|string|max:255',
            'subscription_status' => 'nullable|in:Active,Grace,Suspended',
            'subscription_expires_at' => 'nullable|date',
        ]);

        $data['slug'] = ! empty($data['slug']) ? Str::slug($data['slug']) : Str::slug($data['name']);
        $data['institution_type'] = $data['institution_type'] ?? 'college';
        $data['grading_scheme'] = $data['grading_scheme'] ?? ($data['institution_type'] === 'school' ? 'cbse_9' : 'cbcs_10');
        $data['student_id_prefix'] = strtoupper($data['student_id_prefix'] ?? 'UC');
        $data['subscription_status'] = $data['subscription_status'] ?? 'Active';
        $data['subscription_expires_at'] = $data['subscription_expires_at'] ?? now()->addYear()->toDateString();

        College::create($data);

        return back()->with('success', 'Institution added under Uptoware Campus.');
    }

    public function updateCollege(Request $request, College $college): RedirectResponse
    {
        $user = Auth::user();
        if (! $user->isPlatformAdmin() && (int) $user->college_id !== (int) $college->id) {
            abort(403, 'You cannot modify another institution.');
        }

        $rules = [
            'campus_id' => 'required|exists:campuses,id',
            'code' => 'required|string|max:20|unique:colleges,code,' . $college->id,
            'name' => 'required|string|max:255',
            'university_affiliation' => 'nullable|string|max:255',
            'aishe_code' => 'nullable|string|max:30',
            'naac_grade' => 'nullable|string|max:10',
            'principal_name' => 'nullable|string|max:255',
            'student_id_prefix' => 'nullable|string|max:10',
            'institution_type' => 'nullable|in:college,school',
            'board_or_affiliation' => 'nullable|string|max:100',
            'grading_scheme' => 'nullable|in:cbcs_10,cbse_9,percentage',
            'module_toggles' => 'nullable|array',
        ];

        if ($user->isPlatformAdmin()) {
            $rules['slug'] = 'nullable|string|max:100|unique:colleges,slug,' . $college->id;
            $rules['custom_domain'] = 'nullable|string|max:255|unique:colleges,custom_domain,' . $college->id;
            $rules['subscription_status'] = 'nullable|in:Active,Grace,Suspended';
            $rules['subscription_expires_at'] = 'nullable|date';
        }

        $data = $request->validate($rules);
        if (array_key_exists('module_toggles', $data)) {
            $data['module_toggles'] = array_map(fn ($v) => (bool) $v, $data['module_toggles'] ?? []);
        }
        if (isset($data['student_id_prefix'])) {
            $data['student_id_prefix'] = strtoupper($data['student_id_prefix']);
        }
        if (isset($data['slug'])) {
            $data['slug'] = Str::slug($data['slug']);
        }

        $college->update($data);

        AuditLog::create([
            'user_id' => Auth::id(),
            'college_id' => $college->id,
            'action' => 'COLLEGE_UPDATED',
            'module' => 'Settings',
            'description' => "Updated institution: {$college->name} ({$college->code})",
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', "Institution '{$college->name}' updated successfully.");
    }

    public function updateCampus(Request $request, Campus $campus): RedirectResponse
    {
        if (! Auth::user()->isPlatformAdmin()) {
            abort(403, 'Only Platform Super Admins can update campuses.');
        }

        $data = $request->validate([
            'code' => 'required|string|max:20|unique:campuses,code,' . $campus->id,
            'name' => 'required|string|max:255',
            'city' => 'required|string|max:100',
            'state' => 'required|string|max:100',
            'address' => 'nullable|string',
        ]);

        $campus->update($data);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'CAMPUS_UPDATED',
            'module' => 'Settings',
            'description' => "Updated campus: {$campus->name} ({$campus->code})",
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', "Campus '{$campus->name}' updated successfully.");
    }

    public function updateSetting(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'key' => 'required|string|max:100',
            'group_name' => 'required|string|max:50',
            'value' => 'nullable|string',
        ]);

        $collegeId = app(TenantContext::class)->getCollegeId();

        SystemSetting::updateOrCreate(
            ['college_id' => $collegeId, 'key' => $data['key']],
            ['group_name' => $data['group_name'], 'value' => $data['value']]
        );

        AuditLog::create([
            'user_id' => Auth::id(),
            'college_id' => $collegeId,
            'action' => 'SETTING_UPDATED',
            'module' => 'Settings',
            'description' => "Updated setting {$data['key']}",
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', 'System setting saved.');
    }

    public function updateIntegrations(Request $request): RedirectResponse
    {
        $collegeId = app(TenantContext::class)->getCollegeId();
        if (! $collegeId) {
            return back()->withErrors(['integration' => 'Select an active institution first.']);
        }

        $data = $request->validate([
            'razorpay_key_id' => 'nullable|string|max:255',
            'razorpay_key_secret' => 'nullable|string|max:255',
            'razorpay_webhook_secret' => 'nullable|string|max:255',
            'whatsapp_phone_number_id' => 'nullable|string|max:100',
            'whatsapp_access_token' => 'nullable|string|max:1000',
            'whatsapp_default_template' => 'nullable|string|max:100',
            'smtp_host' => 'nullable|string|max:255',
            'smtp_port' => 'nullable|integer|min:1|max:65535',
            'smtp_username' => 'nullable|string|max:255',
            'smtp_password' => 'nullable|string|max:255',
            'smtp_encryption' => 'nullable|in:tls,ssl,none',
            'smtp_from_name' => 'nullable|string|max:255',
            'smtp_from_email' => 'nullable|email|max:255',
        ]);

        $integration = InstitutionIntegration::firstOrNew(['college_id' => $collegeId]);
        $integration->razorpay_enabled = $request->boolean('razorpay_enabled');
        $integration->razorpay_key_id = $data['razorpay_key_id'] ?? $integration->razorpay_key_id;
        if (! empty($data['razorpay_key_secret'])) {
            $integration->razorpay_key_secret_encrypted = Crypt::encryptString($data['razorpay_key_secret']);
        }
        if (! empty($data['razorpay_webhook_secret'])) {
            $integration->razorpay_webhook_secret_encrypted = Crypt::encryptString($data['razorpay_webhook_secret']);
        }

        $integration->whatsapp_enabled = $request->boolean('whatsapp_enabled');
        $integration->whatsapp_phone_number_id = $data['whatsapp_phone_number_id'] ?? $integration->whatsapp_phone_number_id;
        $integration->whatsapp_default_template = ($data['whatsapp_default_template'] ?? null) ?: ($integration->whatsapp_default_template ?? 'hello_world');
        if (! empty($data['whatsapp_access_token'])) {
            $integration->whatsapp_access_token_encrypted = Crypt::encryptString($data['whatsapp_access_token']);
        }

        $integration->smtp_enabled = $request->boolean('smtp_enabled');
        $integration->smtp_host = $data['smtp_host'] ?? $integration->smtp_host;
        $integration->smtp_port = $data['smtp_port'] ?? ($integration->smtp_port ?? 587);
        $integration->smtp_username = $data['smtp_username'] ?? $integration->smtp_username;
        $integration->smtp_encryption = $data['smtp_encryption'] ?? ($integration->smtp_encryption ?? 'tls');
        $integration->smtp_from_name = $data['smtp_from_name'] ?? $integration->smtp_from_name;
        $integration->smtp_from_email = $data['smtp_from_email'] ?? $integration->smtp_from_email;
        if (! empty($data['smtp_password'])) {
            $integration->smtp_password_encrypted = Crypt::encryptString($data['smtp_password']);
        }

        $integration->save();

        AuditLog::create([
            'user_id' => Auth::id(),
            'college_id' => $collegeId,
            'action' => 'INTEGRATIONS_UPDATED',
            'module' => 'Settings',
            'description' => 'Updated encrypted Razorpay / WhatsApp / SMTP integration credentials.',
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', 'Integration credentials saved securely (encrypted).');
    }

    public function sendTestEmail(Request $request, IntegrationService $integrations): RedirectResponse
    {
        $request->validate(['test_email' => 'required|email']);
        $collegeId = app(TenantContext::class)->getCollegeId();
        $log = $integrations->sendNotification(
            $collegeId,
            'Admin Test',
            $request->input('test_email'),
            'Email',
            'Uptoware Campus — SMTP Test Email',
            'This is a test email from your Uptoware Campus institution settings.'
        );

        return $log->status === 'Sent'
            ? back()->with('success', 'Test email dispatched successfully!')
            : back()->withErrors(['test_email' => "Test email status: {$log->status}. Check your SMTP settings."]);
    }

    public function exportStudentsCsv(): StreamedResponse
    {
        $students = Student::with(['course', 'department'])->get();
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="students_export_' . date('Ymd_His') . '.csv"',
        ];

        return response()->stream(function () use ($students) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Student ID', 'Admission No', 'Full Name', 'Email', 'Phone', 'Course', 'Department', 'Semester', 'Category', 'Status']);
            foreach ($students as $s) {
                fputcsv($handle, [
                    $s->unique_student_id,
                    $s->admission_number,
                    $s->full_name,
                    $s->email,
                    $s->phone,
                    $s->course?->code,
                    $s->department?->code,
                    $s->current_semester,
                    $s->category,
                    $s->status,
                ]);
            }
            fclose($handle);
        }, 200, $headers);
    }

    public function backupDatabase(): BinaryFileResponse|StreamedResponse
    {
        if (! Auth::user()->isPlatformAdmin()) {
            abort(403, 'Only Platform Super Admins can export full database backups.');
        }

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'DB_BACKUP',
            'module' => 'Settings',
            'description' => 'Downloaded full-database pure-PHP SQL/ZIP backup.',
            'ip_address' => request()->ip(),
        ]);

        $sql = $this->generateFullSqlDump();
        $timestamp = date('Ymd_His');
        $sqlFilename = "uptoware_campus_backup_{$timestamp}.sql";

        if (class_exists(ZipArchive::class)) {
            $zipPath = storage_path("app/private/backup_{$timestamp}_" . Str::random(6) . '.zip');
            if (! is_dir(dirname($zipPath))) {
                mkdir(dirname($zipPath), 0755, true);
            }

            $zip = new ZipArchive();
            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
                $zip->addFromString($sqlFilename, $sql);
                $zip->close();

                return response()->download($zipPath, "uptoware_campus_backup_{$timestamp}.zip")->deleteFileAfterSend(true);
            }
        }

        return response()->streamDownload(function () use ($sql) {
            echo $sql;
        }, $sqlFilename, ['Content-Type' => 'application/sql']);
    }

    protected function generateFullSqlDump(): string
    {
        $pdo = DB::getPdo();
        $driver = DB::getDriverName();

        $lines = [
            '-- Uptoware Campus Full Database Backup',
            '-- Generated at: ' . now()->toIso8601String(),
            '-- Driver: ' . $driver,
            '',
        ];

        if ($driver === 'mysql') {
            $lines[] = 'SET FOREIGN_KEY_CHECKS=0;';
            $tables = array_map(fn ($row) => array_values((array) $row)[0], DB::select('SHOW TABLES'));
        } else {
            $tables = array_map(
                fn ($row) => $row->name,
                DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name")
            );
        }

        foreach ($tables as $table) {
            $quotedTable = $driver === 'mysql' ? "`{$table}`" : "\"{$table}\"";
            $lines[] = "DROP TABLE IF EXISTS {$quotedTable};";

            if ($driver === 'mysql') {
                $createRow = (array) DB::selectOne("SHOW CREATE TABLE `{$table}`");
                $createSql = $createRow['Create Table'] ?? array_values($createRow)[1] ?? '';
                $lines[] = $createSql . ';';
            } else {
                $createRow = DB::selectOne("SELECT sql FROM sqlite_master WHERE type='table' AND name = ?", [$table]);
                if ($createRow && $createRow->sql) {
                    $lines[] = $createRow->sql . ';';
                }
            }

            DB::table($table)->orderByRaw('1')->chunk(200, function ($rows) use (&$lines, $quotedTable, $pdo, $driver) {
                foreach ($rows as $row) {
                    $rowArray = (array) $row;
                    $columns = array_map(
                        fn ($col) => $driver === 'mysql' ? "`{$col}`" : "\"{$col}\"",
                        array_keys($rowArray)
                    );
                    $values = array_map(function ($val) use ($pdo) {
                        if ($val === null) {
                            return 'NULL';
                        }
                        if (is_bool($val)) {
                            return $val ? '1' : '0';
                        }
                        if (is_int($val) || is_float($val)) {
                            return (string) $val;
                        }

                        return $pdo->quote((string) $val);
                    }, array_values($rowArray));

                    $lines[] = sprintf(
                        'INSERT INTO %s (%s) VALUES (%s);',
                        $quotedTable,
                        implode(', ', $columns),
                        implode(', ', $values)
                    );
                }
            });

            $lines[] = '';
        }

        if ($driver === 'mysql') {
            $lines[] = 'SET FOREIGN_KEY_CHECKS=1;';
        }

        return implode("\n", $lines);
    }
}
