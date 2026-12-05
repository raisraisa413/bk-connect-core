<?php
/**
 * Module: PPB FIP UNM - Bulk Import / Export Excel (.xlsx/.csv/.xls XML) & JSON
 * Description: Halaman Hub terpusat, endpoint download binary .xlsx/.csv/.json,
 *              widget inline non-nested untuk semua modul admin, dan banner CPT.
 * Version: 1.0.0
 */

if (!defined('ABSPATH')) exit;

require_once __DIR__ . '/includes/ppb-excel-io.php';
require_once __DIR__ . '/includes/ppb-excel-schemas.php';
require_once __DIR__ . '/includes/ppb-excel-handlers.php';

/* ========================================================================== */
/* 1. URL HELPER, GENERATOR BERKAS & ENDPOINT ADMIN-POST DOWNLOAD             */
/* ========================================================================== */

if (!function_exists('ppb_excel_download_url')) {
function ppb_excel_download_url($dataset_key, $format = 'xlsx', $type = 'export') {
    $url = admin_url(
        'admin-post.php?action=ppb_excel_download&dataset=' . rawurlencode((string) $dataset_key)
        . '&format=' . rawurlencode((string) $format)
        . '&type=' . rawurlencode((string) $type)
    );
    return wp_nonce_url($url, 'ppb_excel_dl_' . sanitize_key($dataset_key));
}
}

if (!function_exists('ppb_excel_generate_download_bytes')) {
function ppb_excel_generate_download_bytes($dataset_key, $format = 'xlsx', $type = 'export') {
    $dataset_key = sanitize_key($dataset_key);
    $format      = strtolower(sanitize_key($format));
    $type        = ($type === 'template') ? 'template' : 'export';

    if (!in_array($format, array('xlsx', 'json', 'csv'), true)) {
        $format = 'xlsx';
    }

    $payload = ppb_excel_build_export_payload($dataset_key, $type);
    if (is_wp_error($payload)) {
        return $payload;
    }

    $date_tag = gmdate('Ymd');
    $base     = 'ppb-' . $dataset_key . '-' . $type . '-' . $date_tag;

    if ($format === 'json') {
        $bytes = ppb_io_json_build($dataset_key, $payload['json_sheets']);
        $mime  = 'application/json; charset=UTF-8';
        $fname = $base . '.json';
    } elseif ($format === 'csv') {
        $csv   = $payload['csv_sheet'];
        $bytes = ppb_io_csv_build($csv['headers'] ?? array(), $csv['rows'] ?? array(), ',');
        $mime  = 'text/csv; charset=UTF-8';
        $fname = $base . '.csv';
    } else {
        $bytes = ppb_io_xlsx_build($payload['xlsx_sheets']);
        $mime  = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
        $fname = $base . '.xlsx';
    }

    if ($bytes === '' || $bytes === false) {
        return new WP_Error('build_failed', 'Gagal menyusun berkas ' . strtoupper($format) . ' untuk dataset ' . $dataset_key . '.');
    }

    return array(
        'filename' => $fname,
        'mime'     => $mime,
        'bytes'    => $bytes,
        'format'   => $format,
        'type'     => $type,
    );
}
}

if (!function_exists('ppb_excel_handle_download')) {
function ppb_excel_handle_download() {
    $dataset_key = isset($_GET['dataset']) ? sanitize_key(wp_unslash($_GET['dataset'])) : '';
    $format      = isset($_GET['format']) ? sanitize_key(wp_unslash($_GET['format'])) : 'xlsx';
    $type        = isset($_GET['type']) ? sanitize_key(wp_unslash($_GET['type'])) : 'export';

    $schema = ppb_excel_get_dataset($dataset_key);
    if (!$schema) {
        wp_die('Dataset ekspor tidak ditemukan.', 'Dataset Invalid', array('response' => 404));
    }

    check_admin_referer('ppb_excel_dl_' . $dataset_key);

    if (!current_user_can($schema['capability'] ?? 'edit_posts')) {
        wp_die('Anda tidak memiliki izin mengunduh dataset ini.', 'Akses Ditolak', array('response' => 403));
    }

    $out = ppb_excel_generate_download_bytes($dataset_key, $format, $type);
    if (is_wp_error($out)) {
        wp_die(esc_html($out->get_error_message()), 'Gagal Ekspor', array('response' => 500));
    }

    while (ob_get_level() > 0) {
        @ob_end_clean();
    }
    nocache_headers();
    header('Content-Type: ' . $out['mime']);
    header('Content-Disposition: attachment; filename="' . $out['filename'] . '"');
    header('Content-Length: ' . strlen($out['bytes']));
    echo $out['bytes'];
    exit;
}
}
add_action('admin_post_ppb_excel_download', 'ppb_excel_handle_download');

/* ========================================================================== */
/* 2. PROSESOR UPLOAD INLINE & FORMATTER NOTIFIKASI                           */
/* ========================================================================== */

