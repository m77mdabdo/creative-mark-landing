<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class LandingController extends Controller
{
    /** Same HTML for every visitor: rendered once, kept 5 minutes, and cacheable by LiteSpeed / a CDN. */
    private function cached(string $key, \Closure $render): Response
    {
        // One copy per scheme + host: links inside the page (canonical, images) are absolute, and a copy made
        // for http:// or a non-www visit must never be served on https://www (the form would post cross-origin).
        $html = Cache::remember('page:'.$key.':'.app()->getLocale().':'.request()->getSchemeAndHttpHost().':v'.Cache::get('page-version', 0), 300, fn () => $render()->render());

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
                'endpoint' => route('leads.store', absolute: false),  // same-origin whatever host served the page
                'tokenUrl' => route('leads.token', absolute: false),
                'wa' => $wa,
                'addressEn' => config('landing.address.en'),
                'reviews' => config('landing_content.reviews'),
                'adsLabel' => ($px = Setting::pixels())['google_ads'] && $px['google_ads_label']
                    ? $px['google_ads'].'/'.$px['google_ads_label'] : null,
            ],
        ]);
    }

    /** The redesign in progress: only where LANDING_V2_PREVIEW is set, never cached, never indexed. */
    public function preview(): Response
    {
        abort_unless(config('landing.v2_preview'), 404);

        return response(view('v2.page', [
            'waLink' => 'https://wa.me/'.config('landing.wa_number').'?text='.rawurlencode('السلام عليكم، عاوز أحجز استشارة لتأسيس شركة في السعودية.'),
        ])->render())->header('Cache-Control', 'no-store')->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /** While LANDING_NOINDEX is on, search engines are asked to stay out; on the live site they get the sitemap. */
    public function robots(): Response
    {
        $body = config('landing.noindex')
            ? "User-agent: *\nDisallow: /\n"
            : "User-agent: *\nDisallow: /admin\nDisallow: /leads\n\nSitemap: ".url('/sitemap.xml')."\n";

        return response($body)->header('Content-Type', 'text/plain; charset=UTF-8')->header('Cache-Control', 'public, max-age=3600');
    }

    public function sitemap(): Response
    {
        $urls = collect(['/', '/privacy'])->map(fn ($p) => '<url><loc>'.e(url($p)).'</loc></url>')->implode('');

        return response('<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.$urls.'</urlset>')
            ->header('Content-Type', 'application/xml; charset=UTF-8')->header('Cache-Control', 'public, max-age=3600');
    }

    public function privacy(): Response
    {
        return $this->cached('privacy', fn () => view('privacy'));
    }
}
