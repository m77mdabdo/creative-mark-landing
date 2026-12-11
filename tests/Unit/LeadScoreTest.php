<?php

namespace Tests\Unit;

use App\Models\Lead;
use App\Support\LeadScore;
use PHPUnit\Framework\TestCase;

class LeadScoreTest extends TestCase
{
    private function lead(array $a): Lead
    {
        $l = new Lead;
        $l->forceFill($a + ['has_company' => 'no', 'has_subsidiary' => 'no', 'city' => 'undecided', 'activity' => 'other', 'phone' => '+201001234567']);

        return $l;
    }

    public function test_minimum_and_maximum(): void
    {
        $this->assertSame(35, LeadScore::score($this->lead([])));
        $this->assertSame(100, LeadScore::score($this->lead(['has_company' => 'yes', 'has_subsidiary' => 'yes', 'city' => 'riyadh', 'activity' => 'tech', 'phone' => '+966551234567'])));
    }

    public function test_tiers_and_market(): void
    {
        $this->assertSame('Hot', LeadScore::tier(70));
        $this->assertSame('Warm', LeadScore::tier(69));
        $this->assertSame('Warm', LeadScore::tier(45));
        $this->assertSame('Cold', LeadScore::tier(44));
        $this->assertSame('KSA', LeadScore::market('+966551234567'));
        $this->assertSame('EG', LeadScore::market('+201001234567'));
        $this->assertSame('Other', LeadScore::market('+971501234567'));
    }

    public function test_typical_saudi_lead_without_company_is_warm(): void
    {
        $s = LeadScore::score($this->lead(['city' => 'riyadh', 'activity' => 'trade', 'phone' => '+966551234567']));
        $this->assertSame(60, $s);
        $this->assertSame('Warm', LeadScore::tier($s));
    }
}
