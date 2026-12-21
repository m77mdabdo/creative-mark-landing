<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PixelSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    private const GOOD = [
        'meta' => '123456789012345',
        'snap' => '0a1b2c3d-4e5f-6a7b-8c9d-0e1f2a3b4c5d',
        'tiktok' => 'C1A2B3C4D5E6F7G8H9I0',
        'google_ads' => 'AW-1234567890',
        'google_ads_label' => 'AbC-D_efGhIj',
    ];

    public function test_only_admins_can_open_or_save_the_pixels_page(): void
    {
        $this->get('/admin/pixels')->assertRedirect('/admin/login');
        $this->put('/admin/pixels', self::GOOD)->assertRedirect('/admin/login');
        $plain = User::factory()->create(['is_admin' => false]);
        $this->actingAs($plain)->get('/admin/pixels')->assertForbidden();
        $this->actingAs($plain)->put('/admin/pixels', self::GOOD)->assertForbidden();
        $this->assertSame(0, Setting::count());
    }

    public function test_saved_ids_go_live_on_the_landing_page_at_once(): void
    {
        $this->get('https://www.creativemark.test/')->assertDontSee("fbq('init'", false);   // cached copy before saving
        $this->actingAs($this->admin())->put('/admin/pixels', self::GOOD)->assertRedirect('/admin/pixels')
            ->assertSessionHas('ok')->assertHeader('X-LiteSpeed-Purge', '*');
        auth()->logout();

        $html = $this->get('https://www.creativemark.test/')->assertOk()->getContent();
        $this->assertStringContainsString("fbq('init',\"123456789012345\")", $html);
        $this->assertStringContainsString("snaptr('init',\"0a1b2c3d-4e5f-6a7b-8c9d-0e1f2a3b4c5d\")", $html);
        $this->assertStringContainsString('var id="C1A2B3C4D5E6F7G8H9I0"', $html);
        $this->assertStringContainsString("gtag('config',\"AW-1234567890\")", $html);
        // the platforms' scripts are fetched only after the page has loaded, never as <script src> in the page itself
        $this->assertStringContainsString("addEventListener('load'", $html);
        $this->assertStringNotContainsString('<script async src="https://www.googletagmanager.com', $html);
        preg_match('#id="cm-config">(.*?)</script>#s', $html, $m);
        $this->assertSame('AW-1234567890/AbC-D_efGhIj', json_decode($m[1], true)['adsLabel']);
    }

    public function test_anything_that_is_not_an_id_is_refused(): void
    {
        $bad = [
            'meta' => "123');alert(1);//",
            'snap' => '<script>alert(1)</script>',
            'tiktok' => 'abc"onload="x',
            'google_ads' => 'AW-12</script><script>alert(1)',
            'google_ads_label' => "x'};alert(1);//",
        ];
        $this->actingAs($this->admin())->from('/admin/pixels')->put('/admin/pixels', $bad)
            ->assertRedirect('/admin/pixels')->assertSessionHasErrors(['meta', 'snap', 'tiktok', 'google_ads', 'google_ads_label']);
        $this->assertSame(0, Setting::count());
    }

    public function test_pasted_values_are_tidied(): void
    {
        $this->actingAs($this->admin())->put('/admin/pixels', [
            'meta' => ' 1234 5678 9012 345 ', 'tiktok' => 'c1a2b3c4d5e6f7g8h9i0',
            'snap' => '0A1B2C3D-4E5F-6A7B-8C9D-0E1F2A3B4C5D', 'google_ads' => 'AW-1234567890/AbC-D_efGhIj', 'google_ads_label' => '',
        ])->assertSessionHasNoErrors();
        $px = Setting::pixels();
        $this->assertSame('123456789012345', $px['meta']);
        $this->assertSame('C1A2B3C4D5E6F7G8H9I0', $px['tiktok']);
        $this->assertSame('0a1b2c3d-4e5f-6a7b-8c9d-0e1f2a3b4c5d', $px['snap']);
        $this->assertSame(['AW-1234567890', 'AbC-D_efGhIj'], [$px['google_ads'], $px['google_ads_label']]);
    }

    public function test_emptying_a_field_switches_that_pixel_off(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->put('/admin/pixels', self::GOOD);
        $this->actingAs($admin)->put('/admin/pixels', ['meta' => ''] + self::GOOD)->assertSessionHasNoErrors();
        auth()->logout();
        $html = $this->get('https://www.creativemark.test/')->getContent();
        $this->assertStringNotContainsString('fbq(', $html);
        $this->assertStringContainsString('var id="C1A2B3C4D5E6F7G8H9I0"', $html);
        $this->actingAs($admin)->get('/admin/pixels')->assertOk()->assertSee('مقفول')->assertSee('C1A2B3C4D5E6F7G8H9I0');
    }

    public function test_no_pixel_code_at_all_when_every_id_is_empty(): void
    {
        $this->actingAs($this->admin())->put('/admin/pixels', ['meta' => '', 'snap' => '', 'tiktok' => '', 'google_ads' => '', 'google_ads_label' => '']);
        auth()->logout();
        $html = $this->get('https://www.creativemark.test/')->getContent();
        $this->assertStringNotContainsString('cmPx', $html);
        $this->assertStringNotContainsString('gtag(', $html);
    }

    public function test_landing_still_works_before_the_settings_table_exists(): void
    {
        \Illuminate\Support\Facades\Schema::drop('settings');
        \Illuminate\Support\Facades\Cache::flush();
        config(['landing.pixels.meta' => '999999999999999']);
        $this->get('https://www.creativemark.test/')->assertOk()->assertSee("fbq('init',\"999999999999999\")", false);
    }
}
