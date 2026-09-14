<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailDelivery extends Model
{
    protected $fillable = [
        'report_contact_id',
        'recipient',
        'purpose',
        'mailable_class',
        'status',
        'attempts',
        'provider',
        'sent_at',
        'last_error',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }
}
