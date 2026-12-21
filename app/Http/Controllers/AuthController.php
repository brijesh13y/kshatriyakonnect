<?php
namespace App\Http\Controllers;
use App\Models\User;
use App\Models\MemberProfile;
use App\Models\Community;
use App\Models\CommunityMembership;
use App\Models\PaymentTransaction;
use App\Models\CommunityMembershipPlan;
use App\Models\Country;
use App\Models\RajvanshClan;
use App\Services\LocationInputService;
use App\Services\SiteMailer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;
class AuthController extends Controller {
    public function tenantRegister(Request $request, string $tenant, LocationInputService $locations) {
        $this->assertTenant($request, $tenant);
        return $this->showRegister($request, $locations);
    }

    public function tenantStoreRegistration(Request $request, string $tenant, LocationInputService $locations, SiteMailer $mailer) {
        $this->assertTenant($request, $tenant);
        return $this->register($request, $locations, $mailer);
    }

    public function tenantLogin(Request $request, string $tenant) {
        $this->assertTenant($request, $tenant);
        return $this->showLogin();
    }

    public function tenantAuthenticate(Request $request, string $tenant) {
        return $this->login($request, $this->assertTenant($request, $tenant));
    }

    public function tenantLogout(Request $request, string $tenant) {
        $this->assertTenant($request, $tenant);
        return $this->logout($request);
    }

    public function showRegister(Request $request, LocationInputService $locations){
        $tenant = $request->attributes->get('community_tenant');
        $communities = $tenant
            ? collect()
            : Community::where('status','approved')->withCount('activeMemberships')->orderBy('name')->get();
        $communitySlug = $tenant ? null : $request->query('community');

        if (!$tenant && $communitySlug === null) {
            return view('auth.choose-community', compact('communities'));
        }

        $selectedCommunity = $tenant ?: ($communitySlug === 'none'
            ? null
            : Community::where('status','approved')->where('slug',$communitySlug)->firstOrFail());

        $locationIds = $locations->selectedIds(null);
        $locationIds['country_id'] = old('country_id', Country::where('code', 'IN')->value('id'));
        $clans = RajvanshClan::orderBy('sort_order')->get();
        $selectedClan = $clans->firstWhere('id', old('rajvansh_clan_id'));
        $selectedRajvansh = old('rajvansh', $selectedClan?->rajvansh);
        $registeredUsers = User::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
        $membershipPlans = $selectedCommunity
            ? $selectedCommunity->membershipPlans()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get()
            : collect();

        return view('auth.register', compact('selectedCommunity', 'membershipPlans', 'locationIds', 'clans', 'selectedRajvansh', 'registeredUsers'));
    }

