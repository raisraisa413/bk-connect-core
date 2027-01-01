<?php
/**
 * Module: PPB FIP UNM - Google Sheets 2-Way Sync Client (LAMDIK IAPSK 3.0)
 * Description: Klien sinkronisasi 2-arah WordPress <-> Google Sheets via Google Apps Script
 *              Web App Bridge (privat, token POST body JSON). Mendukung:
 *              - Test koneksi (ping) & Auto-init tab/header (init_schema)
 *              - Pull 2-langkah dengan pratinjau selisih (preview -> apply)
 *              - Push WP -> Sheet dengan deteksi konflik revisi (expected_revision)
 *              - Auto-sync terjadwal WP-Cron (off / hourly / twicedaily / daily)
 * Author: Jurusan PPB FIP UNM
 */

if (!defined('ABSPATH')) exit;

if (!defined('PPB_LAMDIK_GSHEET_OPT')) {
    define('PPB_LAMDIK_GSHEET_OPT', 'ppb_lamdik_gsheet_config');
}
if (!defined('PPB_LAMDIK_GSHEET_CRON')) {
    define('PPB_LAMDIK_GSHEET_CRON', 'ppb_lamdik_gsheet_cron_event');
}

/* ========================================================================== */
/* 1. DEFINISI TAB, VALIDASI URL & KONFIGURASI BRIDGE                         */
/* ========================================================================== */

if (!function_exists('ppb_lamdik_gsheet_get_tab_map')) {
function ppb_lamdik_gsheet_get_tab_map() {
    $schemas = function_exists('ppb_lamdik_get_record_schemas') ? ppb_lamdik_get_record_schemas() : array();
    $map = array();
    foreach ($schemas as $rkey => $sm) {
        $map[$sm['sheet_tab']] = array(
            'tab'         => $sm['sheet_tab'],
            'dataset_key' => $rkey,
            'label'       => $sm['label'],
            'headers'     => array_keys($sm['columns']),
        );
    }
    $map['SNAPSHOT_OVERRIDE'] = array(
        'tab'         => 'SNAPSHOT_OVERRIDE',
        'dataset_key' => 'snapshot_override',
        'label'       => 'Konfigurasi & Snapshot Override',
        'headers'     => array('module_key', 'unit', 'mode', 'status_preset', 'custom_label', 'note_public', 'metrics_json', 'updated_at'),
    );
    $map['BENCHMARK'] = array(
        'tab'         => 'BENCHMARK',
        'dataset_key' => 'benchmark',
        'label'       => 'Tahun TS & Benchmark Target',
        'headers'     => array('benchmark_key', 'label', 'value', 'unit_satuan', 'keterangan'),
    );
    return $map;
}
}

if (!function_exists('ppb_lamdik_gsheet_validate_webapp_url')) {
function ppb_lamdik_gsheet_validate_webapp_url($url) {
    $u = trim((string) $url);
    if ($u === '') return '';
    $parsed = function_exists('wp_parse_url') ? wp_parse_url($u) : parse_url($u);
    if (!is_array($parsed)) return '';
    $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
    $host   = strtolower((string) ($parsed['host'] ?? ''));
    $path   = (string) ($parsed['path'] ?? '');
    if ($scheme !== 'https' || $host !== 'script.google.com') {
        return '';
    }
    if (strpos($path, '/macros/s/') !== 0) {
        return '';
    }
    return esc_url_raw($u);
}
}

if (!function_exists('ppb_lamdik_gsheet_extract_spreadsheet_id')) {
function ppb_lamdik_gsheet_extract_spreadsheet_id($raw) {
    $s = trim((string) $raw);
    if ($s === '') return '';
    if (preg_match('#/spreadsheets/d/([a-zA-Z0-9_-]+)#', $s, $m)) {
        return $m[1];
    }
    if (preg_match('/^[a-zA-Z0-9_-]{15,}$/', $s)) {
        return $s;
    }
    return sanitize_text_field(strtok($s, '?#'));
}
}

