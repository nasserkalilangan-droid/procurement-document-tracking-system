<?php

namespace Tests\Feature;

use App\Models\ProcurementDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_displays_empty_state_without_documents(): void
    {
        $this->signInAsAdministrator();

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Total documents')
            ->assertSee('Your document list is ready')
            ->assertSee('No status data yet');
    }

    public function test_dashboard_calculates_live_document_metrics(): void
    {
        $this->signInAsAdministrator();

        $this->createDocument([
            'reference_number' => 'PROC-2026-001',
            'title' => 'Office supplies request',
            'status' => 'received',
        ]);
        $this->createDocument([
            'reference_number' => 'PROC-2026-002',
            'title' => 'Equipment purchase',
            'status' => 'completed',
        ]);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('totalDocuments', 2)
            ->assertViewHas('awaitingReview', 1)
            ->assertViewHas('completedDocuments', 1)
            ->assertSee('PROC-2026-001')
            ->assertSee('PROC-2026-002');
    }

    public function test_search_filters_the_recent_document_list(): void
    {
        $this->signInAsAdministrator();

        $this->createDocument([
            'reference_number' => 'PROC-2026-003',
            'title' => 'Furniture request',
            'status' => 'submitted',
        ]);
        $this->createDocument([
            'reference_number' => 'PROC-2026-004',
            'title' => 'Network equipment',
            'status' => 'submitted',
        ]);

        $this->get(route('dashboard', ['q' => 'PROC-2026-003']))
            ->assertOk()
            ->assertSee('PROC-2026-003')
            ->assertDontSee('PROC-2026-004');
    }

    private function createDocument(array $attributes): ProcurementDocument
    {
        return ProcurementDocument::query()->create([
            'reference_number' => 'PROC-2026-000',
            'title' => 'Test procurement request',
            'department' => 'General Services',
            'document_type' => 'Purchase Request',
            'status' => 'submitted',
            'submitted_at' => now(),
            ...$attributes,
        ]);
    }

    private function signInAsAdministrator(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'administrator']));
    }
}
