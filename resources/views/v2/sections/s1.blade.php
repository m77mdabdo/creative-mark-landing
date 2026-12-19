{{-- Chapter 1: Kingdom Centre. The photo stays put while the text scrolls over it. --}}
<div class="chap" id="c1">
  <picture class="pic">
    <source media="(max-width: 820px)" srcset="{{ asset('img/r/s1-kingdom-m.webp') }}" width="540" height="1076">
    <img src="{{ asset('img/r/s1-kingdom-1280.webp') }}"
         srcset="{{ asset('img/r/s1-kingdom-960.webp') }} 960w, {{ asset('img/r/s1-kingdom-1280.webp') }} 1280w, {{ asset('img/r/s1-kingdom-1920.webp') }} 1920w"
         sizes="62vw" width="1920" height="1076" alt="برج المملكة في الرياض ليلاً" fetchpriority="high" decoding="async">
  </picture>
  <section class="sec" id="s1" aria-labelledby="s1t">
    <div class="tx">
      <h1 class="rv" id="s1t">عايز تستقر في السعودية <br>وتكون مستثمر هناك؟</h1>
      <p class="lead rv">إحنا معاك في رحلتك الاستثمارية في واحد من أسرع الأسواق نمواً في المنطقة، وفي كل خطوة لتأسيس شركتك في السعودية.</p>
      @include('v2.partials.go')
    </div>
  </section>
</div>
