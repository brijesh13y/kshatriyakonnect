<?php
namespace App\Http\Controllers;
use App\Models\DocumentRecord;
use App\Models\Community;
use App\Models\RajvanshClan;
use App\Models\PaymentTransaction;
use App\Services\LocationInputService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Throwable;
class MemberController extends Controller {
    public function dashboard(Request $request)
    {
        $user = Auth::user();
        $tenant = $request->attributes->get('community_tenant');
        $this->authorizeTenantMember($request, $tenant);
        $memberships = $user->communityMemberships()
            ->with(['community', 'communityRole'])
            ->whereHas('community', fn ($query) => $query->where('status', 'approved'))
            ->when($tenant, fn ($query) => $query->where('community_id', $tenant->id))
            ->latest()
            ->get();
        $request->attributes->set('site_community_memberships', $memberships);

        return view('member.dashboard', [
            'profile' => $user->profile,
            'memberships' => $memberships,
            'pendingPayments' => PaymentTransaction::query()
                ->where('user_id', $user->id)
                ->where('status', 'pending')
                ->whereHas('membership', fn ($query) => $query->where('payment_status', 'pending'))
                ->when($tenant, fn ($query) => $query->where('community_id', $tenant->id))
                ->with('community')
                ->latest()
                ->get(),
            'documents' => DocumentRecord::where('user_id', $user->id)
                ->where('document_status', 'Issued')
                ->where('is_latest_version', true)
                ->when($tenant, fn ($query) => $query->where('community_id', $tenant->id))
                ->with('community')
                ->latest('issued_at')
                ->get(),
        ]);
    }
    public function profile(Request $request, LocationInputService $locations){
        $this->authorizeTenantMember($request, $request->attributes->get('community_tenant'));
        $profile = Auth::user()->profile;
        $locationIds = $locations->selectedIds($profile);
        foreach (['country_id', 'state_id', 'district_id'] as $field) {
            $locationIds[$field] = old($field, $locationIds[$field]);
        }
        $clans = RajvanshClan::where('is_active', true)
            ->when($profile?->rajvansh_clan_id, fn ($query, $clanId) => $query->orWhere('id', $clanId))
            ->orderBy('sort_order')
            ->orderBy('clan_english')
            ->get();
        $selectedClan = $clans->firstWhere('id', old('rajvansh_clan_id', $profile?->rajvansh_clan_id));
        $selectedRajvansh = old('rajvansh', $selectedClan?->rajvansh);
        $selectedClanEnglish = old('clan_english', $selectedClan?->clan_english);
        $rajvanshGroups = $clans->unique('rajvansh')->values();

        return view('member.profile', compact('profile', 'locationIds', 'clans', 'rajvanshGroups', 'selectedClanEnglish', 'selectedRajvansh'));
    }
    public function updateProfile(Request $request, LocationInputService $locations) {
        $this->authorizeTenantMember($request, $request->attributes->get('community_tenant'));
        $user=Auth::user();
        $data=$request->validate(array_merge([
            'full_name'=>'required|string|max:160',
            'rajvansh'=>[
                'nullable',
                'string',
                'required_with:rajvansh_clan_id',
                Rule::exists('rajvansh_clans','rajvansh')->where(function ($query) use ($user) {
                    $query->where('is_active', true);
                    if ($user->profile?->rajvansh_clan_id) {
                        $query->orWhere('id', $user->profile->rajvansh_clan_id);
                    }
                }),
            ],
            'clan_english'=>[
                'nullable',
                'string',
                'max:120',
                'required_with:rajvansh,rajvansh_clan_id',
            ],
            'rajvansh_clan_id'=>[
                'nullable',
                'integer',
                'required_with:rajvansh',
                Rule::exists('rajvansh_clans','id')->where(function ($query) use ($request, $user) {
                    $query->where('rajvansh', $request->input('rajvansh'))
                        ->where('clan_english', $request->input('clan_english'))
                        ->where(function ($query) use ($user) {
                            $query->where('is_active', true);
                            if ($user->profile?->rajvansh_clan_id) {
                                $query->orWhere('id', $user->profile->rajvansh_clan_id);
                            }
                        });
                }),
            ],
            'father_name'=>'required|string|max:160',
            'mother_name'=>'nullable|string|max:160',
            'spouse_name'=>'nullable|string|max:160',
            'date_of_birth'=>'required|date|before:today',
            'gender'=>'required|in:male,female,other',
            'mobile'=>['required','string','max:20',Rule::unique('users','mobile')->ignore($user->id)],
            'alternate_mobile'=>'nullable|string|max:20',
            'email'=>['required','email:rfc','max:255',Rule::unique('users','email')->ignore($user->id)],
            'occupation'=>'required|string|max:150',
            'education'=>'nullable|string|max:180',
            'profile_photo'=>'nullable|image|mimes:jpeg,png,webp|max:2048',
            'referred_by'=>'nullable|string|max:160',
            'residential_address'=>'required|string|max:500',
            'village_locality'=>'nullable|string|max:120',
            'city'=>'required|string|max:100',
            'pin_code'=>'required|string|max:12',
            'business_name'=>'nullable|string|max:160',
            'business_category'=>'nullable|string|max:120',
            'designation'=>'nullable|string|max:120',
            'organisation_name'=>'nullable|string|max:160',
            'industry'=>'nullable|string|max:120',
            'work_experience'=>'nullable|integer|between:0,80',
            'professional_skills'=>'nullable|array|max:9',
            'professional_skills.*'=>'in:Agriculture,Business,Education,Engineering,Finance,Healthcare,Law,Technology,Other',
            'website'=>'nullable|url|max:255',
            'linkedin'=>'nullable|url|max:255',
            'membership_type'=>'required|in:general,lifetime',
            'bio'=>'nullable|string|max:1200',
            'directory_visible'=>'nullable|boolean',
            'phone_visible'=>'nullable|boolean',
        ], $locations->rules($request)));
        $location = $locations->resolve($data);
        $photoPath=null;
        $oldPhotoPath=$user->profile?->profile_photo_path;
        try {
            DB::transaction(function () use ($request,$data,$location,$user,&$photoPath) {
                if ($request->hasFile('profile_photo')) {
                    $photoPath=$request->file('profile_photo')->storePublicly('member-photos','public');
                    if (!$photoPath) {
                        throw ValidationException::withMessages(['profile_photo'=>'The profile photograph could not be saved. Please try again.']);
                    }
                }
                $user->update([
                    'name'=>$data['full_name'],
                    'email'=>$data['email'],
                    'mobile'=>$data['mobile'],
                ]);
                $profileData=[
                    'full_name'=>$data['full_name'],
                    'rajvansh_clan_id'=>$data['rajvansh_clan_id'] ?? null,
                    'father_name'=>$data['father_name'],
                    'mother_name'=>$data['mother_name']??null,
                    'spouse_name'=>$data['spouse_name']??null,
                    'date_of_birth'=>$data['date_of_birth'],
                    'gender'=>$data['gender'],
                    'alternate_mobile'=>$data['alternate_mobile']??null,
                    'occupation'=>$data['occupation'],
                    'education'=>$data['education']??null,
                    'referred_by'=>$data['referred_by']??null,
                    'residential_address'=>$data['residential_address'],
                    'village_locality'=>$data['village_locality']??null,
                    'city'=>$data['city'],
                    'district'=>$location['district'],
                    'state'=>$location['state'],
                    'country'=>$location['country'],
                    'country_id'=>$location['country_id'],
                    'state_id'=>$location['state_id'],
                    'district_id'=>$location['district_id'],
                    'pin_code'=>$data['pin_code'],
                    'business_name'=>$data['business_name']??null,
                    'business_category'=>$data['business_category']??null,
                    'designation'=>$data['designation']??null,
                    'organisation_name'=>$data['organisation_name']??null,
                    'industry'=>$data['industry']??null,
                    'work_experience'=>$data['work_experience']??null,
                    'professional_skills'=>$data['professional_skills']??[],
                    'website'=>$data['website']??null,
                    'linkedin'=>$data['linkedin']??null,
                    'membership_type'=>$data['membership_type'],
                    'bio'=>$data['bio']??null,
                    'directory_visible'=>$request->boolean('directory_visible'),
                    'phone_visible'=>$request->boolean('phone_visible'),
                ];
                if ($photoPath) {
                    $profileData['profile_photo_path']=$photoPath;
                }
                $user->profile()->updateOrCreate([], $profileData);
            });
        } catch (Throwable $exception) {
            if ($photoPath) {
                Storage::disk('public')->delete($photoPath);
            }
            throw $exception;
        }

        if ($photoPath && $oldPhotoPath && $oldPhotoPath !== $photoPath) {
            Storage::disk('public')->delete($oldPhotoPath);
        }
        return back()->with('success','Profile updated.');
    }

    public function updatePassword(Request $request): \Illuminate\Http\RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()],
        ]);

        $user = $request->user();
        if (!Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'The current password is incorrect.',
            ]);
        }

        $user->update(['password' => $data['password']]);
        $request->session()->regenerate();

        return back()->with('success', 'Password changed successfully.');
    }

    private function authorizeTenantMember(Request $request, mixed $tenant): void
    {
        if (!$tenant instanceof Community || $request->user()->is_admin) {
            return;
        }

        abort_unless(
            $request->user()->communityMemberships()
                ->where('community_id', $tenant->id)
                ->whereIn('status', ['active', 'pending'])
                ->exists(),
            403,
        );
    }
}
