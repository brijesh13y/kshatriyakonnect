<?php

namespace App\Services;

use Illuminate\Support\Facades\Mail;
use Throwable;

class SiteMailer
{
    public function adminAddress(): ?string
    {
        return config('mail.admin_address') ?: config('mail.from.address');
    }

    public function send(string $recipient, string $subject, string $body, ?string $replyTo = null): void
    {
        try {
            Mail::raw($body, function ($message) use ($recipient, $subject, $replyTo): void {
                $message->to($recipient)->subject($subject);
                if ($replyTo) {
                    $message->replyTo($replyTo);
                }
            });
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
