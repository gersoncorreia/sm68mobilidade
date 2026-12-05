<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CommercialAd extends Model
{
    use HasFactory;

    protected $fillable = [
        'partner_name',
        'title',
        'description',
        'cta_label',
        'cta_url',
        'badge_text',
        'image_url',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
