<?php

namespace App\Services;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Throwable;

class SiteMailer
{
    public function adminAddress(): ?string
    {
        return config('mail.admin_address') ?: config('mail.from.address');
    }

    public function send(string $recipient, string $subject, string $body, ?string $replyTo = null): bool
    {
        if (! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            Log::warning('Email notification skipped because the recipient is invalid.', [
                'recipient' => $recipient,
                'subject' => $subject,
            ]);

            return false;
        }

        try {
            Mail::raw($body, function ($message) use ($recipient, $subject, $replyTo): void {
                $message->to($recipient)->subject($subject);
                if ($replyTo) {
                    $message->replyTo($replyTo);
                }
            });

            return true;
        } catch (Throwable $exception) {
            report($exception);

            Log::error('Email notification could not be delivered.', [
                'recipient' => $recipient,
                'subject' => $subject,
                'mailer' => config('mail.default'),
                'smtp_host' => config('mail.mailers.smtp.host'),
                'smtp_port' => config('mail.mailers.smtp.port'),
                'error' => $exception->getMessage(),
            ]);

            // Email must not roll back a completed registration/payment/action.
            return false;
        }
    }
}
