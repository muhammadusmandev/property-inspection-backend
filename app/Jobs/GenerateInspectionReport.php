<?php

namespace App\Jobs;

use App\Models\Report;
use App\Services\Contracts\GenerateReportService as GenerateReportServiceContract;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class GenerateInspectionReport implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $report_id;
    public int $tries = 3;
    public int $backoff = 30;
    public int $uniqueFor = 3600;
    protected GenerateReportServiceContract $generateReportService;

    /**
     * Create a new job instance.
     */
    public function __construct($report_id)
    {
        $this->report_id = $report_id;
    }

    /**
     * Unique job identifier.
     */
    public function uniqueId(): string
    {
        return 'generate-inspection-report-' . $this->report_id;
    }

    /**
     * Execute the job.
     */
    public function handle(GenerateReportServiceContract $generateReportService): void
    {
        $report = Report::findOrFail($this->report_id);

        if ($report->status === 'cancelled') {
            Log::warning('Skipped PDF generation for cancelled report.', [
                'report_id' => $this->report_id,
            ]);

            return;
        }

        try {
            $pdfPath = $generateReportService->savePdfReport($this->report_id);

            if (
                !Storage::disk('public')->exists($pdfPath) ||
                Storage::disk('public')->size($pdfPath) === 0
            ) {
                throw new \Exception('Generated report PDF is missing or empty.');
            }

            DB::transaction(function () use ($pdfPath) {
                $report = Report::where('id', $this->report_id)->lockForUpdate()->firstOrFail();

                if ($report->status === 'cancelled') { return; }

                $report->update([
                    'pdf_path' => $pdfPath,
                    'locked_at' => $report->locked_at ?? now(),
                    'generated_at' => now(),
                    'status' => 'in_progress',
                    'workflow_step' => 'report_generated',
                ]);
            });

            Log::info('Inspection report PDF generated successfully.', [
                'report_id' => $this->report_id,
                'pdf_path' => $pdfPath,
            ]);

        } catch (Throwable $e) {

            Log::error('Inspection report PDF generation failed.', [
                'report_id' => $this->report_id,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Handle final job failure.
     */
    public function failed(?Throwable $exception): void
    {
        Log::critical('Inspection report PDF generation job failed.', [
            'report_id' => $this->report_id,
            'error' => $exception?->getMessage(),
        ]);
    }
}
