<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Driver extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'gender',
        'cnh_number',
        'cnh_photo_path',
        'crlv_number',
        'crlv_photo_path',
        'vehicle_model',
        'vehicle_plate',
        'vehicle_color',
        'vehicle_year',
        'category',
        'propulsion_type',
        'is_approved',
        'is_online',
        'current_lat',
        'current_lng',
        'rating_avg',
        'total_rides_count',
        'wallet_balance_cents',
    ];

    protected $casts = [
        'is_approved' => 'boolean',
        'is_online' => 'boolean',
        'current_lat' => 'float',
        'current_lng' => 'float',
        'rating_avg' => 'float',
        'wallet_balance_cents' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function rides()
    {
        return $this->hasMany(Ride::class);
    }

    public function transactions()
    {
        return $this->hasMany(WalletTransaction::class);
    }
}
