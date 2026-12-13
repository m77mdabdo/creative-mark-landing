<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>@yield('title', 'Creative Mark | أسس شركتك في السعودية خلال 25 يوم')</title>
<meta name="description" content="@yield('description', 'استلم شركتك في السعودية بملكية أجنبية 100% خلال 25 يوم: ترخيص استثماري، سجل تجاري، منصات حكومية وحساب بنكي. احجز استشارتك مع مستشار تأسيس.')">
@if(config('landing.noindex'))<meta name="robots" content="noindex, follow">@endif
<meta name="theme-color" content="#0B0B0C">
@if(request()->hasSession())<meta name="csrf-token" content="{{ csrf_token() }}">@endif
<link rel="canonical" href="{{ url()->current() }}">
<meta property="og:type" content="website">
<meta property="og:locale" content="ar_SA">
<meta property="og:title" content="Creative Mark | أسس شركتك في السعودية خلال 25 يوم">
<meta property="og:description" content="ملكية أجنبية 100% — ترخيص استثماري وسجل تجاري لحد حسابك البنكي في 25 يوم.">
<meta property="og:image" content="{{ asset('img/og.jpg') }}">
<meta property="og:url" content="{{ url('/') }}">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
<link rel="manifest" href="{{ asset('site.webmanifest') }}">
@php($org = [
    '@context' => 'https://schema.org',
    '@type' => 'ProfessionalService',
    'name' => 'Creative Mark',
    'alternateName' => 'كرييتف مارك',
    'slogan' => 'Creating The Future',
    'url' => config('landing.site_url'),
    'logo' => asset('apple-touch-icon.png'),
    'image' => asset('img/og.jpg'),
    'telephone' => config('landing.phone'),
    'address' => ['@type' => 'PostalAddress', 'streetAddress' => 'Building 21, Al Bashari St, Al Olaya', 'addressLocality' => 'Riyadh', 'addressCountry' => 'SA'],
    'areaServed' => 'SA',
    'sameAs' => array_values(array_merge(config('landing.social'), array_filter([config('landing.links.site')]))),
])
<script type="application/ld+json">@json($org, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
{{-- fonts load without blocking the first paint; system fonts show until they arrive --}}
<link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Inter:wght@500;600;700&family=Fredoka:wght@600&display=swap" onload="this.onload=null;this.rel='stylesheet'">
<noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Inter:wght@500;600;700&family=Fredoka:wght@600&display=swap"></noscript>
@stack('head')
<link rel="stylesheet" href="{{ $asset('assets/landing.css') }}">
@include('partials.pixels')
</head>
<body>
@yield('body')
@stack('scripts')
</body>
</html>
