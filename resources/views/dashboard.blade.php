@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="page-head">
        <div>
            <h1>Good to see you, {{ explode(' ', auth()->user()->name)[0] }}</h1>
            <p>{{ now()->format('l, F j, Y') }}</p>
        </div>

        <div class="page-actions">
            <a class="btn" href="{{ route('borrowings.create') }}">
                <x-icon name="swap" /> Lend a book
            </a>
            <a class="btn secondary" href="{{ route('books.create') }}">
                <x-icon name="plus" /> Add book
            </a>
            @if (auth()->user()->isAdmin())
                <a class="btn secondary" href="{{ route('categories.index') }}">
                    <x-icon name="tag" /> Categories
                </a>
            @endif
        </div>
    </div>

    @if ($overdueCount > 0)
        <div class="alert-banner" role="alert">
            <span>
                <strong>{{ $overdueCount }} {{ Str::plural('loan', $overdueCount) }} overdue.</strong>
                Members need to return these books.
            </span>
            <a href="{{ route('borrowings.index', ['status' => 'overdue']) }}">
                View overdue loans
            </a>
        </div>
    @endif

    <section class="stats" aria-label="Library totals">
        <a class="stat stat-link" href="{{ route('books.index') }}">
            <div class="stat-top">
                <div class="label">Book titles</div>
                <span class="stat-icon"><x-icon name="book" /></span>
            </div>
            <div class="num">{{ $totalBooks }}</div>
            <div class="sub">{{ $totalCopies }} copies in total</div>
        </a>

        @if (auth()->user()->isAdmin())
            <a class="stat stat-link" href="{{ route('categories.index') }}">
        @else
            <div class="stat stat-static">
        @endif
                <div class="stat-top">
                    <div class="label">Categories</div>
                    <span class="stat-icon"><x-icon name="tag" /></span>
                </div>
                <div class="num">{{ $totalCategories }}</div>
                <div class="sub">book categories</div>
        @if (auth()->user()->isAdmin())
            </a>
        @else
            </div>
        @endif

        @if (auth()->user()->isAdmin())
            <a class="stat stat-link" href="{{ route('members.index') }}">
        @else
            <div class="stat stat-static">
        @endif
                <div class="stat-top">
                    <div class="label">Members</div>
                    <span class="stat-icon"><x-icon name="users" /></span>
                </div>
                <div class="num">{{ $totalMembers }}</div>
                <div class="sub">registered users</div>
        @if (auth()->user()->isAdmin())
            </a>
        @else
            </div>
        @endif

        <a class="stat stat-link" href="{{ route('books.index', ['availability' => 'available']) }}">
            <div class="stat-top">
                <div class="label">Copies available</div>
                <span class="stat-icon"><x-icon name="book" /></span>
            </div>
            <div class="num">{{ $availableCopies }}</div>
            <div class="sub">available on the shelf</div>
        </a>

        <a class="stat stat-link" href="{{ route('borrowings.index', ['status' => 'borrowed']) }}">
            <div class="stat-top">
                <div class="label">Borrowed</div>
                <span class="stat-icon"><x-icon name="swap" /></span>
            </div>
            <div class="num">{{ $borrowedCount }}</div>
            <div class="sub">copies out on loan</div>
        </a>

        <a class="stat stat-link {{ $overdueCount > 0 ? 'warn' : '' }}"
           href="{{ route('borrowings.index', ['status' => 'overdue']) }}">
            <div class="stat-top">
                <div class="label">Overdue</div>
                <span class="stat-icon"><x-icon name="swap" /></span>
            </div>
            <div class="num">{{ $overdueCount }}</div>
            <div class="sub">past their due date</div>
        </a>
    </section>

    <div class="grid-2">
        {{-- LEFT COLUMN --}}
        <div class="stack">
            <section class="card">
                <div class="card-head">
                    <h2>Books borrowed per month</h2>
                    <span class="muted small">Last 6 months</span>
                </div>

                @php($max = max(1, $monthly->max('count')))

                <div class="bars">
                    @foreach ($monthly as $m)
                        <div class="bar-col">
                            <span class="bar-val">{{ $m['count'] }}</span>
                            <div class="bar {{ $m['count'] === 0 ? 'zero' : '' }}"
                                 style="height: {{ $m['count'] === 0 ? 3 : round($m['count'] / $max * 100) }}%">
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="bar-labels">
                    @foreach ($monthly as $m)
                        <span>{{ $m['label'] }}</span>
                    @endforeach
                </div>
            </section>

            <section class="card">
                <div class="card-head">
                    <h2>Recent borrowing</h2>
                    <a href="{{ route('borrowings.index') }}">See all</a>
                </div>

                @forelse ($recentBorrowings as $b)
                    @if ($loop->first)
                        <ul class="list">
                    @endif

                    <li>
                        <div>
                            <a class="title" href="{{ route('books.show', $b->book) }}">
                                {{ $b->book->title }}
                            </a>
                            <div class="meta">
                                {{ $b->member->name }} &middot;
                                {{ $b->borrowed_at->format('M j') }}
                            </div>
                        </div>
                        <x-borrow-status :borrowing="$b" />
                    </li>

                    @if ($loop->last)
                        </ul>
                    @endif
                @empty
                    <x-empty icon="swap" title="No borrowing yet"
                             text="Lend a book to a member and it will show up here.">
                        <a class="btn" href="{{ route('borrowings.create') }}">Lend a book</a>
                    </x-empty>
                @endforelse
            </section>

            {{-- MOVED HERE: RECENTLY ADDED BOOKS --}}
            <section class="card">
                <div class="card-head">
                    <h2>Recently added books</h2>
                    <a href="{{ route('books.index', ['sort' => 'newest']) }}">See all</a>
                </div>

                @forelse ($recentBooks as $book)
                    @if ($loop->first)
                        <ul class="list">
                    @endif

                    <li>
                        <div>
                            <a class="title" href="{{ route('books.show', $book) }}">
                                {{ $book->title }}
                            </a>
                            <div class="meta">
                                {{ $book->author }} &middot;
                                added {{ $book->created_at->diffForHumans() }}
                            </div>
                        </div>
                        <x-badge>{{ $book->category?->name ?? 'No category' }}</x-badge>
                    </li>

                    @if ($loop->last)
                        </ul>
                    @endif
                @empty
                    <x-empty icon="book" title="No books yet"
                             text="Add your first book to start the catalogue.">
                        <a class="btn" href="{{ route('books.create') }}">Add a book</a>
                    </x-empty>
                @endforelse
            </section>
        </div>

        {{-- RIGHT COLUMN --}}
        <div class="stack">
            <section class="card">
                <div class="card-head">
                    <h2>Books by category</h2>
                </div>

                @php($catMax = max(1, $categoryStats->max('books_count'), $uncategorized))

                @forelse ($categoryStats as $c)
                    <div class="hbar-row">
                        <a href="{{ route('books.index', ['category' => $c->id]) }}">
                            {{ $c->name }}
                        </a>
                        <div class="hbar">
                            <i style="width: {{ round($c->books_count / $catMax * 100) }}%"></i>
                        </div>
                        <span class="n">{{ $c->books_count }}</span>
                    </div>
                @empty
                    <p class="muted">No categories yet.</p>
                @endforelse

                @if ($uncategorized > 0)
                    <div class="hbar-row">
                        <a href="{{ route('books.index', ['category' => 'none']) }}">
                            No category
                        </a>
                        <div class="hbar">
                            <i style="width: {{ round($uncategorized / $catMax * 100) }}%; background: #A9B4AE"></i>
                        </div>
                        <span class="n">{{ $uncategorized }}</span>
                    </div>
                @endif
            </section>

            <section class="card">
                <div class="card-head">
                    <h2>Most borrowed</h2>
                </div>

                @forelse ($popularBooks as $book)
                    @if ($loop->first)
                        <ul class="list">
                    @endif

                    <li>
                        <div>
                            <a class="title" href="{{ route('books.show', $book) }}">
                                {{ $book->title }}
                            </a>
                            <div class="meta">{{ $book->author }}</div>
                        </div>
                        <x-badge tone="green">{{ $book->borrowings_count }}&times;</x-badge>
                    </li>

                    @if ($loop->last)
                        </ul>
                    @endif
                @empty
                    <p class="muted" style="margin:0">
                        Popular books will appear once members start borrowing.
                    </p>
                @endforelse
            </section>
        </div>
    </div>
@endsection