if (!function_exists('ppb_lamdik_gsheet_get_config')) {
function ppb_lamdik_gsheet_get_config() {
    $tabs = array_keys(ppb_lamdik_gsheet_get_tab_map());
    $def = array(
        'enabled'                   => false,
        'webapp_url'                => '',
        'spreadsheet_id'            => '',
        'secret_token'              => '',
        'cron_schedule'             => 'off',
        'preferred_source'          => 'hybrid',
        'sync_tabs'                 => $tabs,
        'last_sync_at'              => '',
        'last_sync_direction'       => '',
        'last_sync_status'          => '',
        'last_sync_error'           => '',
        'last_known_sheet_revision' => 0,
        'last_synced_hashes'        => array(),
        'pending_conflict'          => array(),
    );
    $saved = get_option(PPB_LAMDIK_GSHEET_OPT, array());
    if (!is_array($saved)) return $def;
    $out = wp_parse_args($saved, $def);
    $out['enabled'] = !empty($out['enabled']);
    if (!is_array($out['sync_tabs'])) $out['sync_tabs'] = $tabs;
    if (!is_array($out['last_synced_hashes'])) $out['last_synced_hashes'] = array();
    if (!is_array($out['pending_conflict'])) $out['pending_conflict'] = array();
    return $out;
}
}

if (!function_exists('ppb_lamdik_gsheet_is_ready')) {
function ppb_lamdik_gsheet_is_ready($cfg = null) {
    if ($cfg === null) $cfg = ppb_lamdik_gsheet_get_config();
    return !empty($cfg['enabled'])
        && ppb_lamdik_gsheet_validate_webapp_url($cfg['webapp_url'] ?? '') !== ''
        && trim((string) ($cfg['secret_token'] ?? '')) !== '';
}
}

if (!function_exists('ppb_lamdik_gsheet_save_config')) {
function ppb_lamdik_gsheet_save_config($raw) {
    $cur = ppb_lamdik_gsheet_get_config();
    $valid_tabs = array_keys(ppb_lamdik_gsheet_get_tab_map());

    $url_in = trim((string) ($raw['webapp_url'] ?? $cur['webapp_url']));
    $url_ok = $url_in === '' ? '' : ppb_lamdik_gsheet_validate_webapp_url($url_in);

    $token_in = trim((string) ($raw['secret_token'] ?? ''));
    $token_final = ($token_in !== '' && strpos($token_in, '••••') === false) ? $token_in : $cur['secret_token'];

    $sched = sanitize_key((string) ($raw['cron_schedule'] ?? $cur['cron_schedule']));
    if (!in_array($sched, array('off', 'hourly', 'twicedaily', 'daily'), true)) $sched = 'off';

    $pref = sanitize_key((string) ($raw['preferred_source'] ?? $cur['preferred_source']));
    if (!in_array($pref, array('hybrid', 'sheet_first', 'wp_first'), true)) $pref = 'hybrid';

    $sync_tabs = isset($raw['sync_tabs']) && is_array($raw['sync_tabs'])
        ? array_values(array_intersect($valid_tabs, array_map('strval', $raw['sync_tabs'])))
        : $cur['sync_tabs'];

    $out = $cur;
    $out['enabled']          = !empty($raw['enabled']);
    $out['webapp_url']       = $url_ok;
    $out['spreadsheet_id']   = ppb_lamdik_gsheet_extract_spreadsheet_id($raw['spreadsheet_id'] ?? $cur['spreadsheet_id']);
    $out['secret_token']     = $token_final;
    $out['cron_schedule']    = $sched;
    $out['preferred_source'] = $pref;
    $out['sync_tabs']        = !empty($sync_tabs) ? $sync_tabs : $valid_tabs;

    update_option(PPB_LAMDIK_GSHEET_OPT, $out, false);
    ppb_lamdik_gsheet_reschedule_cron($out);

    return array(
        'config'      => $out,
        'url_invalid' => ($url_in !== '' && $url_ok === ''),
    );
}
}

/* ========================================================================== */
/* 2. HTTP CLIENT BRIDGE & SERIALISASI TAB                                    */
/* ========================================================================== */

if (!function_exists('ppb_lamdik_gsheet_call_bridge')) {
function ppb_lamdik_gsheet_call_bridge($payload, $cfg = null) {
    if ($cfg === null) $cfg = ppb_lamdik_gsheet_get_config();
    $url = ppb_lamdik_gsheet_validate_webapp_url($cfg['webapp_url'] ?? '');
    if ($url === '' || trim((string) ($cfg['secret_token'] ?? '')) === '') {
        return array('ok' => false, 'error' => 'Konfigurasi Web App URL atau Secret Token belum lengkap / tidak valid.');
    }

    $body = is_array($payload) ? $payload : array();
    $body['token'] = (string) $cfg['secret_token'];

    $resp = wp_remote_post($url, array(
        'timeout'     => 30,
        'redirection' => 5,
        'headers'     => array('Content-Type' => 'application/json; charset=utf-8'),
        'body'        => wp_json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    ));

    if (is_wp_error($resp)) {
        return array('ok' => false, 'error' => $resp->get_error_message());
    }
    $code = (int) wp_remote_retrieve_response_code($resp);
    $raw  = (string) wp_remote_retrieve_body($resp);
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        return array('ok' => false, 'error' => 'Respons bridge bukan JSON valid (HTTP ' . $code . '). Pastikan Web App di-deploy dengan akses Anyone.');
    }
    return $data;
}
}

