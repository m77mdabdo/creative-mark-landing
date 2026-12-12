"""Usage: python3 scripts/responsive_audit.py http://127.0.0.1:8010  (screenshots go to /tmp/resp)"""
"""Responsive audit: real Chrome, many devices, AR + EN. Measures overflow, clipped text, tiny text,
small tap targets, things outside the screen, and the floating WhatsApp button covering controls."""
import json, sys
from playwright.sync_api import sync_playwright
BASE = sys.argv[1]
DEVICES = [
  ('iPhone SE 1st', 320, 568, True), ('Galaxy S8', 360, 740, True), ('iPhone SE', 375, 667, True),
  ('iPhone 14', 390, 844, True), ('Pixel 7', 412, 915, True), ('iPhone 15 Pro Max', 430, 932, True),
  ('Phone landscape SE', 667, 375, True), ('Phone landscape 14', 844, 390, True), ('Fold folded', 280, 653, True),
  ('iPad mini', 768, 1024, True), ('iPad Air', 820, 1180, True), ('iPad landscape', 1024, 768, True), ('iPad Pro', 1024, 1366, True),
  ('Laptop 1280', 1280, 720, False), ('Laptop 1366', 1366, 768, False), ('Laptop 1440', 1440, 900, False),
  ('Desktop 1536', 1536, 864, False), ('Desktop 1920', 1920, 1080, False), ('2K 2560', 2560, 1440, False),
]
JS = r"""() => {
  const out = {}; const W = innerWidth;
  out.scrollW = document.documentElement.scrollWidth;
  const vis = el => { const s = getComputedStyle(el); const r = el.getBoundingClientRect();
    return s.display !== 'none' && s.visibility !== 'hidden' && +s.opacity > 0 && r.width > 0 && r.height > 0 && !el.closest('[hidden],.hp,[aria-hidden="true"]'); };
  const name = el => (el.id ? '#' + el.id : el.tagName.toLowerCase() + (el.className && typeof el.className === 'string' ? '.' + el.className.trim().split(/\s+/)[0] : '')) + ' "' + (el.innerText || el.getAttribute('aria-label') || el.value || '').trim().slice(0, 30) + '"';
  // outside horizontally
  out.offscreen = [...document.querySelectorAll('body *')].filter(el => { if (!vis(el)) return false; if (el.closest('.track,.marq,video,picture')) return false; const r = el.getBoundingClientRect(); return r.right > W + 1 || r.left < -1; }).slice(0, 8).map(name);
  // clipped text: a text box narrower than its content
  out.clipped = [...document.querySelectorAll('h1,h2,h3,p,a,button,label,span,small,li,div')].filter(el => vis(el) && el.children.length === 0 && el.scrollWidth > el.clientWidth + 2 && getComputedStyle(el).overflow !== 'visible' ).slice(0, 8).map(name);
  // tiny text
  out.tiny = [...new Set([...document.querySelectorAll('body *')].filter(el => vis(el) && el.childNodes.length && [...el.childNodes].some(n => n.nodeType === 3 && n.textContent.trim()) && parseFloat(getComputedStyle(el).fontSize) < 12 && !el.closest('.brand')).map(el => name(el) + ' ' + getComputedStyle(el).fontSize))].slice(0, 10);
  // tap targets
  out.smallTargets = [...document.querySelectorAll('a,button,input,select,textarea')].filter(el => vis(el)).filter(el => { const r = el.getBoundingClientRect(); return (r.height < 40 || r.width < 40) && !el.closest('footer .links') && el.tagName !== 'A' || (el.tagName === 'A' && r.height < 24); }).slice(0, 10).map(el => { const r = el.getBoundingClientRect(); return name(el) + ` ${Math.round(r.width)}x${Math.round(r.height)}`; });
  // form controls height
  out.fields = [...document.querySelectorAll('#bf input:not(#site),#bf select,#bf button')].filter(vis).map(el => Math.round(el.getBoundingClientRect().height));
  out.inputFont = [...document.querySelectorAll('#bf input:not(#site),#bf select')].filter(vis).map(el => parseFloat(getComputedStyle(el).fontSize));
  // hero / form above the fold
  const form = document.getElementById('bf'); const fr = form.getBoundingClientRect();
  out.formTop = Math.round(fr.top + scrollY); out.vh = innerHeight;
  const h1 = document.querySelector('h1'); out.h1 = h1 ? {top: Math.round(h1.getBoundingClientRect().top), size: getComputedStyle(h1).fontSize, lines: Math.round(h1.getBoundingClientRect().height / parseFloat(getComputedStyle(h1).lineHeight || 1))} : null;
  return out;
}"""
FAB_JS = r"""async () => {
  // scroll through the page; at each stop, does the floating button sit on top of any control?
  const fab = document.querySelector('.fab'); if (!fab) return [];
  document.documentElement.style.scrollBehavior = 'auto';
  const hits = new Set(); const H = document.documentElement.scrollHeight;
  for (let y = 0; y < H; y += Math.round(innerHeight / 3)) {
    scrollTo(0, y); await new Promise(r => setTimeout(r, 350));
    if (parseFloat(getComputedStyle(fab).opacity) < 0.1) continue;   // stepped aside
    const f = fab.querySelector('.b, a') || fab; const fr = f.getBoundingClientRect();
    for (const el of document.querySelectorAll('#bf input:not(#site),#bf select,#bf button,#bf label,a.btn,.cta,button')) {
      if (fab.contains(el)) continue; const r = el.getBoundingClientRect();
      if (r.width === 0) continue;
      const ix = Math.max(0, Math.min(r.right, fr.right) - Math.max(r.left, fr.left)), iy = Math.max(0, Math.min(r.bottom, fr.bottom) - Math.max(r.top, fr.top));
      if (ix * iy > 0.25 * fr.width * fr.height) hits.add((el.id || el.tagName) + '@' + y);
    }
  }
  scrollTo(0, 0); return [...hits].slice(0, 6);
}"""
res = {}
with sync_playwright() as p:
    b = p.chromium.launch(executable_path='/usr/bin/google-chrome')
    for (dn, w, h, mob) in DEVICES:
        for lang in ('ar', 'en'):
            ctx = b.new_context(viewport={'width': w, 'height': h}, is_mobile=mob, has_touch=mob, device_scale_factor=2 if mob else 1)
            ctx.add_init_script(f"try{{localStorage.setItem('cm-lp-lang',JSON.stringify('{lang}'))}}catch(e){{}}")
            pg = ctx.new_page(); errs = []
            pg.on('pageerror', lambda e: errs.append(str(e)))
            pg.goto(BASE + '/', wait_until='domcontentloaded', timeout=60000); pg.wait_for_timeout(1200)
            pg.evaluate("document.documentElement.style.scrollBehavior='auto'")
            r = pg.evaluate(JS)
            pg.screenshot(path=f'/tmp/resp/{w}x{h}-{lang}-top.png')
            if lang == 'ar': pg.screenshot(path=f'/tmp/resp/{w}x{h}-full.png', full_page=True)
            r['fabCovers'] = pg.evaluate(FAB_JS); r['jsErrors'] = errs
            res[f'{dn} {w}x{h} {lang}'] = r
            ctx.close()
    b.close()
json.dump(res, open('/tmp/resp/audit.json', 'w'), ensure_ascii=False, indent=1)
problems = 0
for k, r in res.items():
    issues = []
    if r['scrollW'] > int(k.split()[-2].split('x')[0]): issues.append(f"page wider than screen ({r['scrollW']})")
    for key in ('offscreen', 'clipped', 'tiny', 'smallTargets', 'fabCovers', 'jsErrors'):
        if r[key]: issues.append(f"{key}: {r[key]}")
    if any(f < 16 for f in r['inputFont']) and ' True' not in k: pass
    print(('OK   ' if not issues else 'FIX  ') + k + ('' if not issues else '\n      ' + '\n      '.join(issues)))
    print(f"      form top {r['formTop']}px / screen {r['vh']}px · h1 {r['h1']} · fields {sorted(set(r['fields']))} · input font {sorted(set(r['inputFont']))}")
    problems += bool(issues)
print(f'\n{len(res) - problems}/{len(res)} views clean')
