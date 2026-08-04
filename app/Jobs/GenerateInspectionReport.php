<?php

namespace App\Jobs;

use App\Services\Contracts\GenerateReportService as GenerateReportServiceContract;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use App\Models\Report;

class GenerateInspectionReport implements ShouldQueue
{
    use Queueable, SerializesModels, InteractsWithQueue, Dispatchable;

    public $report_id;
    protected GenerateReportServiceContract $generateReportService;

    /**
     * Create a new job instance.
     */
    public function __construct($report_id)
    {
        $this->report_id = $report_id;
    }

    /**
     * Execute the job.
     */
    public function handle(GenerateReportServiceContract $generateReportService): void
    {
        $pdfName = $generateReportService->savePdfReport($this->report_id);
        Report::where('id', $this->report_id)->update([
            'pdf_path' => $pdfName,
            'locked_at' => now(),
            'generated_at' => now(),
            'status' => 'in_progress',            // Report generated but not yet finalized
            'workflow_step' => 'report_generated',
        ]);
    }
}
