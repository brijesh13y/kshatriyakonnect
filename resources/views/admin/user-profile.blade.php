@extends('layouts.backend')
@section('title', 'Member profile')
@section('content')
<section class="admin-page-heading"><div><span class="eyebrow">PLATFORM MEMBER</span><h1>{{ $user->name }}</h1><p>Review this account profile and manage its access credentials.</p></div><a class="btn btn-outline" href="{{ route('admin.users') }}">Back to members</a></section>
<section class="admin-dashboard-content">
    <div class="admin-profile-grid">
        <div class="panel">
            <div class="admin-profile-heading"><span class="admin-member-avatar">{{ strtoupper(substr($user->name, 0, 1)) }}</span><div><h2>{{ $user->name }}</h2><p>{{ $user->email }}</p></div></div>
            <dl class="admin-profile-details">
                <div><dt>Mobile</dt><dd>{{ $user->mobile ?: 'Not provided' }}</dd></div>
                <div><dt>Status</dt><dd>{{ ucfirst($user->status) }}</dd></div>
                <div><dt>Super admin</dt><dd>{{ $user->is_admin ? 'Yes' : 'No' }}</dd></div>
                <div><dt>Joined</dt><dd>{{ $user->created_at?->format('d M Y H:i') }}</dd></div>
                <div><dt>Full name</dt><dd>{{ $user->profile?->full_name ?: $user->name }}</dd></div>
                <div><dt>Gender</dt><dd>{{ ucfirst($user->profile?->gender ?: 'Not provided') }}</dd></div>
                <div><dt>Date of birth</dt><dd>{{ $user->profile?->date_of_birth?->format('d M Y') ?: 'Not provided' }}</dd></div>
                <div><dt>Address</dt><dd>{{ collect([$user->profile?->residential_address, $user->profile?->city, $user->profile?->district, $user->profile?->state, $user->profile?->pin_code])->filter()->implode(', ') ?: 'Not provided' }}</dd></div>
                <div><dt>Clan / Surname</dt><dd>{{ $user->profile?->rajvanshClan?->clan_english ?: 'Not provided' }}</dd></div>
                <div><dt>Memberships</dt><dd>{{ $user->communityMemberships->map(fn ($membership) => ($membership->community?->name ?: 'Community').' ('.ucfirst($membership->status).')')->implode(', ') ?: 'None' }}</dd></div>
            </dl>
        </div>
        <div class="panel">
            <span class="eyebrow">ACCOUNT SECURITY</span>
            <h2>Set a new password</h2>
            <p class="muted">This immediately changes the member's password. Other active sessions will be signed out.</p>
            <form method="POST" action="{{ route('admin.users.password.update', $user) }}" class="admin-profile-password-form">
                @csrf @method('PUT')
                <label>New password<input type="password" name="password" minlength="10" autocomplete="new-password" required></label>
                <label>Confirm new password<input type="password" name="password_confirmation" minlength="10" autocomplete="new-password" required></label>
                <button class="btn btn-primary" type="submit">Update password</button>
            </form>
        </div>
    </div>
</section>
@endsection
