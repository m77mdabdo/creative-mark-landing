<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Services\LeadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ActivityFeedTest extends TestCase
{
    use RefreshDatabase;

    private function lead(array $o = []): Lead
    {
        return app(LeadService::class)->store(array_merge([
            'name' => 'Test', 'company' => 'Co', 'email' => 't@example.com', 'phone' => '+966551234567',
            'hasCo' => 'no', 'sub' => 'yes', 'city' => 'jeddah', 'act' => 'trade', 'source' => 'snap', 'showName' => true,
        ], $o))['lead'];
    }

    public function test_feed_is_empty_until_a_start_date_is_set(): void
    {
        config(['landing.activity_since' => null]);
        $this->lead(['name' => 'محمد عبده']);
        $this->getJson('/activity')->assertOk()->assertExactJson(['items' => []]);
    }

    public function test_feed_shows_only_first_name_city_and_age(): void
    {
        config(['landing.activity_since' => now('Asia/Riyadh')->subDay()->format('Y-m-d')]);
        $this->lead(['name' => 'محمد عبده محمد', 'phone' => '+966551234500', 'email' => 'm@example.com']);
        $res = $this->getJson('/activity')->assertOk();
        $item = $res->json('items.0');
        $this->assertSame(['n', 'c', 's'], array_keys($item));
        $this->assertSame('محمد', $item['n']);
        $this->assertSame('jeddah', $item['c']);   // the page names it in its own language
        $this->assertStringNotContainsString('966', $res->getContent());
        $this->assertStringNotContainsString('example.com', $res->getContent());
        $this->assertStringNotContainsString('عبده', $res->getContent());
    }

    public function test_feed_leaves_out_people_who_did_not_agree(): void
    {
        config(['landing.activity_since' => now('Asia/Riyadh')->subDay()->format('Y-m-d')]);
        $this->lead(['name' => 'Hidden Person', 'showName' => false]);
        $this->getJson('/activity')->assertOk()->assertExactJson(['items' => []]);
    }

    public function test_feed_leaves_out_old_bookings_and_odd_names(): void
    {
        config(['landing.activity_since' => now('Asia/Riyadh')->format('Y-m-d')]);
        $old = $this->lead(['name' => 'Ahmed Old', 'phone' => '+966551234501', 'email' => 'a@example.com']);
        $old->forceFill(['created_at' => now()->subDays(3)])->save();
        $this->lead(['name' => '<b>x</b>', 'phone' => '+966551234502', 'email' => 'b@example.com']);
        Cache::flush();
        $this->getJson('/activity')->assertOk()->assertExactJson(['items' => []]);
    }
}
