@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="{{ route('dashboard') }}" aria-label="PDTMS home">
            <span class="brand-mark">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M7 3.75h7l4.25 4.5v12A.75.75 0 0 1 17.5 21h-10a.75.75 0 0 1-.75-.75V4.5A.75.75 0 0 1 7.5 3.75Z" stroke="currentColor" stroke-width="1.7"/>
                    <path d="M14 4v4.5h4.25M9 12h6M9 15.5h6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </span>
            <span class="brand-copy">
                <strong>PDTMS</strong>
                <small>Procurement workspace</small>
            </span>
        </a>

        <div class="nav-label">WORKSPACE</div>
        <nav class="side-nav" aria-label="Main navigation">
            <a class="nav-link active" href="{{ route('dashboard') }}" aria-current="page">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3.5" y="3.5" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="1.7"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="1.7"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="1.7"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="1.7"/></svg>
                <span>Dashboard</span>
            </a>
            <a class="nav-link" href="{{ route('documents.index') }}">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 3.75h7l4.25 4.5v12A.75.75 0 0 1 17.5 21h-10a.75.75 0 0 1-.75-.75V4.5A.75.75 0 0 1 7.5 3.75Z" stroke="currentColor" stroke-width="1.7"/><path d="M14 4v4.5h4.25M9 12h6M9 15.5h6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                <span>Documents</span>
            </a>
            <a class="nav-link" href="{{ route('documents.index', ['status' => 'evaluation']) }}">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m8 12.5 2.5 2.5L16.5 9M12 3.75l2.2 1.3 2.55-.05.8 2.42 2.05 1.52-.82 2.42.82 2.42-2.05 1.52-.8 2.42-2.55-.05L12 21l-2.2-1.3-2.55.05-.8-2.42L4.4 15.8l.82-2.42-.82-2.42L6.45 9.44l.8-2.42 2.55.05L12 3.75Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>
                <span>Approvals</span>
            </a>
        </nav>

        <div class="nav-label nav-label-spaced">MANAGE</div>
        <nav class="side-nav" aria-label="Management navigation">
            <span class="nav-link nav-link-muted" aria-disabled="true">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 19.5V12m5 7.5V5m5 14.5v-10m5 10V8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M2.75 20.25h18.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                <span>Reports</span><small class="nav-soon">Soon</small>
            </span>
            @can('manage-user-accounts')
                <a class="nav-link" href="{{ route('admin.user-approvals.index') }}">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M16 20v-1.6a3.4 3.4 0 0 0-3.4-3.4H7.4A3.4 3.4 0 0 0 4 18.4V20m12-13.5a3 3 0 0 1 0 5.8m4 7.7v-1.6a3.4 3.4 0 0 0-2.5-3.28M10 12a3.25 3.25 0 1 0 0-6.5A3.25 3.25 0 0 0 10 12Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <span>Account approvals</span>
                </a>
            @endcan
        </nav>

        <div class="sidebar-bottom">
            <div class="sidebar-help-icon">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="8.5" stroke="currentColor" stroke-width="1.7"/><path d="M9.7 9a2.35 2.35 0 1 1 3.9 1.77c-.98.85-1.6 1.23-1.6 2.48M12 16.75h.01" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
            </div>
            <div>
                <strong>Need a hand?</strong>
                <span>System help and guidance</span>
            </div>
            <span class="help-arrow" aria-hidden="true">›</span>
        </div>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <div class="breadcrumb"><span>Workspace</span><span class="breadcrumb-divider">/</span><strong>Dashboard</strong></div>
            <form class="search-form" method="GET" action="{{ route('dashboard') }}" role="search">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8" stroke="currentColor" stroke-width="1.7"/><path d="m16 16 4.4 4.4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                <label class="sr-only" for="dashboard-search">Search documents</label>
                <input id="dashboard-search" type="search" name="q" value="{{ $search }}" placeholder="Search documents, references..." autocomplete="off">
                <kbd>/</kbd>
            </form>
            <div class="topbar-user">
                <div class="user-avatar">P</div>
                <div class="user-copy"><strong>{{ auth()->user()->name }}</strong><span>{{ str(auth()->user()->role)->replace('_', ' ')->title() }}</span></div>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-button" type="submit">Sign out</button></form>
            </div>
        </header>

        <div class="page-content">
            <section class="page-heading">
                <div>
                    <div class="eyebrow"><span class="eyebrow-dot"></span> PROCUREMENT OVERVIEW</div>
                    <h1>Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening') }} <span class="wave" aria-hidden="true">✦</span></h1>
                    <p>Here’s what’s happening across your procurement documents.</p>
                </div>
                <div class="heading-actions">
                    @can('create', \App\Models\ProcurementDocument::class)
                        <a class="primary-button" href="{{ route('documents.create') }}"><span aria-hidden="true">+</span> New submission</a>
                    @endcan
                    <div class="date-chip">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3.75" y="5.25" width="16.5" height="15" rx="2" stroke="currentColor" stroke-width="1.6"/><path d="M8 3.75v3M16 3.75v3M3.75 9.5h16.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                        {{ now()->format('l, F j, Y') }}
                    </div>
                </div>
            </section>

            <section class="stats-grid" aria-label="Document summary">
                <article class="stat-card">
                    <div class="stat-top"><span class="stat-icon icon-blue"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 3.75h7l4.25 4.5v12A.75.75 0 0 1 17.5 21h-10a.75.75 0 0 1-.75-.75V4.5A.75.75 0 0 1 7.5 3.75Z" stroke="currentColor" stroke-width="1.7"/><path d="M14 4v4.5h4.25M9 12h6M9 15.5h6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></span><span class="stat-menu" aria-hidden="true">···</span></div>
                    <p class="stat-label">Total documents</p>
                    <div class="stat-value">{{ number_format($totalDocuments) }}</div>
                    <div class="stat-foot"><span class="foot-dot dot-blue"></span> All procurement records</div>
                </article>
                <article class="stat-card">
                    <div class="stat-top"><span class="stat-icon icon-amber"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="8.25" stroke="currentColor" stroke-width="1.7"/><path d="M12 7.5v4.8l3.1 1.8" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span class="stat-menu" aria-hidden="true">···</span></div>
                    <p class="stat-label">Awaiting review</p>
                    <div class="stat-value">{{ number_format($awaitingReview) }}</div>
                    <div class="stat-foot"><span class="foot-dot dot-amber"></span> Submitted or under review</div>
                </article>
                <article class="stat-card">
                    <div class="stat-top"><span class="stat-icon icon-violet"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4.25 12h15.5M13 5.25 19.75 12 13 18.75" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span class="stat-menu" aria-hidden="true">···</span></div>
                    <p class="stat-label">In progress</p>
                    <div class="stat-value">{{ number_format($inProgress) }}</div>
                    <div class="stat-foot"><span class="foot-dot dot-violet"></span> Approved or processing</div>
                </article>
                <article class="stat-card">
                    <div class="stat-top"><span class="stat-icon icon-green"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m5.5 12.5 4.2 4.2 8.8-9" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.7"/></svg></span><span class="stat-menu" aria-hidden="true">···</span></div>
                    <p class="stat-label">Completed</p>
                    <div class="stat-value">{{ number_format($completedDocuments) }}</div>
                    <div class="stat-foot"><span class="foot-dot dot-green"></span> Successfully finalized</div>
                </article>
            </section>

            <section class="insights-grid">
                <article class="panel submissions-panel">
                    <div class="panel-heading">
                        <div><h2>Submission activity</h2><p>Document submissions over the last 6 months</p></div>
                        <span class="panel-period">6 months <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m7 10 5 5 5-5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                    </div>
                    <div class="chart-summary"><strong>{{ number_format($monthlySubmissions->sum('count')) }}</strong><span>submissions in this period</span></div>
                    <div class="bar-chart" role="img" aria-label="Monthly submissions for the last six months">
                        @foreach ($monthlySubmissions as $month)
                            <div class="bar-column">
                                <span class="bar-count">{{ $month['count'] ?: '' }}</span>
                                <div class="bar-track"><div class="bar-fill {{ $loop->last ? 'bar-fill-current' : '' }}" style="height: {{ $month['count'] ? max(8, ($month['count'] / $monthlyPeak) * 100) : 4 }}%"></div></div>
                                <span class="bar-label">{{ $month['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                    <div class="chart-legend"><span></span> Submitted documents</div>
                </article>

                <article class="panel status-panel">
                    <div class="panel-heading">
                        <div><h2>Document status</h2><p>Current workflow distribution</p></div>
                        <span class="status-total">{{ number_format($totalDocuments) }} total</span>
                    </div>
                    @if ($totalDocuments > 0)
                        <div class="status-list">
                            @foreach ($statusBreakdown as $status)
                                <div class="status-row">
                                    <div class="status-meta"><span class="status-name"><i class="status-dot status-{{ $status['color'] }}"></i>{{ $status['label'] }}</span><span class="status-count">{{ number_format($status['count']) }}</span></div>
                                    <div class="status-track"><span class="status-fill status-fill-{{ $status['color'] }}" style="width: {{ ($status['count'] / $totalDocuments) * 100 }}%"></span></div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="status-empty">
                            <span class="empty-icon">
                                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 3.75h7l4.25 4.5v12A.75.75 0 0 1 17.5 21h-10a.75.75 0 0 1-.75-.75V4.5A.75.75 0 0 1 7.5 3.75Z" stroke="currentColor" stroke-width="1.6"/><path d="M14 4v4.5h4.25M9 13h6" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                            </span>
                            <strong>No status data yet</strong>
                            <span>Document activity will appear here as records are added.</span>
                        </div>
                    @endif
                </article>
            </section>

            <section class="panel recent-panel">
                <div class="panel-heading recent-heading">
                    <div><h2>Recent documents</h2><p>Latest updates across your procurement records</p></div>
                    @if ($search !== '')
                        <a class="clear-search" href="{{ route('dashboard') }}">Clear search <span aria-hidden="true">×</span></a>
                    @else
                        <a class="table-caption view-all-link" href="{{ route('documents.index') }}">View all documents <span aria-hidden="true">→</span></a>
                    @endif
                </div>
                @if ($documents->isNotEmpty())
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>DOCUMENT</th><th>DEPARTMENT</th><th>TYPE</th><th>LAST UPDATED</th><th>STATUS</th></tr></thead>
                            <tbody>
                                @foreach ($documents as $document)
                                    @php($status = $statusBreakdown->firstWhere('key', $document->status))
                                    <tr>
                                        <td><a class="document-cell document-link" href="{{ route('documents.show', $document) }}"><span class="document-icon"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 3.75h7l4.25 4.5v12A.75.75 0 0 1 17.5 21h-10a.75.75 0 0 1-.75-.75V4.5A.75.75 0 0 1 7.5 3.75Z" stroke="currentColor" stroke-width="1.6"/><path d="M14 4v4.5h4.25M9 12h6M9 15.5h4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg></span><span class="document-copy"><strong>{{ $document->title }}</strong><small>{{ $document->tracking_number ?: $document->reference_number }}</small></span></a></td>
                                        <td>{{ $document->department }}</td>
                                        <td>{{ $document->document_type ?: '—' }}</td>
                                        <td>{{ $document->updated_at->format('M j, Y') }}</td>
                                        <td><span class="status-badge badge-{{ $status['color'] ?? 'slate' }}"><i></i>{{ $status['label'] ?? str($document->status)->replace('_', ' ')->title() }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="documents-empty">
                        <span class="empty-icon">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 3.75h7l4.25 4.5v12A.75.75 0 0 1 17.5 21h-10a.75.75 0 0 1-.75-.75V4.5A.75.75 0 0 1 7.5 3.75Z" stroke="currentColor" stroke-width="1.6"/><path d="M14 4v4.5h4.25M9 13h6" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                        </span>
                        <strong>{{ $search !== '' ? 'No matching documents' : 'Your document list is ready' }}</strong>
                        <span>{{ $search !== '' ? 'Try another reference number, title, or department.' : 'Procurement records will show here once they are added to the system.' }}</span>
                    </div>
                @endif
            </section>

            <footer class="page-footer"><span>Procurement Document Tracking &amp; Management System</span><span>Secure records. Clear progress.</span></footer>
        </div>
    </main>
</div>
@endsection
