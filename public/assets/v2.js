// Creative Mark redesign: menu, scroll progress, reveal-on-scroll, glowing buttons.
// Scroll work is batched into one animation frame and only writes a transform.
(() => {
  const $ = id => document.getElementById(id);
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  // the page's words for what the scripts write (Arabic or English, from the page itself)
  let T = {};
  try { T = JSON.parse($('cm-i18n').textContent) || {}; } catch (e) {}
  const t = (k, v = {}) => String(T[k] || k).replace(/:(\w+)/g, (m, n) => (n in v ? v[n] : m));
  document.documentElement.classList.add('js');

  /* menu */
  const menu = $('menu'), burger = $('burger');
  const openMenu = open => {
    menu.hidden = !open;
    burger.setAttribute('aria-expanded', String(open));
    document.body.style.overflow = open ? 'hidden' : '';
    (open ? menu.querySelector('a') : burger).focus({preventScroll: true});
  };
  burger.addEventListener('click', () => openMenu(true));
  $('menuClose').addEventListener('click', () => openMenu(false));
  menu.addEventListener('click', e => { if (e.target === menu || e.target.closest('a')) openMenu(false); });
  addEventListener('keydown', e => { if (e.key === 'Escape' && !menu.hidden) openMenu(false); });

  /* in-page links scroll to their section but keep the address clean (no #s7 in the URL bar).
     An address that arrives with a section (an ad linking to #s7) goes there, then loses the # too. */
  const cleanUrl = () => history.replaceState(history.state, '', location.pathname + location.search);
  document.addEventListener('click', e => {
    const a = e.target.closest('a[href^="#"]');
    if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    const id = a.getAttribute('href').slice(1);
    const target = id ? document.getElementById(id) : document.body;
    if (!target) return;
    e.preventDefault();
    target.scrollIntoView({block: 'start'});   // smooth or instant from the CSS, which honours reduced motion
    if (location.hash) cleanUrl();
  });
  if (location.hash && document.getElementById(location.hash.slice(1))) {
    addEventListener('load', () => { document.getElementById(location.hash.slice(1))?.scrollIntoView({block: 'start'}); cleanUrl(); }, {once: true});
  }

  /* gold line under the header follows the scroll. The page height is measured only when it can change
     (load, resize, content growing), never during scrolling, so each frame only writes a transform. */
  const bar = $('progress');
  let max = 1, queued = false;
  const measure = () => { max = Math.max(1, document.documentElement.scrollHeight - innerHeight); paint(); };
  const paint = () => { queued = false; bar.style.transform = `scaleX(${Math.min(1, scrollY / max)})`; };
  addEventListener('scroll', () => { if (!queued) { queued = true; requestAnimationFrame(paint); } }, {passive: true});
  addEventListener('resize', measure, {passive: true});
  addEventListener('load', measure);
  // ResizeObserver also reports once right after it starts, so no extra measuring (and forced layout) at startup
  if ('ResizeObserver' in window) new ResizeObserver(measure).observe(document.body); else measure();

  /* text rises in once, the first time it comes into view. The observer's first report says what is on screen
     when the page opens (that stays visible), without reading any position by hand, so nothing forces a layout. */
  if (!reduce && 'IntersectionObserver' in window) {
    const first = new WeakSet();
    const io = new IntersectionObserver(entries => entries.forEach(e => {
      const el = e.target;
      if (!first.has(el)) {
        first.add(el);
        if (e.isIntersecting) { io.unobserve(el); el.style.transitionDelay = ''; } else el.classList.add('pre');
        return;
      }
      if (e.intersectionRatio >= .2) {
        el.classList.remove('pre'); io.unobserve(el);
        el.addEventListener('transitionend', () => { el.style.transitionDelay = ''; }, {once: true});   // hover effects get no delay
      }
    }), {threshold: [0, .2]});
    document.querySelectorAll('.tx, .book-in').forEach(group => group.querySelectorAll('.rv').forEach((el, i) => {
      el.style.transitionDelay = (i * 90) + 'ms';
      io.observe(el);
    }));
  }

  /* figures count up once, the first time they come into view (the real value is already in the page) */
  if (!reduce && 'IntersectionObserver' in window) {
    const countUp = el => {
      const to = +el.dataset.count, t0 = performance.now(), dur = 1300;
      const step = t => {
        const k = Math.min(1, (t - t0) / dur);
        el.textContent = String(Math.round(to * (1 - (1 - k) ** 3))).replace(/\B(?=(\d{3})+(?!\d))/g, ',');   // 15,000 (no Intl: its first call is slow on phones)
        if (k < 1) requestAnimationFrame(step);
      };
      el.textContent = '0';
      requestAnimationFrame(step);
    };
    const counters = new IntersectionObserver(es => es.forEach(e => {
      if (!e.isIntersecting) return;
      counters.unobserve(e.target);
      countUp(e.target);
    }), {threshold: .6});
    document.querySelectorAll('[data-count]').forEach(el => {
      el.style.display = 'inline-block';
      el.style.minWidth = el.textContent.length + 'ch';   // the width holds steady while the digits change
      counters.observe(el);
    });
  }

  /* the flashing stops while the visitor scrolls and comes back once they have been still for a moment */
  // Only the buttons get the 'quiet' class, so starting and stopping a scroll restyles a few elements, not the page.
  const buttons = [...document.querySelectorAll('.go')];
  let still, quiet = false;
  addEventListener('scroll', () => {
    if (!quiet) { quiet = true; buttons.forEach(b => b.classList.add('quiet')); }
    clearTimeout(still);
    still = setTimeout(() => { quiet = false; buttons.forEach(b => b.classList.remove('quiet')); }, 450);
  }, {passive: true});

  /* phones: the booking bar and the WhatsApp button step aside while the form itself is on screen */
  const form = $('formBox'), dock = $('dock'), wa = $('waFab');
  if (form && 'IntersectionObserver' in window) {
    new IntersectionObserver(es => es.forEach(e => {
      dock && dock.classList.toggle('away', e.isIntersecting);
      wa && wa.classList.toggle('away', e.isIntersecting);
    }), {threshold: .15}).observe(form);
  }

  /* booking buttons flash while they are fully on screen (the booking bar always, while it is shown) */
  if ('IntersectionObserver' in window) {
    const glow = new IntersectionObserver(es => es.forEach(e => e.target.classList.toggle('lit', e.isIntersecting)), {threshold: .9});
    document.querySelectorAll('.sec .go').forEach(b => glow.observe(b));
    dock && dock.querySelector('.go').classList.add('lit');
  }
  /* client reviews. Wide screens: four at a time, the next four every 10 s (or the dot clicked).
     Phones: the row glides on its own without stopping; a finger on it holds it, and it rests while off screen
     or in a hidden tab. With reduced motion phones get a plain row to swipe. */
  const revs = $('revs'), track = $('revTrack');
  if (revs && track) {
    const cards = [...track.children], per = 4, pages = Math.ceil(cards.length / per), dots = $('revDots');
    const phone = matchMedia('(max-width: 820px)');
    let page = 0, timer = null, seen = false, held = false, resumeT;
    revs.classList.add('js');
    const showPage = n => {
      page = (n + pages) % pages;
      cards.forEach((c, i) => c.classList.toggle('on', Math.floor(i / per) === page));
      [...dots.children].forEach((d, i) => { d.classList.toggle('on', i === page); d.setAttribute('aria-current', i === page ? 'true' : 'false'); });
    };
    dots.innerHTML = Array.from({length: pages}, (_, i) => `<button type="button" aria-label="${t('dots', {a: i * per + 1, b: Math.min(cards.length, (i + 1) * per)})}"></button>`).join('');
    dots.addEventListener('click', e => {   // a dot shows its four reviews and restarts the 10 s count
      const b = e.target.closest('button'); if (!b) return;
      showPage([...dots.children].indexOf(b)); run();
    });
    if (!reduce) {   // the copy that follows the originals in the phone row; screen readers and the keyboard skip it
      cards.forEach(c => { const k = c.cloneNode(true); k.classList.add('clone'); k.classList.remove('on'); k.setAttribute('aria-hidden', 'true'); k.inert = true; track.appendChild(k); });
    }
    const fit = () => {
      revs.style.removeProperty('--rh');
      if (phone.matches) {   // same speed on every phone: about 38 px a second
        if (!reduce) revs.style.setProperty('--dur', Math.round(track.scrollWidth / 2 / 38) + 's');
        return;
      }
      cards.forEach(c => c.classList.add('on'));   // every page gets the tallest card's height, so the button below never jumps
      const h = Math.max(...cards.map(c => c.getBoundingClientRect().height));
      revs.style.setProperty('--rh', Math.ceil(h) + 'px');
      showPage(page);
    };
    const tick = () => {
      track.classList.add('fade');
      setTimeout(() => { showPage(page + 1); track.classList.remove('fade'); }, 450);
    };
    const run = () => {
      clearInterval(timer); timer = null;
      const marquee = phone.matches && !reduce;
      revs.classList.toggle('marquee', marquee);
      revs.classList.toggle('paused', marquee && (!seen || held || document.hidden));
      if (marquee || reduce || !seen || held || document.hidden) return;
      timer = setInterval(tick, 10000);
    };
    showPage(0);
    run();
    addEventListener('load', fit);
    if (document.fonts) document.fonts.ready.then(fit);
    let rz; addEventListener('resize', () => { clearTimeout(rz); rz = setTimeout(() => { run(); fit(); }, 200); }, {passive: true});
    phone.addEventListener && phone.addEventListener('change', () => { run(); fit(); });
    document.addEventListener('visibilitychange', run);
    const hold = () => { held = true; clearTimeout(resumeT); run(); };
    const release = () => { clearTimeout(resumeT); resumeT = setTimeout(() => { held = false; run(); }, phone.matches ? 1200 : 5000); };
    track.addEventListener('touchstart', hold, {passive: true});
    track.addEventListener('touchend', release, {passive: true});
    track.addEventListener('touchcancel', release, {passive: true});
    // the mouse holds the four on wide screens only (a tap on a phone fires mouseenter with no mouseleave after it)
    revs.addEventListener('mouseenter', () => { if (!phone.matches) hold(); });
    revs.addEventListener('mouseleave', () => { if (!phone.matches) release(); });
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(es => { seen = es[0].isIntersecting; run(); }, {threshold: .1}).observe(revs);
    } else seen = true;
  }

  /* booking notifications: new bookings (first name, city, real time) first, then earlier clients without a time.
     One every 10 s, shown for 5 s; none while the menu is open or the form is on screen; × hides them for the visit. */
  const toast = $('toast');
  if (toast) {
    let past = [];
    try { past = JSON.parse($('pastBookings').textContent) || []; } catch (e) {}
    for (let i = past.length - 1; i > 0; i--) { const j = Math.floor(Math.random() * (i + 1)); [past[i], past[j]] = [past[j], past[i]]; }
    let off = false, fresh = [], shown = new Set(), p = 0, formOn = false;
    try { off = sessionStorage.getItem('cm-toast-off') === '1'; } catch (e) {}
    const ago = s => {
      const m = Math.floor(s / 60), h = Math.floor(m / 60);
      if (m < 1) return t('now');
      if (m < 60) return m === 1 ? t('min1') : m === 2 ? t('min2') : t(m <= 10 ? 'mins_few' : 'mins_many', {n: m});
      return h === 1 ? t('hour1') : h === 2 ? t('hour2') : t(h <= 10 ? 'hours_few' : 'hours_many', {n: h});
    };
    const load = () => {
      const url = document.body.dataset.activity;
      if (!url || !window.fetch) return;
      const t0 = Date.now();
      fetch(url, {headers: {Accept: 'application/json'}}).then(r => r.ok ? r.json() : null).then(d => {
        if (!d || !Array.isArray(d.items)) return;
        fresh = d.items.filter(i => i && typeof i.n === 'string').map(i => ({n: i.n, c: i.c, at: t0 - (+i.s || 0) * 1000}));
      }).catch(() => {});
    };
    const next = () => {
      const f = fresh.find(i => !shown.has(i.n + i.at));
      if (f) { shown.add(f.n + f.at); const city = f.c && T.cities ? T.cities[f.c] : '';
        return {name: f.n, did: t('booked'), meta: (city ? city + ' · ' : '') + ago((Date.now() - f.at) / 1000)}; }
      if (!past.length) return null;
      const b = past[p++ % past.length];
      return {name: b.name, did: b.did, meta: b.city};
    };
    const show = () => {
      if (off || formOn || document.hidden || !menu.hidden) return;
      const it = next();
      if (!it) return;
      $('tName').textContent = it.name;
      $('tDid').textContent = it.did;
      $('tMeta').textContent = it.meta;
      toast.hidden = false;
      requestAnimationFrame(() => requestAnimationFrame(() => toast.classList.add('on')));
      setTimeout(() => toast.classList.remove('on'), 5000);
    };
    $('toastX').addEventListener('click', () => {
      off = true; toast.classList.remove('on');
      try { sessionStorage.setItem('cm-toast-off', '1'); } catch (e) {}
    });
    if (form && 'IntersectionObserver' in window) {
      new IntersectionObserver(es => { formOn = es[0].isIntersecting; if (formOn) toast.classList.remove('on'); }, {threshold: .15}).observe(form);
    }
    if (!off) {
      load();
      setInterval(load, 60000);
      setTimeout(() => { show(); setInterval(show, 10000); }, 4000);
    }
  }
})();
