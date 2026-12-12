<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use YourVendor\RazorpayRoute\Models\CommunityPayment;

class CommunityPayoutRequestItem extends Model
{
    protected $fillable = ['payout_request_id', 'community_payment_id', 'amount'];
    protected function casts(): array { return ['amount' => 'integer']; }
    public function payoutRequest(): BelongsTo { return $this->belongsTo(CommunityPayoutRequest::class, 'payout_request_id'); }
    public function payment(): BelongsTo { return $this->belongsTo(CommunityPayment::class, 'community_payment_id'); }
}
