<?php

namespace App\Http\Controllers;

use App\Models\Community;
use App\Models\CommunityPayoutRequest;
use App\Models\PaymentTransaction;
use App\Services\SiteMailer;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use YourVendor\RazorpayRoute\Models\CommunityPayment;

class CommunityPayoutController extends Controller
{
    public function communityIndex(Request $request, Community $community)
    {
        $this->authorizeCommunity($request, $community);
        $eligiblePayments = $this->eligiblePayments($community)->get();
        $recordedPayments = PaymentTransaction::query()
            ->where('community_id', $community->id)
            ->where('status', 'paid');
        $eligibleFrom = $eligiblePayments->pluck('paid_at')->filter()->map(fn ($date) => Carbon::parse($date))->min();
        $eligibleThrough = $eligiblePayments->pluck('paid_at')->filter()->map(fn ($date) => Carbon::parse($date))->max();
        $recordedPaymentFrom = ($recordedPaymentFromValue = (clone $recordedPayments)->min('paid_at'))
            ? Carbon::parse($recordedPaymentFromValue)
            : null;
        $recordedPaymentThrough = ($recordedPaymentThroughValue = (clone $recordedPayments)->max('paid_at'))
            ? Carbon::parse($recordedPaymentThroughValue)
            : null;
        $requests = CommunityPayoutRequest::with(['reviewer', 'items'])
            ->where('community_id', $community->id)->latest()->paginate(15);

        return view('payouts.community', [
            'community' => $community,
            'eligiblePayments' => $eligiblePayments,
            'recordedPaymentCount' => (clone $recordedPayments)->count(),
            'recordedPaymentAmount' => (clone $recordedPayments)->sum('amount'),
            'recordedPaymentFrom' => $recordedPaymentFrom,
            'recordedPaymentThrough' => $recordedPaymentThrough,
            'eligibleTotalAmount' => $eligiblePayments->sum('amount'),
            'eligiblePortalAmount' => $eligiblePayments->sum('platform_amount'),
            'eligibleAmount' => $eligiblePayments->sum('community_amount'),
            'eligibleFrom' => $eligibleFrom,
            'eligibleThrough' => $eligibleThrough,
            'settlementCutoff' => $this->businessDayCutoff((int) ($community->settlement_hold_business_days ?? 2)),
            'requests' => $requests,
        ]);
    }

    public function requestPayout(Request $request, Community $community, SiteMailer $mailer)
    {
        $this->authorizeCommunity($request, $community);
        $lastRequest = CommunityPayoutRequest::where('community_id', $community->id)
            ->whereNotIn('status', ['rejected', 'cancelled'])
            ->latest()->first();
        $minimumDays = match ($community->payout_frequency) {
            'daily' => 1,
            'weekly' => 7,
            default => 30,
        };
        abort_if($lastRequest && $lastRequest->created_at?->gt(now()->subDays($minimumDays)), 422, 'Your '.$community->payout_frequency.' payout window has not opened yet.');

        $payout = DB::transaction(function () use ($request, $community): CommunityPayoutRequest {
            $payments = $this->eligiblePayments($community)->lockForUpdate()->get();
            abort_if($payments->isEmpty(), 422, 'No community payments are eligible for payout yet.');

            $payout = CommunityPayoutRequest::create([
                'community_id' => $community->id,
                'requested_by' => $request->user()->id,
                'amount' => (int) $payments->sum('community_amount'),
                'currency' => 'INR',
                'status' => 'pending',
                'eligible_through' => $payments->min('paid_at'),
                'invoice_number' => 'CPR-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6)),
            ]);

            foreach ($payments as $payment) {
                $payout->items()->create([
                    'community_payment_id' => $payment->id,
                    'amount' => (int) $payment->community_amount,
                ]);
            }

            return $payout;
        });

        $payout->load(['community', 'requester']);
        $this->sendPayoutEmail($mailer, $payout, 'Payout request submitted',
            "Your payout request has been submitted for super-admin approval.\n\nStatus: Pending");
        if ($mailer->adminAddress()) {
            $mailer->send($mailer->adminAddress(), 'New community payout request', $this->payoutSummary($payout));
        }

        return back()->with('success', 'Payout request '.$payout->invoice_number.' submitted for super-admin approval.');
    }

    public function adminIndex(Request $request)
    {
        $communityId = $request->integer('community_id') ?: null;

        return view('payouts.admin', [
            'requests' => CommunityPayoutRequest::with(['community', 'requester', 'reviewer', 'items'])
                ->when($communityId, fn ($query) => $query->where('community_id', $communityId))
                ->latest()->paginate(20),
            'communityId' => $communityId,
        ]);
    }

