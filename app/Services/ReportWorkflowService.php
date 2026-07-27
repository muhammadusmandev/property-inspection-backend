<?php

namespace App\Services;

use App\Models\{ Report, ReportChecklistItem };
use App\Services\Contracts\ReportWorkflowService as ReportWorkflowServiceContract;
use App\Jobs\GenerateInspectionReport;
use Illuminate\Auth\Access\AuthorizationException;
use Storage;
use Auth;

class ReportWorkflowService implements ReportWorkflowServiceContract
{
    /**
     * Update report inspection checklist item.
     * @param array $data
     */
    public function updateReportChecklist(array $data)
    {
        $report = Report::find($data['report_id']);

        if (!$report) {
            throw new \Exception('Report not found.');
        }

        if ($report->user_id !== Auth::id()) {
            throw new AuthorizationException('Unauthorized access.');
        }

        ReportChecklistItem::updateOrCreate(
            [
                'report_id' => $data['report_id'],
                'inspection_checklist_id' => $data['checklist_id'],
            ],
            [
                'checked' => $data['checked'],
            ]
        );
    }

    /**
     * generate report and mark it locked/non-editable
     * @param int $id
     * @return Report $report
     */
    public function generateReport(int $id): Report
    {
        $report = Report::find($id);

        if (!$report) {
            throw new \Exception('Report not found.');
        }

        if ($report->user_id !== Auth::id()) {
            throw new AuthorizationException('Unauthorized access.');
        }

        $report->status = 'in_progress';
        $report->update();

        GenerateInspectionReport::dispatch($report->id);

        return $report;
    }

    /**
     * Check report status
     * @param int $id
     * @return array []
     */
    public function checkReportStatus(int $id): array
    {
        $report = Report::find($id);

        if (!$report) {
            throw new \Exception('Report not found.');
        }

        if ($report->user_id !== Auth::id()) {
            throw new AuthorizationException('Unauthorized access.');
        }
        
        return ['status' => $report->status];
    }

    /**
     * Save report signature for different roles
     * @param string $id
     * @param array $data
     * 
     */
    public function saveReportSignature(string $id, $data): void
    {
        $report = Report::Where('uuid', $id)->first();

        if (!$report) {
            throw new \Exception('Report not found.');
        }

        $signature = $data['signature'];
        
        [$meta, $imgData] = explode(',', $signature);

        if (str_contains($meta, 'image/png')) {
            $extension = 'png';
        } elseif (str_contains($meta, 'image/jpeg') || str_contains($meta, 'image/jpg')) {
            $extension = 'jpg';
        } else {
            $extension = 'png';
        }

        $decoded = base64_decode($imgData);

        $fileName = 'signature_' . $data['role'] . '_' . $id . '.png';

        $filePath = 'report_signatures/' . $fileName;

        Storage::disk('public')->put($filePath, $decoded);

        if($data['role'] === "landlord"){
            $report->landlord_signature = $filePath;
        } else if($data['role'] === "tenant"){
            $report->tenant_signature = $filePath;
        }

        $report->update();
    }
}

