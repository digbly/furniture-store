<?php

namespace App\Support;

use Digbly\Core\Models\MediaItem;

/**
 * Resolves theme-setting images (stored as media ids) to public URLs.
 */
class ThemeMedia
{
    /** @var array<string, string|null> */
    protected static array $cache = [];

    public static function url(mixed $mediaId, ?string $fallback = null): ?string
    {
        if (! is_string($mediaId) || $mediaId === '') {
            return $fallback;
        }

        if (array_key_exists($mediaId, self::$cache)) {
            return self::$cache[$mediaId] ?? $fallback;
        }

        $media = MediaItem::query()->find($mediaId)?->getFirstMedia();
        self::$cache[$mediaId] = $media?->getUrl();

        if (self::$cache[$mediaId] !== null) {
            return self::$cache[$mediaId];
        }

        // The value may also be a plain path or URL set directly by a seeder.
        if (str_starts_with($mediaId, '/') || str_starts_with($mediaId, 'http')) {
            return $mediaId;
        }

        return $fallback;
    }

    public static function setting(string $key, ?string $fallback = null): ?string
    {
        return self::url(theme_setting($key), $fallback);
    }

    public static function asset(string $path): string
    {
        return asset('images/furniture-store/'.ltrim($path, '/'));
    }
}
