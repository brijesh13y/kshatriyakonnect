@extends('layouts.app')
@section('title', __('site.member.profile'))
@section('content')
@php($tenantCommunity = request()->attributes->get('community_tenant'))
<section class="page-hero compact"><div class="container"><span class="eyebrow eyebrow-light">{{ __('site.member.portal') }} · सदस्य पोर्टल</span><h1>{{ __('site.member.profile_heading') }}</h1><p>{{ __('site.member.profile_description') }}</p></div></section>
<section class="registration-page">
    <div class="container registration-shell">
        <form class="registration-form" method="POST" action="{{ $tenantCommunity ? route('tenant.member.profile.update', ['tenant' => $tenantCommunity->tenant_slug]) : route('member.profile.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <section class="registration-section">
                <div class="registration-section-heading">
                    <span>01</span>
                    <div><h2>Personal Information <small>व्यक्तिगत जानकारी</small></h2></div>
                </div>
                <div class="registration-fields">
                    @include('partials.rajvansh-fields', ['required' => false, 'selectedClanId' => old('rajvansh_clan_id', $profile?->rajvansh_clan_id), 'selectedClanEnglish' => $selectedClanEnglish, 'selectedRajvansh' => $selectedRajvansh])
                    <label>Full Name <small>पूरा नाम</small><input name="full_name" value="{{ old('full_name', $profile?->full_name ?? auth()->user()->name) }}" maxlength="160" required></label>
                    <label>Father's Name <small>पिता का नाम</small><input name="father_name" value="{{ old('father_name', $profile?->father_name) }}" maxlength="160" required></label>
                    <label>Mother's Name <small>माता का नाम</small><input name="mother_name" value="{{ old('mother_name', $profile?->mother_name) }}" maxlength="160"></label>
                    <label>Husband's / Wife's Name <small>पति / पत्नी का नाम</small><input name="spouse_name" value="{{ old('spouse_name', $profile?->spouse_name) }}" maxlength="160"></label>
                    <label>Date of Birth <small>जन्म तिथि</small><input type="date" name="date_of_birth" value="{{ old('date_of_birth', $profile?->date_of_birth?->format('Y-m-d')) }}" max="{{ now()->toDateString() }}" required></label>
                    <label>Gender <small>लिंग</small><select name="gender" required><option value="">Select / चुनें</option>@foreach(['male'=>'Male / पुरुष','female'=>'Female / महिला','other'=>'Other / अन्य'] as $value => $label)<option value="{{ $value }}" @selected(old('gender', $profile?->gender) === $value)>{{ $label }}</option>@endforeach</select></label>
                    <label>Mobile Number <small>मोबाइल नंबर</small><input type="tel" name="mobile" value="{{ old('mobile', auth()->user()->mobile) }}" maxlength="20" required></label>
                    <label>Alternate Mobile Number <small>वैकल्पिक मोबाइल नंबर</small><input type="tel" name="alternate_mobile" value="{{ old('alternate_mobile', $profile?->alternate_mobile) }}" maxlength="20"></label>
                    <label>Email Address <small>ईमेल पता</small><input type="email" name="email" value="{{ old('email', auth()->user()->email) }}" maxlength="255" required></label>
                    <label>Occupation / Profession <small>व्यवसाय / पेशा</small><select name="occupation" required><option value="">Select / चुनें</option>@foreach(['Business','Agriculture','Government Service','Private Service','Professional','Student','Homemaker','Other'] as $occupation)<option value="{{ $occupation }}" @selected(old('occupation', $profile?->occupation) === $occupation)>{{ $occupation }}</option>@endforeach</select></label>
                    <label>Educational Qualification <small>शैक्षणिक योग्यता</small><select name="education"><option value="">Select / चुनें</option>@foreach(['Below 10th','10th','12th','Graduate','Postgraduate','Doctorate','Other'] as $education)<option value="{{ $education }}" @selected(old('education', $profile?->education) === $education)>{{ $education }}</option>@endforeach</select></label>
                    <label>Profile Photograph <small>प्रोफाइल फोटो · JPG, PNG, WebP (max 2 MB)</small>@if($profile?->profile_photo_path)<img class="profile-photo-preview" src="{{ asset('storage/'.ltrim($profile->profile_photo_path, '/')) }}" alt="Current profile photograph">@endif<input type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp"></label>
                    <label>Referred By <small>संदर्भदाता का नाम</small><input name="referred_by" value="{{ old('referred_by', $profile?->referred_by) }}" maxlength="160"></label>
                </div>
            </section>

            <section class="registration-section">
                <div class="registration-section-heading">
                    <span>02</span>
                    <div><h2>Address Details <small>आवासीय पता</small></h2></div>
                </div>
                <div class="registration-fields">
                    <label class="registration-field-wide">Residential Address <small>आवासीय पता</small><textarea name="residential_address" rows="2" maxlength="500" required>{{ old('residential_address', $profile?->residential_address) }}</textarea></label>
                    <label>Village / Locality <small>ग्राम / मोहल्ला</small><input name="village_locality" value="{{ old('village_locality', $profile?->village_locality) }}" maxlength="120"></label>
                    <label>City / Town <small>शहर / कस्बा</small><input name="city" value="{{ old('city', $profile?->city) }}" maxlength="100" required></label>
                    @include('partials.location-fields', ['locationIds' => $locationIds, 'manualState' => $profile?->state, 'manualDistrict' => $profile?->district])
                    <label>PIN Code <small>पिन कोड</small><input name="pin_code" inputmode="numeric" value="{{ old('pin_code', $profile?->pin_code) }}" maxlength="12" required></label>
                </div>
            </section>

            <section class="registration-section">
                <div class="registration-section-heading">
                    <span>03</span>
                    <div><h2>Professional &amp; Social Details <small>व्यावसायिक एवं सामाजिक विवरण</small></h2><p>Optional information to help members connect and support one another.</p></div>
                </div>
                <div class="registration-fields">
                    <label>Business / Company Name <small>व्यापार / कंपनी का नाम</small><input name="business_name" value="{{ old('business_name', $profile?->business_name) }}" maxlength="160"></label>
                    <label>Business Category <small>व्यवसाय की श्रेणी</small><input name="business_category" value="{{ old('business_category', $profile?->business_category) }}" maxlength="120"></label>
                    <label>Designation <small>पदनाम</small><input name="designation" value="{{ old('designation', $profile?->designation) }}" maxlength="120"></label>
                    <label>Organisation Name <small>संस्था / संगठन का नाम</small><input name="organisation_name" value="{{ old('organisation_name', $profile?->organisation_name) }}" maxlength="160"></label>
                    <label>Industry / Sector <small>उद्योग / कार्यक्षेत्र</small><input name="industry" value="{{ old('industry', $profile?->industry) }}" maxlength="120"></label>
                    <label>Work Experience (Years) <small>कार्य अनुभव (वर्ष)</small><input type="number" name="work_experience" min="0" max="80" value="{{ old('work_experience', $profile?->work_experience) }}"></label>
                    <label class="registration-field-wide">Professional Skills <small>व्यावसायिक कौशल · Select all that apply</small><select name="professional_skills[]" multiple size="4">@foreach(['Agriculture','Business','Education','Engineering','Finance','Healthcare','Law','Technology','Other'] as $skill)<option value="{{ $skill }}" @selected(in_array($skill, old('professional_skills', $profile?->professional_skills ?? [])))>{{ $skill }}</option>@endforeach</select></label>
                    <label>Business / Professional Website <small>व्यवसाय / पेशेवर वेबसाइट</small><input type="url" name="website" value="{{ old('website', $profile?->website) }}" maxlength="255" placeholder="https://"></label>
                    <label>LinkedIn Profile <small>लिंक्डइन प्रोफाइल</small><input type="url" name="linkedin" value="{{ old('linkedin', $profile?->linkedin) }}" maxlength="255" placeholder="https://"></label>
                </div>
            </section>

            <section class="registration-section">
                <div class="registration-section-heading">
                    <span>04</span>
                    <div><h2>Membership Details <small>सदस्यता विवरण</small></h2></div>
                </div>
                <div class="registration-fields">
                    <label>Membership ID <small>सदस्यता संख्या · generated automatically</small><input value="{{ $profile?->member_id ?? 'Assigned after registration' }}" disabled></label>
                    <label>Membership Status <small>सदस्यता स्थिति · managed by the organisation</small><input value="{{ ucfirst(auth()->user()->status) }}" disabled></label>
                    <label class="registration-field-wide">Membership Category <small>सदस्यता श्रेणी</small><select name="membership_type" required><option value="">Select / चुनें</option><option value="general" @selected(old('membership_type', $profile?->membership_type) === 'general')>General Membership – सामान्य सदस्यता</option><option value="lifetime" @selected(old('membership_type', $profile?->membership_type) === 'lifetime')>Lifetime Membership – आजीवन सदस्यता</option><option value="patron" @selected(old('membership_type', $profile?->membership_type) === 'patron')>Patron Membership – संरक्षक सदस्यता</option></select></label>
                </div>
                <p class="registration-note">Membership ID and status are managed by the organisation. Payment is not collected on this form.</p>
            </section>

            <section class="registration-section">
                <div class="registration-section-heading">
                    <span>05</span>
                    <div><h2>About Me &amp; Privacy <small>मेरे बारे में एवं गोपनीयता</small></h2></div>
                </div>
                <div class="registration-fields">
                    <label class="registration-field-wide">About Me <small>मेरे बारे में</small><textarea name="bio" rows="4" maxlength="1200">{{ old('bio', $profile?->bio) }}</textarea></label>
                </div>
                <div class="registration-consents profile-visibility">
                    <label class="registration-consent"><input type="checkbox" name="directory_visible" value="1" @checked(old('directory_visible', $profile?->directory_visible))><span>Allow my profile to appear in the member directory<small>सदस्य निर्देशिका में मेरी प्रोफ़ाइल दिखाने की अनुमति दें।</small></span></label>
                    <label class="registration-consent"><input type="checkbox" name="phone_visible" value="1" @checked(old('phone_visible', $profile?->phone_visible))><span>Allow my phone number to be shown where permitted<small>जहां अनुमति हो, वहां मेरा मोबाइल नंबर दिखाने की अनुमति दें।</small></span></label>
                </div>
                <p class="registration-note">Directory visibility is separate from matrimonial profile consent. Your registration declaration and consent are retained with your application.</p>
            </section>

            <div class="registration-submit">
                <button class="btn btn-primary" type="submit">Save Profile · प्रोफ़ाइल सहेजें <span aria-hidden="true">↗</span></button>
                <p>Changes to email or mobile update your account contact details.</p>
            </div>
        </form>
        <section class="registration-section password-section">
            <div class="registration-section-heading"><span>06</span><div><h2>Change Password</h2><p>Use at least 10 characters, including letters and numbers.</p></div></div>
            <form method="POST" action="{{ $tenantCommunity ? route('tenant.member.password.update', ['tenant' => $tenantCommunity->tenant_slug]) : route('member.password.update') }}" class="registration-form">
                @csrf @method('PUT')
                <div class="registration-fields">
                    <label>Current Password<input type="password" name="current_password" autocomplete="current-password" required></label>
                    <label>New Password<input type="password" name="password" autocomplete="new-password" minlength="10" required></label>
                    <label>Confirm New Password<input type="password" name="password_confirmation" autocomplete="new-password" minlength="10" required></label>
                </div>
                <button class="btn btn-primary" type="submit">Change password</button>
            </form>
        </section>
    </div>
</section>
@endsection
