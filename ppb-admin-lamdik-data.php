<?php
/**
 * Module: PPB FIP UNM - Pusat Kontrol Data Khusus Akreditasi LAMDIK IAPSK 3.0
 * Description: Halaman WP Admin terpadu (shadcn/ui) untuk mengelola:
 *              1. Matriks Mode Data Aktual Sistem vs Snapshot Override (8 modul x N prodi)
 *              2. Editor Snapshot Override & perbandingan selisih (Delta & %)
 *              3. CRUD Entri Modul Baru (BKD, Tracer, Keuangan, Rekognisi, AMI, Capaian Studi)
 *              4. Sinkronisasi 2-Arah Google Sheets (Bridge, Pull Pratinjau, Push & Konflik)
 *              5. Tahun Akademik TS & Benchmark Target LAMDIK
 *              6. Log Audit Perubahan & Export CSV
 * Author: Jurusan PPB FIP UNM
 */

if (!defined('ABSPATH')) exit;

/* ========================================================================== */
/* 1. HANDLER EXPORT AUDIT CSV & BACKUP JSON SNAPSHOT                         */
/* ========================================================================== */

add_action('admin_post_ppb_lamdik_export_audit_csv', function() {
    if (!current_user_can('manage_options')) wp_die('Akses ditolak.');
    check_admin_referer('ppb_lamdik_export_audit_action', 'nonce');

    $log = ppb_lamdik_get_audit_log('', '', 250);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="lamdik-audit-log-' . gmdate('Ymd-His') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, array('Waktu', 'Pengguna', 'Sumber', 'Modul', 'Jenjang', 'Aksi', 'Ringkasan', 'Alasan', 'Jumlah Selisih'));
    foreach ($log as $row) {
        fputcsv($out, array(
            ppb_lamdik_csv_safe_cell($row['timestamp'] ?? ''),
            ppb_lamdik_csv_safe_cell($row['user_login'] ?? ''),
            ppb_lamdik_csv_safe_cell($row['source'] ?? ''),
            ppb_lamdik_csv_safe_cell($row['module'] ?? ''),
            ppb_lamdik_csv_safe_cell($row['unit'] ?? ''),
            ppb_lamdik_csv_safe_cell($row['action'] ?? ''),
            ppb_lamdik_csv_safe_cell($row['summary'] ?? ''),
            ppb_lamdik_csv_safe_cell($row['reason'] ?? ''),
            (int) ($row['diff_count'] ?? 0),
        ));
    }
    fclose($out);
    exit;
});

