<?php

namespace App\Models;

use Illuminate\Support\Facades\Crypt;

class InstitutionIntegration extends BaseModel
{
    protected function casts(): array
    {
        return [
            'razorpay_enabled' => 'boolean',
            'whatsapp_enabled' => 'boolean',
            'smtp_enabled' => 'boolean',
            'smtp_port' => 'integer',
        ];
    }

    public function getRazorpayKeySecret(): ?string
    {
        return $this->decryptValue($this->razorpay_key_secret_encrypted);
    }

    public function getRazorpayWebhookSecret(): ?string
    {
        return $this->decryptValue($this->razorpay_webhook_secret_encrypted);
    }

    public function getWhatsappAccessToken(): ?string
    {
        return $this->decryptValue($this->whatsapp_access_token_encrypted);
    }

    public function getSmtpPassword(): ?string
    {
        return $this->decryptValue($this->smtp_password_encrypted);
    }

    protected function decryptValue(?string $encrypted): ?string
    {
        if (empty($encrypted)) {
            return null;
        }

        try {
            return Crypt::decryptString($encrypted);
        } catch (\Throwable) {
            return null;
        }
    }
}
