<?php

namespace App\Services;

use App\Models\{ Report, ReportChecklistItem, ReportContact };
use App\Services\Contracts\ReportWorkflowService as ReportWorkflowServiceContract;
use App\Jobs\{ GenerateInspectionReport, GenerateFinalSignedReport };
use App\Mail\{ ReportDeliveryEmail, SignatureRequestEmail};
use App\Services\EmailService;
use Illuminate\Auth\Access\AuthorizationException;
use Storage;
use Auth;
use Mail;
use Str;
use DB;
use Log;

class ReportWorkflowService implements ReportWorkflowServiceContract
{
    public function __construct(
        protected EmailService $emailService
    ) {}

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
     * Send signature request email to a contact.
     *
     * @param Report $report
     * @param ReportContact $contact
     * @return void
     */
    private function sendSignatureRequestEmail(Report $report, ReportContact $contact): void {

        if (!$contact->can_sign) {
            throw new \Exception('This contact is not required to sign.');
        }

        if (empty($contact->email)) {
            throw new \Exception("Email is required for {$contact->name}.");
        }

        // Generate signature token if it does not exist.
        $token = $contact->signature_token ?: Str::random(64);

        $contact->update([
            'signature_token' => $token,
        ]);

        // Reuse existing signature request logic.
        $this->markSignatureRequested($contact);

        // Queue signature request email.
        $this->emailService->send(
            $contact->email,
            new SignatureRequestEmail($report, $contact),
            'signature_request',
            $contact->id
        );
    }

    /**
     * Send report PDF to a delivery contact.
     *
     * @param Report $report
     * @param ReportContact $contact
     * @return void
     */
    private function sendReportDeliveryEmail(Report $report, ReportContact $contact): void {

        if (!$contact->can_deliver) {
            throw new \Exception('This contact is not eligible for report delivery.');
        }

        if (empty($contact->email)) {
            throw new \Exception("Email is required for {$contact->name}.");
        }

        if (
            empty($report->pdf_path) ||
            !Storage::disk('public')->exists($report->pdf_path)
        ) {
            throw new \Exception('Generated PDF report not found.');
        }

        $this->emailService->send(
            $contact->email,
            new ReportDeliveryEmail($report, $contact),
            'report_delivery',
            $contact->id
        );
    }

    /**
     * Save report signature for different roles
     * @param string $token
     * @param array $data
     * @param string $ip
     */
    public function saveReportSignature(string $token, array $data, ?string $ip = null): Report
    {
        $result = DB::transaction(function () use ($token, $data, $ip) {

            $contact = ReportContact::where('signature_token', $token)
                ->lockForUpdate()
                ->first();

            if (!$contact) {
                throw new \Exception('Invalid signature link.');
            }

            if (!$contact->can_sign) {
                throw new \Exception('This contact is not required to sign.');
            }

            if ($contact->signature_status === 'signed' || $contact->signed_at) {
                throw new \Exception('This report has already been signed by this contact.');
            }

            if ($contact->signature_status === 'declined') {
                throw new \Exception('This contact has declined to sign.');
            }

            if (
                !$contact->signature_token_expires_at ||
                now()->greaterThan($contact->signature_token_expires_at)
            ) {
                throw new \Exception('Signature link has expired.');
            }

            if (
                strtolower(trim($contact->name)) !== strtolower(trim($data['name'])) ||
                strtolower(trim($contact->email)) !== strtolower(trim($data['email']))
            ) {
                throw new \Exception('Name or email does not match the requested signer.');
            }

            $signature = $data['signature'];

            [$meta, $imgData] = explode(',', $signature, 2);

            $extension = str_contains($meta, 'image/jpeg') ||
                        str_contains($meta, 'image/jpg')
                ? 'jpg'
                : 'png';

            $decoded = base64_decode($imgData, true);

            if ($decoded === false) {
                throw new \Exception('Invalid signature image.');
            }

            $fileName = 'signature_' . $contact->uuid . '.' . $extension;

            $filePath = 'report_signatures/' . $fileName;

            Storage::disk('public')->put($filePath, $decoded);

            $contact->update([
                'signature_path' => $filePath,
                'signature_data' => $signature,
                'signature_status' => 'signed',
                'signed_at' => now(),
                'signed_by_ip' => $ip,
                'signed_hash' => hash('sha256', $decoded),
            ]);

            $report = Report::where('id', $contact->report_id)
                ->lockForUpdate()
                ->firstOrFail();

            $signingContacts = ReportContact::where('report_id', $report->id)
                ->where('can_sign', true)
                ->get();

            $totalSigners = $signingContacts->count();

            $signedCount = $signingContacts
                ->where('signature_status', 'signed')
                ->count();

            $shouldGenerateSignedPdf = false;

            if ($signedCount === $totalSigners && $totalSigners > 0) {

                $report->update([
                    'signature_status' => 'completed',
                ]);

                $shouldGenerateSignedPdf = true;

            } elseif ($signedCount > 0) {

                $report->update([
                    'signature_status' => 'partially_signed',
                ]);

            } else {

                $report->update([
                    'signature_status' => 'pending',
                ]);
            }

            return [
                'report_id' => $report->id,
                'should_generate_signed_pdf' => $shouldGenerateSignedPdf,
            ];
        });

        if ($result['should_generate_signed_pdf']) {
            GenerateFinalSignedReport::dispatch($result['report_id']);
        }

        return Report::findOrFail($result['report_id']);
    }

