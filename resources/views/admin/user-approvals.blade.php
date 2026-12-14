@extends('layouts.app')

@section('title', 'Account approvals')

@section('content')
<main class="records-page">
    <header class="records-topbar">
        <a class="back-link" href="{{ route('dashboard') }}">← Dashboard</a>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-button" type="submit">Sign out</button></form>
    </header>
    <div class="records-container">
        <div class="records-heading">
            <div><span class="eyebrow"><span class="eyebrow-dot"></span> ADMINISTRATION</span><h1>Account approvals</h1><p>Approve or reject new end-user office account requests.</p></div>
        </div>
        @if (session('status'))<div class="success-alert">{{ session('status') }}</div>@endif
        <section class="records-panel">
            @if ($pendingUsers->isNotEmpty())
                <div class="records-table-wrap">
                    <table class="records-table">
                        <thead><tr><th>APPLICANT</th><th>OFFICE / DEPARTMENT</th><th>REQUESTED</th><th>ACCESS</th></tr></thead>
                        <tbody>
                            @foreach ($pendingUsers as $pendingUser)
                                <tr>
                                    <td><strong>{{ $pendingUser->name }}</strong><small>{{ $pendingUser->email }}</small></td>
                                    <td>{{ $pendingUser->office }}</td>
                                    <td>{{ $pendingUser->created_at->format('M j, Y · g:i A') }}</td>
                                    <td>
                                        <div class="approval-actions">
                                            <form method="POST" action="{{ route('admin.user-approvals.approve', $pendingUser) }}">
                                                @csrf
                                                <label class="sr-only" for="role-{{ $pendingUser->id }}">System role</label>
                                                <select id="role-{{ $pendingUser->id }}" name="role" required>
                                                    @foreach ($roleOptions as $roleValue => $roleLabel)
                                                        <option value="{{ $roleValue }}" @selected($roleValue === 'end_user')>{{ $roleLabel }}</option>
                                                    @endforeach
                                                </select>
                                                <button class="primary-button" type="submit">Approve</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.user-approvals.reject', $pendingUser) }}">@csrf<button class="secondary-button reject-button" type="submit">Reject</button></form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="pagination-wrap">{{ $pendingUsers->links() }}</div>
            @else
                <div class="records-empty"><span class="empty-icon"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m5.5 12.5 4.2 4.2 8.8-9" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.7"/></svg></span><strong>No pending account requests</strong><span>New end-user registrations will appear here for review.</span></div>
            @endif
        </section>
    </div>
</main>
@endsection
