<?php

namespace App\Resources;

use Illuminate\Http\Request;
use App\Models\{ Report, Property, User, Branch };
use Illuminate\Http\Resources\Json\JsonResource;

class DashboardResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $userId = $this->id;

        $types = [
            'check-in' => 'Check In',
            'check-out' => 'Check Out',
            'inventory' => 'Inventory',
            'inspection' => 'Inspection',
        ];

        $statuses = [
            'draft' => 'Draft',
            'in_progress' => 'In Progress',
            'ready_to_send' => 'Ready to Send',
            'waiting_for_signature' => 'Waiting for Signature',
            'completed' => 'Completed',
        ];

        // Get all report counts grouped by type and status
        $reportCounts = Report::where('user_id', $userId)
            ->selectRaw('type, status, COUNT(*) as total')
            ->groupBy('type', 'status')
            ->get();

        // Initialize all combinations with zero
        $reportSummary = [];

        foreach ($types as $type => $typeLabel) {
            $counts = array_fill_keys(array_keys($statuses), 0);

            foreach ($reportCounts as $report) {
                if ($report->type === $type) {
                    $counts[$report->status] = (int) $report->total;
                }
            }

            $reportSummary[] = [
                'value' => $type,
                'label' => $typeLabel,
                'counts' => $counts,
            ];
        }

        return [
            'generated_reports' => Report::where('user_id', $userId)->where('status', 'completed')->count(),
            'total_properties' => Property::where('user_id', $userId)->count(),
            'total_clients' => User::where('inspector_id', $userId)->count(),
            'total_branches' => Branch::where('user_id', $userId)->count(),
            'report_summary' => [
                'statuses' => collect($statuses)->map(
                    fn ($label, $value) => [
                        'value' => $value,
                        'label' => $label,
                    ]
                )->values(),

                'types' => $reportSummary,
            ],
        ];
    }
}
