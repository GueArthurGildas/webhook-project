<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReceivedWebhook extends Model
{
    protected $fillable = [
        'event',
        'transaction_id',
        'payload',
        'signature',
        'verified',
        'processed',
        'received_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'verified' => 'boolean',
        'processed' => 'boolean',
        'received_at' => 'datetime',
    ];
}