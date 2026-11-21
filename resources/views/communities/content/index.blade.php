@extends(auth()->user()->is_admin && !request()->attributes->get('community_tenant') ? 'layouts.backend' : 'layouts.app')
@section('title', 'Manage '.$community->name.' website')
@section('content')
@php($tenantCommunity = request()->attributes->get('community_tenant'))
<section class="page-hero compact community-content-hero">
    <div class="container">
        <span class="eyebrow eyebrow-light">{{ $community->name }}</span>
        <h1>{{ request('module') ? __('site.directory.modules.'.request('module')) : __('site.community.website_content') }}</h1>
        <p>Manage this community’s business listings, updates, opportunities, and website pages.</p>
        <a class="btn btn-gold" href="{{ $tenantCommunity ? route('tenant.content.create', ['tenant' => $community->tenant_slug]) : route('communities.content.create', $community) }}">Add content ↗</a>
    </div>
</section>
<section class="section community-content-admin-page">
    <div class="container">
        <div class="content-admin-heading"><div><span class="eyebrow">Editorial workspace</span><h2>Community website content</h2><p>Manage every story, listing, announcement and profile section shown on your public community page.</p></div><div class="content-count"><strong>{{ $items->total() }}</strong><span>Total entries</span></div></div>
        <form class="searchbar content-admin-filter" method="GET" action="{{ $tenantCommunity ? route('tenant.content.index', ['tenant' => $community->tenant_slug]) : route('communities.content.index', $community) }}">
            <label class="sr-only" for="content-search">Search content</label>
            <input id="content-search" name="q" value="{{ request('q') }}" placeholder="Search title or summary">
            <label class="sr-only" for="content-module">Filter by content type</label>
            <select id="content-module" name="module">
                <option value="">All content types</option>
                @foreach(\App\Models\ContentItem::COMMUNITY_MANAGEABLE_MODULES as $module)
                    <option value="{{ $module }}" @selected(request('module') === $module)>{{ __('site.directory.modules.'.$module) }}</option>
                @endforeach
            </select>
            <button class="btn btn-primary" type="submit">Search</button>
        </form>
        <div class="panel table-wrap community-content-table">
            <table>
                <thead><tr><th>Title</th><th>Type</th><th>Status</th><th>Updated</th><th>Actions</th></tr></thead>
                <tbody>
                    @forelse($items as $item)
                        <tr>
                            <td>
                                @if($item->image_path)<img class="community-content-list-image" src="{{ Storage::disk('public')->url($item->image_path) }}" alt="" loading="lazy">@endif
                                <b>{{ $item->title }}</b><small class="block">{{ \Illuminate\Support\Str::limit($item->summary, 100) }}</small>
                            </td>
                            <td>{{ __('site.directory.modules.'.$item->module) }}</td>
                            <td><span class="status status-{{ $item->status }}">{{ ucfirst($item->status) }}</span></td>
                            <td>{{ $item->updated_at->format('d M Y') }}</td>
                            <td>
                                <a class="text-link" href="{{ $tenantCommunity ? route('tenant.content.edit', ['tenant' => $community->tenant_slug, 'item' => $item]) : route('communities.content.edit', [$community, $item]) }}">Edit</a>
                                <form class="inline" method="POST" action="{{ $tenantCommunity ? route('tenant.content.delete', ['tenant' => $community->tenant_slug, 'item' => $item]) : route('communities.content.delete', [$community, $item]) }}" onsubmit="return confirm('Delete this content?')">
                                    @csrf @method('DELETE')
                                    <button class="link-danger" type="submit">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty-state">No content has been added for this community yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $items->links() }}</div>
    </div>
</section>
@endsection
