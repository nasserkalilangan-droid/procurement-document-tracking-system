@extends('layouts.app')

@section('title', 'Documents')

@section('content')
<main class="records-page">
    <header class="records-topbar">
        <a class="back-link" href="{{ route('dashboard') }}">← Dashboard</a>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-button" type="submit">Sign out</button></form>
    </header>
    <div class="records-container">
        <div class="records-heading">
            <div><span class="eyebrow"><span class="eyebrow-dot"></span> PROCUREMENT WORKFLOW</span><h1>Documents</h1><p>Search and follow procurement requests through each workflow stage.</p></div>
            @can('create', \App\Models\ProcurementDocument::class)
                <a class="primary-button" href="{{ route('documents.create') }}"><span aria-hidden="true">+</span> New submission</a>
            @endcan
        </div>
        @if (session('status'))<div class="success-alert">{{ session('status') }}</div>@endif
        <section class="records-panel">
            <form class="records-filters" method="GET" action="{{ route('documents.index') }}">
                <label class="sr-only" for="document-query">Search by tracking number, title, PR number or office</label>
                <input id="document-query" name="q" value="{{ $search }}" placeholder="Search tracking number, title, PR number or office">
                <label class="sr-only" for="document-status">Filter by workflow status</label>
                <select id="document-status" name="status">
                    <option value="">All workflow stages</option>
                    @foreach (['submitted' => 'Submitted', 'received' => 'Received', 'verified' => 'Verified', 'incomplete' => 'Incomplete', 'for_correction' => 'For correction', 'returned_to_end_user' => 'Returned to end-user', 'routed' => 'Routed', 'processing' => 'Procurement processing', 'evaluation' => 'BAC / TWG evaluation', 'award_processing' => 'Award processing', 'contract_processing' => 'PO / contract processing', 'delivery_inspection' => 'Delivery / inspection', 'completed' => 'Completed', 'archived' => 'Archived', 'rejected' => 'Rejected'] as $value => $label)
                        <option value="{{ $value }}" @selected($selectedStatus === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @if ($canFilterMovements)
                    <label class="sr-only" for="document-movement">Filter by document movement</label>
                    <select id="document-movement" name="movement">
                        <option value="">All movements</option>
                        <option value="awaiting_receipt" @selected($selectedMovement === 'awaiting_receipt')>Awaiting my receipt</option>
                    </select>
                @endif
                <button class="secondary-button" type="submit">Filter</button>
            </form>
            @if ($documents->isNotEmpty())
                <div class="records-table-wrap">
                    <table class="records-table">
                        <thead><tr><th>TRACKING NUMBER / PR NUMBER</th><th>TITLE</th><th>ORIGINATING OFFICE</th><th>DATE SUBMITTED</th><th>STATUS</th><th>MOVEMENT</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($documents as $document)
                                <tr>
                                    <td><strong>{{ $document->tracking_number ?: 'Awaiting registration' }}</strong><small>{{ $document->reference_number }}</small></td>
                                    <td>{{ $document->title }}</td>
                                    <td>{{ $document->department }}</td>
                                    <td>{{ $document->submitted_at?->format('M j, Y') }}</td>
                                    <td><span class="status-badge badge-{{ $document->status === 'completed' || $document->status === 'archived' ? 'green' : ($document->status === 'rejected' || $document->status === 'returned_to_end_user' ? 'red' : 'blue') }}"><i></i>{{ str($document->status)->replace('_', ' ')->title() }}</span></td>
                                    <td>
                                        @if ($document->awaiting_my_receipt)
                                            <span class="status-badge badge-amber"><i></i>Awaiting receipt</span>
                                        @else
                                            <span>—</span>
                                        @endif
                                    </td>
                                    <td><a class="table-action" href="{{ route('documents.show', $document) }}">View →</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="pagination-wrap">{{ $documents->links() }}</div>
            @else
                <div class="records-empty"><span class="empty-icon"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 3.75h7l4.25 4.5v12A.75.75 0 0 1 17.5 21h-10a.75.75 0 0 1-.75-.75V4.5A.75.75 0 0 1 7.5 3.75Z" stroke="currentColor" stroke-width="1.6"/><path d="M14 4v4.5h4.25M9 13h6" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg></span><strong>No procurement documents found</strong><span>Change your search or submit a new procurement request.</span></div>
            @endif
        </section>
    </div>
</main>
@endsection
