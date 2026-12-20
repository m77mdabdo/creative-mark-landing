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
}
