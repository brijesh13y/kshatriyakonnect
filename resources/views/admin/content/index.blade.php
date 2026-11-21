@extends('layouts.backend') @section('title','Platform Content') @section('content')
<section class="admin-page-heading"><div><span class="eyebrow">PLATFORM MANAGEMENT</span><h1>Content library</h1><p>Manage public listings, announcements, opportunities, and community updates.</p></div><div class="admin-page-actions"><a class="btn btn-primary" href="{{ route('admin.content.create') }}">Add content</a></div></section>
<section class="admin-dashboard-content">
    <form class="admin-filter-bar" method="GET" action="{{ route('admin.content') }}">
        <label class="admin-search-field"><span class="sr-only">Search content</span><input type="search" name="q" value="{{ request('q') }}" placeholder="Search title or summary"></label>
        <label><span class="sr-only">Filter by community</span><select name="community_id"><option value="">All communities</option>@foreach($communities as $community)<option value="{{ $community->id }}" @selected((string) request('community_id') === (string) $community->id)>{{ $community->name }}</option>@endforeach</select></label>
        <label><span class="sr-only">Filter by module</span><select name="module"><option value="">All modules</option>@foreach(\App\Models\ContentItem::MODULES as $module)<option value="{{ $module }}" @selected(request('module') === $module)>{{ ucfirst($module) }}</option>@endforeach</select></label>
        <label><span class="sr-only">Filter by status</span><select name="status"><option value="">All statuses</option>@foreach(['draft','pending','published','rejected'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></label>
        <button class="btn btn-primary" type="submit">Apply filters</button>
        @if(request()->hasAny(['q','module','status','community_id']))<a class="btn btn-outline" href="{{ route('admin.content') }}">Clear</a>@endif
    </form>
    <div class="panel table-wrap"><table><thead><tr><th>Title</th><th>Community</th><th>Module</th><th>Status</th><th>Updated</th><th>Actions</th></tr></thead><tbody>
        @forelse($items as $item)
            <tr><td><b>{{ $item->title }}</b><small class="block">{{ \Illuminate\Support\Str::limit($item->summary, 100) }}</small></td><td>{{ $item->community?->name ?? 'Platform-wide' }}</td><td>{{ ucfirst($item->module) }}</td><td><span class="status status-{{ $item->status }}">{{ ucfirst($item->status) }}</span></td><td>{{ $item->updated_at->format('d M Y') }}</td><td><a class="text-link" href="{{ route('admin.content.edit',$item) }}">Edit</a> <form class="inline" method="POST" action="{{ route('admin.content.delete',$item) }}" onsubmit="return confirm('Delete this content?')">@csrf @method('DELETE')<button class="link-danger" type="submit">Delete</button></form></td></tr>
        @empty
            <tr><td colspan="6" class="admin-empty">No content matches these filters.</td></tr>
        @endforelse
    </tbody></table></div>
    <div class="pagination">{{ $items->links() }}</div>
</section>
@endsection
