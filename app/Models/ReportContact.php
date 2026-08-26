<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReportContact extends Model
{
    protected $fillable = [
        'report_id',
        'contact_type',
        'name',
        'email',
        'phone',
        'can_view',
        'can_sign',
        'can_deliver',
        'signature_path',
        'signature_status',
        'signature_token',
        'signature_data',
        'signed_at',
        'signed_by_ip',
        'signed_hash',
        'signature_requested_at',
        'signature_token_expires_at',
        'email_sent_at',
        'sms_sent_at'
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected $casts = [
        'uuid' => 'string',
        'can_view' => 'boolean',
        'can_sign' => 'boolean',
        'signed_at' => 'datetime',
        'signature_token_expires_at' => 'datetime',
    ];

    /**
     * The "booted" method of the model.
     *
     * @return void
     */
    protected static function booted()
    {
        static::creating(function ($contact) {
            if (empty($contact->uuid)) {
                $contact->uuid = (string) \Str::uuid();
            }
        });
    }

    /**
     * Contact belongs to report
     */
    public function report()
    {
        return $this->belongsTo(Report::class);
    }
}
