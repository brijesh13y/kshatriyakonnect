<?php

namespace App\Http\Middleware;

use App\Models\Community;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ResolveCommunityTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $slug = $request->route('tenant');
        abort_unless(is_string($slug) && $slug !== '', 404);

        $community = Community::query()
            ->where('status', 'approved')
            ->where(function ($query) use ($slug): void {
                $query->where('tenant_slug', $slug)->orWhere('slug', $slug);
            })
            ->first();

        // Keep older name-based tenant links working after tenant_slug is aligned
        // with the canonical public community slug.
        if (!$community) {
            $community = Community::query()
                ->where('status', 'approved')
                ->get()
                ->first(fn (Community $candidate): bool => Str::slug($candidate->name) === $slug);
        }

        abort_unless($community, 404);

        $request->attributes->set('community_tenant', $community);

        return $next($request);
    }
}
