<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use App\Models\Lead;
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
    public function preview(string $lang = 'ar'): Response
    {
        abort_unless(config('landing.v2_preview'), 404);
        app()->setLocale($lang);
        $en = $lang === 'en';

        return response(view('v2.page', [
            'lang' => $lang,
            'pixels' => false,   // the preview never reports visits or bookings to the ad platforms
            'formConfig' => [
                'endpoint' => route('leads.store', absolute: false),
                'tokenUrl' => route('leads.token', absolute: false),
                'wa' => config('landing.wa_number'),
                'adsLabel' => null,
                'lang' => $lang,
            ],
            'i18n' => __('v2.js') + [   // the words the page's scripts write
                'cities' => $en ? ['riyadh' => 'Riyadh', 'jeddah' => 'Jeddah', 'east' => 'Dammam & Khobar'] : ['riyadh' => 'الرياض', 'jeddah' => 'جدة', 'east' => 'الدمام والخبر'],
                'activities' => __('v2.activities'),
                'starts' => __('v2.starts'),
            ],
            'otherUrl' => $en ? route('landing.v2', absolute: false) : route('landing.v2.en', absolute: false),
            'reviews' => config($en ? 'landing_v2.reviews_en' : 'landing_v2.reviews'),
            'pastBookings' => config($en ? 'landing_v2.past_bookings_en' : 'landing_v2.past_bookings'),
            'waLink' => 'https://wa.me/'.config('landing.wa_number').'?text='.rawurlencode(__('v2.wa_text')),
        ])->render())->header('Cache-Control', 'no-store')->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function previewEn(): Response
    {
        return $this->preview('en');
    }

    /**
     * Recent bookings for the notifications: first name, city and age in seconds, nothing else.
     * Only bookings that agreed to it, since landing.activity_since, from the last two days, duplicates left out.
     */
    public function activity(): \Illuminate\Http\JsonResponse
    {
        $items = Cache::remember('activity:v'.Cache::get('page-version', 0), 30, function () {
            $since = config('landing.activity_since');
            $from = is_string($since) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $since)
                ? \Carbon\Carbon::createFromFormat('!Y-m-d', $since, 'Asia/Riyadh') : null;
            if (! $from) {
                return [];
            }
            $cities = ['riyadh', 'jeddah', 'east'];   // the page names the city in its own language

            return Lead::query()
                ->where('is_duplicate', false)
                ->where('show_in_feed', true)   // only visitors who left "show my first name" ticked
                ->where('created_at', '>=', max($from, now()->subDays(2)))
                ->latest()->limit(8)->get(['name', 'city', 'created_at'])
                ->map(function (Lead $l) use ($cities) {
                    $first = mb_substr((string) preg_split('/\s+/u', trim($l->name))[0], 0, 20);

                    return preg_match('/^[\p{Arabic}\p{Latin}]{2,20}$/u', $first)
                        ? ['n' => $first, 'c' => in_array($l->city, $cities, true) ? $l->city : null, 't' => $l->created_at->getTimestamp()]
                        : null;
                })->filter()->values()->all();
        });
        $now = time();

        return response()->json(['items' => array_map(fn ($i) => ['n' => $i['n'], 'c' => $i['c'], 's' => max(0, $now - $i['t'])], $items)])
            ->header('Cache-Control', 'public, max-age=30')
            ->header('X-Robots-Tag', 'noindex');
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
