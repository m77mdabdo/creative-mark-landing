/* Creative Mark redesign: the booking form. A booking counts only once the server has saved it; anything that
   fails to send waits on this device and is sent again, always with the same id, so it can never be saved twice. */
(() => {
'use strict';
const cfgEl = document.getElementById('cm-config'), form = document.getElementById('bk');
if (!cfgEl || !form) return;
const CFG = JSON.parse(cfgEl.textContent);
const $ = id => document.getElementById(id);
const esc = s => String(s ?? '').replace(/[&<>"']/g, m => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[m]));
const wa = t => `https://wa.me/${CFG.wa}?text=${encodeURIComponent(t)}`;
const store = {
  get: (s, k, d) => { try { const v = s.getItem(k); return v == null ? d : JSON.parse(v); } catch (e) { return d; } },
  set: (s, k, v) => { try { s.setItem(k, JSON.stringify(v)); } catch (e) {} }
};
const LS = window.localStorage, SS = window.sessionStorage;
let T = {};
try { T = JSON.parse($('cm-i18n').textContent) || {}; } catch (e) {}
const t = (k, v = {}) => String(T[k] || k).replace(/:(\w+)/g, (m, n) => (n in v ? v[n] : m));
const LANG = CFG.lang === 'en' ? 'en' : 'ar';

/* ---------- where the visitor came from (UTM + ad click ids), kept for the whole visit ---------- */
const qs = new URLSearchParams(location.search);
const attr = store.get(SS, 'cm-attr', {});
['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term'].forEach(k => { if (qs.get(k)) attr[k] = qs.get(k).slice(0, 150); });
const clickKey = ['fbclid', 'ttclid', 'ScCid', 'gclid'].find(k => qs.get(k));
if (clickKey) { attr.clickId = qs.get(clickKey).slice(0, 300); attr.clickKey = clickKey; attr.at = Date.now(); }
const cookie = n => { const m = document.cookie.match('(?:^|; )' + n + '=([^;]*)'); return m ? decodeURIComponent(m[1]).slice(0, 400) : undefined; };
if (!('referrer' in attr)) attr.referrer = document.referrer.slice(0, 500);
if (!attr.landing) attr.landing = location.href.slice(0, 500);
store.set(SS, 'cm-attr', attr);
const source = () => {
  const s = (attr.utm_source || '').toLowerCase(), k = attr.clickKey;
  if (k === 'fbclid' || /facebook|instagram|meta|\bfb\b|\big\b/.test(s)) return 'meta';
  if (k === 'ScCid' || /snap/.test(s)) return 'snap';
  if (k === 'ttclid' || /tiktok/.test(s)) return 'tiktok';
  if (k === 'gclid' || /google|adwords/.test(s)) return 'google';
  return s ? 'other' : 'direct';
};

/* ---------- phone: Saudi local numbers become +966; any other country needs its code. Arabic digits are fine ---------- */
function normPhone(raw) {
  raw = String(raw).replace(/[٠-٩]/g, d => d.charCodeAt(0) - 0x660).replace(/[۰-۹]/g, d => d.charCodeAt(0) - 0x6F0);
  const ph = raw.replace(/[^\d+]/g, ''), d = ph.replace(/\D/g, '');
  let p = '';
  if (ph.startsWith('+')) p = '+' + d;
  else if (/^05\d{8}$/.test(d)) p = '+966' + d.slice(1);
  else if (/^5\d{8}$/.test(d)) p = '+966' + d;
  else if (/^9665\d{8}$/.test(d)) p = '+' + d;
  else if (ph.startsWith('00')) p = '+' + d.slice(2);
  if (!/^\+\d{8,15}$/.test(p)) return '';
  if (p.startsWith('+966') && !/^\+9665\d{8}$/.test(p)) return '';
  return p;
}

/* ---------- sending: token on first touch, retries with jitter, offline queue ---------- */
let csrf = '', tokenReq = null;
const refreshToken = () => (tokenReq = tokenReq || fetch(CFG.tokenUrl, {credentials: 'same-origin', cache: 'no-store'})
  .then(r => r.json()).then(j => { csrf = j.token || csrf; }).catch(() => {}).finally(() => { tokenReq = null; }));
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
async function send(payload, tries = 6) {
  for (let i = 0; i < tries; i++) {
    let wait = 0;
    try {
      await ensureToken();
      let r = await post(payload);
      if (r.status === 419) { await refreshToken(); r = await post(payload); }   // page open for hours: token expired
      if (r.j.ok) return r.j;
      if (r.j.error === 'invalid' || r.j.error === 'too_fast') return r.j;          // sending again won't help
      if (r.status === 429 && r.j.error === 'rate_limited') return {ok: false, error: 'network'};
      wait = r.retryAfter * 1000;
    } catch (e) { /* network or timeout: try again */ }
    if (i < tries - 1) await new Promise(res => setTimeout(res, Math.max(wait, 1000 * 2 ** i) * (0.6 + Math.random() * 0.8)));
  }
  return {ok: false, error: 'network'};
}
const QUEUE = 'cm-lead-queue';
const queue = p => { const q = store.get(LS, QUEUE, []); if (!q.some(x => x.clientId === p.clientId)) q.push(p); store.set(LS, QUEUE, q.slice(-20)); };
let flushing = false, pendingNow = null;
async function flush() {
  if (flushing) return; flushing = true;
  try {
    const left = [];
    for (const p of store.get(LS, QUEUE, [])) {
      const r = await send(p, 1);
      if (r.ok) { track(r.id); if (pendingNow && pendingNow.clientId === p.clientId) { pendingNow = null; done(p, r.id); } }
      else if (r.error === 'network') left.push(p);
    }
    store.set(LS, QUEUE, left);
  } finally { flushing = false; }
}
flush(); addEventListener('online', flush); setInterval(flush, 15000);

/* ---------- ad pixels: "Lead" once per saved booking; "Contact" on every WhatsApp click ---------- */
function track(id) {
  if (!id || id === 'ignored') return;
  const sent = store.get(LS, 'cm-tracked', []);
  if (sent.includes(id)) return;
  store.set(LS, 'cm-tracked', sent.concat(id).slice(-50));
  try { window.fbq && fbq('track', 'Lead', {content_name: 'consultation'}, {eventID: id}); } catch (e) {}
  try { window.snaptr && snaptr('track', 'SIGN_UP', {client_dedup_id: id}); } catch (e) {}
  try { window.ttq && ttq.track('SubmitForm', {event_id: id}); } catch (e) {}
  try { window.gtag && CFG.adsLabel && gtag('event', 'conversion', {send_to: CFG.adsLabel, transaction_id: id}); } catch (e) {}
  try { window.gtag && CFG.ga4 && gtag('event', 'generate_lead', {send_to: CFG.ga4, transaction_id: id, lead_source: 'landing_form'}); } catch (e) {}
}
document.addEventListener('click', e => {
  if (!e.target.closest('a[href^="https://wa.me/"]')) return;
  try { window.fbq && fbq('track', 'Contact'); } catch (er) {}
  try { window.ttq && ttq.track('Contact'); } catch (er) {}
  try { window.snaptr && snaptr('track', 'CUSTOM_EVENT_1'); } catch (er) {}
  try { window.gtag && gtag('event', 'contact', {method: 'whatsapp'}); } catch (er) {}
});

/* ---------- the form ---------- */
const startedAt = Date.now();
const val = id => ($(id).value || '').trim();
const picked = name => (form.querySelector(`input[name="${name}"]:checked`) || {}).value || '';
const MSG = {nm: t('err_nm'), ph: t('err_ph'), hasCo: t('err_pick'), sub: t('err_pick'), start: t('err_start'), act: t('err_act')};
const setErr = (id, bad) => {
  const box = $(id), msg = $(id + '-e');
  box.setAttribute('aria-invalid', bad ? 'true' : 'false');
  box.closest('.f').classList.toggle('bad', bad);
  if (msg) msg.textContent = bad ? MSG[id] : '';
  return bad;
};
const checks = {
  nm: () => val('nm').length < 2,
  ph: () => !normPhone(val('ph')),
  hasCo: () => !picked('hasCo'), sub: () => !picked('sub'), start: () => !picked('start'),
  act: () => !val('act')
};
// a field is checked when the visitor leaves it, and its message clears as soon as it is right
['nm', 'ph'].forEach(id => {
  $(id).addEventListener('blur', () => { if (val(id)) setErr(id, checks[id]()); });
  $(id).addEventListener('input', () => { if ($(id).getAttribute('aria-invalid') === 'true') setErr(id, checks[id]()); });
});
['hasCo', 'sub', 'start'].forEach(id => $(id).addEventListener('change', () => setErr(id, false)));
$('act').addEventListener('change', () => setErr('act', false));

const btn = $('sb'), er = $('er'), BTN = btn.textContent;
let sending = false;
const busy = text => { btn.disabled = true; btn.classList.add('wait'); btn.textContent = text; };
const idle = () => { sending = false; btn.disabled = false; btn.classList.remove('wait'); btn.textContent = BTN; };
const uuid = () => (crypto.randomUUID ? crypto.randomUUID() : 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => { const r = Math.random() * 16 | 0; return (c === 'x' ? r : (r & 3 | 8)).toString(16); }));
const focusFirstBad = () => {
  const f = form.querySelector('[aria-invalid="true"]');
  if (!f) return;
  const target = f.tagName === 'FIELDSET' ? f.querySelector('input') : f;
  target.focus({preventScroll: true});
  f.scrollIntoView({block: 'center', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth'});
};

form.addEventListener('focusin', () => ensureToken(), {once: true});   // the token is ready before they press the button
form.addEventListener('submit', async e => {
  e.preventDefault();
  if (sending) return;
  const bad = Object.keys(checks).map(id => setErr(id, checks[id]()));
  if (bad.some(Boolean)) { er.textContent = t('err_fields'); focusFirstBad(); return; }

  const payload = {
    clientId: uuid(),
    name: val('nm'), phone: normPhone(val('ph')),
    hasCo: picked('hasCo'), sub: picked('sub'), start: picked('start'), act: val('act'),
    showName: $('showName').checked,
    site: $('site').value, fillMs: Date.now() - startedAt,
    lang: LANG, source: source(), page: (attr.landing || location.href).slice(0, 500),
    device: matchMedia('(max-width: 820px)').matches ? 'mobile' : 'desktop', ua: navigator.userAgent.slice(0, 300),
    utm_source: attr.utm_source, utm_medium: attr.utm_medium, utm_campaign: attr.utm_campaign, utm_content: attr.utm_content, utm_term: attr.utm_term,
    clickId: attr.clickId, referrer: attr.referrer,
    fbp: cookie('_fbp'), fbc: cookie('_fbc') || (attr.clickKey === 'fbclid' ? 'fb.1.' + (attr.at || Date.now()) + '.' + attr.clickId : undefined)
  };

  sending = true; er.textContent = '';
  busy(t('sending'));
  const slowT = setTimeout(() => busy(t('slow')), 6000);   // in a rush the server can be slow: they should not leave
  const r = await send(payload);
  clearTimeout(slowT);
  if (r.ok) { track(r.id); done(payload, r.id); return; }

  idle();
  if (r.error === 'invalid') {
    (r.fields || []).forEach(f => { if (checks[f]) setErr(f, true); });
    er.textContent = t('err_check');
    focusFirstBad();
    return;
  }
  if (r.error === 'too_fast') { er.textContent = t('err_fast'); return; }
  // no connection: the booking waits on this device and goes out by itself; WhatsApp is there right now
  queue(payload); pendingNow = payload;
  er.textContent = t('err_net');
  const a = document.createElement('a');
  a.href = wa(t('wa_hello', {name: payload.name}));
  a.target = '_blank'; a.rel = 'noopener'; a.textContent = t('open_wa');
  er.appendChild(a);
});

function done(p, id) {
  const first = p.name.split(/\s+/)[0];
  const actName = (T.activities || {})[p.act] || '';
  const startName = (T.starts || {})[p.start] || '';
  const msg = t('done_msg', {name: p.name, act: actName, start: startName, id});
  form.hidden = true;
  const box = $('doneBox');
  box.hidden = false;
  box.innerHTML = `<div class="done">
    <span class="done-ck"><svg viewBox="0 0 24 24" fill="none" stroke="#111" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg></span>
    <h3 tabindex="-1" id="doneT">${esc(t('done_h', {name: first}))}</h3>
    <p>${esc(t('done_p'))} <b dir="ltr">${esc(p.phone)}</b></p>
    <dl class="recap"><div><dt>${esc(t('r_id'))}</dt><dd dir="ltr">${esc(id)}</dd></div><div><dt>${esc(t('r_act'))}</dt><dd>${esc(actName)}</dd></div><div><dt>${esc(t('r_start'))}</dt><dd>${esc(startName)}</dd></div></dl>
    <a class="send wa" href="${esc(wa(msg))}" target="_blank" rel="noopener"><svg viewBox="0 0 32 32" fill="currentColor" aria-hidden="true"><path d="M16 3a13 13 0 0 0-11.2 19.6L3 29l6.6-1.7A13 13 0 1 0 16 3zm5.9 15.7c-.3-.2-1.9-1-2.2-1-.3-.1-.5-.2-.7.2l-1 1.2c-.2.2-.4.2-.7.1a8.8 8.8 0 0 1-4.4-3.8c-.3-.6.3-.5 1-1.7.1-.2 0-.4 0-.6l-1-2.4c-.3-.6-.5-.5-.7-.5h-.6c-.2 0-.6.1-.9.4-.3.3-1.1 1.1-1.1 2.7s1.2 3.2 1.3 3.4c.2.2 2.3 3.6 5.6 5 2.1.9 2.9 1 4 .8.6-.1 1.9-.8 2.2-1.5.3-.8.3-1.4.2-1.5-.1-.2-.3-.3-.6-.4z"/></svg>${esc(t('done_wa'))}</a>
    <p class="fine">${esc(t('done_fine'))}</p>
  </div>`;
  $('doneT').focus({preventScroll: true});
  box.scrollIntoView({block: 'center', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth'});
}

/* ---------- phones: the booking bar, WhatsApp and the notifications step aside while the visitor types ---------- */
form.addEventListener('focusin', () => document.body.classList.add('typing'));
form.addEventListener('focusout', () => setTimeout(() => {
  if (!form.contains(document.activeElement)) document.body.classList.remove('typing');
}, 60));
})();
