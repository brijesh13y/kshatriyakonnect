<?php
namespace App\Http\Controllers;
use App\Models\ContentItem;
use App\Models\Community;
use App\Models\PaymentTransaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rules\Password;
use Throwable;
class AdminController extends Controller {
    public function dashboard(){
        return view('admin.dashboard',[
            'pending'=>User::where('status','pending')->count(),
            'members'=>User::count(),
            'items'=>ContentItem::count(),
            'communities'=>Community::count(),
            'pendingCommunities'=>Community::where('status','pending')->count(),
            'recent'=>User::latest()->take(8)->get(),
            'recentCommunities'=>Community::with('submitter')->where('status','pending')->latest()->take(5)->get(),
            'servicesIntro'=>ContentItem::where('slug','homepage-services-intro')->first(),
        ]);
    }
    public function createCommunityAdmin(Request $request) {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('users', 'email')],
            'mobile' => ['required', 'string', 'max:20', Rule::unique('users', 'mobile')],
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()],
        ]);

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'mobile' => $data['mobile'],
            'password' => $data['password'],
            'is_admin' => false,
            'status' => 'active',
        ]);

        return back()->with('success', 'Community Admin account created and activated. Select it during community approval.');
    }
    public function users(Request $request){
        $filters=$request->validate([
            'q'=>'nullable|string|max:120',
            'status'=>['nullable',Rule::in(['pending','active','suspended','rejected'])],
            'role'=>['nullable',Rule::in(['super_admin','community_admin','member'])],
        ]);
        $users=User::query()
            ->with('communityMemberships.community:id,name')
            ->when($filters['q']??null,function($query,$term){$query->where(function($search)use($term){$search->where('name','like','%'.$term.'%')->orWhere('email','like','%'.$term.'%')->orWhere('mobile','like','%'.$term.'%');});})
            ->when($filters['status']??null,fn($query,$status)=>$query->where('status',$status))
            ->when($filters['role'] ?? null, function ($query, $role) {
                if ($role === 'super_admin') {
                    $query->where('is_admin', true);
                } elseif ($role === 'community_admin') {
                    $query->where('is_admin', false)->whereHas('communityMemberships', fn ($membership) => $membership->where('role', 'community_admin'));
                } else {
                    $query->where('is_admin', false)->whereDoesntHave('communityMemberships', fn ($membership) => $membership->where('role', 'community_admin'));
                }
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $roleMetrics = [
            'total' => User::count(),
            'super_admin' => User::where('is_admin', true)->count(),
            'community_admin' => User::where('is_admin', false)->whereHas('communityMemberships', fn ($membership) => $membership->where('role', 'community_admin'))->count(),
            'member' => User::where('is_admin', false)->whereDoesntHave('communityMemberships', fn ($membership) => $membership->where('role', 'community_admin'))->count(),
        ];

        return view('admin.users',compact('users', 'roleMetrics'));
    }
    public function showUser(User $user) {
        $user->load(['profile.rajvanshClan', 'communityMemberships.community', 'communityMemberships.communityRole']);
        return view('admin.user-profile', compact('user'));
    }
    public function resetUserPassword(Request $request, User $user) {
        $data = $request->validate([
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()],
        ]);

        $user->update(['password' => $data['password']]);
        if ($request->user()->id !== $user->id) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        return back()->with('success', 'Password updated for '.$user->name.'.');
    }
    public function updateUser(Request $request, User $user) {
        $data=$request->validate(['status'=>'required|in:pending,active,suspended,rejected','is_admin'=>'nullable|boolean']);
        if ($request->user()->is($user) && (!$request->boolean('is_admin') || $data['status'] !== 'active')) {
            return back()->withErrors(['user' => 'You cannot remove your own super-admin access or deactivate your signed-in account.']);
        }
        $user->update(['status'=>$data['status'],'is_admin'=>$request->boolean('is_admin')]);
        return back()->with('success','Member account updated.');
    }
    public function deleteUser(Request $request, User $user) {
        if ($request->user()->is($user) || $user->is_admin) {
            return back()->withErrors(['user' => 'Super-admin accounts and your signed-in account cannot be deleted here.']);
        }
        if ($user->communityMemberships()->where('role', 'community_admin')->exists()) {
            return back()->withErrors(['user' => 'Reassign or remove this account’s Community Admin roles before deleting it.']);
        }
        if ($user->submittedCommunities()->exists()) {
            return back()->withErrors(['user' => 'This account submitted a community and cannot be deleted while that community record exists.']);
        }
        if (DB::table('community_payout_requests')->where('requested_by', $user->id)->exists()) {
            return back()->withErrors(['user' => 'This account has payout records and cannot be deleted.']);
        }
        if (PaymentTransaction::query()->where('user_id', $user->id)->where('gateway', '!=', 'test')->where('status', 'paid')->exists()) {
            return back()->withErrors(['user' => 'This account has completed non-test payments and cannot be deleted.']);
        }

        $profile = $user->profile;
        $profilePhotoPath = $profile?->profile_photo_path;
        $governmentIdPath = $profile?->government_id_path;

        DB::transaction(function () use ($user): void {
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->delete();
        });

        $filesRemoved = true;
        if ($profilePhotoPath) {
            $filesRemoved = Storage::disk('public')->delete($profilePhotoPath) && $filesRemoved;
        }
        if ($governmentIdPath) {
            $filesRemoved = Storage::disk('local')->delete($governmentIdPath) && $filesRemoved;
        }
        if (!$filesRemoved) {
            return back()->withErrors(['user' => 'The account was deleted, but some personal files could not be removed from storage.']);
        }

        return back()->with('success', 'Member account deleted. Unpaid payment attempts, test payment records and memberships were removed; issued document and audit history was retained where supported.');
    }
    public function grievances() {
        $grievances = DB::table('grievances')->latest()->paginate(12)->withQueryString();
        return view('admin.grievances', compact('grievances'));
    }
    public function updateGrievance(Request $request, int $grievance) {
        $data = $request->validate(['status' => ['required', Rule::in(['open', 'in_progress', 'resolved', 'closed'])]]);
        DB::table('grievances')->where('id', $grievance)->update([...$data, 'updated_at' => now()]);
        return back()->with('success', 'Helpdesk message status updated.');
    }
    public function content(Request $request) {
        $filters=$request->validate([
            'q'=>'nullable|string|max:120',
            'module'=>['nullable',Rule::in(ContentItem::MODULES)],
            'status'=>['nullable',Rule::in(['draft','pending','published','rejected'])],
            'community_id'=>['nullable','integer',Rule::exists('communities','id')],
        ]);
        $items=ContentItem::query()
            ->with('community:id,name')
            ->when($filters['q']??null,function($query,$term){$query->where(function($search)use($term){$search->where('title','like','%'.$term.'%')->orWhere('summary','like','%'.$term.'%');});})
            ->when($filters['module']??null,fn($query,$module)=>$query->where('module',$module))
            ->when($filters['status']??null,fn($query,$status)=>$query->where('status',$status))
            ->when($filters['community_id'] ?? null, fn($query, $communityId) => $query->where('community_id', $communityId))
            ->latest()
            ->paginate(10)
            ->withQueryString();
        $communities=Community::query()->orderBy('name')->get(['id','name']);
        $servicesIntro = ContentItem::where('slug', 'homepage-services-intro')->first();
        return view('admin.content.index',compact('items','communities','servicesIntro'));
    }
    public function createContent(Request $request){ return view('admin.content.form',['item'=>new ContentItem(['module'=>$request->query('module','pages')]),'communities'=>Community::query()->where('status','approved')->orderBy('name')->get(['id','name'])]); }
    public function storeContent(Request $request) {
        $data=$this->validateContent($request); $data['slug']=Str::slug($data['title']).'-'.Str::lower(Str::random(5)); $data['created_by']=$request->user()->id;
        unset($data['image'], $data['remove_image']);
        $imagePath = null;
        try {
            if ($request->hasFile('image')) {
                $imagePath = $this->storeContentImage($request);
                $data['image_path'] = $imagePath;
            }
            ContentItem::create($data);
        } catch (Throwable $exception) {
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }
            throw $exception;
        }
        return redirect()->route('admin.content')->with('success','Content created.');
    }
    public function editContent(ContentItem $item){ return view('admin.content.form',['item'=>$item,'communities'=>Community::query()->where('status','approved')->orderBy('name')->get(['id','name'])]); }
    public function updateContent(Request $request, ContentItem $item) {
        $data=$this->validateContent($request);
        if ($data['module'] !== 'organization') {
            $data['parent_id'] = null;
        }
        $removeImage = $request->boolean('remove_image');
        unset($data['image'], $data['remove_image']);
        $oldImagePath = $item->image_path;
        $newImagePath = null;
        try {
            if ($request->hasFile('image')) {
                $newImagePath = $this->storeContentImage($request);
                $data['image_path'] = $newImagePath;
            } elseif ($removeImage) {
                $data['image_path'] = null;
            }
            $item->update($data);
        } catch (Throwable $exception) {
            if ($newImagePath) {
                Storage::disk('public')->delete($newImagePath);
            }
            throw $exception;
        }
        if ($oldImagePath && ($newImagePath || $removeImage)) {
            Storage::disk('public')->delete($oldImagePath);
        }
        return redirect()->route('admin.content')->with('success','Content updated.');
    }
    public function deleteContent(ContentItem $item){ $item->delete(); if ($item->image_path) { Storage::disk('public')->delete($item->image_path); } return back()->with('success','Content deleted.'); }
    private function validateContent(Request $request): array {
        return $request->validate([
            'community_id'=>['nullable','integer',Rule::exists('communities','id')->where(fn($query)=>$query->where('status','approved'))],
            'module'=>['required',Rule::in(ContentItem::MODULES)],
            'title'=>'required|string|max:180',
            'summary'=>'nullable|string|max:400',
            'body'=>'required|string|max:20000',
            'translations'=>['nullable','array'],
            'translations.hi'=>['nullable','array'],
            'translations.hi.title'=>'nullable|string|max:180',
            'translations.hi.summary'=>'nullable|string|max:400',
            'translations.hi.body'=>'nullable|string|max:20000',
            'translations.hi.location'=>'nullable|string|max:180',
            'location'=>'nullable|string|max:180',
            'source_url'=>'nullable|url|max:500',
            'reviewed_at'=>'nullable|date',
            'status'=>'required|in:draft,pending,published,rejected',
            'featured'=>'nullable|boolean',
            'published_at'=>'nullable|date',
            'parent_id'=>['nullable','integer',Rule::exists('content_items','id')->where(function ($query) use ($request) { $query->where('module','organization'); $request->filled('community_id') ? $query->where('community_id',$request->input('community_id')) : $query->whereNull('community_id'); })],
            'image'=>'nullable|image|mimes:jpeg,png,webp|max:5120',
            'remove_image'=>'nullable|boolean',
        ]);
    }

    private function storeContentImage(Request $request): string
    {
        $path = $request->file('image')->storePublicly('community-content', 'public');
        if (!$path) {
            throw ValidationException::withMessages([
                'image' => 'The content image could not be saved. Please try again.',
            ]);
        }

        return $path;
    }

}
