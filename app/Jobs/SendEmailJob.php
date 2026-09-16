<?php

namespace App\Jobs;

use App\Models\EmailDelivery;
use App\Models\ReportContact;
use App\Services\EmailDeliveryService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendEmailJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 0;

    public int $timeout = 120;

    public int $uniqueFor = 3600;

    public function uniqueId(): string
    {
        return 'email-delivery-' . $this->deliveryId;
    }

    /**
     * Create a new job instance.
     */
    public function __construct(public int $deliveryId, public Mailable $mailable)
    {
        //
    }

    /**
     * Retry the job for up to 3 days.
     */
    public function retryUntil(): \DateTime
    {
        return now()->addDays(3);
    }

    /**
     * Retry delays.
     */
    public function backoff(): array
    {
        return [60, 300, 900];
    }

    /**
     * Execute the queued email.
     */
    public function handle(): void
    {
        $delivery = EmailDelivery::findOrFail($this->deliveryId);

        // Do not send an already delivered email again.
        if ($delivery->status === 'sent') { return;}

        // Reserve a slot from the application's daily quota.
        if (!$this->reserveDailyQuota()) {
            $secondsUntilReset = max( 60, now()->diffInSeconds(now()->endOfDay()) + 5);

            $this->release($secondsUntilReset);

            return;
        }

        $delivery->update([
            'status' => 'sending',
            'attempts' => $delivery->attempts + 1,
        ]);

        try {
            $mailer = config('mail.default');

            Mail::mailer($mailer)->to($delivery->recipient)->send($this->mailable);

            $delivery->update([
                'status' => 'sent',
                'provider' => $mailer,
                'sent_at' => now(),
                'last_error' => null,
            ]);

            // Update report delivery status only for report delivery emails.
            if ($delivery->purpose === 'report_delivery' && $delivery->report_contact_id) {
                app(EmailDeliveryService::class)
                    ->updateReportDeliveryStatus($delivery->report_contact_id);
            }

            if ($delivery->report_contact_id) {
                ReportContact::where('id', $delivery->report_contact_id)
                    ->update([
                        'email_sent_at' => now(),
                    ]);
            }

            Log::info('Email successfully sent.', [
                'delivery_id' => $delivery->id,
                'recipient' => $delivery->recipient,
                'purpose' => $delivery->purpose,
                'provider' => $mailer,
            ]);

        } catch (Throwable $e) {

            $delivery->update([
                'status' => 'pending',
                'last_error' => $e->getMessage(),
            ]);

            Log::error('Email delivery failed. Retrying if possible.', [
                'delivery_id' => $delivery->id,
                'recipient' => $delivery->recipient,
                'purpose' => $delivery->purpose,
                'attempt' => $this->attempts(),
                'error' => $e->getMessage(),
            ]);

            // Important: rethrow so Laravel's queue system can retry the job.
            throw $e;
        }
    }

    /**
     * Reserve one daily email slot.
     *
     * Each delivery can reserve only one slot per day,
     * even when the job is retried.
     */
    private function reserveDailyQuota(): bool
    {
        $limit = (int) config('services.email.daily_limit', 180);
        $date = now()->toDateString();

        $reservationKey = "email:reservation:{$this->deliveryId}:{$date}";

        $counterKey = "email:daily_count:{$date}";

        // Already reserved for this delivery today.
        if (Cache::has($reservationKey)) { return true; }

        $secondsUntilReset = max( 60, now()->diffInSeconds(now()->endOfDay()) + 5);

        // Atomic reservation prevents duplicate reservations
        // when multiple workers process the same delivery.
        if (!Cache::add($reservationKey, true, $secondsUntilReset)) {
            return true;
        }

        Cache::add($counterKey, 0, $secondsUntilReset);

        $currentCount = Cache::increment($counterKey);

        if ($currentCount > $limit) {
            Cache::decrement($counterKey);
            Cache::forget($reservationKey);

            return false;
        }

        return true;
    }

    /**
     * Handle permanently failed jobs.
     */
    public function failed(Throwable $exception): void
    {
        $delivery = EmailDelivery::find($this->deliveryId);

        if ($delivery) {
            $delivery->update([
                'status' => 'failed',
                'last_error' => $exception->getMessage(),
            ]);

            // Update report delivery status after permanent failure.
            if ($delivery->purpose === 'report_delivery' && $delivery->report_contact_id) {
                app(EmailDeliveryService::class)
                    ->updateReportDeliveryStatus($delivery->report_contact_id);
            }
        }

        Log::critical('Email permanently failed.', [
            'delivery_id' => $this->deliveryId,
            'error' => $exception->getMessage(),
        ]);
    }
}
