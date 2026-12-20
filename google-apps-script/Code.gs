/**
 * Creative Mark — Landing Leads & Sales workbook.
 *
 * Laravel saves every booking in MySQL first, then pushes batches here every minute (php artisan leads:sync-sheet).
 * A lead is marked "synced" in Laravel only after this script returns its id, so nothing is lost if Google is down.
 *
 * Tabs built by setup():
 *   Dashboard      live KPIs, tables and charts (formulas over Sales Tracker)
 *   Sales Tracker  one row per lead; sales team fills Assigned To / Sales Status / Sales Notes
 *   Sales Team     names here feed the "Assigned To" dropdown and the round-robin
 *   Raw Log        every field Laravel sends, untouched (UTMs, click id, page, user agent…)
 *
 * Setup:
 *   1) New Google Sheet → Extensions → Apps Script → paste this file → Save.
 *   2) Run setup() once and allow the permissions. It builds every tab and creates the shared SECRET
 *      (printed in the execution log as SHEETS_WEBHOOK_SECRET=… → paste that line into the landing page .env).
 *   3) (nothing else to configure)
 *   4) Deploy → New deployment → Web app → Execute as: Me · Who has access: Anyone → copy the /exec URL to SHEETS_WEBHOOK_URL.
 *   After ANY code edit: Deploy → Manage deployments → Edit → Version: New version (URL stays the same).
 */

const TZ = 'Asia/Riyadh';
const S = { dash: 'Dashboard', tracker: 'Sales Tracker', team: 'Sales Team', raw: 'Raw Log' };
const C = { black: '#0B0B0C', ink: '#141210', gold: '#C9A24B', gold2: '#E8C97A', gold3: '#F6E3A8', ivory: '#F7F3EA', line: '#E4D9BF', mut: '#6E665A', white: '#FFFFFF' };

const TRACKER_HEADERS = ['Lead ID', 'Created', 'Full Name', 'Phone', 'WhatsApp', 'Market', 'Email', 'Company',
  'Registered Co.', 'Other / Subsidiary Co.', 'City', 'Activity', 'Score', 'Quality', 'Source', 'Campaign', 'Ad',
  'Assigned To', 'Sales Status', 'Status Updated', 'Sales Notes', 'Duplicate?', 'Page Lang', 'Start'];
// 'Start' (the redesigned form's "ناوي تبدأ إمتى؟") is last so the columns of an existing sheet do not move.
const COL = {}; TRACKER_HEADERS.forEach((h, i) => COL[h] = i + 1);
// Column titles people see. Every landing-page form question is shown word for word, so each answer sits under its question.
const FORM_QUESTIONS = {
  'Full Name': 'الاسم الكامل', 'Company': 'اسم شركتك', 'Email': 'البريد الإلكتروني', 'Phone': 'رقم الجوال (واتساب)',
  'Registered Co.': 'هل لديك شركة مسجلة حالياً؟', 'Other / Subsidiary Co.': 'هل لديك شركة ثانية مستحوذ عليها أو شركة تابعة؟',
  'City': 'ناوي تبدأ فين؟', 'Activity': 'النشاط', 'Start': 'ناوي تبدأ إمتى؟'
};
const TITLES = TRACKER_HEADERS.map(h => FORM_QUESTIONS[h] || h);
const STATUSES = ['Not Contacted', 'Contacted', 'No Answer', 'Interested', 'Meeting Booked', 'Proposal Sent', 'Won', 'Not Interested', 'Unqualified'];
const POSITIVE = ['Interested', 'Meeting Booked', 'Proposal Sent', 'Won'];
const QUALITIES = ['Hot', 'Warm', 'Cold'];
const MARKETS = ['KSA', 'EG', 'Other'];
const CITIES = ['الرياض', 'جدة', 'الدمام والخبر', 'مدينة أخرى', 'لسه مش محدد'];
const ACTIVITIES = ['خدمات واستشارات', 'تقنية وبرمجة', 'تجارة', 'صناعة', 'مطاعم وأغذية', 'مقاولات وعقارات', 'تعليم وصحة', 'نشاط آخر'];
const SOURCES = ['meta', 'snap', 'tiktok', 'google', 'direct', 'other'];
const DEFAULT_TEAM = [['mohamed abdo', 'Sales Manager'], ['مرام', 'Sales Executive'], ['جني', 'Sales Executive'], ['هناء', 'Sales Executive']];
const TEAM_SLOTS = 10;

