@extends('layouts.app')
@section('title', 'Books')

@section('content')
    <div class="page-head">
        <div>
            <h1>Books</h1>
            <p>{{ $books->total() }} {{ Str::plural('title', $books->total()) }} {{ $hasFilters ? 'match your filters' : 'in the catalogue' }}</p>
        </div>

        <div class="page-actions">
            <a class="btn secondary"
               href="{{ route('books.export', request()->only(['q', 'category', 'year', 'availability', 'sort'])) }}">
                Export CSV
            </a>

            <a class="btn" href="{{ route('books.create') }}">
                <x-icon name="plus" /> Add book
            </a>
        </div>
    </div>

    <div class="card flush">
        <form method="GET" action="{{ route('books.index') }}" class="filters" id="books-filter-form">
            <div class="grow">
                <label class="label" for="q">Search</label>
                <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Title, author or ISBN">
            </div>

            <div>
                <label class="label" for="category">Category</label>
                <select id="category" name="category">
                    <option value="">All categories</option>
                    @foreach ($categories as $c)
                        <option value="{{ $c->id }}" @selected(($filters['category'] ?? '') == $c->id)>{{ $c->name }}</option>
                    @endforeach
                    <option value="none" @selected(($filters['category'] ?? '') === 'none')>No category</option>
                </select>
            </div>

            <div>
                <label class="label" for="year">Year</label>
                <select id="year" name="year">
                    <option value="">Any year</option>
                    @foreach ($years as $y)
                        <option value="{{ $y }}" @selected(($filters['year'] ?? '') == $y)>{{ $y }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="label" for="availability">Availability</label>
                <select id="availability" name="availability">
                    <option value="">Any</option>
                    <option value="available" @selected(($filters['availability'] ?? '') === 'available')>Available</option>
                    <option value="unavailable" @selected(($filters['availability'] ?? '') === 'unavailable')>All copies out</option>
                </select>
            </div>

            <div>
                <label class="label" for="sort">Sort by</label>
                <select id="sort" name="sort">
                    <option value="title" @selected(($filters['sort'] ?? 'title') === 'title')>Title A–Z</option>
                    <option value="author" @selected(($filters['sort'] ?? '') === 'author')>Author A–Z</option>
                    <option value="newest" @selected(($filters['sort'] ?? '') === 'newest')>Newest</option>
                    <option value="year" @selected(($filters['sort'] ?? '') === 'year')>Year (newest)</option>
                </select>
            </div>

            <div class="filters-actions">
                <button type="submit" class="btn">Apply</button>
                @if ($hasFilters || ! empty($filters['sort']))
                    <a class="btn secondary" href="{{ route('books.index') }}">Clear</a>
                @endif
            </div>
        </form>

        @if ($books->isEmpty())
            @if ($hasFilters)
                <x-empty icon="search" title="No books match these filters" text="Try a different search term or clear the filters.">
                    <a class="btn secondary" href="{{ route('books.index') }}">Clear filters</a>
                </x-empty>
            @else
                <x-empty icon="book" title="No books yet" text="Add your first book to start the catalogue.">
                    <a class="btn" href="{{ route('books.create') }}">Add a book</a>
                </x-empty>
            @endif
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Book</th>
                            <th>Category</th>
                            <th>Year</th>
                            <th>Availability</th>
                            <th></th>
                        </tr>
                    </thead>

                    <tbody>
                    @foreach ($books as $book)
                        <tr>
                            <td>
                                <div style="display:flex; gap:.85rem; align-items:center">
                                    @if ($book->cover_url)
                                        <img class="cover-thumb" src="{{ $book->cover_url }}" alt="Cover of {{ $book->title }}" loading="lazy">
                                    @else
                                        <div class="cover-ph"><x-icon name="book" /></div>
                                    @endif

                                    <div>
                                        <a class="title" href="{{ route('books.show', $book) }}">{{ $book->title }}</a>
                                        <div class="sub">
                                            {{ $book->author }}@if ($book->isbn) · ISBN {{ $book->isbn }}@endif
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td><x-badge>{{ $book->category?->name ?? 'No category' }}</x-badge></td>
                            <td>{{ $book->year ?? '—' }}</td>

                            <td>
                                @if ($book->isAvailable())
                                    <x-badge tone="green">{{ $book->available_copies }} of {{ $book->total_copies }} available</x-badge>
                                @else
                                    <x-badge tone="red">All {{ $book->total_copies }} out</x-badge>
                                @endif
                            </td>

                            <td>
                                <div class="row-actions">
                                    @if ($book->isAvailable())
                                        <a class="btn sm" href="{{ route('borrowings.create', ['book' => $book->id]) }}">Lend</a>
                                    @endif

                                    <a class="btn secondary sm" href="{{ route('books.edit', $book) }}">Edit</a>

                                    @if (auth()->user()->isAdmin())
                                        <form class="inline" method="POST" action="{{ route('books.destroy', $book) }}"
                                              data-confirm="“{{ $book->title }}” will be removed from the catalogue. This cannot be undone."
                                              data-confirm-title="Delete this book?"
                                              data-confirm-button="Delete book"
                                              data-confirm-tone="danger">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn danger sm">Delete</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            {{ $books->links('pagination.lumina') }}
        @endif
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('books-filter-form');

    if (!form) return;

    const search = form.querySelector('input[name="q"]');
    const filters = form.querySelectorAll('select');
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