add_action('admin_post_ppb_lamdik_export_snapshot_json', function() {
    if (!current_user_can('manage_options')) wp_die('Akses ditolak.');
    check_admin_referer('ppb_lamdik_export_json_action', 'nonce');

    $bundle = array(
        'exported_at' => current_time('mysql'),
        'config'      => ppb_lamdik_get_analytics_config(),
        'snapshots'   => ppb_lamdik_get_snapshots_raw(),
        'records'     => array(),
    );
    foreach (array_keys(ppb_lamdik_get_record_schemas()) as $rk) {
        $bundle['records'][$rk] = ppb_lamdik_get_records($rk);
    }

    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="lamdik-snapshot-backup-' . gmdate('Ymd-His') . '.json"');
    echo wp_json_encode($bundle, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
});

/* ========================================================================== */
/* 2. HELPER FORMAT ANGKA & RENDER BADGE                                      */
/* ========================================================================== */

if (!function_exists('ppb_lamdik_fmt_val')) {
function ppb_lamdik_fmt_val($val, $type = 'float') {
    $n = (float) $val;
    if ($type === 'int') return number_format_i18n((int) round($n));
    if ($type === 'currency') return 'Rp ' . number_format_i18n((int) round($n));
    if ($type === 'pct') return number_format($n, 1, ',', '.') . '%';
    return number_format($n, 2, ',', '.');
}
}

/* ========================================================================== */
/* 3. HALAMAN UTAMA WP ADMIN: PUSAT DATA & GRAFIK AKREDITASI                  */
/* ========================================================================== */

if (!function_exists('ppb_render_lamdik_data_center_page')) {
function ppb_render_lamdik_data_center_page() {
    if (!current_user_can('manage_options')) {
        wp_die('Anda tidak memiliki izin mengakses halaman ini.');
    }

    ppb_lamdik_ensure_seed_data();
    $modules    = ppb_lamdik_get_module_registry();
    $prodi_map  = ppb_lamdik_get_prodi_map();
    $presets    = ppb_lamdik_get_status_presets();
    $schemas    = ppb_lamdik_get_record_schemas();
    $bench_defs = ppb_lamdik_get_benchmark_definitions();
    $tab_map    = ppb_lamdik_gsheet_get_tab_map();

    $notice_html    = '';
    $force_tab      = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : '';
    $sel_module     = isset($_REQUEST['sel_module']) ? sanitize_key(wp_unslash($_REQUEST['sel_module'])) : 'tracer_study';
    $sel_unit       = isset($_REQUEST['sel_unit']) ? ppb_lamdik_normalize_unit(wp_unslash($_REQUEST['sel_unit']), false) : 's1';
    $sel_record_key = isset($_REQUEST['sel_record']) ? sanitize_key(wp_unslash($_REQUEST['sel_record'])) : 'bkd';
    if (!isset($modules[$sel_module])) $sel_module = 'tracer_study';
    if (!isset($schemas[$sel_record_key])) $sel_record_key = 'bkd';

    $preview_result = null;

    /* ---------------- HANDLE POST ACTIONS ---------------- */
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['ppb_ldc_action'])) {
        if (!check_admin_referer('ppb_ldc_nonce_action', 'ppb_ldc_nonce')) {
            $notice_html = '<div class="ppb-sc-alert ppb-sc-callout ppb-sc-callout-destructive">Sesi keamanan tidak valid. Silakan muat ulang halaman.</div>';
        } else {
            $action = sanitize_key(wp_unslash($_POST['ppb_ldc_action']));

            if ($action === 'toggle_mode') {
                $force_tab = 'matriks';
                $mkey = sanitize_key(wp_unslash($_POST['mkey'] ?? ''));
                $u    = ppb_lamdik_normalize_unit(wp_unslash($_POST['unit'] ?? ''), false);
                $mode = sanitize_key(wp_unslash($_POST['new_mode'] ?? 'live')) === 'snapshot' ? 'snapshot' : 'live';
                if (isset($modules[$mkey])) {
                    $cfg = ppb_lamdik_get_analytics_config();
                    $cfg['mode_matrix'][$mkey][$u] = $mode;
                    ppb_lamdik_save_analytics_config($cfg);
                    // Pastikan snapshot terisi baseline jika belum pernah disimpan
                    $all_snap = ppb_lamdik_get_snapshots_raw();
                    if ($mode === 'snapshot' && empty($all_snap[$mkey][$u])) {
                        ppb_lamdik_copy_live_to_snapshot($mkey, $u, 'Otomatis salin baseline saat mengaktifkan mode Snapshot');
                    }
                    ppb_lamdik_log_audit('mode_change', $mkey, $u, 'Mode ' . $modules[$mkey]['short'] . ' (' . strtoupper($u) . ') -> ' . strtoupper($mode), 'Toggle matriks WP Admin');
                    $notice_html = '<div class="ppb-sc-alert ppb-sc-callout" style="border-color:#86efac;background:#f0fdf4;color:#166534;">✅ Mode <strong>' . esc_html($modules[$mkey]['short'] . ' · ' . strtoupper($u)) . '</strong> diubah ke <strong>' . ($mode === 'snapshot' ? 'Snapshot Override' : 'Aktual Sistem') . '</strong>.</div>';
                }

            } elseif ($action === 'copy_live_cell') {
                $force_tab = 'matriks';
                $mkey = sanitize_key(wp_unslash($_POST['mkey'] ?? ''));
                $u    = ppb_lamdik_normalize_unit(wp_unslash($_POST['unit'] ?? ''), false);
                if (isset($modules[$mkey])) {
                    ppb_lamdik_copy_live_to_snapshot($mkey, $u, 'Salin manual dari data aktual sistem');
                    $notice_html = '<div class="ppb-sc-alert ppb-sc-callout" style="border-color:#86efac;background:#f0fdf4;color:#166534;">✅ Data aktual <strong>' . esc_html($modules[$mkey]['short'] . ' (' . strtoupper($u) . ')') . '</strong> berhasil disalin ke Snapshot Override (data asli tetap utuh).</div>';
                }

            } elseif ($action === 'copy_all_live') {
                $force_tab = 'matriks';
                $cnt = 0;
                foreach ($modules as $mk => $mm) {
                    foreach ($prodi_map as $ps => $pm) {
                        ppb_lamdik_copy_live_to_snapshot($mk, $ps, 'Salin massal seluruh modul aktual ke Snapshot');
                        $cnt++;
                    }
                }
                $notice_html = '<div class="ppb-sc-alert ppb-sc-callout" style="border-color:#86efac;background:#f0fdf4;color:#166534;">✅ Berhasil menyalin data aktual ke <strong>' . (int) $cnt . '</strong> sel Snapshot Override.</div>';

            } elseif ($action === 'bulk_snapshot') {
                $force_tab = 'matriks';
                $bulk_op     = sanitize_key(wp_unslash($_POST['bulk_op'] ?? 'enable_snapshot'));
                $bulk_scope  = sanitize_text_field(wp_unslash($_POST['bulk_scope'] ?? 'selected'));
                $bulk_preset = sanitize_key(wp_unslash($_POST['bulk_preset'] ?? ''));
                $bulk_custom = sanitize_text_field(wp_unslash($_POST['bulk_custom_label'] ?? ''));
                $bulk_note   = sanitize_textarea_field(wp_unslash($_POST['bulk_note_public'] ?? ''));
                $bulk_reason = sanitize_text_field(wp_unslash($_POST['bulk_reason'] ?? 'Aksi Bulk Snapshot via WP Admin'));
                $push_after  = !empty($_POST['bulk_push_sheet']);

                if ($bulk_preset !== '' && !isset($presets[$bulk_preset])) {
                    $bulk_preset = 'snapshot_curated';
                }

                // Tentukan daftar target sel [module, unit]
                $targets = array();
                if ($bulk_scope === 'all') {
                    foreach ($modules as $mk => $mm) {
                        foreach ($prodi_map as $ps => $pm) {
                            $targets[] = array($mk, $ps);
                        }
                    }
                } elseif (strpos($bulk_scope, 'unit:') === 0) {
                    $u_tgt = ppb_lamdik_normalize_unit(substr($bulk_scope, 5), false);
                    if (isset($prodi_map[$u_tgt])) {
                        foreach ($modules as $mk => $mm) {
                            $targets[] = array($mk, $u_tgt);
                        }
                    }
                } elseif (strpos($bulk_scope, 'module:') === 0) {
                    $m_tgt = sanitize_key(substr($bulk_scope, 7));
                    if (isset($modules[$m_tgt])) {
                        foreach ($prodi_map as $ps => $pm) {
                            $targets[] = array($m_tgt, $ps);
                        }
                    }
                } else {
                    $raw_cells = isset($_POST['bulk_cells']) && is_array($_POST['bulk_cells']) ? wp_unslash($_POST['bulk_cells']) : array();
                    foreach ($raw_cells as $cell_str) {
                        $parts = explode('::', (string) $cell_str);
                        if (count($parts) !== 2) continue;
                        $mk = sanitize_key($parts[0]);
                        $ps = ppb_lamdik_normalize_unit($parts[1], false);
                        if (isset($modules[$mk]) && isset($prodi_map[$ps])) {
                            $targets[] = array($mk, $ps);
                        }
                    }
                }

                if (empty($targets)) {
                    $notice_html = '<div class="ppb-sc-alert ppb-sc-callout ppb-sc-callout-warning">⚠️ Belum ada sel modul &times; prodi yang dipilih. Centang kotak di matriks atau gunakan tombol <strong>Aktifkan Semua / per Prodi</strong>.</div>';
                } else {
                    $cfg      = ppb_lamdik_get_analytics_config();
                    $all_snap = ppb_lamdik_get_snapshots_raw();
                    $login    = 'system';
                    if (function_exists('wp_get_current_user')) {
                        $u_obj = wp_get_current_user();
                        if ($u_obj && !empty($u_obj->user_login)) $login = $u_obj->user_login;
                    }
                    $now = function_exists('current_time') ? current_time('mysql') : gmdate('Y-m-d H:i:s');
                    $affected = 0;

                    foreach ($targets as $pair) {
                        list($mk, $ps) = $pair;
                        $cur_meta = $cfg['snapshot_meta'][$mk][$ps] ?? array(
                            'status_preset' => 'snapshot_curated',
                            'custom_label'  => '',
                            'note_public'   => '',
                            'note_internal' => '',
                            'updated_at'    => '',
                            'updated_by'    => '',
                        );

                        if ($bulk_op === 'set_live') {
                            $cfg['mode_matrix'][$mk][$ps] = 'live';
                        } elseif ($bulk_op === 'enable_snapshot') {
                            if (empty($all_snap[$mk][$ps])) {
                                $live = ppb_lamdik_collect_live_data($mk, $ps);
                                $all_snap[$mk][$ps] = $live['metrics'];
                            }
                            $cfg['mode_matrix'][$mk][$ps] = 'snapshot';
                        } elseif ($bulk_op === 'copy_and_enable') {
                            $live = ppb_lamdik_collect_live_data($mk, $ps);
                            $all_snap[$mk][$ps] = $live['metrics'];
                            $cfg['mode_matrix'][$mk][$ps] = 'snapshot';
                        } elseif ($bulk_op === 'copy_only') {
                            $live = ppb_lamdik_collect_live_data($mk, $ps);
                            $all_snap[$mk][$ps] = $live['metrics'];
                        }

                        if ($bulk_op !== 'set_live') {
                            if ($bulk_preset !== '') {
                                $cur_meta['status_preset'] = $bulk_preset;
                            }
                            if ($bulk_custom !== '') {
                                $cur_meta['custom_label'] = $bulk_custom;
                            }
                            if ($bulk_note !== '') {
                                $cur_meta['note_public'] = $bulk_note;
                            }
                            $cur_meta['updated_at'] = $now;
                            $cur_meta['updated_by'] = $login;
                            $cfg['snapshot_meta'][$mk][$ps] = $cur_meta;
                        }
                        $affected++;
                    }

                    update_option(PPB_LAMDIK_OPT_SNAPSHOTS, $all_snap, false);
                    ppb_lamdik_save_analytics_config($cfg);

                    $op_labels = array(
                        'enable_snapshot' => 'Aktifkan Mode Snapshot (salin live bila kosong)',
                        'copy_and_enable' => 'Salin Ulang Live → Snapshot & Aktifkan',
                        'copy_only'       => 'Salin Ulang Live → Snapshot saja',
                        'set_live'        => 'Kembalikan ke Live Aktual',
                        'update_label'    => 'Ubah Label Badge Snapshot',
                    );
                    $op_txt = $op_labels[$bulk_op] ?? $bulk_op;
                    ppb_lamdik_log_audit('bulk_snapshot', 'dashboard', 'all', $op_txt . ' (' . $affected . ' sel)', $bulk_reason, 'wp_admin', $affected);

                    $msg = '✅ <strong>Bulk Snapshot selesai!</strong> ' . esc_html($op_txt) . ' pada <strong>' . (int) $affected . '</strong> sel.';
                    if ($push_after && function_exists('ppb_lamdik_gsheet_push')) {
                        $pr = ppb_lamdik_gsheet_push(array('SNAPSHOT_OVERRIDE'), false, 'Bulk Snapshot & Push ke Sheet');
                        if (!empty($pr['ok'])) {
                            $msg .= ' 🚀 Tab <code>SNAPSHOT_OVERRIDE</code> ikut di-push ke Google Sheet (Rev #' . (int) ($pr['sheet_revision'] ?? 0) . ').';
                        } else {
                            $msg .= ' ⚠️ Push ke Sheet ditunda: ' . esc_html($pr['error'] ?? 'gagal');
                        }
                    }
                    $notice_html = '<div class="ppb-sc-alert ppb-sc-callout" style="border-color:#86efac;background:#f0fdf4;color:#166534;">' . $msg . '</div>';
                }

            } elseif ($action === 'save_snapshot' || $action === 'save_snapshot_push') {
                $force_tab = 'editor';
                $mkey = $sel_module;
                $u    = $sel_unit;
                $raw_metrics = isset($_POST['snap_metrics']) && is_array($_POST['snap_metrics']) ? wp_unslash($_POST['snap_metrics']) : array();
                $meta = array(
                    'mode'          => (($_POST['snap_mode'] ?? 'snapshot') === 'snapshot') ? 'snapshot' : 'live',
                    'status_preset' => sanitize_key(wp_unslash($_POST['snap_preset'] ?? 'snapshot_curated')),
                    'custom_label'  => sanitize_text_field(wp_unslash($_POST['snap_custom_label'] ?? '')),
                    'note_public'   => sanitize_textarea_field(wp_unslash($_POST['snap_note_public'] ?? '')),
                    'note_internal' => sanitize_textarea_field(wp_unslash($_POST['snap_note_internal'] ?? '')),
                );
                $reason = sanitize_text_field(wp_unslash($_POST['snap_reason'] ?? 'Pembaruan snapshot via WP Admin'));
                ppb_lamdik_save_snapshot_override($mkey, $u, $raw_metrics, $meta, $reason, 'wp_admin');
                $msg = '✅ Snapshot <strong>' . esc_html($modules[$mkey]['short'] . ' (' . strtoupper($u) . ')') . '</strong> berhasil disimpan.';
                if ($action === 'save_snapshot_push') {
                    $pr = ppb_lamdik_gsheet_push(array('SNAPSHOT_OVERRIDE'), false, 'Simpan di WP & Push ke Sheet');
                    if (!empty($pr['ok'])) {
                        $msg .= ' 🚀 Tab <code>SNAPSHOT_OVERRIDE</code> ikut di-push ke Google Sheet (Rev #' . (int) ($pr['sheet_revision'] ?? 0) . ').';
                    } else {
                        $msg .= ' ⚠️ Push ke Sheet ditunda: ' . esc_html($pr['error'] ?? 'gagal');
                    }
                }
                $notice_html = '<div class="ppb-sc-alert ppb-sc-callout" style="border-color:#86efac;background:#f0fdf4;color:#166534;">' . $msg . '</div>';

            } elseif ($action === 'save_records' || $action === 'save_records_push' || $action === 'verify_records') {
                $force_tab = 'records';
                $rkey = $sel_record_key;
                if ($action === 'verify_records') {
                    $existing = ppb_lamdik_get_records($rkey);
                    ppb_lamdik_save_records($rkey, $existing, true, 'wp_admin', 'Menandai seluruh baris terverifikasi');
                    $notice_html = '<div class="ppb-sc-alert ppb-sc-callout" style="border-color:#86efac;background:#f0fdf4;color:#166534;">✅ Seluruh baris <strong>' . esc_html($schemas[$rkey]['label']) . '</strong> ditandai <strong>Terverifikasi</strong> (label Draft Seed dilepas).</div>';
                } else {
                    $rows_in = isset($_POST['rec_rows']) && is_array($_POST['rec_rows']) ? wp_unslash($_POST['rec_rows']) : array();
                    $new_row = isset($_POST['rec_new']) && is_array($_POST['rec_new']) ? wp_unslash($_POST['rec_new']) : array();
                    $keep = array();
                    foreach ($rows_in as $rr) {
                        if (!empty($rr['_delete'])) continue;
                        unset($rr['_delete']);
                        $keep[] = $rr;
                    }
                    // Tambahkan baris baru bila diisi
                    $new_has_val = false;
                    foreach ($new_row as $nv) { if (trim((string) $nv) !== '') { $new_has_val = true; break; } }
                    if ($new_has_val) {
                        $new_row['is_seed_draft'] = false;
                        $keep[] = $new_row;
                    }
                    $mark_ver = !empty($_POST['mark_all_verified']);
                    $saved = ppb_lamdik_save_records($rkey, $keep, $mark_ver, 'wp_admin', 'CRUD Entri di WP Admin');
                    $msg = '✅ Berhasil menyimpan <strong>' . count($saved) . '</strong> baris pada <strong>' . esc_html($schemas[$rkey]['label']) . '</strong>.';
                    if ($action === 'save_records_push') {
                        $tab = $schemas[$rkey]['sheet_tab'];
                        $pr = ppb_lamdik_gsheet_push(array($tab), false, 'Simpan entri WP & Push ke Sheet');
                        if (!empty($pr['ok'])) {
                            $msg .= ' 🚀 Tab <code>' . esc_html($tab) . '</code> berhasil di-push (Rev #' . (int) ($pr['sheet_revision'] ?? 0) . ').';
                        } else {
                            $msg .= ' ⚠️ Push ke Sheet ditunda: ' . esc_html($pr['error'] ?? 'gagal');
                        }
                    }
                    $notice_html = '<div class="ppb-sc-alert ppb-sc-callout" style="border-color:#86efac;background:#f0fdf4;color:#166534;">' . $msg . '</div>';
                }

            } elseif ($action === 'save_benchmarks') {
                $force_tab = 'benchmark';
                $cfg = ppb_lamdik_get_analytics_config();
                $ts_year = (int) ($_POST['ts_year_end'] ?? $cfg['ts_year_end']);
                if ($ts_year >= 2020 && $ts_year <= 2040) {
                    $cfg['ts_year_end'] = $ts_year;
                    $cfg['ts_label']    = ($ts_year - 1) . '/' . $ts_year;
                }
                if (!empty($_POST['benchmarks']) && is_array($_POST['benchmarks'])) {
                    foreach ($bench_defs as $bk => $bm) {
                        if (isset($_POST['benchmarks'][$bk])) {
                            $cfg['benchmarks'][$bk] = ppb_lamdik_parse_number(wp_unslash($_POST['benchmarks'][$bk]), false);
                        }
                    }
                }
                ppb_lamdik_save_analytics_config($cfg);
                ppb_lamdik_log_audit('benchmark_save', 'dashboard', 'all', 'Memperbarui Tahun TS (' . $cfg['ts_label'] . ') & benchmark target LAMDIK', 'Pengaturan WP Admin');
                $notice_html = '<div class="ppb-sc-alert ppb-sc-callout" style="border-color:#86efac;background:#f0fdf4;color:#166534;">✅ Periode TS (<strong>' . esc_html($cfg['ts_label']) . '</strong>) dan seluruh target benchmark berhasil disimpan.</div>';

            } elseif ($action === 'gsheet_save_config') {
                $force_tab = 'gsheet';
                $res = ppb_lamdik_gsheet_save_config(wp_unslash($_POST['gs'] ?? array()));
                if (!empty($res['url_invalid'])) {
                    $notice_html = '<div class="ppb-sc-alert ppb-sc-callout ppb-sc-callout-warning">⚠️ Pengaturan disimpan, tetapi <strong>Web App URL ditolak</strong>. Gunakan URL resmi <code>https://script.google.com/macros/s/.../exec</code>.</div>';
                } else {
                    $notice_html = '<div class="ppb-sc-alert ppb-sc-callout" style="border-color:#86efac;background:#f0fdf4;color:#166534;">✅ Konfigurasi Google Sheets Bridge berhasil disimpan &amp; jadwal WP-Cron diperbarui.</div>';
                }

            } elseif ($action === 'gsheet_ping') {
                $force_tab = 'gsheet';
                $res = ppb_lamdik_gsheet_ping();
                if (!empty($res['ok'])) {
                    $notice_html = '<div class="ppb-sc-alert ppb-sc-callout" style="border-color:#86efac;background:#f0fdf4;color:#166534;">✅ Terhubung ke Google Sheet: <strong>' . esc_html($res['spreadsheet_title'] ?? '') . '</strong> · Revisi Sheet #' . (int) ($res['sheet_revision'] ?? 0) . ' · Tab ditemukan: ' . count($res['tabs'] ?? array()) . '.</div>';
                } else {
                    $notice_html = '<div class="ppb-sc-alert ppb-sc-callout ppb-sc-callout-destructive">❌ Gagal terhubung: ' . esc_html($res['error'] ?? 'Error tidak diketahui') . '</div>';
                }

            } elseif ($action === 'gsheet_init_schema') {
                $force_tab = 'gsheet';
                $res = ppb_lamdik_gsheet_init_schema();
                if (!empty($res['ok'])) {
                    $created = !empty($res['created']) ? implode(', ', $res['created']) : 'Semua tab sudah tersedia';
                    $notice_html = '<div class="ppb-sc-alert ppb-sc-callout" style="border-color:#86efac;background:#f0fdf4;color:#166534;">✅ Inisialisasi skema Google Sheet selesai: <strong>' . esc_html($created) . '</strong>.</div>';
                } else {
                    $notice_html = '<div class="ppb-sc-alert ppb-sc-callout ppb-sc-callout-destructive">❌ Gagal menyiapkan tab Sheet: ' . esc_html($res['error'] ?? '') . '</div>';
                }

            } elseif ($action === 'gsheet_preview_pull') {
                $force_tab = 'gsheet';
                $res = ppb_lamdik_gsheet_preview_pull();
                if (!empty($res['ok'])) {
                    $preview_result = $res;
                    $notice_html = '<div class="ppb-sc-alert ppb-sc-callout" style="border-color:#93c5fd;background:#eff6ff;color:#1e3a8a;">🔍 Pratinjau selesai dari Google Sheet (Revisi #' . (int) $res['sheet_revision'] . '). Periksa selisih di bawah lalu klik <strong>Terapkan ke WordPress</strong>.</div>';
                } else {
                    $notice_html = '<div class="ppb-sc-alert ppb-sc-callout ppb-sc-callout-destructive">❌ Gagal menarik pratinjau: ' . esc_html($res['error'] ?? '') . '</div>';
                }

            } elseif ($action === 'gsheet_apply_pull') {
                $force_tab = 'gsheet';
                $token = sanitize_text_field(wp_unslash($_POST['preview_token'] ?? ''));
                $sel_tabs = isset($_POST['apply_tabs']) && is_array($_POST['apply_tabs']) ? array_map('strval', wp_unslash($_POST['apply_tabs'])) : array();
                $allow_conf = !empty($_POST['allow_conflict_overwrite']);
                $res = ppb_lamdik_gsheet_apply_pull($token, $sel_tabs, $allow_conf);
                if (!empty($res['ok'])) {
                    $applied_str = array();
                    foreach ($res['applied_tabs'] ?? array() as $t => $c) $applied_str[] = $t . ' (' . $c . ')';
                    $msg = '✅ Berhasil menerapkan dari Google Sheet: <strong>' . esc_html(implode(', ', $applied_str) ?: '0 tab') . '</strong>.';
                    if (!empty($res['skipped_conflicts'])) {
                        $msg .= ' ⚠️ Dilewati karena konflik: ' . esc_html(implode(', ', $res['skipped_conflicts'])) . '.';
                    }
                    $notice_html = '<div class="ppb-sc-alert ppb-sc-callout" style="border-color:#86efac;background:#f0fdf4;color:#166534;">' . $msg . '</div>';
                } else {
                    $notice_html = '<div class="ppb-sc-alert ppb-sc-callout ppb-sc-callout-destructive">❌ ' . esc_html($res['error'] ?? 'Gagal menerapkan.') . '</div>';
                }

            } elseif ($action === 'gsheet_push_all' || $action === 'gsheet_force_push') {
                $force_tab = 'gsheet';
                $force = ($action === 'gsheet_force_push');
                $res = ppb_lamdik_gsheet_push(array(), $force, $force ? 'Timpa paksa Sheet dari WP Admin' : 'Push semua tab dari WP Admin');
                if (!empty($res['ok'])) {
                    $notice_html = '<div class="ppb-sc-alert ppb-sc-callout" style="border-color:#86efac;background:#f0fdf4;color:#166534;">🚀 Push berhasil ke Google Sheet (Revisi #' . (int) ($res['sheet_revision'] ?? 0) . ').</div>';
                } elseif (($res['code'] ?? '') === 'CONFLICT') {
                    $notice_html = '<div class="ppb-sc-alert ppb-sc-callout ppb-sc-callout-warning">⚠️ <strong>Konflik Terdeteksi!</strong> ' . esc_html($res['error'] ?? '') . ' Gunakan tombol resolusi di panel Konflik di bawah.</div>';
                } else {
                    $notice_html = '<div class="ppb-sc-alert ppb-sc-callout ppb-sc-callout-destructive">❌ Push gagal: ' . esc_html($res['error'] ?? '') . '</div>';
                }
            }
        }
    }

    /* ---------------- LOAD STATE TERBARU ---------------- */
    $cfg       = ppb_lamdik_get_analytics_config();
    $periods   = ppb_lamdik_get_all_periods();
    $gs_cfg    = ppb_lamdik_gsheet_get_config();
    $gs_ready  = ppb_lamdik_gsheet_is_ready($gs_cfg);

    $total_cells = count($modules) * count($prodi_map);
    $snap_cells  = 0;
    foreach ($modules as $mk => $mm) {
        foreach ($prodi_map as $ps => $pm) {
            if (($cfg['mode_matrix'][$mk][$ps] ?? 'live') === 'snapshot') $snap_cells++;
        }
    }
    $draft_modules = 0;
    foreach ($schemas as $rk => $sm) {
        if (ppb_lamdik_has_draft_seed($rk)) $draft_modules++;
    }
    $dash_eff = ppb_lamdik_get_effective_module_data('dashboard', 'all');
    $ev_pct   = (float) ($dash_eff['metrics']['eviden_terisi_pct'] ?? 0);

    $masked_token = '';
    if (!empty($gs_cfg['secret_token'])) {
        $masked_token = '••••••••' . substr($gs_cfg['secret_token'], -4);
    }

    $audit_export_url = wp_nonce_url(admin_url('admin-post.php?action=ppb_lamdik_export_audit_csv'), 'ppb_lamdik_export_audit_action', 'nonce');
    $json_export_url  = wp_nonce_url(admin_url('admin-post.php?action=ppb_lamdik_export_snapshot_json'), 'ppb_lamdik_export_json_action', 'nonce');
    $bridge_file      = __DIR__ . '/includes/lamdik-gsheet-bridge.gs';
    $bridge_code      = file_exists($bridge_file) ? (string) file_get_contents($bridge_file) : '';
    ?>
    <div class="wrap ppb-sc-wrap">
        <div class="ppb-sc-page-header">
            <div>
                <span class="ppb-sc-page-kicker">LAMDIK IAPSK 3.0 &middot; <?php echo esc_html($cfg['ts_label']); ?> &middot; Snapshot Override &amp; Google Sheets 2-Arah</span>
                <h1 class="ppb-sc-page-title">📊 Pusat Data, Snapshot &amp; Grafik Akreditasi</h1>
                <p class="ppb-sc-page-desc">
                    Kelola <strong>data khusus akreditasi (Snapshot Override)</strong> secara terpisah tanpa menimpa data sistem aktual, sinkronkan 2-arah dengan <strong>Google Sheets</strong>, atur target benchmark, dan pantau audit perubahan.
                </p>
            </div>
            <div class="ppb-sc-page-actions">
                <a href="<?php echo esc_url(home_url('/akreditasi/dashboard/')); ?>" target="_blank" class="ppb-sc-btn ppb-sc-btn-gold ppb-sc-btn-sm">↗ Dashboard Publik</a>
                <a href="<?php echo esc_url(admin_url('admin.php?page=ppb-lamdik-settings')); ?>" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm">🏅 9 Kriteria &amp; SK</a>
                <a href="<?php echo esc_url($json_export_url); ?>" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm">⬇ Backup JSON</a>
            </div>
        </div>

        <?php echo $notice_html; ?>

        <!-- KPI Ringkasan -->
        <div class="ppb-sc-kpi-grid" style="margin-bottom:18px;">
            <div class="ppb-sc-kpi-card">
                <span class="ppb-sc-kpi-label">Snapshot Override Aktif</span>
                <span class="ppb-sc-kpi-value" style="font-variant-numeric:tabular-nums;"><?php echo (int) $snap_cells; ?> / <?php echo (int) $total_cells; ?></span>
                <span class="ppb-sc-kpi-sub">Sel modul &times; prodi memakai snapshot</span>
            </div>
            <div class="ppb-sc-kpi-card">
                <span class="ppb-sc-kpi-label">Modul Masih Draft Seed</span>
                <span class="ppb-sc-kpi-value" style="font-variant-numeric:tabular-nums;color:<?php echo $draft_modules > 0 ? '#b45309' : '#166534'; ?>;"><?php echo (int) $draft_modules; ?> / <?php echo count($schemas); ?></span>
                <span class="ppb-sc-kpi-sub">Otomatis lepas saat diverifikasi/sync</span>
            </div>
            <div class="ppb-sc-kpi-card">
                <span class="ppb-sc-kpi-label">Kesiapan Eviden Drive</span>
                <span class="ppb-sc-kpi-value" style="font-variant-numeric:tabular-nums;"><?php echo number_format($ev_pct, 1, ',', '.'); ?>%</span>
                <span class="ppb-sc-kpi-sub">Berdasarkan K1–K9 lintas prodi</span>
            </div>
            <div class="ppb-sc-kpi-card">
                <span class="ppb-sc-kpi-label">Status Google Sheets</span>
                <span class="ppb-sc-kpi-value" style="font-size:16px;color:<?php echo $gs_ready ? '#166534' : '#71717a'; ?>;">
                    <?php echo !empty($gs_cfg['pending_conflict']) ? '⚠️ Konflik' : ($gs_ready ? '✅ Terhubung' : 'Nonaktif'); ?>
                </span>
                <span class="ppb-sc-kpi-sub"><?php echo esc_html($gs_cfg['last_sync_at'] ? ('Sync: ' . $gs_cfg['last_sync_at']) : 'Belum pernah sync'); ?></span>
            </div>
        </div>

        <div data-sc-tabs data-sc-persist="ppb_lamdik_dc_tab" <?php echo $force_tab !== '' ? 'data-sc-force-tab="' . esc_attr($force_tab) . '"' : ''; ?>>
            <div class="ppb-sc-tabs-list" role="tablist" style="flex-wrap:wrap;">
                <button type="button" class="ppb-sc-tab-trigger is-active" data-sc-tab-trigger="matriks">🧭 Matriks Mode</button>
                <button type="button" class="ppb-sc-tab-trigger" data-sc-tab-trigger="editor">📝 Editor Snapshot &amp; Selisih</button>
                <button type="button" class="ppb-sc-tab-trigger" data-sc-tab-trigger="records">🗂️ Entri Modul Baru</button>
                <button type="button" class="ppb-sc-tab-trigger" data-sc-tab-trigger="gsheet">📗 Google Sheets (2-Arah)</button>
                <button type="button" class="ppb-sc-tab-trigger" data-sc-tab-trigger="benchmark">🎯 Periode TS &amp; Benchmark</button>
                <button type="button" class="ppb-sc-tab-trigger" data-sc-tab-trigger="audit">🕒 Log Audit</button>
            </div>

            <!-- ============ TAB 1: MATRIKS MODE & BULK SNAPSHOT ============ -->
            <div class="ppb-sc-tab-panel is-active" data-sc-tab-panel="matriks">
                <!-- PANEL AKSI MASSAL (BULK SNAPSHOT) -->
                <div class="ppb-sc-card" style="margin-bottom:16px;border-color:#0D3B22;">
                    <div class="ppb-sc-card-header" style="background:#FAF8F5;display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;">
                        <div>
                            <h2 class="ppb-sc-card-title">⚡ Bulk Snapshot (Aksi Massal Cepat)</h2>
                            <p class="ppb-sc-card-desc">Aktifkan mode <strong>Snapshot Override</strong> untuk seluruh modul/prodi sekaligus, kembalikan ke <strong>Live Aktual</strong>, atau centang sel tertentu di tabel bawah.</p>
                        </div>
                        <div style="display:flex;flex-wrap:wrap;gap:6px;">
                            <form method="post" onsubmit="return confirm('Aktifkan mode Snapshot Override untuk SEMUA modul & prodi? (Sel yang masih kosong otomatis disalin dari data aktual)');">
                                <?php wp_nonce_field('ppb_ldc_nonce_action', 'ppb_ldc_nonce'); ?>
                                <input type="hidden" name="ppb_ldc_action" value="bulk_snapshot" />
                                <input type="hidden" name="bulk_scope" value="all" />
                                <input type="hidden" name="bulk_op" value="enable_snapshot" />
                                <input type="hidden" name="bulk_preset" value="snapshot_curated" />
                                <input type="hidden" name="bulk_reason" value="Bulk aktifkan Snapshot untuk semua modul & prodi" />
                                <button type="submit" class="ppb-sc-btn ppb-sc-btn-primary ppb-sc-btn-sm">⚡ Aktifkan Snapshot Semua</button>
                            </form>
                            <form method="post" onsubmit="return confirm('Kembalikan SEMUA modul & prodi ke mode Live Aktual Sistem?');">
                                <?php wp_nonce_field('ppb_ldc_nonce_action', 'ppb_ldc_nonce'); ?>
                                <input type="hidden" name="ppb_ldc_action" value="bulk_snapshot" />
                                <input type="hidden" name="bulk_scope" value="all" />
                                <input type="hidden" name="bulk_op" value="set_live" />
                                <input type="hidden" name="bulk_reason" value="Bulk kembalikan semua modul & prodi ke Live Aktual" />
                                <button type="submit" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm">✅ Semua ke Live Aktual</button>
                            </form>
                            <form method="post" onsubmit="return confirm('Salin ulang seluruh nilai aktual saat ini ke semua sel Snapshot Override? Data sistem aktual tetap aman.');">
                                <?php wp_nonce_field('ppb_ldc_nonce_action', 'ppb_ldc_nonce'); ?>
                                <input type="hidden" name="ppb_ldc_action" value="copy_all_live" />
                                <button type="submit" class="ppb-sc-btn ppb-sc-btn-gold ppb-sc-btn-sm">📋 Salin Semua Live &rarr; Snapshot</button>
                            </form>
                        </div>
                    </div>
                    <div class="ppb-sc-card-body">
                        <!-- Aksi cepat per Jenjang / Prodi -->
                        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin-bottom:14px;padding-bottom:12px;border-bottom:1px solid var(--shadcn-border,#e4e4e7);">
                            <span class="ppb-sc-hint" style="font-weight:700;color:#09090b;">Pintasan per Prodi:</span>
                            <?php foreach ($prodi_map as $ps => $pm) : $pkode = $pm['kode'] ?? strtoupper($ps); ?>
                                <form method="post" style="display:inline;" onsubmit="return confirm('Aktifkan Snapshot Override untuk seluruh modul <?php echo esc_js($pkode); ?>?');">
                                    <?php wp_nonce_field('ppb_ldc_nonce_action', 'ppb_ldc_nonce'); ?>
                                    <input type="hidden" name="ppb_ldc_action" value="bulk_snapshot" />
                                    <input type="hidden" name="bulk_scope" value="unit:<?php echo esc_attr($ps); ?>" />
                                    <input type="hidden" name="bulk_op" value="enable_snapshot" />
                                    <input type="hidden" name="bulk_reason" value="Bulk aktifkan Snapshot untuk semua modul <?php echo esc_attr($pkode); ?>" />
                                    <button type="submit" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm" style="font-size:11.5px;">📌 Snapshot <?php echo esc_html($pkode); ?></button>
                                </form>
                                <form method="post" style="display:inline;" onsubmit="return confirm('Kembalikan seluruh modul <?php echo esc_js($pkode); ?> ke Live Aktual?');">
                                    <?php wp_nonce_field('ppb_ldc_nonce_action', 'ppb_ldc_nonce'); ?>
                                    <input type="hidden" name="ppb_ldc_action" value="bulk_snapshot" />
                                    <input type="hidden" name="bulk_scope" value="unit:<?php echo esc_attr($ps); ?>" />
                                    <input type="hidden" name="bulk_op" value="set_live" />
                                    <input type="hidden" name="bulk_reason" value="Bulk Live Aktual untuk semua modul <?php echo esc_attr($pkode); ?>" />
                                    <button type="submit" class="ppb-sc-btn ppb-sc-btn-ghost ppb-sc-btn-sm" style="font-size:11px;">Live <?php echo esc_html($pkode); ?></button>
                                </form>
                            <?php endforeach; ?>
                        </div>

                        <!-- Form Bulk Kustom (mengikat checkbox sel matriks lewat atribut HTML5 form="ppb-ldc-bulk-form") -->
                        <form id="ppb-ldc-bulk-form" method="post">
                            <?php wp_nonce_field('ppb_ldc_nonce_action', 'ppb_ldc_nonce'); ?>
                            <input type="hidden" name="ppb_ldc_action" value="bulk_snapshot" />
                            <input type="hidden" name="bulk_scope" value="selected" />
                            <div class="ppb-sc-grid-4" style="align-items:end;margin-bottom:10px;">
                                <div class="ppb-sc-field">
                                    <label class="ppb-sc-label">Aksi untuk Sel Terpilih (<span id="ppb-ldc-bulk-count">0</span>)</label>
                                    <select name="bulk_op" class="ppb-sc-select">
                                        <option value="enable_snapshot">📌 Aktifkan Snapshot (salin live jika kosong)</option>
                                        <option value="copy_and_enable">📋 Salin Ulang Live &rarr; Snapshot &amp; Aktifkan</option>
                                        <option value="copy_only">🔄 Salin Ulang Live &rarr; Snapshot saja</option>
                                        <option value="set_live">✅ Kembalikan ke Live Aktual</option>
                                        <option value="update_label">🏷️ Ubah Label Badge &amp; Catatan saja</option>
                                    </select>
                                </div>
                                <div class="ppb-sc-field">
                                    <label class="ppb-sc-label">Preset Label Badge</label>
                                    <select name="bulk_preset" class="ppb-sc-select">
                                        <option value="">— Pertahankan label lama —</option>
                                        <?php foreach ($presets as $pk => $pv) : if ($pk === 'live_system') continue; ?>
                                            <option value="<?php echo esc_attr($pk); ?>"><?php echo esc_html($pv['label']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="ppb-sc-field">
                                    <label class="ppb-sc-label">Label Kustom / Catatan Publik</label>
                                    <input type="text" name="bulk_custom_label" class="ppb-sc-input" placeholder="Opsional (mis. Data Borang 2026)" />
                                </div>
                                <div class="ppb-sc-field">
                                    <label class="ppb-sc-label">Alasan (Log Audit)</label>
                                    <input type="text" name="bulk_reason" class="ppb-sc-input" placeholder="Mis. Persiapan asesmen lapangan" />
                                </div>
                            </div>
                            <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px;">
                                <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;">
                                    <button type="button" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm" id="ppb-ldc-check-all">☑ Centang Semua</button>
                                    <button type="button" class="ppb-sc-btn ppb-sc-btn-ghost ppb-sc-btn-sm" id="ppb-ldc-uncheck-all">☐ Kosongkan</button>
                                    <?php if ($gs_ready) : ?>
                                        <label style="font-size:12px;margin-left:8px;display:inline-flex;align-items:center;gap:5px;">
                                            <input type="checkbox" name="bulk_push_sheet" value="1" /> 🚀 Sekaligus Push ke Google Sheet
                                        </label>
                                    <?php endif; ?>
                                </div>
                                <button type="submit" class="ppb-sc-btn ppb-sc-btn-primary ppb-sc-btn-sm">⚡ Terapkan ke Sel Terpilih</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="ppb-sc-card">
                    <div class="ppb-sc-card-header" style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;">
                        <div>
                            <h2 class="ppb-sc-card-title">Matriks Sumber Data (8 Modul &times; <?php echo count($prodi_map); ?> Program Studi)</h2>
                            <p class="ppb-sc-card-desc">Centang kotak pada tiap sel untuk aksi <strong>Bulk Snapshot</strong>, atau ubah satu per satu menggunakan tombol di dalam sel.</p>
                        </div>
                    </div>
                    <div class="ppb-sc-card-body">
                        <div class="ppb-sc-table-wrap">
                            <table class="widefat striped" style="border-collapse:collapse;">
                                <thead>
                                    <tr>
                                        <th>Modul LAMDIK</th>
                                        <th>Kriteria</th>
                                        <?php foreach ($prodi_map as $ps => $pm) : ?>
                                            <th>
                                                <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;">
                                                    <input type="checkbox" class="ppb-ldc-col-toggle" data-unit="<?php echo esc_attr($ps); ?>" title="Pilih seluruh kolom <?php echo esc_attr(strtoupper($ps)); ?>" />
                                                    <span><?php echo esc_html($pm['kode'] ?? strtoupper($ps)); ?> — <?php echo esc_html($pm['tab_label'] ?? strtoupper($ps)); ?></span>
                                                </label>
                                            </th>
                                        <?php endforeach; ?>
                                        <th>Halaman Publik</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($modules as $mk => $mm) : ?>
                                        <tr>
                                            <td>
                                                <label style="display:inline-flex;align-items:flex-start;gap:6px;cursor:pointer;">
                                                    <input type="checkbox" class="ppb-ldc-row-toggle" data-module="<?php echo esc_attr($mk); ?>" style="margin-top:3px;" title="Pilih seluruh baris <?php echo esc_attr($mm['short']); ?>" />
                                                    <span>
                                                        <strong><?php echo esc_html($mm['icon'] . ' ' . $mm['short']); ?></strong>
                                                        <div class="ppb-sc-hint" style="font-size:11px;"><?php echo esc_html($mm['desc']); ?></div>
                                                    </span>
                                                </label>
                                            </td>
                                            <td><span class="ppb-sc-badge ppb-sc-badge-outline ppb-sc-mono"><?php echo esc_html($mm['kriteria']); ?></span></td>
                                            <?php foreach ($prodi_map as $ps => $pm) :
                                                $mode = $cfg['mode_matrix'][$mk][$ps] ?? 'live';
                                                $diffs = ppb_lamdik_compute_module_diff($mk, $ps);
                                                $diff_cnt = 0;
                                                foreach ($diffs as $dr) { if (!$dr['synced']) $diff_cnt++; }
                                                $is_snap = ($mode === 'snapshot');
                                                $smeta = $cfg['snapshot_meta'][$mk][$ps] ?? array();
                                                $preset_lbl = $presets[$smeta['status_preset'] ?? 'snapshot_curated']['label'] ?? 'Snapshot';
                                                $cell_val = $mk . '::' . $ps;
                                            ?>
                                                <td style="vertical-align:top;min-width:195px;">
                                                    <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;margin-bottom:6px;">
                                                        <input type="checkbox" form="ppb-ldc-bulk-form" name="bulk_cells[]" value="<?php echo esc_attr($cell_val); ?>" class="ppb-ldc-cell-chk" data-module="<?php echo esc_attr($mk); ?>" data-unit="<?php echo esc_attr($ps); ?>" title="Pilih <?php echo esc_attr($mm['short'] . ' ' . strtoupper($ps)); ?>" />
                                                        <span class="ppb-sc-badge <?php echo $is_snap ? 'ppb-sc-badge-warning' : 'ppb-sc-badge-success'; ?>">
                                                            <?php echo $is_snap ? 'Snapshot' : 'Live Aktual'; ?>
                                                        </span>
                                                        <?php if ($diff_cnt > 0) : ?>
                                                            <span class="ppb-sc-badge ppb-sc-badge-info" title="Jumlah indikator berbeda antara Snapshot vs Aktual">Δ <?php echo (int) $diff_cnt; ?></span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <?php if ($is_snap) : ?>
                                                        <div class="ppb-sc-hint" style="font-size:10.5px;margin-bottom:6px;"><?php echo esc_html($smeta['custom_label'] ?: $preset_lbl); ?></div>
                                                    <?php endif; ?>
                                                    <div style="display:flex;flex-wrap:wrap;gap:4px;">
                                                        <form method="post" style="display:inline;">
                                                            <?php wp_nonce_field('ppb_ldc_nonce_action', 'ppb_ldc_nonce'); ?>
                                                            <input type="hidden" name="ppb_ldc_action" value="toggle_mode" />
                                                            <input type="hidden" name="mkey" value="<?php echo esc_attr($mk); ?>" />
                                                            <input type="hidden" name="unit" value="<?php echo esc_attr($ps); ?>" />
                                                            <input type="hidden" name="new_mode" value="<?php echo $is_snap ? 'live' : 'snapshot'; ?>" />
                                                            <button type="submit" class="ppb-sc-btn ppb-sc-btn-sm <?php echo $is_snap ? 'ppb-sc-btn-outline' : 'ppb-sc-btn-primary'; ?>" style="font-size:11px;padding:3px 8px;">
                                                                <?php echo $is_snap ? 'Ke Live' : 'Pakai Snapshot'; ?>
                                                            </button>
                                                        </form>
                                                        <a class="ppb-sc-btn ppb-sc-btn-ghost ppb-sc-btn-sm" style="font-size:11px;padding:3px 8px;" href="<?php echo esc_url(admin_url('admin.php?page=ppb-lamdik-data-center&tab=editor&sel_module=' . $mk . '&sel_unit=' . $ps)); ?>">Edit</a>
                                                        <form method="post" style="display:inline;">
                                                            <?php wp_nonce_field('ppb_ldc_nonce_action', 'ppb_ldc_nonce'); ?>
                                                            <input type="hidden" name="ppb_ldc_action" value="copy_live_cell" />
                                                            <input type="hidden" name="mkey" value="<?php echo esc_attr($mk); ?>" />
                                                            <input type="hidden" name="unit" value="<?php echo esc_attr($ps); ?>" />
                                                            <button type="submit" class="ppb-sc-btn ppb-sc-btn-ghost ppb-sc-btn-sm" style="font-size:11px;padding:3px 6px;" title="Salin nilai aktual ke snapshot">📋</button>
                                                        </form>
                                                    </div>
                                                </td>
                                            <?php endforeach; ?>
                                            <td>
                                                <a href="<?php echo esc_url(home_url('/akreditasi/' . $mm['slug'] . '/')); ?>" target="_blank" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm">↗ Buka</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <script>
                (function(){
                    var countEl = document.getElementById('ppb-ldc-bulk-count');
                    function syncCount(){
                        var n = document.querySelectorAll('.ppb-ldc-cell-chk:checked').length;
                        if (countEl) countEl.textContent = String(n);
                    }
                    document.querySelectorAll('.ppb-ldc-cell-chk').forEach(function(cb){
                        cb.addEventListener('change', syncCount);
                    });
                    var btnAll = document.getElementById('ppb-ldc-check-all');
                    if (btnAll) btnAll.addEventListener('click', function(){
                        document.querySelectorAll('.ppb-ldc-cell-chk,.ppb-ldc-row-toggle,.ppb-ldc-col-toggle').forEach(function(c){ c.checked = true; });
                        syncCount();
                    });
                    var btnNone = document.getElementById('ppb-ldc-uncheck-all');
                    if (btnNone) btnNone.addEventListener('click', function(){
                        document.querySelectorAll('.ppb-ldc-cell-chk,.ppb-ldc-row-toggle,.ppb-ldc-col-toggle').forEach(function(c){ c.checked = false; });
                        syncCount();
                    });
                    document.querySelectorAll('.ppb-ldc-row-toggle').forEach(function(rt){
                        rt.addEventListener('change', function(){
                            var m = rt.getAttribute('data-module');
                            document.querySelectorAll('.ppb-ldc-cell-chk[data-module="' + m + '"]').forEach(function(c){ c.checked = rt.checked; });
                            syncCount();
                        });
                    });
                    document.querySelectorAll('.ppb-ldc-col-toggle').forEach(function(ct){
                        ct.addEventListener('change', function(){
                            var u = ct.getAttribute('data-unit');
                            document.querySelectorAll('.ppb-ldc-cell-chk[data-unit="' + u + '"]').forEach(function(c){ c.checked = ct.checked; });
                            syncCount();
                        });
                    });
                    syncCount();
                })();
                </script>
            </div>

            <!-- ============ TAB 2: EDITOR SNAPSHOT & SELISIH ============ -->
            <div class="ppb-sc-tab-panel" data-sc-tab-panel="editor">
                <?php
                $cur_mode = $cfg['mode_matrix'][$sel_module][$sel_unit] ?? 'live';
                $cur_meta = $cfg['snapshot_meta'][$sel_module][$sel_unit] ?? array();
                $diff_rows = ppb_lamdik_compute_module_diff($sel_module, $sel_unit);
                ?>
                <div class="ppb-sc-card" style="margin-bottom:16px;">
                    <div class="ppb-sc-card-body">
                        <form method="get" style="display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;">
                            <input type="hidden" name="page" value="ppb-lamdik-data-center" />
                            <input type="hidden" name="tab" value="editor" />
                            <div class="ppb-sc-field" style="min-width:240px;">
                                <label class="ppb-sc-label">Pilih Modul LAMDIK</label>
                                <select name="sel_module" class="ppb-sc-select">
                                    <?php foreach ($modules as $mk => $mm) : ?>
                                        <option value="<?php echo esc_attr($mk); ?>" <?php selected($sel_module, $mk); ?>><?php echo esc_html($mm['icon'] . ' ' . $mm['title']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="ppb-sc-field" style="min-width:180px;">
                                <label class="ppb-sc-label">Program Studi / Jenjang</label>
                                <select name="sel_unit" class="ppb-sc-select">
                                    <?php foreach ($prodi_map as $ps => $pm) : ?>
                                        <option value="<?php echo esc_attr($ps); ?>" <?php selected($sel_unit, $ps); ?>><?php echo esc_html($pm['kode'] . ' — ' . $pm['nama']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" class="ppb-sc-btn ppb-sc-btn-outline">Tampilkan Editor</button>
                        </form>
                    </div>
                </div>

                <?php if (!empty($gs_cfg['pending_conflict'])) : ?>
                    <div class="ppb-sc-alert ppb-sc-callout ppb-sc-callout-warning" style="margin-bottom:16px;">
                        ⚠️ <strong>Perhatian Konflik Google Sheet:</strong> <?php echo esc_html($gs_cfg['pending_conflict']['message'] ?? 'Google Sheet baru berubah.'); ?> Silakan periksa tab <em>Google Sheets (2-Arah)</em> sebelum melakukan Push.
                    </div>
                <?php endif; ?>

                <form method="post">
                    <?php wp_nonce_field('ppb_ldc_nonce_action', 'ppb_ldc_nonce'); ?>
                    <input type="hidden" name="sel_module" value="<?php echo esc_attr($sel_module); ?>" />
                    <input type="hidden" name="sel_unit" value="<?php echo esc_attr($sel_unit); ?>" />

                    <div class="ppb-sc-card" style="margin-bottom:16px;">
                        <div class="ppb-sc-card-header">
                            <h2 class="ppb-sc-card-title">Pengaturan Transparansi &amp; Mode — <?php echo esc_html($modules[$sel_module]['short'] . ' (' . strtoupper($sel_unit) . ')'); ?></h2>
                            <p class="ppb-sc-card-desc">Badge status ini tampil terbuka agar pembaca mengetahui apakah angka berasal dari sistem live atau snapshot terkurasi.</p>
                        </div>
                        <div class="ppb-sc-card-body">
                            <div class="ppb-sc-grid-3">
                                <div class="ppb-sc-field">
                                    <label class="ppb-sc-label">Mode Sumber Data Aktif</label>
                                    <select name="snap_mode" class="ppb-sc-select">
                                        <option value="live" <?php selected($cur_mode, 'live'); ?>>✅ Live — Gunakan Data Aktual Sistem</option>
                                        <option value="snapshot" <?php selected($cur_mode, 'snapshot'); ?>>📌 Snapshot Override — Gunakan Data Khusus Akreditasi</option>
                                    </select>
                                </div>
                                <div class="ppb-sc-field">
                                    <label class="ppb-sc-label">Preset Label Badge Transparan</label>
                                    <select name="snap_preset" class="ppb-sc-select">
                                        <?php foreach ($presets as $pk => $pv) : if ($pk === 'live_system') continue; ?>
                                            <option value="<?php echo esc_attr($pk); ?>" <?php selected($cur_meta['status_preset'] ?? 'snapshot_curated', $pk); ?>><?php echo esc_html($pv['label']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="ppb-sc-field">
                                    <label class="ppb-sc-label">Label Kustom (Opsional)</label>
                                    <input type="text" name="snap_custom_label" class="ppb-sc-input" value="<?php echo esc_attr($cur_meta['custom_label'] ?? ''); ?>" placeholder="Kosongkan untuk pakai preset" />
                                </div>
                                <div class="ppb-sc-field" style="grid-column:1 / -1;">
                                    <label class="ppb-sc-label">Catatan Publik (Tampil di Banner/Tooltip Grafik)</label>
                                    <input type="text" name="snap_note_public" class="ppb-sc-input" value="<?php echo esc_attr($cur_meta['note_public'] ?? ''); ?>" placeholder="Mis. Angka menunggu sinkronisasi Feeder PDDikti semester genap" />
                                </div>
                                <div class="ppb-sc-field">
                                    <label class="ppb-sc-label">Catatan Internal Admin (Privat WP Admin)</label>
                                    <input type="text" name="snap_note_internal" class="ppb-sc-input" value="<?php echo esc_attr($cur_meta['note_internal'] ?? ''); ?>" placeholder="Rencana update atau PIC" />
                                </div>
                                <div class="ppb-sc-field" style="grid-column:span 2;">
                                    <label class="ppb-sc-label">Alasan Perubahan (Tercatat di Log Audit)</label>
                                    <input type="text" name="snap_reason" class="ppb-sc-input" value="" placeholder="Mis. Penyesuaian data borang LED 3.0 per rapat GPM" />
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="ppb-sc-card" style="margin-bottom:18px;">
                        <div class="ppb-sc-card-header">
                            <h2 class="ppb-sc-card-title">Perbandingan Side-by-Side: Aktual Sistem vs Snapshot Override</h2>
                            <p class="ppb-sc-card-desc">Kolom <strong>Selisih (Δ &amp; %)</strong> dihitung otomatis untuk mempermudah rekonsiliasi ketika data sistem sudah diperbarui.</p>
                        </div>
                        <div class="ppb-sc-card-body">
                            <div class="ppb-sc-table-wrap">
                                <table class="widefat striped">
                                    <thead>
                                        <tr>
                                            <th>Indikator</th>
                                            <th>Aktual Sistem</th>
                                            <th>Nilai Snapshot Override</th>
                                            <th>Selisih (Δ / %)</th>
                                            <th>Benchmark</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($diff_rows as $mk => $dr) :
                                            $val_input = $dr['has_snap'] ? $dr['snapshot'] : $dr['live'];
                                            $delta_cls = $dr['synced'] ? 'ppb-sc-badge-success' : 'ppb-sc-badge-warning';
                                        ?>
                                            <tr>
                                                <td><strong><?php echo esc_html($dr['label']); ?></strong><div class="ppb-sc-hint ppb-sc-mono" style="font-size:10.5px;"><?php echo esc_html($mk); ?></div></td>
                                                <td class="ppb-sc-mono"><?php echo esc_html(ppb_lamdik_fmt_val($dr['live'], $dr['type'])); ?></td>
                                                <td>
                                                    <input type="number" step="any" class="ppb-sc-input ppb-sc-mono" style="max-width:170px;" name="snap_metrics[<?php echo esc_attr($mk); ?>]" value="<?php echo esc_attr((string) $val_input); ?>" />
                                                </td>
                                                <td>
                                                    <?php if ($dr['synced']) : ?>
                                                        <span class="ppb-sc-badge ppb-sc-badge-success">Selaras</span>
                                                    <?php else : ?>
                                                        <span class="ppb-sc-badge <?php echo $delta_cls; ?> ppb-sc-mono">
                                                            <?php echo ($dr['delta'] >= 0 ? '+' : '') . esc_html(ppb_lamdik_fmt_val($dr['delta'], $dr['type'])); ?>
                                                            <?php if ($dr['delta_pct'] !== null) echo ' (' . ($dr['delta_pct'] >= 0 ? '+' : '') . $dr['delta_pct'] . '%)'; ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="ppb-sc-mono"><?php echo $dr['benchmark'] !== null ? esc_html(ppb_lamdik_fmt_val($dr['benchmark'], $dr['type'])) : '—'; ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="ppb-sc-sticky-bar">
                        <span class="ppb-sc-hint">Terakhir diperbarui: <strong><?php echo esc_html(($cur_meta['updated_at'] ?? '') ?: 'Belum pernah'); ?></strong> <?php if (!empty($cur_meta['updated_by'])) echo 'oleh ' . esc_html($cur_meta['updated_by']); ?></span>
                        <div style="display:flex;gap:8px;flex-wrap:wrap;">
                            <button type="submit" name="ppb_ldc_action" value="save_snapshot" class="ppb-sc-btn ppb-sc-btn-primary">💾 Simpan di WP</button>
                            <button type="submit" name="ppb_ldc_action" value="save_snapshot_push" class="ppb-sc-btn ppb-sc-btn-gold" <?php disabled(!$gs_ready); ?>>🚀 Simpan &amp; Push ke Sheet</button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- ============ TAB 3: ENTRI DATA MODUL BARU ============ -->
            <div class="ppb-sc-tab-panel" data-sc-tab-panel="records">
                <?php
                $rec_schema = $schemas[$sel_record_key];
                $rec_rows   = ppb_lamdik_get_records($sel_record_key);
                $has_draft  = ppb_lamdik_has_draft_seed($sel_record_key);
                ?>
                <div class="ppb-sc-toolbar" style="flex-wrap:wrap;gap:8px;margin-bottom:14px;">
                    <div style="display:flex;flex-wrap:wrap;gap:6px;">
                        <?php foreach ($schemas as $rk => $sm) :
                            $act = ($rk === $sel_record_key);
                        ?>
                            <a href="<?php echo esc_url(admin_url('admin.php?page=ppb-lamdik-data-center&tab=records&sel_record=' . $rk)); ?>" class="ppb-sc-btn ppb-sc-btn-sm <?php echo $act ? 'ppb-sc-btn-primary' : 'ppb-sc-btn-outline'; ?>">
                                <?php echo esc_html($sm['label']); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=ppb-excel-import')); ?>" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm">📥 Import / Export Excel</a>
                </div>

                <?php if ($has_draft) : ?>
                    <div class="ppb-sc-alert ppb-sc-callout ppb-sc-callout-warning" style="margin-bottom:14px;display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px;">
                        <span>⚠️ Tabel <strong><?php echo esc_html($rec_schema['label']); ?></strong> masih memuat <strong>Draft / Contoh Data Awal</strong>. Sunting dengan data resmi, impor Excel, tarik dari Google Sheet, atau klik verifikasi.</span>
                        <form method="post">
                            <?php wp_nonce_field('ppb_ldc_nonce_action', 'ppb_ldc_nonce'); ?>
                            <input type="hidden" name="sel_record" value="<?php echo esc_attr($sel_record_key); ?>" />
                            <button type="submit" name="ppb_ldc_action" value="verify_records" class="ppb-sc-btn ppb-sc-btn-sm ppb-sc-btn-primary">✅ Tandai Semua Terverifikasi</button>
                        </form>
                    </div>
                <?php endif; ?>

                <form method="post">
                    <?php wp_nonce_field('ppb_ldc_nonce_action', 'ppb_ldc_nonce'); ?>
                    <input type="hidden" name="sel_record" value="<?php echo esc_attr($sel_record_key); ?>" />
                    <div class="ppb-sc-card" style="margin-bottom:16px;">
                        <div class="ppb-sc-card-header">
                            <h2 class="ppb-sc-card-title"><?php echo esc_html($rec_schema['label']); ?> (<?php echo count($rec_rows); ?> baris &middot; Tab Sheet: <code><?php echo esc_html($rec_schema['sheet_tab']); ?></code>)</h2>
                            <p class="ppb-sc-card-desc">Sunting langsung di tabel atau gunakan baris kosong paling bawah untuk menambah entri baru.</p>
                        </div>
                        <div class="ppb-sc-card-body">
                            <div class="ppb-sc-table-wrap" style="overflow-x:auto;">
                                <table class="widefat striped" style="min-width:980px;">
                                    <thead>
                                        <tr>
                                            <th style="width:48px;">Hapus</th>
                                            <?php foreach ($rec_schema['columns'] as $col => $cmeta) : ?>
                                                <th><?php echo esc_html($cmeta['label']); ?></th>
                                            <?php endforeach; ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($rec_rows as $ri => $row) : ?>
                                            <tr>
                                                <td style="text-align:center;">
                                                    <input type="checkbox" name="rec_rows[<?php echo (int) $ri; ?>][_delete]" value="1" title="Centang untuk menghapus baris ini" />
                                                    <?php if (!empty($row['is_seed_draft'])) : ?>
                                                        <div style="font-size:9px;color:#b45309;font-weight:700;">DRAFT</div>
                                                    <?php endif; ?>
                                                </td>
                                                <?php foreach ($rec_schema['columns'] as $col => $cmeta) :
                                                    $cval = $row[$col] ?? '';
                                                ?>
                                                    <td>
                                                        <input type="text" class="ppb-sc-input" style="min-width:<?php echo ($cmeta['type'] === 'id' || $cmeta['type'] === 'unit' || $cmeta['type'] === 'periode') ? '78px' : '125px'; ?>;min-height:30px;padding:3px 6px;font-size:12px;" name="rec_rows[<?php echo (int) $ri; ?>][<?php echo esc_attr($col); ?>]" value="<?php echo esc_attr((string) $cval); ?>" />
                                                    </td>
                                                <?php endforeach; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                        <tr style="background:#f0fdf4;">
                                            <td style="font-weight:700;color:#166534;font-size:11px;text-align:center;">BARU</td>
                                            <?php foreach ($rec_schema['columns'] as $col => $cmeta) : ?>
                                                <td>
                                                    <input type="text" class="ppb-sc-input" style="min-width:<?php echo ($cmeta['type'] === 'id' || $cmeta['type'] === 'unit' || $cmeta['type'] === 'periode') ? '78px' : '125px'; ?>;min-height:30px;padding:3px 6px;font-size:12px;" name="rec_new[<?php echo esc_attr($col); ?>]" placeholder="<?php echo esc_attr($cmeta['label']); ?>" />
                                                </td>
                                            <?php endforeach; ?>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="ppb-sc-sticky-bar">
                        <label style="font-size:12.5px;display:flex;align-items:center;gap:6px;">
                            <input type="checkbox" name="mark_all_verified" value="1" /> Tandai seluruh baris tersimpan sebagai <strong>Terverifikasi</strong>
                        </label>
                        <div style="display:flex;gap:8px;flex-wrap:wrap;">
                            <button type="submit" name="ppb_ldc_action" value="save_records" class="ppb-sc-btn ppb-sc-btn-primary">💾 Simpan Baris</button>
                            <button type="submit" name="ppb_ldc_action" value="save_records_push" class="ppb-sc-btn ppb-sc-btn-gold" <?php disabled(!$gs_ready); ?>>🚀 Simpan &amp; Push ke Sheet</button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- ============ TAB 4: SINKRONISASI GOOGLE SHEETS 2-ARAH ============ -->
            <div class="ppb-sc-tab-panel" data-sc-tab-panel="gsheet">
                <?php if (!empty($gs_cfg['pending_conflict'])) : ?>
                    <div class="ppb-sc-alert ppb-sc-callout ppb-sc-callout-warning" style="margin-bottom:16px;">
                        <strong>⚠️ Konflik Versi Terdeteksi (<?php echo esc_html($gs_cfg['pending_conflict']['detected_at'] ?? ''); ?>)</strong>
                        <p style="margin:6px 0 10px;font-size:13px;"><?php echo esc_html($gs_cfg['pending_conflict']['message'] ?? ''); ?></p>
                        <div style="display:flex;flex-wrap:wrap;gap:8px;">
                            <form method="post">
                                <?php wp_nonce_field('ppb_ldc_nonce_action', 'ppb_ldc_nonce'); ?>
                                <button type="submit" name="ppb_ldc_action" value="gsheet_preview_pull" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm">🔍 Tinjau &amp; Tarik Versi Sheet</button>
                            </form>
                            <form method="post" onsubmit="return confirm('Yakin ingin menimpa Google Sheet dengan data WP Admin saat ini?');">
                                <?php wp_nonce_field('ppb_ldc_nonce_action', 'ppb_ldc_nonce'); ?>
                                <button type="submit" name="ppb_ldc_action" value="gsheet_force_push" class="ppb-sc-btn ppb-sc-btn-danger ppb-sc-btn-sm">⬆ Timpa Sheet dengan Versi WP</button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (is_array($preview_result) && !empty($preview_result['summary'])) : ?>
                    <div class="ppb-sc-card" style="margin-bottom:16px;border-color:#2563eb;">
                        <div class="ppb-sc-card-header">
                            <h2 class="ppb-sc-card-title">🔍 Pratinjau Selisih Pull (Revisi Sheet #<?php echo (int) $preview_result['sheet_revision']; ?>)</h2>
                            <p class="ppb-sc-card-desc">Centang tab yang ingin diterapkan ke WordPress. Tab berstatus konflik tidak akan menimpa kecuali Anda mencentang izin timpa konflik.</p>
                        </div>
                        <div class="ppb-sc-card-body">
                            <form method="post">
                                <?php wp_nonce_field('ppb_ldc_nonce_action', 'ppb_ldc_nonce'); ?>
                                <input type="hidden" name="preview_token" value="<?php echo esc_attr($preview_result['preview_token']); ?>" />
                                <div class="ppb-sc-table-wrap" style="margin-bottom:12px;">
                                    <table class="widefat striped">
                                        <thead><tr><th>Pilih</th><th>Tab Sheet</th><th>WP Lokal</th><th>Sheet</th><th>+ Baru</th><th>~ Ubah</th><th>− Hapus</th><th>Status</th></tr></thead>
                                        <tbody>
                                            <?php foreach ($preview_result['summary'] as $tn => $df) : ?>
                                                <tr>
                                                    <td><input type="checkbox" name="apply_tabs[]" value="<?php echo esc_attr($tn); ?>" <?php checked(!$df['conflict'] && $df['has_changes']); ?> /></td>
                                                    <td><code><?php echo esc_html($tn); ?></code><div class="ppb-sc-hint" style="font-size:11px;"><?php echo esc_html($df['label']); ?></div></td>
                                                    <td class="ppb-sc-mono"><?php echo (int) $df['local_count']; ?></td>
                                                    <td class="ppb-sc-mono"><?php echo (int) $df['remote_count']; ?></td>
                                                    <td class="ppb-sc-mono" style="color:#166534;">+<?php echo (int) $df['added']; ?></td>
                                                    <td class="ppb-sc-mono" style="color:#b45309;">~<?php echo (int) $df['changed']; ?></td>
                                                    <td class="ppb-sc-mono" style="color:#dc2626;">−<?php echo (int) $df['removed']; ?></td>
                                                    <td>
                                                        <?php if (!empty($df['conflict'])) : ?>
                                                            <span class="ppb-sc-badge ppb-sc-badge-destructive">⚠️ Konflik 2 Sisi</span>
                                                        <?php elseif (!empty($df['has_changes'])) : ?>
                                                            <span class="ppb-sc-badge ppb-sc-badge-warning">Ada Perubahan</span>
                                                        <?php else : ?>
                                                            <span class="ppb-sc-badge ppb-sc-badge-success">Selaras</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px;">
                                    <label style="font-size:12.5px;"><input type="checkbox" name="allow_conflict_overwrite" value="1" /> Izinkan timpa lokal untuk tab yang konflik</label>
                                    <button type="submit" name="ppb_ldc_action" value="gsheet_apply_pull" class="ppb-sc-btn ppb-sc-btn-primary">✅ Terapkan ke WordPress</button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="ppb-sc-grid-2" style="margin-bottom:16px;">
                    <div class="ppb-sc-card">
                        <div class="ppb-sc-card-header">
                            <h2 class="ppb-sc-card-title">Konfigurasi Apps Script Bridge</h2>
                            <p class="ppb-sc-card-desc">Meniru pola aman <code>sipadu-gdrive-bridge.gs</code>: Sheet tetap privat, token dikirim lewat body JSON POST.</p>
                        </div>
                        <div class="ppb-sc-card-body">
                            <form method="post">
                                <?php wp_nonce_field('ppb_ldc_nonce_action', 'ppb_ldc_nonce'); ?>
                                <div class="ppb-sc-stack">
                                    <label style="display:flex;align-items:center;gap:8px;font-weight:600;">
                                        <input type="checkbox" name="gs[enabled]" value="1" <?php checked($gs_cfg['enabled']); ?> />
                                        Aktifkan Sinkronisasi 2-Arah Google Sheets
                                    </label>
                                    <div class="ppb-sc-field">
                                        <label class="ppb-sc-label">Web App URL Apps Script (<code>/exec</code>)</label>
                                        <input type="url" name="gs[webapp_url]" class="ppb-sc-input ppb-sc-mono" value="<?php echo esc_attr($gs_cfg['webapp_url']); ?>" placeholder="https://script.google.com/macros/s/AKfycb.../exec" />
                                    </div>
                                    <div class="ppb-sc-field">
                                        <label class="ppb-sc-label">Spreadsheet ID atau URL Sheet</label>
                                        <input type="text" name="gs[spreadsheet_id]" class="ppb-sc-input ppb-sc-mono" value="<?php echo esc_attr($gs_cfg['spreadsheet_id']); ?>" placeholder="1BxiMVs0XRA5nFMdKvBdBZjgmUUqptlbs74OgvE2upms" />
                                    </div>
                                    <div class="ppb-sc-field">
                                        <label class="ppb-sc-label">Secret Token (sama dengan Script Properties)</label>
                                        <input type="password" name="gs[secret_token]" class="ppb-sc-input ppb-sc-mono" value="" placeholder="<?php echo esc_attr($masked_token !== '' ? 'Tersimpan (' . $masked_token . ') — isi untuk mengganti' : 'Masukkan token acak panjang'); ?>" autocomplete="new-password" />
                                    </div>
                                    <div class="ppb-sc-grid-2">
                                        <div class="ppb-sc-field">
                                            <label class="ppb-sc-label">Jadwal Auto-Sync (WP-Cron)</label>
                                            <select name="gs[cron_schedule]" class="ppb-sc-select">
                                                <option value="off" <?php selected($gs_cfg['cron_schedule'], 'off'); ?>>Nonaktif (Manual saja)</option>
                                                <option value="hourly" <?php selected($gs_cfg['cron_schedule'], 'hourly'); ?>>Setiap Jam</option>
                                                <option value="twicedaily" <?php selected($gs_cfg['cron_schedule'], 'twicedaily'); ?>>2&times; Sehari</option>
                                                <option value="daily" <?php selected($gs_cfg['cron_schedule'], 'daily'); ?>>Harian</option>
                                            </select>
                                        </div>
                                        <div class="ppb-sc-field">
                                            <label class="ppb-sc-label">Sumber Preferensi</label>
                                            <select name="gs[preferred_source]" class="ppb-sc-select">
                                                <option value="hybrid" <?php selected($gs_cfg['preferred_source'], 'hybrid'); ?>>Hybrid (Deteksi Konflik)</option>
                                                <option value="sheet_first" <?php selected($gs_cfg['preferred_source'], 'sheet_first'); ?>>Google Sheet Utama</option>
                                                <option value="wp_first" <?php selected($gs_cfg['preferred_source'], 'wp_first'); ?>>WP Admin Utama</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="ppb-sc-field">
                                        <label class="ppb-sc-label">Tab yang Disinkronkan</label>
                                        <div style="display:flex;flex-wrap:wrap;gap:8px;">
                                            <?php foreach ($tab_map as $tn => $tm) : ?>
                                                <label class="ppb-sc-badge ppb-sc-badge-outline" style="cursor:pointer;padding:4px 8px;">
                                                    <input type="checkbox" name="gs[sync_tabs][]" value="<?php echo esc_attr($tn); ?>" <?php checked(in_array($tn, $gs_cfg['sync_tabs'], true)); ?> style="margin-right:4px;" />
                                                    <?php echo esc_html($tn); ?>
                                                </label>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <button type="submit" name="ppb_ldc_action" value="gsheet_save_config" class="ppb-sc-btn ppb-sc-btn-primary">💾 Simpan Konfigurasi Bridge</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="ppb-sc-card">
                        <div class="ppb-sc-card-header">
                            <h2 class="ppb-sc-card-title">Kontrol Sinkronisasi &amp; Status</h2>
                            <p class="ppb-sc-card-desc">Revisi Sheet terakhir tercatat: <strong class="ppb-sc-mono">#<?php echo (int) $gs_cfg['last_known_sheet_revision']; ?></strong></p>
                        </div>
                        <div class="ppb-sc-card-body">
                            <div class="ppb-sc-stack">
                                <div style="background:var(--shadcn-muted,#f4f4f5);border-radius:8px;padding:12px;font-size:12.5px;line-height:1.6;">
                                    <div><strong>Status Terakhir:</strong> <?php echo esc_html($gs_cfg['last_sync_status'] ?: 'Belum pernah tersambung'); ?></div>
                                    <div><strong>Waktu:</strong> <?php echo esc_html($gs_cfg['last_sync_at'] ?: '—'); ?> (<?php echo esc_html($gs_cfg['last_sync_direction'] ?: '—'); ?>)</div>
                                    <?php if (!empty($gs_cfg['last_sync_error'])) : ?>
                                        <div style="color:#dc2626;"><strong>Error:</strong> <?php echo esc_html($gs_cfg['last_sync_error']); ?></div>
                                    <?php endif; ?>
                                </div>
                                <form method="post" class="ppb-sc-stack">
                                    <?php wp_nonce_field('ppb_ldc_nonce_action', 'ppb_ldc_nonce'); ?>
                                    <button type="submit" name="ppb_ldc_action" value="gsheet_ping" class="ppb-sc-btn ppb-sc-btn-outline" <?php disabled(!$gs_ready); ?>>🔌 1. Test Koneksi (Ping)</button>
                                    <button type="submit" name="ppb_ldc_action" value="gsheet_init_schema" class="ppb-sc-btn ppb-sc-btn-outline" <?php disabled(!$gs_ready); ?>>🧱 2. Siapkan Tab &amp; Header di Sheet</button>
                                    <button type="submit" name="ppb_ldc_action" value="gsheet_push_all" class="ppb-sc-btn ppb-sc-btn-gold" <?php disabled(!$gs_ready); ?>>⬆ 3. Push Data WP &rarr; Google Sheet</button>
                                    <button type="submit" name="ppb_ldc_action" value="gsheet_preview_pull" class="ppb-sc-btn ppb-sc-btn-primary" <?php disabled(!$gs_ready); ?>>⬇ 4. Tarik &amp; Pratinjau dari Sheet</button>
                                </form>
                                <p class="ppb-sc-hint">Tips: WP-Cron akan otomatis melewati tab yang berubah di kedua sisi (Sheet &amp; WP) untuk mencegah data tertimpa diam-diam.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <details class="ppb-sc-accordion-card">
                    <summary>
                        <span class="ppb-sc-accordion-card-left"><strong>📘 Panduan &amp; Kode Google Apps Script (<code>includes/lamdik-gsheet-bridge.gs</code>)</strong></span>
                        <span class="ppb-sc-badge ppb-sc-badge-secondary">Siap Salin</span>
                    </summary>
                    <div class="ppb-sc-accordion-card-body">
                        <ol style="margin:0 0 12px 18px;font-size:13px;line-height:1.7;">
                            <li>Buat Google Sheet baru (biarkan privat), lalu klik <strong>Extensions &rarr; Apps Script</strong>.</li>
                            <li>Hapus isi default <code>Code.gs</code>, salin seluruh kode di bawah, lalu simpan.</li>
                            <li>Buka <strong>Project Settings &rarr; Script Properties</strong>, tambahkan <code>LAMDIK_SECRET_TOKEN</code> dan <code>LAMDIK_SPREADSHEET_ID</code>.</li>
                            <li>Klik <strong>Deploy &rarr; New deployment &rarr; Web app</strong> (Execute as: <em>Me</em>, Who has access: <em>Anyone</em>).</li>
                            <li>Tempel URL <code>/exec</code> ke form di atas, lalu klik <em>Test Koneksi</em> &rarr; <em>Siapkan Tab &amp; Header</em> &rarr; <em>Push Data WP</em>.</li>
                        </ol>
                        <textarea class="ppb-sc-textarea ppb-sc-mono" rows="10" readonly style="font-size:11px;"><?php echo esc_textarea($bridge_code); ?></textarea>
                    </div>
                </details>
            </div>

            <!-- ============ TAB 5: PERIODE TS & BENCHMARK ============ -->
            <div class="ppb-sc-tab-panel" data-sc-tab-panel="benchmark">
                <form method="post">
                    <?php wp_nonce_field('ppb_ldc_nonce_action', 'ppb_ldc_nonce'); ?>
                    <input type="hidden" name="ppb_ldc_action" value="save_benchmarks" />
                    <div class="ppb-sc-card" style="margin-bottom:16px;">
                        <div class="ppb-sc-card-header">
                            <h2 class="ppb-sc-card-title">Periode Tahun Akademik TS (Dinamis)</h2>
                            <p class="ppb-sc-card-desc">Mengubah tahun akhir TS akan memperbarui seluruh label grafik <code>TS-2</code>, <code>TS-1</code>, dan <code>TS</code>.</p>
                        </div>
                        <div class="ppb-sc-card-body">
                            <div class="ppb-sc-grid-4">
                                <div class="ppb-sc-field">
                                    <label class="ppb-sc-label">Tahun Akhir TS (YYYY)</label>
                                    <input type="number" name="ts_year_end" class="ppb-sc-input ppb-sc-mono" min="2020" max="2040" value="<?php echo (int) $cfg['ts_year_end']; ?>" />
                                </div>
                                <?php foreach ($periods as $pk => $pv) : ?>
                                    <div class="ppb-sc-field">
                                        <label class="ppb-sc-label">Label <?php echo esc_html($pk); ?></label>
                                        <div class="ppb-sc-input ppb-sc-mono" style="background:var(--shadcn-muted,#f4f4f5);display:flex;align-items:center;"><?php echo esc_html($pv['year_label']); ?></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <div class="ppb-sc-card" style="margin-bottom:18px;">
                        <div class="ppb-sc-card-header">
                            <h2 class="ppb-sc-card-title">Target / Benchmark Standar LAMDIK IAPSK 3.0</h2>
                            <p class="ppb-sc-card-desc">Mengatur garis batas target grafik dan ambang warna hijau/kuning/merah pada Semi-Circle Gauge.</p>
                        </div>
                        <div class="ppb-sc-card-body">
                            <div class="ppb-sc-grid-3">
                                <?php foreach ($bench_defs as $bk => $bm) : ?>
                                    <div class="ppb-sc-field">
                                        <label class="ppb-sc-label"><?php echo esc_html($bm['label']); ?> <?php if ($bm['unit']) echo '<span class="ppb-sc-muted">(' . esc_html($bm['unit']) . ')</span>'; ?></label>
                                        <input type="number" step="any" name="benchmarks[<?php echo esc_attr($bk); ?>]" class="ppb-sc-input ppb-sc-mono" value="<?php echo esc_attr((string) ($cfg['benchmarks'][$bk] ?? $bm['default'])); ?>" />
                                        <span class="ppb-sc-hint"><?php echo esc_html($bm['desc']); ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <div class="ppb-sc-sticky-bar">
                        <span class="ppb-sc-hint">Perubahan langsung diterapkan ke seluruh grafik &amp; gauge publik.</span>
                        <button type="submit" class="ppb-sc-btn ppb-sc-btn-primary">💾 Simpan Periode &amp; Benchmark</button>
                    </div>
                </form>
            </div>

            <!-- ============ TAB 6: LOG AUDIT PERUBAHAN ============ -->
            <div class="ppb-sc-tab-panel" data-sc-tab-panel="audit">
                <?php
                $aud_mod = isset($_GET['aud_mod']) ? sanitize_key(wp_unslash($_GET['aud_mod'])) : '';
                $aud_src = isset($_GET['aud_src']) ? sanitize_key(wp_unslash($_GET['aud_src'])) : '';
                $audit_rows = ppb_lamdik_get_audit_log($aud_mod, $aud_src, 150);
                ?>
                <div class="ppb-sc-card">
                    <div class="ppb-sc-card-header" style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;">
                        <div>
                            <h2 class="ppb-sc-card-title">Log Audit Perubahan (Maks. 250 Entri Terbaru)</h2>
                            <p class="ppb-sc-card-desc">Mencatat seluruh perubahan mode, snapshot, entri tabel, impor Excel, dan sinkronisasi Google Sheets.</p>
                        </div>
                        <a href="<?php echo esc_url($audit_export_url); ?>" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm">⬇ Export Log CSV</a>
                    </div>
                    <div class="ppb-sc-card-body">
                        <div class="ppb-sc-table-wrap">
                            <table class="widefat striped">
                                <thead>
                                    <tr><th>Waktu</th><th>Admin / Aktor</th><th>Sumber</th><th>Modul / Jenjang</th><th>Ringkasan</th><th>Alasan / Catatan</th></tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($audit_rows)) : ?>
                                        <tr><td colspan="6" style="text-align:center;color:#71717a;padding:18px;">Belum ada catatan perubahan.</td></tr>
                                    <?php else : foreach ($audit_rows as $ar) : ?>
                                        <tr>
                                            <td class="ppb-sc-mono" style="font-size:11.5px;white-space:nowrap;"><?php echo esc_html($ar['timestamp'] ?? ''); ?></td>
                                            <td><?php echo esc_html($ar['user_login'] ?? ''); ?></td>
                                            <td><span class="ppb-sc-badge ppb-sc-badge-outline"><?php echo esc_html($ar['source'] ?? ''); ?></span></td>
                                            <td class="ppb-sc-mono"><?php echo esc_html(($ar['module'] ?? '') . ' / ' . strtoupper($ar['unit'] ?? '')); ?></td>
                                            <td><?php echo esc_html($ar['summary'] ?? ''); ?></td>
                                            <td style="font-size:12px;color:#52525b;"><?php echo esc_html($ar['reason'] ?? '—'); ?></td>
                                        </tr>
                                    <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php
}
}
