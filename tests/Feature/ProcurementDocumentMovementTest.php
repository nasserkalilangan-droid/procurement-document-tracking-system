<?php

namespace Tests\Feature;

use App\Models\ProcurementDocument;
use App\Models\ProcurementDocumentMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProcurementDocumentMovementTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_forward_a_document_and_record_remarks_without_changing_its_workflow_status(): void
    {
        $document = $this->createSubmission();
        $sender = $this->createUser('procurement', ['office' => 'Procurement Unit']);
        $recipient = $this->createUser('bac_twg', ['office' => 'BAC / TWG']);
        $remarks = 'Please review the technical specifications.';

        $this->actingAs($sender)
            ->post(route('documents.movements.store', $document), [
                'recipient_id' => $recipient->id,
                'remarks' => $remarks,
            ])
            ->assertRedirect(route('documents.show', $document))
            ->assertSessionHas('status', "Document forwarded to {$recipient->name}; awaiting receipt.");

        $movement = ProcurementDocumentMovement::query()->firstOrFail();

        $this->assertDatabaseHas('procurement_document_movements', [
            'procurement_document_id' => $document->id,
            'forwarded_by_id' => $sender->id,
            'forwarded_to_id' => $recipient->id,
            'forward_notes' => $remarks,
            'workflow_status' => 'submitted',
            'status' => 'awaiting_receipt',
        ]);
        $this->assertSame('Procurement Unit', $movement->forwarded_by_office);
        $this->assertSame('BAC / TWG', $movement->forwarded_to_office);
        $this->assertSame('submitted', $document->fresh()->status);
    }

    public function test_only_the_assigned_recipient_can_receive_a_document_movement(): void
    {
        $document = $this->createSubmission();
        $sender = $this->createUser('procurement');
        $recipient = $this->createUser('bac_twg');
        $otherStaffMember = $this->createUser('receiving');
        $movement = $this->forwardDocument($document, $sender, $recipient);

        $this->actingAs($otherStaffMember)
            ->post(route('documents.movements.receive', [$document, $movement]), [
                'remarks' => 'This account was not assigned the document.',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('procurement_document_movements', [
            'id' => $movement->id,
            'status' => 'awaiting_receipt',
            'received_by_id' => null,
        ]);

        $this->actingAs($recipient)
            ->post(route('documents.movements.receive', [$document, $movement]), [
                'remarks' => 'Documents received for evaluation.',
            ])
            ->assertRedirect(route('documents.show', $document))
            ->assertSessionHas('status', 'Document receipt recorded.');

        $this->assertDatabaseHas('procurement_document_movements', [
            'id' => $movement->id,
            'status' => 'received',
            'received_by_id' => $recipient->id,
            'receive_notes' => 'Documents received for evaluation.',
        ]);
        $this->assertNotNull($movement->fresh()->received_at);
        $this->assertSame('submitted', $document->fresh()->status);
    }

    public function test_document_cannot_be_forwarded_again_until_its_pending_movement_is_received(): void
    {
        $document = $this->createSubmission();
        $sender = $this->createUser('procurement');
        $firstRecipient = $this->createUser('bac_twg');
        $secondRecipient = $this->createUser('approver');
        $this->forwardDocument($document, $sender, $firstRecipient);

        $this->actingAs($sender)
            ->post(route('documents.movements.store', $document), [
                'recipient_id' => $secondRecipient->id,
                'remarks' => 'Forwarding before receipt.',
            ])
            ->assertSessionHasErrors('movement');

        $this->assertDatabaseCount('procurement_document_movements', 1);
    }

    public function test_forwarding_and_receiving_require_action_remarks(): void
    {
        $document = $this->createSubmission();
        $sender = $this->createUser('procurement');
        $recipient = $this->createUser('bac_twg');

        $this->actingAs($sender)
            ->post(route('documents.movements.store', $document), [
                'recipient_id' => $recipient->id,
            ])
            ->assertSessionHasErrors('remarks');

        $this->assertDatabaseCount('procurement_document_movements', 0);

        $movement = $this->forwardDocument($document, $sender, $recipient);

        $this->actingAs($recipient)
            ->post(route('documents.movements.receive', [$document, $movement]), [
                'remarks' => '',
            ])
            ->assertSessionHasErrors('remarks');

        $this->assertDatabaseHas('procurement_document_movements', [
            'id' => $movement->id,
            'status' => 'awaiting_receipt',
            'received_by_id' => null,
        ]);
    }

    public function test_end_user_cannot_forward_a_document_and_cannot_be_a_movement_recipient(): void
    {
        $document = $this->createSubmission();
        $endUser = $this->createUser('end_user');
        $staffMember = $this->createUser('receiving');

        $this->actingAs($endUser)
            ->post(route('documents.movements.store', $document), [
                'recipient_id' => $staffMember->id,
                'remarks' => 'Attempted unauthorized transfer.',
            ])
            ->assertForbidden();

        $sender = $this->createUser('procurement');
        $this->actingAs($sender)
            ->post(route('documents.movements.store', $document), [
                'recipient_id' => $endUser->id,
                'remarks' => 'Attempted transfer to an end-user account.',
            ])
            ->assertSessionHasErrors('recipient_id');

        $this->assertDatabaseCount('procurement_document_movements', 0);
    }

    public function test_recipient_can_filter_incoming_documents_and_view_escaped_movement_history(): void
    {
        $document = $this->createSubmission();
        $unrelatedDocument = $this->createSubmission();
        $sender = $this->createUser('procurement');
        $recipient = $this->createUser('bac_twg');
        $remarks = '<script>alert("unsafe")</script>';
        $this->forwardDocument($document, $sender, $recipient, $remarks);

        $this->actingAs($recipient)
            ->get(route('documents.index', ['movement' => 'awaiting_receipt']))
            ->assertOk()
            ->assertSee($document->reference_number)
            ->assertDontSee($unrelatedDocument->reference_number)
            ->assertSee('Awaiting receipt');

        $this->get(route('documents.show', $document))
            ->assertOk()
            ->assertSee('Movement history')
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee('<script>', false)
            ->assertSee('Awaiting receipt');
    }

    private function createSubmission(): ProcurementDocument
    {
        $submitter = $this->createUser('end_user');
        $referenceNumber = 'PR-2026-'.fake()->unique()->numerify('###');

        $this->actingAs($submitter)
            ->post(route('documents.store'), [
                'reference_number' => $referenceNumber,
                'title' => 'Office equipment',
                'department' => 'Finance Office',
                'document_type' => 'Purchase Request',
            ])
            ->assertRedirect();

        return ProcurementDocument::query()
            ->where('reference_number', $referenceNumber)
            ->firstOrFail();
    }

    private function forwardDocument(
        ProcurementDocument $document,
        User $sender,
        User $recipient,
        string $remarks = 'Please take action on this document.',
    ): ProcurementDocumentMovement {
        $this->actingAs($sender)
            ->post(route('documents.movements.store', $document), [
                'recipient_id' => $recipient->id,
                'remarks' => $remarks,
            ])
            ->assertRedirect(route('documents.show', $document));

        return $document->movements()->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createUser(string $role, array $attributes = []): User
    {
        return User::factory()->create([
            'role' => $role,
            ...$attributes,
        ]);
    }
}
