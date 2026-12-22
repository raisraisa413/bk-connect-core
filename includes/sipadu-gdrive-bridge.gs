/**
 * Google Apps Script Web App Bridge — SI-PADU-BK (bk-connect-core)
 *
 * Meniru pola penyimpanan Google Drive dari raisardhi/BK-Connect:
 *   Folder : {SIPADU_ROOT_FOLDER_ID}/{angkatan}/{nim}_{nama}/
 *   File   : {tahun}_{nim}_{jenis}_{judul_40_char_underscored}.{ext}
 *
 * CARA DEPLOY:
 * 1. Buka https://script.google.com/ dengan akun Google Prodi/Jurusan.
 * 2. Buat project baru, salin seluruh isi file ini ke Code.gs.
 * 3. Buka Project Settings -> Script Properties, tambahkan:
 *      - SIPADU_SECRET_TOKEN   : token acak panjang (sama dengan di WP Admin)
 *      - SIPADU_ROOT_FOLDER_ID : ID folder Google Drive induk SI-PADU-BK
 *      - SIPADU_MAX_MB         : (opsional) default 5
 *      - SIPADU_LINK_VIEW      : (opsional) "true" agar Anyone with Link bisa View (default "true")
 * 4. Deploy -> New deployment -> Type: Web app
 *      - Execute as     : Me
 *      - Who has access : Anyone
 * 5. Salin Web App URL (/exec) ke WP Admin -> Portal PPB FIP -> SI-PADU BK -> Pengaturan Drive Bridge.
 */

