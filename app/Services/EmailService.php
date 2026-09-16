<?php

namespace App\Services;

use App\Models\EmailDelivery;
use App\Jobs\SendEmailJob;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class EmailService
{
    /**
     * Queue an email for delivery.
     *
     * @param string $recipient
     * @param Mailable $mailable
     * @param string $purpose
     * @param int $contactId
     * @return EmailDelivery
     */
    public function send(string $recipient, Mailable $mailable, string $purpose, ?int $contactId = null): EmailDelivery {

        if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Invalid recipient email address.');
        }

        if (!class_exists($mailable::class)) {
            throw new InvalidArgumentException('Invalid mailable class.');
        }

        return DB::transaction(function () use ($recipient, $mailable, $purpose, $contactId) {
            $delivery = EmailDelivery::create([
                'report_contact_id' => $contactId,
                'recipient' => $recipient,
                'purpose' => $purpose,
                'mailable_class' => $mailable::class,
                'status' => 'pending',
            ]);

            SendEmailJob::dispatch($delivery->id, $mailable)
                ->onQueue('emails')
                ->afterCommit();

            return $delivery;
        });
    }
}