if (!function_exists('ppb_excel_format_import_notice')) {
function ppb_excel_format_import_notice($res) {
    if (is_wp_error($res)) {
        return '<div class="notice notice-error is-dismissible" style="padding:12px 16px;border-left:4px solid #dc2626;border-radius:8px;">'
            . '<p style="margin:0;"><strong>❌ Gagal Impor Excel/JSON:</strong> ' . esc_html($res->get_error_message()) . '</p>'
            . '</div>';
    }

    $label   = $res['label'] ?? ($res['dataset'] ?? 'Dataset');
    $added   = (int) ($res['added'] ?? 0);
    $updated = (int) ($res['updated'] ?? 0);
    $removed = (int) ($res['removed'] ?? 0);
    $skipped = (int) ($res['skipped'] ?? 0);
    $total   = (int) ($res['total'] ?? 0);
    $fmt     = strtoupper((string) ($res['format'] ?? ''));
    $mode    = ($res['mode'] ?? 'upsert') === 'replace' ? 'Replace (Ganti Semua)' : 'Upsert (Tambah & Perbarui)';
    $warns   = isset($res['warnings']) && is_array($res['warnings']) ? $res['warnings'] : array();

    $summary_parts = array();
    $summary_parts[] = '<strong>+' . $added . '</strong> ditambahkan';
    $summary_parts[] = '<strong>' . $updated . '</strong> diperbarui';
    if ($removed > 0) $summary_parts[] = '<strong>' . $removed . '</strong> dihapus/arsip';
    if ($skipped > 0) $summary_parts[] = '<strong>' . $skipped . '</strong> dilewati';
    $summary_parts[] = 'Total aktif sekarang: <strong>' . $total . '</strong>';

    $html  = '<div class="notice notice-success is-dismissible" style="padding:14px 18px;border-left:4px solid #0D3B22;background:#f0fdf4;border-radius:10px;margin:14px 0;">';
    $html .= '<p style="margin:0 0 6px;color:#0D3B22;font-size:13.5px;"><strong>✅ Impor Berhasil — ' . esc_html($label) . '</strong>'
        . ($fmt !== '' ? ' <span style="background:#dcfce7;color:#166534;padding:1px 7px;border-radius:999px;font-size:11px;font-weight:700;margin-left:6px;">' . esc_html($fmt) . ' · ' . esc_html($mode) . '</span>' : '')
        . '</p>';
    $html .= '<p style="margin:0;color:#1e293b;font-size:12.5px;">' . implode(' &middot; ', $summary_parts) . '</p>';

    if (($res['dataset'] ?? '') === 'matkul') {
        $html .= '<p style="margin:6px 0 0;font-size:12px;color:#166534;">↳ Daftar mata kuliah pada <strong>Profil Dosen</strong>, <strong>Dossier Drawer</strong>, dan <code>/akademik/kurikulum/</code> telah tersinkron otomatis.</p>';
    }

    if (!empty($warns)) {
        $html .= '<details style="margin-top:8px;background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:8px 12px;font-size:12px;color:#92400e;">';
        $html .= '<summary style="cursor:pointer;font-weight:700;">⚠️ ' . count($warns) . ' Catatan / Peringatan Baris (klik untuk lihat)</summary>';
        $html .= '<ul style="margin:6px 0 0 18px;">';
        foreach (array_slice($warns, 0, 40) as $w) {
            $html .= '<li>' . esc_html($w) . '</li>';
        }
        if (count($warns) > 40) {
            $html .= '<li><em>... dan ' . (count($warns) - 40) . ' catatan lainnya.</em></li>';
        }
        $html .= '</ul></details>';
    }

    $html .= '</div>';
    return $html;
}
}

if (!function_exists('ppb_excel_handle_inline_upload')) {
function ppb_excel_handle_inline_upload($expected_dataset = '') {
    static $cache = array();

    if (empty($_POST['ppb_excel_import_submit'])) {
        return '';
    }

    $submitted_ds = isset($_POST['ppb_excel_dataset']) ? sanitize_key(wp_unslash($_POST['ppb_excel_dataset'])) : '';
    $expected_key = $expected_dataset !== '' ? sanitize_key($expected_dataset) : '';

    // Jika halaman punya 2 widget (mis. Lab Kegiatan & Lab Lomba), hanya proses widget yang disubmit
    if ($expected_key !== '' && $submitted_ds !== $expected_key) {
        return '';
    }

    $cache_key = $submitted_ds !== '' ? $submitted_ds : '__invalid__';
    if (isset($cache[$cache_key])) {
        return $cache[$cache_key];
    }

    check_admin_referer('ppb_excel_import_action', 'ppb_excel_nonce');

    $schema = ppb_excel_get_dataset($submitted_ds);
    if (!$schema) {
        $cache[$cache_key] = ppb_excel_format_import_notice(new WP_Error('invalid_dataset', 'Dataset target tidak dikenali.'));
        return $cache[$cache_key];
    }

    if (!current_user_can($schema['capability'] ?? 'edit_posts')) {
        $cache[$cache_key] = ppb_excel_format_import_notice(new WP_Error('forbidden', 'Anda tidak memiliki hak akses mengimpor dataset ini.'));
        return $cache[$cache_key];
    }

    $mode     = isset($_POST['ppb_excel_mode']) ? sanitize_key(wp_unslash($_POST['ppb_excel_mode'])) : 'upsert';
    $file_arr = isset($_FILES['ppb_excel_file']) ? $_FILES['ppb_excel_file'] : null;
    $raw_json = isset($_POST['ppb_excel_json_raw']) ? wp_unslash($_POST['ppb_excel_json_raw']) : '';

    $parsed = ppb_io_parse_upload_input($file_arr, $raw_json, $submitted_ds);
    if (is_wp_error($parsed)) {
        $cache[$cache_key] = ppb_excel_format_import_notice($parsed);
        return $cache[$cache_key];
    }

    $result = ppb_excel_import_dataset($submitted_ds, $parsed, $mode);
    $cache[$cache_key] = ppb_excel_format_import_notice($result);
    return $cache[$cache_key];
}
}

