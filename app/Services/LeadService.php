<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\Rep;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Saves one booking. The database is the source of truth: the page shows "booked" only after this returns.
 */
class LeadService
{
    /**
     * @param  array  $d  validated + normalised data from StoreLeadRequest
     * @return array{lead: Lead, replayed: bool}
     */
    public function store(array $d, ?string $ip = null): array
    {
        // Same request sent again (retry / offline queue): return the first result.
        if (! empty($d['clientId']) && ($existing = Lead::where('client_id', $d['clientId'])->first())) {
            return ['lead' => $existing, 'replayed' => true];
        }

        // Double click / two tabs within a minute with the same phone: one row only.
        $guard = now()->subSeconds(config('landing.same_phone_guard_seconds'));
        if ($recent = Lead::where('phone', $d['phone'])->where('created_at', '>=', $guard)->latest('id')->first()) {
            return ['lead' => $recent, 'replayed' => true];
        }

        try {
            $lead = DB::transaction(function () use ($d, $ip) {
                $since = now()->subHours(config('landing.duplicate_window_hours'));
                $dup = Lead::where('phone', $d['phone'])->where('created_at', '>=', $since)->exists();


                $lead = new Lead;
                $lead->forceFill([
                    'code' => $this->newCode(),
                    'client_id' => $d['clientId'] ?? null,
                    'name' => $d['name'],
                    'company' => $d['company'] ?? null,
                    'email' => isset($d['email']) ? mb_strtolower($d['email']) : null,
                    'phone' => $d['phone'],
                    'has_company' => $d['hasCo'],
                    'has_subsidiary' => $d['sub'],
                    'city' => $d['city'] ?? null,
                    'activity' => $d['act'],
                    'start_when' => $d['start'] ?? null,
                    'show_in_feed' => (bool) ($d['showName'] ?? false),
                    'lang' => ($d['lang'] ?? 'ar') === 'en' ? 'en' : 'ar',
                    'source' => $d['source'],
                    'utm_source' => $d['utm_source'] ?? null,
                    'utm_medium' => $d['utm_medium'] ?? null,
                    'utm_campaign' => $d['utm_campaign'] ?? null,
                    'utm_content' => $d['utm_content'] ?? null,
                    'utm_term' => $d['utm_term'] ?? null,
                    'click_id' => $d['clickId'] ?? null,
                    'fbp' => $d['fbp'] ?? null,
                    'fbc' => $d['fbc'] ?? null,
                    'page_url' => $d['page'] ?? null,
                    'referrer' => $d['referrer'] ?? null,
                    'device' => ($d['device'] ?? '') === 'mobile' ? 'mobile' : 'desktop',
                    'user_agent' => isset($d['ua']) ? Str::limit($d['ua'], 297) : null,
                    'ip' => $ip,
                    'is_duplicate' => $dup,
                    'status' => 'new',
                ])->save();

                // Rep in the same transaction as the lead: a saved lead always has its rep.
                if ($repId = $this->nextRepId($lead->id)) {
                    $lead->forceFill(['rep_id' => $repId])->saveQuietly();
                }

                return $lead;
            }, 3);
        } catch (QueryException $e) {
            // Two identical retries racing on the unique client_id: the other one won, return it.
            if (! empty($d['clientId']) && ($existing = Lead::where('client_id', $d['clientId'])->first())) {
                return ['lead' => $existing, 'replayed' => true];
            }
            throw $e;
        }

        // Counter for the dashboard only, kept outside the transaction so no booking waits on a rep row.
        if ($lead->rep_id) {
            Rep::whereKey($lead->rep_id)->increment('assigned_count');
        }

        return ['lead' => $lead, 'replayed' => false];
    }

    /**
     * Round-robin by lead id: lead #n goes to active rep n mod count. No shared lock, so bookings
     * never queue behind each other; the spread stays even because ids are consecutive.
     */
    private function nextRepId(int $leadId): ?int
    {
        $reps = Cache::remember('active-rep-ids', 30, fn () => Rep::where('active', true)->orderBy('id')->pluck('id')->all());

        return $reps ? $reps[$leadId % count($reps)] : null;
    }

    private function newCode(): string
    {
        $alphabet = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ'; // no 0/O/1/I
        do {
            $suffix = '';
            for ($i = 0; $i < 6; $i++) {
                $suffix .= $alphabet[random_int(0, 31)];
            }
            $code = 'CM-'.now('Asia/Riyadh')->format('Ymd').'-'.$suffix;
        } while (Lead::where('code', $code)->exists());

        return $code;
    }
}
