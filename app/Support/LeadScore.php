<?php

namespace App\Support;

use App\Models\Lead;

/**
 * Lead quality score 0–100 from the booking form answers (same rules shown on the sheet's Dashboard).
 * Hot ≥ 70 → call within 1 hour · Warm 45–69 → same day · Cold < 45 → nurture on WhatsApp.
 */
final class LeadScore
{
    public const BASE = 20;

    public static function score(Lead $l): int
    {
        $s = self::BASE;
        $s += $l->has_company === 'yes' ? 25 : 0;            // already runs a registered company
        $s += $l->has_subsidiary === 'yes' ? 15 : 0;         // owns / partner in another company
        $s += $l->start_when                                   // redesigned form: how soon they want to start
            ? ['now' => 15, 'month' => 12, 'quarter' => 8][$l->start_when] ?? 3
            : ($l->city === 'undecided' ? 5 : 15);             // earlier form: knows where to start
        $s += $l->activity === 'other' ? 5 : 10;             // clear activity
        $s += str_starts_with((string) $l->phone, '+966') ? 15 : 5; // Saudi number

        return min(100, $s);
    }

    public static function tier(int $score): string
    {
        return $score >= 70 ? 'Hot' : ($score >= 45 ? 'Warm' : 'Cold');
    }

    public static function market(?string $phone): string
    {
        return match (true) {
            str_starts_with((string) $phone, '+966') => 'KSA',
            str_starts_with((string) $phone, '+20') => 'EG',
            default => 'Other',
        };
    }
}
