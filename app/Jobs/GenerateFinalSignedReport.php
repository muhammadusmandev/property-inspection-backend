<?php

namespace App\Jobs;

use App\Models\Report;
use App\Models\ReportContact;
use App\Services\GenerateReportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class GenerateFinalSignedReport implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $uniqueFor = 3600;

    public int $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct(public int $reportId)
    {
        //
    }

    public function uniqueId(): string
    {
        return 'final-signed-report-' . $this->reportId;
    }

    /**
     * Execute the job.
     */
    public function handle(GenerateReportService $generateReportService): void
    {
        $report = Report::with('contacts')->findOrFail($this->reportId);

        if ($report->status === 'cancelled') { return; }

        // Only required signers are considered.
        $signingContacts = $report->contacts->where('can_sign', true);

        if ($signingContacts->isEmpty()) { return; }

        // Every required contact must have signed.
        $allSigned = $signingContacts->every(function ($contact) {
            return $contact->signature_status === 'signed'
                && $contact->signed_at !== null
                && !empty($contact->signature_path)
                && Storage::disk('public')->exists($contact->signature_path);
        });

        if (!$allSigned) { return; }

        // Generate final signed PDF.
        $signedPdfPath = $generateReportService->saveSignedPdfReport($this->reportId);

        if (!Storage::disk('public')->exists($signedPdfPath)) {
            throw new \Exception('Final signed PDF was not saved successfully.');
        }

        // Complete report only after PDF generation succeeds.
        DB::transaction(function () use ($signedPdfPath) {

            $report = Report::where('id', $this->reportId)->lockForUpdate()->firstOrFail();

            if ($report->status === 'cancelled') { return; }

            // Recheck signers before finalizing.
            $signingContacts = ReportContact::where('report_id', $report->id)
                ->where('can_sign', true)
                ->lockForUpdate()
                ->get();

            $allSigned = $signingContacts->isNotEmpty()
                && $signingContacts->every(function ($contact) {
                    return $contact->signature_status === 'signed'
                        && $contact->signed_at !== null
                        && !empty($contact->signature_path)
                        && Storage::disk('public')->exists(
                            $contact->signature_path
                        );
                });

            if (!$allSigned) {
                throw new \Exception('Not all required contacts have signed the report.');
            }

            $report->update([
                'signed_pdf_path' => $signedPdfPath,
                'signed_pdf_generated_at' => now(),
                'signature_status' => 'completed',
                'status' => 'completed',
                'workflow_step' => 'completed',
                'completed_at' => now(),
            ]);
        });
    }
}