if (!function_exists('ppb_lamdik_gsheet_build_local_tab_rows')) {
function ppb_lamdik_gsheet_build_local_tab_rows($tab_name) {
    $map = ppb_lamdik_gsheet_get_tab_map();
    if (!isset($map[$tab_name])) return array();
    $dkey = $map[$tab_name]['dataset_key'];

    if ($dkey === 'snapshot_override') {
        $cfg     = ppb_lamdik_get_analytics_config();
        $modules = ppb_lamdik_get_module_registry();
        $prodi   = ppb_lamdik_get_prodi_map();
        $snaps   = ppb_lamdik_get_snapshots_raw();
        $rows    = array();
        foreach ($modules as $mkey => $mmeta) {
            foreach ($prodi as $ps => $pm) {
                $sm = $cfg['snapshot_meta'][$mkey][$ps] ?? array();
                $rows[] = array(
                    'module_key'    => $mkey,
                    'unit'          => $ps,
                    'mode'          => $cfg['mode_matrix'][$mkey][$ps] ?? 'live',
                    'status_preset' => $sm['status_preset'] ?? 'snapshot_curated',
                    'custom_label'  => $sm['custom_label'] ?? '',
                    'note_public'   => $sm['note_public'] ?? '',
                    'metrics_json'  => wp_json_encode($snaps[$mkey][$ps] ?? new stdClass(), JSON_UNESCAPED_UNICODE),
                    'updated_at'    => $sm['updated_at'] ?? '',
                );
            }
        }
        return $rows;
    }

    if ($dkey === 'benchmark') {
        $cfg  = ppb_lamdik_get_analytics_config();
        $defs = ppb_lamdik_get_benchmark_definitions();
        $rows = array(
            array('benchmark_key' => 'ts_label',    'label' => 'Label Tahun Akademik TS', 'value' => $cfg['ts_label'],    'unit_satuan' => 'tahun', 'keterangan' => 'Format YYYY/YYYY'),
            array('benchmark_key' => 'ts_year_end', 'label' => 'Tahun Akhir TS',          'value' => $cfg['ts_year_end'], 'unit_satuan' => 'tahun', 'keterangan' => 'Angka 4 digit, otomatis hitung TS-2 & TS-1'),
        );
        foreach ($defs as $bk => $bm) {
            $rows[] = array(
                'benchmark_key' => $bk,
                'label'         => $bm['label'],
                'value'         => $cfg['benchmarks'][$bk] ?? $bm['default'],
                'unit_satuan'   => $bm['unit'],
                'keterangan'    => $bm['desc'],
            );
        }
        return $rows;
    }

    $records = ppb_lamdik_get_records($dkey);
    $headers = $map[$tab_name]['headers'];
    $rows = array();
    foreach ($records as $r) {
        $line = array();
        foreach ($headers as $hk) {
            $line[$hk] = $r[$hk] ?? '';
        }
        $rows[] = $line;
    }
    return $rows;
}
}

/* ========================================================================== */
/* 3. PING, INIT SCHEMA, PUSH (WITH CONFLICT CHECK)                           */
/* ========================================================================== */

if (!function_exists('ppb_lamdik_gsheet_ping')) {
function ppb_lamdik_gsheet_ping() {
    $res = ppb_lamdik_gsheet_call_bridge(array('action' => 'ping'));
    $cfg = ppb_lamdik_gsheet_get_config();
    if (!empty($res['ok'])) {
        $cfg['last_sync_status'] = 'Terhubung: ' . ($res['spreadsheet_title'] ?? 'Sheet');
        $cfg['last_sync_error']  = '';
        if (isset($res['sheet_revision']) && $cfg['last_known_sheet_revision'] === 0) {
            $cfg['last_known_sheet_revision'] = (int) $res['sheet_revision'];
        }
    } else {
        $cfg['last_sync_error'] = (string) ($res['error'] ?? 'Gagal terhubung.');
    }
    update_option(PPB_LAMDIK_GSHEET_OPT, $cfg, false);
    return $res;
}
}

