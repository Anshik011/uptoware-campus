<?php

namespace App\Services;

use App\Models\InstitutionIntegration;
use App\Models\NotificationLog;
use App\Models\Scopes\TenantScope;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

class IntegrationService
{
    public function forCollege(?int $collegeId): ?InstitutionIntegration
    {
        if (! $collegeId) {
            return null;
        }

        return InstitutionIntegration::withoutGlobalScope(TenantScope::class)
            ->where('college_id', $collegeId)
            ->first();
    }

    public function sendNotification(
        ?int $collegeId,
        string $recipientName,
        string $recipientContact,
        string $channel,
        string $subject,
        string $message
    ): NotificationLog {
        $integration = $this->forCollege($collegeId);
        $status = 'Skipped - Not Configured';

        if ($channel === 'Email') {
            $status = $this->dispatchEmail($integration, $recipientContact, $subject, $message);
        } elseif ($channel === 'WhatsApp') {
            $status = $this->dispatchWhatsApp($integration, $recipientContact, $message);
        }

        return NotificationLog::create([
            'college_id' => $collegeId,
            'recipient_name' => $recipientName,
            'recipient_contact' => $recipientContact,
            'channel' => $channel,
            'subject' => $subject,
            'message' => $message,
            'status' => $status,
            'sent_at' => $status === 'Sent' ? now() : null,
        ]);
    }

    public function dispatchEmail(?InstitutionIntegration $integration, string $toEmail, string $subject, string $body): string
    {
        if (! $integration || ! $integration->smtp_enabled || empty($integration->smtp_host) || empty($toEmail)) {
            return 'Skipped - Not Configured';
        }

        try {
            $mailerName = 'tenant_smtp_' . $integration->college_id;
            Config::set("mail.mailers.{$mailerName}", [
                'transport' => 'smtp',
                'host' => $integration->smtp_host,
                'port' => $integration->smtp_port ?: 587,
                'encryption' => $integration->smtp_encryption ?: 'tls',
                'username' => $integration->smtp_username,
                'password' => $integration->getSmtpPassword(),
                'timeout' => 10,
            ]);

            $fromAddress = $integration->smtp_from_email ?: 'noreply@campus.uptoware.com';
            $fromName = $integration->smtp_from_name ?: 'Uptoware Campus';

            Mail::mailer($mailerName)->raw($body, function ($msg) use ($toEmail, $subject, $fromAddress, $fromName): void {
                $msg->to($toEmail)
                    ->from($fromAddress, $fromName)
                    ->subject($subject);
            });

            return 'Sent';
        } catch (\Throwable) {
            return 'Failed';
        }
    }

    public function dispatchWhatsApp(?InstitutionIntegration $integration, string $toPhone, string $message): string
    {
        if (! $integration || ! $integration->whatsapp_enabled || empty($integration->whatsapp_phone_number_id)) {
            return 'Skipped - Not Configured';
        }

        $token = $integration->getWhatsappAccessToken();
        if (empty($token) || empty($toPhone)) {
            return 'Skipped - Not Configured';
        }

        try {
            $phone = preg_replace('/\D+/', '', $toPhone);
            if (strlen($phone) === 10) {
                $phone = '91' . $phone;
            }

            $response = Http::timeout(10)
                ->withToken($token)
                ->post("https://graph.facebook.com/v20.0/{$integration->whatsapp_phone_number_id}/messages", [
                    'messaging_product' => 'whatsapp',
                    'to' => $phone,
                    'type' => 'text',
                    'text' => ['body' => $message],
                ]);

            return $response->successful() ? 'Sent' : 'Failed';
        } catch (\Throwable) {
            return 'Failed';
        }
    }
}
