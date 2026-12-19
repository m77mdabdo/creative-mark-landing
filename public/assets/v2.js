// Creative Mark redesign: menu, scroll progress, reveal-on-scroll, glowing buttons.
// Scroll work is batched into one animation frame and only writes a transform.
(() => {
  const $ = id => document.getElementById(id);
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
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

  /* gold line under the header follows the scroll. The page height is measured only when it can change
     (load, resize, content growing), never during scrolling, so each frame only writes a transform. */
  const bar = $('progress');
  let max = 1, queued = false;
  const measure = () => { max = Math.max(1, document.documentElement.scrollHeight - innerHeight); paint(); };
  const paint = () => { queued = false; bar.style.transform = `scaleX(${Math.min(1, scrollY / max)})`; };
  addEventListener('scroll', () => { if (!queued) { queued = true; requestAnimationFrame(paint); } }, {passive: true});
  addEventListener('resize', measure, {passive: true});
  addEventListener('load', measure);
  if ('ResizeObserver' in window) new ResizeObserver(measure).observe(document.body);
  measure();

  /* text rises in once, the first time it comes into view */
  if (!reduce && 'IntersectionObserver' in window) {
    const io = new IntersectionObserver(entries => entries.forEach(e => {
      if (!e.isIntersecting) return;
      e.target.classList.remove('pre');
      io.unobserve(e.target);
    }), {threshold: .2});
    // what is already on screen when the page opens stays visible: no delay before the visitor can read it
    document.querySelectorAll('.tx').forEach(tx => tx.querySelectorAll('.rv').forEach((el, i) => {
      if (el.getBoundingClientRect().top < innerHeight) return;
      el.classList.add('pre');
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
})();
