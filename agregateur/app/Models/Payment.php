<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'transaction_id',
        'user_id',
        'user_email',
        'user_name',
        'amount',
        'currency',
        'status',
        'description',
    ];

    public function webhookLogs()
    {
        return $this->hasMany(WebhookLog::class);
    }
}