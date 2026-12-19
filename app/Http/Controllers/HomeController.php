<?php
namespace App\Http\Controllers;
use App\Models\ContentItem;
use App\Models\User;
use Illuminate\View\View;
class HomeController extends Controller {
    public function __invoke(): View {
        $contentCounts = ContentItem::published()
            ->whereIn('module', ['businesses', 'professionals', 'jobs', 'scholarships', 'schemes', 'events'])
            ->selectRaw('module, COUNT(*) as total')
            ->groupBy('module')
            ->pluck('total', 'module');

        return view('home', [
            'servicesIntro' => ContentItem::published()->whereNull('community_id')->where('module', 'pages')->where('slug', 'homepage-services-intro')->first(),
            'announcements' => ContentItem::published()->whereIn('module', ['news', 'events'])->latest('published_at')->take(8)->get(),
            'opportunities'=>ContentItem::published()->whereIn('module',['jobs','scholarships','schemes'])->latest()->take(4)->get(),
            'events'=>ContentItem::published()->where('module','events')->latest('published_at')->take(3)->get(),
            'businesses'=>ContentItem::published()->where('module','businesses')->where('featured',true)->latest()->take(3)->get(),
            'counts'=>[
                'members'=>User::where('status','active')->count(),
                'communities'=>\App\Models\Community::where('status','approved')->count(),
                'businesses'=>$contentCounts->get('businesses', 0),
                'professionals'=>$contentCounts->get('professionals', 0),
                'opportunities'=>$contentCounts->get('jobs', 0) + $contentCounts->get('scholarships', 0) + $contentCounts->get('schemes', 0),
                'events'=>$contentCounts->get('events', 0),
            ]
        ]);
    }
}
