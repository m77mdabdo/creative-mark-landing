{{-- Chapter 4: the map of Saudi Arabia, behind "why us": figures, the ministry badge and client reviews. --}}
<div class="chap" id="c4">
  <picture class="pic">
    <source media="(max-width: 820px)" srcset="{{ asset('img/r/s4-map-m.webp') }}" width="401" height="874">
    <img src="{{ asset('img/r/s4-map-1280.webp') }}"
         srcset="{{ asset('img/r/s4-map-960.webp') }} 960w, {{ asset('img/r/s4-map-1280.webp') }} 1280w, {{ asset('img/r/s4-map-1920.webp') }} 1920w"
         sizes="62vw" width="1920" height="1080" alt="خريطة المملكة العربية السعودية" loading="lazy" decoding="async">
  </picture>

  <section class="sec" id="s6" aria-labelledby="s6t">
    <div class="tx">
      <h2 class="rv" id="s6t">ليه أكثر من 500 مستثمر <br>اختاروا Creative Mark؟</h2>
      <dl class="stats rv">
        <div class="stat"><dt>شركة أسسناها</dt><dd dir="ltr">+<span data-count="500">500</span></dd></div>
        <div class="stat"><dt>مستشار متخصص</dt><dd dir="ltr">+<span data-count="20">20</span></dd></div>
        <div class="stat"><dt>خبرة منذ</dt><dd dir="ltr">2018</dd></div>
      </dl>
      <span class="pill badge rv"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12.5 3 3 5-6"/></svg>شركة سعودية موثقة من وزارة الاستثمار</span>

      <div class="revs rv" id="revs" role="region" aria-roledescription="carousel" aria-label="آراء عملائنا">
        <ul class="rev-track" id="revTrack">
          @foreach ($reviews as $i => $r)
          <li class="rev" aria-roledescription="slide" aria-label="{{ $i + 1 }} من {{ count($reviews) }}">
            <figure>
              <figcaption><span class="av" aria-hidden="true">{{ mb_substr($r['name'], 0, 1) }}</span><span><b>{{ $r['name'] }}</b><small>{{ $r['city'] }}</small></span><span class="stars" role="img" aria-label="5 من 5">★★★★★</span></figcaption>
              <blockquote>{{ $r['text'] }}</blockquote>
            </figure>
          </li>
          @endforeach
        </ul>
        <div class="rev-dots" id="revDots" role="group" aria-label="مجموعات الآراء"></div>
      </div>

      @include('v2.partials.go')
    </div>
  </section>
</div>
