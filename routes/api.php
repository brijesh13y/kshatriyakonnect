<?php
use Illuminate\Support\Facades\Route;
use App\Models\{Community,ContentItem};
use App\Http\Controllers\LocationController;
use App\Http\Controllers\AuthController;
use Illuminate\Http\Request;
Route::middleware('throttle:60,1')->prefix('v1/locations')->name('locations.')->group(function () {
 Route::get('/countries', [LocationController::class, 'countries'])->name('countries');
 Route::get('/countries/{country}/states', [LocationController::class, 'states'])->name('states');
 Route::get('/states/{state}/districts', [LocationController::class, 'districts'])->name('districts');
});
Route::middleware('throttle:60,1')->prefix('v1')->group(function(){
 Route::get('/communities/{community}/referrers', [AuthController::class, 'referrers'])->name('community.referrers');
 Route::get('/{module}',function(Request $request, string $module){
  abort_unless(in_array($module,ContentItem::DIRECTORY_MODULES,true),404);
  $community = $request->filled('community')
   ? Community::where('slug',$request->query('community'))->where('status','approved')->firstOrFail()
   : null;
  return ContentItem::published()->with('community:id,name,slug')
   ->where('module',$module)
   ->when($community,fn($query)=>$query->where('community_id',$community->id))
   ->latest('published_at')->paginate(20);
 });
});
