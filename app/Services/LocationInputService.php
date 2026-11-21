<?php

namespace App\Services;

use App\Models\Country;
use App\Models\District;
use App\Models\MemberProfile;
use App\Models\State;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LocationInputService
{
    public function rules(Request $request): array
    {
        return [
            'country_id' => [
                'required',
                'integer',
                Rule::exists('countries', 'id')->where('is_active', true),
            ],
            'state_id' => [
                'nullable',
                'integer',
                Rule::exists('states', 'id')
                    ->where('country_id', $request->input('country_id'))
                    ->where('is_active', true),
            ],
            'district_id' => [
                'nullable',
                'integer',
                Rule::exists('districts', 'id')
                    ->where('state_id', $request->input('state_id'))
                    ->where('is_active', true),
            ],
            'state_name' => 'nullable|string|max:120',
            'district_name' => 'nullable|string|max:100',
        ];
    }

    public function resolve(array $data): array
    {
        $country = Country::query()
            ->where('is_active', true)
            ->findOrFail($data['country_id']);

        if ($country->states()->where('is_active', true)->exists()) {
            $state = State::query()
                ->where('country_id', $country->id)
                ->where('is_active', true)
                ->find($data['state_id'] ?? null);

            if (!$state) {
                throw ValidationException::withMessages([
                    'state_id' => 'Select a state or region from the selected country.',
                ]);
            }

            if ($state->districts()->where('is_active', true)->exists()) {
                $district = District::query()
                    ->where('state_id', $state->id)
                    ->where('is_active', true)
                    ->find($data['district_id'] ?? null);

                if (!$district) {
                    throw ValidationException::withMessages([
                        'district_id' => 'Select a district from the selected state.',
                    ]);
                }

                $districtName = $district->name;
                $districtId = $district->id;
            } else {
                $districtName = trim($data['district_name'] ?? '');
                if ($districtName === '') {
                    throw ValidationException::withMessages([
                        'district_name' => 'Enter a district or local area.',
                    ]);
                }
                $districtId = null;
            }

            return [
                'country_id' => $country->id,
                'state_id' => $state->id,
                'district_id' => $districtId,
                'country' => $country->name,
                'state' => $state->name,
                'district' => $districtName,
            ];
        }

        $stateName = trim($data['state_name'] ?? '');
        $districtName = trim($data['district_name'] ?? '');
        $messages = [];
        if ($stateName === '') {
            $messages['state_name'] = 'Enter a state, province, or region.';
        }
        if ($districtName === '') {
            $messages['district_name'] = 'Enter a district or local area.';
        }
        if ($messages !== []) {
            throw ValidationException::withMessages($messages);
        }

        return [
            'country_id' => $country->id,
            'state_id' => null,
            'district_id' => null,
            'country' => $country->name,
            'state' => $stateName,
            'district' => $districtName,
        ];
    }

    public function selectedIds(?MemberProfile $profile): array
    {
        if (!$profile) {
            return ['country_id' => null, 'state_id' => null, 'district_id' => null];
        }

        $country = $profile->country_id
            ? Country::find($profile->country_id)
            : Country::where('name', $profile->country)->first();
        $state = $profile->state_id
            ? State::find($profile->state_id)
            : State::query()
                ->where('country_id', $country?->id)
                ->where('name', $profile->state)
                ->first();
        $district = $profile->district_id
            ? District::find($profile->district_id)
            : District::query()
                ->where('state_id', $state?->id)
                ->where('name', $profile->district)
                ->first();

        return [
            'country_id' => $country?->id,
            'state_id' => $state?->id,
            'district_id' => $district?->id,
        ];
    }
}
