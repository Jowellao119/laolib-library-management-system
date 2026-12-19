@extends('layouts.app')
@section('title', $member->name)
@section('content')
    <div class="page-head">
        <div><p style="margin:0 0 .3rem"><a href="{{ route('members.index') }}">&larr; All members</a></p><h1>{{ $member->name }}</h1><p>{{ $member->email }} · joined {{ $member->created_at->format('M j, Y') }}</p></div>
        <div class="page-actions"><a class="btn" href="{{ route('borrowings.create', ['member' => $member->id]) }}"><x-icon name="swap" /> Lend a book</a></div>
    </div>

    <section class="stats" style="grid-template-columns: repeat(3, 1fr)">
        <div class="stat"><div class="label">On loan now</div><div class="num">{{ $activeCount }}</div></div>
        <div class="stat {{ $overdueCount > 0 ? 'warn' : '' }}"><div class="label">Overdue</div><div class="num">{{ $overdueCount }}</div></div>
        <div class="stat"><div class="label">All-time loans</div><div class="num">{{ $totalCount }}</div></div>
    </section>

    <div class="grid-side">
        <section class="card flush">
            <div style="padding:1.25rem 1.25rem .5rem"><h2>Borrowing history</h2></div>
            @if ($borrowings->isEmpty())
                <x-empty icon="swap" title="No borrowing history" text="This member has not borrowed any books yet." />
            @else
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Book</th><th>Borrowed</th><th>Due</th><th>Returned</th><th>Status</th></tr></thead>
                        <tbody>
                        @foreach ($borrowings as $b)
                            <tr>
                                <td><a class="title" href="{{ route('books.show', $b->book) }}">{{ $b->book->title }}</a></td>
                                <td class="nowrap">{{ $b->borrowed_at->format('M j, Y') }}</td>
                                <td class="nowrap">{{ $b->due_at->format('M j, Y') }}</td>
                                <td class="nowrap">{{ $b->returned_at?->format('M j, Y') ?? '—' }}</td>
                                <td><x-borrow-status :borrowing="$b" /></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $borrowings->links('pagination.lumina') }}
            @endif
        </section>

        <section class="card">
            <h2 style="margin-bottom:.8rem">Role</h2>
            <p class="muted">Admins can manage categories, members and the activity log, and can delete books. Staff can manage books and lending.</p>
            @if ($member->is(auth()->user()))
                <p><x-badge tone="green">{{ ucfirst($member->role) }}</x-badge> <span class="muted small">This is you. You cannot change your own role.</span></p>
            @else
                <form method="POST" action="{{ route('members.update', $member) }}">
                    @csrf @method('PATCH')
                    <label class="label" for="role">Role</label>
                    <select id="role" name="role">
                        <option value="staff" @selected($member->role === 'staff')>Staff</option>
                        <option value="admin" @selected($member->role === 'admin')>Admin</option>
                    </select>
                    @error('role')<div class="error">{{ $message }}</div>@enderror
                    <button class="btn" type="submit" style="margin-top:.8rem">Save role</button>
                </form>
            @endif
        </section>
    </div>
@endsection