    public function referrers(Request $request, Community $community)
    {
        abort_unless($community->status === 'approved', 404);

        $stateId = $request->integer('state_id') ?: null;
        $districtId = $request->integer('district_id') ?: null;
        $query = CommunityMembership::query()
            ->with(['user.profile', 'communityRole'])
            ->where('community_id', $community->id)
            ->where('status', 'active')
            ->whereHas('user', fn ($users) => $users->where('status', 'active'))
            ->when($districtId, fn ($memberships) => $memberships->whereHas('user.profile', fn ($profiles) => $profiles->where('district_id', $districtId)))
            ->when(!$districtId && $stateId, fn ($memberships) => $memberships->whereHas('user.profile', fn ($profiles) => $profiles->where('state_id', $stateId)));

        $memberships = $query->get();
        if ($memberships->isEmpty()) {
            $memberships = CommunityMembership::query()
                ->with(['user.profile', 'communityRole'])
                ->where('community_id', $community->id)
                ->where('role', 'community_admin')
                ->whereHas('user', fn ($users) => $users->where('status', 'active'))
                ->get();
        }

        $referrers = $memberships->unique('user_id')->values()->map(function (CommunityMembership $membership) {
            $profile = $membership->user->profile;
            return [
                'id' => $membership->user_id,
                'label' => $membership->user->name.' — '.($membership->communityRole?->name ?: str_replace('_', ' ', ucfirst($membership->role))),
                'name' => $membership->user->name,
                'role' => $membership->communityRole?->name ?: str_replace('_', ' ', ucfirst($membership->role)),
                'address' => collect([$profile?->residential_address, $profile?->village_locality, $profile?->city, $profile?->district, $profile?->state, $profile?->pin_code])->filter()->implode(', '),
            ];
        });

        if ($referrers->isNotEmpty()) {
            return $referrers;
        }

        // Last fallback: installations may use a global administrator without
        // creating a community_admin membership row.
        return User::query()
            ->with('profile')
            ->where('is_admin', true)
            ->where('status', 'active')
            ->orderBy('name')
            ->get()
            ->map(function (User $user) {
                $profile = $user->profile;
                return [
                    'id' => $user->id,
                    'label' => $user->name.' — Community Admin',
                    'name' => $user->name,
                    'role' => 'Community Admin',
                    'address' => collect([$profile?->residential_address, $profile?->village_locality, $profile?->city, $profile?->district, $profile?->state, $profile?->pin_code])->filter()->implode(', '),
                ];
            });
    }
    public function register(Request $request, LocationInputService $locations, SiteMailer $mailer) {
        $tenant = $request->attributes->get('community_tenant');
        if ($tenant instanceof Community) {
            $request->merge(['community_id' => $tenant->id]);
        }

        $data=$request->validate(array_merge([
            'name'=>'required|string|max:120',
            'rajvansh'=>['required','string',Rule::exists('rajvansh_clans','rajvansh')],
            'rajvansh_clan_id'=>[
                'required',
                'integer',
                Rule::exists('rajvansh_clans','id')->where('rajvansh', $request->input('rajvansh')),
            ],
            'father_name'=>'required|string|max:160',
            'mother_name'=>'nullable|string|max:160',
            'spouse_name'=>'nullable|string|max:160',
            'date_of_birth'=>'required|date|before:today',
            'gender'=>'required|in:male,female,other',
            'mobile'=>'required|string|max:20|unique:users,mobile',
            'alternate_mobile'=>'nullable|string|max:20',
            'email'=>'required|email:rfc|max:255|unique:users,email',
            'occupation'=>'required|string|max:150',
            'education'=>'nullable|string|max:180',
            'profile_photo'=>'required|image|mimes:jpeg,png,webp|max:2048',
            'government_id_type'=>'required|in:Aadhaar Card,PAN Card,Driving Licence',
            'government_id_document'=>'required|file|mimes:jpeg,png,pdf|max:5120',
            'referred_by_user_id'=>[
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('status', 'active')),
            ],
            'residential_address'=>'required|string|max:500',
            'permanent_address'=>'required_without:permanent_address_same|string|max:500',
            'permanent_address_same'=>'nullable|boolean',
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
            'membership_type'=>'required|string|max:40',
            'community_id'=>['nullable','integer',Rule::exists('communities','id')->where('status','approved')],
            'terms'=>'accepted',
            'privacy_consent'=>'accepted',
            'password'=>['required','confirmed',Password::min(10)->letters()->numbers()],
        ], $locations->rules($request)));
        if ($request->boolean('permanent_address_same')) {
            $data['permanent_address'] = $data['residential_address'];
        }
        $location = $locations->resolve($data);
        $registrationCommunity = !empty($data['community_id'])
            ? Community::where('status', 'approved')->findOrFail($data['community_id'])
            : null;
        $membershipPlan = $registrationCommunity
            ? $registrationCommunity->membershipPlans()->where('slug', $data['membership_type'])->where('is_active', true)->firstOrFail()
            : null;