/* =====================================================================  setup  */
function setup() {
  const ss = SpreadsheetApp.getActive();
  ss.setSpreadsheetLocale('en_US');
  ss.setSpreadsheetTimeZone(TZ);
  const team = buildTeam_(ss);
  const tracker = buildTracker_(ss);
  buildRaw_(ss);
  const dash = buildDashboard_(ss);
  // tidy: order tabs, drop the default empty sheet
  [S.dash, S.tracker, S.team, S.raw].forEach((n, i) => { ss.setActiveSheet(ss.getSheetByName(n)); ss.moveActiveSheet(i + 1); });
  ss.getSheets().filter(sh => !Object.values(S).includes(sh.getName()) && sh.getLastRow() === 0 && sh.getLastColumn() === 0).forEach(sh => ss.deleteSheet(sh));
  ss.setActiveSheet(dash);
  SpreadsheetApp.flush();
  ensureSecret_();
}

/* The shared secret is created here, inside your Google account, so it never travels through chat or code.
   Copy it from the execution log (or run showSecret) into SHEETS_WEBHOOK_SECRET in the landing page .env. */
function ensureSecret_() {
  const props = PropertiesService.getScriptProperties();
  if (!props.getProperty('SECRET')) props.setProperty('SECRET', Utilities.getUuid().replace(/-/g, '') + Utilities.getUuid().replace(/-/g, ''));
  Logger.log('SHEETS_WEBHOOK_SECRET=' + props.getProperty('SECRET'));
}
function showSecret() { ensureSecret_(); }

function sheet_(ss, name) {
  return ss.getSheetByName(name) || ss.insertSheet(name);
}

function buildTeam_(ss) {
  const sh = sheet_(ss, S.team);
  sh.setRightToLeft(false);
  const fresh = sh.getLastRow() === 0;
  sh.getRange(2, 4, TEAM_SLOTS, 1).insertCheckboxes();
  if (fresh) {
    sh.getRange(1, 1, 1, 4).setValues([['Sales Member', 'Role', 'Phone / WhatsApp', 'Active']]);
    sh.getRange(2, 1, DEFAULT_TEAM.length, 2).setValues(DEFAULT_TEAM);
    sh.getRange(2, 4, DEFAULT_TEAM.length, 1).setValue(true);
  }
  sh.getRange(1, 1, 1, 4).setFontWeight('bold').setBackground(C.black).setFontColor(C.gold2).setFontFamily('Cairo');
  sh.getRange('F1').setValue('Add / rename your sales team in column A (up to ' + TEAM_SLOTS + '). Only ticked "Active" members get new leads automatically; the "Assigned To" dropdown updates by itself.')
    .setFontColor(C.mut).setWrap(true);
  sh.setColumnWidths(1, 1, 180); sh.setColumnWidths(2, 2, 160); sh.setColumnWidth(4, 80); sh.setColumnWidth(6, 380);
  sh.setFrozenRows(1);
  return sh;
}

