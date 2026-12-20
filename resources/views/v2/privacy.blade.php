@php($P = __('v2.privacy_page'))
<!doctype html>
<html lang="{{ $lang }}" dir="{{ $lang === 'en' ? 'ltr' : 'rtl' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>{{ $P['title'] }}</title>
@include('v2.partials.seo', ['description' => $P['intro'], 'path' => $lang === 'en' ? '/en/privacy' : '/privacy', 'altPath' => $lang === 'en' ? '/privacy' : '/en/privacy'])
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<style>{!! file_get_contents(public_path('assets/v2-fonts.css')) !!}</style>
<link rel="stylesheet" href="{{ $asset('assets/v2.css') }}">
</head>
<body class="legal-page">
<header class="hdr legal-hdr">
  <div class="hdr-in">
    <a class="back" href="{{ route($lang === 'en' ? 'landing.en' : 'landing') }}">{{ $P['back'] }}</a>
    <a class="lang" href="{{ $otherUrl }}" hreflang="{{ $lang === 'en' ? 'ar' : 'en' }}" lang="{{ $lang === 'en' ? 'ar' : 'en' }}" aria-label="{{ __('v2.switch_label') }}">{{ __('v2.switch') }}</a>
    <a class="logo" href="{{ route($lang === 'en' ? 'landing.en' : 'landing') }}" aria-label="Creative Mark"><img src="{{ asset('img/r/logo.svg') }}" alt="Creative Mark" width="160" height="69"></a>
  </div>
</header>
<main class="legal">
  <h1>{{ $P['h1'] }}</h1>
  <p class="muted">{{ $P['updated'] }}: <span dir="ltr">2026-12-20</span></p>
  <p>{{ $P['intro'] }}</p>
  @foreach ($P['sections'] as [$h, $text])
  <h2>{{ $h }}</h2>
  <p>{{ $text }}</p>
  @endforeach
  <h2>{{ $P['rights_h'] }}</h2>
  <p>{{ $P['rights'] }} <a href="https://wa.me/{{ config('landing.wa_number') }}" target="_blank" rel="noopener" dir="ltr">+{{ config('landing.wa_number') }}</a></p>
</main>
</body>
</html>
