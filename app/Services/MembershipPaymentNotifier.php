<?php

namespace App\Services;

use App\Models\PaymentTransaction;

class MembershipPaymentNotifier
{
    public function __construct(private SiteMailer $mailer)
    {
    }

    public function send(PaymentTransaction $payment): void
    {
        $amount = $payment->currency.' '.number_format((float) $payment->amount, 2);
        $paymentId = $payment->gateway_payment_id ?: 'test payment';
        $invoiceDetails = "Invoice/payment reference: {$paymentId}\nPaid at: ".optional($payment->paid_at)->format('d M Y, h:i A');
        $this->mailer->send(
            $payment->user->email,
            'Payment received - Kshatriya Connect',
            "Hello {$payment->user->name},\n\nYour membership payment of {$amount} has been received for {$payment->community->name}. Your membership is awaiting admin approval.\n\n{$invoiceDetails}",
        );

        $adminAddress = $this->mailer->adminAddress();
        if ($adminAddress) {
            $this->mailer->send(
                $adminAddress,
                'Membership payment received',
                "Member: {$payment->user->name}\nEmail: {$payment->user->email}\nCommunity: {$payment->community->name}\nAmount: {$amount}\n{$invoiceDetails}",
            );
        }
    }
}
