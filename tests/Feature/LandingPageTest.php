<?php

namespace Tests\Feature;

use Tests\TestCase;

/** The page itself, in Arabic at / and in English at /en. */
class LandingPageTest extends TestCase
{
    public function test_arabic_page_has_every_section_and_the_booking_form(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('<html lang="ar" dir="rtl">', false)
            ->assertSee('عايز تستقر في السعودية', false)
            ->assertSee('img/r/logo.svg', false)
            ->assertSee('class="go rv" href="#s7"', false)   // every booking button leads straight to the form
            ->assertSee('ملكية أجنبية بدون شريك سعودي', false)
            ->assertSee('data-count="25"', false)
            ->assertSee('data-count="15000"', false)
            ->assertSee('سنة كاملة مجاناً', false)
            ->assertSee('data-count="500"', false)
            ->assertSee('شركة سعودية موثقة من وزارة الاستثمار', false)
            ->assertSee('محمد العتيبي', false)
            ->assertSee('id="bk"', false)
            ->assertSee('ناوي تبدأ إمتى؟', false)
            ->assertSee('id="showName">', false)   // left empty: the name is shown only when the visitor ticks it
            ->assertDontSee('id="showName" checked', false)
            ->assertSee('احجز استشارتك المجانية الآن', false)
            ->assertSee('https://wa.me/', false)
            ->assertSee('class="foot"', false)
            ->assertSee('https://www.creativemaark.com/ar', false)
            ->assertDontSee('منذ 3 دقائق', false);   // earlier clients carry no made-up time
    }

    public function test_english_page_matches_the_arabic_page(): void
    {
        $en = $this->get('/en')->assertOk()
            ->assertSee('<html lang="en" dir="ltr">', false)
            ->assertSee('Want to settle in Saudi Arabia', false)
            ->assertSee('When do you plan to start?', false)
            ->assertSee('Mohammed Al-Otaibi', false)
            ->assertSee('translated from Arabic', false)
            ->assertSee('"lang":"en"', false)
            ->assertSee('img/r/s2-ministry-en-m.webp', false)  // copies prepared mirrored, so the sign and the map read right
            ->assertSee('img/r/s4-map-en-1920.webp', false)
            ->assertSee('https://www.creativemaark.com/en', false)
            ->assertSee('/en/privacy"', false)
            ->getContent();
        $ar = $this->get('/')->getContent();
        $this->assertStringNotContainsString('-en-', $ar);   // the Arabic page keeps its own photos
        foreach (['id="s1"', 'id="s2"', 'id="s3"', 'id="s4"', 'id="s5"', 'id="s6"', 'id="s7"', 'name="hasCo"', 'name="sub"',
                  'name="start"', 'id="act"', 'id="showName"', 'id="site"', 'class="rev"', '<option value="', 'class="foot"'] as $needle) {
            $this->assertSame(substr_count($ar, $needle), substr_count($en, $needle), $needle);
        }
    }

    public function test_language_switch_and_search_tags(): void
    {
        config(['landing.noindex' => false]);
        $ar = $this->get('https://www.creativemark.test/')->getContent();
        $this->assertStringContainsString('<a class="lang" href="/en"', $ar);
        $this->assertStringContainsString('<link rel="canonical" href="https://www.creativemark.test"', $ar);
        $this->assertStringContainsString('hreflang="en" href="https://www.creativemark.test/en"', $ar);
        $this->assertStringContainsString('hreflang="x-default" href="https://www.creativemark.test"', $ar);
        $this->assertStringContainsString('<meta property="og:image" content="https://www.creativemark.test/img/og-ar.jpg">', $ar);
        $this->assertStringContainsString('<meta name="description" content="أسس شركتك في السعودية', $ar);
        $this->assertStringNotContainsString('name="robots"', $ar);

        $en = $this->get('https://www.creativemark.test/en')->getContent();
        $this->assertStringContainsString('<a class="lang" href="/"', $en);
        $this->assertStringContainsString('<link rel="canonical" href="https://www.creativemark.test/en"', $en);
        $this->assertStringContainsString('og-en.jpg', $en);
        $this->assertStringContainsString('<meta property="og:locale" content="en_US">', $en);
        $this->assertFileExists(public_path('img/og-ar.jpg'));
        $this->assertFileExists(public_path('img/og-en.jpg'));
    }

    public function test_noindex_switch_reaches_the_page(): void
    {
        config(['landing.noindex' => true]);
        $this->get('/en')->assertSee('<meta name="robots" content="noindex, follow">', false);
    }

    public function test_old_preview_address_moves_to_the_page(): void
    {
        $this->get('/v2')->assertRedirect('/')->assertStatus(301);
        $this->get('/v2/en')->assertRedirect('/en')->assertStatus(301);
    }

    public function test_privacy_policy_in_both_languages(): void
    {
        $this->get('/privacy')->assertOk()->assertSee('سياسة الخصوصية')->assertSee('إشعارات الحجوزات')->assertSee('href="/en/privacy"', false);
        $this->get('/en/privacy')->assertOk()->assertSee('Privacy policy')->assertSee('Booking notifications on the page')
            ->assertSee('<html lang="en" dir="ltr">', false)->assertSee('href="/privacy"', false);
    }

    public function test_pages_opened_on_this_computer_or_the_home_network_never_load_the_ad_pixels(): void
    {
        config(['landing.pixels.meta' => '999999999999999']);
        foreach (['http://localhost/', 'http://127.0.0.1:8010/', 'http://192.168.1.247:8011/en'] as $url) {
            $this->get($url)->assertOk()->assertDontSee("fbq('init'", false);
        }
        $this->get('https://www.creativemark.test/')->assertSee("fbq('init',\"999999999999999\")", false);
    }
}
