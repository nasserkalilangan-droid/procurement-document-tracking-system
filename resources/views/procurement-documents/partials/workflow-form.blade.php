<section class="records-panel detail-panel workflow-action">
    <div class="section-panel-heading"><div><h2>{{ $title }}</h2><p>{{ $description }}</p></div></div>
    <form class="stack-form compact-form" method="POST" action="{{ route('documents.workflow.update', [$document, $step]) }}" enctype="multipart/form-data">
        @csrf
        @if ($step === 'verify')
            <label for="verification_status">Verification outcome</label>
            <select id="verification_status" name="verification_status" required><option value="">Select outcome</option><option value="complete">Complete</option><option value="incomplete">Incomplete</option><option value="for_correction">For correction</option><option value="returned_to_end_user">Returned to end-user</option></select>
            <label for="step-notes">Verification findings / reason</label><textarea id="step-notes" name="notes" rows="3" required></textarea>
        @elseif ($step === 'route')
            <label for="routed_to">Responsible office / personnel</label><input id="routed_to" name="routed_to" required maxlength="255">
            <label for="step-notes">Routing instruction</label><textarea id="step-notes" name="notes" rows="3" required></textarea>
        @elseif ($step === 'process')
            <label for="procurement_method">Procurement method / procedure</label><input id="procurement_method" name="procurement_method" required maxlength="100" placeholder="Applicable procurement method">
            <label for="step-notes">Processing notes</label><textarea id="step-notes" name="notes" rows="3" required></textarea>
        @elseif ($step === 'evaluate')
            <label for="evaluation_findings">BAC / TWG findings</label><textarea id="evaluation_findings" name="evaluation_findings" rows="3" required></textarea>
            <label for="evaluation_recommendation">Recommendation</label><textarea id="evaluation_recommendation" name="evaluation_recommendation" rows="3" required></textarea>
            <label for="step-notes">Evaluation notes <span class="optional">(optional)</span></label><textarea id="step-notes" name="notes" rows="2"></textarea>
        @elseif ($step === 'award')
            <label for="award_decision">Approval decision</label><select id="award_decision" name="award_decision" required><option value="">Select decision</option><option value="approved">Approved</option><option value="rejected">Rejected</option></select>
            <label for="award_reference">Award document / reference</label><input id="award_reference" name="award_reference" maxlength="150">
            <label for="awarded_at">Award date</label><input id="awarded_at" name="awarded_at" type="date">
            <label for="step-notes">Decision notes</label><textarea id="step-notes" name="notes" rows="3" required></textarea>
        @elseif ($step === 'contract')
            <label for="contract_type">Instrument</label><select id="contract_type" name="contract_type" required><option value="purchase_order">Purchase Order</option><option value="contract">Contract</option></select>
            <label for="contract_reference">PO / contract number</label><input id="contract_reference" name="contract_reference" required maxlength="150">
            <label for="contract_date">Approval / signing date</label><input id="contract_date" name="contract_date" type="date" required>
            <label for="contract_released_at">Release date</label><input id="contract_released_at" name="contract_released_at" type="date" required>
            <label for="step-notes">Processing notes <span class="optional">(optional)</span></label><textarea id="step-notes" name="notes" rows="2"></textarea>
        @elseif ($step === 'delivery')
            <label for="delivery_status">Inspection / acceptance result</label><select id="delivery_status" name="delivery_status" required><option value="accepted">Accepted</option><option value="partial">Partially accepted</option><option value="rejected">Rejected / for rectification</option></select>
            <label for="delivered_at">Delivery date</label><input id="delivered_at" name="delivered_at" type="date">
            <label for="inspected_at">Inspection date</label><input id="inspected_at" name="inspected_at" type="date" required>
            <label for="step-notes">Inspection and acceptance notes</label><textarea id="step-notes" name="notes" rows="3" required></textarea>
        @elseif ($step === 'complete')
            <label class="checkbox-row"><input type="checkbox" name="completion_confirmed" value="1" required><span>I confirm the required procurement records are complete and the delivery was accepted.</span></label>
            <label for="step-notes">Completion notes</label><textarea id="step-notes" name="notes" rows="3" required></textarea>
        @elseif ($step === 'archive')
            <label for="archive_reference">Archive reference / location</label><input id="archive_reference" name="archive_reference" required maxlength="150">
            <label for="step-notes">Archival note <span class="optional">(optional)</span></label><textarea id="step-notes" name="notes" rows="2"></textarea>
        @else
            <label for="step-notes">Receiving notes <span class="optional">(optional)</span></label><textarea id="step-notes" name="notes" rows="2"></textarea>
        @endif
        <label for="step-files">Supporting files <span class="optional">(optional)</span></label>
        <input id="step-files" name="attachments[]" type="file" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png">
        <button class="primary-button full-button" type="submit">Save workflow step <span aria-hidden="true">→</span></button>
    </form>
</section>
