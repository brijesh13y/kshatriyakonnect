<div
    data-location-fields
    data-countries-url="{{ route('locations.countries') }}"
    data-states-url-template="{{ url('/api/v1/locations/countries/__COUNTRY__/states') }}"
    data-districts-url-template="{{ url('/api/v1/locations/states/__STATE__/districts') }}"
    data-selected-country="{{ $locationIds['country_id'] ?? '' }}"
    data-selected-state="{{ $locationIds['state_id'] ?? '' }}"
    data-selected-district="{{ $locationIds['district_id'] ?? '' }}"
>
    <label>Country <small>देश</small>
        <select name="country_id" required disabled data-country-select>
            <option value="">Loading countries…</option>
        </select>
    </label>
    <label data-state-select-label hidden>State / Region <small>राज्य / क्षेत्र</small>
        <select name="state_id" disabled data-state-select>
            <option value="">{{ __('site.form.select_state') }}</option>
        </select>
    </label>
    <label data-state-manual-label hidden>State / Region <small>राज्य / क्षेत्र</small>
        <input name="state_name" value="{{ old('state_name', old('state', $manualState ?? '')) }}" maxlength="120" disabled data-state-manual>
    </label>
    <label data-district-select-label hidden>District <small>जिला</small>
        <select name="district_id" disabled data-district-select>
            <option value="">{{ __('site.form.select_district') }}</option>
        </select>
    </label>
    <label data-district-manual-label hidden>District / Local Area <small>जिला / स्थानीय क्षेत्र</small>
        <input name="district_name" value="{{ old('district_name', old('district', $manualDistrict ?? '')) }}" maxlength="120" disabled data-district-manual>
    </label>
    @if($includePin ?? false)
        <label>PIN Code <small>PIN Code</small>
            <input name="pin_code" inputmode="numeric" value="{{ old('pin_code') }}" maxlength="12" required>
        </label>
    @endif
    <p class="registration-note sr-only" role="status" aria-live="polite" data-location-status>Choose your country, then select your state and district.</p>
</div>
