@extends('layouts.app')

@section('title', 'Sign in')

@section('content')
<main class="auth-page">
    <section class="auth-card">
        <a class="brand auth-brand" href="{{ route('login') }}">
            <span class="brand-mark">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 3.75h7l4.25 4.5v12A.75.75 0 0 1 17.5 21h-10a.75.75 0 0 1-.75-.75V4.5A.75.75 0 0 1 7.5 3.75Z" stroke="currentColor" stroke-width="1.7"/><path d="M14 4v4.5h4.25M9 12h6M9 15.5h6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
            </span>
            <span class="brand-copy"><strong>PDTMS</strong><small>Procurement workspace</small></span>
        </a>
        <div class="auth-heading">
            <span class="eyebrow"><span class="eyebrow-dot"></span> SECURE ACCESS</span>
            <h1>Welcome back</h1>
            <p>Sign in to track procurement documents and workflow activity.</p>
        </div>
        @if (session('status'))
            <div class="success-alert" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="form-alert" role="alert">{{ $errors->first() }}</div>
        @endif
        <form class="stack-form" method="POST" action="{{ route('login.store') }}">
            @csrf
            <label for="email">Work email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
            @error('email')<span class="field-error">{{ $message }}</span>@enderror
            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
            @error('password')<span class="field-error">{{ $message }}</span>@enderror
            <label class="checkbox-row"><input type="checkbox" name="remember" value="1"><span>Keep me signed in on this device</span></label>
            <button class="primary-button full-button" type="submit">Sign in <span aria-hidden="true">→</span></button>
        </form>
        <p class="auth-footnote">Need an account? <a class="auth-link" href="{{ route('register') }}">Create an end-user account</a></p>
    </section>
</main>
@endsection
