{{-- Chapter 4: the map of Saudi Arabia, behind "why us": figures, the ministry badge and client reviews. --}}
@php($pic = $lang === 'en' ? '-en' : '')   {{-- English: a copy prepared mirrored, see v2.css --}}
<div class="chap" id="c4">
  <picture class="pic">
    <source media="(max-width: 820px)" srcset="{{ asset('img/r/s4-map'.$pic.'-m.webp') }}" width="401" height="874">
    <img src="{{ asset('img/r/s4-map'.$pic.'-1280.webp') }}"
         srcset="{{ asset('img/r/s4-map'.$pic.'-960.webp') }} 960w, {{ asset('img/r/s4-map'.$pic.'-1280.webp') }} 1280w, {{ asset('img/r/s4-map'.$pic.'-1920.webp') }} 1920w"
         sizes="62vw" width="1920" height="1080" alt="{{ __('v2.alt_map') }}" loading="lazy" decoding="async">
  </picture>

  <section class="sec" id="s6" aria-labelledby="s6t">
    <div class="tx">
      <h2 class="rv" id="s6t">{!! __('v2.s6_h') !!}</h2>
      <dl class="stats rv">
        <div class="stat"><dt>{{ __('v2.s6_stats')[0] }}</dt><dd dir="ltr">+<span data-count="500">500</span></dd></div>
        <div class="stat"><dt>{{ __('v2.s6_stats')[1] }}</dt><dd dir="ltr">+<span data-count="20">20</span></dd></div>
        <div class="stat"><dt>{{ __('v2.s6_stats')[2] }}</dt><dd dir="ltr">2018</dd></div>
      </dl>
      <span class="pill badge rv"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12.5 3 3 5-6"/></svg>{{ __('v2.s6_badge') }}</span>

      <div class="revs rv" id="revs" role="region" aria-roledescription="carousel" aria-label="{{ __('v2.reviews_label') }}">
        <ul class="rev-track" id="revTrack">
          @foreach ($reviews as $i => $r)
          <li class="rev" aria-roledescription="slide" aria-label="{{ __('v2.reviews_slide', ['n' => $i + 1, 'total' => count($reviews)]) }}">
            <figure>
              <figcaption><span class="av" aria-hidden="true">{{ mb_substr($r['name'], 0, 1) }}</span><span><b>{{ $r['name'] }}</b><small>{{ $r['city'] }}</small></span><span class="stars" role="img" aria-label="{{ __('v2.stars') }}">★★★★★</span></figcaption>
              <blockquote>{{ $r['text'] }}</blockquote>
            </figure>
          </li>
          @endforeach
        </ul>
        <div class="rev-dots" id="revDots" role="group" aria-label="{{ __('v2.reviews_groups') }}"></div>
        @if (__('v2.reviews_note'))<p class="rev-note">{{ __('v2.reviews_note') }}</p>@endif
      </div>

      @include('v2.partials.go')
    </div>
  </section>
</div>
