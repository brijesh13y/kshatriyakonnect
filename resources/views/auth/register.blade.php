@extends('layouts.app')
@section('title', 'Member Registration')
@section('content')
<section class="registration-page">
    <div class="container registration-shell">
        <div class="registration-heading">
            <h1>{{ __('site.auth.registration') }}</h1>
        </div>

        @php($tenantCommunity = request()->attributes->get('community_tenant'))
        <form class="registration-form" method="POST" action="{{ $tenantCommunity ? route('tenant.register.store', ['tenant' => $tenantCommunity->tenant_slug]) : route('register.store') }}" enctype="multipart/form-data" novalidate data-referrers-url="{{ $selectedCommunity ? url('/api/v1/communities/'.$selectedCommunity->slug.'/referrers') : '' }}">
            @csrf
            @if($selectedCommunity)
                <input type="hidden" name="community_id" value="{{ $selectedCommunity->id }}">
                <p class="notice">{{ __('site.auth.selected_community', ['community' => $selectedCommunity->name]) }} @unless($tenantCommunity)<a href="{{ route('register') }}">{{ __('site.auth.change_community') }}</a>@endunless</p>
            @else
                <p class="notice">{{ __('site.auth.no_community') }}</p>
            @endif
            <p class="registration-required-note" role="note"><span aria-hidden="true">*</span> Required fields are highlighted and must be completed before submitting.</p>
            @if($errors->any())
                <div class="registration-error-summary" role="alert" tabindex="-1">
                    <strong>Please correct the highlighted fields before continuing.</strong>
                    <ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
                    <p>For your privacy, select your files again and re-enter your password; browsers do not restore these fields after an error.</p>
                </div>
            @endif
            <section class="registration-section" aria-labelledby="personal-heading">
                <div class="registration-section-heading">
                    <span>01</span>
                    <div><h2 id="personal-heading">Personal Information <small>व्यक्तिगत जानकारी</small></h2></div>
                </div>
                <div class="registration-fields">
                    @include('partials.rajvansh-fields', ['required' => true, 'selectedClanId' => old('rajvansh_clan_id'), 'selectedClanEnglish' => $selectedClanEnglish, 'selectedRajvansh' => $selectedRajvansh])
                    <label>Government ID Type <small>Required · Aadhaar, PAN or Driving Licence</small><select name="government_id_type" required><option value="">Select document type</option>@foreach(['Aadhaar Card','PAN Card','Driving Licence'] as $documentType)<option value="{{ $documentType }}" @selected(old('government_id_type') === $documentType)>{{ $documentType }}</option>@endforeach</select></label>
                    <label>Government ID Document <small>Required · JPG/JPEG, PNG, WebP or PDF (max 5 MB)</small><input type="file" name="government_id_document" accept="image/jpeg,image/png,image/webp,application/pdf,.jpg,.jpeg,.png,.webp,.pdf" required>
                        <div class="registration-file-preview" data-file-preview hidden aria-live="polite">
                            <img data-preview-image alt="" hidden>
                            <span data-preview-name></span>
                            <a data-preview-link target="_blank" rel="noopener noreferrer" hidden>Open selected PDF</a>
                            <button class="registration-file-remove" type="button" data-remove-file>Remove selected file</button>
                        </div>
                    </label>
                    <label>Full Name <small>पूरा नाम</small><input name="name" value="{{ old('name') }}" autocomplete="name" maxlength="120" required></label>
                    <label>Father's Name <small>पिता का नाम</small><input name="father_name" value="{{ old('father_name') }}" maxlength="160" required></label>
                    <label>Mother's Name <small>माता का नाम</small><input name="mother_name" value="{{ old('mother_name') }}" maxlength="160"></label>
                    <label>Husband's / Wife's Name <small>पति / पत्नी का नाम</small><input name="spouse_name" value="{{ old('spouse_name') }}" maxlength="160"></label>
                    <label>Date of Birth <small>जन्म तिथि</small><input type="date" name="date_of_birth" value="{{ old('date_of_birth') }}" max="{{ now()->toDateString() }}" required></label>
                    <label>Gender <small>लिंग</small><select name="gender" required><option value="">Select / चुनें</option>@foreach(['male'=>'Male / पुरुष','female'=>'Female / महिला','other'=>'Other / अन्य'] as $value => $label)<option value="{{ $value }}" @selected(old('gender') === $value)>{{ $label }}</option>@endforeach</select></label>
                    <label>Mobile Number <small>मोबाइल नंबर</small><input type="tel" name="mobile" value="{{ old('mobile') }}" autocomplete="tel" inputmode="numeric" maxlength="10" minlength="10" pattern="[0-9]{10}" required></label>
                    <label>Email Address <small>ईमेल पता</small><input type="email" name="email" value="{{ old('email') }}" autocomplete="email" maxlength="255" required></label>
                    <label>Educational Qualification <small>शैक्षणिक योग्यता</small><select name="education"><option value="">Select / चुनें</option>@foreach(['Below 10th','10th','12th','Graduate','Postgraduate','Doctorate','Other'] as $education)<option value="{{ $education }}" @selected(old('education') === $education)>{{ $education }}</option>@endforeach</select></label>
                    <label>Profile Photograph <small>प्रोफाइल फोटो · JPG/JPEG, PNG or WebP (max 2 MB)</small><input type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp" required>
                        <div class="registration-file-preview" data-file-preview hidden aria-live="polite">
                            <img data-preview-image alt="" hidden>
                            <span data-preview-name></span>
                            <a data-preview-link target="_blank" rel="noopener noreferrer" hidden>Open selected PDF</a>
                            <button class="registration-file-remove" type="button" data-remove-file>Remove selected file</button>
                        </div>
                    </label>
                    <label class="registration-field-wide referred-user-field" hidden>
                        Referred By <small>संदर्भदाता का नाम / किसके द्वारा संदर्भित</small>
                        <select name="referred_by_user_id" id="referred-by-user" data-search-placeholder="Search registered user / पंजीकृत सदस्य खोजें" aria-describedby="referred-by-help">
                            <option value="">No referrer / कोई संदर्भदाता नहीं</option>
                            @foreach($registeredUsers as $registeredUser)
                                <option value="{{ $registeredUser->id }}" @selected((string) old('referred_by_user_id') === (string) $registeredUser->id)>
                                    {{ $registeredUser->name }} — {{ $registeredUser->email }}
                                </option>
                            @endforeach
                        </select>
                        <small id="referred-by-help">Only active registered members are shown. Search by name or email, then select the member.</small>
                    </label>
                </div>
            </section>

            <section class="registration-section" aria-labelledby="address-heading">
                <div class="registration-section-heading">
                    <span>02</span>
                    <div><h2 id="address-heading">Address Details <small>आवासीय पता</small></h2></div>
                </div>
                <div class="registration-fields">
                    <label class="registration-field-wide">Residential Address <small>आवासीय पता</small><textarea name="residential_address" rows="2" maxlength="500" required>{{ old('residential_address') }}</textarea></label>
                    <label>Village / Locality <small>ग्राम / मोहल्ला</small><input name="village_locality" value="{{ old('village_locality') }}" maxlength="120"></label>
                    <label>City / Town <small>शहर / कस्बा</small><input name="city" value="{{ old('city') }}" maxlength="100" required></label>
                    @include('partials.location-fields', ['locationIds' => $locationIds, 'manualState' => '', 'manualDistrict' => ''])
                    <label class="registration-field-wide address-same-toggle"><input type="checkbox" id="permanent-address-same" name="permanent_address_same" value="1" @checked(old('permanent_address_same'))> Permanent address is same as correspondence address <small>स्थायी पता पत्राचार पते के समान है</small></label>
                    <label class="registration-field-wide" id="permanent-address-field">Permanent Address <small>स्थायी पता</small><textarea name="permanent_address" id="permanent-address" rows="2" maxlength="500" required>{{ old('permanent_address') }}</textarea></label>
                    <label class="registration-field-wide referred-user-field">
                        Referred By <small>संदर्भदाता का नाम / किसके द्वारा संदर्भित</small>
                        <select name="referred_by_user_id" id="referred-by-user" data-search-placeholder="Select state and district first / पहले राज्य और जिला चुनें" aria-describedby="referred-by-help">
                            <option value="">No referrer / कोई संदर्भदाता नहीं</option>
                        </select>
                        <small id="referred-by-help">Select your state and district to see eligible district members and roles. / पात्र जिला सदस्य और पद देखने के लिए राज्य और जिला चुनें।</small>
                        <div class="referred-user-details" id="referred-user-details" hidden></div>
                    </label>
                    <label>PIN Code <small>पिन कोड</small><input name="pin_code" inputmode="numeric" value="{{ old('pin_code') }}" maxlength="12" pattern="[0-9]{4,12}" required></label>
                </div>
            </section>

            <section class="registration-section" aria-labelledby="professional-heading">
                <div class="registration-section-heading">
                    <span>03</span>
                    <div><h2 id="professional-heading">Professional &amp; Social Details <small>व्यावसायिक एवं सामाजिक विवरण</small></h2><p>Optional information to help members connect and support one another.</p></div>
                </div>
                <div class="registration-fields">
                    <label>Business / Company Name <small>व्यापार / कंपनी का नाम</small><input name="business_name" value="{{ old('business_name') }}" maxlength="160"></label>
                    <label>Business Category <small>व्यवसाय की श्रेणी</small><input name="business_category" value="{{ old('business_category') }}" maxlength="120"></label>
                    <label>Designation <small>पदनाम</small><input name="designation" value="{{ old('designation') }}" maxlength="120"></label>
                    <label>Organisation Name <small>संस्था / संगठन का नाम</small><input name="organisation_name" value="{{ old('organisation_name') }}" maxlength="160"></label>
                    <label>Industry / Sector <small>उद्योग / कार्यक्षेत्र</small><input name="industry" value="{{ old('industry') }}" maxlength="120"></label>
                    <label>Work Experience (Years) <small>कार्य अनुभव (वर्ष)</small><input type="number" name="work_experience" min="0" max="80" value="{{ old('work_experience') }}"></label>
                    <label class="registration-field-wide">Professional Skills <small>व्यावसायिक कौशल · Select all that apply</small><select name="professional_skills[]" multiple size="4">@foreach(['Agriculture','Business','Education','Engineering','Finance','Healthcare','Law','Technology','Other'] as $skill)<option value="{{ $skill }}" @selected(in_array($skill, old('professional_skills', [])))>{{ $skill }}</option>@endforeach</select></label>
                    <label>Business / Professional Website <small>व्यवसाय / पेशेवर वेबसाइट · Enter example.com, http://, or https://</small><input type="text" inputmode="url" name="website" value="{{ old('website') }}" autocomplete="url" maxlength="255" placeholder="example.com or https://example.com"></label>
                    <label>LinkedIn Profile <small>लिंक्डइन प्रोफाइल · Enter a LinkedIn URL with or without https://</small><input type="text" inputmode="url" name="linkedin" value="{{ old('linkedin') }}" autocomplete="url" maxlength="255" placeholder="linkedin.com/in/your-name"></label>
                </div>
            </section>

            <section class="registration-section" aria-labelledby="membership-heading">
                <div class="registration-section-heading">
                    <span>04</span>
                    <div><h2 id="membership-heading">Membership Details <small>सदस्यता विवरण</small></h2></div>
                </div>
                <div class="registration-membership-card">
                <label class="registration-membership">Membership Category <small>सदस्यता श्रेणी</small>
                    <select name="membership_type" required>
                        <option value="">Select a membership / सदस्यता चुनें</option>
                        @foreach($membershipPlans as $plan)
                            <option value="{{ $plan->slug }}" @selected(old('membership_type') === $plan->slug)>{{ $plan->name }}{{ $plan->name_hi ? ' – '.$plan->name_hi : '' }} ({{ $plan->currency }} {{ number_format($plan->amount, 2) }})</option>
                        @endforeach
                        @if($membershipPlans->isEmpty())
                            <option value="general" @selected(old('membership_type') === 'general')>General Membership – सामान्य सदस्यता (INR {{ number_format(config('site.membership_fees.general'), 2) }})</option>
                            <option value="annual" @selected(old('membership_type') === 'annual')>Annual Membership – वार्षिक सदस्यता (INR 501.00)</option>
                            <option value="lifetime" @selected(old('membership_type') === 'lifetime')>Lifetime Membership – आजीवन सदस्यता (INR {{ number_format(config('site.membership_fees.lifetime'), 2) }})</option>
                        @endif
                    </select>
                </label>
                @if($selectedCommunity && $membershipPlans->isNotEmpty())
                    <p class="registration-note">Payment distribution: {{ $selectedCommunity->portal_percent }}% to Kshatriya Connect for portal management and {{ $selectedCommunity->community_percent }}% to {{ $selectedCommunity->name }}. Final plan charges are shown above.</p>
                @endif
                </div>
                <p class="registration-note">Your membership ID and registration date are generated after registration. Membership status remains pending until reviewed. Payment is not collected on this form.</p>
            </section>

            <section class="registration-section" aria-labelledby="declaration-heading">
                <div class="registration-section-heading">
                    <span>05</span>
                    <div><h2 id="declaration-heading">Declaration &amp; Consent <small>घोषणा एवं सहमति</small></h2></div>
                </div>
                <div class="registration-consents">
                    <label class="registration-consent"><input type="checkbox" name="terms" value="1" @checked(old('terms')) required><span>I have read and understood the organisation's objectives and rules, and agree to follow them with dedication and honesty. I accept the Membership Terms &amp; Conditions.<small>मैंने संगठन के उद्देश्यों एवं नियमों को पढ़ एवं समझ लिया है और उनका निष्ठा एवं ईमानदारी से पालन करने तथा सदस्यता शर्तों को स्वीकार करता/करती हूं।</small></span></label>
                    <label class="registration-consent"><input type="checkbox" name="privacy_consent" value="1" @checked(old('privacy_consent')) required><span>I consent to the authorised use of my information for community activities.<small>मैं सामाजिक गतिविधियों हेतु अपनी जानकारी के अधिकृत उपयोग की सहमति देता/देती हूं।</small></span></label>
                </div>
            </section>

            <section class="registration-account" aria-label="Account security">
                <h2>Create your sign-in <small>लॉगिन बनाएं</small></h2>
                <div class="registration-fields">
                    <label>Password <small>At least 10 characters, including letters and numbers. Example only: <code>RanaVeer2026</code> — create your own unique password.</small><input type="password" name="password" autocomplete="new-password" minlength="10" required></label>
                    <label>Confirm Password <small>Re-enter your own password exactly. / पासवर्ड की पुष्टि करें</small><input type="password" name="password_confirmation" autocomplete="new-password" minlength="10" required></label>
                </div>
            </section>

            <div class="registration-submit">
                <button class="btn btn-primary" type="submit">Submit Registration · पंजीकरण जमा करें <span aria-hidden="true">↗</span></button>
                <p>Already registered? <a href="{{ $tenantCommunity ? route('tenant.login', ['tenant' => $tenantCommunity->tenant_slug]) : route('login') }}">Sign in</a></p>
            </div>
            @if($errors->any())
                <script>
                    document.addEventListener('DOMContentLoaded', function () {
                        const errors = @json($errors->messages());
                        document.querySelector('.registration-error-summary')?.focus();
                        Object.entries(errors).forEach(([field, messages]) => {
                            const base = field.replace(/\.\d+$/, '');
                            const input = Array.from(document.querySelectorAll('[name]')).find((element) =>
                                element.name === field || element.name === field + '[]' || element.name === base || element.name === base + '[]'
                            );
                            if (!input) return;
                            const label = input.closest('label');
                            if (!label || label.querySelector('.field-error')) return;
                            input.setAttribute('aria-invalid', 'true');
                            const error = document.createElement('span');
                            error.className = 'field-error';
                            error.setAttribute('role', 'alert');
                            error.textContent = messages[0];
                            label.appendChild(error);
                        });
                    });
                </script>
            @endif
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const form = document.querySelector('.registration-form');
                    if (!form) return;
                    form.querySelectorAll('input[type="file"]').forEach((input) => {
                        const preview = input.closest('label')?.querySelector('[data-file-preview]');
                        const image = preview?.querySelector('[data-preview-image]');
                        const fileName = preview?.querySelector('[data-preview-name]');
                        const documentLink = preview?.querySelector('[data-preview-link]');
                        const removeButton = preview?.querySelector('[data-remove-file]');
                        if (!preview || !image || !fileName || !documentLink || !removeButton) return;

                        let previewUrl = null;
                        const updatePreview = () => {
                            if (previewUrl) URL.revokeObjectURL(previewUrl);
                            previewUrl = null;

                            const file = input.files[0];
                            preview.hidden = !file;
                            if (!file) {
                                image.hidden = true;
                                image.removeAttribute('src');
                                fileName.textContent = '';
                                documentLink.hidden = true;
                                documentLink.removeAttribute('href');
                                return;
                            }

                            fileName.textContent = file.name;
                            previewUrl = URL.createObjectURL(file);
                            const isImage = file.type.startsWith('image/') || /\.(jpe?g|png|webp)$/i.test(file.name);
                            const isPdf = file.type === 'application/pdf' || /\.pdf$/i.test(file.name);
                            image.hidden = !isImage;
                            if (isImage) {
                                image.src = previewUrl;
                                image.alt = `Preview of ${file.name}`;
                            } else {
                                image.removeAttribute('src');
                                image.alt = '';
                            }
                            documentLink.hidden = !isPdf;
                            if (isPdf) documentLink.href = previewUrl;
                        };

                        input.addEventListener('change', updatePreview);
                        removeButton.addEventListener('click', (event) => {
                            event.preventDefault();
                            event.stopPropagation();
                            input.value = '';
                            updatePreview();
                            input.focus();
                        });
                    });

                    const password = form.querySelector('[name="password"]');
                    const passwordConfirmation = form.querySelector('[name="password_confirmation"]');
                    const validatePasswordConfirmation = () => {
                        if (!password || !passwordConfirmation) return;
                        passwordConfirmation.setCustomValidity(
                            passwordConfirmation.value && passwordConfirmation.value !== password.value
                                ? 'The passwords do not match.'
                                : ''
                        );
                    };
                    password?.addEventListener('input', validatePasswordConfirmation);
                    passwordConfirmation?.addEventListener('input', validatePasswordConfirmation);

                    form.querySelectorAll('select:not([multiple])').forEach((select, index) => {
                        if (select.closest('.searchable-select')) return;

                        const wrapper = document.createElement('div');
                        wrapper.className = 'searchable-select';
                        const search = document.createElement('input');
                        search.type = 'search';
                        search.className = 'searchable-select-input';
                        search.placeholder = select.dataset.searchPlaceholder || select.options[0]?.textContent.trim() || 'Search or select';
                        search.autocomplete = 'off';
                        search.setAttribute('role', 'combobox');
                        search.setAttribute('aria-expanded', 'false');
                        search.setAttribute('aria-autocomplete', 'list');
                        search.setAttribute('aria-controls', `searchable-options-${index}`);
                        const options = document.createElement('div');
                        options.className = 'searchable-select-options';
                        options.id = `searchable-options-${index}`;
                        options.hidden = true;
                        options.setAttribute('role', 'listbox');
                        wrapper.append(search, options);
                        select.parentNode.insertBefore(wrapper, select);
                        wrapper.append(select);
                        select.classList.add('searchable-select-native');

                        const close = () => {
                            options.hidden = true;
                            search.setAttribute('aria-expanded', 'false');
                        };
                        const sync = () => {
                            const selected = select.selectedOptions[0];
                            search.value = selected?.value ? selected.textContent.trim() : '';
                            search.disabled = select.disabled;
                            options.replaceChildren();
                            Array.from(select.options).forEach((option) => {
                                if (option.hidden || option.disabled) return;
                                const button = document.createElement('button');
                                button.type = 'button';
                                button.className = 'searchable-select-option';
                                button.textContent = option.textContent.trim();
                                button.setAttribute('role', 'option');
                                button.dataset.value = option.value;
                                button.setAttribute('aria-selected', option.selected ? 'true' : 'false');
                                button.addEventListener('mousedown', (event) => event.preventDefault());
                                button.addEventListener('click', () => {
                                    select.value = option.value;
                                    select.dispatchEvent(new Event('change', { bubbles: true }));
                                    sync();
                                    close();
                                });
                                options.append(button);
                            });
                        };
                        const open = (refresh = true) => {
                            if (search.disabled) return;
                            if (refresh) sync();
                            options.hidden = false;
                            search.setAttribute('aria-expanded', 'true');
                        };
                        search.addEventListener('focus', open);
                        search.addEventListener('click', open);
                        search.addEventListener('input', () => {
                            // Do not call sync() while typing: sync() restores the
                            // selected option and would erase the user's query.
                            open(false);
                            const query = search.value.toLowerCase().trim();
                            wrapper.dataset.searchQuery = query;
                            options.querySelectorAll('.searchable-select-option').forEach((option) => {
                                option.hidden = query !== '' && !option.textContent.toLowerCase().includes(query);
                            });
                        });
                        search.addEventListener('keydown', (event) => {
                            if (event.key === 'Escape') close();
                            if (event.key === 'Enter') {
                                const first = options.querySelector('.searchable-select-option:not([hidden])');
                                if (first) first.click();
                            }
                        });
                        select.addEventListener('change', () => {
                            delete wrapper.dataset.searchQuery;
                            sync();
                        });
                        document.addEventListener('click', (event) => {
                            if (!wrapper.contains(event.target)) close();
                        });
                        new MutationObserver(() => {
                            // Location options are loaded asynchronously. Refresh
                            // the list without losing a query already being typed.
                            const query = wrapper.dataset.searchQuery || (document.activeElement === search ? search.value.trim().toLowerCase() : '');
                            sync();
                            if (!query) return;
                            search.value = query;
                            options.querySelectorAll('.searchable-select-option').forEach((option) => {
                                option.hidden = !option.textContent.toLowerCase().includes(query);
                            });
                        }).observe(select, { attributes: true, childList: true, subtree: true });
                        sync();
                    });
                    const correspondence = form.querySelector('[name="residential_address"]');
                    form.querySelector('.address-same-toggle small')?.replaceChildren(document.createTextNode('स्थायी पता पत्राचार पते के समान है'));
                    form.querySelector('#permanent-address-field small')?.replaceChildren(document.createTextNode('स्थायी पता'));
                    form.querySelector('.referred-user-field:not([hidden]) small')?.replaceChildren(document.createTextNode('संदर्भदाता का नाम / किसके द्वारा संदर्भित'));
                    const addressHindi = {
                        '[name="residential_address"]': 'पत्राचार पता',
                        '[name="village_locality"]': 'ग्राम / मोहल्ला',
                        '[name="city"]': 'शहर / कस्बा',
                        '[data-country-select]': 'देश',
                        '[data-state-select]': 'राज्य / क्षेत्र',
                        '[data-state-manual]': 'राज्य / क्षेत्र',
                        '[data-district-select]': 'जिला',
                        '[data-district-manual]': 'जिला / स्थानीय क्षेत्र',
                        '[name="pin_code"]': 'पिन कोड',
                    };
                    Object.entries(addressHindi).forEach(([selector, label]) => {
                        form.querySelector(selector)?.closest('label')?.querySelector('small')?.replaceChildren(document.createTextNode(label));
                    });
                    const legacyReferrer = form.querySelector('.referred-user-field[hidden] select');
                    if (legacyReferrer) {
                        legacyReferrer.disabled = true;
                        legacyReferrer.name = 'referred_by_user_id_legacy';
                        legacyReferrer.id = 'referred-by-user-legacy';
                    }
                    const permanent = form.querySelector('#permanent-address');
                    const sameAddress = form.querySelector('#permanent-address-same');
                    const syncPermanentAddress = () => {
                        if (!correspondence || !permanent || !sameAddress) return;
                        if (sameAddress.checked) {
                            const locationParts = Array.from(form.querySelectorAll('[name="village_locality"], [name="city"], [data-state-select], [data-district-select], [name="pin_code"]'))
                                .map((field) => field.tagName === 'SELECT'
                                    ? field.selectedOptions[0]?.textContent.trim()
                                    : field.value?.trim())
                                .filter((value) => value && !/^select\b/i.test(value))
                                ;
                            permanent.value = [correspondence.value.trim(), ...locationParts].filter(Boolean).join(', ');
                        }
                        permanent.required = !sameAddress.checked;
                        permanent.readOnly = sameAddress.checked;
                    };
                    correspondence?.addEventListener('input', syncPermanentAddress);
                    sameAddress?.addEventListener('change', syncPermanentAddress);
                    syncPermanentAddress();

                    const referrerSelect = form.querySelector('.referred-user-field:not([hidden]) select');
                    const referrerDetails = referrerSelect?.closest('.referred-user-field')?.querySelector('.referred-user-details');
                    const referrerField = referrerSelect?.closest('label.referred-user-field:not([hidden])');
                    const pinField = form.querySelector('[name="pin_code"]')?.closest('label');
                    const locationFields = form.querySelector('[data-location-fields]');
                    const districtField = locationFields?.querySelector('[data-district-select], [data-district-manual]')?.closest('label');
                    const sameAddressField = form.querySelector('#permanent-address-same')?.closest('label');
                    const permanentAddressField = form.querySelector('#permanent-address')?.closest('label');
                    if (districtField && pinField) districtField.after(pinField);
                    if (pinField && sameAddressField) pinField.after(sameAddressField);
                    if (sameAddressField && permanentAddressField) sameAddressField.after(permanentAddressField);
                    if (permanentAddressField && referrerField) permanentAddressField.after(referrerField);
                    const referrersUrl = form.dataset.referrersUrl;
                    const oldReferrer = @json(old('referred_by_user_id'));
                    const loadReferrers = async (event) => {
                        if (!referrerSelect || !referrersUrl) return;
                        const stateId = event?.detail?.stateId || locationFields?.querySelector('[data-state-select]')?.value || '';
                        const districtId = event?.detail?.districtId || locationFields?.querySelector('[data-district-select]')?.value || '';
                        if (!stateId && !districtId) return;
                        referrerSelect.disabled = true;
                        try {
                            const response = await fetch(`${referrersUrl}?state_id=${encodeURIComponent(stateId)}&district_id=${encodeURIComponent(districtId)}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                            if (!response.ok) throw new Error('Unable to load referrers');
                            const users = await response.json();
                            referrerSelect.replaceChildren(new Option('No referrer / कोई संदर्भदाता नहीं', ''));
                            users.forEach((user) => {
                                const option = new Option(user.label, user.id);
                                option.dataset.address = user.address || '';
                                option.dataset.role = user.role || '';
                                option.selected = String(user.id) === String(oldReferrer);
                                referrerSelect.add(option);
                            });
                            referrerSelect.disabled = false;
                            referrerSelect.dispatchEvent(new Event('change', { bubbles: true }));
                        } catch {
                            referrerSelect.replaceChildren(new Option('No referrer / कोई संदर्भदाता नहीं', ''));
                            referrerSelect.disabled = false;
                            referrerSelect.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                    };
                    referrerSelect?.addEventListener('change', () => {
                        const option = referrerSelect.selectedOptions[0];
                        if (!referrerDetails || !option?.value) {
                            if (referrerDetails) referrerDetails.hidden = true;
                            return;
                        }
                        referrerDetails.textContent = `${option.dataset.role || ''}${option.dataset.address ? ` · ${option.dataset.address}` : ''}`;
                        referrerDetails.hidden = false;
                    });
                    locationFields?.addEventListener('location:changed', loadReferrers);

                    form.querySelector('option[value="patron"]')?.remove();
                    form.addEventListener('submit', function (event) {
                        form.querySelectorAll('.client-field-error').forEach((error) => error.remove());
                        form.querySelectorAll('[aria-invalid="true"]').forEach((field) => field.removeAttribute('aria-invalid'));
                        const invalid = Array.from(form.querySelectorAll('input, select, textarea')).filter((field) => {
                            if (field.disabled || !field.willValidate) return false;
                            if (field.type === 'checkbox') return field.required && !field.checked;
                            if (field.required && !String(field.value || '').trim()) return true;
                            return !field.checkValidity();
                        });
                        if (!invalid.length) return;
                        event.preventDefault();
                        invalid.forEach((field) => {
                            const label = field.closest('label');
                            if (!label) return;
                            field.setAttribute('aria-invalid', 'true');
                            const error = document.createElement('span');
                            error.className = 'field-error client-field-error';
                            error.setAttribute('role', 'alert');
                            error.textContent = field.type === 'checkbox'
                                ? 'Please accept this item to continue.'
                                : field.type === 'file' && !field.files.length
                                    ? 'Please choose a file to continue.'
                                    : field.required && !String(field.value || '').trim()
                                        ? 'This field is required.'
                                        : field.validationMessage || 'Please check this field.';
                            label.appendChild(error);
                        });
                        invalid[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                        invalid[0].focus({ preventScroll: true });
                    });
                });
            </script>
        </form>
    </div>
</section>
@endsection
