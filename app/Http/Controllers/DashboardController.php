<?php

namespace App\Http\Controllers;

use App\Models\ProcurementDocument;
use App\UserRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const STATUSES = [
        'submitted' => ['label' => 'Submitted', 'color' => 'blue'],
        'received' => ['label' => 'Received', 'color' => 'amber'],
        'verified' => ['label' => 'Verified', 'color' => 'indigo'],
        'incomplete' => ['label' => 'Incomplete', 'color' => 'red'],
        'for_correction' => ['label' => 'For correction', 'color' => 'amber'],
        'returned_to_end_user' => ['label' => 'Returned to end-user', 'color' => 'red'],
        'routed' => ['label' => 'Routed', 'color' => 'blue'],
        'processing' => ['label' => 'Processing', 'color' => 'violet'],
        'evaluation' => ['label' => 'BAC / TWG evaluation', 'color' => 'indigo'],
        'award_processing' => ['label' => 'Award processing', 'color' => 'violet'],
        'contract_processing' => ['label' => 'PO / contract', 'color' => 'amber'],
        'delivery_inspection' => ['label' => 'Delivery / inspection', 'color' => 'blue'],
        'completed' => ['label' => 'Completed', 'color' => 'green'],
        'archived' => ['label' => 'Archived', 'color' => 'slate'],
        'rejected' => ['label' => 'Rejected', 'color' => 'red'],
    ];

    public function __invoke(Request $request): View
    {
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 100);

        $visibleDocuments = ProcurementDocument::query();

        if ($request->user()->role === UserRole::EndUser->value()) {
            $visibleDocuments->where('submitted_by', $request->user()->id);
        }

        $statusCounts = (clone $visibleDocuments)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $statusBreakdown = collect(self::STATUSES)
            ->map(fn (array $status, string $key): array => [
                'key' => $key,
                ...$status,
                'count' => (int) $statusCounts->get($key, 0),
            ]);

        $monthlySubmissions = collect(range(5, 0))
            ->map(function (int $monthsAgo) use ($visibleDocuments): array {
                $month = now()->startOfMonth()->subMonths($monthsAgo);

                return [
                    'label' => $month->format('M'),
                    'count' => (clone $visibleDocuments)
                        ->whereBetween('submitted_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
                        ->count(),
                ];
            });

        $documents = (clone $visibleDocuments)
            ->when($search !== '', function (Builder $query) use ($search): void {
                $term = "%{$search}%";

                $query->where(function (Builder $query) use ($term): void {
                    $query->where('tracking_number', 'like', $term)
                        ->orWhere('reference_number', 'like', $term)
                        ->orWhere('title', 'like', $term)
                        ->orWhere('department', 'like', $term);
                });
            })
            ->latest('updated_at')
            ->limit(8)
            ->get();

        return view('dashboard', [
            'documents' => $documents,
            'search' => $search,
            'totalDocuments' => (int) $statusCounts->sum(),
            'awaitingReview' => (int) $statusCounts->get('submitted', 0)
                + (int) $statusCounts->get('received', 0)
                + (int) $statusCounts->get('incomplete', 0)
                + (int) $statusCounts->get('for_correction', 0)
                + (int) $statusCounts->get('returned_to_end_user', 0),
            'inProgress' => (int) $statusCounts->get('verified', 0)
                + (int) $statusCounts->get('routed', 0)
                + (int) $statusCounts->get('processing', 0)
                + (int) $statusCounts->get('evaluation', 0)
                + (int) $statusCounts->get('award_processing', 0)
                + (int) $statusCounts->get('contract_processing', 0)
                + (int) $statusCounts->get('delivery_inspection', 0),
            'completedDocuments' => (int) $statusCounts->get('completed', 0) + (int) $statusCounts->get('archived', 0),
            'statusBreakdown' => $statusBreakdown,
            'monthlySubmissions' => $monthlySubmissions,
            'monthlyPeak' => max(1, (int) $monthlySubmissions->max('count')),
        ]);
    }
}
