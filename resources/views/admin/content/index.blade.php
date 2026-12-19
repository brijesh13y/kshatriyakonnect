@extends('layouts.backend') @section('title','Platform Content') @section('content')
<section class="admin-page-heading"><div><span class="eyebrow">PLATFORM MANAGEMENT</span><h1>Content library</h1><p>Manage public listings, announcements, opportunities, and community updates.</p></div><div class="admin-page-actions"><a class="btn btn-primary" href="{{ route('admin.content.create') }}">Add content</a></div></section>
<section class="admin-dashboard-content admin-management-page">
    <div class="admin-content-summary"><div><span class="eyebrow">HOMEPAGE &amp; SERVICES</span><h2>Everything you need to move forward</h2><p>This shared section appears on the homepage and the Services page. Update both languages here.</p></div>@if($servicesIntro)<a class="btn btn-primary" href="{{ route('admin.content.edit',$servicesIntro) }}">Edit English / Hindi</a>@else<a class="btn btn-primary" href="{{ route('admin.content.create', ['module' => 'pages']) }}">Create page content</a>@endif</div>
    <div class="admin-content-summary">
        <div><span class="eyebrow">CONTENT LIBRARY</span><h2>Published and draft resources</h2><p>Keep public information accurate, current, and easy for the community to discover.</p></div>
        <span class="admin-section-note">{{ number_format($items->total()) }} matching entries</span>
    </div>
    <form class="admin-filter-bar" method="GET" action="{{ route('admin.content') }}">
        <label class="admin-search-field"><span class="sr-only">Search content</span><input type="search" name="q" value="{{ request('q') }}" placeholder="Search title or summary"></label>
        <label><span class="sr-only">Filter by community</span><select name="community_id"><option value="">All communities</option>@foreach($communities as $community)<option value="{{ $community->id }}" @selected((string) request('community_id') === (string) $community->id)>{{ $community->name }}</option>@endforeach</select></label>
        <label><span class="sr-only">Filter by module</span><select name="module"><option value="">All modules</option>@foreach(\App\Models\ContentItem::MODULES as $module)<option value="{{ $module }}" @selected(request('module') === $module)>{{ ucfirst($module) }}</option>@endforeach</select></label>
        <label><span class="sr-only">Filter by status</span><select name="status"><option value="">All statuses</option>@foreach(['draft','pending','published','rejected'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></label>
        <button class="btn btn-primary" type="submit">Apply filters</button>
        @if(request()->hasAny(['q','module','status','community_id']))<a class="btn btn-outline" href="{{ route('admin.content') }}">Clear</a>@endif
    </form>
    <div class="panel table-wrap admin-content-table"><table><thead><tr><th>Content item</th><th>Community</th><th>Module</th><th>Status</th><th>Updated</th><th>Actions</th></tr></thead><tbody>
        @forelse($items as $item)
            <tr><td><b>{{ $item->title }}</b><small class="block">{{ \Illuminate\Support\Str::limit($item->summary, 100) }}</small></td><td>{{ $item->community?->name ?? 'Platform-wide' }}</td><td>{{ ucfirst($item->module) }}</td><td><span class="status status-{{ $item->status }}">{{ ucfirst($item->status) }}</span></td><td>{{ $item->updated_at->format('d M Y') }}</td><td><a class="text-link" href="{{ route('admin.content.edit',$item) }}">Edit</a> <form class="inline" method="POST" action="{{ route('admin.content.delete',$item) }}" onsubmit="return confirm('Delete this content?')">@csrf @method('DELETE')<button class="link-danger" type="submit">Delete</button></form></td></tr>
        @empty
            <tr><td colspan="6" class="admin-empty">No content matches these filters.</td></tr>
        @endforelse
    </tbody></table></div>
    <div class="admin-table-footer">
        <strong class="admin-result-count">Showing {{ $items->firstItem() ?: 0 }}–{{ $items->lastItem() ?: 0 }} of {{ number_format($items->total()) }} content items</strong>
        @if($items->hasPages())
        <nav class="admin-pagination" aria-label="Platform content pagination">
            @if($items->onFirstPage())<span class="is-disabled">Previous</span>@else<a href="{{ $items->previousPageUrl() }}" rel="prev">Previous</a>@endif
            @foreach($items->getUrlRange(max(1, $items->currentPage() - 2), min($items->lastPage(), $items->currentPage() + 2)) as $page => $url)
                @if($page === $items->currentPage())<span class="is-current" aria-current="page">{{ $page }}</span>@else<a href="{{ $url }}">{{ $page }}</a>@endif
            @endforeach
            @if($items->hasMorePages())<a href="{{ $items->nextPageUrl() }}" rel="next">Next</a>@else<span class="is-disabled">Next</span>@endif
        </nav>
        @endif
    </div>
</section>
@endsection
