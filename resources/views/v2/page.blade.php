<!doctype html>
<html lang="{{ $lang }}" dir="{{ $lang === 'en' ? 'ltr' : 'rtl' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>{{ __('v2.title') }}</title>
@include('v2.partials.seo', ['description' => __('v2.meta_description'), 'path' => $lang === 'en' ? '/en' : '/', 'altPath' => $lang === 'en' ? '/' : '/en'])
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
<link rel="manifest" href="{{ asset('site.webmanifest') }}">
{{-- The first screen needs the Kingdom Centre photo and two faces: fetch them before anything else. --}}
<link rel="preload" as="image" href="{{ asset('img/r/s1-kingdom-m.webp') }}" media="(max-width: 820px)" fetchpriority="high">
<link rel="preload" as="image" imagesrcset="{{ asset('img/r/s1-kingdom-960.webp') }} 960w, {{ asset('img/r/s1-kingdom-1280.webp') }} 1280w, {{ asset('img/r/s1-kingdom-1920.webp') }} 1920w" imagesizes="62vw" media="(min-width: 821px)" fetchpriority="high">
@foreach ($lang === 'en' ? ['alexandria-latin-800', 'inter-400'] : ['alexandria-arabic-800', 'plex-arabic-400'] as $font)
<link rel="preload" as="font" type="font/woff2" href="{{ asset('fonts/'.$font.'.woff2') }}" crossorigin>
@endforeach
<style>{!! file_get_contents(public_path('assets/v2-fonts.css')) !!}</style>
<link rel="stylesheet" href="{{ $asset('assets/v2.css') }}">
@if ($pixels ?? false)
@include('partials.pixels')
@endif
</head>
<body data-activity="{{ route('landing.activity', absolute: false) }}">
@include('v2.sections.header')
<main>
@include('v2.sections.s1')
@include('v2.sections.c2')
@include('v2.sections.c3')
@include('v2.sections.c4')
@include('v2.sections.s7')
</main>
@include('v2.partials.footer')
@include('v2.partials.dock')
@include('v2.partials.toast')
<script type="application/json" id="cm-config">@json($formConfig)</script>
<script type="application/json" id="cm-i18n">@json($i18n, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)</script>
<script src="{{ $asset('assets/v2.js') }}" defer></script>
<script src="{{ $asset('assets/v2-form.js') }}" defer></script>
</body>
</html>