    public function sendReport(int $id): Report
    {
        $report = Report::with('contacts')->findOrFail($id);

        if ($report->user_id !== Auth::id()) {
            throw new AuthorizationException('Unauthorized access.');
        }

        if ($report->workflow_step !== 'report_generated') {
            throw new \Exception('Report must be generated before sending.');
        }

        if ($report->status === 'cancelled') {
            throw new \Exception('Cancelled reports cannot be sent.');
        }

        $contacts = $report->contacts;

        $deliveryContacts = $contacts->where('can_deliver', true);
        $signingContacts = $contacts->where('can_sign', true);

        if ($deliveryContacts->isEmpty() && $signingContacts->isEmpty()) {
            throw new \Exception('Please select at least one delivery recipient or signer.');
        }

        foreach ($deliveryContacts->merge($signingContacts)->unique('id') as $contact) {
            if (empty($contact->email)) {
                throw new \Exception("Email is required for {$contact->name}.");
            }
        }

        if ($deliveryContacts->isNotEmpty()) {
            if (
                empty($report->pdf_path) ||
                !Storage::disk('public')->exists($report->pdf_path)
            ) {
                throw new \Exception('Generated PDF report not found.');
            }
        }

        $deliveryQueued = 0;
        $deliveryFailed = 0;
        $signatureQueued = 0;
        $signatureFailed = 0;

        // Send PDF report to delivery recipients
        foreach ($deliveryContacts as $contact) {
            try {
                $this->sendReportDeliveryEmail($report, $contact);
                $deliveryQueued++;

            } catch (\Throwable $e) {
                report($e);

                Log::error('Unable to queue report delivery email.', [
                    'report_id' => $report->id,
                    'contact_id' => $contact->id,
                    'error' => $e->getMessage(),
                ]);

                $deliveryFailed++;
            }
        }

        // Send individual signature requests
        foreach ($signingContacts as $contact) {
            try {
                $this->sendSignatureRequestEmail($report, $contact);
                $signatureQueued++;

            } catch (\Throwable $e) {
                report($e);

                Log::error('Unable to queue signature request email.', [
                    'report_id' => $report->id,
                    'contact_id' => $contact->id,
                    'error' => $e->getMessage(),
                ]);

                $signatureFailed++;
            }
        }

        // Update report-level delivery status
        $hasSigners = $signingContacts->isNotEmpty();

        $report->update([
            'status' => $hasSigners
                ? 'waiting_for_signature'
                : 'in_progress',

            'workflow_step' => $hasSigners
                ? 'signature_pending'
                : 'report_generated',

            'signature_status' => $hasSigners
                ? 'pending'
                : 'not_required',

            'delivery_status' => 'not_sent',

            'sent_at' => null,
            'completed_at' => null,
        ]);

        if ($deliveryFailed > 0 || $signatureFailed > 0) {
            throw new \Exception(
                "Email queueing completed with errors. " .
                "Report emails: {$deliveryQueued} queued, {$deliveryFailed} failed. " .
                "Signature emails: {$signatureQueued} queued, {$signatureFailed} failed."
            );
        }

        return $report->fresh();
    }
}

