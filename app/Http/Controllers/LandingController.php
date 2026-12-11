<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class LandingController extends Controller
{
    public function show(): Response
    {
        $wa = config('landing.wa_number');

        return response()->view('landing', [
            'waLink' => 'https://wa.me/'.$wa.'?text='.rawurlencode('السلام عليكم، عاوز أحجز استشارة لتأسيس شركة في السعودية.'),
            'clientConfig' => [
                'endpoint' => route('leads.store'),
                'tokenUrl' => route('leads.token'),
                'wa' => $wa,
                'reviews' => config('landing_content.reviews'),
                'adsLabel' => config('landing.pixels.google_ads') && config('landing.pixels.google_ads_label')
                    ? config('landing.pixels.google_ads').'/'.config('landing.pixels.google_ads_label') : null,
            ],
        ])->header('Cache-Control', 'no-cache, private');
    }

    public function privacy(): Response
    {
        return response()->view('privacy');
    }
}
