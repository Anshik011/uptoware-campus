<?php

namespace App\Http\Controllers;

use App\Models\ChartOfAccount;
use App\Models\Course;
use App\Models\Department;
use App\Models\DepartmentBudget;
use App\Models\FeePayment;
use App\Models\FeeStructure;
use App\Models\FinancialVoucher;
use App\Models\FixedAsset;
use App\Models\InventoryItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequisition;
use App\Models\Student;
use App\Models\StudentFeeAccount;
use App\Models\TransportAllocation;
use App\Models\Vendor;
use App\Services\IntegrationService;
use App\Services\PdfService;
use App\Support\SequenceGenerator;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FeeFinanceController extends Controller
{
    // Module 10: Fee & Student Accounts
    public function fees(Request $request): View
    {
        $structures = FeeStructure::with('course')->get();
        $accounts = StudentFeeAccount::with(['student.course', 'payments'])
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = $request->search;
                $q->whereHas('student', fn ($sq) => $sq->where('full_name', 'like', "%{$s}%")->orWhere('unique_student_id', 'like', "%{$s}%"));
            })
            ->latest()
            ->paginate(25, ['*'], 'accounts_page')
            ->withQueryString();
        $payments = FeePayment::with('student')
            ->when($request->filled('search'), fn ($q) => $q->where('receipt_no', 'like', '%' . $request->search . '%'))
            ->latest()
            ->paginate(25, ['*'], 'payments_page')
            ->withQueryString();
        $courses = Course::all();
        $students = Student::where('status', 'Active')->get();

        return view('fees.index', compact('structures', 'accounts', 'payments', 'courses', 'students'));
    }

    public function storeFeeStructure(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'course_id' => 'required|exists:courses,id',
            'semester' => 'required|integer|min:1|max:12',
            'category' => 'required|in:All,General,OBC,SC,ST,EWS',
            'billing_cycle' => 'nullable|in:Semester,Monthly,Quarterly,Annual',
            'admission_fee' => 'numeric|min:0',
            'tuition_fee' => 'numeric|min:0',
            'exam_fee' => 'numeric|min:0',
            'library_fee' => 'numeric|min:0',
            'lab_fee' => 'numeric|min:0',
            'hostel_fee' => 'numeric|min:0',
            'transport_fee' => 'numeric|min:0',
            'misc_fee' => 'numeric|min:0',
        ]);
        $data['billing_cycle'] = $data['billing_cycle'] ?? 'Semester';
        $data['total_fee'] = ($data['admission_fee'] ?? 0) + ($data['tuition_fee'] ?? 0) + ($data['exam_fee'] ?? 0)
            + ($data['library_fee'] ?? 0) + ($data['lab_fee'] ?? 0) + ($data['hostel_fee'] ?? 0)
            + ($data['transport_fee'] ?? 0) + ($data['misc_fee'] ?? 0);

        FeeStructure::create($data);

        return back()->with('success', 'Fee structure created (Total: ₹' . number_format($data['total_fee'], 2) . ').');
    }

    public function updateFeeStructure(Request $request, FeeStructure $structure): RedirectResponse
    {
        $data = $request->validate([
            'tuition_fee' => 'required|numeric|min:0',
            'exam_fee' => 'nullable|numeric|min:0',
            'library_fee' => 'nullable|numeric|min:0',
            'lab_fee' => 'nullable|numeric|min:0',
            'misc_fee' => 'nullable|numeric|min:0',
        ]);
        $data['total_fee'] = ($structure->admission_fee ?? 0) + $data['tuition_fee']
            + ($data['exam_fee'] ?? $structure->exam_fee)
            + ($data['library_fee'] ?? $structure->library_fee)
            + ($data['lab_fee'] ?? $structure->lab_fee)
            + ($structure->hostel_fee ?? 0)
            + ($structure->transport_fee ?? 0)
            + ($data['misc_fee'] ?? $structure->misc_fee);
        $structure->update($data);

        return back()->with('success', 'Fee structure updated.');
    }

    public function deleteFeeStructure(FeeStructure $structure): RedirectResponse
    {
        if (StudentFeeAccount::where('fee_structure_id', $structure->id)->exists()) {
            return back()->withErrors(['delete' => 'Cannot delete fee structure linked to student fee accounts.']);
        }
        $structure->delete();

        return back()->with('success', 'Fee structure deleted.');
    }

    public function bulkGenerateFees(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'fee_structure_id' => 'required|exists:fee_structures,id',
            'due_date' => 'required|date',
            'sibling_discount_pct' => 'nullable|numeric|min:0|max:50',
            'include_transport' => 'nullable|boolean',
        ]);

        $structure = FeeStructure::findOrFail($data['fee_structure_id']);
        $discountPct = (float) ($data['sibling_discount_pct'] ?? 0);
        $includeTransport = $request->boolean('include_transport');

        $created = DB::transaction(function () use ($structure, $data, $discountPct, $includeTransport): int {
            $students = Student::where('course_id', $structure->course_id)
                ->where('status', 'Active')
                ->get();

            $count = 0;
            foreach ($students as $student) {
                $base = (float) $structure->total_fee;
                $transportFee = 0;
                if ($includeTransport) {
                    $alloc = TransportAllocation::with('route')
                        ->where('student_id', $student->id)
                        ->where('status', 'Active')
                        ->first();
                    $transportFee = (float) ($alloc?->route?->monthly_fee ?? 0);
                }

                $gross = $base + $transportFee;
                $concession = round($gross * ($discountPct / 100), 2);
                $net = max(0, $gross - $concession);

                StudentFeeAccount::create([
                    'college_id' => $student->college_id,
                    'student_id' => $student->id,
                    'fee_structure_id' => $structure->id,
                    'total_amount' => $gross,
                    'concession_amount' => $concession,
                    'paid_amount' => 0,
                    'balance_amount' => $net,
                    'due_date' => $data['due_date'],
                    'status' => $net <= 0 ? 'Paid' : 'Pending',
                ]);
                $count++;
            }

            return $count;
        });

        return back()->with('success', "Generated {$structure->billing_cycle} fee accounts for {$created} active student(s).");
    }

    public function collectFee(Request $request, StudentFeeAccount $account, IntegrationService $integrations): RedirectResponse
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:1|max:' . max(1, $account->balance_amount),
            'payment_mode' => 'required|in:UPI,Card,NetBanking,Cash,Cheque,DD',
            'transaction_ref' => 'nullable|string|max:80',
            'remarks' => 'nullable|string',
        ]);

        $payment = DB::transaction(function () use ($account, $data): FeePayment {
            $lockedAccount = StudentFeeAccount::where('id', $account->id)->lockForUpdate()->firstOrFail();
            $collegeId = $lockedAccount->college_id ?? app(TenantContext::class)->getCollegeId();

            $payment = FeePayment::create([
                'college_id' => $collegeId,
                'student_fee_account_id' => $lockedAccount->id,
                'student_id' => $lockedAccount->student_id,
                'receipt_no' => SequenceGenerator::format('RCPT', 'fee_receipt', $collegeId, 4),
                'amount' => $data['amount'],
                'payment_mode' => $data['payment_mode'],
                'transaction_ref' => ($data['transaction_ref'] ?? null) ?: SequenceGenerator::format('TXN', 'fee_txn', $collegeId, 6, false),
                'payment_date' => now()->toDateString(),
                'status' => 'Completed',
                'remarks' => $data['remarks'] ?? null,
            ]);

            $newPaid = $lockedAccount->paid_amount + $data['amount'];
            $newBalance = max(0, $lockedAccount->total_amount - $lockedAccount->concession_amount - $lockedAccount->scholarship_amount + $lockedAccount->late_penalty - $newPaid);

            $lockedAccount->update([
                'paid_amount' => $newPaid,
                'balance_amount' => $newBalance,
                'status' => $newBalance <= 0 ? 'Paid' : 'Partial',
            ]);

            return $payment;
        });

        $student = $account->student;
        if ($student && $student->email) {
            $integrations->sendNotification(
                $payment->college_id,
                $student->full_name,
                $student->email,
                'Email',
                "Fee Receipt {$payment->receipt_no}",
                "Dear {$student->full_name}, payment of Rs. {$payment->amount} received. Receipt No: {$payment->receipt_no}."
            );
        }

        return back()->with('success', "Fee collected! Receipt #{$payment->receipt_no} generated.");
    }

    public function feeReceipt(FeePayment $payment): View
    {
        $this->authorize('view', $payment);
        $payment->load(['student.course.department.college', 'feeAccount']);

        return view('fees.receipt', compact('payment'));
    }

    public function feeReceiptPdf(FeePayment $payment, PdfService $pdf)
    {
        $this->authorize('view', $payment);
        $payment->load(['student.course.department.college', 'feeAccount']);

        return $pdf->download('pdf.fee_receipt', compact('payment'), "receipt_{$payment->receipt_no}.pdf");
    }

    public function exportFeeRegisterCsv(Request $request): StreamedResponse
    {
        $month = (int) $request->input('month', now()->month);
        $year = (int) $request->input('year', now()->year);

        $payments = FeePayment::with(['student.course'])
            ->whereYear('payment_date', $year)
            ->whereMonth('payment_date', $month)
            ->orderBy('payment_date')
            ->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"fee_register_{$year}_{$month}.csv\"",
        ];

        return response()->stream(function () use ($payments) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Date', 'Receipt No', 'Student ID', 'Student Name', 'Course', 'Payment Mode', 'Transaction Ref', 'Amount (INR)']);
            foreach ($payments as $p) {
                fputcsv($handle, [
                    $p->payment_date,
                    $p->receipt_no,
                    $p->student?->unique_student_id,
                    $p->student?->full_name,
                    $p->student?->course?->code,
                    $p->payment_mode,
                    $p->transaction_ref,
                    number_format((float) $p->amount, 2, '.', ''),
                ]);
            }
            fclose($handle);
        }, 200, $headers);
    }

    // Module 11: College Finance & Accounting
    public function finance(Request $request): View
    {
        $accounts = ChartOfAccount::orderBy('code')->get();
        $vouchers = FinancialVoucher::with(['debitAccount', 'creditAccount', 'department'])
            ->when($request->filled('search'), fn ($q) => $q->where('voucher_no', 'like', '%' . $request->search . '%')->orWhere('narration', 'like', '%' . $request->search . '%'))
            ->latest()
            ->paginate(25)
            ->withQueryString();
        $budgets = DepartmentBudget::with('department')->get();
        $assets = FixedAsset::with('department')->get();
        $departments = Department::all();

        $totalIncome = $accounts->where('account_type', 'Income')->sum('balance');
        $totalExpense = $accounts->where('account_type', 'Expense')->sum('balance');
        $totalAssets = $accounts->where('account_type', 'Asset')->sum('balance');

        return view('finance.index', compact('accounts', 'vouchers', 'budgets', 'assets', 'departments', 'totalIncome', 'totalExpense', 'totalAssets'));
    }

    public function exportVoucherRegisterCsv(Request $request): StreamedResponse
    {
        $month = (int) $request->input('month', now()->month);
        $year = (int) $request->input('year', now()->year);

        $vouchers = FinancialVoucher::with(['debitAccount', 'creditAccount'])
            ->whereYear('voucher_date', $year)
            ->whereMonth('voucher_date', $month)
            ->orderBy('voucher_date')
            ->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"voucher_gst_tds_register_{$year}_{$month}.csv\"",
        ];

        return response()->stream(function () use ($vouchers) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Voucher No', 'Date', 'Type', 'Debit Account', 'Credit Account', 'Amount (INR)', 'GST (INR)', 'TDS (INR)', 'Narration']);
            foreach ($vouchers as $v) {
                fputcsv($handle, [
                    $v->voucher_no,
                    $v->voucher_date,
                    $v->voucher_type,
                    $v->debitAccount?->name,
                    $v->creditAccount?->name,
                    number_format((float) $v->amount, 2, '.', ''),
                    number_format((float) $v->gst_amount, 2, '.', ''),
                    number_format((float) $v->tds_amount, 2, '.', ''),
                    $v->narration,
                ]);
            }
            fclose($handle);
        }, 200, $headers);
    }

    public function storeVoucher(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'voucher_type' => 'required|in:Payment,Receipt,Contra,Journal',
            'voucher_date' => 'required|date',
            'debit_account_id' => 'required|exists:chart_of_accounts,id',
            'credit_account_id' => 'required|exists:chart_of_accounts,id|different:debit_account_id',
            'amount' => 'required|numeric|min:1',
            'gst_amount' => 'nullable|numeric|min:0',
            'tds_amount' => 'nullable|numeric|min:0',
            'department_id' => 'nullable|exists:departments,id',
            'narration' => 'required|string',
        ]);

        $voucher = DB::transaction(function () use ($data): FinancialVoucher {
            $debitAccount = ChartOfAccount::where('id', $data['debit_account_id'])->lockForUpdate()->firstOrFail();
            $creditAccount = ChartOfAccount::where('id', $data['credit_account_id'])->lockForUpdate()->firstOrFail();
            $collegeId = $debitAccount->college_id ?? app(TenantContext::class)->getCollegeId();

            $voucher = FinancialVoucher::create([
                'college_id' => $collegeId,
                'voucher_no' => SequenceGenerator::format('VCH', 'voucher', $collegeId, 4),
                'voucher_type' => $data['voucher_type'],
                'voucher_date' => $data['voucher_date'],
                'debit_account_id' => $debitAccount->id,
                'credit_account_id' => $creditAccount->id,
                'amount' => $data['amount'],
                'gst_amount' => $data['gst_amount'] ?? 0,
                'tds_amount' => $data['tds_amount'] ?? 0,
                'department_id' => $data['department_id'] ?? null,
                'narration' => $data['narration'],
                'created_by' => Auth::id(),
            ]);

            $amount = (float) $data['amount'];

            // Double-entry accounting rules:
            // Asset & Expense increase on Debit (+), decrease on Credit (-)
            // Liability, Income & Equity increase on Credit (+), decrease on Debit (-)
            if (in_array($debitAccount->account_type, ['Asset', 'Expense'], true)) {
                $debitAccount->increment('balance', $amount);
            } else {
                $debitAccount->decrement('balance', $amount);
            }

            if (in_array($creditAccount->account_type, ['Liability', 'Income', 'Equity'], true)) {
                $creditAccount->increment('balance', $amount);
            } else {
                $creditAccount->decrement('balance', $amount);
            }

            return $voucher;
        });

        return back()->with('success', "Voucher {$voucher->voucher_no} posted to General Ledger.");
    }

    // Module 16: Procurement & Inventory
    public function procurement(): View
    {
        $vendors = Vendor::all();
        $requisitions = PurchaseRequisition::with(['department', 'requester'])->latest()->get();
        $orders = PurchaseOrder::with(['vendor', 'requisition'])->latest()->get();
        $inventory = InventoryItem::with('department')->get();
        $departments = Department::all();

        return view('procurement.index', compact('vendors', 'requisitions', 'orders', 'inventory', 'departments'));
    }

    public function storeRequisition(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'department_id' => 'required|exists:departments,id',
            'item_description' => 'required|string|max:255',
            'quantity' => 'required|integer|min:1',
            'estimated_cost' => 'required|numeric|min:1',
        ]);
        $collegeId = app(TenantContext::class)->getCollegeId();
        $data['req_no'] = SequenceGenerator::format('PR', 'purchase_req', $collegeId, 4);
        $data['requested_by'] = Auth::id();
        PurchaseRequisition::create($data);

        return back()->with('success', 'Purchase requisition submitted.');
    }

    public function storePurchaseOrder(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'vendor_id' => 'required|exists:vendors,id',
            'purchase_requisition_id' => 'nullable|exists:purchase_requisitions,id',
            'order_date' => 'required|date',
            'total_amount' => 'required|numeric|min:1',
        ]);
        $collegeId = app(TenantContext::class)->getCollegeId();
        $data['po_no'] = SequenceGenerator::format('PO', 'purchase_po', $collegeId, 4);
        PurchaseOrder::create($data);

        if (! empty($data['purchase_requisition_id'])) {
            PurchaseRequisition::where('id', $data['purchase_requisition_id'])->update(['status' => 'PO Created']);
        }

        return back()->with('success', "Purchase Order {$data['po_no']} issued.");
    }
}
