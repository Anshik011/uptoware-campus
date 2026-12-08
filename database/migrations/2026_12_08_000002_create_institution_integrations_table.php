<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('institution_integrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->unique()->constrained('colleges')->cascadeOnDelete();

            // Razorpay
            $table->boolean('razorpay_enabled')->default(false);
            $table->string('razorpay_key_id')->nullable();
            $table->text('razorpay_key_secret_encrypted')->nullable();
            $table->text('razorpay_webhook_secret_encrypted')->nullable();

            // Meta WhatsApp Cloud API
            $table->boolean('whatsapp_enabled')->default(false);
            $table->string('whatsapp_phone_number_id')->nullable();
            $table->text('whatsapp_access_token_encrypted')->nullable();
            $table->string('whatsapp_default_template')->default('hello_world');

            // SMTP Email
            $table->boolean('smtp_enabled')->default(false);
            $table->string('smtp_host')->nullable();
            $table->integer('smtp_port')->default(587);
            $table->string('smtp_username')->nullable();
            $table->text('smtp_password_encrypted')->nullable();
            $table->string('smtp_encryption', 10)->default('tls');
            $table->string('smtp_from_name')->nullable();
            $table->string('smtp_from_email')->nullable();

            $table->timestamps();
        });

        Schema::table('notification_logs', function (Blueprint $table) {
            $table->string('status', 40)->default('Sent')->change();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('institution_integrations');
    }
};
