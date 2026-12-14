<?php

namespace App\Services;

use App\Models\ProcurementDocument;
use App\Models\ProcurementDocumentMovement;
use App\Models\User;
use App\UserRole;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProcurementDocumentMovementService
{
    public function forward(
        ProcurementDocument $document,
        User $actor,
        User $recipient,
        string $remarks,
    ): ProcurementDocumentMovement {
        return DB::transaction(function () use ($document, $actor, $recipient, $remarks): ProcurementDocumentMovement {
            $document = ProcurementDocument::query()
                ->lockForUpdate()
                ->findOrFail($document->id);
            $recipient = User::query()
                ->lockForUpdate()
                ->findOrFail($recipient->id);

            if (in_array($document->status, ['completed', 'archived', 'rejected'], true)) {
                throw ValidationException::withMessages([
                    'movement' => 'This document can no longer be forwarded.',
                ]);
            }

            if ($document->movements()->where('status', 'awaiting_receipt')->exists()) {
                throw ValidationException::withMessages([
                    'movement' => 'This document already has a forward awaiting receipt.',
                ]);
            }

            if (
                $recipient->id === $actor->id
                || ! $recipient->is_active
                || $recipient->approval_status !== 'approved'
                || $recipient->role === UserRole::EndUser->value()
            ) {
                throw ValidationException::withMessages([
                    'recipient_id' => 'Choose another active, approved staff account to receive this document.',
                ]);
            }

            $movement = $document->movements()->create([
                'forwarded_by_id' => $actor->id,
                'forwarded_by_name' => $actor->name,
                'forwarded_by_office' => $actor->office,
                'forwarded_to_id' => $recipient->id,
                'forwarded_to_name' => $recipient->name,
                'forwarded_to_office' => $recipient->office,
                'workflow_status' => $document->status,
                'status' => 'awaiting_receipt',
                'forward_notes' => $remarks,
                'forwarded_at' => now(),
            ]);

            $document->touch();

            return $movement;
        });
    }

    public function receive(
        ProcurementDocument $document,
        ProcurementDocumentMovement $movement,
        User $actor,
        string $remarks,
    ): ProcurementDocumentMovement {
        return DB::transaction(function () use ($document, $movement, $actor, $remarks): ProcurementDocumentMovement {
            $document = ProcurementDocument::query()
                ->lockForUpdate()
                ->findOrFail($document->id);
            $movement = ProcurementDocumentMovement::query()
                ->where('procurement_document_id', $document->id)
                ->lockForUpdate()
                ->findOrFail($movement->id);

            if ($movement->forwarded_to_id !== $actor->id || $movement->status !== 'awaiting_receipt') {
                throw ValidationException::withMessages([
                    'movement' => 'This document movement is no longer awaiting your receipt.',
                ]);
            }

            $movement->forceFill([
                'received_by_id' => $actor->id,
                'received_by_name' => $actor->name,
                'received_by_office' => $actor->office,
                'receive_notes' => $remarks,
                'received_at' => now(),
                'status' => 'received',
            ])->save();

            $document->touch();

            return $movement->refresh();
        });
    }
}
