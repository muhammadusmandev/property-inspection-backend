<?php

namespace App\Services;

use App\Models\EmailDelivery;
use App\Models\Report;
use App\Models\ReportContact;

class EmailDeliveryService
{
    public function updateReportDeliveryStatus(int $contactId): void
    {
        $contact = ReportContact::find($contactId);

        if (!$contact) {
            return;
        }

        $report = Report::find($contact->report_id);

        if (!$report) {
            return;
        }

        $deliveries = EmailDelivery::where('purpose', 'report_delivery')
            ->whereIn(
                'report_contact_id',
                ReportContact::where('report_id', $report->id)
                    ->where('can_deliver', true)
                    ->select('id')
            )
            ->get();

        if ($deliveries->isEmpty()) {
            return;
        }

        $total = $deliveries->count();

        $sent = $deliveries->where('status', 'sent')->count();

        $failed = $deliveries->where('status', 'failed')->count();

        if ($sent === $total) {
            $status = 'sent';
        } elseif ($failed === $total) {
            $status = 'failed';
        } elseif ($sent > 0 || $failed > 0) {
            $status = 'partially_sent';
        } else {
            $status = 'not_sent';
        }

        $report->update([
            'delivery_status' => $status,
            'sent_at' => $sent > 0
                ? $deliveries->where('status', 'sent')
                    ->max('sent_at')
                : null,
        ]);
    }
}