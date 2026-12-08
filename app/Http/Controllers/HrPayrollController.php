<?php

namespace App\Http\Controllers;

use App\Models\College;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeEvaluation;
use App\Models\EmployeeLeave;
use App\Models\Payroll;
use App\Models\Role;
use App\Models\SalaryStructure;
use App\Models\User;
use App\Services\PdfService;
use App\Support\SequenceGenerator;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HrPayrollController extends Controller
{
    public function index(Request $request): View
    {
        $employees = Employee::with(['department', 'college', 'salaryStructure'])
            ->when($request->filled('search'), fn ($q) => $q->where('full_name', 'like', '%' . $request->search . '%')->orWhere('staff_id', 'like', '%' . $request->search . '%'))
            ->latest()
            ->paginate(25)
            ->withQueryString();
        $leaves = EmployeeLeave::with('employee')->latest()->get();
        $evaluations = EmployeeEvaluation::with('employee')->latest()->get();
        $departments = Department::all();
        $colleges = Auth::user()->isPlatformAdmin()
            ? College::all()
            : College::where('id', Auth::user()->college_id)->get();

        return view('hr.index', compact('employees', 'leaves', 'evaluations', 'departments', 'colleges'));
    }

    public function updateEmployee(Request $request, Employee $employee): RedirectResponse
    {
        $data = $request->validate([
            'designation' => 'required|string|max:100',
            'status' => 'required|in:Active,On Leave,Resigned',
            'basic_salary' => 'required|numeric|min:5000',
        ]);
        $employee->update($data);

        return back()->with('success', "Employee {$employee->full_name} updated.");
    }

    public function deleteEmployee(Employee $employee): RedirectResponse
    {
        if (Payroll::where('employee_id', $employee->id)->exists()) {
            return back()->withErrors(['delete' => 'Cannot delete employee with processed payroll records. Mark as Resigned instead.']);
        }
        $employee->delete();

        return back()->with('success', 'Employee record deleted.');
    }

    public function storeEmployee(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'college_id' => 'required|exists:colleges,id',
            'department_id' => 'nullable|exists:departments,id',
            'full_name' => 'required|string|max:255',
            'email' => 'required|email|unique:employees,email',
            'phone' => 'required|string|max:20',
            'employee_type' => 'required|in:Faculty,Non-Teaching,Admin',
            'role' => 'nullable|in:staff,faculty,accountant,librarian,institution_admin,super_admin',
            'designation' => 'required|string|max:100',
            'qualification' => 'nullable|string|max:255',
            'experience_years' => 'integer|min:0|max:50',
            'joining_date' => 'required|date',
            'basic_salary' => 'required|numeric|min:5000',
        ]);

        $actor = Auth::user();
        $collegeId = $actor->isPlatformAdmin()
            ? (int) $data['college_id']
            : (int) ($actor->college_id ?? app(TenantContext::class)->getCollegeId());

        $requestedRole = $data['role'] ?? ($data['employee_type'] === 'Faculty' ? 'faculty' : 'staff');
        if ($requestedRole === 'super_admin' && ! $actor->isPlatformAdmin()) {
            abort(403, 'Only Platform Super Admins can assign the Platform Super Admin role.');
        }

        $role = Role::where('slug', $requestedRole)->first();
        $tempPassword = null;

        $emp = DB::transaction(function () use ($data, $collegeId, $role, &$tempPassword): Employee {
            $user = User::where('email', $data['email'])->first();
            if (! $user) {
                $tempPassword = Str::password(12);
                $user = User::create([
                    'name' => $data['full_name'],
                    'email' => $data['email'],
                    'password' => Hash::make($tempPassword),
                    'role_id' => $role?->id,
                    'college_id' => $collegeId,
                    'phone' => $data['phone'],
                    'status' => 'Active',
                    'must_change_password' => true,
                ]);
            }

            $prefix = $data['employee_type'] === 'Faculty' ? 'FAC' : 'STF';
            $payload = collect($data)->except(['role'])->all();
            $payload['college_id'] = $collegeId;
            $payload['staff_id'] = SequenceGenerator::format($prefix, 'staff_' . strtolower($prefix), $collegeId, 3, false);
            $payload['user_id'] = $user->id;

            $emp = Employee::create($payload);

            SalaryStructure::create([
                'college_id' => $collegeId,
                'employee_id' => $emp->id,
                'basic_salary' => $emp->basic_salary,
                'hra' => round($emp->basic_salary * 0.20, 2),
                'da' => round($emp->basic_salary * 0.15, 2),
                'ta' => 3200,
                'pf_enabled' => true,
                'pt_enabled' => true,
                'tds_monthly' => $emp->basic_salary > 60000 ? 3500 : 800,
            ]);

            return $emp;
        });

        $msg = "Employee {$emp->full_name} ({$emp->staff_id}) registered with role '{$requestedRole}'.";
        if ($tempPassword !== null) {
            $msg .= " Temporary password (shown once): {$tempPassword}";
        }

        return back()->with('success', $msg);
    }

    public function updateLeave(Request $request, EmployeeLeave $leave): RedirectResponse
    {
        $status = $request->validate(['status' => 'required|in:Approved,Rejected'])['status'];
        $leave->update(['status' => $status, 'approved_by' => Auth::id()]);

        return back()->with('success', "Leave request {$status}.");
    }

    // Module 13: Payroll
    public function payroll(Request $request): View
    {
        $month = (int) $request->input('month', now()->month);
        $year = (int) $request->input('year', now()->year);
        $payrolls = Payroll::with('employee.department')->where('month', $month)->where('year', $year)->get();
        $allPayrolls = Payroll::with('employee')->latest()->paginate(25)->withQueryString();

        return view('hr.payroll', compact('payrolls', 'allPayrolls', 'month', 'year'));
    }

    public function processPayroll(Request $request): RedirectResponse
    {
        $month = (int) $request->input('month', now()->month);
        $year = (int) $request->input('year', now()->year);

        $count = DB::transaction(function () use ($month, $year): int {
            $employees = Employee::with('salaryStructure')->where('status', 'Active')->get();

            foreach ($employees as $emp) {
                $ss = $emp->salaryStructure;
                if (! $ss) {
                    continue;
                }
                $gross = $ss->basic_salary + $ss->hra + $ss->da + $ss->ta + $ss->special_allowance;
                $pf = $ss->pf_enabled ? round($ss->basic_salary * 0.12, 2) : 0;
                $esi = $ss->esi_enabled ? round($gross * 0.0075, 2) : 0;
                $pt = $ss->pt_enabled ? 200 : 0;
                $tds = $ss->tds_monthly;
                $net = $gross - ($pf + $esi + $pt + $tds);

                Payroll::updateOrCreate(
                    ['employee_id' => $emp->id, 'month' => $month, 'year' => $year],
                    [
                        'college_id' => $emp->college_id,
                        'working_days' => 26,
                        'gross_salary' => $gross,
                        'pf_amount' => $pf,
                        'esi_amount' => $esi,
                        'professional_tax' => $pt,
                        'tds_amount' => $tds,
                        'net_salary' => $net,
                        'status' => 'Paid',
                        'paid_at' => now()->toDateString(),
                        'bank_ref' => 'NEFT-' . $year . $month . '-' . $emp->id,
                    ]
                );
            }

            return $employees->count();
        });

        return back()->with('success', "Monthly payroll processed for {$month}/{$year} ({$count} employees).");
    }

    public function payslip(Payroll $payroll): View
    {
        $this->authorize('view', $payroll);
        $payroll->load('employee.department.college');

        return view('hr.payslip', compact('payroll'));
    }

    public function payslipPdf(Payroll $payroll, PdfService $pdf)
    {
        $this->authorize('view', $payroll);
        $payroll->load('employee.department.college');

        return $pdf->download('pdf.payslip', compact('payroll'), "payslip_{$payroll->employee->staff_id}_{$payroll->year}_{$payroll->month}.pdf");
    }

    public function exportPayrollCsv(Request $request): StreamedResponse
    {
        $month = (int) $request->input('month', now()->month);
        $year = (int) $request->input('year', now()->year);

        $payrolls = Payroll::with('employee.department')
            ->where('month', $month)
            ->where('year', $year)
            ->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"payroll_register_{$year}_{$month}.csv\"",
        ];

        return response()->stream(function () use ($payrolls) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Employee ID', 'Employee Name', 'Department', 'Gross Salary', 'PF', 'PT', 'TDS', 'Net Pay', 'Status']);
            foreach ($payrolls as $p) {
                fputcsv($handle, [
                    $p->employee?->staff_id,
                    $p->employee?->full_name,
                    $p->employee?->department?->name ?? 'Admin',
                    number_format((float) $p->gross_salary, 2, '.', ''),
                    number_format((float) $p->pf_amount, 2, '.', ''),
                    number_format((float) $p->professional_tax, 2, '.', ''),
                    number_format((float) $p->tds_amount, 2, '.', ''),
                    number_format((float) $p->net_salary, 2, '.', ''),
                    $p->status,
                ]);
            }
            fclose($handle);
        }, 200, $headers);
    }
}
