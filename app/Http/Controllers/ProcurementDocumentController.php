<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProcurementDocumentRequest;
use App\Models\ProcurementDocument;
use App\Models\ProcurementDocumentAttachment;
use App\Models\ProcurementDocumentEvent;
use App\Models\User;
use App\Services\ProcurementWorkflowService;
use App\UserRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ProcurementDocumentController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ProcurementDocument::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => [
                'nullable',
                Rule::in([
                    'submitted', 'received', 'verified', 'incomplete', 'for_correction', 'returned_to_end_user',
                    'routed', 'processing', 'evaluation', 'award_processing', 'contract_processing',
                    'delivery_inspection', 'completed', 'archived', 'rejected',
                ]),
            ],
            'movement' => ['nullable', Rule::in(['awaiting_receipt'])],
        ]);
        $user = $request->user();
        $search = trim($filters['q'] ?? '');

        $documents = ProcurementDocument::query()
            ->with('submitter:id,name')
            ->withExists([
                'movements as awaiting_my_receipt' => fn (Builder $query) => $query
                    ->where('forwarded_to_id', $user->id)
                    ->where('status', 'awaiting_receipt'),
            ])
            ->when($user->role === UserRole::EndUser->value(), fn (Builder $query) => $query->where('submitted_by', $user->id))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $term = "%{$search}%";
                $query->where(function (Builder $query) use ($term): void {
                    $query->where('tracking_number', 'like', $term)
                        ->orWhere('reference_number', 'like', $term)
                        ->orWhere('title', 'like', $term)
                        ->orWhere('department', 'like', $term);
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when(($filters['movement'] ?? null) === 'awaiting_receipt', function (Builder $query) use ($user): void {
                $query->whereHas('movements', fn (Builder $movementQuery) => $movementQuery
                    ->where('forwarded_to_id', $user->id)
                    ->where('status', 'awaiting_receipt'));
            })
            ->latest('updated_at')
            ->paginate(12)
            ->withQueryString();

        return view('procurement-documents.index', [
            'documents' => $documents,
            'search' => $search,
            'selectedStatus' => $filters['status'] ?? '',
            'selectedMovement' => $filters['movement'] ?? '',
            'canFilterMovements' => $user->role !== UserRole::EndUser->value(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', ProcurementDocument::class);

        return view('procurement-documents.create');
    }

    public function store(StoreProcurementDocumentRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $files = $request->file('attachments', []);
        unset($validated['attachments']);
        $user = $request->user();
        $storedPaths = [];

        try {
            $document = DB::transaction(function () use ($validated, $files, $user, &$storedPaths): ProcurementDocument {
                $document = ProcurementDocument::query()->create([
                    'reference_number' => $validated['reference_number'],
                    'title' => $validated['title'],
                    'department' => $validated['department'],
                    'document_type' => $validated['document_type'],
                    'status' => 'submitted',
                    'submitted_by' => $user->id,
                    'submitted_at' => now(),
                ]);

                $this->storeAttachments($document, $user, $files, $storedPaths);

                ProcurementDocumentEvent::query()->create([
                    'procurement_document_id' => $document->id,
                    'user_id' => $user->id,
                    'action' => 'submitted',
                    'from_status' => null,
                    'to_status' => 'submitted',
                    'notes' => $validated['submission_notes'] ?? null,
                ]);

                return $document;
            });
        } catch (Throwable $exception) {
            if ($storedPaths !== []) {
                Storage::disk('local')->delete($storedPaths);
            }

            throw $exception;
        }

        return redirect()
            ->route('documents.show', $document)
            ->with('status', 'Procurement request submitted and recorded.');
    }

    public function show(Request $request, ProcurementDocument $document): View
    {
        Gate::authorize('view', $document);

        $document->load([
            'submitter:id,name,office',
            'events.user:id,name,role',
            'attachments.uploader:id,name',
            'movements',
        ]);
        $pendingMovement = $document->movements->firstWhere('status', 'awaiting_receipt');
        $forwardRecipients = collect();

        if ($request->user()->can('forward', $document) && $pendingMovement === null) {
            $internalRoles = array_values(array_diff(
                array_keys(UserRole::options()),
                [UserRole::EndUser->value()],
            ));

            $forwardRecipients = User::query()
                ->where('is_active', true)
                ->where('approval_status', 'approved')
                ->whereIn('role', $internalRoles)
                ->where('id', '<>', $request->user()->id)
                ->orderBy('name')
                ->get(['id', 'name', 'office', 'role']);
        }

        $workflowStages = [
            'submitted' => 'Submission',
            'received' => 'Receiving & registration',
            'verified' => 'Document verification',
            'routed' => 'Document routing',
            'processing' => 'Procurement processing',
            'evaluation' => 'BAC / TWG evaluation',
            'award_processing' => 'Approval & award',
            'contract_processing' => 'PO / contract',
            'delivery_inspection' => 'Delivery & inspection',
            'completed' => 'Completion',
            'archived' => 'Archived',
        ];
        $currentStage = match ($document->status) {
            'incomplete', 'for_correction', 'returned_to_end_user' => 'verified',
            'rejected' => 'award_processing',
            default => $document->status,
        };
        $currentStageIndex = array_search($currentStage, array_keys($workflowStages), true);

        return view('procurement-documents.show', [
            'document' => $document,
            'workflowStages' => $workflowStages,
            'currentStageIndex' => $currentStageIndex,
            'pendingMovement' => $pendingMovement,
            'forwardRecipients' => $forwardRecipients,
        ]);
    }

    public function resubmit(
        StoreProcurementDocumentRequest $request,
        ProcurementDocument $document,
        ProcurementWorkflowService $workflow,
    ): RedirectResponse {
        $validated = $request->validated();
        $files = $request->file('attachments', []);
        unset($validated['attachments']);

        $workflow->advance($document, $request->user(), 'resubmit', $validated, $files);

        return redirect()
            ->route('documents.show', $document)
            ->with('status', 'Corrected procurement request resubmitted.');
    }

    public function download(
        ProcurementDocument $document,
        ProcurementDocumentAttachment $attachment,
    ): StreamedResponse {
        Gate::authorize('view', $document);

        abort_unless($attachment->procurement_document_id === $document->id, 404);
        abort_unless(Storage::disk($attachment->disk)->exists($attachment->path), 404);

        return Storage::disk($attachment->disk)->download($attachment->path, $attachment->original_name);
    }

    /**
     * @param  array<int, UploadedFile>  $files
     * @param  array<int, string>  $storedPaths
     */
    private function storeAttachments(
        ProcurementDocument $document,
        User $user,
        array $files,
        array &$storedPaths,
    ): void {
        foreach ($files as $file) {
            $path = $file->store("procurement-documents/{$document->id}", 'local');

            if ($path === false) {
                throw new RuntimeException('The uploaded document could not be stored.');
            }

            $storedPaths[] = $path;

            ProcurementDocumentAttachment::query()->create([
                'procurement_document_id' => $document->id,
                'uploaded_by' => $user->id,
                'category' => 'submission',
                'disk' => 'local',
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                'size' => $file->getSize(),
            ]);
        }
    }
}
