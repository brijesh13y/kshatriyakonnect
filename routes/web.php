<?php
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Http\Controllers\{HomeController,AuthController,MemberController,DirectoryController,AdminController,AdminCertificateTemplateController,AdminPaymentGatewayController,GrievanceController,CommunityController,CommunityContentController,CommunityRoleController,RajvanshClanController,DocumentController,SitePreferenceController,PaymentController,CommunityApplicationPaymentController,CommunityPayoutController};
use App\Http\Middleware\ResolveCommunityTenant;

// Keep old/session-expiration links compatible with the locale-prefixed login
// route. New redirects are handled centrally in bootstrap/app.php.
Route::get('/login', function (Request $request) {
    $locale = $request->session()->get('locale', config('app.locale', 'en'));

    return redirect()->route('login', [
        'locale' => in_array($locale, ['en', 'hi'], true) ? $locale : 'en',
    ]);
})->name('login.fallback');

Route::prefix('{locale?}')->where(['locale' => 'en|hi'])->group(function () {

Route::get('/',HomeController::class)->name('home');
Route::post('/preferences/language',[SitePreferenceController::class,'updateLocale'])->name('preferences.locale');
Route::post('/preferences/community',[SitePreferenceController::class,'updateCommunity'])->middleware('auth')->name('preferences.community');
Route::view('/about','pages.about')->name('about');
Route::view('/services','pages.services')->name('services');
Route::view('/products','pages.products')->name('products');
Route::view('/matrimony','pages.matrimony')->name('matrimony');
Route::view('/contact','pages.contact')->name('contact');
Route::post('/grievance',[GrievanceController::class,'store'])->middleware('throttle:public-form')->name('grievance.store');
Route::post('/feedback',[GrievanceController::class,'feedback'])->middleware('throttle:public-form')->name('feedback.store');
Route::get('/register',[AuthController::class,'showRegister'])->middleware('guest')->name('register');
Route::post('/register',[AuthController::class,'register'])->middleware(['guest','throttle:registration'])->name('register.store');
Route::get('/login',[AuthController::class,'showLogin'])->middleware('guest')->name('login');
Route::post('/login',[AuthController::class,'login'])->middleware(['guest','throttle:login'])->name('login.store');
Route::post('/logout',[AuthController::class,'logout'])->middleware('auth')->name('logout');
Route::get('/communities',[CommunityController::class,'index'])->name('communities.index');
Route::get('/communities/apply',[CommunityController::class,'apply'])->name('communities.apply');
Route::post('/communities',[CommunityController::class,'store'])->middleware('throttle:public-form')->name('communities.store');
Route::get('/communities/application-payment/{token}',[CommunityApplicationPaymentController::class,'show'])->name('communities.application-payment.show');
Route::post('/communities/application-payment/{token}',[CommunityApplicationPaymentController::class,'pay'])->middleware('throttle:payment-action')->name('communities.application-payment.pay');
Route::get('/communities/{community}/pages',[CommunityController::class,'pages'])->name('communities.pages.index');
Route::get('/communities/{community}/pages/{slug}',[CommunityController::class,'page'])->name('communities.pages.show');
Route::get('/communities/{community}',[CommunityController::class,'show'])->name('communities.show');
Route::get('/verify/community-certificate/{document}',[DocumentController::class,'verify'])->middleware('throttle:30,1')->name('documents.verify');
Route::post('/communities/{community}/join',[CommunityController::class,'join'])->middleware(['auth','throttle:community-action'])->name('communities.join');
Route::get('/communities/{community}/manage',[CommunityController::class,'manage'])->middleware('auth')->name('communities.manage');
Route::get('/communities/{community}/payouts',[CommunityPayoutController::class,'communityIndex'])->middleware('auth')->name('communities.payouts');
Route::post('/communities/{community}/payouts',[CommunityPayoutController::class,'requestPayout'])->middleware(['auth','throttle:payout-request'])->name('communities.payouts.request');
Route::get('/communities/{community}/settings',[CommunityController::class,'editSettings'])->middleware('auth')->name('communities.settings.edit');
Route::put('/communities/{community}/settings',[CommunityController::class,'updateSettings'])->middleware(['auth','throttle:community-action'])->name('communities.settings.update');
Route::patch('/communities/{community}/members/{user}',[CommunityController::class,'updateMembership'])->middleware(['auth','throttle:community-action'])->name('communities.members.update');
Route::get('/communities/{community}/members/{user}/government-document',[CommunityController::class,'governmentDocument'])->middleware('auth')->name('communities.members.government-document');
Route::middleware('auth')->prefix('/communities/{community}/content')->name('communities.content.')->group(function () {
    Route::get('/',[CommunityContentController::class,'index'])->name('index');
    Route::get('/create',[CommunityContentController::class,'create'])->name('create');
    Route::post('/',[CommunityContentController::class,'store'])->name('store');
    Route::get('/{item}/edit',[CommunityContentController::class,'edit'])->name('edit');
    Route::put('/{item}',[CommunityContentController::class,'update'])->name('update');
    Route::delete('/{item}',[CommunityContentController::class,'destroy'])->name('delete');
});
Route::get('/directory/{module}',[DirectoryController::class,'index'])->name('directory');
Route::get('/directory/{module}/{slug}',[DirectoryController::class,'show'])->name('directory.show');
Route::middleware('auth')->get('/dashboard',[MemberController::class,'dashboard'])->name('member.dashboard');
Route::middleware('auth')->prefix('member')->name('member.')->group(function(){
 Route::get('/community-payment/{payment}',[PaymentController::class,'show'])->name('community-payment.show');
 Route::post('/community-payment/{payment}/razorpay/order',[PaymentController::class,'createRazorpayOrder'])->middleware('throttle:payment-action')->name('community-payment.razorpay.order');
 Route::post('/community-payment/{payment}/razorpay/verify',[PaymentController::class,'verifyRazorpayPayment'])->middleware('throttle:payment-action')->name('community-payment.razorpay.verify');
 Route::post('/community-payment/{payment}',[PaymentController::class,'pay'])->middleware('throttle:payment-action')->name('community-payment.pay');
 Route::get('/profile',[MemberController::class,'profile'])->name('profile');
 Route::put('/profile',[MemberController::class,'updateProfile'])->name('profile.update');
 Route::put('/password',[MemberController::class,'updatePassword'])->middleware('throttle:5,1')->name('password.update');
 Route::get('/documents/{document}/download',[DocumentController::class,'download'])->name('documents.download');
});
Route::middleware(['auth','admin'])->prefix('admin')->name('admin.')->group(function(){
 Route::get('/',[AdminController::class,'dashboard'])->name('dashboard');
 Route::get('/members',[AdminController::class,'users'])->name('users');
 Route::post('/members/community-admin',[AdminController::class,'createCommunityAdmin'])->name('users.community-admin.store');
 Route::delete('/members/{user}',[AdminController::class,'deleteUser'])->name('users.delete');
 Route::get('/communities',[CommunityController::class,'adminIndex'])->name('communities');
 Route::get('/communities/{community}/finance',[CommunityController::class,'adminFinanceSettings'])->name('communities.finance');
 Route::put('/communities/{community}/finance',[CommunityController::class,'updateAdminFinanceSettings'])->name('communities.finance.update');
 Route::patch('/communities/{community}',[CommunityController::class,'review'])->name('communities.review');
 Route::delete('/communities/{community}',[CommunityController::class,'destroy'])->name('communities.delete');
 Route::get('/community-roles',[CommunityRoleController::class,'index'])->name('community-roles');
 Route::post('/community-roles',[CommunityRoleController::class,'store'])->name('community-roles.store');
 Route::patch('/community-roles/{communityRole}',[CommunityRoleController::class,'update'])->name('community-roles.update');
 Route::get('/rajvansh-clans',[RajvanshClanController::class,'index'])->name('rajvansh-clans');
 Route::post('/rajvansh-clans',[RajvanshClanController::class,'store'])->name('rajvansh-clans.store');
 Route::patch('/rajvansh-clans/{rajvanshClan}',[RajvanshClanController::class,'update'])->name('rajvansh-clans.update');
 Route::patch('/members/{user}',[AdminController::class,'updateUser'])->name('users.update');
 Route::get('/members/{user}',[AdminController::class,'showUser'])->name('users.show');
 Route::put('/members/{user}/password',[AdminController::class,'resetUserPassword'])->middleware('throttle:5,1')->name('users.password.update');
 Route::get('/grievances',[AdminController::class,'grievances'])->name('grievances');
 Route::patch('/grievances/{grievance}',[AdminController::class,'updateGrievance'])->name('grievances.update');
 Route::get('/payouts',[CommunityPayoutController::class,'adminIndex'])->name('payouts');
 Route::post('/payouts/{payout}/approve',[CommunityPayoutController::class,'approve'])->name('payouts.approve');
 Route::post('/payouts/{payout}/reject',[CommunityPayoutController::class,'reject'])->name('payouts.reject');
 Route::post('/payouts/{payout}/paid',[CommunityPayoutController::class,'markPaid'])->name('payouts.paid');
    Route::get('/content',[AdminController::class,'content'])->name('content');
    Route::get('/certificate-templates',[AdminCertificateTemplateController::class,'index'])->name('certificate-templates');
 Route::get('/payments/gateway',[AdminPaymentGatewayController::class,'index'])->name('payments.gateway');
 Route::get('/payments/gateway/export',[AdminPaymentGatewayController::class,'export'])->middleware('throttle:community-action')->name('payments.gateway.export');
 Route::put('/payments/gateway',[AdminPaymentGatewayController::class,'update'])->name('payments.gateway.update');
    Route::get('/certificate-templates/{community}/edit',[AdminCertificateTemplateController::class,'edit'])->name('certificate-templates.edit');
    Route::get('/certificate-templates/{community}/preview',[AdminCertificateTemplateController::class,'preview'])->name('certificate-templates.preview');
    Route::put('/certificate-templates/{community}',[AdminCertificateTemplateController::class,'update'])->name('certificate-templates.update');
 Route::get('/content/create',[AdminController::class,'createContent'])->name('content.create');
 Route::post('/content',[AdminController::class,'storeContent'])->name('content.store');
 Route::get('/content/{item}/edit',[AdminController::class,'editContent'])->name('content.edit');
 Route::put('/content/{item}',[AdminController::class,'updateContent'])->name('content.update');
 Route::delete('/content/{item}',[AdminController::class,'deleteContent'])->name('content.delete');
});

Route::prefix('{tenant}')
    ->middleware(ResolveCommunityTenant::class)
    ->name('tenant.')
    ->group(function () {
        Route::get('/',[CommunityController::class,'tenantHome'])->name('home');
        Route::get('/pages',[CommunityController::class,'tenantPages'])->name('pages.index');
        Route::get('/pages/{slug}',[CommunityController::class,'tenantPage'])->name('pages.show');
        Route::get('/directory/{module}',[DirectoryController::class,'tenantIndex'])->name('directory');
        Route::get('/directory/{module}/{slug}',[DirectoryController::class,'tenantShow'])->name('directory.show');
        Route::get('/register',[AuthController::class,'tenantRegister'])->middleware('guest')->name('register');
        Route::post('/register',[AuthController::class,'tenantStoreRegistration'])->middleware(['guest','throttle:registration'])->name('register.store');
        Route::post('/preferences/language',[SitePreferenceController::class,'updateLocale'])->name('preferences.locale');
        Route::get('/login',[AuthController::class,'tenantLogin'])->middleware('guest')->name('login');
        Route::post('/login',[AuthController::class,'tenantAuthenticate'])->middleware(['guest','throttle:login'])->name('login.store');
        Route::post('/logout',[AuthController::class,'tenantLogout'])->middleware('auth')->name('logout');
        Route::post('/join',[CommunityController::class,'tenantJoin'])->middleware(['auth','throttle:community-action'])->name('join');
        Route::get('/member/dashboard',[MemberController::class,'dashboard'])->middleware('auth')->name('member.dashboard');
        Route::get('/member/profile',[MemberController::class,'profile'])->middleware('auth')->name('member.profile');
        Route::put('/member/profile',[MemberController::class,'updateProfile'])->middleware(['auth','throttle:10,1'])->name('member.profile.update');
 Route::put('/member/password',[MemberController::class,'updatePassword'])->middleware(['auth','throttle:5,1'])->name('member.password.update');
        Route::get('/member/documents/{document}/download',[DocumentController::class,'tenantDownload'])->middleware('auth')->name('member.documents.download');
        Route::get('/manage',[CommunityController::class,'tenantManage'])->middleware('auth')->name('manage');
        Route::get('/settings',[CommunityController::class,'tenantEditSettings'])->middleware('auth')->name('settings.edit');
        Route::put('/settings',[CommunityController::class,'tenantUpdateSettings'])->middleware(['auth','throttle:community-action'])->name('settings.update');
        Route::patch('/members/{user}',[CommunityController::class,'tenantUpdateMembership'])->middleware(['auth','throttle:community-action'])->name('members.update');
        Route::get('/members/{user}/government-document',[CommunityController::class,'tenantGovernmentDocument'])->middleware('auth')->name('members.government-document');
        Route::middleware('auth')->prefix('/content')->name('content.')->group(function () {
            Route::get('/',[CommunityContentController::class,'tenantIndex'])->name('index');
            Route::get('/create',[CommunityContentController::class,'tenantCreate'])->name('create');
            Route::post('/',[CommunityContentController::class,'tenantStore'])->name('store');
            Route::get('/{item}/edit',[CommunityContentController::class,'tenantEdit'])->name('edit');
            Route::put('/{item}',[CommunityContentController::class,'tenantUpdate'])->name('update');
            Route::delete('/{item}',[CommunityContentController::class,'tenantDestroy'])->name('delete');
        });
    });

});