if (!function_exists('ppb_lamdik_gsheet_init_schema')) {
function ppb_lamdik_gsheet_init_schema($tabs = array()) {
    $map = ppb_lamdik_gsheet_get_tab_map();
    $cfg = ppb_lamdik_gsheet_get_config();
    $target = !empty($tabs) ? $tabs : $cfg['sync_tabs'];
    $schemas = array();
    foreach ($target as $tn) {
        if (isset($map[$tn])) $schemas[$tn] = $map[$tn]['headers'];
    }
    return ppb_lamdik_gsheet_call_bridge(array('action' => 'init_schema', 'schemas' => $schemas), $cfg);
}
}

if (!function_exists('ppb_lamdik_gsheet_push')) {
function ppb_lamdik_gsheet_push($tabs = array(), $force = false, $reason = 'Push manual dari WP Admin') {
    $cfg = ppb_lamdik_gsheet_get_config();
    if (!ppb_lamdik_gsheet_is_ready($cfg)) {
        return array('ok' => false, 'error' => 'Sinkronisasi Google Sheet belum diaktifkan atau konfigurasi belum lengkap.');
    }
    $map = ppb_lamdik_gsheet_get_tab_map();
    $target = !empty($tabs) ? array_values(array_intersect(array_keys($map), $tabs)) : $cfg['sync_tabs'];
    if (empty($target)) return array('ok' => false, 'error' => 'Tidak ada tab yang dipilih.');

    $push_tabs = array();
    $push_schemas = array();
    $new_hashes = $cfg['last_synced_hashes'];

    foreach ($target as $tn) {
        $dkey = $map[$tn]['dataset_key'];
        $push_schemas[$tn] = $map[$tn]['headers'];
        $push_tabs[$tn]    = ppb_lamdik_gsheet_build_local_tab_rows($tn);
        $new_hashes[$tn]   = ppb_lamdik_compute_dataset_hash($dkey);
    }

    $actor = 'wp_admin';
    if (function_exists('wp_get_current_user')) {
        $u = wp_get_current_user();
        if ($u && !empty($u->user_login)) $actor = $u->user_login;
    }

    $res = ppb_lamdik_gsheet_call_bridge(array(
        'action'            => 'push',
        'tabs'              => $push_tabs,
        'schemas'           => $push_schemas,
        'expected_revision' => $force ? 0 : (int) $cfg['last_known_sheet_revision'],
        'force'             => (bool) $force,
        'actor'             => $actor,
    ), $cfg);

    if (!empty($res['ok'])) {
        $cfg['last_sync_at']              = function_exists('current_time') ? current_time('mysql') : gmdate('Y-m-d H:i:s');
        $cfg['last_sync_direction']       = 'push';
        $cfg['last_sync_status']          = 'Berhasil Push (' . count($target) . ' tab)';
        $cfg['last_sync_error']           = '';
        $cfg['last_known_sheet_revision'] = (int) ($res['sheet_revision'] ?? $cfg['last_known_sheet_revision']);
        $cfg['last_synced_hashes']        = $new_hashes;
        $cfg['pending_conflict']          = array();
        update_option(PPB_LAMDIK_GSHEET_OPT, $cfg, false);
        ppb_lamdik_log_audit('gsheet_push', 'dashboard', 'all', 'Push ' . count($target) . ' tab ke Google Sheet (Rev #' . $cfg['last_known_sheet_revision'] . ')', $reason, 'gsheet_push', count($target));
    } elseif (($res['code'] ?? '') === 'CONFLICT') {
        $cfg['pending_conflict'] = array(
            'type'           => 'push_conflict',
            'detected_at'    => function_exists('current_time') ? current_time('mysql') : gmdate('Y-m-d H:i:s'),
            'message'        => (string) ($res['error'] ?? 'Google Sheet baru berubah.'),
            'sheet_revision' => (int) ($res['sheet_revision'] ?? 0),
            'tabs'           => $target,
        );
        $cfg['last_sync_error'] = $cfg['pending_conflict']['message'];
        update_option(PPB_LAMDIK_GSHEET_OPT, $cfg, false);
        ppb_lamdik_log_audit('gsheet_conflict', 'dashboard', 'all', 'Konflik terdeteksi saat Push ke Google Sheet', $cfg['pending_conflict']['message'], 'gsheet_push', 0);
    } else {
        $cfg['last_sync_error'] = (string) ($res['error'] ?? 'Push gagal.');
        update_option(PPB_LAMDIK_GSHEET_OPT, $cfg, false);
    }
    return $res;
}
}

