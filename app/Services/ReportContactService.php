<?php

namespace App\Services;

use App\Services\Contracts\ReportContactService as ReportContactServiceContract;
use App\Services\Contracts\ReportWorkflowService as ReportWorkflowServiceContract;
use App\Repositories\Contracts\ReportContactRepository as ReportContactRepositoryContract;
use App\Resources\ReportContactResource;
use App\Models\ReportContact;

class ReportContactService implements ReportContactServiceContract
{
    protected ReportContactRepositoryContract $reportContactRepository;
    protected ReportWorkflowServiceContract $reportWorkflowService;

    public function __construct(
        ReportContactRepositoryContract $reportContactRepository,
        ReportWorkflowServiceContract $reportWorkflowService
    ) {
        $this->reportContactRepository = $reportContactRepository;
        $this->reportWorkflowService = $reportWorkflowService;
    }

    /**
     * List of report contacts.
     * @param int $reportId
     */
    public function list(int $reportId)
    {
        return ReportContactResource::collection(
            $this->reportContactRepository->list($reportId)
        );
    }

    /**
     * create report contact.
     * @param array $data
     */
    public function create(array $data)
    {
        $contact = $this->reportContactRepository->create($data);

        $this->reportWorkflowService->updateSignatureRequirements(
            $contact->report_id
        );

        return new ReportContactResource($contact);
    }

    /**
     * Update report contact.
     * @param array $data
     */
    public function update(int $id, array $data)
    {
        $contact = $this->reportContactRepository->findById($id);

        if (!$contact) {
            throw new \Exception('Report contact not found.');
        }

        $contact = $this->reportContactRepository->update($id, $data);

        $this->reportWorkflowService->updateSignatureRequirements(
            $contact->report_id
        );

        return new ReportContactResource($contact);
    }

    /**
     * Show report contact.
     * @param int $uuid
     */
    public function showContact(string $uuid): ReportContactResource
    {
        $contact = ReportContact::with(['report'])
            ->where('uuid', $uuid)
            ->first();

        return new ReportContactResource($contact);

    }

    /**
     * Get report contact by Token.
     * @param string $token
     */
    public function getBySignatureToken(string $token): ReportContactResource
    {
        $contact = ReportContact::with('report')
        ->where('signature_token', $token)
        ->first();

        if (!$contact) {
            throw new \Exception('Invalid signature link.');
        }

        if ($contact->signature_status === 'signed') {
            throw new \Exception('This report has already been signed.');
        }

        if (
            !$contact->signature_token_expires_at ||
            now()->greaterThan($contact->signature_token_expires_at)
        ) {
            throw new \Exception('Signature link has expired.');
        }

        if (!$contact->can_sign || $contact->signature_status === 'declined') {
            throw new \Exception('This contact is not eligible to sign.');
        }

        return new ReportContactResource($contact);
    }

    /**
     * Delete report contact.
     * @param int $id
     */
    public function delete(int $id): void
    {
        $contact = $this->reportContactRepository->findById($id);

        if (!$contact) {
            throw new \Exception('Report contact not found.');
        }

        $this->reportContactRepository->delete($id);

        $this->reportWorkflowService->updateSignatureRequirements(
            $id
        );
    }
}
