<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    public const PIXELS = ['meta', 'snap', 'tiktok', 'google_ads', 'google_ads_label', 'ga4', 'gsc'];

    /**
     * Pixel IDs in use: what was saved from the dashboard, otherwise what .env says.
     * A field saved empty in the dashboard switches that pixel off even if .env has a value.
     */
    public static function pixels(): array
    {
        try {
            $saved = Cache::rememberForever('settings:pixels', fn () => static::query()
                ->whereIn('key', array_map(fn ($k) => 'pixel.'.$k, self::PIXELS))
                ->pluck('value', 'key')->all());
        } catch (\Throwable $e) {
            report($e);      // e.g. table not migrated yet: the page keeps working on the .env values
            $saved = [];
        }

        $out = [];
        foreach (self::PIXELS as $k) {
            $out[$k] = array_key_exists('pixel.'.$k, $saved) ? ($saved['pixel.'.$k] ?: null) : (config('landing.pixels.'.$k) ?: null);
        }

        return $out;
    }

    public static function savePixels(array $values): void
    {
        foreach (self::PIXELS as $k) {
            static::updateOrCreate(['key' => 'pixel.'.$k], ['value' => $values[$k] ?? null]);
        }
        Cache::forget('settings:pixels');
        Cache::increment('page-version');   // landing pages are re-rendered with the new pixels at once
    }
}
