<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · Lao Library</title>
    <link rel="stylesheet" href="{{ asset('css/lumina.css') }}">
</head>
<body>
@php($user = auth()->user())
<div class="shell">
    <aside class="sidebar" id="sidebar">
        <a class="brand" href="{{ route('dashboard') }}">
            @include('partials.brand-mark')
            <span class="brand-name">Lao Library</span>
        </a>

        <nav class="nav" aria-label="Main">
            <a href="{{ route('dashboard') }}" @class(['active' => request()->routeIs('dashboard')])><x-icon name="dashboard" /> Dashboard</a>
            <a href="{{ route('books.index') }}" @class(['active' => request()->routeIs('books.*')])><x-icon name="book" /> Books</a>
            <a href="{{ route('borrowings.index') }}" @class(['active' => request()->routeIs('borrowings.*')])>
                <x-icon name="swap" /> Borrowing
                @if ($overdueAlertCount > 0)<span class="count" title="Overdue loans">{{ $overdueAlertCount }}</span>@endif
            </a>

            @if ($user->isAdmin())
                <div class="nav-title">Administration</div>
                <a href="{{ route('categories.index') }}" @class(['active' => request()->routeIs('categories.*')])><x-icon name="tag" /> Categories</a>
                <a href="{{ route('members.index') }}" @class(['active' => request()->routeIs('members.*')])><x-icon name="users" /> Members</a>
                <a href="{{ route('activity.index') }}" @class(['active' => request()->routeIs('activity.*')])><x-icon name="log" /> Activity log</a>
            @endif
        </nav>

        <div class="sidebar-foot">
            <div class="who">{{ $user->name }}</div>
            <div class="role">{{ ucfirst($user->role) }}</div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn secondary sm">Sign out</button>
            </form>
        </div>
    </aside>

    <div class="main">
        <div class="topbar">
            <button type="button" data-nav-toggle aria-label="Open menu"><x-icon name="menu" /></button>
            <strong style="font-family: var(--serif); font-size: 1.1rem;">Lao Library</strong>
        </div>
        <main class="content">
            @include('partials.flash')
            @yield('content')
        </main>
    </div>
</div>

<dialog id="confirm-dialog" aria-labelledby="confirm-title">
    <div class="dialog-body">
        <h3 id="confirm-title" data-confirm-title>Are you sure?</h3>
        <p class="muted" data-confirm-text style="margin:0"></p>
    </div>
    <div class="dialog-foot">
        <button type="button" class="btn secondary" data-confirm-cancel>Cancel</button>
        <button type="button" class="btn" data-confirm-ok>Confirm</button>
    </div>
</dialog>

<script src="{{ asset('js/lumina.js') }}"></script>
@stack('scripts')
</body>
</html>
