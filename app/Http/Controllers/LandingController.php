<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class LandingController extends Controller
{
    /** Same HTML for every visitor: rendered once, kept 5 minutes, and cacheable by LiteSpeed / a CDN. */
    private function cached(string $key, \Closure $render): Response
    {
        $html = Cache::remember('page:'.$key.':'.app()->getLocale(), 300, fn () => $render()->render());

        return response($html)
            ->header('Cache-Control', 'public, max-age=60, s-maxage=300')
            ->header('X-LiteSpeed-Cache-Control', 'public,max-age=300');
    }

    public function show(): Response
    {
        return $this->cached('landing', fn () => $this->landingView());
    }

    private function landingView(): \Illuminate\Contracts\View\View
    {
        $wa = config('landing.wa_number');

        return view('landing', [
            'waLink' => 'https://wa.me/'.$wa.'?text='.rawurlencode('السلام عليكم، عاوز أحجز استشارة لتأسيس شركة في السعودية.'),
            'clientConfig' => [
                'endpoint' => route('leads.store'),
                'tokenUrl' => route('leads.token'),
                'wa' => $wa,
                'reviews' => config('landing_content.reviews'),
                'adsLabel' => config('landing.pixels.google_ads') && config('landing.pixels.google_ads_label')
                    ? config('landing.pixels.google_ads').'/'.config('landing.pixels.google_ads_label') : null,
            ],
        ]);
    }

    public function privacy(): Response
    {
        return $this->cached('privacy', fn () => view('privacy'));
    }
}
