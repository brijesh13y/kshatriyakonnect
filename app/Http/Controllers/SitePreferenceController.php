<?php

namespace App\Http\Controllers;

use App\Models\CommunityMembership;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SitePreferenceController extends Controller
{
    public function updateLocale(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'locale' => 'required|in:en,hi',
        ]);

        $request->session()->put('locale', $data['locale']);

        return back();
    }

    public function updateCommunity(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'community_id' => 'nullable|integer',
        ]);

        if (empty($data['community_id'])) {
            $request->session()->forget('current_community_id');

            return back();
        }

        $membership = CommunityMembership::query()
            ->where('user_id', $request->user()->id)
            ->where('community_id', $data['community_id'])
            ->whereIn('status', ['active', 'pending'])
            ->whereHas('community', fn ($query) => $query->where('status', 'approved'))
            ->first();

        if (!$membership) {
            throw ValidationException::withMessages([
                'community_id' => __('site.community.selector_invalid'),
            ]);
        }

        $request->session()->put('current_community_id', $membership->community_id);

        return back();
    }
}
