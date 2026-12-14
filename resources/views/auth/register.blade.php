@extends('layouts.app')

@section('title', 'Create account')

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
            <span class="eyebrow"><span class="eyebrow-dot"></span> END-USER REGISTRATION</span>
            <h1>Create an account</h1>
            <p>Register your office account to submit and track procurement requests.</p>
        </div>
        @if ($errors->any())
            <div class="form-alert" role="alert">Please review the highlighted fields and try again.</div>
        @endif
        <form class="stack-form" method="POST" action="{{ route('register.store') }}">
            @csrf
            <label for="name">Full name</label>
            <input id="name" name="name" value="{{ old('name') }}" autocomplete="name" required maxlength="255">
            @error('name')<span class="field-error">{{ $message }}</span>@enderror
            <label for="email">Work email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required maxlength="255">
            @error('email')<span class="field-error">{{ $message }}</span>@enderror
            <label for="office">Office / department</label>
            <input id="office" name="office" value="{{ old('office') }}" autocomplete="organization" required maxlength="255">
            @error('office')<span class="field-error">{{ $message }}</span>@enderror
            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="new-password" required>
            <span class="input-hint">At least 12 characters with uppercase, lowercase, and a number.</span>
            @error('password')<span class="field-error">{{ $message }}</span>@enderror
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
            <button class="primary-button full-button" type="submit">Request account <span aria-hidden="true">→</span></button>
        </form>
        <p class="auth-footnote">New accounts require administrator approval before sign-in.</p>
        <p class="auth-footnote"><a class="auth-link" href="{{ route('login') }}">Already have an account? Sign in</a></p>
    </section>
</main>
@endsection