function buildTracker_(ss) {
  const sh = sheet_(ss, S.tracker);
  const n = TRACKER_HEADERS.length;
  sh.getRange(1, 1, 1, n).setValues([TITLES]); // safe on re-run: only the title row is rewritten
  if (sh.getMaxColumns() < n) sh.insertColumnsAfter(sh.getMaxColumns(), n - sh.getMaxColumns());
  sh.setFrozenRows(1); sh.setFrozenColumns(3);
  sh.getRange(1, 1, 1, n).setFontWeight('bold').setBackground(C.black).setFontColor(C.gold2).setFontFamily('Cairo')
    .setHorizontalAlignment('center').setVerticalAlignment('middle').setWrap(true);
  sh.setRowHeight(1, 56);
  const body = sh.getRange(2, 1, sh.getMaxRows() - 1, n);
  body.setFontFamily('Cairo').setVerticalAlignment('middle');
  sh.getRange(2, COL['Lead ID'], sh.getMaxRows() - 1, 1).setNumberFormat('@');
  sh.getRange(2, COL['Phone'], sh.getMaxRows() - 1, 1).setNumberFormat('@');
  sh.getRange(2, COL['Created'], sh.getMaxRows() - 1, 1).setNumberFormat('yyyy-mm-dd hh:mm');
  sh.getRange(2, COL['Status Updated'], sh.getMaxRows() - 1, 1).setNumberFormat('dd mmm yyyy hh:mm');
  ['WhatsApp', 'Market', 'Score', 'Quality', 'Source', 'Registered Co.', 'Other / Subsidiary Co.', 'Duplicate?', 'Page Lang']
    .forEach(h => sh.getRange(2, COL[h], sh.getMaxRows() - 1, 1).setHorizontalAlignment('center'));

  const widths = { 'Lead ID': 150, 'Created': 130, 'Full Name': 170, 'Phone': 140, 'WhatsApp': 80, 'Market': 70, 'Email': 190,
    'Company': 170, 'Registered Co.': 150, 'Other / Subsidiary Co.': 190, 'City': 120, 'Activity': 140, 'Score': 60, 'Quality': 80,
    'Source': 75, 'Campaign': 130, 'Ad': 120, 'Assigned To': 130, 'Sales Status': 130, 'Status Updated': 135, 'Sales Notes': 260,
    'Duplicate?': 85, 'Page Lang': 70, 'Start': 130 };
  Object.keys(widths).forEach(h => sh.setColumnWidth(COL[h], widths[h]));

  // dropdowns
  const rows = sh.getMaxRows() - 1;
  sh.getRange(2, COL['Sales Status'], rows, 1).setDataValidation(
    SpreadsheetApp.newDataValidation().requireValueInList(STATUSES, true).setAllowInvalid(false).build());
  sh.getRange(2, COL['Assigned To'], rows, 1).setDataValidation(
    SpreadsheetApp.newDataValidation().requireValueInRange(ss.getSheetByName(S.team).getRange('A2:A' + (TEAM_SLOTS + 1)), true).setAllowInvalid(true).build());

  // colours
  const q = sh.getRange(2, COL['Quality'], rows, 1);
  const st = sh.getRange(2, COL['Sales Status'], rows, 1);
  const dup = sh.getRange(2, COL['Duplicate?'], rows, 1);
  const rule = (r, text, bg, fg) => SpreadsheetApp.newConditionalFormatRule().whenTextEqualTo(text).setBackground(bg).setFontColor(fg).setRanges([r]).build();
  sh.setConditionalFormatRules([
    rule(q, 'Hot', '#FBE3DC', '#B4452A'), rule(q, 'Warm', '#FCEFD6', '#9A6A12'), rule(q, 'Cold', '#E3ECF7', '#2F5D8A'),
    rule(st, 'Won', '#DDF3E4', '#1E7A43'), rule(st, 'Interested', '#FFF4D6', '#8A6A2A'), rule(st, 'Meeting Booked', '#FFF4D6', '#8A6A2A'),
    rule(st, 'Proposal Sent', '#FFF4D6', '#8A6A2A'), rule(st, 'No Answer', '#F1ECE2', '#6E665A'), rule(st, 'Contacted', '#EAF1FB', '#2F5D8A'),
    rule(st, 'Not Interested', '#F3E3E0', '#8F3B2B'), rule(st, 'Unqualified', '#EEEEEE', '#777777'),
    rule(dup, 'نعم', '#FBE3DC', '#B4452A'),
    SpreadsheetApp.newConditionalFormatRule().whenFormulaSatisfied('=AND($A2<>"",$R2="")').setBackground('#FFF8E6').setRanges([sh.getRange(2, COL['Assigned To'], rows, 1)]).build()
  ]);
  try { sh.getRange(1, 1, sh.getMaxRows(), n).applyRowBanding(SpreadsheetApp.BandingTheme.LIGHT_GREY, true, false); } catch (e) { /* already banded */ }
  if (!sh.getFilter()) sh.getRange(1, 1, sh.getMaxRows(), n).createFilter();
  return sh;
}

