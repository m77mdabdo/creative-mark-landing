{{-- Footer: who we are, our links and accounts, how to reach us. Social links and addresses come from config/landing.php. --}}
@php($links = config('landing.links'))
@php($site = $lang === 'en' && isset($links['site']) ? preg_replace('#/ar/?$#', '/en', $links['site']) : ($links['site'] ?? null))
<footer class="foot">
  <div class="foot-in">
    <div class="foot-brand">
      <a class="logo" href="#s1" aria-label="Creative Mark"><img src="{{ asset('img/r/logo.svg') }}" alt="Creative Mark" width="160" height="69" loading="lazy"></a>
      <p>{{ __('v2.footer_tag') }}</p>
      @include('partials.social')
    </div>
    <nav class="foot-col" aria-label="{{ __('v2.footer_links') }}">
      <h2>{{ __('v2.footer_links') }}</h2>
      @if ($site)<a href="{{ $site }}" target="_blank" rel="noopener">{{ __('v2.footer_site') }}</a>@endif
      @isset($links['profile'])<a href="{{ $links['profile'] }}" target="_blank" rel="noopener">{{ __('v2.footer_profile') }}</a>@endisset
      <a href="#s7">{{ __('v2.cta_header') }}</a>
      <a href="{{ route($lang === 'en' ? 'privacy.en' : 'privacy') }}" target="_blank" rel="noopener">{{ __('v2.privacy') }}</a>
    </nav>
    <address class="foot-col">
      <h2>{{ __('v2.footer_contact') }}</h2>
      <a href="{{ $waLink }}" target="_blank" rel="noopener">{{ __('v2.footer_wa') }}: <span dir="ltr">{{ config('landing.phone') }}</span></a>
      <a href="tel:{{ preg_replace('/[^\d+]/', '', config('landing.phone')) }}">{{ __('v2.footer_call') }}: <span dir="ltr">{{ config('landing.phone') }}</span></a>
      <span>{{ config('landing.address.'.($lang === 'en' ? 'en' : 'ar')) }}</span>
    </address>
  </div>
  <div class="foot-bar">
    <small>© {{ date('Y') }} Creative Mark · {{ __('v2.footer_rights') }}</small>
    <small>Creating The Future · {{ __('v2.footer_city') }}</small>
  </div>
</footer>
