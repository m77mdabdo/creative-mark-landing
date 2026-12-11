/**
 * Creative Mark — Google Sheet receiver for the Laravel landing page.
 *
 * Laravel saves every lead in MySQL first, then pushes batches here (command: leads:sync-sheet, every minute).
 * A lead is marked "synced" in Laravel only after this script returns its code, so nothing is lost.
 *
 * Setup:
 *  1) New Google Sheet → Extensions → Apps Script → paste this file.
 *  2) Project Settings → Script properties → add  SECRET = <long random string>  (same value as SHEETS_WEBHOOK_SECRET in .env).
 *  3) Run setup() once and accept the permissions.
 *  4) Deploy → New deployment → Web app → Execute as: Me, Who has access: Anyone → copy the /exec URL into SHEETS_WEBHOOK_URL.
 *  After ANY edit: Deploy → Manage deployments → Edit → Version: New version (the URL stays the same).
 */
const SHEET = 'Leads';
const STATUS_COL = 24;  // X «الحالة»
const STATUSES = ['جديد', 'تم التواصل', 'لم يرد', 'مهتم', 'عرض سعر', 'تم التعاقد', 'غير مهتم'];

function setup() {
  const ss = SpreadsheetApp.getActive();
  const sh = ss.getSheetByName(SHEET) || ss.insertSheet(SHEET);
  sh.setRightToLeft(true);
  sh.setFrozenRows(1);
  sh.getRange('A:Z').setNumberFormat('@');  // everything as text: phone keeps its +
  const rule = SpreadsheetApp.newDataValidation().requireValueInList(STATUSES, true).build();
  sh.getRange(2, STATUS_COL, sh.getMaxRows() - 1, 1).setDataValidation(rule);
}

function doGet() {
  return json_({ ok: true, service: 'cm-leads', time: new Date().toISOString() });
}

function doPost(e) {
  let data;
  try { data = JSON.parse((e && e.postData && e.postData.contents) || '{}'); }
  catch (err) { return json_({ ok: false, error: 'bad_json' }); }

  const secret = PropertiesService.getScriptProperties().getProperty('SECRET');
  if (!secret || data.secret !== secret) return json_({ ok: false, error: 'unauthorized' });
  if (!Array.isArray(data.rows) || !data.rows.length) return json_({ ok: true, codes: [] });

  const lock = LockService.getScriptLock();
  try { lock.waitLock(25000); } catch (err) { return json_({ ok: false, error: 'busy' }); }

  try {
    const sh = SpreadsheetApp.getActive().getSheetByName(SHEET);
    if (sh.getLastRow() === 0 && Array.isArray(data.headers)) {
      sh.appendRow(data.headers);
      sh.getRange(1, 1, 1, data.headers.length).setFontWeight('bold').setBackground('#0B0B0C').setFontColor('#E8C97A');
    }

    // Skip codes already in the sheet (a retry after a lost response must not create a second row).
    const last = sh.getLastRow();
    const tail = Math.min(5000, Math.max(0, last - 1));
    const existing = new Set(tail ? sh.getRange(last - tail + 1, 2, tail, 1).getValues().map(r => String(r[0])) : []);

    const width = data.headers ? data.headers.length : data.rows[0].length;
    const fresh = data.rows.filter(r => !existing.has(String(r[1]))).map(r => r.slice(0, width).map(safe_));
    if (fresh.length) {
      const range = sh.getRange(sh.getLastRow() + 1, 1, fresh.length, width);
      range.setNumberFormat('@').setValues(fresh);
      SpreadsheetApp.flush();
    }
    return json_({ ok: true, codes: data.rows.map(r => String(r[1])) });
  } catch (err) {
    console.error(err);
    return json_({ ok: false, error: 'server' });
  } finally {
    lock.releaseLock();
  }
}

// A cell starting with = + - @ would run as a formula when opened: store it as text.
function safe_(v) {
  const s = v == null ? '' : String(v);
  return /^[=+\-@\t\r]/.test(s) && !/^\+\d+$/.test(s) ? "'" + s : s;
}

function json_(o) {
  return ContentService.createTextOutput(JSON.stringify(o)).setMimeType(ContentService.MimeType.JSON);
}
