@extends('layouts.app')
@section('title', $book->title)
@section('content')
    <div class="page-head">
        <div><p style="margin:0 0 .3rem"><a href="{{ route('books.index') }}">&larr; All books</a></p><h1>{{ $book->title }}</h1></div>
        <div class="page-actions">
            @if ($book->isAvailable())
                <a class="btn" href="{{ route('borrowings.create', ['book' => $book->id]) }}"><x-icon name="swap" /> Lend this book</a>
            @endif
            <a class="btn secondary" href="{{ route('books.edit', $book) }}">Edit</a>
            @if (auth()->user()->isAdmin())
                <form class="inline" method="POST" action="{{ route('books.destroy', $book) }}"
                      data-confirm="“{{ $book->title }}” will be removed from the catalogue. This cannot be undone."
                      data-confirm-title="Delete this book?" data-confirm-button="Delete book" data-confirm-tone="danger">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn danger">Delete</button>
                </form>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="detail">
            @if ($book->cover_url)
                <img class="detail-cover" src="{{ $book->cover_url }}" alt="Cover of {{ $book->title }}">
            @else
                <div class="detail-cover"><x-icon name="book" /></div>
            @endif
            <div>
                <p style="font-size:1.1rem; margin:0">by {{ $book->author }}</p>
                <div style="margin-top:.6rem; display:flex; gap:.5rem; flex-wrap:wrap">
                    <x-badge>{{ $book->category?->name ?? 'No category' }}</x-badge>
                    @if ($book->isAvailable())
                        <x-badge tone="green">Available</x-badge>
                    @else
                        <x-badge tone="red">All copies out</x-badge>
                    @endif
                </div>
                <dl class="facts">
                    <div><dt>Copies available</dt><dd class="copies"><b>{{ $book->available_copies }}</b> of {{ $book->total_copies }}</dd></div>
                    <div><dt>Publication year</dt><dd>{{ $book->year ?? '—' }}</dd></div>
                    <div><dt>ISBN</dt><dd>{{ $book->isbn ?? '—' }}</dd></div>
                    <div><dt>Publisher</dt><dd>{{ $book->publisher ?? '—' }}</dd></div>
                </dl>
                @if ($book->description)
                    <h3>About this book</h3>
                    <p style="max-width:70ch; margin-top:.3rem">{!! nl2br(e($book->description)) !!}</p>
                @endif
            </div>
        </div>
    </div>

    <div class="grid-eq" style="margin-top:1.25rem">
        <section class="card" style="margin:0">
            <div class="card-head"><h2>Currently on loan</h2></div>
            @forelse ($current as $b)
                @if ($loop->first)<ul class="list">@endif
                <li>
                    <div>{{ $b->member->name }}<div class="meta">Due {{ $b->due_at->format('M j, Y') }}</div></div>
                    <x-borrow-status :borrowing="$b" />
                </li>
                @if ($loop->last)</ul>@endif
            @empty
                <p class="muted" style="margin:0">No copies are out right now.</p>
            @endforelse
        </section>
        <section class="card" style="margin:0">
            <div class="card-head"><h2>Recent returns</h2></div>
            @forelse ($history as $b)
                @if ($loop->first)<ul class="list">@endif
                <li>
                    <div>{{ $b->member->name }}<div class="meta">Returned {{ $b->returned_at->format('M j, Y') }}</div></div>
                    @if ($b->daysOverdue() > 0)<x-badge tone="amber">{{ $b->daysOverdue() }}d late</x-badge>@else<x-badge tone="gray">On time</x-badge>@endif
                </li>
                @if ($loop->last)</ul>@endif
            @empty
                <p class="muted" style="margin:0">No returns recorded yet.</p>
            @endforelse
        </section>
    </div>
@endsection