/* ========================================================================== */
/* 4. PULL 2-LANGKAH: PREVIEW DIFF & APPLY                                    */
/* ========================================================================== */

if (!function_exists('ppb_lamdik_gsheet_compute_tab_diff')) {
function ppb_lamdik_gsheet_compute_tab_diff($tab_name, $remote_rows) {
    $map = ppb_lamdik_gsheet_get_tab_map();
    if (!isset($map[$tab_name])) return null;
    $dkey = $map[$tab_name]['dataset_key'];

    $local_rows = ppb_lamdik_gsheet_build_local_tab_rows($tab_name);
    $key_field = 'id';
    if ($dkey === 'snapshot_override') $key_field = '__snap_key';
    if ($dkey === 'benchmark') $key_field = 'benchmark_key';

    $index_rows = function($rows) use ($key_field) {
        $idx = array();
        foreach ((array) $rows as $i => $r) {
            if (!is_array($r)) continue;
            if ($key_field === '__snap_key') {
                $k = strtolower(trim((string) ($r['module_key'] ?? ''))) . '::' . strtolower(trim((string) ($r['unit'] ?? '')));
            } else {
                $k = strtolower(trim((string) ($r[$key_field] ?? ('row_' . $i))));
            }
            if ($k === '' || $k === '::') continue;
            $idx[$k] = $r;
        }
        return $idx;
    };

    $l_idx = $index_rows($local_rows);
    $r_idx = $index_rows($remote_rows);
    $added = 0; $changed = 0; $removed = 0;

    foreach ($r_idx as $k => $rv) {
        if (!isset($l_idx[$k])) {
            $added++;
        } else {
            $lv = $l_idx[$k];
            $diff_found = false;
            foreach ($map[$tab_name]['headers'] as $hk) {
                $a = trim((string) ($lv[$hk] ?? ''));
                $b = trim((string) ($rv[$hk] ?? ''));
                if ($a !== $b) {
                    if (is_numeric($a) && is_numeric($b) && abs((float) $a - (float) $b) < 0.0001) {
                        continue;
                    }
                    $diff_found = true; break;
                }
            }
            if ($diff_found) $changed++;
        }
    }
    foreach ($l_idx as $k => $lv) {
        if (!isset($r_idx[$k])) $removed++;
    }

    return array(
        'tab'           => $tab_name,
        'dataset_key'   => $dkey,
        'label'         => $map[$tab_name]['label'],
        'local_count'   => count($local_rows),
        'remote_count'  => count($remote_rows),
        'added'         => $added,
        'changed'       => $changed,
        'removed'       => $removed,
        'has_changes'   => ($added + $changed + $removed) > 0,
    );
}
}

if (!function_exists('ppb_lamdik_gsheet_detect_conflict_for_tab')) {
function ppb_lamdik_gsheet_detect_conflict_for_tab($tab_name, $remote_hash, $cfg = null) {
    if ($cfg === null) $cfg = ppb_lamdik_gsheet_get_config();
    $map = ppb_lamdik_gsheet_get_tab_map();
    if (!isset($map[$tab_name])) return false;

    $baseline = (string) ($cfg['last_synced_hashes'][$tab_name] ?? '');
    if ($baseline === '') return false; // Belum pernah sync baseline -> tidak dianggap konflik

    $local_hash = ppb_lamdik_compute_dataset_hash($map[$tab_name]['dataset_key']);
    $local_changed  = ($local_hash !== $baseline);
    $remote_changed = ($remote_hash !== '' && $remote_hash !== $baseline);
    return ($local_changed && $remote_changed);
}
}

