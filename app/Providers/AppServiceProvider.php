<?php
namespace App\Providers;
use App\Models\Community;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
class AppServiceProvider extends ServiceProvider {
    public function register(): void {}
    public function boot(): void
    {
        View::composer('layouts.app', function ($view): void {
            $user = auth()->user();
            $tenantCommunity = request()->attributes->get('community_tenant');
            if ($tenantCommunity instanceof Community) {
                $memberships = collect();
                $community = $tenantCommunity;
            } else {
                $memberships = request()->attributes->get('site_community_memberships');
                if ($memberships === null) {
                    $memberships = $user
                        ? $user->communityMemberships()
                            ->with([
                                'community:id,name,slug,logo_path',
                                'communityRole',
                            ])
                            ->whereHas('community', fn ($query) => $query->where('status', 'approved'))
                            ->get()
                        : collect();
                }

                $selectableMemberships = $memberships->whereIn('status', ['active', 'pending']);
                $selectedId = session('current_community_id');
                $currentMembership = $selectableMemberships->firstWhere('community_id', (int) $selectedId);

                if (!$currentMembership && $selectableMemberships->count() === 1) {
                    $currentMembership = $selectableMemberships->first();
                    session(['current_community_id' => $currentMembership->community_id]);
                } elseif (!$currentMembership && $selectedId) {
                    session()->forget('current_community_id');
                }

                $community = $currentMembership?->community;
            }
            $brandingCommunity = $tenantCommunity instanceof Community ? $tenantCommunity : null;
            $logoPath = $brandingCommunity?->logo_path;
            $logoExists = $logoPath && Storage::disk('public')->exists($logoPath);

            $view->with([
                'siteMemberships' => $memberships,
                'siteCommunities' => $memberships->whereIn('status', ['active', 'pending'])->pluck('community')->filter()->values(),
                'currentCommunity' => $community,
                'currentCommunityId' => $community?->id,
                'siteLogoUrl' => $logoExists
                    ? $brandingCommunity->logo_url
                    : asset('images/kshatriya-connect-warrior-emblem.png'),
                'siteLogoIsMain' => !$logoExists,
                'siteLogoAlt' => $logoExists
                    ? $community->name.' logo'
                    : __('site.brand.logo_alt'),
                'siteBrandName' => $brandingCommunity?->name ?? __('site.brand.name'),
            ]);
        });
    }
}