/* A sheet made before a column was added gets it (and its title) the first time a lead needs it. */
function ensureColumns_(tr) {
  const n = TRACKER_HEADERS.length;
  if (tr.getMaxColumns() < n) tr.insertColumnsAfter(tr.getMaxColumns(), n - tr.getMaxColumns());
  const head = tr.getRange(1, 1, 1, n).getValues()[0];
  head.forEach((v, i) => {   // only empty title cells are filled: titles someone renamed by hand stay as they are
    if (String(v) === '') tr.getRange(1, i + 1).setValue(TITLES[i]).setFontWeight('bold').setBackground(C.black).setFontColor(C.gold2)
      .setFontFamily('Cairo').setHorizontalAlignment('center').setVerticalAlignment('middle').setWrap(true);
  });
}

function buildRaw_(ss) {
  const sh = sheet_(ss, S.raw);
  sh.setFrozenRows(1);
  sh.getRange('A:Z').setNumberFormat('@');
  sh.setRightToLeft(true);
  return sh;
}

/* ---------------------------------------------------------------- dashboard */
function buildDashboard_(ss) {
  let sh = ss.getSheetByName(S.dash);
  if (sh) { sh.getCharts().forEach(c => sh.removeChart(c)); sh.getRange(1, 1, sh.getMaxRows(), sh.getMaxColumns()).breakApart(); sh.clear(); sh.clearConditionalFormatRules(); }
  else sh = ss.insertSheet(S.dash);
  sh.setHiddenGridlines(true);
  if (sh.getMaxColumns() < 14) sh.insertColumnsAfter(sh.getMaxColumns(), 14 - sh.getMaxColumns());
  if (sh.getMaxRows() < 110) sh.insertRowsAfter(sh.getMaxRows(), 110 - sh.getMaxRows());
  sh.getRange(1, 1, sh.getMaxRows(), sh.getMaxColumns()).setFontFamily('Cairo').setFontColor(C.ink).setBackground(C.white);
  sh.setColumnWidth(1, 24);
  for (let c = 2; c <= 13; c++) sh.setColumnWidth(c, 104);
  sh.setColumnWidth(14, 24);

  const T = "'" + S.tracker + "'!";
  const col = h => columnLetter_(COL[h]);
  const rng = h => T + '$' + col(h) + '$2:$' + col(h);
  const ID = rng('Lead ID'), Q = rng('Quality'), ST = rng('Sales Status'), AS = rng('Assigned To'), SC = rng('Score'),
    MK = rng('Market'), CR = rng('Created'), CI = rng('City'), AC = rng('Activity'), SO = rng('Source');
  const TOTAL = 'COUNTA(' + ID + ')';

  // header band
  sh.getRange('B1:M4').setBackground(C.black);
  sh.getRange('B2').setValue('Creative Mark  |  Landing Leads & Sales Dashboard').setFontSize(22).setFontWeight('bold').setFontColor(C.white);
  sh.getRange('B3').setFormula('="احجز استشارتك  •  Landing page form  •  Live  •  Updated "&TEXT(NOW(),"dd mmm yyyy, hh:mm")')
    .setFontSize(11).setFontColor(C.gold2);
  sh.getRange('B4:M4').setBackground(C.gold); sh.setRowHeight(4, 4); sh.setRowHeight(2, 46);

  // KPI cards: [label, formula, sub-formula]
  const kpis = [
    ['TOTAL LEADS', '=' + TOTAL, '="All form submissions"'],
    ['TODAY', '=COUNTIFS(' + CR + ',">="&TODAY())', '="Last 7 days: "&COUNTIFS(' + CR + ',">="&TODAY()-6)'],
    ['HOT LEADS', '=COUNTIF(' + Q + ',"Hot")', '=TEXT(IFERROR(COUNTIF(' + Q + ',"Hot")/' + TOTAL + ',0),"0%")&" score ≥ 70"'],
    ['INTERESTED', '=SUM(COUNTIF(' + ST + ',{"' + POSITIVE.join('","') + '"}))', '=TEXT(IFERROR(SUM(COUNTIF(' + ST + ',{"' + POSITIVE.join('","') + '"}))/' + TOTAL + ',0),"0%")&" positive status"'],
    ['WON', '=COUNTIF(' + ST + ',"Won")', '=TEXT(IFERROR(COUNTIF(' + ST + ',"Won")/' + TOTAL + ',0),"0.0%")&" close rate"'],
    ['UNASSIGNED', '=COUNTIFS(' + ID + ',"<>",' + AS + ',"")', '="Waiting for Sales Manager"']
  ];
  kpis.forEach((k, i) => {
    const c = 2 + i * 2;
    const box = sh.getRange(6, c, 3, 2);
    box.setBackground(C.ivory).setBorder(true, true, true, true, false, false, C.line, SpreadsheetApp.BorderStyle.SOLID);
    sh.getRange(6, c, 1, 2).merge().setValue(k[0]).setFontSize(9).setFontWeight('bold').setFontColor(C.mut).setHorizontalAlignment('center');
    sh.getRange(7, c, 1, 2).merge().setFormula(k[1]).setFontSize(28).setFontWeight('bold').setHorizontalAlignment('center')
      .setFontColor(i === 2 ? '#B4452A' : i === 4 ? '#1E7A43' : i === 5 ? '#9A6A12' : C.ink);
    sh.getRange(8, c, 1, 2).merge().setFormula(k[2]).setFontSize(9).setFontColor(C.mut).setHorizontalAlignment('center');
  });
  sh.getRange(6, 2, 1, 12).setBorder(true, null, null, null, null, null, C.gold, SpreadsheetApp.BorderStyle.SOLID_THICK);
  sh.setRowHeight(7, 48);

  // small tables
  const table = (row, colStart, title, headers, rows, widthCols) => {
    sh.getRange(row, colStart).setValue(title).setFontWeight('bold').setFontSize(12);
    const h = sh.getRange(row + 1, colStart, 1, headers.length);
    h.setValues([headers]).setBackground(C.black).setFontColor(C.gold2).setFontWeight('bold').setHorizontalAlignment('center');
    rows.forEach((r, i) => {
      r.forEach((v, j) => {
        const cell = sh.getRange(row + 2 + i, colStart + j);
        (typeof v === 'string' && v.charAt(0) === '=') ? cell.setFormula(v) : cell.setValue(v);
        if (j > 0) cell.setHorizontalAlignment('center');
      });
      if (i % 2) sh.getRange(row + 2 + i, colStart, 1, headers.length).setBackground(C.ivory);
    });
    sh.getRange(row + 1, colStart, rows.length + 1, headers.length).setBorder(true, true, true, true, false, false, C.line, SpreadsheetApp.BorderStyle.SOLID);
    return { row: row + 2, col: colStart, n: rows.length };
  };
  const cnt = (range, label) => '=COUNTIF(' + range + ',"' + label + '")';
  const pct = (cellA1) => '=IFERROR(' + cellA1 + '/' + TOTAL + ',0)';

  // row 10: quality / market / source
  const qRows = QUALITIES.map((q, i) => [q, cnt(Q, q), pct('C' + (12 + i))]);
  const tQ = table(10, 2, 'Lead quality', ['Quality', 'Leads', '%'], qRows);
  const mRows = MARKETS.map((m, i) => [m, cnt(MK, m), pct('G' + (12 + i)), '=IFERROR(ROUND(AVERAGEIF(' + MK + ',"' + m + '",' + SC + ')),"—")']);
  const tM = table(10, 6, 'Market (from phone code)', ['Market', 'Leads', '%', 'Avg Score'], mRows);
  const sRows = SOURCES.map((s, i) => [s, cnt(SO, s), pct('L' + (12 + i))]);
  const tS = table(10, 11, 'Ad source', ['Source', 'Leads', '%'], sRows);

  // row 20: city / activity
  const cRows = CITIES.map((c, i) => [c, cnt(CI, c), pct('C' + (22 + i))]);
  const tC = table(20, 2, 'Where do they want to start?', ['City', 'Leads', '%'], cRows);
  const aRows = ACTIVITIES.map((a, i) => [a, cnt(AC, a), pct('G' + (22 + i)), '=IFERROR(ROUND(AVERAGEIF(' + AC + ',"' + a + '",' + SC + ')),"—")']);
  const tA = table(20, 6, 'Activity', ['Activity', 'Leads', '%', 'Avg Score'], aRows);
  sh.getRange('F22:F29').setHorizontalAlignment('right');
  sh.getRange('B22:B26').setHorizontalAlignment('right');

  // row 32: pipeline + team
  const pRows = STATUSES.map((s, i) => [s,
    s === 'Not Contacted' ? '=COUNTIFS(' + ID + ',"<>",' + ST + ',"")+COUNTIF(' + ST + ',"Not Contacted")' : cnt(ST, s),
    pct('C' + (34 + i))]);
  const tP = table(32, 2, 'Sales pipeline', ['Sales Status', 'Leads', '%'], pRows);
  const teamRef = i => "'" + S.team + "'!$A$" + (2 + i);
  const tRows = [];
  for (let i = 0; i < TEAM_SLOTS; i++) {
    const r = 34 + i, nm = '$F' + r;
    tRows.push([
      '=IF(' + teamRef(i) + '="","",' + teamRef(i) + ')',
      '=IF(' + nm + '="","",COUNTIF(' + AS + ',' + nm + '))',
      '=IF(' + nm + '="","",COUNTIFS(' + AS + ',' + nm + ',' + ST + ',"<>",' + ST + ',"<>Not Contacted"))',
      '=IF(' + nm + '="","",SUM(COUNTIFS(' + AS + ',' + nm + ',' + ST + ',{"' + POSITIVE.join('","') + '"})))',
      '=IF(' + nm + '="","",COUNTIFS(' + AS + ',' + nm + ',' + ST + ',"Won"))',
      '=IF(' + nm + '="","",IFERROR(H' + r + '/G' + r + ',0))',
      '=IF(' + nm + '="","",IFERROR(I' + r + '/G' + r + ',0))',
      '=IF(' + nm + '="","",IFERROR(ROUND(AVERAGEIF(' + AS + ',' + nm + ',' + SC + ')),"—"))'
    ]);
  }
  const tT = table(32, 6, 'Sales team performance', ['Sales Member', 'Assigned', 'Contacted', 'Interested', 'Won', 'Contact %', 'Interest %', 'Avg Score'], tRows);

  // number formats
  ['D12:D14', 'H12:H14', 'M12:M17', 'D22:D26', 'H22:H29', 'D34:D42', 'K34:L43'].forEach(a => sh.getRange(a).setNumberFormat('0%'));
  sh.getRange('B12').setFontColor('#B4452A').setFontWeight('bold');
  sh.getRange('B13').setFontColor('#9A6A12').setFontWeight('bold');
  sh.getRange('B14').setFontColor('#2F5D8A').setFontWeight('bold');

  // charts (row 46+)
  sh.getRange('B45').setValue('Charts').setFontWeight('bold').setFontSize(14);
  const chart = (type, range, row, col, title, opts) => {
    let b = sh.newChart().setChartType(type).addRange(range).setPosition(row, col, 6, 6)
      .setOption('title', title).setOption('titleTextStyle', { color: C.ink, fontSize: 13, bold: true })
      .setOption('legend', { position: opts && opts.legend || 'none' }).setOption('width', 600).setOption('height', 300)
      .setOption('backgroundColor', C.white).setOption('fontName', 'Cairo');
    if (opts && opts.colors) b = b.setOption('colors', opts.colors);
    if (opts && opts.pieHole) b = b.setOption('pieHole', opts.pieHole);
    if (opts && opts.series) b = b.setOption('series', opts.series);
    sh.insertChart(b.build());
  };
  chart(Charts.ChartType.PIE, sh.getRange('B12:C14'), 46, 2, 'Lead quality (auto-scored)', { pieHole: 0.55, legend: 'right', colors: ['#B4452A', C.gold, '#2F5D8A'] });
  chart(Charts.ChartType.COLUMN, sh.getRange('F22:G29'), 46, 8, 'Leads by activity', { colors: [C.gold] });
  chart(Charts.ChartType.BAR, sh.getRange('B34:C42'), 62, 2, 'Sales pipeline — how many are interested?', { colors: [C.gold] });
  chart(Charts.ChartType.COLUMN, sh.getRange('F33:J43'), 62, 8, 'Sales team — assigned vs contacted vs interested vs won', { legend: 'top', colors: [C.black, '#7A92C8', C.gold, '#1E7A43'] });

  // scoring legend
  const r0 = 79;
  sh.getRange(r0, 2).setValue('How lead quality is scored (0–100)').setFontWeight('bold').setFontSize(12);
  const legend = [
    ['Base', 'Every booking starts at 20'],
    ['Registered company today?', 'Yes +25 • No 0'],
    ['Owns / partner in another company?', 'Yes +15 • No 0'],
    ['Where do they want to start?', 'A specific city +15 • Not decided yet +5'],
    ['Activity', 'Specific activity +10 • Other +5'],
    ['Phone', 'Saudi number (+966) +15 • Other countries +5'],
    ['Quality tiers', 'Hot ≥ 70  →  call within 1 hour   •   Warm 45–69  →  same day   •   Cold < 45  →  nurture on WhatsApp']
  ];
  legend.forEach((l, i) => {
    sh.getRange(r0 + 1 + i, 2, 1, 3).merge().setValue(l[0]).setFontWeight('bold');
    sh.getRange(r0 + 1 + i, 5, 1, 9).merge().setValue(l[1]).setFontColor(C.mut);
  });
  sh.getRange(r0 + 1, 2, legend.length, 12).setBorder(true, null, true, null, null, true, C.line, SpreadsheetApp.BorderStyle.SOLID);
  sh.setFrozenRows(4);
  return sh;
}

