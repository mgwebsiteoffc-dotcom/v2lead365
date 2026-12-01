<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Log;
use Throwable;

class OtpService
{
    public function __construct(protected WhatifyService $whatify) {}

    /**
     * Generate and store OTP for a user
     */
    public function generateOtp(User $user): string
    {
        $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $user->update([
            'otp' => bcrypt($otp),
            'otp_expires_at' => now()->addMinutes(10),
        ]);

        return $otp;
    }

    /**
     * Verify OTP for a user
     */
    public function verifyOtp(User $user, string $otp): bool
    {
        if (!$user->otp || !$user->otp_expires_at) {
            return false;
        }

        if ($user->otp_expires_at->isPast()) {
            return false;
        }

        if (!password_verify($otp, $user->otp)) {
            return false;
        }

        // Clear OTP after successful verification
        $user->update([
            'otp' => null,
            'otp_expires_at' => null,
            'phone_verified_at' => now(),
        ]);

        return true;
    }

    /**
     * Invalidate any pending OTP for a phone number, forcing a fresh send.
     */
    public function invalidateOtp(string $phone): void
    {
        User::where('phone', $phone)->update([
            'otp' => null,
            'otp_expires_at' => null,
        ]);
    }

    /**
     * Send OTP via WhatsApp (Whatify WhatsApp Cloud API)
     */
    public function sendOtp(string $phone, string $otp): bool
    {
        try {
            Log::info("OTP for {$phone}: {$otp}");
        } catch (Throwable) {
            // Logging issues should not block local authentication.
        }

        return $this->sendViaWhatify($phone, $otp);
    }

    /**
     * Send OTP via Whatify WhatsApp Cloud API
     */
    protected function sendViaWhatify(string $phone, string $otp): bool
    {
        $apiKey = config('leadflow.whatsapp.whatify_api_key', '');
        $template = config('leadflow.whatsapp.whatify_otp_template', 'otp_auth');

        if (!$apiKey) {
            Log::warning('Whatify API key not configured; skipping WhatsApp OTP send.');
            return false;
        }

        $formattedPhone = '91' . $this->formatPhone($phone);

        // One transient-failure retry: a dropped connection or a momentary
        // provider hiccup on the first attempt shouldn't force the user to
        // manually hit "resend" to get a message that would have gone
        // through anyway.
        for ($attempt = 1; $attempt <= 2; $attempt++) {
            $result = $this->whatify->sendTemplate($apiKey, $formattedPhone, $template, [$otp]);

            if ($result['success']) {
                return true;
            }

            Log::error('Whatify OTP send failed', [
                'phone' => $formattedPhone,
                'attempt' => $attempt,
                'message' => $result['message'],
            ]);
        }

        return false;
    }

    /**
     * Format phone number for India
     */
    public function formatPhone(string $phone): string
    {
        // Remove all non-numeric characters
        $phone = preg_replace('/[^0-9]/', '', $phone);

        // Remove leading 0 or +91
        if (str_starts_with($phone, '91') && strlen($phone) === 12) {
            $phone = substr($phone, 2);
        }
        if (str_starts_with($phone, '0') && strlen($phone) === 11) {
            $phone = substr($phone, 1);
        }

        return $phone;
    }

    /**
     * Validate Indian phone number
     */
    public function isValidIndianPhone(string $phone): bool
    {
        $phone = $this->formatPhone($phone);
        return preg_match('/^[6-9]\d{9}$/', $phone) === 1;
    }
}
