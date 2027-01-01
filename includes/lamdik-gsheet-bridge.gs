/**
 * Google Apps Script Web App Bridge — Akreditasi LAMDIK IAPSK 3.0 (bk-connect-core)
 *
 * Mendukung sinkronisasi 2-arah (Pull Sheet -> WP & Push WP -> Sheet) secara privat
 * tanpa perlu mempublikasikan Google Sheet ke umum dan tanpa Service Account JSON.
 *
 * CARA DEPLOY:
 * 1. Buka Google Sheet yang akan dipakai tim borang/admin, salin Spreadsheet ID dari URL:
 *    https://docs.google.com/spreadsheets/d/<SPREADSHEET_ID>/edit
 * 2. Buka https://script.google.com/ dengan akun Google Prodi/Jurusan (atau Extensions -> Apps Script di Sheet).
 * 3. Buat project baru, salin seluruh isi file ini ke Code.gs.
 * 4. Buka Project Settings -> Script Properties, tambahkan:
 *      - LAMDIK_SECRET_TOKEN   : token acak panjang (sama dengan di WP Admin)
 *      - LAMDIK_SPREADSHEET_ID : ID atau URL lengkap Google Sheet
 * 5. Deploy -> New deployment -> Type: Web app
 *      - Execute as     : Me
 *      - Who has access : Anyone
 * 6. Salin Web App URL (/exec) ke WP Admin -> Mutu & LAMDIK -> Pusat Data Akreditasi -> Tab Google Sheets.
 */

var LAMDIK_META_TAB = '_SYNC_META';
var LAMDIK_HEADER_BG = '#0D3B22';
var LAMDIK_HEADER_FG = '#FFFFFF';

