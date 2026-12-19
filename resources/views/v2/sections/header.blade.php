{{-- Fixed header: menu (page sections), booking link, logo. The gold line under it fills as the visitor scrolls. --}}
<header class="hdr" id="hdr">
  <div class="hdr-in">
    <button class="burger" id="burger" type="button" aria-label="أقسام الصفحة" aria-expanded="false" aria-controls="menu">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
    </button>
    <a class="hdr-cta" href="#s7">احجز استشارتك المجانية</a>
    <a class="logo" href="#s1" aria-label="Creative Mark"><img src="{{ asset('img/r/logo.svg') }}" alt="Creative Mark" width="160" height="69"></a>
  </div>
  <div class="progress" id="progress" aria-hidden="true"></div>
</header>

<div class="menu" id="menu" hidden>
  <nav class="menu-panel" aria-label="أقسام الصفحة">
    <button class="menu-close" id="menuClose" type="button" aria-label="إغلاق">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
    </button>
    @foreach ([['s1', 'البداية'], ['s2', 'ملكية 100%'], ['s3', 'التأسيس في 25 يوم'], ['s4', 'التكلفة'], ['s5', 'سنة مجاناً'], ['s6', 'ليه Creative Mark'], ['s7', 'احجز استشارتك']] as $i => [$id, $label])
      <a href="#{{ $id }}"><small>0{{ $i + 1 }}</small>{{ $label }}</a>
    @endforeach
  </nav>
</div>