if (!function_exists('ppb_lamdik_gsheet_preview_pull')) {
function ppb_lamdik_gsheet_preview_pull($tabs = array()) {
    $cfg = ppb_lamdik_gsheet_get_config();
    if (!ppb_lamdik_gsheet_is_ready($cfg)) {
        return array('ok' => false, 'error' => 'Sinkronisasi Google Sheet belum diaktifkan atau konfigurasi belum lengkap.');
    }
    $map = ppb_lamdik_gsheet_get_tab_map();
    $target = !empty($tabs) ? array_values(array_intersect(array_keys($map), $tabs)) : $cfg['sync_tabs'];

    $res = ppb_lamdik_gsheet_call_bridge(array('action' => 'pull', 'tabs' => $target), $cfg);
    if (empty($res['ok'])) {
        return $res;
    }

    $remote_tabs = $res['tabs'] ?? array();
    $tab_hashes  = $res['tab_hashes'] ?? array();
    $summary     = array();
    $conflicts   = array();

    foreach ($target as $tn) {
        $r_rows = isset($remote_tabs[$tn]) && is_array($remote_tabs[$tn]) ? $remote_tabs[$tn] : array();
        $diff   = ppb_lamdik_gsheet_compute_tab_diff($tn, $r_rows);
        if (!$diff) continue;
        $is_conflict = ppb_lamdik_gsheet_detect_conflict_for_tab($tn, (string) ($tab_hashes[$tn] ?? ''), $cfg);
        $diff['conflict'] = $is_conflict;
        if ($is_conflict) $conflicts[] = $tn;
        $summary[$tn] = $diff;
    }

    $token = 'gs_' . substr(md5(uniqid('', true)), 0, 16);
    $uid = function_exists('get_current_user_id') ? (int) get_current_user_id() : 0;
    set_transient('ppb_lamdik_gsheet_preview_' . $uid, array(
        'token'          => $token,
        'sheet_revision' => (int) ($res['sheet_revision'] ?? 0),
        'last_edited_at' => (string) ($res['last_edited_at'] ?? ''),
        'tabs'           => $remote_tabs,
        'tab_hashes'     => $tab_hashes,
        'summary'        => $summary,
        'conflicts'      => $conflicts,
    ), 15 * MINUTE_IN_SECONDS);

    return array(
        'ok'             => true,
        'preview_token'  => $token,
        'sheet_revision' => (int) ($res['sheet_revision'] ?? 0),
        'last_edited_at' => (string) ($res['last_edited_at'] ?? ''),
        'summary'        => $summary,
        'conflicts'      => $conflicts,
    );
}
}

if (!function_exists('ppb_lamdik_gsheet_apply_tab_rows')) {
function ppb_lamdik_gsheet_apply_tab_rows($tab_name, $rows, $source = 'gsheet_pull') {
    $map = ppb_lamdik_gsheet_get_tab_map();
    if (!isset($map[$tab_name])) return 0;
    $dkey = $map[$tab_name]['dataset_key'];

    if ($dkey === 'snapshot_override') {
        $cfg = ppb_lamdik_get_analytics_config();
        $snaps = ppb_lamdik_get_snapshots_raw();
        $modules = ppb_lamdik_get_module_registry();
        $presets = ppb_lamdik_get_status_presets();
        $applied = 0;

        foreach ((array) $rows as $r) {
            if (!is_array($r)) continue;
            $mk = sanitize_key((string) ($r['module_key'] ?? ''));
            $un = ppb_lamdik_normalize_unit($r['unit'] ?? '', false);
            if (!isset($modules[$mk])) continue;
            $cfg['mode_matrix'][$mk][$un] = (($r['mode'] ?? 'live') === 'snapshot') ? 'snapshot' : 'live';
            $preset = sanitize_key((string) ($r['status_preset'] ?? 'snapshot_curated'));
            if (!isset($presets[$preset])) $preset = 'snapshot_curated';
            $cfg['snapshot_meta'][$mk][$un] = array(
                'status_preset' => $preset,
                'custom_label'  => sanitize_text_field((string) ($r['custom_label'] ?? '')),
                'note_public'   => sanitize_textarea_field((string) ($r['note_public'] ?? '')),
                'note_internal' => (string) ($cfg['snapshot_meta'][$mk][$un]['note_internal'] ?? ''),
                'updated_at'    => function_exists('current_time') ? current_time('mysql') : gmdate('Y-m-d H:i:s'),
                'updated_by'    => 'google-sheet',
            );
            $decoded = json_decode((string) ($r['metrics_json'] ?? '{}'), true);
            if (is_array($decoded)) {
                $clean_m = array();
                foreach ($modules[$mk]['metrics'] as $m_field => $m_meta) {
                    if (array_key_exists($m_field, $decoded)) {
                        $clean_m[$m_field] = ppb_lamdik_parse_number($decoded[$m_field], ($m_meta['type'] === 'int'));
                    }
                }
                if (!empty($clean_m)) $snaps[$mk][$un] = $clean_m;
            }
            $applied++;
        }
        ppb_lamdik_save_analytics_config($cfg);
        update_option(PPB_LAMDIK_OPT_SNAPSHOTS, $snaps, false);
        return $applied;
    }

    if ($dkey === 'benchmark') {
        $cfg  = ppb_lamdik_get_analytics_config();
        $defs = ppb_lamdik_get_benchmark_definitions();
        $applied = 0;
        foreach ((array) $rows as $r) {
            if (!is_array($r)) continue;
            $bk = sanitize_key((string) ($r['benchmark_key'] ?? ''));
            $bv = $r['value'] ?? '';
            if ($bk === 'ts_label' && $bv !== '') {
                $cfg['ts_label'] = sanitize_text_field((string) $bv);
                $applied++;
            } elseif ($bk === 'ts_year_end' && is_numeric($bv)) {
                $y = (int) $bv;
                if ($y >= 2020 && $y <= 2040) { $cfg['ts_year_end'] = $y; $applied++; }
            } elseif (isset($defs[$bk]) && $bv !== '') {
                $cfg['benchmarks'][$bk] = ppb_lamdik_parse_number($bv, false);
                $applied++;
            }
        }
        ppb_lamdik_save_analytics_config($cfg);
        return $applied;
    }

    // Dataset tabel entri — otomatis melepas flag is_seed_draft saat ditarik dari Google Sheet resmi
    $saved = ppb_lamdik_save_records($dkey, $rows, true, $source, 'Sinkronisasi dari tab Google Sheet ' . $tab_name);
    return count($saved);
}
}

