<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{
    protected $fillable = [
        'key',
        'value',
    ];

    public static function getBool(string $key, bool $default = false): bool
    {
        try {
            $setting = static::where('key', $key)->first();
            if (!$setting || $setting->value === null) {
                return $default;
            }

            return filter_var($setting->value, FILTER_VALIDATE_BOOLEAN);
        } catch (\Throwable $e) {
            return $default;
        }
    }

    public static function setValue(string $key, string $value): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );
    }
}
