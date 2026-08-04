<?php

namespace App\Services;

use App\Models\{ Report, ReportChecklistItem, ReportContact };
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

        $report->update([
            'status' => 'in_progress'
        ]);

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

        if ($report->status === 'cancelled') {
            throw new \Exception('Cannot generate a cancelled report.');
        }

        $report->update([
            'status' => 'in_progress',
            'workflow_step' => 'report_locked',
        ]);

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
     * Update Signature Requirements (if any of one mark can_sign = true)
     * @param int $reportId
     * @return \App\Models\ReportContact
     */
    public function updateSignatureRequirements(int $reportId): Report
    {
        $report = Report::findOrFail($reportId);

        if ($report->user_id !== Auth::id()) {
            throw new AuthorizationException('Unauthorized access.');
        }

        $hasSigners = ReportContact::where('report_id', $reportId)
            ->where('can_sign', true)
            ->exists();

        $report->update([
            'signature_status' => $hasSigners
                ? 'pending'
                : 'not_required',
        ]);

        return $report;
    }

    // Todo: Use when email for signature send to contact
    // Add Parameter and return type here
    public function markSignatureRequested(int $contactId): ReportContactResource
    {
        $contact = $this->reportContactRepository->findById($contactId);

        if (!$contact->can_sign) {
            throw new \Exception('This contact is not required to sign.');
        }

        $contact->update([
            'signature_status' => 'pending',
            'signature_requested_at' => now(),
        ]);

        return new ReportContactResource($contact);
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

