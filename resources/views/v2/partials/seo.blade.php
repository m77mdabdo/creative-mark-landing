{{-- Search and sharing: description, canonical + both languages, the card WhatsApp / social apps show, company details. --}}
@if($gsc = \App\Models\Setting::pixels()['gsc'])<meta name="google-site-verification" content="{{ $gsc }}">
@endif
<meta name="description" content="{{ $description }}">
@if (config('landing.noindex'))<meta name="robots" content="noindex, follow">@endif
<meta name="theme-color" content="#050505">
<link rel="canonical" href="{{ url($path) }}">
<link rel="alternate" hreflang="{{ $lang }}" href="{{ url($path) }}">
<link rel="alternate" hreflang="{{ $lang === 'en' ? 'ar' : 'en' }}" href="{{ url($altPath) }}">
<link rel="alternate" hreflang="x-default" href="{{ url($lang === 'en' ? $altPath : $path) }}">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Creative Mark">
<meta property="og:locale" content="{{ __('v2.og_locale') }}">
<meta property="og:locale:alternate" content="{{ $lang === 'en' ? 'ar_SA' : 'en_US' }}">
<meta property="og:title" content="{{ __('v2.og_title') }}">
<meta property="og:description" content="{{ __('v2.og_description') }}">
<meta property="og:url" content="{{ url($path) }}">
<meta property="og:image" content="{{ asset(__('v2.og_image')) }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="{{ __('v2.og_title') }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ __('v2.og_title') }}">
<meta name="twitter:description" content="{{ __('v2.og_description') }}">
<meta name="twitter:image" content="{{ asset(__('v2.og_image')) }}">
@php($org = [
    '@context' => 'https://schema.org',
    '@type' => 'ProfessionalService',
    'name' => 'Creative Mark',
    'alternateName' => 'كرييتف مارك',
    'slogan' => 'Creating The Future',
    'url' => config('landing.site_url'),
    'logo' => asset('apple-touch-icon.png'),
    'image' => asset(__('v2.og_image')),
    'telephone' => config('landing.phone'),
    'address' => ['@type' => 'PostalAddress', 'streetAddress' => 'Building 21, Al Bashari St, Al Olaya', 'addressLocality' => 'Riyadh', 'addressCountry' => 'SA'],
    'areaServed' => 'SA',
    'sameAs' => array_values(array_merge(config('landing.social'), array_filter([config('landing.links.site')]))),
])
<script type="application/ld+json">@json($org, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)</script>
