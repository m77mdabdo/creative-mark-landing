<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\Rep;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class LeadSubmissionTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $o = []): array
    {
        return array_merge([
            'clientId' => (string) Str::uuid(),
            'name' => 'محمد علي', 'company' => 'شركة الاختبار', 'email' => 'm@example.com', 'phone' => '0551234567',
            'hasCo' => 'no', 'sub' => 'no', 'city' => 'riyadh', 'act' => 'tech',
            'site' => '', 'fillMs' => 5000, 'lang' => 'ar', 'source' => 'meta', 'device' => 'mobile',
            'utm_source' => 'facebook', 'utm_campaign' => 'test1', 'clickId' => 'ABC', 'page' => 'https://x.test/?utm_source=meta',
        ], $o);
    }

    public function test_landing_page_renders_with_form_and_whatsapp(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('احجز استشارتك')
            ->assertSee('id="bf"', false)
            ->assertSee('https://wa.me/966575270141', false)
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_page_view_is_session_free_and_cacheable(): void
    {
        $res = $this->get('/')->assertOk()->assertDontSee('name="csrf-token"', false);
        $this->assertSame([], $res->headers->getCookies(), 'a page view must not set cookies');
        $this->assertStringContainsString('public', $res->headers->get('Cache-Control'));
        $this->assertNotNull($res->headers->get('X-LiteSpeed-Cache-Control'));
        $this->assertSame(0, \DB::table('sessions')->count(), 'a page view must not write a session row');
    }

    public function test_token_endpoint_starts_the_session_only_for_people_filling_the_form(): void
    {
        $res = $this->getJson('/leads/token')->assertOk();
        $this->assertSame(40, strlen($res->json('token')));
        $this->assertStringContainsString('no-store', $res->headers->get('Cache-Control'));
    }

    public function test_privacy_page_renders(): void
    {
        $this->get('/privacy')->assertOk()->assertSee('سياسة الخصوصية');
    }

    public function test_valid_lead_is_saved_with_normalised_phone_and_arabic_export_values(): void
    {
        $res = $this->postJson('/leads', $this->payload())->assertOk()->assertJson(['ok' => true]);
        $this->assertMatchesRegularExpression('/^CM-\d{8}-[2-9A-HJ-NP-Z]{6}$/', $res->json('id'));

        $lead = Lead::sole();
        $this->assertSame('+966551234567', $lead->phone);
        $this->assertSame('meta', $lead->source);
        $this->assertSame('test1', $lead->utm_campaign);
        $this->assertSame('ABC', $lead->click_id);
        $this->assertFalse($lead->is_duplicate);
        $this->assertSame('new', $lead->status);

        $row = array_combine(Lead::SHEET_HEADERS, $lead->toSheetRow());
        $this->assertSame('الرياض', $row['ناوي تبدأ فين؟']);
        $this->assertSame('تقنية وبرمجة', $row['النشاط']);
        $this->assertSame('لا', $row['هل لديك شركة مسجلة حالياً؟']);
        $this->assertSame('جديد', $row['الحالة']);
    }

    public function test_english_page_still_stores_codes_and_lang_en(): void
    {
        $this->postJson('/leads', $this->payload(['lang' => 'en']))->assertOk();
        $lead = Lead::sole();
        $this->assertSame('en', $lead->lang);
        $this->assertSame('الرياض', $lead->toSheetRow()[8]);
    }

    public function test_invalid_fields_are_reported_with_input_ids(): void
    {
        $this->postJson('/leads', $this->payload(['name' => 'x', 'email' => 'abc@', 'phone' => '0451234567', 'city' => 'cairo']))
            ->assertStatus(422)
            ->assertJson(['ok' => false, 'error' => 'invalid'])
            ->assertJsonFragment(['fields' => ['nm', 'em', 'ph', 'city']]);
        $this->assertSame(0, Lead::count());
    }

    public function test_all_empty_is_rejected(): void
    {
        $this->postJson('/leads', ['fillMs' => 5000])->assertStatus(422)->assertJson(['error' => 'invalid']);
    }

    public function test_honeypot_answers_ok_but_saves_nothing(): void
    {
        $this->postJson('/leads', $this->payload(['site' => 'http://spam']))->assertOk()->assertJson(['ok' => true, 'id' => 'ignored']);
        $this->assertSame(0, Lead::count());
    }

    public function test_too_fast_is_rejected(): void
    {
        $this->postJson('/leads', $this->payload(['fillMs' => 500]))->assertStatus(422)->assertJson(['error' => 'too_fast']);
        $this->assertSame(0, Lead::count());
    }

    public function test_same_client_id_replayed_returns_same_code_and_one_row(): void
    {
        $p = $this->payload();
        $a = $this->postJson('/leads', $p)->json('id');
        $b = $this->postJson('/leads', $p)->json('id');
        $this->assertSame($a, $b);
        $this->assertSame(1, Lead::count());
    }

    public function test_double_click_with_new_client_id_within_a_minute_is_one_row(): void
    {
        $a = $this->postJson('/leads', $this->payload())->json('id');
        $b = $this->postJson('/leads', $this->payload())->json('id');
        $this->assertSame($a, $b);
        $this->assertSame(1, Lead::count());
    }

    public function test_same_phone_after_a_minute_is_saved_and_flagged_duplicate(): void
    {
        $this->postJson('/leads', $this->payload())->assertOk();
        $this->travel(2)->minutes();
        $this->postJson('/leads', $this->payload())->assertOk()->assertJson(['duplicate' => true]);
        $this->assertSame(2, Lead::count());
        $this->assertTrue(Lead::latest('id')->first()->is_duplicate);

        $this->travel(25)->hours();
        $this->postJson('/leads', $this->payload())->assertOk();
        $this->assertFalse(Lead::latest('id')->first()->is_duplicate);
    }

    public function test_round_robin_spreads_leads_evenly_over_active_reps(): void
    {
        Rep::create(['name' => 'A']); Rep::create(['name' => 'B']); Rep::create(['name' => 'C']);
        Rep::create(['name' => 'Off', 'active' => false]);
        for ($i = 0; $i < 6; $i++) {
            $this->postJson('/leads', $this->payload(['phone' => '05512345'.($i + 10)]))->assertOk();
        }
        $counts = Lead::selectRaw('rep_id, count(*) c')->groupBy('rep_id')->pluck('c', 'rep_id')->all();
        $this->assertSame([2, 2, 2], array_values($counts));
        $this->assertSame(0, Lead::whereHas('rep', fn ($q) => $q->where('active', false))->count());
    }

    public function test_formula_like_text_is_stored_as_plain_text(): void
    {
        $this->postJson('/leads', $this->payload(['name' => '=HYPERLINK("http://x","x")']))->assertOk();
        $this->assertSame('=HYPERLINK("http://x","x")', Lead::sole()->name); // xlsx writes it as an inline string, never a formula
    }

    public function test_unknown_source_falls_back_to_other_and_overlong_utm_is_rejected(): void
    {
        $this->postJson('/leads', $this->payload(['source' => 'evil<script>']))->assertOk();
        $this->assertSame('other', Lead::sole()->source);
        $this->postJson('/leads', $this->payload(['phone' => '0559999999', 'utm_term' => str_repeat('a', 151)]))->assertStatus(422);
    }

    public function test_emoji_and_mixed_scripts_are_kept(): void
    {
        $this->postJson('/leads', $this->payload(['name' => 'Ahmed أحمد 🚀']))->assertOk();
        $this->assertSame('Ahmed أحمد 🚀', Lead::sole()->name);
    }

    public function test_rate_limit_per_ip(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/leads', $this->payload(['phone' => '0551111'.str_pad((string) $i, 3, '0', STR_PAD_LEFT)]))->assertOk();
        }
        $this->postJson('/leads', $this->payload(['phone' => '0552222222']))->assertStatus(429)->assertJson(['error' => 'rate_limited']);
    }

    public function test_csrf_is_enforced_outside_tests(): void
    {
        // Laravel skips CSRF in unit tests; prove the middleware is on the route.
        $route = app('router')->getRoutes()->getByName('leads.store');
        $this->assertContains('web', $route->gatherMiddleware());
        $this->getJson('/leads/token')->assertOk()->assertJsonStructure(['token']);
    }

    public function test_global_valve_asks_to_retry_instead_of_failing(): void
    {
        config(['landing.rate_limit_global' => 2, 'landing.rate_limit_per_ip' => 100]);
        $this->postJson('/leads', $this->payload(['phone' => '0551111111']))->assertOk();
        $this->postJson('/leads', $this->payload(['phone' => '0552222222']))->assertOk();
        $this->postJson('/leads', $this->payload(['phone' => '0553333333']))
            ->assertStatus(429)->assertJson(['error' => 'busy'])->assertHeader('Retry-After', 5);
    }

    public function test_footer_has_the_linktree_links_opening_in_a_new_tab(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        foreach ([
            'https://www.instagram.com/creative_mark.co', 'https://www.facebook.com/creativemark1',
            'https://www.youtube.com/@creativemark-b', 'https://www.linkedin.com/company/creativemark1/',
            'https://drive.google.com/file/d/1nlRbp4iKQDspJpmLWxLg-NtF0LaN0kW2/view', 'https://www.creativemaark.com/ar',
        ] as $url) {
            $this->assertMatchesRegularExpression('#<a href="'.preg_quote($url, '#').'" target="_blank" rel="noopener"#', $html, $url);
        }
        $this->assertStringNotContainsString('investment.dareljamila.com', $html);   // removed from the footer on request
    }

    public function test_official_contact_details_and_structured_data(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertSame(3, substr_count($html, 'href="https://wa.me/966575270141'));
        $this->assertStringContainsString('href="tel:+966575270141"', $html);
        $this->assertStringContainsString('حي العليا', $html);
        $this->assertStringContainsString('+1000', $html);
        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        $ld = json_decode($m[1] ?? '', true);
        $this->assertSame('Creative Mark', $ld['name'] ?? null);
        $this->assertSame('+966 57 527 0141', $ld['telephone'] ?? null);
        $this->assertContains('https://www.instagram.com/creative_mark.co', $ld['sameAs'] ?? []);
    }

    public function test_sample_reviews_are_not_shown_on_the_page(): void
    {
        $this->get('/')->assertOk()->assertDontSee('id="revs"', false)->assertDontSee('تقييمات مثال', false);
        config(['landing_content.show_sample_reviews' => true]);
        \Illuminate\Support\Facades\Cache::flush();
        $this->get('/')->assertOk()->assertSee('id="revs"', false);
    }

    public function test_robots_and_sitemap_follow_the_noindex_switch(): void
    {
        config(['landing.noindex' => true]);
        $this->get('/robots.txt')->assertOk()->assertSee("Disallow: /\n", false);
        config(['landing.noindex' => false]);
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: '.url('/sitemap.xml'), false)->assertSee('Disallow: /admin', false);
        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<loc>'.url('/').'</loc>', false)->assertSee('<loc>'.url('/privacy').'</loc>', false);
    }

    public function test_cached_page_never_points_the_form_at_another_host(): void
    {
        $this->get('http://creativemark.test/')->assertOk();                       // first visitor: plain http
        $html = $this->get('https://www.creativemark.test/')->assertOk()->getContent();  // next visitor: https www
        preg_match('#<script type="application/json" id="cm-config">(.*?)</script>#s', $html, $m);
        $cfg = json_decode($m[1], true);
        $this->assertSame('/leads', $cfg['endpoint']);
        $this->assertSame('/leads/token', $cfg['tokenUrl']);
        $this->assertStringNotContainsString('http://creativemark.test', $html);
        $this->assertStringContainsString('<link rel="canonical" href="https://www.creativemark.test"', $html);
    }
}
