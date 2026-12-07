<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CommercialAd;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $audience = strtolower(trim((string) $request->query('audience', '')));

        $query = CommercialAd::query()->where('is_active', true);

        if (in_array($audience, ['passenger', 'driver'], true)) {
            $query->whereIn('audience', ['all', $audience]);
        }

        $ads = $query
            ->orderByDesc('id')
            ->get()
            ->map(function (CommercialAd $ad): array {
                return [
                    'id' => $ad->id,
                    'partner_name' => $ad->partner_name,
                    'badge_label' => $ad->badge_label ?: ($ad->badge_text ?: 'PARCEIRO'),
                    'title' => $ad->title,
                    'description' => $ad->description,
                    'cta_text' => $ad->cta_label ?: 'Saiba mais',
                    'target_url' => $ad->target_url ?: $ad->cta_url,
                    'accent_color_hex' => $ad->accent_color_hex ?: '#00D68F',
                    'audience' => $ad->audience ?: 'all',
                    'impressions_count' => (int) ($ad->impressions_count ?? 0),
                    'clicks_count' => (int) ($ad->clicks_count ?? 0),
                ];
            })
            ->values();

        return response()->json([
            'success' => true,
            'data' => $ads,
        ]);
    }

    public function track(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'type' => 'required|in:impression,click',
        ]);

        $ad = CommercialAd::findOrFail($id);

        if ($validated['type'] === 'impression') {
            $ad->increment('impressions_count');
        } else {
            $ad->increment('clicks_count');
        }

        $ad->refresh();

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $ad->id,
                'impressions_count' => (int) $ad->impressions_count,
                'clicks_count' => (int) $ad->clicks_count,
            ],
        ]);
    }
}