function columnLetter_(n) {
  let s = '';
  for (; n > 0; n = Math.floor((n - 1) / 26)) s = String.fromCharCode(65 + (n - 1) % 26) + s;
  return s;
}

/* ===================================================================== web app */
function doGet() {
  return json_({ ok: true, service: 'cm-leads', time: new Date().toISOString() });
}

function doPost(e) {
  let data;
  try { data = JSON.parse((e && e.postData && e.postData.contents) || '{}'); }
  catch (err) { return json_({ ok: false, error: 'bad_json' }); }

  const secret = PropertiesService.getScriptProperties().getProperty('SECRET');
  if (!secret || data.secret !== secret) return json_({ ok: false, error: 'unauthorized' });
  const leads = Array.isArray(data.leads) ? data.leads : [];
  if (!leads.length) return json_({ ok: true, codes: [] });

  const lock = LockService.getScriptLock();
  try { lock.waitLock(25000); } catch (err) { return json_({ ok: false, error: 'busy' }); }

  try {
    const ss = SpreadsheetApp.getActive();
    const tr = ss.getSheetByName(S.tracker);
    const raw = ss.getSheetByName(S.raw);
    if (!tr || !raw) return json_({ ok: false, error: 'run_setup_first' });

    // a retry after a lost response must not add the same lead twice
    const last = tr.getLastRow();
    const existing = new Set(last > 1 ? tr.getRange(2, 1, last - 1, 1).getValues().map(r => String(r[0])) : []);
    const fresh = leads.filter(l => l && l.id && !existing.has(String(l.id)));

    if (fresh.length) {
      const rows = fresh.map(l => {
        const row = new Array(TRACKER_HEADERS.length).fill('');
        const set = (h, v) => row[COL[h] - 1] = safe_(v);
        set('Lead ID', l.id); set('Full Name', l.name); set('Phone', l.phone); set('Market', l.market);
        set('Email', l.email); set('Company', l.company); set('Registered Co.', l.registered); set('Other / Subsidiary Co.', l.subsidiary);
        set('City', l.city); set('Activity', l.activity); set('Quality', l.quality); set('Source', l.source);
        set('Campaign', l.campaign); set('Ad', l.ad); set('Assigned To', nextRep_(ss)); set('Sales Status', 'Not Contacted');
        set('Duplicate?', l.duplicate); set('Page Lang', l.lang); set('Start', l.start);
        row[COL['Created'] - 1] = Utilities.parseDate(String(l.created), TZ, 'yyyy-MM-dd HH:mm:ss');
        row[COL['Score'] - 1] = Number(l.score) || 0;
        row[COL['WhatsApp'] - 1] = '=HYPERLINK("https://wa.me/' + String(l.phone || '').replace(/\D/g, '') + '","Chat ↗")';
        return row;
      });
      ensureColumns_(tr);
      const start = tr.getLastRow() + 1;
      tr.getRange(start, COL['Lead ID'], rows.length, 1).setNumberFormat('@');
      tr.getRange(start, COL['Phone'], rows.length, 1).setNumberFormat('@');
      tr.getRange(start, 1, rows.length, TRACKER_HEADERS.length).setValues(rows);

      // Raw Log: every field, as text
      const freshIds = new Set(fresh.map(l => String(l.id)));
      const rawRows = (data.rows || []).filter(r => freshIds.has(String(r[1]))).map(r => r.map(safe_));
      if (rawRows.length) {
        // first row, or new fields added at the end since the header was written: (re)write the header row
        if (Array.isArray(data.headers) && (raw.getLastRow() === 0 || raw.getLastColumn() < data.headers.length)) {
          if (raw.getMaxColumns() < data.headers.length) raw.insertColumnsAfter(raw.getMaxColumns(), data.headers.length - raw.getMaxColumns());
          if (raw.getLastRow() === 0) raw.appendRow(data.headers); else raw.getRange(1, 1, 1, data.headers.length).setValues([data.headers]);
          raw.getRange(1, 1, 1, data.headers.length).setFontWeight('bold').setBackground(C.black).setFontColor(C.gold2);
        }
        raw.getRange(raw.getLastRow() + 1, 1, rawRows.length, rawRows[0].length).setNumberFormat('@').setValues(rawRows);
      }
      SpreadsheetApp.flush();
    }
    return json_({ ok: true, codes: leads.map(l => String(l.id)) });
  } catch (err) {
    console.error(err);
    return json_({ ok: false, error: 'server' });
  } finally {
    lock.releaseLock();
  }
}

