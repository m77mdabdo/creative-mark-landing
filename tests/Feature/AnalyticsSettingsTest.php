<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AnalyticsSettingsTest extends TestCase
{
    use RefreshDatabase;

    private ?User $admin = null;

    private function admin(): User
    {
        return $this->admin ??= User::forceCreate(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => Hash::make('secret-pass-123'), 'is_admin' => true]);
    }

    private function save(array $v)
    {
        return $this->actingAs($this->admin())->from('/admin/pixels')->put('/admin/pixels', $v + ['meta' => '', 'snap' => '', 'tiktok' => '', 'google_ads' => '', 'google_ads_label' => '']);
    }

    public function test_ga4_goes_live_and_shares_one_google_script_with_ads(): void
    {
        $this->save(['ga4' => 'g-ab12cd34ef', 'google_ads' => 'AW-1234567890', 'google_ads_label' => 'AbC-D_efGhIj'])->assertSessionHasNoErrors();
        auth()->logout();
        $html = $this->get('https://www.creativemark.test/')->assertOk()->getContent();
        $this->assertStringContainsString("gtag('config',\"G-AB12CD34EF\")", $html);
        $this->assertStringContainsString("gtag('config',\"AW-1234567890\")", $html);
        $this->assertSame(1, substr_count($html, 'googletagmanager.com/gtag/js'));
        preg_match('#id="cm-config">(.*?)</script>#s', $html, $m);
        $this->assertSame('G-AB12CD34EF', json_decode($m[1], true)['ga4']);
    }

    public function test_ga4_alone_works_without_google_ads(): void
    {
        $this->save(['ga4' => 'G-AB12CD34EF'])->assertSessionHasNoErrors();
        auth()->logout();
        $html = $this->get('https://www.creativemark.test/en')->assertOk()->getContent();
        $this->assertStringContainsString("gtag('config',\"G-AB12CD34EF\")", $html);
        $this->assertStringNotContainsString('AW-', $html);
    }

    public function test_search_console_tag_is_taken_from_the_pasted_html_and_shown_on_every_page(): void
    {
        $this->save(['gsc' => '<meta name="google-site-verification" content="AbCdEf0123456789_-xyzQ" />'])->assertSessionHasNoErrors();
        $this->assertSame('AbCdEf0123456789_-xyzQ', Setting::pixels()['gsc']);
        auth()->logout();
        foreach (['/', '/en', '/privacy'] as $page) {
            $this->get('https://www.creativemark.test'.$page)->assertOk()
                ->assertSee('<meta name="google-site-verification" content="AbCdEf0123456789_-xyzQ">', false);
        }
    }

    public function test_bad_values_are_refused(): void
    {
        $this->save(['ga4' => 'UA-12345-1', 'gsc' => '"><script>alert(1)</script>'])->assertSessionHasErrors(['ga4', 'gsc']);
        $this->assertNull(Setting::pixels()['ga4']);
        $this->assertNull(Setting::pixels()['gsc']);
    }

    public function test_nothing_when_empty(): void
    {
        $html = $this->get('https://www.creativemark.test/')->getContent();
        $this->assertStringNotContainsString('google-site-verification', $html);
        $this->assertStringNotContainsString('gtag(', $html);
    }

    public function test_dashboard_shows_both_fields(): void
    {
        $this->actingAs($this->admin())->get('/admin/pixels')->assertOk()
            ->assertSee('Google Analytics 4')->assertSee('Google Search Console')->assertSee('name="ga4"', false)->assertSee('name="gsc"', false);
    }
}
