@extends('layouts.site')

@push('head')
<link rel="preload" as="image" href="{{ $asset('img/hero-1080x1920-poster.webp') }}" media="(max-width: 820px)" fetchpriority="high">
<link rel="preload" as="image" href="{{ $asset('img/hero-1920-poster.webp') }}" media="(min-width: 821px)" fetchpriority="high">
@endpush

@section('body')
<section class="hero" id="top">
  <picture class="poster-wrap">
    <source media="(max-width: 820px)" srcset="{{ $asset('img/hero-1080x1920-poster.webp') }}">
    <img class="poster" fetchpriority="high" src="{{ $asset('img/hero-1920-poster.webp') }}" alt="" width="1920" height="1012">
  </picture>
  <video id="vid" autoplay muted loop playsinline preload="metadata" aria-hidden="true" data-mobile="{{ $asset('video/hero-1080x1920.mp4') }}" data-desktop="{{ $asset('video/hero-1920.mp4') }}"></video>

  <div class="wrap top">
    <a class="wa-top" id="waTop" data-wa href="{{ $waLink }}" target="_blank" rel="noopener" aria-label="WhatsApp" data-ta="waLabel"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3.5 20.5l1.4-4.2A8.5 8.5 0 1 1 8 19.3z"/><path d="M9 8.6c.2 2.4 2.9 5.1 5.3 5.6l1.3-1.3 2 .9-.4 1.8c-3.9.4-8.4-3.8-8.6-7.8l1.8-.4.9 2z"/></svg><span class="t" data-t="waTop">تواصل مع مستشارينا الآن</span></a>
    <button class="lang" id="lang" type="button">English</button>
    <a class="brand" href="#top"><span class="w">Creative</span><span class="w">Mark</span><small>Creating The Future</small></a>
  </div>


  <div class="wrap hgrid">
    <div>
      <span class="pill"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"/><path d="m8.5 12 2.5 2.5 4.5-5"/></svg><span data-t="pill">شركة مرخصة من وزارة الاستثمار السعودية</span></span>
      <h1><span data-t="h1a">استلم شركتك في السعودية بملكية أجنبية</span> <span class="gold" data-t="h1b">100% خلال 25 يوم</span></h1>
      <p class="lead1" data-t="lead1">استلم ترخيصك الاستثماري والسجل التجاري لحد حسابك البنكي في 25 يوم</p>
      <p class="lead2" data-t="lead2">ومعك سنة كاملة من الخدمات التسويقية والمحاسبية مجاناً</p>
      <div class="chips">
        <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m5 12 5 5 9-10"/></svg><span data-t="c1">ترخيص استثماري</span></span>
        <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m5 12 5 5 9-10"/></svg><span data-t="c2">سجل تجاري</span></span>
        <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m5 12 5 5 9-10"/></svg><span data-t="c3">منصات حكومية</span></span>
        <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m5 12 5 5 9-10"/></svg><span data-t="c4">حساب بنكي</span></span>
      </div>
      <a class="btn cta" href="#form" data-t="fBtn">احجز استشارتك</a>
    </div>
  </div>

  <div class="ticker" aria-hidden="true"><div class="track" id="track"></div></div>
</section>

<section class="figs">
  <div class="wrap">
    <h3 data-t="since">خبرة مثبتة من 2018</h3>
    <div class="row">
      <div class="fig"><span class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="m12 3 9 5-9 5-9-5z"/><path d="m3 13 9 5 9-5"/></svg></span><div><b>{{ config('landing_content.companies_count') }}</b><span data-t="s1">شركة أسسناها</span></div></div>
      <div class="fig"><span class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="9" cy="8" r="3.2"/><circle cx="17" cy="9.5" r="2.5"/><path d="M3 20c0-3.6 2.7-6 6-6s6 2.4 6 6M14.5 20c.3-2.8 1.9-4.6 3.9-4.6S22 17.2 22 20"/></svg></span><div><b>+20</b><span data-t="s2">استشاري يتابع معك</span></div></div>
      <div class="fig"><span class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg></span><div><b data-t="s3n">سنة</b><span data-t="s3">خدمات ما بعد البيع</span></div></div>
    </div>
  </div>
</section>

<section class="journey">
  <img class="bgimg" src="{{ $asset('img/riyadh-library-night-1280.webp') }}" srcset="{{ $asset('img/riyadh-library-night-1280.webp') }} 1280w, {{ $asset('img/riyadh-library-night-2560.webp') }} 2560w" sizes="100vw" alt="" loading="lazy" decoding="async">
  <div class="wrap">
    <h2 class="h2" data-t="jT">رحلتنا معك في تأسيس شركتك</h2>
    <ol class="steps" id="steps"></ol>
    @if(! config('landing_content.reviews_are_samples') || config('landing_content.show_sample_reviews'))
    <h2 class="h2" data-t="rT">تقييمات عملائنا</h2>
    <div class="revs" id="revs"></div>
    @if(config('landing_content.reviews_are_samples'))
    <p class="sample" data-t="sample">تقييمات مثال من التصميم المرجعي — تُستبدل بتقييمات عملاء حقيقية (مع موافقتهم) قبل النشر.</p>
    @endif
    @endif
  </div>
</section>

