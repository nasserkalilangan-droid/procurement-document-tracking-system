<?php

namespace Tests\Feature;

use App\Models\ProcurementDocument;
use App\Models\ProcurementDocumentAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProcurementWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_sign_in_before_viewing_records(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('documents.index'))->assertRedirect(route('login'));
    }

    public function test_active_user_can_sign_in_and_inactive_user_cannot(): void
    {
        $activeUser = $this->createUser('receiving');
        $this->post(route('login.store'), [
            'email' => $activeUser->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        auth()->logout();
        $inactiveUser = $this->createUser('receiving', ['is_active' => false]);
        $this->post(route('login.store'), [
            'email' => $inactiveUser->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');
    }

    public function test_document_submission_is_saved_with_private_attachment_and_history(): void
    {
        Storage::fake('local');
        $submitter = $this->createUser('end_user', ['office' => 'Finance Office']);
        $this->assertTrue($submitter->is_active);

        $this->actingAs($submitter);
        $this->assertAuthenticatedAs($submitter);

        $response = $this->post(route('documents.store'), [
            'reference_number' => 'PR-2026-001',
            'title' => 'Office equipment',
            'department' => 'Finance Office',
            'document_type' => 'Purchase Request',
            'submission_notes' => 'Initial PR submission.',
            'attachments' => [
                UploadedFile::fake()->createWithContent('purchase-request.pdf', '%PDF-1.4 document body'),
            ],
        ]);
        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('documents.show', 1));

        $document = ProcurementDocument::query()->where('reference_number', 'PR-2026-001')->firstOrFail();
        $response->assertRedirect(route('documents.show', $document));

        $this->assertSame('submitted', $document->status);
        $this->assertNull($document->tracking_number);
        $this->assertDatabaseHas('procurement_document_events', [
            'procurement_document_id' => $document->id,
            'action' => 'submitted',
            'to_status' => 'submitted',
        ]);
        $attachment = $document->attachments()->firstOrFail();
        Storage::disk('local')->assertExists($attachment->path);
        $this->assertSame('submission', $attachment->category);
    }

    public function test_receiving_role_registers_tracking_number_and_restricted_role_is_forbidden(): void
    {
        $document = $this->createSubmission();

        $this->actingAs($this->createUser('bac_twg'))
            ->post(route('documents.workflow.update', [$document, 'receive']))
            ->assertForbidden();

        $this->actingAs($this->createUser('receiving'))
            ->post(route('documents.workflow.update', [$document, 'receive']), ['notes' => 'Received at the procurement counter.'])
            ->assertRedirect(route('documents.show', $document));

        $document->refresh();
        $this->assertSame('received', $document->status);
        $this->assertSame(sprintf('PDTMS-%s-%06d', now()->format('Y'), $document->id), $document->tracking_number);
        $this->assertNotNull($document->received_at);
    }

    public function test_correction_return_can_be_resubmitted_by_its_originating_user(): void
    {
        $document = $this->createSubmission();
        $submitter = User::query()->findOrFail($document->submitted_by);

        $this->actingAs($this->createUser('receiving'))
            ->post(route('documents.workflow.update', [$document, 'receive']))
            ->assertRedirect();
        $trackingNumber = $document->fresh()->tracking_number;

        $this->actingAs($this->createUser('procurement'))
            ->post(route('documents.workflow.update', [$document, 'verify']), [
                'verification_status' => 'for_correction',
                'notes' => 'Please attach the signed specifications.',
            ])
            ->assertRedirect();
        $this->assertSame('for_correction', $document->fresh()->status);

        $this->actingAs($submitter)
            ->put(route('documents.resubmit', $document), [
                'reference_number' => 'PR-2026-010',
                'title' => 'Revised office equipment request',
                'department' => 'Records Office',
                'document_type' => 'Purchase Request',
            ])
            ->assertRedirect(route('documents.show', $document));

        $document->refresh();
        $this->assertSame('submitted', $document->status);
        $this->assertSame($trackingNumber, $document->tracking_number);
        $this->assertSame('Revised office equipment request', $document->title);
    }

    public function test_document_can_complete_every_workflow_stage_and_be_archived(): void
    {
        $document = $this->createSubmission();

        $this->actingAs($this->createUser('receiving'))
            ->post(route('documents.workflow.update', [$document, 'receive']))
            ->assertRedirect();
        $this->actingAs($this->createUser('receiving'))
            ->post(route('documents.workflow.update', [$document, 'verify']), [
                'verification_status' => 'complete',
                'notes' => 'All initial requirements are present.',
            ])
            ->assertRedirect();
        $this->actingAs($this->createUser('procurement'))
            ->post(route('documents.workflow.update', [$document, 'route']), [
                'routed_to' => 'Procurement Unit',
                'notes' => 'Routed for procurement action.',
            ])
            ->assertRedirect();
        $this->actingAs($this->createUser('procurement'))
            ->post(route('documents.workflow.update', [$document, 'process']), [
                'procurement_method' => 'Competitive Bidding',
                'notes' => 'Processing under the applicable procurement procedure.',
            ])
            ->assertRedirect();
        $this->actingAs($this->createUser('bac_twg'))
            ->post(route('documents.workflow.update', [$document, 'evaluate']), [
                'evaluation_findings' => 'The bid documents meet the requirements.',
                'evaluation_recommendation' => 'Recommend award to the responsive bidder.',
            ])
            ->assertRedirect();
        $this->actingAs($this->createUser('approver'))
            ->post(route('documents.workflow.update', [$document, 'award']), [
                'award_decision' => 'approved',
                'award_reference' => 'BAC-RES-2026-01',
                'awarded_at' => today()->toDateString(),
                'notes' => 'Award approved.',
            ])
            ->assertRedirect();
        $this->actingAs($this->createUser('procurement'))
            ->post(route('documents.workflow.update', [$document, 'contract']), [
                'contract_type' => 'purchase_order',
                'contract_reference' => 'PO-2026-001',
                'contract_date' => today()->toDateString(),
                'contract_released_at' => today()->toDateString(),
            ])
            ->assertRedirect();
        $this->actingAs($this->createUser('supply_records'))
            ->post(route('documents.workflow.update', [$document, 'delivery']), [
                'delivery_status' => 'accepted',
                'delivered_at' => today()->toDateString(),
                'inspected_at' => today()->toDateString(),
                'notes' => 'Delivery inspected and accepted.',
            ])
            ->assertRedirect();
        $this->actingAs($this->createUser('supply_records'))
            ->post(route('documents.workflow.update', [$document, 'complete']), [
                'completion_confirmed' => '1',
                'notes' => 'All required documents are complete.',
            ])
            ->assertRedirect();
        $this->actingAs($this->createUser('supply_records'))
            ->post(route('documents.workflow.update', [$document, 'archive']), [
                'archive_reference' => 'ARCH-2026-001',
                'notes' => 'Filed in the 2026 procurement archive.',
            ])
            ->assertRedirect();

        $document->refresh();
        $this->assertSame('archived', $document->status);
        $this->assertSame('PDTMS-'.now()->format('Y').'-'.str_pad((string) $document->id, 6, '0', STR_PAD_LEFT), $document->tracking_number);
        $this->assertSame('Competitive Bidding', $document->procurement_method);
        $this->assertSame('PO-2026-001', $document->contract_reference);
        $this->assertSame('ARCH-2026-001', $document->archive_reference);
        $this->assertNotNull($document->completed_at);
        $this->assertNotNull($document->archived_at);
        $this->assertDatabaseCount('procurement_document_events', 11);
    }

    public function test_end_user_cannot_view_another_offices_document(): void
    {
        $document = $this->createSubmission();

        $this->actingAs($this->createUser('end_user'))
            ->get(route('documents.show', $document))
            ->assertForbidden();
    }

    public function test_submitter_can_view_their_record_and_activity_timeline(): void
    {
        $document = $this->createSubmission();
        $submitter = User::query()->findOrFail($document->submitted_by);

        $this->actingAs($submitter)
            ->get(route('documents.show', $document))
            ->assertOk()
            ->assertSee($document->title)
            ->assertSee('Workflow progress')
            ->assertSee('Activity history')
            ->assertSee('Submitted');
    }

    public function test_end_user_document_list_contains_only_their_own_records(): void
    {
        $ownDocument = $this->createSubmission();
        $otherDocument = $this->createSubmission();
        $owner = User::query()->findOrFail($ownDocument->submitted_by);

        $this->actingAs($owner)
            ->get(route('documents.index'))
            ->assertOk()
            ->assertSee($ownDocument->reference_number)
            ->assertDontSee($otherDocument->reference_number);
    }

    public function test_workflow_cannot_skip_a_required_step(): void
    {
        $document = $this->createSubmission();

        $this->actingAs($this->createUser('procurement'))
            ->post(route('documents.workflow.update', [$document, 'route']), [
                'routed_to' => 'Procurement Unit',
                'notes' => 'Attempting to skip receipt and verification.',
            ])
            ->assertSessionHasErrors('workflow');

        $this->assertSame('submitted', $document->fresh()->status);
        $this->assertDatabaseCount('procurement_document_events', 1);
    }

    public function test_another_end_user_cannot_download_a_private_attachment(): void
    {
        Storage::fake('local');
        $document = $this->createSubmission();
        $file = UploadedFile::fake()->createWithContent('confidential.pdf', '%PDF-1.4 confidential');
        $path = $file->store("procurement-documents/{$document->id}", 'local');
        Storage::disk('local')->assertExists($path);

        $attachment = ProcurementDocumentAttachment::query()->create([
            'procurement_document_id' => $document->id,
            'uploaded_by' => $document->submitted_by,
            'category' => 'submission',
            'disk' => 'local',
            'path' => $path,
            'original_name' => 'confidential.pdf',
            'mime_type' => 'application/pdf',
            'size' => $file->getSize(),
        ]);

        $this->actingAs($this->createUser('end_user'))
            ->get(route('documents.attachments.download', [$document, $attachment]))
            ->assertForbidden();
    }

    private function createSubmission(): ProcurementDocument
    {
        $submitter = $this->createUser('end_user');

        $response = $this->actingAs($submitter)->post(route('documents.store'), [
            'reference_number' => 'PR-2026-'.fake()->unique()->numerify('###'),
            'title' => 'Office equipment',
            'department' => 'Finance Office',
            'document_type' => 'Purchase Request',
        ]);
        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        return ProcurementDocument::query()->latest('id')->firstOrFail();
    }

    /**
     * @param array<string, mixed> $attributes
     */
    private function createUser(string $role, array $attributes = []): User
    {
        return User::factory()->create([
            'role' => $role,
            ...$attributes,
        ]);
    }
}