/* ========================================================================== */
/* 3. WIDGET INLINE REUSABLE (NON-NESTED STANDALONE FORM)                     */
/* ========================================================================== */

if (!function_exists('ppb_excel_render_inline_widget')) {
function ppb_excel_render_inline_widget($dataset_key, $opts = array()) {
    $dataset_key = sanitize_key($dataset_key);
    $schema      = ppb_excel_get_dataset($dataset_key);
    if (!$schema) return;
    if (!current_user_can($schema['capability'] ?? 'edit_posts')) return;

    $uid           = 'ppb_xl_' . $dataset_key;
    $title         = $opts['title'] ?? ('📥 Import / Export Massal Excel & JSON — ' . $schema['label']);
    $opened        = !empty($opts['opened']);
    $allow_replace = !empty($schema['allow_replace']);
    $count         = ppb_excel_get_dataset_count($dataset_key);
    $hub_url       = admin_url('admin.php?page=ppb-excel-import&dataset=' . rawurlencode($dataset_key));
    ?>
    <div id="<?php echo esc_attr($uid); ?>_box" class="ppb-excel-inline-widget ppb-sc-card" style="padding:16px 20px;margin:0 0 18px 0;">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;">
            <div style="flex:1;min-width:260px;">
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:4px;">
                    <span class="ppb-sc-badge ppb-sc-badge-secondary">Import / Export</span>
                    <strong style="color:var(--shadcn-fg,#09090b);font-size:14px;"><?php echo esc_html($title); ?></strong>
                    <span class="ppb-sc-badge ppb-sc-badge-outline"><?php echo (int) $count; ?> data</span>
                </div>
                <p class="ppb-sc-hint" style="margin:0;">
                    Unduh template <code>.xlsx</code> atau ekspor data saat ini, edit di Excel / Sheets, lalu unggah kembali (<code>.xlsx</code>, <code>.csv</code>, <code>.json</code>).
                </p>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;">
                <a href="<?php echo esc_url(ppb_excel_download_url($dataset_key, 'xlsx', 'template')); ?>" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm">⬇️ Template .xlsx</a>
                <a href="<?php echo esc_url(ppb_excel_download_url($dataset_key, 'xlsx', 'export')); ?>" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm">📤 Export .xlsx</a>
                <a href="<?php echo esc_url(ppb_excel_download_url($dataset_key, 'json', 'export')); ?>" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm">📦 .json</a>
                <a href="<?php echo esc_url($hub_url); ?>" class="ppb-sc-btn ppb-sc-btn-ghost ppb-sc-btn-sm" title="Buka di Pusat Import/Export Excel & JSON">🗂️ Hub Impor</a>
            </div>
        </div>

        <details class="ppb-sc-sub-accordion" <?php echo $opened ? 'open' : ''; ?> style="margin-top:12px;">
            <summary>
                <span>⬆️ Unggah Berkas Excel (<code>.xlsx</code> / <code>.xls</code> / <code>.csv</code>) atau JSON ke Dataset Ini</span>
            </summary>
            <div style="padding:14px;background:var(--shadcn-bg,#ffffff);">
                <!-- Form Upload Standalone (Dilarang bersarang dalam form lain) -->
                <form method="post" action="" enctype="multipart/form-data" onsubmit="var r = this.querySelector('input[name=ppb_excel_mode][value=replace]'); return !(r && r.checked) || confirm('Mode Replace akan mengganti seluruh isi dataset <?php echo esc_js($schema['label']); ?> dengan isi berkas ini. Lanjutkan?');">
                    <?php wp_nonce_field('ppb_excel_import_action', 'ppb_excel_nonce'); ?>
                    <input type="hidden" name="ppb_excel_dataset" value="<?php echo esc_attr($dataset_key); ?>" />

                    <div style="display:flex;flex-wrap:wrap;gap:14px;align-items:flex-end;">
                        <div class="ppb-sc-field" style="flex:1.4;min-width:240px;">
                            <label for="<?php echo esc_attr($uid); ?>_file" class="ppb-sc-label">
                                Pilih Berkas (.xlsx, .xls XML, .csv, .json)
                            </label>
                            <input type="file" id="<?php echo esc_attr($uid); ?>_file" name="ppb_excel_file" accept=".xlsx,.xls,.csv,.tsv,.json" class="ppb-sc-input" style="padding:5px 8px;" />
                        </div>

                        <div class="ppb-sc-field" style="flex:1;min-width:220px;">
                            <span class="ppb-sc-label">Mode Impor</span>
                            <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;min-height:36px;">
                                <label style="font-size:12.5px;font-weight:500;color:var(--shadcn-fg,#09090b);cursor:pointer;display:inline-flex;align-items:center;gap:5px;">
                                    <input type="radio" name="ppb_excel_mode" value="upsert" checked /> Upsert (Tambah &amp; Perbarui)
                                </label>
                                <?php if ($allow_replace) : ?>
                                    <label style="font-size:12.5px;font-weight:600;color:var(--shadcn-destructive,#dc2626);cursor:pointer;display:inline-flex;align-items:center;gap:5px;">
                                        <input type="radio" name="ppb_excel_mode" value="replace" /> Replace (Ganti Semua)
                                    </label>
                                <?php else : ?>
                                    <span class="ppb-sc-badge ppb-sc-badge-success">🔒 Mode Upsert Aman</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div>
                            <button type="submit" name="ppb_excel_import_submit" value="1" class="ppb-sc-btn ppb-sc-btn-primary">
                                🚀 Proses &amp; Impor Sekarang
                            </button>
                        </div>
                    </div>

                    <details class="ppb-sc-sub-accordion" style="margin-top:12px;">
                        <summary>📋 Atau Tempel Data JSON Langsung (Paste JSON)</summary>
                        <div style="padding:12px;background:var(--shadcn-bg,#ffffff);">
                            <textarea name="ppb_excel_json_raw" rows="4" class="ppb-sc-textarea ppb-sc-mono" placeholder='Tempel array JSON [ { ... }, { ... } ] atau format { "rows": [ ... ] } di sini apabila tidak mengunggah file...'></textarea>
                        </div>
                    </details>
                </form>
            </div>
        </details>
    </div>
    <?php
}
}

