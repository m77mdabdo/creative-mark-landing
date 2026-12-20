{{-- Chapter 1: Kingdom Centre. The photo stays put while the text scrolls over it. --}}
<div class="chap" id="c1">
  <picture class="pic">
    <source media="(max-width: 820px)" srcset="{{ asset('img/r/s1-kingdom-m.webp') }}" width="540" height="1076">
    <img src="{{ asset('img/r/s1-kingdom-1280.webp') }}"
         srcset="{{ asset('img/r/s1-kingdom-960.webp') }} 960w, {{ asset('img/r/s1-kingdom-1280.webp') }} 1280w, {{ asset('img/r/s1-kingdom-1920.webp') }} 1920w"
         sizes="62vw" width="1920" height="1076" alt="{{ __('v2.alt_kingdom') }}" fetchpriority="high" decoding="async">
  </picture>
  <section class="sec" id="s1" aria-labelledby="s1t">
    <div class="tx">
      <h1 class="rv" id="s1t">{!! __('v2.s1_h') !!}</h1>
      <p class="lead rv">{{ __('v2.s1_lead') }}</p>
      @include('v2.partials.go')
    </div>
  </section>
</div>
