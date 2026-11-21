@extends('layouts.backend')
@section('title', 'Manage Community Roles')
@section('content')
<section class="admin-page-heading"><div><span class="eyebrow">COMMUNITY MANAGEMENT</span><h1>Community roles</h1><p>Create role titles that community administrators can assign to their approved members.</p></div></section>
<section class="admin-dashboard-content">
        <form class="form-card community-role-form" method="POST" action="{{ route('admin.community-roles.store') }}">
            @csrf
            <h2>Create a role</h2>
            <div class="form-row">
                <label>Role name
                    <input name="name" value="{{ old('name') }}" maxlength="100" placeholder="For example: Block Coordinator" required>
                </label>
                <label>Description
                    <input name="description" value="{{ old('description') }}" maxlength="500" placeholder="Optional responsibilities">
                </label>
            </div>
            <label class="checkline">
                <input type="checkbox" name="requires_district" value="1" @checked(old('requires_district'))>
                A district is required when assigning this role
            </label>
            <button class="btn btn-primary" type="submit">Create role</button>
        </form>

        <form class="admin-filter-bar" method="GET" action="{{ route('admin.community-roles') }}">
            <label class="admin-search-field"><span class="sr-only">Search roles</span><input type="search" name="q" value="{{ request('q') }}" placeholder="Search role name or key"></label>
            <label><span class="sr-only">Filter by availability</span><select name="status"><option value="">All roles</option><option value="active" @selected(request('status') === 'active')>Active</option><option value="inactive" @selected(request('status') === 'inactive')>Inactive</option></select></label>
            <button class="btn btn-primary" type="submit">Apply filters</button>
            @if(request()->hasAny(['q','status']))<a class="btn btn-outline" href="{{ route('admin.community-roles') }}">Clear</a>@endif
        </form>
        <div class="panel table-wrap community-role-list">
            <table>
                <thead><tr><th>Role</th><th>Slug</th><th>Assignments</th><th>Availability and settings</th></tr></thead>
                <tbody>
                    @foreach($roles as $role)
                        <tr>
                            <td>
                                <b>{{ $role->name }}</b>
                                @if($role->is_system)<small class="block">System role</small>@endif
                                @if($role->description)<small class="block">{{ $role->description }}</small>@endif
                            </td>
                            <td><code>{{ $role->slug }}</code></td>
                            <td>{{ $role->memberships_count }}</td>
                            <td>
                                @if($role->is_system)
                                    <span class="status status-active">Protected</span>
                                    <small class="block">{{ $role->is_assignable ? 'Available to assign' : 'Administrative access; assigned by super admin only' }}</small>
                                @else
                                    <form method="POST" action="{{ route('admin.community-roles.update', $role) }}" class="inline-form role-edit-form">
                                        @csrf @method('PATCH')
                                        <input name="name" value="{{ $role->name }}" maxlength="100" required aria-label="Role name">
                                        <input name="description" value="{{ $role->description }}" maxlength="500" placeholder="Description" aria-label="Role description">
                                        <select name="is_active" aria-label="Role availability">
                                            <option value="1" @selected($role->is_active)>Active</option>
                                            <option value="0" @selected(!$role->is_active)>Inactive</option>
                                        </select>
                                        <label class="checkline"><input type="checkbox" name="requires_district" value="1" @checked($role->requires_district)> District required</label>
                                        <button class="btn btn-small btn-primary" type="submit">Save</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $roles->links() }}</div>
        <p class="notice">Custom roles describe community positions. They do not grant administrative permissions. Only the protected Community Admin role can manage community memberships.</p>
</section>
@endsection
