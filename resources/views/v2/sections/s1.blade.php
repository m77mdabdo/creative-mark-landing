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
      <a class="go rv" href="#s2"><span class="pulse" aria-hidden="true"></span><span class="shine" aria-hidden="true"></span>اعرف إزاي تبدأ
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5m6-6-6 6 6 6"/></svg>
      </a>
    </div>
  </section>
</div>
