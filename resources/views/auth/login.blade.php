@extends('layouts.guest')

@section('title', 'Sign in')

@section('content')
    <h1>Welcome to Lao Library</h1>
    <p class="muted">Sign in to manage the library.</p>

    <form method="POST" action="{{ route('login.store') }}">
        @csrf

        <div class="field">
            <label for="email">Email</label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email') }}"
                required
                autofocus
                @error('email') aria-invalid="true" @enderror
            >
            @error('email')
                <div class="error">{{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label for="password">Password</label>
            <input
                id="password"
                type="password"
                name="password"
                required
            >
        </div>

        <button type="submit" class="btn">Sign in</button>
    </form>

    <p class="auth-alt">
        New here? <a href="{{ route('register') }}">Create an account</a>
    </p>
@endsection
