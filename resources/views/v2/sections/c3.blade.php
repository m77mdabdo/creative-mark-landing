{{-- Chapter 3: gold coins and a rising arrow before the Riyadh skyline, behind the price and the free year. --}}
<div class="chap" id="c3">
  <picture class="pic">
    <source media="(max-width: 820px)" srcset="{{ asset('img/r/s3-growth-m.webp') }}" width="540" height="1077">
    <img src="{{ asset('img/r/s3-growth-1280.webp') }}"
         srcset="{{ asset('img/r/s3-growth-960.webp') }} 960w, {{ asset('img/r/s3-growth-1280.webp') }} 1280w, {{ asset('img/r/s3-growth-1920.webp') }} 1920w"
         sizes="62vw" width="1918" height="1077" alt="عملات ذهبية وسهم صاعد أمام أفق الرياض" loading="lazy" decoding="async">
  </picture>

  <section class="sec" id="s4" aria-labelledby="s4t">
    <div class="tx">
      <h2 class="rv" id="s4t">طب، محتاج تدفع كام <br>عشان تبقى مستثمر؟</h2>
      <div class="price rv"><b data-count="15000" dir="ltr">15,000</b><span>ريال فقط</span></div>
      <ul class="checks rv">
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>لحد ما تاخد الحساب البنكي</li>
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>بدون رسوم مخفية</li>
      </ul>
      @include('v2.partials.go')
    </div>
  </section>

  <section class="sec" id="s5" aria-labelledby="s5t">
    <div class="tx">
      <h2 class="rv" id="s5t">هنساعدك في إنك تاخد</h2>
      <div class="free rv">سنة كاملة مجاناً</div>
      <ul class="chips rv">
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 11v2a2 2 0 0 0 2 2h1l4 4V5L6 9H5a2 2 0 0 0-2 2zM15 8a5 5 0 0 1 0 8M18 5a9 9 0 0 1 0 14"/></svg>الاستشارات التسويقية</li>
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8 7h8M8 11h2M11 11h2M14 11h2M8 15h2M11 15h2M14 15h2"/></svg>الاستشارات المحاسبية</li>
      </ul>
      <p class="lead rv">بناءً على خبرتنا في تأسيس الشركات، مش هنسيبك لوحدك. الاستشارات دي ضمن باقة خدماتك.</p>
      @include('v2.partials.go')
    </div>
  </section>
</div>
