<?php

namespace Database\Seeders;

use App\Models\Country;
use App\Models\District;
use App\Models\MemberProfile;
use App\Models\State;
use Illuminate\Database\Seeder;
use RuntimeException;

class LocationMasterSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $countries = [];
        $countryNames = json_decode(
            file_get_contents(database_path('data/countries.json')),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );
        if (!is_array($countryNames)) {
            throw new RuntimeException('The country master data must be a JSON object.');
        }

        foreach ($countryNames as $code => $name) {
            if (preg_match('/^[A-Z]{2}$/D', $code) !== 1) {
                continue;
            }
            if (!is_string($name) || trim($name) === '') {
                throw new RuntimeException('The country master data contains an invalid country name.');
            }

            $countries[] = [
                'code' => $code,
                'name' => $name,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        Country::upsert($countries, ['code'], ['name', 'is_active', 'updated_at']);

        $india = Country::where('code', 'IN')->firstOrFail();
        $locationData = json_decode(
            file_get_contents(database_path('data/india-states-districts.json')),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );
        if (!is_array($locationData)) {
            throw new RuntimeException('The Indian state and district master data must be a JSON array.');
        }

        $india->states()->update(['is_active' => false]);
        foreach ($locationData as $stateData) {
            if (
                !is_array($stateData)
                || !is_string($stateData['state'] ?? null)
                || !is_array($stateData['districts'] ?? null)
            ) {
                throw new RuntimeException('The Indian location master data contains an invalid state record.');
            }

            $state = State::updateOrCreate(
                ['country_id' => $india->id, 'name' => trim($stateData['state'])],
                ['is_active' => true],
            );
            $state->districts()->update(['is_active' => false]);

            $districtRows = [];
            foreach (array_unique($stateData['districts']) as $districtName) {
                if (!is_string($districtName) || trim($districtName) === '') {
                    throw new RuntimeException('The Indian location master data contains an invalid district name.');
                }

                $districtRows[] = [
                    'state_id' => $state->id,
                    'name' => trim($districtName),
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($districtRows, 500) as $chunk) {
                District::upsert($chunk, ['state_id', 'name'], ['is_active', 'updated_at']);
            }
        }

        $this->backfillLegacyProfileLocations();
    }

    private function backfillLegacyProfileLocations(): void
    {
        MemberProfile::query()
            ->whereNotNull('country')
            ->where(function ($query) {
                $query->whereNull('country_id')
                    ->orWhereNull('state_id')
                    ->orWhereNull('district_id');
            })
            ->chunkById(200, function ($profiles) {
                foreach ($profiles as $profile) {
                    $country = $profile->country_id
                        ? Country::find($profile->country_id)
                        : Country::where('name', trim($profile->country))->first();
                    if (!$country) {
                        continue;
                    }

                    $state = $profile->state_id
                        ? State::find($profile->state_id)
                        : State::query()
                            ->where('country_id', $country->id)
                            ->where('name', trim((string) $profile->state))
                            ->first();
                    $district = $profile->district_id
                        ? District::find($profile->district_id)
                        : $state?->districts()
                            ->where('name', trim((string) $profile->district))
                            ->first();

                    $profile->update([
                        'country_id' => $profile->country_id ?? $country->id,
                        'state_id' => $profile->state_id ?? $state?->id,
                        'district_id' => $profile->district_id ?? $district?->id,
                    ]);
                }
            });
    }
}
