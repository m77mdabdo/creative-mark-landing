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

    /** The page in Arabic, at / */
    public function show(): Response
    {
        app()->setLocale('ar');

        return $this->cached('landing', fn () => $this->page('ar'));
    }

    /** The same page in English, at /en */
    public function showEn(): Response
    {
        app()->setLocale('en');

        return $this->cached('landing', fn () => $this->page('en'));
    }

    /** The address the redesign was previewed at, kept so old links still land on the page. */
    public function legacyPreview(?string $lang = null): \Illuminate\Http\RedirectResponse
    {
        return redirect($lang === 'en' ? '/en' : '/', 301);
    }

    /** localhost, this computer, or an address on the home / office network */
    public static function isLocalHost(string $host): bool
    {
        return in_array($host, ['localhost', '127.0.0.1', '::1'], true) || str_ends_with($host, '.local')
            || (bool) preg_match('/^(10|127)\.|^192\.168\.|^172\.(1[6-9]|2\d|3[01])\./', $host);
    }

    private function page(string $lang): \Illuminate\Contracts\View\View
    {
        $en = $lang === 'en';
        $px = Setting::pixels();

        return view('v2.page', [
            'lang' => $lang,
            'pixels' => ! self::isLocalHost(request()->getHost()),   // tests on a computer or phone at home never reach the ad accounts
            'formConfig' => [
                'endpoint' => route('leads.store', absolute: false),  // same-origin whatever host served the page
                'tokenUrl' => route('leads.token', absolute: false),
                'wa' => config('landing.wa_number'),
                'adsLabel' => $px['google_ads'] && $px['google_ads_label'] ? $px['google_ads'].'/'.$px['google_ads_label'] : null,
                'ga4' => $px['ga4'],
                'lang' => $lang,
            ],
            'i18n' => __('v2.js') + [   // the words the page's scripts write
                'cities' => $en ? ['riyadh' => 'Riyadh', 'jeddah' => 'Jeddah', 'east' => 'Dammam & Khobar'] : ['riyadh' => 'الرياض', 'jeddah' => 'جدة', 'east' => 'الدمام والخبر'],
                'activities' => __('v2.activities'),
                'starts' => __('v2.starts'),
            ],
            'otherUrl' => $en ? route('landing', absolute: false) : route('landing.en', absolute: false),
            'reviews' => config($en ? 'landing_v2.reviews_en' : 'landing_v2.reviews'),
            'pastBookings' => config($en ? 'landing_v2.past_bookings_en' : 'landing_v2.past_bookings'),
            'waLink' => 'https://wa.me/'.config('landing.wa_number').'?text='.rawurlencode(__('v2.wa_text')),
        ]);
    }

    /**
     * Recent bookings for the notifications: first name, city and age in seconds, nothing else.
     * Only bookings that agreed to it, since landing.activity_since, from the last two days, duplicates left out.
     */
    public function activity(): \Illuminate\Http\JsonResponse
    {
        $items = Cache::remember(self::activityKey(), 30, function () {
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

    /** Changes with every deploy (page-version) and every time the dashboard shows or hides a booking (activity-version). */
    public static function activityKey(): string
    {
        return 'activity:v'.Cache::get('page-version', 0).'.'.Cache::get('activity-version', 0);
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
        $urls = collect(['/', '/en', '/privacy', '/en/privacy'])->map(fn ($p) => '<url><loc>'.e(url($p)).'</loc></url>')->implode('');

        return response('<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.$urls.'</urlset>')
            ->header('Content-Type', 'application/xml; charset=UTF-8')->header('Cache-Control', 'public, max-age=3600');
    }

    public function privacy(): Response
    {
        app()->setLocale('ar');

        return $this->cached('privacy', fn () => view('v2.privacy', ['lang' => 'ar', 'otherUrl' => route('privacy.en', absolute: false)]));
    }

    public function privacyEn(): Response
    {
        app()->setLocale('en');

        return $this->cached('privacy', fn () => view('v2.privacy', ['lang' => 'en', 'otherUrl' => route('privacy', absolute: false)]));
    }
}