        $photoPath = null;
        $governmentIdPath = null;
        try {
            $user = DB::transaction(function () use ($request, $data, $location, $registrationCommunity, $membershipPlan, &$photoPath, &$governmentIdPath) {
                if ($request->hasFile('profile_photo')) {
                    $photoPath = $request->file('profile_photo')->storePublicly('member-photos', 'public');
                    if (!$photoPath) {
                        throw ValidationException::withMessages(['profile_photo'=>'The profile photograph could not be saved. Please try again.']);
                    }
                }

                $governmentIdPath = $request->file('government_id_document')->store('member-government-documents', 'local');
                if (!$governmentIdPath) {
                    throw ValidationException::withMessages(['government_id_document'=>'The government ID document could not be saved. Please try again.']);
                }

                $user = User::create([
                    'name'=>$data['name'],
                    'email'=>$data['email'],
                    'mobile'=>$data['mobile'],
                    'password'=>$data['password'],
                    'status'=>'pending',
                ]);
                MemberProfile::create([
                    'user_id'=>$user->id,
                    'member_id'=>$registrationCommunity
                        ? $registrationCommunity->memberIdFor((int) $user->id)
                        : 'KC-'.now()->format('Y').'-'.str_pad((string) $user->id, 6, '0', STR_PAD_LEFT),
                    'full_name'=>$user->name,
                    'rajvansh_clan_id'=>$data['rajvansh_clan_id'],
                    'father_name'=>$data['father_name'],
                    'mother_name'=>$data['mother_name'] ?? null,
                    'spouse_name'=>$data['spouse_name'] ?? null,
                    'date_of_birth'=>$data['date_of_birth'],
                    'gender'=>$data['gender'],
                    'alternate_mobile'=>$data['alternate_mobile'] ?? null,
                    'occupation'=>$data['occupation'],
                    'education'=>$data['education'] ?? null,
                    'profile_photo_path'=>$photoPath,
                    'government_id_type'=>$data['government_id_type'],
                    'government_id_path'=>$governmentIdPath,
                    'referred_by_user_id'=>$data['referred_by_user_id'] ?? null,
                    'referred_by'=>!empty($data['referred_by_user_id'])
                        ? User::query()->whereKey($data['referred_by_user_id'])->value('name')
                        : null,
                    'residential_address'=>$data['residential_address'],
                    'permanent_address'=>$data['permanent_address'],
                    'village_locality'=>$data['village_locality'] ?? null,
                    'city'=>$data['city'],
                    'district'=>$location['district'],
                    'state'=>$location['state'],
                    'country'=>$location['country'],
                    'country_id'=>$location['country_id'],
                    'state_id'=>$location['state_id'],
                    'district_id'=>$location['district_id'],
                    'pin_code'=>$data['pin_code'],
                    'business_name'=>$data['business_name'] ?? null,
                    'business_category'=>$data['business_category'] ?? null,
                    'designation'=>$data['designation'] ?? null,
                    'organisation_name'=>$data['organisation_name'] ?? null,
                    'industry'=>$data['industry'] ?? null,
                    'work_experience'=>$data['work_experience'] ?? null,
                    'professional_skills'=>$data['professional_skills'] ?? [],
                    'website'=>$data['website'] ?? null,
                    'linkedin'=>$data['linkedin'] ?? null,
                    'membership_type'=>$data['membership_type'],
                    'declaration_accepted'=>true,
                    'privacy_consent'=>true,
                    'registration_place'=>$data['city'],
                ]);
                if (!empty($data['community_id'])) {
                    $membership = CommunityMembership::create([
                        'community_id' => $data['community_id'],
                        'user_id' => $user->id,
                        'status' => 'pending',
                        'role' => 'member',
                        'payment_status' => 'pending',
                    ]);
                    PaymentTransaction::create([
                        'user_id' => $user->id,
                        'community_id' => $data['community_id'],
                        'community_membership_id' => $membership->id,
                        'amount' => $membershipPlan?->amount ?? config('site.membership_fees.'.$data['membership_type']),
                        'currency' => 'INR',
                        'gateway' => 'test',
                        'status' => 'pending',
                        'gateway_order_id' => 'TEST-'.now()->format('YmdHis').'-'.Str::upper(Str::random(8)),
                    ]);
                }
                return $user;
            });
        } catch (Throwable $exception) {
            if ($photoPath) {
                Storage::disk('public')->delete($photoPath);
            }
            if ($governmentIdPath) {
                Storage::disk('local')->delete($governmentIdPath);
            }
            throw $exception;
        }

