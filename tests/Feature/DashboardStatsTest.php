<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\User;
use App\Services\LeadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DashboardStatsTest extends TestCase
{
    use RefreshDatabase;

    private ?User $admin = null;

    private function admin(): User
    {
        return $this->admin ??= User::forceCreate(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => Hash::make('secret-pass-123'), 'is_admin' => true]);
    }

    /** A booking made $daysAgo Riyadh days ago (0 = today). */
    private function lead(string $source, int $daysAgo = 0, array $o = []): Lead
    {
        $l = app(LeadService::class)->store([
            'name' => 'Test Person', 'phone' => '+96655'.random_int(1000000, 9999999), 'hasCo' => 'no', 'sub' => 'no',
            'start' => $o['start'] ?? 'now', 'act' => 'trade', 'source' => $source, 'utm_campaign' => $o['campaign'] ?? null,
        ])['lead'];
        $l->forceFill(['created_at' => now('Asia/Riyadh')->subDays($daysAgo)->setTime(12, 0)->utc(),
            'status' => $o['status'] ?? 'new', 'is_duplicate' => $o['dup'] ?? false])->save();

        return $l;
    }

    public function test_numbers_per_source_for_today_7_and_30_days(): void
    {
        $this->lead('meta', 0, ['status' => 'won']);
        $this->lead('meta', 3, ['status' => 'interested']);
        $this->lead('meta', 20);
        $this->lead('meta', 40);                 // older than 30 days: not counted
        $this->lead('meta', 0, ['dup' => true]); // the same person twice: not counted
        $this->lead('tiktok', 6);
        $this->lead('snap', 7);                  // day 8 back: in 30 days, not in 7

        $res = $this->actingAs($this->admin())->get('/admin/stats')->assertOk();
        $s = $res->viewData('sources');
        $this->assertSame(['today' => 1, 'week' => 2, 'month' => 3, 'positive' => 2, 'won' => 1], $s['meta']);
        $this->assertSame(['today' => 0, 'week' => 1, 'month' => 1, 'positive' => 0, 'won' => 0], $s['tiktok']);
        $this->assertSame(['today' => 0, 'week' => 0, 'month' => 1, 'positive' => 0, 'won' => 0], $s['snap']);
        $this->assertSame(0, $s['google']['month']);   // every source is listed, even with no bookings
        $this->assertSame(['today' => 1, 'week' => 3, 'month' => 5, 'positive' => 2, 'won' => 1], $res->viewData('total'));
        $res->assertSee('Meta (فيسبوك / إنستجرام)')->assertSee('33%');   // 1 won of 3
    }

    public function test_top_campaigns_of_the_last_30_days(): void
    {
        $this->lead('meta', 1, ['campaign' => 'riyadi-dec', 'status' => 'won']);
        $this->lead('meta', 2, ['campaign' => 'riyadi-dec']);
        $this->lead('tiktok', 2, ['campaign' => 'tt-test']);
        $this->lead('meta', 45, ['campaign' => 'old-one']);
        $this->lead('direct', 0);

        $c = $this->actingAs($this->admin())->get('/admin/stats')->assertOk()->viewData('campaigns');
        $this->assertSame([
            ['source' => 'meta', 'campaign' => 'riyadi-dec', 'leads' => 2, 'positive' => 1, 'won' => 1],
            ['source' => 'tiktok', 'campaign' => 'tt-test', 'leads' => 1, 'positive' => 0, 'won' => 0],
        ], $c);
    }

    public function test_campaign_names_are_escaped(): void
    {
        $this->lead('meta', 0, ['campaign' => '<script>alert(1)</script>']);
        $this->actingAs($this->admin())->get('/admin/stats')->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
    }

    public function test_stats_page_runs_two_queries_and_is_cached(): void
    {
        foreach (range(1, 30) as $i) {
            $this->lead(['meta', 'tiktok', 'snap'][$i % 3], $i % 25, ['campaign' => 'c'.($i % 4)]);
        }
        $this->actingAs($this->admin());
        Cache::flush();
        DB::enableQueryLog();
        $this->get('/admin/stats')->assertOk();
        $leadQueries = collect(DB::getQueryLog())->filter(fn ($q) => str_contains($q['query'], '"leads"'))->count();
        $this->assertSame(2, $leadQueries);   // grouped queries, not one per source or campaign

        DB::flushQueryLog();
        $this->get('/admin/stats')->assertOk();
        $this->assertSame(0, collect(DB::getQueryLog())->filter(fn ($q) => str_contains($q['query'], '"leads"'))->count());
    }

    public function test_only_admins_see_the_numbers(): void
    {
        $this->get('/admin/stats')->assertRedirect('/admin/login');
        $u = User::forceCreate(['name' => 'U', 'email' => 'u@example.com', 'password' => Hash::make('x'), 'is_admin' => false]);
        $this->actingAs($u)->get('/admin/stats')->assertForbidden();
    }

    public function test_leads_can_be_filtered_by_start(): void
    {
        $this->lead('meta', 0, ['start' => 'now']);
        $this->lead('meta', 0, ['start' => 'exploring']);
        $this->lead('meta', 0, ['start' => 'exploring']);

        $leads = $this->actingAs($this->admin())->get('/admin/leads?start=exploring')->assertOk()->viewData('leads');
        $this->assertCount(2, $leads);
        $this->assertSame(['exploring'], collect($leads->items())->pluck('start_when')->unique()->values()->all());
        $this->assertCount(3, $this->get('/admin/leads?start[]=x')->assertOk()->viewData('leads'));   // tampered value: ignored
    }

    public function test_leads_list_has_no_n_plus_one(): void
    {
        foreach (range(1, 40) as $i) {
            $this->lead('meta', 0);
        }
        $this->actingAs($this->admin());
        $this->get('/admin/leads')->assertOk();   // warm the cached counters
        DB::enableQueryLog();
        $this->get('/admin/leads')->assertOk();
        $this->assertLessThanOrEqual(6, count(DB::getQueryLog()));   // user, leads page, reps (eager), reps list: never one per row
    }
}
