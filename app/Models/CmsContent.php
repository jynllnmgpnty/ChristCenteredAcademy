<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class CmsContent extends Model
{
    protected $fillable = ['key', 'label', 'value', 'type', 'page', 'sort_order'];

    /**
     * Get a CMS value by key, with an optional fallback.
     */
    public static function get(string $key, string $fallback = ''): string
    {
        try {
            return Cache::remember("cms.{$key}", 3600, function () use ($key, $fallback) {
                return static::where('key', $key)->value('value') ?? $fallback;
            });
        } catch (\Throwable $e) {
            return $fallback;
        }
    }

    /**
     * Get all CMS content for a page as key => value array.
     */
    public static function getPage(string $page): array
    {
        try {
            return Cache::remember("cms.page.{$page}", 3600, function () use ($page) {
                return static::where('page', $page)
                    ->orderBy('sort_order')
                    ->pluck('value', 'key')
                    ->toArray();
            });
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Clear CMS cache after save/update.
     */
    protected static function booted(): void
    {
        static::saved(function (self $item) {
            Cache::forget("cms.{$item->key}");
            Cache::forget("cms.page.{$item->page}");
        });
    }
}
