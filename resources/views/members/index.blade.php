@extends('layouts.app')

@section('title', 'Members')

@section('content')
    <div class="page-head">
        <div>
            <h1>Members</h1>
            <p>{{ $members->total() }} registered {{ Str::plural('user', $members->total()) }}. New people join through the Register page.</p>
        </div>
    </div>

    <div class="card flush">
        <form method="GET"
              action="{{ route('members.index') }}"
              class="filters"
              style="grid-template-columns: 2fr 1fr auto"
              id="members-filter-form">

            <div>
                <label class="label" for="q">Search</label>
                <input
                    id="q"
                    type="search"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Name or email">
            </div>

            <div>
                <label class="label" for="role">Role</label>
                <select id="role" name="role">
                    <option value="">All roles</option>
                    <option value="admin" @selected(request('role') === 'admin')>Admin</option>
                    <option value="staff" @selected(request('role') === 'staff')>Staff</option>
                </select>
            </div>

            <div class="filters-actions">
                <button class="btn" type="submit">Apply</button>

                @if (request('q') || request('role'))
                    <a class="btn secondary" href="{{ route('members.index') }}">Clear</a>
                @endif
            </div>
        </form>

        @if ($members->isEmpty())
            <x-empty icon="users" title="No members found" text="Try a different search or clear the filters." />
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Member</th>
                            <th>Role</th>
                            <th>On loan</th>
                            <th>All-time loans</th>
                            <th>Joined</th>
                            <th></th>
                        </tr>
                    </thead>

                    <tbody>
                    @foreach ($members as $m)
                        <tr>
                            <td>
                                <a class="title" href="{{ route('members.show', $m) }}">{{ $m->name }}</a>
                                <div class="sub">{{ $m->email }}</div>
                            </td>

                            <td>
                                <x-badge :tone="$m->isAdmin() ? 'green' : 'forest'">
                                    {{ ucfirst($m->role) }}
                                </x-badge>
                            </td>

                            <td>{{ $m->active_borrowings_count }}</td>
                            <td>{{ $m->borrowings_count }}</td>
                            <td class="nowrap">{{ $m->created_at->format('M j, Y') }}</td>

                            <td>
                                <div class="row-actions">
                                    <a class="btn secondary sm" href="{{ route('members.show', $m) }}">View</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            {{ $members->links('pagination.lumina') }}
        @endif
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('members-filter-form');

    if (!form) return;

    const search = form.querySelector('input[name="q"]');
    const role = form.querySelector('select[name="role"]');
    let timer;

    if (search) {
        search.addEventListener('input', function () {
            clearTimeout(timer);

            timer = setTimeout(function () {
                form.requestSubmit();
            }, 3000);
        });
    }

    if (role) {
        role.addEventListener('change', function () {
            form.requestSubmit();
        });
    }
});
</script>
@endpush