if (!function_exists('ppb_lamdik_gsheet_apply_pull')) {
function ppb_lamdik_gsheet_apply_pull($preview_token, $selected_tabs = array(), $allow_conflict_overwrite = false) {
    $uid = function_exists('get_current_user_id') ? (int) get_current_user_id() : 0;
    $preview = get_transient('ppb_lamdik_gsheet_preview_' . $uid);
    if (!is_array($preview) || ($preview['token'] ?? '') !== $preview_token) {
        return array('ok' => false, 'error' => 'Pratinjau sudah kedaluwarsa. Silakan klik "Tarik & Pratinjau dari Sheet" kembali.');
    }

    $cfg = ppb_lamdik_gsheet_get_config();
    $map = ppb_lamdik_gsheet_get_tab_map();
    $targets = !empty($selected_tabs) ? array_values(array_intersect(array_keys($map), $selected_tabs)) : array_keys($preview['summary'] ?? array());
    $applied_tabs = array();
    $skipped_conflicts = array();

    foreach ($targets as $tn) {
        $is_conflict = !empty($preview['summary'][$tn]['conflict']);
        if ($is_conflict && !$allow_conflict_overwrite) {
            $skipped_conflicts[] = $tn;
            continue;
        }
        $rows = $preview['tabs'][$tn] ?? array();
        $cnt  = ppb_lamdik_gsheet_apply_tab_rows($tn, $rows, 'gsheet_pull');
        $cfg['last_synced_hashes'][$tn] = ppb_lamdik_compute_dataset_hash($map[$tn]['dataset_key']);
        $applied_tabs[$tn] = $cnt;
    }

    $cfg['last_sync_at']              = function_exists('current_time') ? current_time('mysql') : gmdate('Y-m-d H:i:s');
    $cfg['last_sync_direction']       = 'pull';
    $cfg['last_known_sheet_revision'] = (int) ($preview['sheet_revision'] ?? $cfg['last_known_sheet_revision']);
    $cfg['last_sync_status']          = 'Berhasil Pull (' . count($applied_tabs) . ' tab' . (!empty($skipped_conflicts) ? ', ' . count($skipped_conflicts) . ' konflik dilewati' : '') . ')';
    $cfg['last_sync_error']           = '';
    $cfg['pending_conflict']          = !empty($skipped_conflicts)
        ? array('type' => 'pull_conflict', 'detected_at' => $cfg['last_sync_at'], 'message' => 'Tab konflik dilewati: ' . implode(', ', $skipped_conflicts), 'tabs' => $skipped_conflicts)
        : array();
    update_option(PPB_LAMDIK_GSHEET_OPT, $cfg, false);
    delete_transient('ppb_lamdik_gsheet_preview_' . $uid);

    if (!empty($applied_tabs)) {
        ppb_lamdik_log_audit('gsheet_pull', 'dashboard', 'all', 'Menerapkan Pull Sheet: ' . implode(', ', array_keys($applied_tabs)), 'Diterapkan via pratinjau WP Admin', 'gsheet_pull', array_sum($applied_tabs));
    }

    return array(
        'ok'                => true,
        'applied_tabs'      => $applied_tabs,
        'skipped_conflicts' => $skipped_conflicts,
        'sheet_revision'    => $cfg['last_known_sheet_revision'],
    );
}
}

