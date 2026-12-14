<?php

namespace App\Http\Controllers;

use App\Http\Requests\ForwardProcurementDocumentMovementRequest;
use App\Http\Requests\ReceiveProcurementDocumentMovementRequest;
use App\Models\ProcurementDocument;
use App\Models\ProcurementDocumentMovement;
use App\Models\User;
use App\Services\ProcurementDocumentMovementService;
use Illuminate\Http\RedirectResponse;

class ProcurementDocumentMovementController extends Controller
{
    public function store(
        ForwardProcurementDocumentMovementRequest $request,
        ProcurementDocument $document,
        ProcurementDocumentMovementService $movements,
    ): RedirectResponse {
        $validated = $request->validated();
        $recipient = User::query()->findOrFail($validated['recipient_id']);

        $movement = $movements->forward(
            $document,
            $request->user(),
            $recipient,
            $validated['remarks'],
        );

        return redirect()
            ->route('documents.show', $document)
            ->with('status', "Document forwarded to {$movement->forwarded_to_name}; awaiting receipt.");
    }

    public function receive(
        ReceiveProcurementDocumentMovementRequest $request,
        ProcurementDocument $document,
        ProcurementDocumentMovement $movement,
        ProcurementDocumentMovementService $movements,
    ): RedirectResponse {
        $movements->receive($document, $movement, $request->user(), $request->validated('remarks'));

        return redirect()
            ->route('documents.show', $document)
            ->with('status', 'Document receipt recorded.');
    }
}
