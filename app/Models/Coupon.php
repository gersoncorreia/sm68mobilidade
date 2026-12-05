<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'discount_type',
        'discount_value',
        'max_discount_cents',
        'valid_until',
        'usage_limit',
        'times_used',
        'is_active',
    ];

    protected $casts = [
        'discount_value' => 'integer',
        'max_discount_cents' => 'integer',
        'valid_until' => 'datetime',
        'usage_limit' => 'integer',
        'times_used' => 'integer',
        'is_active' => 'boolean',
    ];
}
