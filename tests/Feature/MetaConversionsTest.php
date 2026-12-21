<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\Setting;
use App\Services\LeadService;
use App\Services\MetaConversions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class MetaConversionsTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'EAAtestTOKENvalue1234567890';

    protected function setUp(): void
    {
        parent::setUp();
        config(['landing.meta_capi' => ['token' => self::TOKEN, 'version' => 'v26.0', 'test_code' => null]]);
        Setting::savePixels(['meta' => '123456789012345']);
    }

    private function lead(array $o = []): Lead
    {
        return app(LeadService::class)->store(array_merge([
            'name' => 'Mohamed Abdo', 'phone' => '+966551234567', 'hasCo' => 'no', 'sub' => 'no', 'start' => 'now',
            'act' => 'trade', 'source' => 'meta', 'page' => 'https://consult.creativemaark.com/?utm_source=facebook',
            'ua' => 'Mozilla/5.0 Test', 'fbp' => 'fb.1.1734700000000.1234567890', 'fbc' => 'fb.1.1734700000000.IwAR0abcdefghij',
        ], $o), '203.0.113.7')['lead'];
    }

    public function test_a_booking_is_sent_hashed_with_the_same_id_as_the_browser_pixel(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response(['events_received' => 1, 'fbtrace_id' => 'x'])]);
        $l = $this->lead();

        $this->assertSame(1, app(MetaConversions::class)->sendPending());

        Http::assertSent(function (Request $r) use ($l) {
            $e = $r['data'][0];
            $u = $e['user_data'];

            return $r->url() === 'https://graph.facebook.com/v26.0/123456789012345/events'
                && ! str_contains($r->url(), self::TOKEN)                      // never in the URL (server logs)
                && $r['access_token'] === self::TOKEN
                && $e['event_name'] === 'Lead' && $e['event_id'] === $l->code && $e['action_source'] === 'website'
                && $e['event_time'] === $l->created_at->getTimestamp()
                && $u['ph'] === [hash('sha256', '966551234567')]
                && $u['fn'] === [hash('sha256', 'mohamed')] && $u['ln'] === [hash('sha256', 'abdo')]
                && ! str_contains(json_encode($r->data()), '966551234567') && ! str_contains(json_encode($r->data()), 'Mohamed')
                && $u['client_ip_address'] === '203.0.113.7' && $u['client_user_agent'] === 'Mozilla/5.0 Test'
                && $u['fbp'] === 'fb.1.1734700000000.1234567890' && $u['fbc'] === 'fb.1.1734700000000.IwAR0abcdefghij'
                && ! isset($u['em']);                                           // empty fields are left out
        });
        $this->assertNotNull($l->fresh()->meta_sent_at);

        Http::fake();   // nothing left: a second run sends nothing
        $this->assertSame(0, app(MetaConversions::class)->sendPending());
        Http::assertNothingSent();
    }

    public function test_when_meta_fails_the_booking_is_kept_and_retried_and_the_token_never_logged(): void
    {
        Log::spy();
        Http::fake(['graph.facebook.com/*' => Http::sequence()
            ->push(['error' => ['message' => 'Invalid OAuth access token']], 400)
            ->push(['events_received' => 1])]);
        $l = $this->lead();

        $this->assertSame(0, app(MetaConversions::class)->sendPending());
        $this->assertNull($l->fresh()->meta_sent_at);
        Log::shouldHaveReceived('warning')->withArgs(fn ($msg, $ctx) => $msg === 'meta capi: refused' && ! str_contains(json_encode($ctx), self::TOKEN));

        $this->assertSame(1, app(MetaConversions::class)->sendPending());   // next minute
        $this->assertNotNull($l->fresh()->meta_sent_at);
    }

    public function test_the_booking_itself_never_waits_for_or_fails_because_of_meta(): void
    {
        Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('down'));
        $this->postJson('/leads', [
            'name' => 'Sara Test', 'phone' => '+966559876543', 'hasCo' => 'no', 'sub' => 'no', 'start' => 'now', 'act' => 'trade',
            'fillMs' => 9000, 'source' => 'meta',
        ])->assertOk()->assertJson(['ok' => true]);
        $this->assertSame(1, Lead::count());
        $this->assertSame(0, app(MetaConversions::class)->sendPending());   // Meta down: kept for later
    }

    public function test_off_without_token_or_pixel_id(): void
    {
        Http::fake();
        $this->lead();
        config(['landing.meta_capi.token' => null]);
        $this->assertFalse(app(MetaConversions::class)->enabled());
        $this->assertSame(0, app(MetaConversions::class)->sendPending());

        config(['landing.meta_capi.token' => self::TOKEN]);
        Setting::savePixels(['meta' => null]);
        $this->assertSame(0, app(MetaConversions::class)->sendPending());
        Http::assertNothingSent();
        $this->artisan('leads:send-meta')->expectsOutputToContain('is off')->assertSuccessful();
    }

    public function test_duplicates_and_bookings_older_than_7_days_are_not_sent(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response(['events_received' => 1])]);
        $this->lead(['phone' => '+966550000001'])->forceFill(['is_duplicate' => true])->save();
        $this->lead(['phone' => '+966550000002'])->forceFill(['created_at' => now()->subDays(8)])->save();
        $this->assertSame(0, app(MetaConversions::class)->sendPending());
        Http::assertNothingSent();
    }

    public function test_test_event_code_is_sent_when_set(): void
    {
        config(['landing.meta_capi.test_code' => 'TEST12345']);
        Http::fake(['graph.facebook.com/*' => Http::response(['events_received' => 1])]);
        $this->lead();
        app(MetaConversions::class)->sendPending();
        Http::assertSent(fn (Request $r) => $r['test_event_code'] === 'TEST12345');
    }

    public function test_only_metas_own_id_formats_are_stored(): void
    {
        $base = ['name' => 'Ali Test', 'hasCo' => 'no', 'sub' => 'no', 'start' => 'now', 'act' => 'trade', 'fillMs' => 9000, 'source' => 'meta'];
        $this->postJson('/leads', $base + ['phone' => '+966551110001', 'fbp' => '<script>x</script>'])->assertStatus(422);
        $this->postJson('/leads', $base + ['phone' => '+966551110002', 'fbc' => 'javascript:alert(1)'])->assertStatus(422);
        $this->postJson('/leads', $base + ['phone' => '+966551110003', 'fbp' => 'fb.1.1734700000000.1234567890', 'fbc' => 'fb.1.1734700000000.IwAR0abc-_.def'])->assertOk();
        $this->assertSame('fb.1.1734700000000.IwAR0abc-_.def', Lead::sole()->fbc);
    }
}