        $mailer->send($user->email, 'Registration received - Kshatriya Connect', "Hello {$user->name},\n\nYour Kshatriya Connect registration has been received and is pending review. We will notify you when your membership status changes.");
        if ($mailer->adminAddress()) {
            $mailer->send($mailer->adminAddress(), 'New member registration: '.$user->name, "Name: {$user->name}\nEmail: {$user->email}\nMobile: {$user->mobile}\nStatus: pending");
        }

        Auth::login($user); $request->session()->regenerate();
        $portalCommunity = $tenant instanceof Community
            ? $tenant
            : (!empty($data['community_id']) ? Community::find($data['community_id']) : null);

        if ($portalCommunity) {
            $request->session()->put('current_community_id', $portalCommunity->id);

            return redirect()->route('member.community-payment.show', [
                'payment' => PaymentTransaction::where('user_id', $user->id)->latest()->firstOrFail(),
            ])->with('success', 'Registration saved. Complete the test payment to submit your membership request.');
        }

        return redirect()->route('member.dashboard')->with('success','Account created. Your membership is pending review.');
    }
    public function showLogin(){ return view('auth.login'); }
    public function login(Request $request, ?Community $tenant = null) {
        $data=$request->validate(['login'=>'nullable|string|max:255','email'=>'nullable|email|max:255','password'=>'required|string']);
        $identifier = trim($data['login'] ?? $data['email'] ?? '');
        if ($identifier === '') {
            throw ValidationException::withMessages(['login'=>__('site.social.login_identifier_required')]);
        }
        $user = User::query()
            ->where(fn ($query) => $query->where('email', $identifier)->orWhere('mobile', $identifier))
            ->first();
        $credentials = $user
            ? ['email' => $user->email, 'password' => $data['password']]
            : ['email' => $identifier, 'password' => $data['password']];
        if (!Auth::attempt($credentials, $request->boolean('remember'))) return back()->withErrors(['login'=>__('site.social.login_failed')])->onlyInput('login');
        $request->session()->regenerate();
        $user = $request->user();

        if ($tenant) {
            $tenantMembership = $user->communityMemberships()
                ->where('community_id', $tenant->id)
                ->whereIn('status', ['active', 'pending'])
                ->first();

            if ($user->is_admin || $tenantMembership) {
                $request->session()->put('current_community_id', $tenant->id);

                $pendingPayment = $tenantMembership?->paymentTransactions()
                    ->where('status', 'pending')
                    ->latest()
                    ->first();

                if ($pendingPayment) {
                    return redirect()->route('member.community-payment.show', ['payment' => $pendingPayment]);
                }

                return redirect()->route('tenant.member.dashboard', ['tenant' => $tenant->tenant_slug]);
            }

            return redirect()->route('tenant.home', ['tenant' => $tenant->tenant_slug]);
        }

        $destination = $user->is_admin ? route('admin.dashboard') : route('member.dashboard');

        return redirect()->intended($destination);
    }
    public function logout(Request $request) {
        $tenant = $request->attributes->get('community_tenant');
        Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken();
        return $tenant instanceof Community
            ? redirect()->route('tenant.home', ['tenant' => $tenant->tenant_slug])
            : redirect()->route('home');
    }

    private function assertTenant(Request $request, string $tenant): Community
    {
        $community = $request->attributes->get('community_tenant');
        abort_unless($community instanceof Community && $community->matchesTenantPath($tenant), 404);

        return $community;
    }

}