/* ========================================================================== */
/* 5. AUTO-SYNC WP-CRON (AMAN: SKIP KONFLIK)                                  */
/* ========================================================================== */

if (!function_exists('ppb_lamdik_gsheet_reschedule_cron')) {
function ppb_lamdik_gsheet_reschedule_cron($cfg = null) {
    if (!function_exists('wp_clear_scheduled_hook') || !function_exists('wp_schedule_event')) {
        return;
    }
    if ($cfg === null) $cfg = ppb_lamdik_gsheet_get_config();
    wp_clear_scheduled_hook(PPB_LAMDIK_GSHEET_CRON);
    if (!empty($cfg['enabled']) && in_array($cfg['cron_schedule'], array('hourly', 'twicedaily', 'daily'), true) && ppb_lamdik_gsheet_is_ready($cfg)) {
        wp_schedule_event(time() + 300, $cfg['cron_schedule'], PPB_LAMDIK_GSHEET_CRON);
    }
}
}

if (!function_exists('ppb_lamdik_gsheet_run_cron')) {
function ppb_lamdik_gsheet_run_cron() {
    $cfg = ppb_lamdik_gsheet_get_config();
    if (!ppb_lamdik_gsheet_is_ready($cfg) || $cfg['cron_schedule'] === 'off') {
        return;
    }
    $map = ppb_lamdik_gsheet_get_tab_map();
    $res = ppb_lamdik_gsheet_call_bridge(array('action' => 'pull', 'tabs' => $cfg['sync_tabs']), $cfg);
    if (empty($res['ok'])) {
        $cfg['last_sync_error'] = 'Cron Error: ' . ($res['error'] ?? 'Gagal terhubung.');
        update_option(PPB_LAMDIK_GSHEET_OPT, $cfg, false);
        return;
    }

    $remote_tabs = $res['tabs'] ?? array();
    $tab_hashes  = $res['tab_hashes'] ?? array();
    $updated = array(); $conflicts = array();

    foreach ($cfg['sync_tabs'] as $tn) {
        if (!isset($map[$tn])) continue;
        $r_hash = (string) ($tab_hashes[$tn] ?? '');
        if (ppb_lamdik_gsheet_detect_conflict_for_tab($tn, $r_hash, $cfg)) {
            $conflicts[] = $tn;
            continue;
        }
        $rows = $remote_tabs[$tn] ?? array();
        $diff = ppb_lamdik_gsheet_compute_tab_diff($tn, $rows);
        if ($diff && $diff['has_changes']) {
            ppb_lamdik_gsheet_apply_tab_rows($tn, $rows, 'gsheet_cron');
            $cfg['last_synced_hashes'][$tn] = ppb_lamdik_compute_dataset_hash($map[$tn]['dataset_key']);
            $updated[] = $tn;
        }
    }

    $cfg['last_sync_at']              = function_exists('current_time') ? current_time('mysql') : gmdate('Y-m-d H:i:s');
    $cfg['last_sync_direction']       = 'cron_pull';
    $cfg['last_known_sheet_revision'] = (int) ($res['sheet_revision'] ?? $cfg['last_known_sheet_revision']);
    $cfg['last_sync_status']          = 'Cron: ' . count($updated) . ' tab diperbarui' . (!empty($conflicts) ? ', ' . count($conflicts) . ' konflik dilewati' : '');
    $cfg['last_sync_error']           = '';
    if (!empty($conflicts)) {
        $cfg['pending_conflict'] = array(
            'type'        => 'cron_conflict',
            'detected_at' => $cfg['last_sync_at'],
            'message'     => 'Auto-sync WP-Cron melewati tab yang mengalami konflik lokal & Sheet: ' . implode(', ', $conflicts),
            'tabs'        => $conflicts,
        );
        ppb_lamdik_log_audit('gsheet_conflict', 'dashboard', 'all', 'Cron melewati konflik: ' . implode(', ', $conflicts), 'Edit terdeteksi di kedua sisi', 'gsheet_cron', 0);
    }
    update_option(PPB_LAMDIK_GSHEET_OPT, $cfg, false);
    if (!empty($updated)) {
        ppb_lamdik_log_audit('gsheet_pull', 'dashboard', 'all', 'Auto-sync Cron memperbarui: ' . implode(', ', $updated), 'Jadwal ' . $cfg['cron_schedule'], 'gsheet_cron', count($updated));
    }
}
}
if (function_exists('add_action')) {
    add_action(PPB_LAMDIK_GSHEET_CRON, 'ppb_lamdik_gsheet_run_cron');
}
