@extends('layouts.backend')
@section('title', 'Membership and finance settings')
@section('content')
<section class="admin-page-heading">
    <div><span class="eyebrow">COMMUNITY FINANCE</span><h1>{{ $community->name }}</h1><p>Manage registration prices, portal/community distribution, and payout request frequency.</p></div>
    <a class="btn btn-outline" href="{{ route('admin.communities') }}">Back to communities</a>
</section>
<section class="admin-dashboard-content">
    <form class="panel form-card" method="POST" action="{{ route('admin.communities.finance.update', $community) }}">
        @csrf @method('PUT')
        <h2>Membership plans</h2>
        <p class="muted">These prices are used for new registrations. Existing payments are not changed.</p>
        <div class="form-row">
            @foreach($membershipPlans->whereIn('slug', ['general', 'annual', 'lifetime'])->sortBy('sort_order') as $plan)
                <label>{{ $plan->name }} / {{ $plan->name_hi }} (INR)<input type="number" name="plans[{{ $plan->slug }}][amount]" min="1" step="1" required value="{{ old('plans.'.$plan->slug.'.amount', $plan->amount) }}"></label>
            @endforeach
        </div>
        <h2>Payment distribution</h2>
        <p class="muted">Example: ₹100 with 30% portal and 70% community becomes ₹30 / ₹70.</p>
        <p class="muted">Set the portal and community shares. They must total 100%. Example: 30% portal and 70% community.</p>
        <div class="form-row"><label>Portal share (%)<input type="number" name="portal_percent" min="0" max="100" required value="{{ old('portal_percent', $community->portal_percent) }}"></label><label>Community share (%)<input type="number" name="community_percent" min="0" max="100" required value="{{ old('community_percent', $community->community_percent) }}"></label></div>
        <label>Payout request frequency<select name="payout_frequency" required>@foreach(['daily', 'weekly', 'monthly'] as $frequency)<option value="{{ $frequency }}" @selected(old('payout_frequency', $community->payout_frequency) === $frequency)>{{ ucfirst($frequency) }}</option>@endforeach</select></label>
        <label>Settlement hold (business days)<input type="number" name="settlement_hold_business_days" min="0" max="30" required value="{{ old('settlement_hold_business_days', $community->settlement_hold_business_days ?? 2) }}"></label>
        <p class="muted">Registrations continue every day. Captured payments become eligible after this configurable business-day buffer; payout frequency controls how often the community can raise a request.</p>
        <button class="btn btn-primary" type="submit">Save membership and finance settings</button>
    </form>
</section>
@endsection
