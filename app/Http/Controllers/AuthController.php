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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use League\Flysystem\FilesystemException;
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
        $clans = RajvanshClan::where('is_active', true)->orderBy('sort_order')->orderBy('clan_english')->get();
        $selectedClan = $clans->firstWhere('id', old('rajvansh_clan_id'));
        $selectedClanEnglish = old('clan_english', $selectedClan?->clan_english);
        $selectedRajvansh = old('rajvansh', $selectedClan?->rajvansh);
        $rajvanshGroups = $clans->unique('rajvansh')->values();
        $registeredUsers = User::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
        $membershipPlans = $selectedCommunity
            ? $selectedCommunity->membershipPlans()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get()
            : collect();

        return view('auth.register', compact('selectedCommunity', 'membershipPlans', 'locationIds', 'clans', 'rajvanshGroups', 'selectedClanEnglish', 'selectedRajvansh', 'registeredUsers'));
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

        foreach (['website', 'linkedin'] as $urlField) {
            $value = $request->input($urlField);
            if (!is_string($value) || trim($value) === '') {
                continue;
            }

            $value = trim($value);
            if (str_starts_with($value, '//')) {
                $value = 'https:'.$value;
            } elseif (!preg_match('/^https?:\/\//i', $value)) {
                $value = 'https://'.$value;
            }

            $request->merge([$urlField => $value]);
        }

        $safeText = ['string', 'not_regex:/[<>]/u'];
        $personName = ['required', 'string', 'max:120', "regex:/^[\p{L}\p{M}]+(?:[ '\-][\p{L}\p{M}]+)*$/u"];

        $data=$request->validate(array_merge([
            'name'=>$personName,
            'rajvansh'=>['required', ...$safeText, Rule::exists('rajvansh_clans','rajvansh')->where('is_active', true)],
            'clan_english'=>['required', 'string', 'max:120', "regex:/^[A-Za-z]+(?:[ '\-][A-Za-z]+)*$/"],
            'rajvansh_clan_id'=>[
                'required',
                'integer',
                Rule::exists('rajvansh_clans','id')->where(function ($query) use ($request) {
                    $query->where('rajvansh', $request->input('rajvansh'))
                        ->where('clan_english', $request->input('clan_english'))
                        ->where('is_active', true);
                }),
            ],
            'father_name'=>['required', 'string', 'max:160', "regex:/^[\p{L}\p{M}]+(?:[ '\-][\p{L}\p{M}]+)*$/u"],
            'mother_name'=>['nullable', 'string', 'max:160', "regex:/^[\p{L}\p{M}]+(?:[ '\-][\p{L}\p{M}]+)*$/u"],
            'spouse_name'=>['nullable', 'string', 'max:160', "regex:/^[\p{L}\p{M}]+(?:[ '\-][\p{L}\p{M}]+)*$/u"],
            'date_of_birth'=>'required|date|before:today',
            'gender'=>'required|in:male,female,other',
            'mobile'=>['required', 'digits:10', 'unique:users,mobile'],
            'email'=>'required|email:rfc|max:255|unique:users,email',
            'education'=>['nullable', ...$safeText, 'max:180'],
            'profile_photo'=>'required|image|mimes:jpeg,jpg,png,webp|max:2048',
            'government_id_type'=>'required|in:Aadhaar Card,PAN Card,Driving Licence',
            'government_id_document'=>'required|file|mimes:jpeg,jpg,png,webp,pdf|max:5120',
            'referred_by_user_id'=>[
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('status', 'active')),
            ],
            'residential_address'=>['required', ...$safeText, 'max:500'],
            'permanent_address'=>['required_without:permanent_address_same', ...$safeText, 'max:500'],
            'permanent_address_same'=>'nullable|boolean',
            'village_locality'=>['nullable', ...$safeText, 'max:120'],
            'city'=>['required', ...$safeText, 'max:100'],
            'pin_code'=>['required', 'digits_between:4,12'],
            'business_name'=>['nullable', ...$safeText, 'max:160'],
            'business_category'=>['nullable', ...$safeText, 'max:120'],
            'designation'=>['nullable', ...$safeText, 'max:120'],
            'organisation_name'=>['nullable', ...$safeText, 'max:160'],
            'industry'=>['nullable', ...$safeText, 'max:120'],
            'work_experience'=>'nullable|integer|between:0,80',
            'professional_skills'=>'nullable|array|max:9',
            'professional_skills.*'=>'in:Agriculture,Business,Education,Engineering,Finance,Healthcare,Law,Technology,Other',
            'website'=>'nullable|string|max:255|url:http,https',
            'linkedin'=>'nullable|string|max:255|url:http,https',
            'membership_type'=>'required|string|max:40',
            'community_id'=>['nullable','integer',Rule::exists('communities','id')->where('status','approved')],
            'terms'=>'accepted',
            'privacy_consent'=>'accepted',
            'password'=>['required','confirmed',Password::min(10)->letters()->numbers()],
        ], $locations->rules($request)), [
            'rajvansh_clan_id.exists' => 'Select a valid clan for the Rajvansh you chose.',
            'clan_english.required' => 'Choose your Clan / Surname first.',
            'date_of_birth.before' => 'Your date of birth must be before today.',
            'mobile.unique' => 'This mobile number is already registered. Sign in or use another number.',
            'email.email' => 'Enter a valid email address, for example name@example.com.',
            'email.unique' => 'This email address is already registered. Sign in or use another address.',
            'website.url' => 'Enter a valid website address, such as example.com or https://example.com.',
            'linkedin.url' => 'Enter a valid LinkedIn address, such as linkedin.com/in/your-name.',
            'profile_photo.required' => 'Choose a profile photograph to continue.',
            'profile_photo.uploaded' => 'The profile photograph did not finish uploading. Please retry with an image under 2 MB.',
            'profile_photo.image' => 'The profile photograph must be a valid image file.',
            'profile_photo.mimes' => 'The profile photograph must be a JPG, JPEG, PNG, or WebP image.',
            'profile_photo.max' => 'The profile photograph must not exceed 2 MB.',
            'government_id_document.required' => 'Choose a government ID document to continue.',
            'government_id_document.uploaded' => 'The government ID document did not finish uploading. Please retry with a file under 5 MB.',
            'government_id_document.mimes' => 'The government ID document must be a JPG, JPEG, PNG, WebP, or PDF file.',
            'government_id_document.max' => 'The government ID document must not exceed 5 MB.',
            'terms.accepted' => 'Accept the membership terms to continue.',
            'privacy_consent.accepted' => 'Give consent for the authorised use of your information to continue.',
            'password.confirmed' => 'The password confirmation does not match.',
        ], [
            'name' => 'full name',
            'rajvansh' => 'Rajvansh',
            'clan_english' => 'Clan / Surname',
            'rajvansh_clan_id' => 'clan',
            'father_name' => "father's name",
            'mother_name' => "mother's name",
            'spouse_name' => "spouse's name",
            'date_of_birth' => 'date of birth',
            'gender' => 'gender',
            'mobile' => 'mobile number',
            'email' => 'email address',
            'education' => 'education',
            'profile_photo' => 'profile photograph',
            'government_id_type' => 'government ID type',
            'government_id_document' => 'government ID document',
            'referred_by_user_id' => 'referrer',
            'residential_address' => 'residential address',
            'permanent_address' => 'permanent address',
            'city' => 'city or town',
            'country_id' => 'country',
            'state_id' => 'state or region',
            'district_id' => 'district',
            'pin_code' => 'PIN code',
            'membership_type' => 'membership category',
            'terms' => 'membership terms',
            'privacy_consent' => 'privacy consent',
            'password' => 'password',
            'password_confirmation' => 'password confirmation',
        ]);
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
                $photoPath = $this->storeRegistrationFile(
                    $request->file('profile_photo'),
                    'profile_photo',
                    'member-photos',
                    'public',
                    true,
                    'Your photo passed validation, but the server could not write it to profile-photo storage. Please try again. If this continues, ask the site administrator to check the member-photo storage permissions.'
                );
                $governmentIdPath = $this->storeRegistrationFile(
                    $request->file('government_id_document'),
                    'government_id_document',
                    'member-government-documents',
                    'local',
                    false,
                    'The server could not save your government ID document. Please try again. If this keeps happening, contact the site administrator.'
                );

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
                    'alternate_mobile'=>null,
                    'occupation'=>null,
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
        $data=$request->validate([
            'login'=>['required', 'string', 'max:255'],
            'password'=>['required', 'string', 'max:255'],
        ]);
        $identifier = trim($data['login']);
        if (!filter_var($identifier, FILTER_VALIDATE_EMAIL) && !preg_match('/^\d{10}$/', $identifier)) {
            throw ValidationException::withMessages(['login'=>'Enter a valid email address or a 10-digit mobile number.']);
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

    private function storeRegistrationFile(
        UploadedFile $file,
        string $field,
        string $directory,
        string $disk,
        bool $public,
        string $userMessage
    ): string {
        try {
            $diskConfig = config("filesystems.disks.{$disk}");
            $diskConfig['throw'] = true;
            $filesystem = Storage::build($diskConfig);
            $path = $filesystem->putFileAs(
                $directory,
                $file,
                $file->hashName(),
                $public ? ['visibility' => 'public'] : []
            );
        } catch (FilesystemException $exception) {
            Log::error('Registration file could not be stored.', [
                'field' => $field,
                'disk' => $disk,
                'exception' => $exception,
            ]);

            throw ValidationException::withMessages([$field => $userMessage]);
        }

        if (!$path) {
            $storageRoot = config("filesystems.disks.{$disk}.root");
            $storageDirectory = $storageRoot
                ? rtrim($storageRoot, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$directory
                : null;
            Log::error('Registration file write returned no path.', [
                'field' => $field,
                'disk' => $disk,
                'storage_root' => $storageRoot,
                'storage_root_exists' => $storageRoot ? is_dir($storageRoot) : false,
                'storage_root_writable' => $storageRoot ? is_writable($storageRoot) : false,
                'storage_directory' => $storageDirectory,
                'storage_directory_exists' => $storageDirectory ? is_dir($storageDirectory) : false,
                'storage_directory_writable' => $storageDirectory
                    ? (is_dir($storageDirectory) ? is_writable($storageDirectory) : is_writable($storageRoot))
                    : false,
            ]);

            throw ValidationException::withMessages([$field => $userMessage]);
        }

        return $path;
    }

}
