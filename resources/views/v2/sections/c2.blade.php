{{-- Chapter 2: Ministry of Investment building, held in place behind two sections (100% ownership, 25 days). --}}
@php($pic = $lang === 'en' ? '-en' : '')   {{-- English: a copy prepared mirrored, see v2.css --}}
<div class="chap" id="c2">
  <picture class="pic">
    <source media="(max-width: 820px)" srcset="{{ asset('img/r/s2-ministry'.$pic.'-m.webp') }}" width="540" height="1076">
    <img src="{{ asset('img/r/s2-ministry'.$pic.'-1280.webp') }}"
         srcset="{{ asset('img/r/s2-ministry'.$pic.'-960.webp') }} 960w, {{ asset('img/r/s2-ministry'.$pic.'-1280.webp') }} 1280w, {{ asset('img/r/s2-ministry'.$pic.'-1920.webp') }} 1920w"
         sizes="62vw" width="1915" height="1076" alt="{{ __('v2.alt_ministry') }}" loading="lazy" decoding="async">
  </picture>

  <section class="sec" id="s2" aria-labelledby="s2t">
    <div class="tx">
      <h2 class="rv" id="s2t">{!! __('v2.s2_h') !!}</h2>
      <div class="big gold rv" dir="ltr"><span data-count="100">100</span>%</div>
      <span class="pill rv">{{ __('v2.s2_pill') }}</span>
      @include('v2.partials.go')
    </div>
  </section>

  <section class="sec" id="s3" aria-labelledby="s3t">
    <div class="tx">
      <h2 class="rv" id="s3t">{!! __('v2.s3_h') !!}</h2>
      <div class="big rv"><span data-count="25" dir="ltr">25</span> {{ __('v2.s3_days') }}</div>
      <p class="sub rv">{{ __('v2.s3_sub') }}</p>
      <ul class="boxes rv" aria-label="{{ __('v2.s3_boxes_label') }}">
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 20c.8-3.8 3.6-6 7-6s6.2 2.2 7 6"/></svg>{{ __('v2.s3_boxes')[0] }}</li>
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 3h7l4 4v14H7z"/><path d="M14 3v4h4M10 12h5M10 16h5"/></svg>{{ __('v2.s3_boxes')[1] }}</li>
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9h18L12 3zM5 9v9M9.5 9v9M14.5 9v9M19 9v9M3 21h18"/></svg>{{ __('v2.s3_boxes')[2] }}</li>
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>{{ __('v2.s3_boxes')[3] }}</li>
      </ul>
      @include('v2.partials.go')
    </div>
  </section>
</div>
