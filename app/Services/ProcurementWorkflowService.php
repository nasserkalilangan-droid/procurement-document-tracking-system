<?php

namespace App\Services;

use App\Models\ProcurementDocument;
use App\Models\ProcurementDocumentAttachment;
use App\Models\ProcurementDocumentEvent;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ProcurementWorkflowService
{
    /**
     * @param array<string, mixed> $data
     * @param array<int, UploadedFile> $files
     */
    public function advance(
        ProcurementDocument $document,
        User $actor,
        string $step,
        array $data,
        array $files = [],
    ): ProcurementDocument {
        $storedPaths = [];

        try {
            return DB::transaction(function () use ($document, $actor, $step, $data, $files, &$storedPaths): ProcurementDocument {
                $document = ProcurementDocument::query()
                    ->lockForUpdate()
                    ->findOrFail($document->id);

                $previousStatus = $document->status;
                $nextStatus = $this->nextStatus($document, $step, $data);
                $this->applyStepData($document, $step, $data);
                $document->status = $nextStatus;

                if ($step === 'complete') {
                    $document->completed_at = now();
                }

                if ($step === 'archive') {
                    $document->archived_at = now();
                }

                if ($step === 'receive' && $document->tracking_number === null) {
                    $document->tracking_number = sprintf('PDTMS-%s-%06d', now()->format('Y'), $document->id);
                }

                $document->save();

                foreach ($files as $file) {
                    $path = $file->store("procurement-documents/{$document->id}", 'local');

                    if ($path === false) {
                        throw new RuntimeException('The uploaded document could not be stored.');
                    }

                    $storedPaths[] = $path;

                    ProcurementDocumentAttachment::query()->create([
                        'procurement_document_id' => $document->id,
                        'uploaded_by' => $actor->id,
                        'category' => $step === 'resubmit' ? 'submission' : $step,
                        'disk' => 'local',
                        'path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                        'size' => $file->getSize(),
                    ]);
                }

                ProcurementDocumentEvent::query()->create([
                    'procurement_document_id' => $document->id,
                    'user_id' => $actor->id,
                    'action' => $step,
                    'from_status' => $previousStatus,
                    'to_status' => $nextStatus,
                    'notes' => $data['notes'] ?? null,
                    'metadata' => array_diff_key($data, ['notes' => true, 'attachments' => true]),
                ]);

                return $document->refresh();
            });
        } catch (Throwable $exception) {
            if ($storedPaths !== []) {
                Storage::disk('local')->delete($storedPaths);
            }

            throw $exception;
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    private function nextStatus(ProcurementDocument $document, string $step, array $data): string
    {
        $allowedStatuses = match ($step) {
            'receive' => ['submitted'],
            'verify' => ['received'],
            'route' => ['verified'],
            'process' => ['routed'],
            'evaluate' => ['processing'],
            'award' => ['evaluation'],
            'contract' => ['award_processing'],
            'delivery' => ['contract_processing', 'delivery_inspection'],
            'complete' => ['delivery_inspection'],
            'archive' => ['completed'],
            'resubmit' => ['incomplete', 'for_correction', 'returned_to_end_user'],
            default => [],
        };

        if (! in_array($document->status, $allowedStatuses, true)) {
            throw ValidationException::withMessages([
                'workflow' => 'This workflow step is not available for the document’s current status.',
            ]);
        }

        return match ($step) {
            'receive' => 'received',
            'verify' => match ($data['verification_status']) {
                'complete' => 'verified',
                'incomplete' => 'incomplete',
                'for_correction' => 'for_correction',
                'returned_to_end_user' => 'returned_to_end_user',
            },
            'route' => 'routed',
            'process' => 'processing',
            'evaluate' => 'evaluation',
            'award' => $data['award_decision'] === 'approved' ? 'award_processing' : 'rejected',
            'contract' => 'contract_processing',
            'delivery' => 'delivery_inspection',
            'complete' => 'completed',
            'archive' => 'archived',
            'resubmit' => 'submitted',
            default => throw ValidationException::withMessages([
                'workflow' => 'The requested workflow step is not supported.',
            ]),
        };
    }

    /**
     * @param array<string, mixed> $data
     */
    private function applyStepData(ProcurementDocument $document, string $step, array $data): void
    {
        $fields = match ($step) {
            'verify' => [
                'verification_status' => $data['verification_status'],
                'verification_notes' => $data['notes'],
            ],
            'route' => [
                'routed_to' => $data['routed_to'],
                'routing_notes' => $data['notes'],
            ],
            'process' => [
                'procurement_method' => $data['procurement_method'],
                'processing_notes' => $data['notes'],
            ],
            'evaluate' => [
                'evaluation_findings' => $data['evaluation_findings'],
                'evaluation_recommendation' => $data['evaluation_recommendation'],
            ],
            'award' => [
                'award_decision' => $data['award_decision'],
                'award_reference' => $data['award_reference'] ?? null,
                'awarded_at' => $data['awarded_at'] ?? null,
            ],
            'contract' => [
                'contract_type' => $data['contract_type'],
                'contract_reference' => $data['contract_reference'],
                'contract_date' => $data['contract_date'],
                'contract_released_at' => $data['contract_released_at'],
            ],
            'delivery' => [
                'delivery_status' => $data['delivery_status'],
                'delivered_at' => $data['delivered_at'] ?? null,
                'inspected_at' => $data['inspected_at'],
                'delivery_notes' => $data['notes'],
            ],
            'archive' => [
                'archive_reference' => $data['archive_reference'],
            ],
            'resubmit' => [
                'reference_number' => $data['reference_number'],
                'title' => $data['title'],
                'department' => $data['department'],
                'document_type' => $data['document_type'],
                'submitted_at' => now(),
                'verification_status' => null,
                'verification_notes' => null,
            ],
            default => [],
        };

        if ($step === 'receive') {
            $document->received_at = now();
        }

        $document->forceFill($fields);
    }
}
