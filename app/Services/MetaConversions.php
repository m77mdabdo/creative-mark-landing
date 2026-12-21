<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Meta Conversions API: each booking is also sent from the server as a "Lead", with the same event id the browser
 * pixel uses (the booking code), so Meta counts it once even when both arrive, and still gets it when an ad blocker
 * or iPhone settings stopped the pixel. Personal data is SHA-256 hashed before it leaves; the access token is read
 * from .env only and is never logged. A booking is marked sent only after Meta confirms, and is retried every
 * minute for 7 days (Meta's limit for event age).
 */
class MetaConversions
{
    public const MAX_AGE_DAYS = 7;

    public function pixelId(): ?string
    {
        return Setting::pixels()['meta'];
    }

    public function enabled(): bool
    {
        return filled(config('landing.meta_capi.token')) && filled($this->pixelId());
    }

    /** @return int bookings Meta confirmed */
    public function sendPending(int $limit = 500): int
    {
        if (! $this->enabled()) {
            return 0;
        }
        $lock = Cache::lock('meta-capi', 120);
        if (! $lock->get()) {
            return 0;
        }

        try {
            $done = 0;
            while ($done < $limit) {
                $leads = Lead::query()->whereNull('meta_sent_at')->where('is_duplicate', false)
                    ->where('created_at', '>=', now()->subDays(self::MAX_AGE_DAYS)->addMinutes(5))
                    ->orderBy('id')->limit(min(100, $limit - $done))->get();
                if ($leads->isEmpty()) {
                    break;
                }
                if (! $this->post($leads->map(fn (Lead $l) => $this->event($l))->values()->all())) {
                    break;   // kept as not sent: the next run tries again
                }
                Lead::whereKey($leads->modelKeys())->update(['meta_sent_at' => now()]);
                $done += $leads->count();
            }

            return $done;
        } finally {
            $lock->release();
        }
    }

    public function event(Lead $l): array
    {
        $hash = fn (?string $v) => filled($v) ? hash('sha256', $v) : null;
        $parts = preg_split('/\s+/u', mb_strtolower(trim((string) $l->name))) ?: [];
        $phone = preg_replace('/\D/', '', (string) $l->phone);

        $user = array_filter([
            'ph' => [$hash($phone)],
            'external_id' => [$hash($phone)],
            'fn' => [$hash($parts[0] ?? null)],
            'ln' => [$hash(count($parts) > 1 ? end($parts) : null)],
            'em' => [$hash($l->email ? mb_strtolower(trim($l->email)) : null)],
            'client_ip_address' => $l->ip,
            'client_user_agent' => $l->user_agent,
            'fbp' => $l->fbp,
            'fbc' => $l->fbc,
        ], fn ($v) => is_array($v) ? filled($v[0]) : filled($v));

        return [
            'event_name' => 'Lead',
            'event_time' => $l->created_at->getTimestamp(),
            'event_id' => $l->code,                  // the browser pixel sends the same id: Meta keeps one
            'action_source' => 'website',
            'event_source_url' => $l->page_url ?: url('/'),
            'user_data' => $user,
            'custom_data' => ['content_name' => 'consultation', 'lead_source' => $l->source],
        ];
    }

    private function post(array $events): bool
    {
        $body = ['data' => $events, 'access_token' => config('landing.meta_capi.token')];
        if ($code = config('landing.meta_capi.test_code')) {
            $body['test_event_code'] = $code;
        }
        $url = 'https://graph.facebook.com/'.config('landing.meta_capi.version').'/'.rawurlencode((string) $this->pixelId()).'/events';

        try {
            $res = Http::asJson()->timeout(10)->connectTimeout(5)->post($url, $body);   // token in the body, never in the URL
        } catch (\Throwable $e) {
            Log::warning('meta capi: no answer', ['events' => count($events), 'error' => class_basename($e)]);

            return false;
        }
        if ($res->successful() && (int) $res->json('events_received') === count($events)) {
            return true;
        }
        Log::warning('meta capi: refused', ['status' => $res->status(), 'events' => count($events),
            'error' => mb_substr((string) ($res->json('error.message') ?? ''), 0, 300)]);

        return false;
    }
}
