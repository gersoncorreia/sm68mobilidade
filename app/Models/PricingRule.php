<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PricingRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'city',
        'category',
        'name',
        'description',
        'icon_type',
        'propulsion_type',
        'requires_female_driver',
        'base_fare_cents',
        'per_km_cents',
        'per_minute_cents',
        'min_fare_cents',
        'min_distance_km',
        'platform_fee_percent',
        'is_active',
    ];

    protected $casts = [
        'base_fare_cents' => 'integer',
        'per_km_cents' => 'integer',
        'per_minute_cents' => 'integer',
        'min_fare_cents' => 'integer',
        'min_distance_km' => 'float',
        'platform_fee_percent' => 'float',
        'requires_female_driver' => 'boolean',
        'is_active' => 'boolean',
    ];
}
