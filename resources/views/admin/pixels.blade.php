@extends('admin.layout')
@section('title', 'البيكسلات')
@section('content')
@php
  $platforms = [
    'meta' => ['Meta (Facebook / Instagram)', 'Meta Pixel ID', '123456789012345', 'Events Manager ← Data sources ← اختار البيكسل ← الرقم تحت اسمه.', 'PageView · Lead · Contact'],
    'snap' => ['Snapchat', 'Snap Pixel ID', 'xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx', 'Ads Manager ← Events Manager ← اختار البيكسل ← Pixel ID.', 'PAGE_VIEW · SIGN_UP · CUSTOM_EVENT_1'],
    'tiktok' => ['TikTok', 'TikTok Pixel ID', 'C1A2B3C4D5E6F7G8H9I0', 'TikTok Ads Manager ← Tools ← Events ← Web Events ← اختار البيكسل ← ID.', 'Page · SubmitForm · Contact'],
  ];
@endphp
<main class="px-page">
  @if(session('ok'))<div class="flash" role="status">{{ session('ok') }}</div>@endif
  @if($errors->any())
    <div class="errors" role="alert"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
  @endif

  <p class="muted">حط الـ ID بس (مش الكود كله). سيب الخانة فاضية عشان تقفل البيكسل. أول ما تحفظ، الصفحة بتشتغل بيه على طول.</p>

  <form method="post" action="{{ route('admin.pixels.save') }}" class="px-form" novalidate>
    @csrf @method('put')

    @foreach($platforms as $key => [$title, $label, $ph, $where, $events])
      <section class="px-card">
        <header>
          <h2>{{ $title }}</h2>
          @if($px[$key])<span class="tag new">شغال</span>@else<span class="tag">مقفول</span>@endif
        </header>
        <label>{{ $label }}
          <input name="{{ $key }}" value="{{ old($key, $px[$key]) }}" placeholder="{{ $ph }}" dir="ltr" autocomplete="off" spellcheck="false"
                 @error($key) aria-invalid="true" @enderror>
        </label>
        <p class="hint">تلاقيه فين: {{ $where }}</p>
        <p class="hint">بيتبعت: <span dir="ltr">{{ $events }}</span> — الحجز بيتحسب بس لما يتحفظ فعلاً، والـ Contact لما حد يدوس واتساب.</p>
      </section>
    @endforeach

    <section class="px-card">
      <header>
        <h2>Google Ads</h2>
        @if($px['google_ads'] && $px['google_ads_label'])<span class="tag new">شغال</span>@else<span class="tag">مقفول</span>@endif
      </header>
      <div class="px-two">
        <label>Google Ads ID
          <input name="google_ads" value="{{ old('google_ads', $px['google_ads']) }}" placeholder="AW-123456789" dir="ltr" autocomplete="off" spellcheck="false"
                 @error('google_ads') aria-invalid="true" @enderror>
        </label>
        <label>Conversion label
          <input name="google_ads_label" value="{{ old('google_ads_label', $px['google_ads_label']) }}" placeholder="AbC-D_efGhIjK" dir="ltr" autocomplete="off" spellcheck="false"
                 @error('google_ads_label') aria-invalid="true" @enderror>
        </label>
      </div>
      <p class="hint">تلاقيه فين: Goals ← Conversions ← اعمل Conversion «Submit lead form» ← Tag setup ← Install the tag yourself. هتلاقي <bdi class="ltr">AW-123456789/AbC-D_efG</bdi> — ينفع تلزقه كله في خانة الـ ID وهو يفصلهم.</p>
    </section>

    <section class="px-card">
      <header>
        <h2>Google Analytics 4</h2>
        @if($px['ga4'])<span class="tag new">شغال</span>@else<span class="tag">مقفول</span>@endif
      </header>
      <label>Measurement ID
        <input name="ga4" value="{{ old('ga4', $px['ga4']) }}" placeholder="G-XXXXXXXXXX" dir="ltr" autocomplete="off" spellcheck="false"
               @error('ga4') aria-invalid="true" @enderror>
      </label>
      <p class="hint">تلاقيه فين: Admin ← Data streams ← اختار الـ Web stream ← Measurement ID.</p>
      <p class="hint">بيتبعت: <span dir="ltr">page_view · generate_lead · contact</span></p>
    </section>

    <section class="px-card">
      <header>
        <h2>Google Search Console</h2>
        @if($px['gsc'])<span class="tag new">متحط</span>@else<span class="tag">مقفول</span>@endif
      </header>
      <label>كود التحقق (HTML tag)
        <input name="gsc" value="{{ old('gsc', $px['gsc']) }}" placeholder='<meta name="google-site-verification" content="…">' dir="ltr" autocomplete="off" spellcheck="false"
               @error('gsc') aria-invalid="true" @enderror>
      </label>
      <p class="hint">تلاقيه فين: Search Console ← Add property ← URL prefix: <bdi class="ltr">https://consult.creativemaark.com</bdi> ← HTML tag. الزق الـ tag كله وهو ياخد الكود بس. بعد الحفظ دوس Verify، وبعدها Sitemaps ← <bdi class="ltr">sitemap.xml</bdi>.</p>
    </section>

    <div class="px-actions">
      <button class="btn solid" type="submit">حفظ</button>
      <a class="btn" href="{{ route('landing') }}" target="_blank" rel="noopener">افتح الصفحة</a>
    </div>
  </form>

  <p class="muted">للتأكد بعد الحفظ: افتح الصفحة واستخدم Meta Pixel Helper / Snap Pixel Helper / TikTok Pixel Helper / Google Tag Assistant، واعمل حجز تجربة.</p>
</main>
@endsection
