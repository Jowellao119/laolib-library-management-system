@extends('layouts.app')
@section('title', 'Borrowing')

@section('content')
    <div class="page-head">
        <div>
            <h1>Borrowing</h1>
            <p>{{ $counts['borrowed'] }} out on loan · {{ $counts['overdue'] }} overdue · {{ $counts['returned'] }} returned</p>
        </div>

        <div class="page-actions">
            <a class="btn secondary"
               href="{{ route('borrowings.export', request()->only(['q', 'status', 'from', 'to'])) }}">
                Export CSV
            </a>

            <a class="btn" href="{{ route('borrowings.create') }}">
                <x-icon name="swap" /> Lend a book
            </a>
        </div>
    </div>

    <div class="card flush">
        <form method="GET" action="{{ route('borrowings.index') }}" class="filters borrow" id="borrowings-filter-form">
            <div class="grow">
                <label class="label" for="q">Search</label>
                <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Member name, email or book title">
            </div>

            <div>
                <label class="label" for="status">Status</label>
                <select id="status" name="status">
                    <option value="">All</option>
                    <option value="borrowed" @selected(($filters['status'] ?? '') === 'borrowed')>On loan</option>
                    <option value="overdue" @selected(($filters['status'] ?? '') === 'overdue')>Overdue</option>
                    <option value="returned" @selected(($filters['status'] ?? '') === 'returned')>Returned</option>
                </select>
            </div>

            <div>
                <label class="label" for="from">Borrowed from</label>
                <input id="from" type="date" name="from" value="{{ $filters['from'] ?? '' }}">
            </div>

            <div>
                <label class="label" for="to">Borrowed until</label>
                <input id="to" type="date" name="to" value="{{ $filters['to'] ?? '' }}">
            </div>

            <div class="filters-actions">
                <button type="submit" class="btn">Apply</button>
                @if ($hasFilters)
                    <a class="btn secondary" href="{{ route('borrowings.index') }}">Clear</a>
                @endif
            </div>
        </form>

        @if ($borrowings->isEmpty())
            @if ($hasFilters)
                <x-empty icon="search" title="No records match these filters" text="Try a different search or clear the filters.">
                    <a class="btn secondary" href="{{ route('borrowings.index') }}">Clear filters</a>
                </x-empty>
            @else
                <x-empty icon="swap" title="Nothing borrowed yet" text="When you lend a book it will be recorded here, with its due date and return.">
                    <a class="btn" href="{{ route('borrowings.create') }}">Lend a book</a>
                </x-empty>
            @endif
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Book</th>
                            <th>Member</th>
                            <th>Borrowed</th>
                            <th>Due</th>
                            <th>Returned</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>

                    <tbody>
                    @foreach ($borrowings as $b)
                        <tr>
                            <td>
                                <a class="title" href="{{ route('books.show', $b->book) }}">{{ $b->book->title }}</a>
                            </td>

                            <td>
                                @if (auth()->user()->isAdmin())
                                    <a href="{{ route('members.show', $b->member) }}">{{ $b->member->name }}</a>
                                @else
                                    {{ $b->member->name }}
                                @endif
                            </td>

                            <td class="nowrap">{{ $b->borrowed_at->format('M j, Y') }}</td>
                            <td class="nowrap">{{ $b->due_at->format('M j, Y') }}</td>
                            <td class="nowrap">{{ $b->returned_at?->format('M j, Y') ?? '—' }}</td>
                            <td><x-borrow-status :borrowing="$b" /></td>

                            <td>
                                @unless ($b->isReturned())
                                    <div class="row-actions">
                                        <form class="inline" method="POST" action="{{ route('borrowings.return', $b) }}"
                                              data-confirm="Mark “{{ $b->book->title }}” as returned by {{ $b->member->name }}?"
                                              data-confirm-title="Return this book?"
                                              data-confirm-button="Mark returned">
                                            @csrf
                                            <button type="submit" class="btn sm">Return</button>
                                        </form>
                                    </div>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            {{ $borrowings->links('pagination.lumina') }}
        @endif
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('borrowings-filter-form');

    if (!form) return;

    const search = form.querySelector('input[name="q"]');
    const filters = form.querySelectorAll('select, input[type="date"]');
    let timer;

    if (search) {
        search.addEventListener('input', function () {
            clearTimeout(timer);

            timer = setTimeout(function () {
                form.requestSubmit();
            }, 3000);
        });
    }

    filters.forEach(function (filter) {
        filter.addEventListener('change', function () {
            form.requestSubmit();
        });
    });
});
</script>
@endpush
