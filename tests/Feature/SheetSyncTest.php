<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Services\LeadService;
use App\Services\SheetSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SheetSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['landing.sheets.url' => 'https://script.google.test/exec', 'landing.sheets.secret' => 's3cret']);
    }

    private function make(int $n): void
    {
        for ($i = 0; $i < $n; $i++) {
            app(LeadService::class)->store(['name' => "L$i", 'company' => 'Co', 'email' => "l$i@example.com", 'phone' => '+96655'.str_pad((string) $i, 7, '0', STR_PAD_LEFT),
                'hasCo' => 'no', 'sub' => 'no', 'city' => 'riyadh', 'act' => 'tech', 'source' => 'direct']);
        }
    }

    public function test_marks_only_confirmed_codes_as_synced(): void
    {
        $this->make(3);
        Http::fake(function ($req) {
            $this->assertSame('s3cret', $req['secret']);
            $this->assertCount(28, $req['headers']);                          // two columns added at the end for the redesigned form
            $this->assertCount(28, $req['rows'][0]);
            $this->assertCount(count($req['rows']), $req['leads']);
            $this->assertSame(['id', 'created', 'name', 'phone', 'market', 'email', 'company', 'registered', 'subsidiary', 'city', 'activity', 'start', 'score', 'quality', 'source', 'campaign', 'ad', 'duplicate', 'lang'], array_keys($req['leads'][0]));
            $this->assertSame('KSA', $req['leads'][0]['market']);

            return Http::response(['ok' => true, 'codes' => array_map(fn ($r) => $r[1], $req['rows'])]);
        });
        $this->assertSame(3, app(SheetSync::class)->syncPending());
        $this->assertSame(0, Lead::whereNull('sheet_synced_at')->count());
    }

    public function test_google_down_keeps_leads_pending(): void
    {
        $this->make(2);
        Http::fake(['*' => Http::response('oops', 500)]);
        $this->assertSame(0, app(SheetSync::class)->syncPending());
        $this->assertSame(2, Lead::whereNull('sheet_synced_at')->count());
    }

    public function test_wrong_secret_answer_keeps_leads_pending(): void
    {
        $this->make(1);
        Http::fake(['*' => Http::response(['ok' => false, 'error' => 'unauthorized'])]);
        app(SheetSync::class)->syncPending();
        $this->assertSame(1, Lead::whereNull('sheet_synced_at')->count());
    }

    public function test_disabled_when_not_configured(): void
    {
        config(['landing.sheets.url' => null]);
        Http::fake();
        $this->make(1);
        $this->artisan('leads:sync-sheet')->assertSuccessful();
        Http::assertNothingSent();
    }
}