function lamdikConfig_() {
  var props = PropertiesService.getScriptProperties();
  var rawId = String(props.getProperty('LAMDIK_SPREADSHEET_ID') || '').trim();
  var m = rawId.match(/\/spreadsheets\/d\/([a-zA-Z0-9_-]+)/);
  var cleanId = m ? m[1] : rawId.split(/[?#]/)[0].trim();
  return {
    token: String(props.getProperty('LAMDIK_SECRET_TOKEN') || '').trim(),
    spreadsheetId: cleanId
  };
}

function lamdikSafeEquals_(a, b) {
  var sa = String(a || '');
  var sb = String(b || '');
  if (!sa || !sb || sa.length !== sb.length) return false;
  var diff = 0;
  for (var i = 0; i < sa.length; i++) {
    diff |= sa.charCodeAt(i) ^ sb.charCodeAt(i);
  }
  return diff === 0;
}

function lamdikJson_(obj) {
  return ContentService
    .createTextOutput(JSON.stringify(obj))
    .setMimeType(ContentService.MimeType.JSON);
}

function lamdikGetMeta_(ss) {
  var sheet = ss.getSheetByName(LAMDIK_META_TAB);
  if (!sheet) {
    sheet = ss.insertSheet(LAMDIK_META_TAB);
    sheet.hideSheet();
    sheet.getRange(1, 1, 4, 2).setValues([
      ['sheet_revision', 1],
      ['last_push_by', 'init'],
      ['last_push_at', new Date().toISOString()],
      ['last_edited_at', new Date().toISOString()]
    ]);
  }
  var vals = sheet.getRange(1, 1, 4, 2).getValues();
  var meta = { sheet_revision: 1, last_push_by: '', last_push_at: '', last_edited_at: '' };
  for (var i = 0; i < vals.length; i++) {
    var k = String(vals[i][0] || '');
    if (k === 'sheet_revision') meta.sheet_revision = Number(vals[i][1]) || 1;
    if (k === 'last_push_by') meta.last_push_by = String(vals[i][1] || '');
    if (k === 'last_push_at') meta.last_push_at = String(vals[i][1] || '');
    if (k === 'last_edited_at') meta.last_edited_at = String(vals[i][1] || '');
  }
  return { sheet: sheet, meta: meta };
}

function lamdikBumpRevision_(ss, actor) {
  var info = lamdikGetMeta_(ss);
  var nextRev = info.meta.sheet_revision + 1;
  var nowIso = new Date().toISOString();
  info.sheet.getRange(1, 1, 4, 2).setValues([
    ['sheet_revision', nextRev],
    ['last_push_by', String(actor || 'wp_admin')],
    ['last_push_at', nowIso],
    ['last_edited_at', nowIso]
  ]);
  return nextRev;
}

function lamdikComputeTabHash_(headers, rows) {
  var payload = JSON.stringify({ h: headers || [], r: rows || [] });
  var bytes = Utilities.computeDigest(Utilities.DigestAlgorithm.SHA_256, payload, Utilities.Charset.UTF_8);
  var out = '';
  for (var i = 0; i < bytes.length; i++) {
    var b = (bytes[i] + 256) % 256;
    out += (b < 16 ? '0' : '') + b.toString(16);
  }
  return out;
}

function lamdikNeutralizeCell_(val) {
  if (typeof val === 'number' || typeof val === 'boolean') return val;
  var s = String(val === null || val === undefined ? '' : val);
  if (s && /^[=+\-@\t\r]/.test(s)) {
    return "'" + s;
  }
  return s;
}

function lamdikReadTab_(ss, tabName) {
  var sheet = ss.getSheetByName(tabName);
  if (!sheet) {
    return { exists: false, headers: [], rows: [], hash: lamdikComputeTabHash_([], []) };
  }
  var lastRow = sheet.getLastRow();
  var lastCol = sheet.getLastColumn();
  if (lastRow < 1 || lastCol < 1) {
    return { exists: true, headers: [], rows: [], hash: lamdikComputeTabHash_([], []) };
  }
  var values = sheet.getRange(1, 1, lastRow, lastCol).getValues();
  var headers = [];
  for (var c = 0; c < values[0].length; c++) {
    headers.push(String(values[0][c] || '').trim());
  }
  var rows = [];
  for (var r = 1; r < values.length; r++) {
    var obj = {};
    var nonEmpty = false;
    for (var col = 0; col < headers.length; col++) {
      var hk = headers[col];
      if (!hk) continue;
      var cell = values[r][col];
      if (cell instanceof Date) {
        cell = Utilities.formatDate(cell, Session.getScriptTimeZone() || 'Asia/Makassar', 'yyyy-MM-dd');
      }
      var strVal = String(cell === null || cell === undefined ? '' : cell).trim();
      if (strVal !== '') nonEmpty = true;
      obj[hk] = (typeof cell === 'number') ? cell : strVal;
    }
    if (nonEmpty) rows.push(obj);
  }
  return {
    exists: true,
    headers: headers,
    rows: rows,
    hash: lamdikComputeTabHash_(headers, rows)
  };
}

function lamdikWriteTab_(ss, tabName, headers, rows) {
  var sheet = ss.getSheetByName(tabName);
  if (!sheet) {
    sheet = ss.insertSheet(tabName);
  }
  sheet.clearContents();
  if (!headers || headers.length === 0) return;

  var matrix = [headers];
  var list = Array.isArray(rows) ? rows : [];
  for (var i = 0; i < list.length; i++) {
    var rec = list[i] || {};
    var line = [];
    for (var c = 0; c < headers.length; c++) {
      var hk = headers[c];
      line.push(lamdikNeutralizeCell_(rec[hk] !== undefined ? rec[hk] : ''));
    }
    matrix.push(line);
  }

  sheet.getRange(1, 1, matrix.length, headers.length).setValues(matrix);
  var hdrRange = sheet.getRange(1, 1, 1, headers.length);
  hdrRange.setBackground(LAMDIK_HEADER_BG);
  hdrRange.setFontColor(LAMDIK_HEADER_FG);
  hdrRange.setFontWeight('bold');
  sheet.setFrozenRows(1);
}

/**
 * Trigger opsional (Edit) untuk mencatat revisi saat manusia mengedit langsung di Sheet.
 * Dapat dipasang di Apps Script -> Triggers -> onEdit (installable trigger).
 */
function onEdit(e) {
  try {
    if (!e || !e.source) return;
    var sh = e.range ? e.range.getSheet() : null;
    if (sh && sh.getName() === LAMDIK_META_TAB) return;
    lamdikBumpRevision_(e.source, 'sheet_manual_edit');
  } catch (err) {
    // Abaikan error trigger ringan
  }
}

function doGet() {
  return lamdikJson_({
    ok: true,
    service: 'lamdik-gsheet-bridge',
    message: 'Gunakan metode POST dengan secret token di body JSON.'
  });
}

function doPost(e) {
  var lock = LockService.getScriptLock();
  try {
    var cfg = lamdikConfig_();
    if (!cfg.token || !cfg.spreadsheetId) {
      return lamdikJson_({ ok: false, error: 'LAMDIK_SECRET_TOKEN atau LAMDIK_SPREADSHEET_ID belum diisi di Script Properties.' });
    }
    var rawBody = (e && e.postData && e.postData.contents) ? e.postData.contents : '';
    if (!rawBody) {
      return lamdikJson_({ ok: false, error: 'Body JSON kosong.' });
    }
    var body = JSON.parse(rawBody);
    if (!lamdikSafeEquals_(body.token, cfg.token)) {
      return lamdikJson_({ ok: false, error: 'Token tidak valid.' });
    }

    var ssId = cfg.spreadsheetId;
    var ss = SpreadsheetApp.openById(ssId);
    var action = String(body.action || 'ping').toLowerCase();

    if (action === 'ping') {
      var metaInfo = lamdikGetMeta_(ss);
      var names = ss.getSheets().map(function(s) { return s.getName(); }).filter(function(n) { return n !== LAMDIK_META_TAB; });
      return lamdikJson_({
        ok: true,
        spreadsheet_title: ss.getName(),
        spreadsheet_id: ss.getId(),
        tabs: names,
        sheet_revision: metaInfo.meta.sheet_revision,
        last_push_by: metaInfo.meta.last_push_by,
        last_edited_at: metaInfo.meta.last_edited_at
      });
    }

    if (action === 'init_schema') {
      lock.waitLock(20000);
      var schemas = body.schemas || {};
      var created = [];
      var keys = Object.keys(schemas);
      for (var i = 0; i < keys.length; i++) {
        var tabName = keys[i];
        var hdrs = schemas[tabName];
        if (!Array.isArray(hdrs) || hdrs.length === 0) continue;
        var existing = ss.getSheetByName(tabName);
        if (!existing) {
          lamdikWriteTab_(ss, tabName, hdrs, []);
          created.push(tabName);
        } else if (existing.getLastRow() === 0) {
          lamdikWriteTab_(ss, tabName, hdrs, []);
          created.push(tabName + ' (header)');
        }
      }
      var rev = lamdikGetMeta_(ss).meta.sheet_revision;
      return lamdikJson_({ ok: true, created: created, sheet_revision: rev });
    }

    if (action === 'pull') {
      var reqTabs = Array.isArray(body.tabs) ? body.tabs : [];
      var allNames = ss.getSheets().map(function(s) { return s.getName(); }).filter(function(n) { return n !== LAMDIK_META_TAB; });
      var targetTabs = reqTabs.length > 0 ? reqTabs : allNames;
      var outTabs = {};
      var tabHashes = {};
      for (var t = 0; t < targetTabs.length; t++) {
        var tn = String(targetTabs[t]);
        var info = lamdikReadTab_(ss, tn);
        outTabs[tn] = info.rows;
        tabHashes[tn] = info.hash;
      }
      var m = lamdikGetMeta_(ss).meta;
      return lamdikJson_({
        ok: true,
        sheet_revision: m.sheet_revision,
        last_edited_at: m.last_edited_at,
        last_push_by: m.last_push_by,
        tabs: outTabs,
        tab_hashes: tabHashes
      });
    }

    if (action === 'push') {
      lock.waitLock(25000);
      var metaCur = lamdikGetMeta_(ss).meta;
      var expectedRev = (body.expected_revision !== undefined && body.expected_revision !== null) ? Number(body.expected_revision) : 0;
      var force = Boolean(body.force);
      if (!force && expectedRev > 0 && metaCur.sheet_revision !== expectedRev) {
        return lamdikJson_({
          ok: false,
          code: 'CONFLICT',
          error: 'Google Sheet telah berubah sejak sinkronisasi terakhir (Revisi Sheet #' + metaCur.sheet_revision + ' != ekspektasi #' + expectedRev + ').',
          sheet_revision: metaCur.sheet_revision,
          last_edited_at: metaCur.last_edited_at
        });
      }

      var pushTabs = body.tabs || {};
      var pushSchemas = body.schemas || {};
      var pushed = [];
      var tabNames = Object.keys(pushTabs);
      for (var p = 0; p < tabNames.length; p++) {
        var tName = tabNames[p];
        var tHeaders = pushSchemas[tName] || [];
        var tRows = pushTabs[tName] || [];
        if (!Array.isArray(tHeaders) || tHeaders.length === 0) continue;
        lamdikWriteTab_(ss, tName, tHeaders, tRows);
        pushed.push({ tab: tName, count: tRows.length });
      }
      var newRev = lamdikBumpRevision_(ss, body.actor || 'wp_admin');
      return lamdikJson_({
        ok: true,
        pushed: pushed,
        sheet_revision: newRev,
        last_edited_at: new Date().toISOString()
      });
    }

    return lamdikJson_({ ok: false, error: 'Aksi tidak dikenal: ' + action });
  } catch (err) {
    return lamdikJson_({ ok: false, error: String(err && err.message ? err.message : err) });
  } finally {
    try { lock.releaseLock(); } catch (e2) {}
  }
}
