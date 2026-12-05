<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ride extends Model
{
    use HasFactory;

    protected $fillable = [
        'passenger_id',
        'driver_id',
        'category',
        'origin_address',
        'origin_lat',
        'origin_lng',
        'destination_address',
        'destination_lat',
        'destination_lng',
        'distance_meters',
        'estimated_duration_seconds',
        'fare_cents',
        'driver_earnings_cents',
        'platform_fee_cents',
        'payment_method',
        'payment_status',
        'asaas_payment_id',
        'pix_copy_paste',
        'pix_qr_code_base64',
        'status',
        'cancelled_by',
        'cancellation_reason',
        'requested_at',
        'accepted_at',
        'started_at',
        'completed_at',
        'paid_at',
    ];

    protected $casts = [
        'origin_lat' => 'float',
        'origin_lng' => 'float',
        'destination_lat' => 'float',
        'destination_lng' => 'float',
        'fare_cents' => 'integer',
        'driver_earnings_cents' => 'integer',
        'platform_fee_cents' => 'integer',
        'requested_at' => 'datetime',
        'accepted_at' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function passenger()
    {
        return $this->belongsTo(User::class, 'passenger_id');
    }

    public function driver()
    {
        return $this->belongsTo(Driver::class, 'driver_id');
    }

    public function messages()
    {
        return $this->hasMany(RideMessage::class);
    }
}
