<?php

namespace App\Models;

use App\Support\AuditedModel;

class Setting extends AuditedModel
{
    /** @var array<string, mixed> */
    private static array $requestCache = [];

    protected static function booted(): void
    {
        static::saved(function (self $setting): void {
            unset(self::$requestCache[$setting->key]);
        });
        static::deleted(function (self $setting): void {
            unset(self::$requestCache[$setting->key]);
        });
    }

    protected function casts(): array
    {
        return ['value' => 'json'];
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, self::$requestCache)) {
            return self::$requestCache[$key] !== null ? self::$requestCache[$key] : $default;
        }

        $setting = static::where('key', $key)->first();
        self::$requestCache[$key] = $setting?->value;

        return $setting !== null ? $setting->value : $default;
    }

    public static function putValue(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        self::$requestCache[$key] = $value;
    }
}
