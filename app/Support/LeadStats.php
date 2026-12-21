<?php

namespace App\Support;

use App\Models\Lead;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Where the bookings come from: per source for today / 7 days / 30 days (Riyadh days), and the top campaigns of the
 * last 30 days. Duplicates (same phone twice) are left out so each person counts once. Two grouped queries over the
 * last 30 days, served from the (created_at, source, is_duplicate) index, cached for a minute.
 */
class LeadStats
{
    public const WON = ['won'];

    public const POSITIVE = ['interested', 'quoted', 'won'];

    public function get(): array
    {
        return Cache::remember('lead-source-stats', 60, fn () => $this->compute());
    }

    private function compute(): array
    {
        $now = CarbonImmutable::now('Asia/Riyadh');
        $today = $now->startOfDay()->utc();
        $week = $now->subDays(6)->startOfDay()->utc();
        $month = $now->subDays(29)->startOfDay()->utc();
        $in = fn (array $s) => "'".implode("','", $s)."'";   // fixed constants, never user input

        $rows = Lead::query()
            ->where('created_at', '>=', $month)->where('is_duplicate', false)
            ->groupBy('source')
            ->selectRaw('source,
                SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) AS today,
                SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) AS week,
                COUNT(*) AS month,
                SUM(CASE WHEN status IN ('.$in(self::POSITIVE).') THEN 1 ELSE 0 END) AS positive,
                SUM(CASE WHEN status IN ('.$in(self::WON).') THEN 1 ELSE 0 END) AS won', [$today, $week])
            ->get()->keyBy('source');

        $sources = [];
        foreach (array_unique(array_merge(LeadOptions::SOURCES, $rows->keys()->all())) as $s) {
            $r = $rows->get($s);
            $sources[$s] = ['today' => (int) ($r->today ?? 0), 'week' => (int) ($r->week ?? 0), 'month' => (int) ($r->month ?? 0),
                'positive' => (int) ($r->positive ?? 0), 'won' => (int) ($r->won ?? 0)];
        }
        $total = ['today' => 0, 'week' => 0, 'month' => 0, 'positive' => 0, 'won' => 0];
        foreach ($sources as $v) {
            foreach ($total as $k => $_) {
                $total[$k] += $v[$k];
            }
        }

        $campaigns = Lead::query()
            ->where('created_at', '>=', $month)->where('is_duplicate', false)->whereNotNull('utm_campaign')->where('utm_campaign', '!=', '')
            ->groupBy('source', 'utm_campaign')
            ->select('source', 'utm_campaign', DB::raw('COUNT(*) AS leads'),
                DB::raw('SUM(CASE WHEN status IN ('.$in(self::POSITIVE).') THEN 1 ELSE 0 END) AS positive'),
                DB::raw('SUM(CASE WHEN status IN ('.$in(self::WON).') THEN 1 ELSE 0 END) AS won'))
            ->orderByDesc('leads')->limit(15)->get()
            ->map(fn ($r) => ['source' => $r->source, 'campaign' => $r->utm_campaign, 'leads' => (int) $r->leads,
                'positive' => (int) $r->positive, 'won' => (int) $r->won])->all();

        return ['sources' => $sources, 'total' => $total, 'campaigns' => $campaigns, 'at' => $now->format('H:i')];
    }
}
