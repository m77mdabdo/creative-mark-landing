<?php

namespace App\Services;

use App\Models\Lead;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Pushes leads that are not in the Google Sheet yet, oldest first, in batches.
 * A lead is marked synced only after Apps Script confirms its code, so nothing is lost if Google is down.
 */
class SheetSync
{
    public function enabled(): bool
    {
        return filled(config('landing.sheets.url')) && filled(config('landing.sheets.secret'));
    }

    /** @return int number of leads confirmed by the sheet */
    public function syncPending(int $limit = 1000): int
    {
        if (! $this->enabled()) {
            return 0;
        }

        // One sync at a time (cron + after-response jobs could overlap).
        $lock = Cache::lock('sheet-sync', 120);
        if (! $lock->get()) {
            return 0;
        }

        try {
            $done = 0;
            $batch = (int) config('landing.sheets.batch');
            while ($done < $limit) {
                $leads = Lead::with('rep')->whereNull('sheet_synced_at')->orderBy('id')->limit(min($batch, $limit - $done))->get();
                if ($leads->isEmpty()) {
                    break;
                }

                $res = Http::timeout(config('landing.sheets.timeout'))
                    ->retry(2, 1500, throw: false)
                    ->asJson()
                    ->post(config('landing.sheets.url'), [
                        'secret' => config('landing.sheets.secret'),
                        'headers' => Lead::SHEET_HEADERS,
                        'rows' => $leads->map->toSheetRow()->all(),      // → "Raw Log" tab (every field)
                        'leads' => $leads->map->toTrackerRecord()->all(), // → "Sales Tracker" tab
                    ]);

                $json = $res->json();
                if (! $res->successful() || ! is_array($json) || ($json['ok'] ?? false) !== true) {
                    Log::warning('sheet sync rejected', ['status' => $res->status(), 'body' => mb_substr($res->body(), 0, 300)]);
                    break;
                }

                $confirmed = array_values(array_intersect($leads->pluck('code')->all(), (array) ($json['codes'] ?? [])));
                if (! $confirmed) {
                    break;
                }
                Lead::whereIn('code', $confirmed)->update(['sheet_synced_at' => now()]);
                $done += count($confirmed);
                if (count($confirmed) < $leads->count()) {
                    break;
                }
            }

            return $done;
        } finally {
            $lock->release();
        }
    }
}