/* ========================================================================== */
/* 4. BANNER PINTASAN PADA HALAMAN DAFTAR CPT (edit.php?post_type=...)        */
/* ========================================================================== */

if (!function_exists('ppb_excel_render_cpt_list_banner')) {
function ppb_excel_render_cpt_list_banner() {
    if (!is_admin() || !function_exists('get_current_screen')) return;
    $screen = get_current_screen();
    if (!$screen || ($screen->base ?? '') !== 'edit') return;

    $cpt_map = array(
        'ppb_inventaris_lab' => 'inventaris',
        'ppb_jadwal'         => 'jadwal',
        'ppb_prestasi'       => 'prestasi',
        'ppb_karya'          => 'karya',
        'ppb_dokumen'        => 'dokumen',
        'ppb_template_dok'   => 'template_dok',
    );
    $pt = $screen->post_type ?? '';
    if (!isset($cpt_map[$pt])) return;

    $ds_key = $cpt_map[$pt];
    $schema = ppb_excel_get_dataset($ds_key);
    if (!$schema || !current_user_can($schema['capability'] ?? 'edit_posts')) return;

    $hub_url = admin_url('admin.php?page=ppb-excel-import&dataset=' . rawurlencode($ds_key));
    ?>
    <div class="ppb-sc-card ppb-cpt-excel-banner" style="padding:14px 18px;width:100%;max-width:var(--shadcn-container-max,1280px);margin:12px auto;box-sizing:border-box;border-left:3px solid var(--shadcn-primary,#0D3B22);display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;">
        <div>
            <strong style="color:var(--shadcn-fg,#09090b);font-size:13.5px;"><?php echo esc_html($schema['icon'] . ' Impor / Ekspor Massal — ' . $schema['label']); ?></strong>
            <div class="ppb-sc-hint" style="margin-top:2px;">Tambah atau perbarui puluhan data sekaligus memakai Excel (<code>.xlsx</code> / <code>.csv</code>) atau <code>.json</code> tanpa input satu per satu.</div>
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:6px;">
            <a href="<?php echo esc_url($hub_url); ?>" class="ppb-sc-btn ppb-sc-btn-primary ppb-sc-btn-sm">📥 Import Massal Excel / JSON</a>
            <a href="<?php echo esc_url(ppb_excel_download_url($ds_key, 'xlsx', 'template')); ?>" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm">⬇️ Template .xlsx</a>
            <a href="<?php echo esc_url(ppb_excel_download_url($ds_key, 'xlsx', 'export')); ?>" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm">📤 Export .xlsx</a>
            <a href="<?php echo esc_url(ppb_excel_download_url($ds_key, 'json', 'export')); ?>" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm">📦 .json</a>
        </div>
    </div>
    <?php
}
}
add_action('admin_notices', 'ppb_excel_render_cpt_list_banner');

