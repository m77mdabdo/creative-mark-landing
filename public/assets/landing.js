/* Creative Mark landing — booking form, AR/EN switch, WhatsApp, pixels. No framework, no build step. */
(() => {
'use strict';
const CFG = JSON.parse(document.getElementById('cm-config').textContent);
const $ = id => document.getElementById(id);
const esc = s => String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
const wa = t => `https://wa.me/${CFG.wa}?text=${encodeURIComponent(t)}`;
const store = {
  get: (s, k, d) => { try { const v = s.getItem(k); return v == null ? d : JSON.parse(v); } catch (e) { return d; } },
  set: (s, k, v) => { try { s.setItem(k, JSON.stringify(v)); } catch (e) {} }
};
const LS = window.localStorage, SS = window.sessionStorage;

/* ---------------- text (Arabic is in the HTML, English here) ---------------- */
const EN = {
  waTop:'Talk to our consultants', pill:'Licensed by the Saudi Ministry of Investment', h1a:'Get your company in Saudi Arabia with', h1b:'100% foreign ownership in 25 days',
  lead1:'Your investment licence and commercial registration, all the way to your bank account, in 25 days', lead2:'Plus a full year of free marketing and accounting services',
  c1:'Investment licence', c2:'Commercial registration', c3:'Government platforms', c4:'Bank account',
  fT:'Confirm your consultation', fS:'A formation consultant will contact you on WhatsApp', lName:'Full name', lCo:'Company name', lEm:'Email', lPh:'Mobile (WhatsApp)',
  lHas:'Do you currently have a registered company?', lSub:'Do you have a second, acquired or subsidiary company?', lCity:'Where do you plan to start?', lAct:'Activity',
  pick:'Select', yes:'Yes', no:'No', riyadh:'Riyadh', jeddah:'Jeddah', east:'Dammam & Khobar', otherCity:'Another city', undecided:'Not decided yet',
  a1:'Services & consulting', a2:'Technology', a3:'Trading', a4:'Industry', a5:'Restaurants & food', a6:'Contracting & real estate', a7:'Education & health', a8:'Other',
  fBtn:'Confirm your consultation', cta:'Book your consultation', fine:'Your details go to your consultant only and are used to contact you about your request.',
  since:'Proven experience since 2018', s1:'companies founded', s2:'consultants with you', s3n:'1 year', s3:'after-sales services',
  jT:'Our journey with you to found your company', rT:'What our clients say', sample:'Sample reviews from the reference design, to be replaced with real client reviews (with consent) before launch.',
  city:'Riyadh, Saudi Arabia', privacy:'Privacy policy', waLabel:'WhatsApp',
  addr:CFG.addressEn, lnkProfile:'Company profile (PDF)', lnkSite:'Our website'
};
const AR = {}; document.querySelectorAll('[data-t]').forEach(el => AR[el.dataset.t] = el.textContent);
const TICK = {ar: ['معك سنة كاملة من الخدمات التسويقية والمحاسبية مجاناً', 'بـ 15,000 ريال فقط', 'بدون رسوم مخفية', 'شامل الحساب البنكي', 'ملكية أجنبية 100%', 'خلال 25 يوم'],
  en: ['A full year of free marketing and accounting services', 'Only SAR 15,000', 'No hidden fees', 'Bank account included', '100% foreign ownership', 'In 25 days']};
const STEPS = [
  ['حجز الاسم التجاري', 'Trade name reservation', '<circle cx="10.5" cy="10.5" r="5.5"/><path d="m15 15 5 5M8 10.5h5"/>'],
  ['استخراج ترخيص الاستثمار', 'Investment licence', '<path d="M6 3h9l4 4v14H6z"/><path d="M15 3v4h4"/><circle cx="12" cy="13" r="2.5"/><path d="m10.5 15.5-1 4 2.5-1.2 2.5 1.2-1-4"/>'],
  ['إعداد عقد التأسيس', 'Articles of association', '<path d="M6 3h9l4 4v14H6z"/><path d="M9 11h7M9 15h4"/><path d="m20 13-5 5-2 .5.5-2 5-5z"/>'],
  ['إصدار السجل التجاري', 'Commercial registration', '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M6 16c.5-1.5 1.6-2.3 3-2.3s2.5.8 3 2.3M14 10h4M14 13h4"/>'],
  ['الاشتراك في الغرفة التجارية', 'Chamber of commerce', '<circle cx="9" cy="8" r="3"/><circle cx="17" cy="9.5" r="2.4"/><path d="M3 20c0-3.5 2.7-6 6-6s6 2.5 6 6M14.5 20c.3-2.7 1.9-4.5 3.9-4.5S22 17.3 22 20"/>'],
  ['فتح ملف في مكتب العمل', 'Labour office file', '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V4h6v3M3 12h18"/>'],
  ['التسجيل في هيئة الزكاة والضريبة', 'ZATCA registration', '<path d="M19 5 5 19"/><circle cx="7" cy="7" r="2.5"/><circle cx="17" cy="17" r="2.5"/>'],
  ['استخراج الرقم الضريبي', 'VAT number', '<path d="M4 5v14M7 5v14M10 5v14M13 5v14M15 5v14M18 5v14M20 5v14"/>'],
  ['الاشتراك في منصة سبل', 'SPL registration', '<path d="M3 8l9-5 9 5v8l-9 5-9-5z"/><path d="M3 8l9 5 9-5M12 13v8"/>'],
  ['استخراج العنوان الوطني', 'National address', '<path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>'],
  ['التسجيل في منصات قوى ومقيم', 'Qiwa & Muqeem', '<circle cx="8" cy="8" r="3"/><circle cx="16" cy="8" r="3"/><path d="M2 20c0-3.3 2.7-6 6-6 1.6 0 3 .6 4 1.6 1-1 2.4-1.6 4-1.6 3.3 0 6 2.7 6 6"/>'],
  ['الاشتراك في منصة مدد الأساسية', 'Mudad (basic plan)', '<path d="m12 3 9 5-9 5-9-5z"/><path d="m3 13 9 5 9-5"/>'],
  ['فتح حساب بنكي للشركة', 'Company bank account', '<path d="M3 9h18L12 3z"/><path d="M5 9v9M9.5 9v9M14.5 9v9M19 9v9M3 21h18"/>'],
  ['التعديل على عقد التأسيس', 'Amending the articles', '<path d="M20 11a8 8 0 0 0-14-5l-2 2M4 13a8 8 0 0 0 14 5l2-2"/><path d="M4 4v4h4M20 20v-4h-4"/>']
];
const BUB = {ar: [['احجز موعد مع مستشارك', 'كلّمنا على الواتساب دلوقتي'], ['عندك سؤال عن التأسيس؟', 'اسألنا على الواتساب'], ['شركتك خلال 25 يوم', 'كلّم مستشار تأسيس']],
  en: [['Book a consultant', 'Message us on WhatsApp now'], ['Questions about formation?', 'Ask us on WhatsApp'], ['Your company in 25 days', 'Talk to a formation consultant']]};
const MSG = {ar: 'السلام عليكم، عاوز أحجز استشارة لتأسيس شركة في السعودية.', en: 'Hello, I would like to book a consultation to set up a company in Saudi Arabia.'};
const LBL = {
  city: {riyadh: ['الرياض','Riyadh'], jeddah: ['جدة','Jeddah'], east: ['الدمام والخبر','Dammam & Khobar'], other: ['مدينة أخرى','Another city'], undecided: ['لسه مش محدد','Not decided yet']},
  act: {services: ['خدمات واستشارات','Services & consulting'], tech: ['تقنية وبرمجة','Technology'], trade: ['تجارة','Trading'], industry: ['صناعة','Industry'], food: ['مطاعم وأغذية','Restaurants & food'], construction: ['مقاولات وعقارات','Contracting & real estate'], edu_health: ['تعليم وصحة','Education & health'], other: ['نشاط آخر','Other']}
};
const ERR = {
  fields: ['كمّل الخانات المعلّمة باللون الأحمر (الجوال السعودي 05XXXXXXXX، وباقي الدول بكود الدولة +).', 'Please complete the highlighted fields (Saudi mobile: 05XXXXXXXX or +9665…; other countries with their code).'],
  check: ['راجع الخانات المعلّمة باللون الأحمر.', 'Please check the highlighted fields.'],
  bot: ['تعذّر الإرسال، حاول تاني بعد لحظات.', 'Could not send, please try again in a moment.'],
  failed: ['حصلت مشكلة في الإرسال، وطلبك اتحفظ وهيتبعت لوحده. ', 'Sending failed. Your request is saved and will be resent automatically. '],
  waNow: ['كلمنا على الواتساب دلوقتي', 'Message us on WhatsApp now'],
  sending: ['جاري الإرسال…', 'Sending…'],
  slow: ['لحظات… طلبك بيتبعت', 'Almost there… sending'],
  busy: ['زحمة حجوزات دلوقتي… خليك في الصفحة', 'Busy moment… please keep this page open']
};

let lang = store.get(LS, 'cm-lp-lang', 'ar') === 'en' ? 'en' : 'ar';
const isEn = () => lang === 'en';
const pick = pair => pair[isEn() ? 1 : 0];
const t = k => isEn() ? (EN[k] ?? AR[k]) : AR[k];

function render() {
  const html = document.documentElement;
  html.lang = lang; html.dir = isEn() ? 'ltr' : 'rtl';
  document.querySelectorAll('[data-t]').forEach(el => { el.textContent = t(el.dataset.t); });
  document.querySelectorAll('[data-ta]').forEach(el => { el.setAttribute('aria-label', t(el.dataset.ta) || 'WhatsApp'); });
  $('lang').textContent = isEn() ? 'العربية' : 'English';
  const items = TICK[lang].map(x => `<span>${esc(x)}</span>`).join('');
  $('track').innerHTML = items + items;
  $('steps').innerHTML = STEPS.map((s, i) => `<li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${s[2]}</svg><b><i>${i + 1}.</i> ${esc(isEn() ? s[1] : s[0])}</b></li>`).join('');
  if ($('revs')) $('revs').innerHTML = (CFG.reviews[lang] || []).map(r => `<figure class="rev" style="margin:0"><span class="q" aria-hidden="true">”</span><p>${esc(r)}</p><div class="st" role="img" aria-label="5/5">★★★★★</div></figure>`).join('');
  document.querySelectorAll('[data-wa]').forEach(a => a.href = wa(MSG[lang]));
  if (lastDone) showSuccess(lastDone.p, lastDone.id);
}
$('lang').addEventListener('click', () => { lang = isEn() ? 'ar' : 'en'; store.set(LS, 'cm-lp-lang', lang); render(); bubbles(true); });

/* ---------------- attribution: UTM + click ids, kept for the whole visit ---------------- */
const qs = new URLSearchParams(location.search);
const attr = store.get(SS, 'cm-attr', {});
['utm_source','utm_medium','utm_campaign','utm_content','utm_term'].forEach(k => { if (qs.get(k)) attr[k] = qs.get(k).slice(0, 150); });
const clickKey = ['fbclid','ttclid','ScCid','gclid'].find(k => qs.get(k));
if (clickKey) { attr.clickId = qs.get(clickKey).slice(0, 300); attr.clickKey = clickKey; }
if (!('referrer' in attr)) attr.referrer = document.referrer.slice(0, 500);
if (!attr.landing) attr.landing = location.href.slice(0, 500);
store.set(SS, 'cm-attr', attr);

function detectSource() {
  const s = (attr.utm_source || '').toLowerCase(), k = attr.clickKey;
  if (k === 'fbclid' || /facebook|instagram|meta|\bfb\b|\big\b/.test(s)) return 'meta';
  if (k === 'ScCid' || /snap/.test(s)) return 'snap';
  if (k === 'ttclid' || /tiktok/.test(s)) return 'tiktok';
  if (k === 'gclid' || /google|adwords/.test(s)) return 'google';
  return s ? 'other' : 'direct';
}

/* ---------------- phone (spec 4.3 + Arabic-Indic digits) ---------------- */
function normPhone(raw) {
  raw = String(raw).replace(/[٠-٩]/g, d => d.charCodeAt(0) - 0x660).replace(/[۰-۹]/g, d => d.charCodeAt(0) - 0x6F0);
  const ph = raw.replace(/[^\d+]/g, ''), d = ph.replace(/\D/g, '');
  let p = '';
  if (ph.startsWith('+')) p = '+' + d;
  else if (/^05\d{8}$/.test(d)) p = '+966' + d.slice(1);
  else if (/^5\d{8}$/.test(d)) p = '+966' + d;
  else if (ph.startsWith('00')) p = '+' + d.slice(2);
  if (!/^\+\d{8,15}$/.test(p)) return '';
  if (p.startsWith('+966') && !/^\+9665\d{8}$/.test(p)) return '';
  return p;
}

/* ---------------- sending ---------------- */
// The page itself is cached and session-free; the token is fetched once someone starts the form.
let csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
let tokenReq = null;
function refreshToken() {
  tokenReq = tokenReq || fetch(CFG.tokenUrl, {credentials: 'same-origin', cache: 'no-store'})
    .then(r => r.json()).then(j => { csrf = j.token || csrf; }).catch(() => {}).finally(() => { tokenReq = null; });
  return tokenReq;
}
const ensureToken = () => csrf ? Promise.resolve() : refreshToken();
async function post(payload) {
  const ctrl = new AbortController(), timer = setTimeout(() => ctrl.abort(), 15000);
  try {
    const res = await fetch(CFG.endpoint, {
      method: 'POST', credentials: 'same-origin', signal: ctrl.signal,
      headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest'},
      body: JSON.stringify(payload)
    });
    let j = {}; try { j = await res.json(); } catch (e) {}
    return {status: res.status, j, retryAfter: Number(res.headers.get('Retry-After')) || 0};
  } finally { clearTimeout(timer); }
}
// Retries are spread out with random jitter, so a rush of visitors doesn't hit the server again all at once.
// The same clientId is sent every time, so a retry can never create a second booking.
async function send(payload, tries = 6) {
  for (let i = 0; i < tries; i++) {
    let wait = 0;
    try {
      await ensureToken();
      let r = await post(payload);
      if (r.status === 419) { await refreshToken(); r = await post(payload); }   // page open for hours: token expired
      if (r.j.ok) return r.j;
      if (r.j.error === 'invalid' || r.j.error === 'too_fast') return r.j;         // retrying won't help
      if (r.status === 429 && r.j.error === 'rate_limited') return {ok: false, error: 'network'}; // this visitor sent too many
      wait = r.retryAfter * 1000;                                                   // server busy: it says when to come back
    } catch (e) { /* network / timeout → retry */ }
    if (i < tries - 1) await new Promise(res => setTimeout(res, Math.max(wait, 1000 * 2 ** i) * (0.6 + Math.random() * 0.8)));
  }
  return {ok: false, error: 'network'};
}

/* offline queue: anything that failed is resent on the next visit or when the connection comes back */
const QUEUE = 'cm-lead-queue';
const queue = p => { const q = store.get(LS, QUEUE, []); if (!q.some(x => x.clientId === p.clientId)) q.push(p); store.set(LS, QUEUE, q.slice(-20)); };
let flushing = false, pendingNow = null; // pendingNow: this visit's booking waiting in the queue
async function flush() {
  if (flushing) return; flushing = true;
  try {
    const q = store.get(LS, QUEUE, []), left = [];
    for (const p of q) {
      const r = await send(p, 1);
      if (r.ok) {
        trackLead(r.id);
        if (pendingNow && pendingNow.clientId === p.clientId) { pendingNow = null; showSuccess(p, r.id); } // same visit: show the confirmation
      } else if (r.error === 'network') left.push(p);
    }
    store.set(LS, QUEUE, left);
  } finally { flushing = false; }
}
flush(); addEventListener('online', flush); setInterval(flush, 15000);

/* ---------------- pixels: Lead only after the server saved it, once per lead ---------------- */
function trackLead(id) {
  if (!id || id === 'ignored') return;
  const sent = store.get(LS, 'cm-tracked', []);
  if (sent.includes(id)) return;
  store.set(LS, 'cm-tracked', sent.concat(id).slice(-50));
  try { window.fbq && fbq('track', 'Lead', {content_name: 'consultation'}, {eventID: id}); } catch (e) {}
  try { window.snaptr && snaptr('track', 'SIGN_UP', {client_dedup_id: id}); } catch (e) {}
  try { window.ttq && ttq.track('SubmitForm', {event_id: id}); } catch (e) {}
  try { window.gtag && CFG.adsLabel && gtag('event', 'conversion', {send_to: CFG.adsLabel, transaction_id: id}); } catch (e) {}
}
document.addEventListener('click', e => {
  if (!e.target.closest('a[href^="https://wa.me/"]')) return;
  try { window.fbq && fbq('track', 'Contact'); } catch (er) {}
  try { window.ttq && ttq.track('Contact'); } catch (er) {}
  try { window.snaptr && snaptr('track', 'CUSTOM_EVENT_1'); } catch (er) {}
  try { window.gtag && gtag('event', 'contact', {method: 'whatsapp'}); } catch (er) {}
});

/* ---------------- form ---------------- */
const startedAt = Date.now();
const val = id => $(id).value.trim();
const mark = (id, bad) => { $(id).setAttribute('aria-invalid', bad ? 'true' : 'false'); return bad; };
const uuid = () => (crypto.randomUUID ? crypto.randomUUID() : 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => { const r = Math.random() * 16 | 0; return (c === 'x' ? r : (r & 3 | 8)).toString(16); }));
let sending = false, lastDone = null;
const btn = $('sb'), er = $('er');
const resetBtn = () => { sending = false; btn.disabled = false; btn.textContent = t('fBtn'); };

$('bf').addEventListener('focusin', () => ensureToken(), {once: true}); // token ready before they press the button
$('bf').addEventListener('submit', async e => {
  e.preventDefault();
  if (sending) return;                                    // double click
  const phone = normPhone(val('ph'));
  const bad = [
    mark('nm', val('nm').length < 2), mark('co', val('co').length < 2),
    mark('em', !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(val('em'))), mark('ph', !phone),
    mark('hasCo', !val('hasCo')), mark('sub', !val('sub')), mark('city', !val('city')), mark('act', !val('act'))
  ];
  if (bad.some(Boolean)) {
    er.textContent = pick(ERR.fields);
    document.querySelector('#bf [aria-invalid="true"]').focus();
    return;
  }

  const payload = {
    clientId: uuid(),
    name: val('nm'), company: val('co'), email: val('em'), phone,
    hasCo: val('hasCo'), sub: val('sub'), city: val('city'), act: val('act'),
    site: $('site').value, fillMs: Date.now() - startedAt,
    lang, source: detectSource(), page: (attr.landing || location.href).slice(0, 500),
    device: matchMedia('(max-width: 820px)').matches ? 'mobile' : 'desktop', ua: navigator.userAgent.slice(0, 300),
    utm_source: attr.utm_source, utm_medium: attr.utm_medium, utm_campaign: attr.utm_campaign, utm_content: attr.utm_content, utm_term: attr.utm_term,
    clickId: attr.clickId, referrer: attr.referrer
  };

  sending = true; er.textContent = '';
  btn.disabled = true; btn.textContent = pick(ERR.sending);

  // In a rush the server may take a while: tell people it is working so they don't leave.
  const slowT = setTimeout(() => { btn.textContent = pick(ERR.slow); }, 6000);
  const busyT = setTimeout(() => { btn.textContent = pick(ERR.busy); }, 20000);
  const r = await send(payload);
  clearTimeout(slowT); clearTimeout(busyT);
  if (r.ok) { showSuccess(payload, r.id); trackLead(r.id); return; }

  resetBtn();
  if (r.error === 'invalid') {
    (r.fields || []).forEach(f => { if ($(f)) mark(f, true); });
    er.textContent = pick(ERR.check);
    const first = document.querySelector('#bf [aria-invalid="true"]'); if (first) first.focus();
    return;
  }
  if (r.error === 'too_fast') { er.textContent = pick(ERR.bot); return; }
  queue(payload); pendingNow = payload;
  er.textContent = pick(ERR.failed);
  const a = document.createElement('a');
  a.href = wa((isEn() ? 'Hello, I am ' : 'السلام عليكم، أنا ') + payload.name);
  a.target = '_blank'; a.rel = 'noopener'; a.textContent = pick(ERR.waNow);
  er.appendChild(a);
});

function showSuccess(p, id) {
  lastDone = {p, id};
  const city = pick(LBL.city[p.city]), act = pick(LBL.act[p.act]);
  const msg = isEn()
    ? `Hello, I'm ${p.name} from ${p.company}. I booked a consultation to set up a company in Saudi Arabia (${act} — ${city}). Request no.: ${id}`
    : `السلام عليكم، أنا ${p.name} من ${p.company}. حجزت استشارة لتأسيس شركة في السعودية (${act} — ${city}). رقم الطلب: ${id}`;
  $('bf').hidden = true;
  const box = $('doneBox'); box.hidden = false;
  box.innerHTML = `<div class="done"><div class="ok"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg></div>
    <h2 tabindex="-1" id="doneT">${isEn() ? 'Your consultation is booked' : 'تم حجز استشارتك'}</h2>
    <p>${isEn() ? 'A consultant will contact you on WhatsApp soon.' : 'مستشارك هيتواصل معاك على الواتساب قريب.'}</p>
    <div class="recap"><div><span>${isEn() ? 'Name' : 'الاسم'}</span><b>${esc(p.name)}</b></div><div><span>${isEn() ? 'Activity' : 'النشاط'}</span><b>${esc(act)}</b></div><div><span>${isEn() ? 'City' : 'المدينة'}</span><b>${esc(city)}</b></div><div><span>${isEn() ? 'Request no.' : 'رقم الطلب'}</span><b dir="ltr">${esc(id)}</b></div></div>
    <a class="btn wa" href="${esc(wa(msg))}" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3.5 20.5l1.4-4.2A8.5 8.5 0 1 1 8 19.3z"/><path d="M9 8.6c.2 2.4 2.9 5.1 5.3 5.6l1.3-1.3 2 .9-.4 1.8c-3.9.4-8.4-3.8-8.6-7.8l1.8-.4.9 2z"/></svg>${isEn() ? 'Message your consultant now' : 'كلّم مستشارك دلوقتي'}</a></div>`;
  $('doneT').focus({preventScroll: true});
}

/* ---------------- floating WhatsApp: never on top of the form ---------------- */
{
  const fab = document.querySelector('.fab'), card = $('form');
  let formOnScreen = false, typing = false;
  const bar = $('mbar');   // phones: the pinned booking button steps aside on the form too
  let formEdge = false;   // any part of the form showing: the bar leaves before it can cover the first field
  const apply = () => { const away = formOnScreen || typing; fab.classList.toggle('away', away); if (bar) bar.classList.toggle('away', away || formEdge); };
  // The hero button that leads to the form gets the same room (the top WhatsApp link stays visible there).
  const cta = document.querySelector('.cta'), seen = new Map();
  if ('IntersectionObserver' in window) {
    const onSeen = es => { es.forEach(e => seen.set(e.target, e.isIntersecting)); formOnScreen = [...seen.values()].some(Boolean); apply(); };
    new IntersectionObserver(onSeen, {rootMargin: '-15% 0px -15% 0px'}).observe(card);
    if (bar) new IntersectionObserver(es => { formEdge = es[0].isIntersecting; apply(); }).observe(card);
    if (cta) new IntersectionObserver(onSeen).observe(cta);   // any part of the button showing
  }
  card.addEventListener('focusin', () => { typing = true; apply(); });
  card.addEventListener('focusout', () => setTimeout(() => { typing = card.contains(document.activeElement); apply(); }, 50));
}

/* ---------------- WhatsApp bubble ---------------- */
const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
let bi = 0;
function bubbles(now) { const m = BUB[lang][bi % 3]; $('bubT').textContent = m[0]; $('bubS').textContent = m[1]; if (!now) bi++; $('bub').classList.add('on'); }
setTimeout(() => bubbles(), 2000);
if (!reduce) setInterval(() => { $('bub').classList.remove('on'); setTimeout(() => bubbles(), 400); }, 7000);

/* ---------------- video: only while visible; poster stays if autoplay is blocked ---------------- */
const v = $('vid');
// One video per screen shape: portrait 1080x1920 for phones, 1920x1012 for wider screens. Poster image stays until it plays.
const mq = matchMedia('(max-width: 820px)');
function pickVideo() {
  if (reduce) return;
  const want = mq.matches ? v.dataset.mobile : v.dataset.desktop;
  if (v.dataset.cur === want) return;
  v.dataset.cur = want; v.classList.remove('on'); v.src = want; v.load();
}
v.addEventListener('playing', () => v.classList.add('on'));
if (reduce) { v.removeAttribute('autoplay'); v.remove(); }
else {
  // The poster paints at once; the video starts only after the page has loaded, so it never delays the form.
  // Data-saver and 2G phones keep the poster.
  const net = navigator.connection || {};
  const lite = net.saveData || /(^|-)2g$/.test(net.effectiveType || '');
  const startVideo = () => { if (lite) return; pickVideo(); (mq.addEventListener ? mq.addEventListener('change', pickVideo) : mq.addListener(pickVideo)); };
  const later = () => ('requestIdleCallback' in window ? requestIdleCallback(startVideo, { timeout: 2500 }) : setTimeout(startVideo, 600));
  document.readyState === 'complete' ? later() : addEventListener('load', later, { once: true });
  if ('IntersectionObserver' in window) new IntersectionObserver(es => { es[0].isIntersecting ? v.play().catch(() => {}) : v.pause(); }).observe($('top'));
  else v.play().catch(() => {});
}

render();
})();
