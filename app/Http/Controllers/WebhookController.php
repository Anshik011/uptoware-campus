<?php

namespace App\Http\Controllers;

use App\Models\College;
use App\Models\FeePayment;
use App\Models\InstitutionIntegration;
use App\Models\Scopes\TenantScope;
use App\Models\StudentFeeAccount;
use App\Services\IntegrationService;
use App\Support\SequenceGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WebhookController extends Controller
{
    public function razorpay(Request $request, College $college, IntegrationService $integrations): JsonResponse
    {
        $integration = InstitutionIntegration::withoutGlobalScope(TenantScope::class)
            ->where('college_id', $college->id)
            ->first();

        $webhookSecret = $integration?->getRazorpayWebhookSecret();
        if (! $integration || ! $integration->razorpay_enabled || empty($webhookSecret)) {
            return response()->json(['error' => 'Razorpay webhook not configured.'], 400);
        }

        $signature = $request->header('X-Razorpay-Signature', '');
        $rawBody = $request->getContent();
        $expectedSignature = hash_hmac('sha256', $rawBody, $webhookSecret);

        if (empty($signature) || ! hash_equals($expectedSignature, $signature)) {
            return response()->json(['error' => 'Invalid webhook signature.'], 400);
        }

        $payload = $request->json()->all();
        $event = $payload['event'] ?? '';
        if (! in_array($event, ['payment.captured', 'order.paid'], true)) {
            return response()->json(['status' => 'ignored']);
        }

        $paymentEntity = $payload['payload']['payment']['entity'] ?? [];
        $razorpayPaymentId = $paymentEntity['id'] ?? null;
        $amountPaise = (int) ($paymentEntity['amount'] ?? 0);
        $accountId = (int) ($paymentEntity['notes']['student_fee_account_id'] ?? 0);

        if (! $razorpayPaymentId || $amountPaise <= 0 || $accountId <= 0) {
            return response()->json(['error' => 'Missing payment details or account reference.'], 422);
        }

        $amountInr = round($amountPaise / 100, 2);

        $result = DB::transaction(function () use ($college, $accountId, $razorpayPaymentId, $amountInr): array {
            $alreadyExists = FeePayment::withoutGlobalScope(TenantScope::class)
                ->where('college_id', $college->id)
                ->where('transaction_ref', $razorpayPaymentId)
                ->exists();

            if ($alreadyExists) {
                return ['status' => 'already_processed'];
            }

            $account = StudentFeeAccount::withoutGlobalScope(TenantScope::class)
                ->with('student')
                ->where('college_id', $college->id)
                ->where('id', $accountId)
                ->lockForUpdate()
                ->first();

            if (! $account) {
                return ['status' => 'account_not_found'];
            }

            $appliedAmount = min($amountInr, (float) $account->balance_amount);
            $payment = FeePayment::create([
                'college_id' => $college->id,
                'student_fee_account_id' => $account->id,
                'student_id' => $account->student_id,
                'receipt_no' => SequenceGenerator::format('RCPT', 'fee_receipt', $college->id, 4),
                'amount' => $appliedAmount,
                'payment_mode' => 'UPI',
                'transaction_ref' => $razorpayPaymentId,
                'payment_date' => now()->toDateString(),
                'status' => 'Completed',
                'remarks' => 'Online payment via Razorpay',
            ]);

            $newPaid = $account->paid_amount + $appliedAmount;
            $newBalance = max(0, $account->total_amount - $account->concession_amount - $account->scholarship_amount + $account->late_penalty - $newPaid);

            $account->update([
                'paid_amount' => $newPaid,
                'balance_amount' => $newBalance,
                'status' => $newBalance <= 0 ? 'Paid' : 'Partial',
            ]);

            return [
                'status' => 'processed',
                'payment' => $payment,
                'student' => $account->student,
            ];
        });

        if (($result['status'] ?? '') === 'account_not_found') {
            return response()->json(['error' => 'Fee account not found.'], 404);
        }

        if (($result['status'] ?? '') === 'processed' && ! empty($result['student'])) {
            $student = $result['student'];
            $payment = $result['payment'];
            $integrations->sendNotification(
                $college->id,
                $student->full_name,
                $student->email,
                'Email',
                "Fee Payment Receipt {$payment->receipt_no}",
                "Dear {$student->full_name}, we received Rs. {$payment->amount} via Razorpay (Ref: {$razorpayPaymentId}). Receipt No: {$payment->receipt_no}."
            );
        }

        return response()->json(['status' => $result['status']]);
    }
}