/* ========================================================================== */
/* 5. HALAMAN HUB TERPUSAT: IMPORT / EXPORT EXCEL & JSON                      */
/* ========================================================================== */

if (!function_exists('ppb_render_excel_import_admin_page')) {
function ppb_render_excel_import_admin_page() {
    if (!current_user_can('edit_posts')) {
        wp_die('Anda tidak memiliki izin mengakses halaman ini.');
    }

    $notice      = ppb_excel_handle_inline_upload('');
    $all_schemas = ppb_excel_get_datasets();

    $selected_key = isset($_REQUEST['dataset']) ? sanitize_key(wp_unslash($_REQUEST['dataset'])) : '';
    if ($selected_key === '' && isset($_POST['ppb_excel_dataset'])) {
        $selected_key = sanitize_key(wp_unslash($_POST['ppb_excel_dataset']));
    }
    if (!isset($all_schemas[$selected_key])) {
        $selected_key = 'matkul';
    }
    $active_schema = $all_schemas[$selected_key];

    $grouped = array();
    foreach ($all_schemas as $k => $sc) {
        if (!current_user_can($sc['capability'] ?? 'edit_posts')) continue;
        $grp = $sc['group'] ?? 'Lainnya';
        $grouped[$grp][$k] = $sc;
    }

    $schemas_meta = array();
    foreach ($all_schemas as $k => $sc) {
        if (!current_user_can($sc['capability'] ?? 'edit_posts')) continue;
        $col_labels = array();
        if (!empty($sc['columns_riset'])) {
            foreach ($sc['columns_riset'] as $c) $col_labels[] = $c['label'];
        } else {
            foreach ($sc['columns'] as $c) $col_labels[] = $c['label'];
        }
        $schemas_meta[$k] = array(
            'key'           => $k,
            'label'         => $sc['label'],
            'icon'          => $sc['icon'],
            'description'   => $sc['description'],
            'allow_replace' => !empty($sc['allow_replace']),
            'columns'       => $col_labels,
            'tpl_xlsx'      => ppb_excel_download_url($k, 'xlsx', 'template'),
            'exp_xlsx'      => ppb_excel_download_url($k, 'xlsx', 'export'),
            'tpl_json'      => ppb_excel_download_url($k, 'json', 'template'),
            'exp_json'      => ppb_excel_download_url($k, 'json', 'export'),
            'exp_csv'       => ppb_excel_download_url($k, 'csv', 'export'),
            'admin_url'     => !empty($sc['admin_url']) ? admin_url($sc['admin_url']) : '',
            'count'         => ppb_excel_get_dataset_count($k),
        );
    }
    ?>
    <div class="wrap ppb-sc-wrap">
        <style>
            .ppb-xl-card.is-selected {
                border-color: var(--shadcn-primary, #0D3B22) !important;
                box-shadow: 0 0 0 1px var(--shadcn-primary, #0D3B22), var(--shadcn-shadow-sm);
                background: #f9fbf9;
            }
        </style>

        <div class="ppb-sc-page-header">
            <div>
                <span class="ppb-sc-page-kicker">Impor &amp; Ekspor Massal Terpadu &middot; <?php echo count($schemas_meta); ?> Dataset</span>
                <h1 class="ppb-sc-page-title">📥 Pusat Import / Export Data Portal (Excel &amp; JSON)</h1>
                <p class="ppb-sc-page-desc">
                    Kelola data Mata Kuliah, Jadwal Ujian, Hibah PNBP, E-Library, Inventaris Lab, Profil Dosen, dan Dokumen Mutu sekaligus dalam format asli <strong>.xlsx</strong>, <strong>.csv</strong>, <strong>.xls</strong>, atau <strong>.json</strong>.
                </p>
            </div>
            <div class="ppb-sc-page-actions">
                <a href="<?php echo esc_url(admin_url('admin.php?page=ppb-mata-kuliah-manager')); ?>" class="ppb-sc-btn ppb-sc-btn-gold ppb-sc-btn-sm">📚 Kelola Mata Kuliah</a>
                <a href="<?php echo esc_url(admin_url('admin.php?page=ppb-portal-hub')); ?>" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm">← Pusat Kendali</a>
            </div>
        </div>

        <?php echo $notice; ?>

        <!-- PANEL UNGGAH UTAMA (STANDALONE FORM) -->
        <div class="ppb-sc-card" id="ppbXlUploadPanel" style="margin-bottom:22px;border-left:3px solid var(--shadcn-primary,#0D3B22);">
            <div class="ppb-sc-card-header">
                <div>
                    <span class="ppb-sc-badge ppb-sc-badge-secondary" style="margin-bottom:6px;">Langkah 1: Unduh Template &rarr; Langkah 2: Edit &rarr; Langkah 3: Upload</span>
                    <h2 class="ppb-sc-card-title" id="ppbXlActiveTitle">
                        <?php echo esc_html($active_schema['icon'] . ' ' . $active_schema['label']); ?>
                    </h2>
                    <p class="ppb-sc-card-desc" id="ppbXlActiveDesc"><?php echo esc_html($active_schema['description']); ?></p>
                </div>
                <div style="display:flex;flex-wrap:wrap;gap:6px;" id="ppbXlActiveDownloads">
                    <a id="ppbXlBtnTplXlsx" href="<?php echo esc_url(ppb_excel_download_url($selected_key, 'xlsx', 'template')); ?>" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm">⬇️ Template .xlsx</a>
                    <a id="ppbXlBtnExpXlsx" href="<?php echo esc_url(ppb_excel_download_url($selected_key, 'xlsx', 'export')); ?>" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm">📤 Export .xlsx</a>
                    <a id="ppbXlBtnTplJson" href="<?php echo esc_url(ppb_excel_download_url($selected_key, 'json', 'template')); ?>" class="ppb-sc-btn ppb-sc-btn-ghost ppb-sc-btn-sm">📋 Template .json</a>
                    <a id="ppbXlBtnExpJson" href="<?php echo esc_url(ppb_excel_download_url($selected_key, 'json', 'export')); ?>" class="ppb-sc-btn ppb-sc-btn-ghost ppb-sc-btn-sm">📦 Export .json</a>
                    <a id="ppbXlBtnExpCsv" href="<?php echo esc_url(ppb_excel_download_url($selected_key, 'csv', 'export')); ?>" class="ppb-sc-btn ppb-sc-btn-ghost ppb-sc-btn-sm">📄 CSV</a>
                </div>
            </div>

            <form method="post" action="" enctype="multipart/form-data" class="ppb-sc-card-body" onsubmit="var r = document.getElementById('ppb_hub_mode_replace'); return !(r && r.checked) || confirm('Mode Replace akan mengganti seluruh isi dataset yang dipilih dengan isi file ini. Lanjutkan?');">
                <?php wp_nonce_field('ppb_excel_import_action', 'ppb_excel_nonce'); ?>

                <div class="ppb-sc-grid-3" style="margin-bottom:14px;">
                    <div class="ppb-sc-field">
                        <label for="ppb_hub_dataset_select" class="ppb-sc-label">1. Pilih Dataset Tujuan *</label>
                        <select id="ppb_hub_dataset_select" name="ppb_excel_dataset" class="ppb-sc-select" style="font-weight:600;" onchange="ppbXlSelectDataset(this.value)">
                            <?php foreach ($grouped as $grp_label => $items) : ?>
                                <optgroup label="<?php echo esc_attr($grp_label); ?>">
                                    <?php foreach ($items as $dk => $dsc) : ?>
                                        <option value="<?php echo esc_attr($dk); ?>" <?php selected($selected_key, $dk); ?>>
                                            <?php echo esc_html($dsc['icon'] . ' ' . $dsc['label'] . ' (' . ($schemas_meta[$dk]['count'] ?? 0) . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="ppb-sc-field">
                        <label for="ppb_hub_file_input" class="ppb-sc-label">2. Pilih Berkas Excel (.xlsx / .xls / .csv) atau .json</label>
                        <input type="file" id="ppb_hub_file_input" name="ppb_excel_file" accept=".xlsx,.xls,.csv,.tsv,.json" class="ppb-sc-input" style="padding:5px 10px;" />
                    </div>

                    <div class="ppb-sc-field">
                        <span class="ppb-sc-label">3. Mode Impor</span>
                        <div style="display:flex;gap:12px;align-items:center;min-height:36px;flex-wrap:wrap;">
                            <label style="font-size:12.5px;font-weight:600;color:var(--shadcn-fg,#09090b);cursor:pointer;display:inline-flex;align-items:center;gap:5px;">
                                <input type="radio" name="ppb_excel_mode" id="ppb_hub_mode_upsert" value="upsert" checked /> Upsert (Tambah &amp; Perbarui)
                            </label>
                            <label id="ppb_hub_replace_wrap" style="font-size:12.5px;font-weight:600;color:var(--shadcn-destructive,#dc2626);cursor:pointer;<?php echo empty($active_schema['allow_replace']) ? 'display:none;' : 'display:inline-flex;align-items:center;gap:5px;'; ?>">
                                <input type="radio" name="ppb_excel_mode" id="ppb_hub_mode_replace" value="replace" /> Replace (Ganti Semua)
                            </label>
                            <span id="ppb_hub_replace_locked" class="ppb-sc-badge ppb-sc-badge-success" style="<?php echo !empty($active_schema['allow_replace']) ? 'display:none;' : ''; ?>">
                                🔒 Replace Dikunci untuk Dataset Dosen
                            </span>
                        </div>
                    </div>
                </div>

                <details class="ppb-sc-sub-accordion" style="margin-bottom:14px;">
                    <summary>📋 Alternatif Cepat: Tempel Teks JSON Langsung (Tanpa Upload File)</summary>
                    <div style="padding:12px 14px;background:var(--shadcn-bg,#ffffff);">
                        <p class="ppb-sc-hint" style="margin-bottom:8px;">Anda dapat mengklik <strong>Template .json</strong> atau <strong>Export .json</strong> di kanan atas, mengeditnya, lalu menempel hasilnya di kotak di bawah ini:</p>
                        <textarea name="ppb_excel_json_raw" rows="5" class="ppb-sc-textarea ppb-sc-mono" placeholder='[ { "kode": "BK101", "nama": "Dasar-Dasar Bimbingan dan Konseling", "jenjang": "S1", "semester": 1, "sks": 3, "dosen_pengampu": "suciani-latif" } ]'></textarea>
                    </div>
                </details>

                <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;padding-top:12px;border-top:1px solid var(--shadcn-border,#e4e4e7);">
                    <div style="font-size:12px;color:var(--shadcn-muted-fg,#71717a);">
                        <strong style="color:var(--shadcn-fg,#09090b);">Kolom Header Utama:</strong>
                        <span id="ppbXlColsPreview" class="ppb-sc-mono" style="color:var(--shadcn-primary,#0D3B22);">
                            <?php echo esc_html(implode(' · ', $schemas_meta[$selected_key]['columns'] ?? array())); ?>
                        </span>
                    </div>
                    <button type="submit" name="ppb_excel_import_submit" value="1" class="ppb-sc-btn ppb-sc-btn-primary">
                        🚀 Jalankan Impor ke Database
                    </button>
                </div>
            </form>
        </div>

        <!-- TOOLBAR FILTER KATEGORI & PENCARIAN DATASET -->
        <div class="ppb-sc-toolbar">
            <div class="ppb-sc-tabs-list" id="ppbXlGroupTabs" style="margin-bottom:0;">
                <button type="button" class="ppb-sc-tab-trigger is-active" data-xl-group="all">Semua (<?php echo count($schemas_meta); ?>)</button>
                <?php foreach ($grouped as $grp_label => $items) :
                    $gkey = sanitize_title($grp_label);
                ?>
                    <button type="button" class="ppb-sc-tab-trigger" data-xl-group="<?php echo esc_attr($gkey); ?>">
                        <?php echo esc_html($grp_label); ?> (<?php echo count($items); ?>)
                    </button>
                <?php endforeach; ?>
            </div>
            <input type="search" id="ppbXlDatasetFilter" class="ppb-sc-input" placeholder="🔍 Cari dataset atau nama kolom..." style="max-width:260px;" />
        </div>

        <!-- DAFTAR KE-16 DATASET -->
        <?php foreach ($grouped as $grp_label => $items) :
            $gkey = sanitize_title($grp_label);
        ?>
            <div class="ppb-xl-group-section" data-xl-group-sec="<?php echo esc_attr($gkey); ?>" style="margin-bottom:20px;">
                <h2 style="margin:0 0 12px;font-size:15px;font-weight:600;color:var(--shadcn-fg,#09090b);padding-bottom:6px;border-bottom:1px solid var(--shadcn-border,#e4e4e7);">
                    <?php echo esc_html($grp_label); ?>
                </h2>
                <div class="ppb-sc-grid-3" style="grid-template-columns:repeat(auto-fill, minmax(330px, 1fr));">
                    <?php foreach ($items as $dk => $dsc) :
                        $meta = $schemas_meta[$dk];
                        $is_sel = ($dk === $selected_key);
                        $search_blob = strtolower($meta['label'] . ' ' . $meta['description'] . ' ' . implode(' ', $meta['columns']));
                    ?>
                        <div class="ppb-sc-card ppb-xl-card <?php echo $is_sel ? 'is-selected' : ''; ?>"
                             id="ppb_xl_card_<?php echo esc_attr($dk); ?>"
                             data-xl-card-group="<?php echo esc_attr($gkey); ?>"
                             data-xl-search="<?php echo esc_attr($search_blob); ?>"
                             style="padding:16px 18px;display:flex;flex-direction:column;justify-content:space-between;gap:12px;">
                            <div>
                                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;margin-bottom:6px;">
                                    <strong style="font-size:14.5px;color:var(--shadcn-fg,#09090b);"><?php echo esc_html($meta['icon'] . ' ' . $meta['label']); ?></strong>
                                    <span class="ppb-sc-badge ppb-sc-badge-secondary"><?php echo (int) $meta['count']; ?> data</span>
                                </div>
                                <p class="ppb-sc-hint" style="margin:0 0 10px;"><?php echo esc_html($meta['description']); ?></p>
                                <div style="font-size:11px;color:var(--shadcn-muted-fg,#71717a);background:var(--shadcn-surface,#fafafa);border:1px solid var(--shadcn-border,#e4e4e7);border-radius:calc(var(--shadcn-radius,0.5rem) - 2px);padding:7px 10px;">
                                    <strong style="color:var(--shadcn-fg,#09090b);">Kolom:</strong>
                                    <span class="ppb-sc-mono"><?php echo esc_html(implode(', ', array_slice($meta['columns'], 0, 8))); ?></span><?php echo count($meta['columns']) > 8 ? ' (+' . (count($meta['columns']) - 8) . ' lagi)' : ''; ?>
                                </div>
                            </div>

                            <div style="display:flex;flex-wrap:wrap;gap:6px;border-top:1px solid var(--shadcn-border,#e4e4e7);padding-top:10px;">
                                <button type="button" class="ppb-sc-btn ppb-sc-btn-primary ppb-sc-btn-sm" onclick="ppbXlSelectDataset('<?php echo esc_js($dk); ?>', true)">
                                    ⬆️ Pilih &amp; Impor
                                </button>
                                <a href="<?php echo esc_url($meta['tpl_xlsx']); ?>" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm">⬇️ .xlsx</a>
                                <a href="<?php echo esc_url($meta['exp_xlsx']); ?>" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm">📤 Export</a>
                                <a href="<?php echo esc_url($meta['exp_json']); ?>" class="ppb-sc-btn ppb-sc-btn-ghost ppb-sc-btn-sm">📦 .json</a>
                                <a href="<?php echo esc_url($meta['exp_csv']); ?>" class="ppb-sc-btn ppb-sc-btn-ghost ppb-sc-btn-sm">📄 CSV</a>
                                <?php if (!empty($meta['admin_url'])) : ?>
                                    <a href="<?php echo esc_url($meta['admin_url']); ?>" class="ppb-sc-btn ppb-sc-btn-ghost ppb-sc-btn-sm" title="Buka halaman kelola satuan">↗</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>

        <script>
        (function(){
            var METAS = <?php echo wp_json_encode($schemas_meta); ?>;
            window.ppbXlSelectDataset = function(key, scrollTop) {
                var m = METAS[key];
                if (!m) return;
                var sel = document.getElementById('ppb_hub_dataset_select');
                if (sel && sel.value !== key) sel.value = key;

                document.getElementById('ppbXlActiveTitle').textContent = m.icon + ' ' + m.label;
                document.getElementById('ppbXlActiveDesc').textContent  = m.description;
                document.getElementById('ppbXlBtnTplXlsx').href = m.tpl_xlsx;
                document.getElementById('ppbXlBtnExpXlsx').href = m.exp_xlsx;
                document.getElementById('ppbXlBtnTplJson').href = m.tpl_json;
                document.getElementById('ppbXlBtnExpJson').href = m.exp_json;
                document.getElementById('ppbXlBtnExpCsv').href  = m.exp_csv;
                document.getElementById('ppbXlColsPreview').textContent = (m.columns || []).join(' · ');

                var repWrap   = document.getElementById('ppb_hub_replace_wrap');
                var repLocked = document.getElementById('ppb_hub_replace_locked');
                var rUpsert   = document.getElementById('ppb_hub_mode_upsert');
                var rReplace  = document.getElementById('ppb_hub_mode_replace');
                if (m.allow_replace) {
                    repWrap.style.display = 'inline-flex';
                    repLocked.style.display = 'none';
                } else {
                    repWrap.style.display = 'none';
                    repLocked.style.display = 'inline-flex';
                    if (rUpsert) rUpsert.checked = true;
                    if (rReplace) rReplace.checked = false;
                }

                var cards = document.querySelectorAll('.ppb-xl-card');
                for (var i = 0; i < cards.length; i++) {
                    cards[i].classList.remove('is-selected');
                }
                var activeCard = document.getElementById('ppb_xl_card_' + key);
                if (activeCard) activeCard.classList.add('is-selected');

                if (scrollTop) {
                    var panel = document.getElementById('ppbXlUploadPanel');
                    if (panel && panel.scrollIntoView) {
                        panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                }
            };

            var grpBtns = document.querySelectorAll('#ppbXlGroupTabs .ppb-sc-tab-trigger');
            var searchInp = document.getElementById('ppbXlDatasetFilter');
            var activeGrp = 'all';

            function applyXlFilter() {
                var q = (searchInp ? searchInp.value : '').trim().toLowerCase();
                document.querySelectorAll('.ppb-xl-group-section').forEach(function(sec) {
                    var g = sec.getAttribute('data-xl-group-sec') || '';
                    var matchGrp = (activeGrp === 'all' || g === activeGrp);
                    if (!matchGrp) {
                        sec.style.display = 'none';
                        return;
                    }
                    var visibleCount = 0;
                    sec.querySelectorAll('.ppb-xl-card').forEach(function(card) {
                        var hay = card.getAttribute('data-xl-search') || '';
                        var ok = (!q || hay.indexOf(q) !== -1);
                        card.style.display = ok ? 'flex' : 'none';
                        if (ok) visibleCount++;
                    });
                    sec.style.display = visibleCount > 0 ? 'block' : 'none';
                });
            }

            grpBtns.forEach(function(btn) {
                btn.addEventListener('click', function() {
                    grpBtns.forEach(function(b) { b.classList.remove('is-active'); });
                    btn.classList.add('is-active');
                    activeGrp = btn.getAttribute('data-xl-group') || 'all';
                    applyXlFilter();
                });
            });
            if (searchInp) {
                searchInp.addEventListener('input', applyXlFilter);
            }
        })();
        </script>
    </div>
    <?php
}
}
