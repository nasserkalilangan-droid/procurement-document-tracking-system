@extends('layouts.app')

@section('title', 'New submission')

@section('content')
<main class="records-page">
    <header class="records-topbar"><a class="back-link" href="{{ route('documents.index') }}">← Documents</a><form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-button" type="submit">Sign out</button></form></header>
    <div class="form-page-container">
        <div class="form-page-heading"><span class="eyebrow"><span class="eyebrow-dot"></span> DOCUMENT SUBMISSION</span><h1>Submit a procurement request</h1><p>Register the purchase request, originating office, and required supporting files.</p></div>
        @if ($errors->any())<div class="form-alert" role="alert">Please review the highlighted fields and try again.</div>@endif
        <form class="workflow-form submission-form" method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="form-section-title"><span>01</span><div><strong>Request details</strong><small>Enter the PR and originating office information.</small></div></div>
            <div class="form-grid">
                <div class="form-field"><label for="reference_number">Purchase Request number</label><input id="reference_number" name="reference_number" value="{{ old('reference_number') }}" required maxlength="100" placeholder="e.g. PR-2026-001">@error('reference_number')<span class="field-error">{{ $message }}</span>@enderror</div>
                <div class="form-field"><label for="document_type">Request type</label><select id="document_type" name="document_type" required><option value="">Select a type</option>@foreach (['Purchase Request', 'Infrastructure', 'Goods', 'Consulting Services', 'Other'] as $type)<option value="{{ $type }}" @selected(old('document_type') === $type)>{{ $type }}</option>@endforeach</select>@error('document_type')<span class="field-error">{{ $message }}</span>@enderror</div>
                <div class="form-field form-span"><label for="title">Procurement title / description</label><input id="title" name="title" value="{{ old('title') }}" required maxlength="255" placeholder="Briefly describe the requested procurement">@error('title')<span class="field-error">{{ $message }}</span>@enderror</div>
                <div class="form-field form-span"><label for="department">Originating office</label><input id="department" name="department" value="{{ old('department', auth()->user()->office) }}" required maxlength="255" placeholder="Office or department submitting the request">@error('department')<span class="field-error">{{ $message }}</span>@enderror</div>
                <div class="form-field form-span"><label for="submission_notes">Submission notes <span class="optional">(optional)</span></label><textarea id="submission_notes" name="submission_notes" rows="3" maxlength="5000" placeholder="Additional context for receiving personnel">{{ old('submission_notes') }}</textarea>@error('submission_notes')<span class="field-error">{{ $message }}</span>@enderror</div>
            </div>
            <div class="form-section-title section-spaced"><span>02</span><div><strong>Supporting documents</strong><small>Attach the PR, technical specifications, and any supporting files.</small></div></div>
            <div class="upload-box"><label for="attachments">Choose files <small>PDF, Word, Excel or image · up to 15 MB each · max 10 files</small></label><input id="attachments" name="attachments[]" type="file" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png">@error('attachments.*')<span class="field-error">{{ $message }}</span>@enderror</div>
            <div class="form-actions"><a class="secondary-button" href="{{ route('documents.index') }}">Cancel</a><button class="primary-button" type="submit">Submit request <span aria-hidden="true">→</span></button></div>
        </form>
    </div>
</main>
@endsection
