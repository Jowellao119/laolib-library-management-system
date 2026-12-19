<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Lao Library</title>
    <link rel="stylesheet" href="{{ asset('css/lumina.css') }}">
</head>
<body>
<div class="auth">
    <section class="auth-aside">
        <div class="brand">
            @include('partials.brand-mark')
            <span class="brand-name">Lao Library</span>
        </div>
        <div>
            <div class="quote">Every book, member and loan in one calm place.</div>
            <p style="margin-top:1rem">Catalogue books, lend them out, track returns and see what is overdue.</p>
        </div>
        <div class="small" style="color:#8FB5A4">Library management system</div>
    </section>
    <section class="auth-main">
        <div class="auth-card">
            @include('partials.flash')
            @yield('content')
        </div>
    </section>
</div>
<script src="{{ asset('js/lumina.js') }}"></script>
</body>
</html>