/* Sales Status changed by hand → stamp "Status Updated". (simple trigger, no setup needed) */
function onEdit(e) {
  const sh = e.range.getSheet();
  if (sh.getName() !== S.tracker || e.range.getRow() < 2) return;
  const c1 = e.range.getColumn(), c2 = c1 + e.range.getNumColumns() - 1;
  if (COL['Sales Status'] < c1 || COL['Sales Status'] > c2) return;
  sh.getRange(e.range.getRow(), COL['Status Updated'], e.range.getNumRows(), 1).setValue(new Date());
}

/* round-robin over ticked "Active" members of Sales Team */
function nextRep_(ss) {
  const sh = ss.getSheetByName(S.team);
  if (!sh || sh.getLastRow() < 2) return '';
  const reps = sh.getRange(2, 1, Math.min(TEAM_SLOTS, sh.getLastRow() - 1), 4).getValues()
    .filter(r => String(r[0]).trim() && r[3] === true).map(r => String(r[0]).trim());
  if (!reps.length) return '';
  const props = PropertiesService.getScriptProperties();
  const i = Number(props.getProperty('rr') || 0);
  props.setProperty('rr', String(i + 1));
  return reps[i % reps.length];
}

// A cell starting with = + - @ would run as a formula when opened: store it as text (phone numbers excepted).
function safe_(v) {
  const s = v == null ? '' : String(v);
  return /^[=+\-@\t\r]/.test(s) && !/^\+\d+$/.test(s) ? "'" + s : s;
}

function json_(o) {
  return ContentService.createTextOutput(JSON.stringify(o)).setMimeType(ContentService.MimeType.JSON);
}

/* Run from the editor to see a sample lead land in the tracker (marked TEST). */
function testInsert() {
  const now = Utilities.formatDate(new Date(), TZ, 'yyyy-MM-dd HH:mm:ss');
  const res = doPost({ postData: { contents: JSON.stringify({
    secret: PropertiesService.getScriptProperties().getProperty('SECRET'),
    leads: [{ id: 'CM-TEST-' + Date.now(), created: now, name: 'اختبار النظام', phone: '+966551234567', market: 'KSA', email: 'test@example.com',
      company: 'TEST — امسحني', registered: 'لا', subsidiary: 'لا', city: 'الرياض', activity: 'تقنية وبرمجة', score: 60, quality: 'Warm',
      source: 'direct', campaign: '', ad: '', duplicate: 'لا', lang: 'ar' }]
  }) } });
  Logger.log(res.getContent());
}
