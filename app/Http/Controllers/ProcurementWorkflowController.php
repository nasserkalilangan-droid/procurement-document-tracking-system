<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateWorkflowStepRequest;
use App\Models\ProcurementDocument;
use App\Services\ProcurementWorkflowService;
use Illuminate\Http\RedirectResponse;

class ProcurementWorkflowController extends Controller
{
    public function update(
        UpdateWorkflowStepRequest $request,
        ProcurementDocument $document,
        string $step,
        ProcurementWorkflowService $workflow,
    ): RedirectResponse {
        $validated = $request->validated();
        $files = $request->file('attachments', []);
        unset($validated['attachments']);

        $workflow->advance($document, $request->user(), $step, $validated, $files);

        return redirect()
            ->route('documents.show', $document)
            ->with('status', 'Workflow record updated.');
    }
}
