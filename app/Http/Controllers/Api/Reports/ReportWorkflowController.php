<?php

namespace App\Http\Controllers\Api\Reports;

use App\Http\Controllers\Controller;
use App\Requests\{ UpdateReportChecklistRequest, SaveReportSignatureRequest };
use App\Traits\ApiJsonResponse;
use App\Traits\Loggable;
use App\Services\Contracts\ReportWorkflowService as ReportWorkflowServiceContract;
use Illuminate\Http\JsonResponse;

class ReportWorkflowController extends Controller
{
    use Loggable, ApiJsonResponse;

    protected ReportWorkflowServiceContract $reportWorkflowService;

    /**
     * Inject ReportWorkflowServiceContract.
     */
    public function __construct(ReportWorkflowServiceContract $reportWorkflowService)
    {
        $this->reportWorkflowService = $reportWorkflowService;
    }

    /**
     * Update report checklist item.
     */
    public function updateCheckList(UpdateReportChecklistRequest $request): JsonResponse
    {
        try {
            $data = $this->reportWorkflowService->updateReportChecklist($request->validated());
            return $this->successResponse(__('validationMessages.resource_updated_successfully'), $data);
        } catch (\Exception $e) {
            $this->logException($e, __('validationMessages.resource_update_failed', ['resource' => 'Checklist']));
            return $this->errorResponse(__('validationMessages.something_went_wrong'), [
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Generate and lock/non-editable report.
     * @param int $id
     */
    public function generateReport(int $id): JsonResponse
    {
        try {
            $data = $this->reportWorkflowService->generateReport($id);
            return $this->successResponse(__('validationMessages.report.report_generation_queued'), $data);
        } catch (\Exception $e) {
            $this->logException($e, __('validationMessages.report.report_generated_failure'));
            return $this->errorResponse(__('validationMessages.something_went_wrong'), [
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Check report status for report (Todo: Temp for polling need implement realtime).
     * @param int $id
     */
    public function checkReportStatus(int $id): JsonResponse
    {
        try {
            $data = $this->reportWorkflowService->checkReportStatus($id);
            return $this->successResponse(__('validationMessages.report.report_status_success'), $data);
        } catch (\Exception $e) {
            $this->logException($e, __('validationMessages.report.report_status_failure'));
            return $this->errorResponse(__('validationMessages.something_went_wrong'), [
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Save Contact Signature for Report.
     * 
     * @param string $token
     * @return JsonResponse
     * 
     */
    public function saveReportSignature(SaveReportSignatureRequest $request, string $token): JsonResponse
    {
        try {
            $data = $this->reportWorkflowService->saveReportSignature(
                $token,
                $request->validated(),
                $request->ip()
            );
            return $this->successResponse(__('validationMessages.action_done_success'), $data);
        } catch (\Exception $e) {
            $this->logException($e, __('validationMessages.action_failed'));
            return $this->errorResponse(__('validationMessages.something_went_wrong'), [
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Send report for Signature and Deliverable Contacts.
     * 
     * @param string $id
     * @return JsonResponse
     * 
     */
    public function sendReport(string $id): JsonResponse
    {
        try {
            $data = $this->reportWorkflowService->sendReport($id);
            return $this->successResponse(__('validationMessages.action_done_success'), $data);
        } catch (\Exception $e) {
            $this->logException($e, __('validationMessages.action_failed'));
            return $this->errorResponse(__('validationMessages.something_went_wrong'), [
                'error' => $e->getMessage(),
            ], 500);
        }
    }

}