    public function approve(Request $request, CommunityPayoutRequest $payout, SiteMailer $mailer)
    {
        abort_unless($payout->status === 'pending', 409, 'Only pending payout requests can be approved.');
        $payout->update([
            'status' => 'approved',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'review_note' => $request->input('review_note'),
        ]);

        $payout->load(['community', 'requester']);
        $this->sendPayoutEmail($mailer, $payout, 'Payout request approved',
            "Your payout request has been approved. Finance will record the bank transfer after payment is completed.");

        return back()->with('success', 'Payout request approved. Finance can now record the bank transfer.');
    }

    public function reject(Request $request, CommunityPayoutRequest $payout, SiteMailer $mailer)
    {
        $data = $request->validate(['review_note' => ['required', 'string', 'max:2000']]);
        abort_unless(in_array($payout->status, ['pending', 'approved'], true), 409, 'This payout request cannot be rejected.');
        $payout->update([
            'status' => 'rejected',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'review_note' => $data['review_note'],
        ]);

        $payout->load(['community', 'requester']);
        $this->sendPayoutEmail($mailer, $payout, 'Payout request rejected',
            "Your payout request was rejected.\n\nReason: {$data['review_note']}");

        return back()->with('success', 'Payout request rejected.');
    }

    public function markPaid(Request $request, CommunityPayoutRequest $payout, SiteMailer $mailer)
    {
        $data = $request->validate([
            'payment_method' => ['required', Rule::in(['NEFT', 'IMPS', 'RTGS', 'bank_transfer'])],
            'utr_reference' => ['required', 'string', 'max:120'],
            'proof' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);
        abort_unless($payout->status === 'approved', 409, 'Only approved payout requests can be marked paid.');

        $payout->update([
            'status' => 'paid',
            'payment_method' => $data['payment_method'],
            'utr_reference' => $data['utr_reference'],
            'proof_path' => $request->file('proof')?->store('payout-proofs'),
            'paid_at' => now(),
        ]);

        $payout->load(['community', 'requester']);
        $this->sendPayoutEmail($mailer, $payout, 'Payout paid - '.$payout->invoice_number,
            "Your community payout has been marked as paid.\n\nPayment method: {$payout->payment_method}\nUTR/reference: {$payout->utr_reference}\nPaid at: ".optional($payout->paid_at)->format('d M Y, h:i A'));

        return back()->with('success', 'Payout recorded as paid and linked to the bank reference.');
    }

    private function payoutSummary(CommunityPayoutRequest $payout): string
    {
        return "Community: {$payout->community->name}\nRequester: {$payout->requester->name}\nEmail: {$payout->requester->email}\nInvoice: {$payout->invoice_number}\nAmount: {$payout->currency} ".number_format((float) $payout->amount, 2)."\nEligible through: ".optional($payout->eligible_through)->format('d M Y, h:i A')."\nStatus: {$payout->status}";
    }

    private function sendPayoutEmail(SiteMailer $mailer, CommunityPayoutRequest $payout, string $subject, string $message): void
    {
        if (! $payout->requester?->email) {
            return;
        }

        $mailer->send($payout->requester->email, $subject, "Hello {$payout->requester->name},\n\n{$message}\n\nInvoice: {$payout->invoice_number}\nCommunity: {$payout->community->name}\nAmount: {$payout->currency} ".number_format((float) $payout->amount, 2));
    }

    private function eligiblePayments(Community $community)
    {
        // Registration never stops. Payments enter the rolling balance as soon
        // as Razorpay captures them, then become payout-eligible after the
        // standard two-business-day settlement buffer.
        $cutoff = $this->businessDayCutoff((int) ($community->settlement_hold_business_days ?? 2));

        return CommunityPayment::query()
            ->where('community_id', $community->id)
            ->where('payment_status', 'captured')
            ->whereNotNull('paid_at')
            ->where('paid_at', '<=', $cutoff)
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('community_payout_request_items as item')
                    ->join('community_payout_requests as payout', 'payout.id', '=', 'item.payout_request_id')
                    ->whereColumn('item.community_payment_id', 'rr_community_payments.id')
                    ->whereNotIn('payout.status', ['rejected', 'cancelled']);
            })
            ->orderBy('paid_at');
    }

    private function businessDayCutoff(int $businessDays)
    {
        $cutoff = now();
        $remaining = $businessDays;

        while ($remaining > 0) {
            $cutoff->subDay();
            if (!$cutoff->isWeekend()) {
                $remaining--;
            }
        }

        return $cutoff;
    }

    private function authorizeCommunity(Request $request, Community $community): void
    {
        abort_unless($community->canBeManagedBy($request->user()), 403);
    }
}
