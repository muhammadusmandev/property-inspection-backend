<?php

namespace App\Services;

use App\Models\{ Report, ReportChecklistItem, ReportContact };
use App\Services\Contracts\ReportWorkflowService as ReportWorkflowServiceContract;
use App\Jobs\GenerateInspectionReport;
use Illuminate\Auth\Access\AuthorizationException;
use Storage;
use Auth;
use Mail;
use Str;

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

    /**
     * Use when email for signature send to contact
     * @param ReportContact $contact
     * @return void
    */
    public function markSignatureRequested(ReportContact $contact): void
    {
        if (!$contact->can_sign) {
            throw new \Exception('This contact is not required to sign.');
        }

        $contact->update([
            'signature_status' => 'pending',
            'signature_requested_at' => now(),
            'signature_token_expires_at' => now()->addDays(7),
        ]);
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

    public function sendReport(int $id): Report
    {
        $report = Report::findOrFail($id);

        if ($report->user_id !== Auth::id()) {
            throw new AuthorizationException('Unauthorized access.');
        }

        if ($report->workflow_step !== 'report_generated') {
            throw new \Exception('Report must be generated before sending.');
        }

        if ($report->status === 'cancelled') {
            throw new \Exception('Cancelled reports cannot be sent.');
        }

        $contacts = ReportContact::where('report_id', $id)->get();

        $deliveryContacts = $contacts->where('can_deliver', true);
        $signingContacts = $contacts->where('can_sign', true);

        if ($deliveryContacts->isEmpty() && $signingContacts->isEmpty()) {
            throw new \Exception('Please select at least one delivery recipient or signer.');
        }

        foreach ($contacts->whereIn('can_deliver', [true])->merge($signingContacts) as $contact) {
            if (empty($contact->email)) {
                throw new \Exception("Email is required for {$contact->name}.");
            }
        }

        $pdfPath = Storage::disk('public')->path($report->pdf_path);

        if (!Storage::disk('public')->exists($report->pdf_path)) {
            throw new \Exception('Generated PDF report not found.');
        }

        $deliverySuccess = 0;
        $deliveryFailed = 0;
        $signatureSuccess = 0;
        $signatureFailed = 0;

        // Send PDF report to delivery recipients
        foreach ($deliveryContacts as $contact) {
            try {
                // Mail::raw(
                //     "Hello {$contact->name},\n\nPlease find your inspection report attached.",
                //     function ($message) use ($contact, $pdfPath) {
                //         $message->to($contact->email)
                //             ->subject('Inspection Report')
                //             ->attach($pdfPath);
                //     }
                // );

                // $contact->update([
                //     'email_sent_at' => now(),
                // ]);

                $deliverySuccess++;

            } catch (\Throwable $e) {
                report($e);
                $deliveryFailed++;
            }
        }

        // Send individual signature requests
        foreach ($signingContacts as $contact) {
            try {
                // Todo: signature logic already implemented somewhere also keep it
                // at one place and separate in method
                $token = $contact->signature_token ?: Str::random(64);

                $contact->update([
                    'signature_token' => $token,
                ]);

                $signatureUrl = rtrim(config('app.frontend_url'), '/') . '/reports/sign/' . $token;

                // Mail::raw(
                //     "Hello {$contact->name},\n\nPlease review and sign your inspection report using the link below:\n\n{$signatureUrl}",
                //     function ($message) use ($contact) {
                //         $message->to($contact->email)
                //             ->subject('Inspection Report - Signature Required');
                //     }
                // );

                $this->markSignatureRequested($contact);

                $signatureSuccess++;

            } catch (\Throwable $e) {
                report($e);
                $signatureFailed++;
            }
        }

        // Update report-level delivery status
        $deliveryStatus = 'not_sent';

        if ($deliverySuccess > 0 && $deliveryFailed === 0) {
            $deliveryStatus = 'sent';
        } elseif ($deliverySuccess > 0 && $deliveryFailed > 0) {
            $deliveryStatus = 'partially_sent';
        } elseif ($deliveryFailed > 0) {
            $deliveryStatus = 'failed';
        }

        $hasSigners = $signingContacts->isNotEmpty();

        $report->update([
            'status' => $hasSigners
                ? 'waiting_for_signature'
                : ($deliverySuccess > 0 ? 'completed' : 'in_progress'),

            'workflow_step' => $hasSigners
                ? 'signature_pending'
                : ($deliverySuccess > 0 ? 'completed' : 'report_generated'),

            'signature_status' => $hasSigners
                ? 'pending'
                : 'not_required',

            'delivery_status' => $deliveryStatus,

            'sent_at' => $deliverySuccess > 0 ? now() : null,

            'completed_at' => !$hasSigners && $deliverySuccess > 0
                ? now()
                : null,
        ]);

        if ($signatureFailed > 0 || $deliveryFailed > 0) {
            throw new \Exception(
                "Sending completed with errors. Report emails: {$deliverySuccess} sent, {$deliveryFailed} failed. Signature emails: {$signatureSuccess} sent, {$signatureFailed} failed."
            );
        }

        return $report;
    }
}