function sipaduConfig_() {
  var props = PropertiesService.getScriptProperties();
  var maxMb = Number(props.getProperty('SIPADU_MAX_MB') || 5);
  if (!isFinite(maxMb) || maxMb < 1 || maxMb > 8) maxMb = 5;
  var linkView = String(props.getProperty('SIPADU_LINK_VIEW') || 'true').toLowerCase() !== 'false';
  var rawFolderId = String(props.getProperty('SIPADU_ROOT_FOLDER_ID') || '').trim();
  // Bersihkan query string seperti ?hl=ID atau URL folder penuh jika ikut tersalin.
  var folderMatch = rawFolderId.match(/\/folders\/([a-zA-Z0-9_-]+)/);
  var cleanFolderId = folderMatch ? folderMatch[1] : rawFolderId.split(/[?#]/)[0].trim();
  return {
    token: String(props.getProperty('SIPADU_SECRET_TOKEN') || '').trim(),
    rootFolderId: cleanFolderId,
    maxBytes: Math.round(maxMb * 1024 * 1024),
    maxMb: maxMb,
    linkView: linkView,
  };
}

function sipaduSafeEquals_(a, b) {
  var sa = String(a || '');
  var sb = String(b || '');
  if (!sa || !sb || sa.length !== sb.length) return false;
  var diff = 0;
  for (var i = 0; i < sa.length; i++) {
    diff |= sa.charCodeAt(i) ^ sb.charCodeAt(i);
  }
  return diff === 0;
}

function sipaduJson_(obj) {
  return ContentService
    .createTextOutput(JSON.stringify(obj))
    .setMimeType(ContentService.MimeType.JSON);
}

function sipaduSanitizeSegment_(str, fallback) {
  var clean = String(str || '')
    .replace(/[\\\/:*?"<>|\r\n\t]+/g, ' ')
    .replace(/\s+/g, ' ')
    .trim();
  return clean || fallback;
}

function sipaduExtractFileId_(linkOrId) {
  var s = String(linkOrId || '').trim();
  if (!s) return '';
  if (/^[a-zA-Z0-9_-]{15,}$/.test(s)) return s;
  var m = s.match(/\/d\/([a-zA-Z0-9_-]+)/);
  if (m && m[1]) return m[1];
  var q = s.match(/[?&]id=([a-zA-Z0-9_-]+)/);
  if (q && q[1]) return q[1];
  return '';
}

function sipaduGetOrCreateFolder_(parentFolder, name) {
  var safeName = sipaduSanitizeSegment_(name, 'Tanpa_Nama');
  var iter = parentFolder.getFoldersByName(safeName);
  if (iter.hasNext()) {
    return iter.next();
  }
  return parentFolder.createFolder(safeName);
}

function sipaduIsInsideFolder_(file, targetFolderId, maxDepth) {
  var visited = {};
  var queue = [];
  var parents = file.getParents();
  while (parents.hasNext()) {
    queue.push({ folder: parents.next(), depth: 1 });
  }
  while (queue.length > 0) {
    var item = queue.shift();
    var fid = item.folder.getId();
    if (fid === targetFolderId) return true;
    if (visited[fid] || item.depth >= (maxDepth || 4)) continue;
    visited[fid] = true;
    var up = item.folder.getParents();
    while (up.hasNext()) {
      queue.push({ folder: up.next(), depth: item.depth + 1 });
    }
  }
  return false;
}

function doGet() {
  // Tidak menerima token lewat query string demi mencegah kebocoran token di log HTTP.
  return sipaduJson_({
    ok: true,
    service: 'sipadu-gdrive-bridge',
    message: 'Gunakan metode POST dengan token di body JSON.',
  });
}

function doPost(e) {
  try {
    var cfg = sipaduConfig_();
    if (!cfg.token || !cfg.rootFolderId) {
      return sipaduJson_({ ok: false, error: 'Bridge belum dikonfigurasi di Script Properties.' });
    }
    if (!e || !e.postData || !e.postData.contents) {
      return sipaduJson_({ ok: false, error: 'Body permintaan kosong.' });
    }

    var body = JSON.parse(e.postData.contents);
    if (!sipaduSafeEquals_(body.token, cfg.token)) {
      return sipaduJson_({ ok: false, error: 'Token autentikasi bridge tidak valid.' });
    }

    var action = String(body.action || 'upload');
    var root = DriveApp.getFolderById(cfg.rootFolderId);

    if (action === 'ping') {
      return sipaduJson_({
        ok: true,
        message: 'Koneksi SI-PADU-BK Google Drive Bridge aktif.',
        root_folder_name: root.getName(),
        max_mb: cfg.maxMb,
        link_view: cfg.linkView,
      });
    }

    if (action === 'delete') {
      var rawIds = Array.isArray(body.file_ids) ? body.file_ids : [];
      var deleted = [];
      var skipped = [];
      for (var i = 0; i < rawIds.length; i++) {
        var fid = sipaduExtractFileId_(rawIds[i]);
        if (!fid) continue;
        try {
          var f = DriveApp.getFileById(fid);
          if (sipaduIsInsideFolder_(f, cfg.rootFolderId, 4)) {
            f.setTrashed(true);
            deleted.push(fid);
          } else {
            skipped.push(fid);
          }
        } catch (delErr) {
          skipped.push(fid);
        }
      }
      return sipaduJson_({ ok: true, deleted: deleted, skipped: skipped });
    }

    if (action !== 'upload') {
      return sipaduJson_({ ok: false, error: 'Aksi tidak dikenali.' });
    }

    var meta = body.metadata || {};
    var jenis = sipaduSanitizeSegment_(meta.jenis || 'Dokumen', 'Dokumen').replace(/\s+/g, '_');
    var isImage = (jenis === 'Pas_Foto') || String(body.mime_type || '').indexOf('image/') === 0;
    var mimeType = String(body.mime_type || (isImage ? 'image/jpeg' : 'application/pdf'));

    var allowedImageMimes = { 'image/jpeg': 'jpg', 'image/jpg': 'jpg', 'image/png': 'png', 'image/webp': 'webp' };
    var ext = 'pdf';
    if (jenis === 'Pas_Foto') {
      if (!allowedImageMimes[mimeType]) {
        return sipaduJson_({ ok: false, error: 'Pas Foto harus berformat JPG, PNG, atau WebP.' });
      }
      ext = allowedImageMimes[mimeType];
    } else {
      if (mimeType !== 'application/pdf') {
        return sipaduJson_({ ok: false, error: 'Dokumen wajib berformat PDF.' });
      }
      ext = 'pdf';
    }

    var b64 = String(body.file_base64 || '');
    if (!b64) {
      return sipaduJson_({ ok: false, error: 'Data file kosong.' });
    }

    var bytes = Utilities.base64Decode(b64);
    if (!bytes || bytes.length === 0) {
      return sipaduJson_({ ok: false, error: 'Gagal membaca byte file.' });
    }
    if (bytes.length > cfg.maxBytes) {
      return sipaduJson_({ ok: false, error: 'Ukuran file melebihi batas maksimal ' + cfg.maxMb + ' MB.' });
    }

    // Magic bytes check untuk PDF (%PDF-)
    if (ext === 'pdf') {
      if (bytes.length < 5 || bytes[0] !== 37 || bytes[1] !== 80 || bytes[2] !== 68 || bytes[3] !== 70 || bytes[4] !== 45) {
        return sipaduJson_({ ok: false, error: 'Isi file bukan dokumen PDF yang valid.' });
      }
    }

    var angkatan = sipaduSanitizeSegment_(meta.angkatan || String(new Date().getFullYear()), String(new Date().getFullYear()));
    var nim = sipaduSanitizeSegment_(meta.nim || 'UNKNOWN', 'UNKNOWN').replace(/[^A-Za-z0-9_-]/g, '');
    var nama = sipaduSanitizeSegment_(meta.nama || 'Mahasiswa', 'Mahasiswa');
    var tahun = String(meta.tahun || new Date().getFullYear()).replace(/[^0-9]/g, '') || String(new Date().getFullYear());
    var judulPart = sipaduSanitizeSegment_(meta.judul || 'Dokumen', 'Dokumen')
      .slice(0, 40)
      .replace(/\s+/g, '_');

    var folderAngkatan = sipaduGetOrCreateFolder_(root, angkatan);
    var folderMahasiswa = sipaduGetOrCreateFolder_(folderAngkatan, nim + '_' + nama);

    // Hapus file lama hanya jika WP server sudah memverifikasi kepemilikan record (allow_replace === true)
    if (body.allow_replace === true) {
      var oldId = sipaduExtractFileId_(meta.old_file_id || meta.old_link || '');
      if (oldId) {
        try {
          var oldFile = DriveApp.getFileById(oldId);
          if (sipaduIsInsideFolder_(oldFile, folderMahasiswa.getId(), 1)) {
            oldFile.setTrashed(true);
          }
        } catch (oldErr) {
          // Abaikan jika file lama sudah terhapus atau tidak bisa diakses
        }
      }
    }

    var namaFile = tahun + '_' + nim + '_' + jenis + '_' + judulPart + '.' + ext;
    var blob = Utilities.newBlob(bytes, mimeType, namaFile);
    var created = folderMahasiswa.createFile(blob);
    var createdId = created.getId();

    if (cfg.linkView) {
      try {
        created.setSharing(DriveApp.Access.ANYONE_WITH_LINK, DriveApp.Permission.VIEW);
      } catch (shareErr) {
        // Folder Shared Drive / kebijakan domain mungkin membatasi sharing publik
      }
    }

    // Hanya kirim undangan viewer ke email yang sudah diverifikasi server WP
    if (body.allow_share_email === true) {
      var email = String(meta.email || '').trim();
      if (email && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        try {
          created.addViewer(email);
        } catch (permErr) {
          // Abaikan bila alamat bukan akun Google atau ditolak kebijakan domain
        }
      }
    }

    var viewLink = (jenis === 'Pas_Foto')
      ? ('https://drive.google.com/uc?export=view&id=' + createdId)
      : created.getUrl();

    return sipaduJson_({
      ok: true,
      drive_file_id: createdId,
      drive_view_link: viewLink,
      nama_file: namaFile,
      folder_path: angkatan + '/' + nim + '_' + nama,
      size_bytes: bytes.length,
    });
  } catch (err) {
    console.error('SI-PADU-BK bridge error:', err);
    return sipaduJson_({ ok: false, error: 'Gagal memproses permintaan Google Drive.' });
  }
}
