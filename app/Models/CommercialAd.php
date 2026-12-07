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
        'badge_label',
        'target_url',
        'audience',
        'accent_color_hex',
        'image_url',
        'impressions_count',
        'clicks_count',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'impressions_count' => 'integer',
        'clicks_count' => 'integer',
    ];
}
