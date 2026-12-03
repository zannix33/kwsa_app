<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EventPayRate extends Model
{
    protected $table = 'event_pay_rates';

    protected $fillable = [
        'region_type',
        'event_pay_rate',
        'event_billing_rate',
    ];

    protected $casts = [
        'event_pay_rate' => 'decimal:2',
        'event_billing_rate' => 'decimal:2',
    ];
}
