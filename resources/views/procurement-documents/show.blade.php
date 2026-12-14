@extends('layouts.app')

@section('title', $document->tracking_number ?: $document->reference_number)

@section('content')
<main class="records-page">
    <header class="records-topbar"><a class="back-link" href="{{ route('documents.index') }}">← Documents</a><form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-button" type="submit">Sign out</button></form></header>
    <div class="detail-container">
        @if (session('status'))<div class="success-alert">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="form-alert" role="alert">{{ $errors->first() }}</div>@endif
        <div class="detail-heading">
            <div><span class="eyebrow"><span class="eyebrow-dot"></span> PROCUREMENT RECORD</span><h1>{{ $document->title }}</h1><p>{{ $document->tracking_number ?: 'Awaiting receiving registration' }} · PR {{ $document->reference_number }}</p></div>
            <span class="status-badge badge-{{ $document->status === 'completed' || $document->status === 'archived' ? 'green' : ($document->status === 'rejected' || $document->status === 'returned_to_end_user' ? 'red' : 'blue') }}"><i></i>{{ str($document->status)->replace('_', ' ')->title() }}</span>
        </div>

        <div class="detail-grid">
            <div class="detail-main">
                <section class="records-panel detail-panel">
                    <div class="section-panel-heading"><h2>Workflow progress</h2><span>Submitted {{ $document->submitted_at?->format('M j, Y · g:i A') }}</span></div>
                    <ol class="workflow-steps">
                        @foreach ($workflowStages as $key => $label)
                            @php($done = $currentStageIndex !== false && $loop->index <= $currentStageIndex)
                            <li class="{{ $done ? 'step-done' : '' }} {{ $loop->index === $currentStageIndex ? 'step-current' : '' }}"><span class="step-marker">{{ $done && $loop->index < $currentStageIndex ? '✓' : $loop->iteration }}</span><span>{{ $label }}</span></li>
                        @endforeach
                    </ol>
                    @if (in_array($document->status, ['incomplete', 'for_correction', 'returned_to_end_user'], true))
                        <div class="workflow-alert"><strong>{{ str($document->status)->replace('_', ' ')->title() }}</strong><span>{{ $document->verification_notes }}</span></div>
                    @endif
                </section>

                <section class="records-panel detail-panel">
                    <div class="section-panel-heading"><h2>Record details</h2><span>Submitted by {{ $document->submitter?->name ?? 'Unknown user' }}</span></div>
                    <dl class="detail-fields">
                        <div><dt>Originating office</dt><dd>{{ $document->department }}</dd></div>
                        <div><dt>Document type</dt><dd>{{ $document->document_type }}</dd></div>
                        <div><dt>Received</dt><dd>{{ $document->received_at?->format('M j, Y · g:i A') ?? 'Not yet registered' }}</dd></div>
                        <div><dt>Verification</dt><dd>{{ $document->verification_status ? str($document->verification_status)->replace('_', ' ')->title() : 'Pending' }}</dd></div>
                        @if ($document->routed_to)<div><dt>Routed to</dt><dd>{{ $document->routed_to }}</dd></div>@endif
                        @if ($document->procurement_method)<div><dt>Procurement method</dt><dd>{{ $document->procurement_method }}</dd></div>@endif
                        @if ($document->evaluation_findings)<div class="detail-field-full"><dt>BAC / TWG findings</dt><dd>{{ $document->evaluation_findings }}</dd></div><div class="detail-field-full"><dt>Recommendation</dt><dd>{{ $document->evaluation_recommendation }}</dd></div>@endif
                        @if ($document->award_reference)<div><dt>Award reference</dt><dd>{{ $document->award_reference }}</dd></div><div><dt>Award date</dt><dd>{{ $document->awarded_at?->format('M j, Y') }}</dd></div>@endif
                        @if ($document->contract_reference)<div><dt>{{ str($document->contract_type)->replace('_', ' ')->title() }} number</dt><dd>{{ $document->contract_reference }}</dd></div><div><dt>Release date</dt><dd>{{ $document->contract_released_at?->format('M j, Y') }}</dd></div>@endif
                        @if ($document->delivery_status)<div><dt>Inspection outcome</dt><dd>{{ str($document->delivery_status)->title() }}</dd></div><div><dt>Inspection date</dt><dd>{{ $document->inspected_at?->format('M j, Y') }}</dd></div><div class="detail-field-full"><dt>Inspection notes</dt><dd>{{ $document->delivery_notes }}</dd></div>@endif
                        @if ($document->archive_reference)<div><dt>Archive reference</dt><dd>{{ $document->archive_reference }}</dd></div><div><dt>Archived</dt><dd>{{ $document->archived_at?->format('M j, Y') }}</dd></div>@endif
                    </dl>
                </section>

                <section class="records-panel detail-panel">
                    <div class="section-panel-heading"><h2>Activity history</h2><span>{{ $document->events->count() }} events</span></div>
                    @if ($document->events->isNotEmpty())
                        <ol class="activity-list">
                            @foreach ($document->events as $event)
                                <li><span class="activity-marker"></span><div><strong>{{ str($event->action)->replace('_', ' ')->title() }}</strong><p>{{ $event->notes ?: 'Workflow status updated.' }}</p><small>{{ $event->user?->name ?? 'System' }} · {{ $event->created_at->format('M j, Y · g:i A') }}</small></div><span class="activity-status">{{ str($event->to_status)->replace('_', ' ')->title() }}</span></li>
                            @endforeach
                        </ol>
                    @else
                        <div class="records-empty compact-empty"><strong>No activity recorded</strong></div>
                    @endif
                </section>

                <section class="records-panel detail-panel">
                    <div class="section-panel-heading"><h2>Movement history</h2><span>{{ $document->movements->count() }} transfers</span></div>
                    @if ($document->movements->isNotEmpty())
                        <ol class="activity-list">
                            @foreach ($document->movements as $movement)
                                <li>
                                    <span class="activity-marker"></span>
                                    <div>
                                        <strong>{{ $movement->forwarded_by_name }} forwarded to {{ $movement->forwarded_to_name }}</strong>
                                        <p>
                                            {{ $movement->forwarded_by_office ?: 'Office not set' }}
                                            → {{ $movement->forwarded_to_office ?: 'Office not set' }}.
                                            {{ $movement->forward_notes }}
                                        </p>
                                        <small>Forwarded {{ $movement->forwarded_at->format('M j, Y · g:i A') }} · Workflow stage: {{ str($movement->workflow_status)->replace('_', ' ')->title() }}</small>
                                        @if ($movement->received_at)
                                            <p>Receipt remarks: {{ $movement->receive_notes }}</p>
                                            <small>Received by {{ $movement->received_by_name }} · {{ $movement->received_at->format('M j, Y · g:i A') }}</small>
                                        @endif
                                    </div>
                                    <span class="status-badge {{ $movement->status === 'received' ? 'badge-green' : 'badge-amber' }}">
                                        <i></i>{{ $movement->status === 'received' ? 'Received' : 'Awaiting receipt' }}
                                    </span>
                                </li>
                            @endforeach
                        </ol>
                    @else
                        <div class="records-empty compact-empty"><strong>No document movements recorded</strong></div>
                    @endif
                </section>
            </div>

            <aside class="detail-side">
                <section class="records-panel detail-panel">
                    <div class="section-panel-heading"><h2>Scanned documents</h2><span>{{ $document->attachments->count() }}</span></div>
                    @if ($document->attachments->isNotEmpty())
                        <ul class="attachment-list">
                            @foreach ($document->attachments as $attachment)
                                <li><span class="attachment-icon">PDF</span><span class="attachment-copy"><strong>{{ $attachment->original_name }}</strong><small>{{ str($attachment->category)->replace('_', ' ')->title() }} · {{ number_format($attachment->size / 1024, 0) }} KB</small></span><a href="{{ route('documents.attachments.download', [$document, $attachment]) }}" aria-label="Download {{ $attachment->original_name }}">↓</a></li>
                            @endforeach
                        </ul>
                    @else
                        <p class="empty-inline">No attachments have been uploaded.</p>
                    @endif
                </section>

                @can('forward', $document)
                    <section class="records-panel detail-panel">
                        <div class="section-panel-heading"><h2>Forward document</h2></div>
                        @if ($pendingMovement)
                            <p class="empty-inline">Awaiting receipt from {{ $pendingMovement->forwarded_to_name }}.</p>
                        @elseif ($forwardRecipients->isEmpty())
                            <p class="empty-inline">No other active staff accounts are available to receive this document.</p>
                        @else
                            <form class="stack-form compact-form" method="POST" action="{{ route('documents.movements.store', $document) }}">
                                @csrf
                                <label for="movement-recipient">Forward to</label>
                                <select id="movement-recipient" name="recipient_id" required>
                                    <option value="">Select a staff member</option>
                                    @foreach ($forwardRecipients as $recipient)
                                        <option value="{{ $recipient->id }}" @selected((string) old('recipient_id') === (string) $recipient->id)>
                                            {{ $recipient->name }} — {{ $recipient->office ?: str($recipient->role)->replace('_', ' ')->title() }}
                                        </option>
                                    @endforeach
                                </select>
                                <label for="movement-forward-remarks">Action remarks</label>
                                <textarea id="movement-forward-remarks" name="remarks" rows="3" maxlength="5000" required>{{ old('remarks') }}</textarea>
                                <button class="primary-button full-button" type="submit">Forward document</button>
                            </form>
                        @endif
                    </section>
                @endcan

                @if ($pendingMovement)
                    @can('receiveMovement', [$document, $pendingMovement])
                        <section class="records-panel detail-panel">
                            <div class="section-panel-heading"><h2>Receive document</h2></div>
                            <form class="stack-form compact-form" method="POST" action="{{ route('documents.movements.receive', [$document, $pendingMovement]) }}">
                                @csrf
                                <label for="movement-receive-remarks">Receipt remarks</label>
                                <textarea id="movement-receive-remarks" name="remarks" rows="3" maxlength="5000" required>{{ old('remarks') }}</textarea>
                                <button class="primary-button full-button" type="submit">Confirm receipt</button>
                            </form>
                        </section>
                    @endcan
                @endif

                @can('update', $document)
                    @if (in_array($document->status, ['incomplete', 'for_correction', 'returned_to_end_user'], true))
                        <section class="records-panel detail-panel">
                            <div class="section-panel-heading"><h2>Submit corrections</h2></div>
                            <form class="stack-form compact-form" method="POST" action="{{ route('documents.resubmit', $document) }}" enctype="multipart/form-data">
                                @csrf @method('PUT')
                                <label for="resubmit_title">Title</label><input id="resubmit_title" name="title" value="{{ old('title', $document->title) }}" required>
                                <label for="resubmit_ref">PR number</label><input id="resubmit_ref" name="reference_number" value="{{ old('reference_number', $document->reference_number) }}" required>
                                <label for="resubmit_office">Originating office</label><input id="resubmit_office" name="department" value="{{ old('department', $document->department) }}" required>
                                <label for="resubmit_type">Document type</label><input id="resubmit_type" name="document_type" value="{{ old('document_type', $document->document_type) }}" required>
                                <label for="resubmit_files">Corrected supporting files</label><input id="resubmit_files" name="attachments[]" type="file" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png">
                                <button class="primary-button full-button" type="submit">Resubmit for review</button>
                            </form>
                        </section>
                    @endif
                @endcan

                @can('receive', $document)
                    @if ($document->status === 'submitted')
                        @include('procurement-documents.partials.workflow-form', ['document' => $document, 'step' => 'receive', 'title' => 'Register receipt', 'description' => 'Assign tracking number and record official receipt date and time.'])
                    @endif
                @endcan
                @can('verify', $document)
                    @if ($document->status === 'received')
                        @include('procurement-documents.partials.workflow-form', ['document' => $document, 'step' => 'verify', 'title' => 'Verify documents', 'description' => 'Record completeness and any required corrections.'])
                    @endif
                @endcan
                @can('route', $document)
                    @if ($document->status === 'verified')
                        @include('procurement-documents.partials.workflow-form', ['document' => $document, 'step' => 'route', 'title' => 'Route documents', 'description' => 'Assign the record to the responsible office or personnel.'])
                    @endif
                    @if ($document->status === 'routed')
                        @include('procurement-documents.partials.workflow-form', ['document' => $document, 'step' => 'process', 'title' => 'Procurement processing', 'description' => 'Record the procurement method and processing notes.'])
                    @endif
                    @if ($document->status === 'award_processing')
                        @include('procurement-documents.partials.workflow-form', ['document' => $document, 'step' => 'contract', 'title' => 'PO / contract processing', 'description' => 'Record the approved instrument and its release.'])
                    @endif
                @endcan
                @can('evaluate', $document)
                    @if ($document->status === 'processing')
                        @include('procurement-documents.partials.workflow-form', ['document' => $document, 'step' => 'evaluate', 'title' => 'BAC / TWG evaluation', 'description' => 'Capture findings, recommendation, and evaluation attachments.'])
                    @endif
                @endcan
                @can('award', $document)
                    @if ($document->status === 'evaluation')
                        @include('procurement-documents.partials.workflow-form', ['document' => $document, 'step' => 'award', 'title' => 'Approval and award', 'description' => 'Record the approval decision and award reference.'])
                    @endif
                @endcan
                @can('delivery', $document)
                    @if (in_array($document->status, ['contract_processing', 'delivery_inspection'], true))
                        @include('procurement-documents.partials.workflow-form', ['document' => $document, 'step' => 'delivery', 'title' => 'Delivery and inspection', 'description' => 'Record delivery, inspection, and acceptance results.'])
                    @endif
                @endcan
                @can('complete', $document)
                    @if ($document->status === 'delivery_inspection' && $document->delivery_status === 'accepted')
                        @include('procurement-documents.partials.workflow-form', ['document' => $document, 'step' => 'complete', 'title' => 'Complete record', 'description' => 'Confirm required procurement documents are complete.'])
                    @endif
                @endcan
                @can('archive', $document)
                    @if ($document->status === 'completed')
                        @include('procurement-documents.partials.workflow-form', ['document' => $document, 'step' => 'archive', 'title' => 'Archive transaction', 'description' => 'Enter the official archive reference to close the record.'])
                    @endif
                @endcan
            </aside>
        </div>
    </div>
</main>
@endsection
