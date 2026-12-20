<?php

namespace Tests\Feature;

use Tests\TestCase;

class RedesignPreviewTest extends TestCase
{
    public function test_preview_is_hidden_unless_switched_on(): void
    {
        config(['landing.v2_preview' => false]);
        $this->get('/v2')->assertNotFound();
    }

    public function test_preview_renders_uncached_and_unindexed_when_on(): void
    {
        config(['landing.v2_preview' => true]);
        $this->get('/v2')->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('عايز تستقر في السعودية', false)
            ->assertSee('img/r/logo.svg', false)
            ->assertSee('class="go rv" href="#s7"', false)   // every booking button leads straight to the form
            ->assertSee('ملكية أجنبية بدون شريك سعودي', false)
            ->assertSee('data-count="25"', false)
            ->assertSee('احجز استشارتك المجانية الآن', false)
            ->assertSee('https://wa.me/', false)
            ->assertSee('data-count="15000"', false)
            ->assertSee('سنة كاملة مجاناً', false)
            ->assertSee('class="foot"', false)
            ->assertSee('https://www.instagram.com/creative_mark.co', false)
            ->assertSee('https://www.creativemaark.com/ar', false)
            ->assertSee('ليه أكثر من 500 مستثمر', false)
            ->assertSee('data-count="500"', false)
            ->assertSee('شركة سعودية موثقة من وزارة الاستثمار', false)
            ->assertSee('محمد العتيبي', false)
            ->assertSee('سامر عبدالله', false)
            ->assertSee('id="pastBookings"', false)
            ->assertSee('data-activity="/activity"', false)
            ->assertDontSee('منذ 3 دقائق', false)
            ->assertSee('id="s7"', false)
            ->assertSee('id="bk"', false)
            ->assertSee('ناوي تبدأ إمتى؟', false)
            ->assertSee('id="showName" checked', false)
            ->assertSee('id="cm-config"', false)
            ->assertDontSee('fbevents.js', false);   // the preview never reports to the ad platforms   // earlier clients carry no made-up time
        $this->assertStringContainsString('no-store', $this->get('/v2')->headers->get('Cache-Control'));
    }

    public function test_english_preview_matches_the_arabic_page(): void
    {
        config(['landing.v2_preview' => true]);
        $res = $this->get('/v2/en')->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('<html lang="en" dir="ltr">', false)
            ->assertSee('Want to settle in Saudi Arabia', false)
            ->assertSee('class="go rv" href="#s7"', false)
            ->assertSee('data-count="25"', false)
            ->assertSee('data-count="15000"', false)
            ->assertSee('data-count="500"', false)
            ->assertSee('When do you plan to start?', false)
            ->assertSee('Mohammed Al-Otaibi', false)
            ->assertSee('translated from Arabic', false)
            ->assertSee('"lang":"en"', false)
            ->assertSee('href="/v2"', false)               // switch back to Arabic
            ->assertSee('img/r/s2-ministry-en-m.webp', false) // copies prepared mirrored, so the sign and the map read right
            ->assertSee('img/r/s4-map-en-1920.webp', false)
            ->assertSee('https://www.creativemaark.com/en', false)   // the English footer links the English site
            ->assertDontSee('fbevents.js', false);
        // every section, field and choice of the Arabic page is on the English page too
        $ar = $this->get('/v2')->getContent();
        foreach (['id="s1"', 'id="s2"', 'id="s3"', 'id="s4"', 'id="s5"', 'id="s6"', 'id="s7"', 'name="hasCo"', 'name="sub"', 'name="start"', 'id="act"', 'id="showName"', 'id="site"'] as $needle) {
            $this->assertSame(substr_count($ar, $needle), substr_count($res->getContent(), $needle), $needle);
        }
        $this->assertStringNotContainsString('-en-', $ar);   // the Arabic page keeps its own photos
        $this->assertSame(substr_count($ar, 'class="rev"'), substr_count($res->getContent(), 'class="rev"'));
        $this->assertSame(substr_count($ar, '<option value="'), substr_count($res->getContent(), '<option value="'));
    }
}
