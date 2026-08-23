<?php

namespace App\Services\Contracts;

use App\Models\Report;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

interface ReportWorkflowService
{
    public function updateReportChecklist(array $data);
    public function generateReport(int $id): Report;
    public function checkReportStatus(int $id): array;
    public function saveReportSignature(string $token, array $data, ?string $ip = null): Report;
    public function sendReport(int $id): Report;
}
