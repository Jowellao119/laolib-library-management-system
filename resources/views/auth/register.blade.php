@extends('layouts.guest')
@section('title', 'Create account')
@section('content')
    <h1>Create an account</h1>
    <p class="muted">New accounts start with staff access.</p>
    <form method="POST" action="{{ route('register.store') }}">
        @csrf
        <div class="field">
            <label for="name">Name</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus @error('name') aria-invalid="true" @enderror>
            @error('name')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required @error('email') aria-invalid="true" @enderror>
            @error('email')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input id="password" type="password" name="password" required @error('password') aria-invalid="true" @enderror>
            <div class="hint">At least 8 characters.</div>
            @error('password')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required>
        </div>
        <button type="submit" class="btn">Create account</button>
    </form>
    <p class="auth-alt">Already registered? <a href="{{ route('login') }}">Sign in</a></p>
@endsection
