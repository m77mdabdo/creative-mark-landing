{{-- Chapter 2: Ministry of Investment building, held in place behind two sections (100% ownership, 25 days). --}}
<div class="chap" id="c2">
  <picture class="pic">
    <source media="(max-width: 820px)" srcset="{{ asset('img/r/s2-ministry-m.webp') }}" width="540" height="1076">
    <img src="{{ asset('img/r/s2-ministry-1280.webp') }}"
         srcset="{{ asset('img/r/s2-ministry-960.webp') }} 960w, {{ asset('img/r/s2-ministry-1280.webp') }} 1280w, {{ asset('img/r/s2-ministry-1920.webp') }} 1920w"
         sizes="62vw" width="1915" height="1076" alt="مبنى وزارة الاستثمار في الرياض ليلاً" loading="lazy" decoding="async">
  </picture>

  <section class="sec" id="s2" aria-labelledby="s2t">
    <div class="tx">
      <h2 class="rv" id="s2t">تعرف إنك تقدر تمتلك <br>شركتك بالكامل في السعودية؟</h2>
      <div class="big gold rv" dir="ltr"><span data-count="100">100</span>%</div>
      <span class="pill rv">ملكية أجنبية بدون شريك سعودي</span>
      @include('v2.partials.go')
    </div>
  </section>

  <section class="sec" id="s3" aria-labelledby="s3t">
    <div class="tx">
      <h2 class="rv" id="s3t">فاكر إن تأسيس شركتك في السعودية <br>إجراءات طويلة ومعقدة؟</h2>
      <div class="big rv"><span data-count="25" dir="ltr">25</span> يوم</div>
      <p class="sub rv">مدة التأسيس لشركتك</p>
      <ul class="boxes rv" aria-label="اللي بيتعمل خلال المدة دي">
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 20c.8-3.8 3.6-6 7-6s6.2 2.2 7 6"/></svg>رخصة الاستثمار</li>
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 3h7l4 4v14H7z"/><path d="M14 3v4h4M10 12h5M10 16h5"/></svg>السجل التجاري</li>
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9h18L12 3zM5 9v9M9.5 9v9M14.5 9v9M19 9v9M3 21h18"/></svg>الحساب البنكي</li>
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>الملفات الحكومية</li>
      </ul>
      @include('v2.partials.go')
    </div>
  </section>
</div>