<section class="book" id="book">
  <div class="wrap">
      <div class="card" id="form" aria-live="polite">
        <form id="bf" action="{{ route('leads.store') }}" method="post" novalidate>
          <h2><span data-t="fT">احجز استشارتك</span><small data-t="fS">مستشار تأسيس هيتواصل معاك على الواتساب</small></h2>
          <div class="f"><label for="nm" data-t="lName">الاسم الكامل</label><input id="nm" autocomplete="name" maxlength="80"></div>
          <div class="two">
            <div class="f"><label for="co" data-t="lCo">اسم شركتك</label><input id="co" autocomplete="organization" maxlength="100"></div>
            <div class="f"><label for="em" data-t="lEm">البريد الإلكتروني</label><input id="em" type="email" autocomplete="email" dir="ltr" maxlength="120"></div>
          </div>
          <div class="f"><label for="ph" data-t="lPh">رقم الجوال (واتساب)</label><input id="ph" class="phone" type="tel" inputmode="tel" autocomplete="tel" placeholder="+966 5X XXX XXXX" maxlength="18"></div>
          <div class="f"><label for="hasCo" data-t="lHas">هل لديك شركة مسجلة حالياً؟</label><select id="hasCo"><option value="" data-t="pick">اختر</option><option value="yes" data-t="yes">نعم</option><option value="no" data-t="no">لا</option></select></div>
          <div class="f"><label for="sub" data-t="lSub">هل لديك شركة ثانية مستحوذ عليها أو شركة تابعة؟</label><select id="sub"><option value="" data-t="pick">اختر</option><option value="yes" data-t="yes">نعم</option><option value="no" data-t="no">لا</option></select></div>
          <div class="two">
            <div class="f"><label for="city" data-t="lCity">ناوي تبدأ فين؟</label><select id="city"><option value="" data-t="pick">اختر</option><option value="riyadh" data-t="riyadh">الرياض</option><option value="jeddah" data-t="jeddah">جدة</option><option value="east" data-t="east">الدمام والخبر</option><option value="other" data-t="otherCity">مدينة أخرى</option><option value="undecided" data-t="undecided">لسه مش محدد</option></select></div>
            <div class="f"><label for="act" data-t="lAct">النشاط</label><select id="act"><option value="" data-t="pick">اختر</option><option value="services" data-t="a1">خدمات واستشارات</option><option value="tech" data-t="a2">تقنية وبرمجة</option><option value="trade" data-t="a3">تجارة</option><option value="industry" data-t="a4">صناعة</option><option value="food" data-t="a5">مطاعم وأغذية</option><option value="construction" data-t="a6">مقاولات وعقارات</option><option value="edu_health" data-t="a7">تعليم وصحة</option><option value="other" data-t="a8">نشاط آخر</option></select></div>
          </div>
          <div class="hp" aria-hidden="true"><label for="site">site</label><input id="site" tabindex="-1" autocomplete="off"></div>
          <div class="err" id="er" role="alert"></div>
          <button class="btn" id="sb" type="submit" data-t="fBtn">احجز استشارتك</button>
          <p class="fine" data-t="fine">بياناتك بتوصل لمستشارك بس، وبنستخدمها للتواصل معاك بخصوص طلبك.</p>
        </form>
        <div id="doneBox" hidden></div>
      </div>
  </div>
</section>

<footer>
  <div class="wrap">
    <a class="brand" href="#top"><span class="w">Creative</span><span class="w">Mark</span><small>Creating The Future</small></a>
    @include('partials.social')
    @php($links = config('landing.links'))
    <div class="links">
      @isset($links['profile'])<a href="{{ $links['profile'] }}" target="_blank" rel="noopener" data-t="lnkProfile">ملف الشركة (PDF)</a>@endisset
      @isset($links['site'])<a href="{{ $links['site'] }}" target="_blank" rel="noopener" data-t="lnkSite">موقعنا</a>@endisset
      @isset($links['check'])<a href="{{ $links['check'] }}" target="_blank" rel="noopener" data-t="lnkCheck">اختبار جاهزية الاستثمار</a>@endisset
      <a href="{{ route('privacy') }}" data-t="privacy">سياسة الخصوصية</a>
    </div>
    <address class="contact">
      <a href="tel:{{ preg_replace('/[^\d+]/', '', config('landing.phone')) }}" dir="ltr">{{ config('landing.phone') }}</a>
      <span data-t="addr">{{ config('landing.address.ar') }}</span>
    </address>
    <small>© {{ date('Y') }} Creative Mark — <span data-t="city">الرياض، المملكة العربية السعودية</span></small>
  </div>
</footer>

<div class="fab">
  <a class="b" id="waFab" data-wa href="{{ $waLink }}" target="_blank" rel="noopener" aria-label="WhatsApp" data-ta="waLabel"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3.5 20.5l1.4-4.2A8.5 8.5 0 1 1 8 19.3z"/><path d="M9 8.6c.2 2.4 2.9 5.1 5.3 5.6l1.3-1.3 2 .9-.4 1.8c-3.9.4-8.4-3.8-8.6-7.8l1.8-.4.9 2z"/></svg></a>
  <a class="bub" id="bub" data-wa href="{{ $waLink }}" target="_blank" rel="noopener"><b id="bubT"></b><span id="bubS"></span></a>
</div>

<script type="application/json" id="cm-config">@json($clientConfig)</script>
@endsection

@push('scripts')
<script src="{{ $asset('assets/landing.js') }}" defer></script>
@endpush
