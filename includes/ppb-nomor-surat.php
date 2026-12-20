<?php
/**
 * Module: PPB FIP UNM - Permintaan & Registrasi Nomor Surat Resmi
 * Description: Pengajuan nomor surat (auto & approval admin), permintaan massal khusus dosen,
 *              kode tracking, notifikasi email, buku registrasi admin, dan export Excel (.xlsx/.csv).
 */

if (!defined('ABSPATH')) {
    exit;
}

define('PPB_SURAT_DB_VERSION', '1.0.4');

/* ========================================================================== */
/* 1. DATABASE TABLE & DEFAULTS                                               */
/* ========================================================================== */

if (!function_exists('ppb_surat_table_name')) {
function ppb_surat_table_name() {
    global $wpdb;
    return $wpdb->prefix . 'ppb_nomor_surat';
}
}

if (!function_exists('ppb_surat_mhs_table_name')) {
function ppb_surat_mhs_table_name() {
    global $wpdb;
    return $wpdb->prefix . 'ppb_mahasiswa';
}
}

if (!function_exists('ppb_surat_maybe_install_table')) {
function ppb_surat_maybe_install_table() {
    if (get_option('ppb_surat_db_version') === PPB_SURAT_DB_VERSION) {
        return;
    }
    global $wpdb;
    $table     = ppb_surat_table_name();
    $mhs_table = ppb_surat_mhs_table_name();
    $charset   = $wpdb->get_charset_collate();

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $sql = "CREATE TABLE {$table} (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        tracking_code VARCHAR(32) NOT NULL,
        batch_index SMALLINT UNSIGNED NOT NULL DEFAULT 1,
        batch_total SMALLINT UNSIGNED NOT NULL DEFAULT 1,
        jenis_surat_id VARCHAR(64) NOT NULL,
        jenis_surat_nama VARCHAR(191) NOT NULL,
        kode_hal VARCHAR(16) NOT NULL,
        mode_penerbitan VARCHAR(20) NOT NULL DEFAULT 'approval',
        pemohon_peran VARCHAR(20) NOT NULL DEFAULT 'mahasiswa',
        pemohon_nama VARCHAR(191) NOT NULL,
        pemohon_identitas VARCHAR(64) NOT NULL,
        pemohon_email VARCHAR(191) NOT NULL,
        pemohon_wa VARCHAR(32) NOT NULL DEFAULT '',
        unit_jenjang VARCHAR(32) NOT NULL DEFAULT 's1',
        perihal_tujuan TEXT NOT NULL,
        link_berkas TEXT NULL,
        link_arsip_final TEXT NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'pending',
        nomor_urut INT UNSIGNED NULL,
        tahun SMALLINT UNSIGNED NOT NULL,
        nomor_surat VARCHAR(100) NULL,
        catatan_admin TEXT NULL,
        audit_log TEXT NULL,
        processed_by BIGINT UNSIGNED NULL,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        PRIMARY KEY (id),
        KEY idx_tracking (tracking_code),
        KEY idx_status_tahun (status, tahun),
        UNIQUE KEY uniq_tahun_urut (tahun, nomor_urut),
        UNIQUE KEY uniq_nomor_surat (nomor_surat),
        KEY idx_identitas (pemohon_identitas)
    ) {$charset};";

    $sql_mhs = "CREATE TABLE {$mhs_table} (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        nim VARCHAR(32) NOT NULL,
        nama VARCHAR(191) NOT NULL,
        jenjang VARCHAR(16) NOT NULL DEFAULT 's1',
        angkatan SMALLINT UNSIGNED NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'aktif',
        jenis_kelamin VARCHAR(4) NULL,
        tempat_lahir VARCHAR(100) NULL,
        tgl_lahir VARCHAR(20) NULL,
        agama VARCHAR(32) NULL,
        email VARCHAR(191) NULL,
        no_hp VARCHAR(32) NULL,
        alamat TEXT NULL,
        nama_sekolah VARCHAR(191) NULL,
        jurusan_sekolah VARCHAR(100) NULL,
        tahun_lulus_sekolah SMALLINT UNSIGNED NULL,
        jalur_penerimaan VARCHAR(50) NULL,
        semester_awal VARCHAR(16) NULL,
        batas_studi VARCHAR(16) NULL,
        tgl_lulus VARCHAR(20) NULL,
        nomor_sk_kelulusan VARCHAR(100) NULL,
        nomor_seri_ijazah VARCHAR(100) NULL,
        updated_at DATETIME NOT NULL,
        PRIMARY KEY (id),
        UNIQUE KEY uniq_nim (nim),
        KEY idx_status_jenjang (status, jenjang),
        KEY idx_angkatan (angkatan)
    ) {$charset};";

    dbDelta($sql);
    dbDelta($sql_mhs);
    update_option('ppb_surat_db_version', PPB_SURAT_DB_VERSION, false);
}
}
add_action('init', 'ppb_surat_maybe_install_table', 5);

if (!function_exists('ppb_surat_get_settings')) {
function ppb_surat_get_settings() {
    $defaults = [
        'prefix'                 => 'B',
        'kode_unit'              => 'UN36.1',
        'pad_digits'             => 3,
        'max_batch_dosen'        => 50,
        'validate_dosen_nip'     => 1,
        'require_otp_dosen'      => 1,
        'require_otp_mahasiswa'  => 0,
        'require_registered_nim' => 1,
        'require_active_student' => 1,
        'mhs_quota_limit'        => 1,
        'mhs_quota_days'         => 30,
        'offsets'                => [],
    ];
    $saved = get_option('ppb_surat_settings', []);
    if (!is_array($saved)) {
        $saved = [];
    }
    $merged = array_merge($defaults, $saved);
    $merged['pad_digits']             = max(1, min(6, (int) $merged['pad_digits']));
    $merged['max_batch_dosen']        = max(2, min(200, (int) $merged['max_batch_dosen']));
    $merged['validate_dosen_nip']     = !empty($merged['validate_dosen_nip']) ? 1 : 0;
    $merged['require_otp_dosen']      = !empty($merged['require_otp_dosen']) ? 1 : 0;
    $merged['require_otp_mahasiswa']  = !empty($merged['require_otp_mahasiswa']) ? 1 : 0;
    $merged['require_registered_nim'] = !empty($merged['require_registered_nim']) ? 1 : 0;
    $merged['require_active_student'] = !empty($merged['require_active_student']) ? 1 : 0;
    $merged['mhs_quota_limit']        = max(0, min(50, (int) $merged['mhs_quota_limit']));
    $merged['mhs_quota_days']         = max(1, min(365, (int) $merged['mhs_quota_days']));
    if (!is_array($merged['offsets'])) {
        $merged['offsets'] = [];
    }
    return $merged;
}
}

if (!function_exists('ppb_surat_get_default_jenis_list')) {
function ppb_surat_get_default_jenis_list() {
    return [
        [
            'id'          => 'aktif_kuliah',
            'nama'        => 'Surat Keterangan Aktif Kuliah',
            'kode_hal'    => 'PP',
            'mode'        => 'auto',
            'berkas_mode' => 'optional',
            'deskripsi'   => 'Untuk pengurusan tunjangan gaji orang tua, BPJS Kesehatan, dan pengajuan beasiswa.',
            'active'      => 1,
        ],
        [
            'id'          => 'izin_penelitian',
            'nama'        => 'Surat Izin Penelitian & Observasi Skripsi',
            'kode_hal'    => 'PT',
            'mode'        => 'approval',
            'berkas_mode' => 'required',
            'deskripsi'   => 'Permohonan izin riset atau pengambilan data di sekolah mitra, instansi, atau komunitas.',
            'active'      => 1,
        ],
        [
            'id'          => 'pengantar_magang',
            'nama'        => 'Surat Pengantar Magang / MBKM',
            'kode_hal'    => 'KM',
            'mode'        => 'approval',
            'berkas_mode' => 'required',
            'deskripsi'   => 'Pengantar resmi pelaksanaan PPL, Magang Industri, atau Kampus Mengajar.',
            'active'      => 1,
        ],
        [
            'id'          => 'bebas_lab',
            'nama'        => 'Surat Bebas Laboratorium & Inventaris',
            'kode_hal'    => 'LL',
            'mode'        => 'approval',
            'berkas_mode' => 'optional',
            'deskripsi'   => 'Syarat yudisium dan bebas pinjaman instrumen tes psikologi/alat asesmen Lab BK.',
            'active'      => 1,
        ],
    ];
}
}

if (!function_exists('ppb_surat_get_jenis_list')) {
function ppb_surat_get_jenis_list($active_only = false) {
    $saved = get_option('ppb_surat_jenis_list', null);
    if (!is_array($saved) || empty($saved)) {
        $saved = ppb_surat_get_default_jenis_list();
        update_option('ppb_surat_jenis_list', $saved, false);
    }
    if (!$active_only) {
        return array_values($saved);
    }
    return array_values(array_filter($saved, function ($item) {
        return !empty($item['active']);
    }));
}
}

if (!function_exists('ppb_surat_find_jenis')) {
function ppb_surat_find_jenis($jenis_id, $active_only = true) {
    $list = ppb_surat_get_jenis_list($active_only);
    foreach ($list as $item) {
        if ((string) $item['id'] === (string) $jenis_id) {
            return $item;
        }
    }
    return null;
}
}

/* ========================================================================== */
/* 2. NUMBERING, TRACKING & DOSEN NIP HELPERS                                 */
/* ========================================================================== */

if (!function_exists('ppb_surat_format_number')) {
function ppb_surat_format_number($seq, $kode_hal, $year, $settings = null) {
    if ($settings === null) {
        $settings = ppb_surat_get_settings();
    }
    $prefix    = trim((string) ($settings['prefix'] ?: 'B'));
    $kode_unit = trim((string) ($settings['kode_unit'] ?: 'UN36.1'));
    $pad       = max(1, (int) ($settings['pad_digits'] ?: 3));
    $urut_str  = str_pad((string) ((int) $seq), $pad, '0', STR_PAD_LEFT);
    $hal_clean = strtoupper(preg_replace('/[^A-Za-z0-9.\-]/', '', (string) $kode_hal)) ?: 'PP';

    return sprintf('%s/%s/%s/%s/%d', $prefix, $urut_str, $kode_unit, $hal_clean, (int) $year);
}
}

if (!function_exists('ppb_surat_get_current_last_seq')) {
function ppb_surat_get_current_last_seq($year) {
    global $wpdb;
    $table    = ppb_surat_table_name();
    $settings = ppb_surat_get_settings();
    $year     = (int) $year;

    $max_db = (int) $wpdb->get_var($wpdb->prepare("SELECT COALESCE(MAX(nomor_urut), 0) FROM {$table} WHERE tahun = %d AND nomor_urut IS NOT NULL", $year));
    $offset = isset($settings['offsets'][(string) $year]) ? max(0, (int) $settings['offsets'][(string) $year]) : 0;

    return max($max_db, $offset);
}
}

if (!function_exists('ppb_surat_get_next_available_seq')) {
function ppb_surat_get_next_available_seq($year) {
    return ppb_surat_get_current_last_seq($year) + 1;
}
}

if (!function_exists('ppb_surat_number_exists')) {
function ppb_surat_number_exists($year, $seq, $nomor_surat) {
    global $wpdb;
    $table = ppb_surat_table_name();
    $found = (int) $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$table} WHERE (tahun = %d AND nomor_urut = %d) OR nomor_surat = %s",
        (int) $year,
        (int) $seq,
        (string) $nomor_surat
    ));
    return $found > 0;
}
}

if (!function_exists('ppb_surat_with_year_lock')) {
function ppb_surat_with_year_lock($year, callable $callback) {
    global $wpdb;
    $year = (int) $year;
    $lock = 'ppb_surat_seq_' . $year;

    $acquired = $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 5)', $lock));
    if ((string) $acquired !== '1') {
        return new WP_Error('lock_failed', 'Sistem sedang sibuk memproses penomoran lain. Silakan coba beberapa detik lagi.');
    }

    try {
        return call_user_func($callback);
    } finally {
        $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));
    }
}
}

if (!function_exists('ppb_surat_allocate_numbers_locked')) {
function ppb_surat_allocate_numbers_locked($year, $count = 1, $kode_hal = 'PP') {
    $year      = (int) $year;
    $count     = max(1, (int) $count);
    $settings  = ppb_surat_get_settings();
    $candidate = ppb_surat_get_current_last_seq($year);
    $allocated = [];

    for ($i = 0; $i < $count; $i++) {
        $safety = 0;
        do {
            $candidate++;
            $formatted = ppb_surat_format_number($candidate, $kode_hal, $year, $settings);
            $exists    = ppb_surat_number_exists($year, $candidate, $formatted);
            $safety++;
        } while ($exists && $safety < 500);

        if ($exists) {
            return new WP_Error('seq_exhausted', 'Gagal menemukan nomor urut surat yang tersedia. Silakan coba lagi.');
        }

        $allocated[] = [
            'nomor_urut'  => $candidate,
            'nomor_surat' => $formatted,
        ];
    }

    update_option('ppb_surat_counter_' . $year, $candidate, false);
    return $allocated;
}
}

if (!function_exists('ppb_surat_allocate_numbers')) {
function ppb_surat_allocate_numbers($year, $count = 1, $kode_hal = 'PP') {
    return ppb_surat_with_year_lock($year, function () use ($year, $count, $kode_hal) {
        return ppb_surat_allocate_numbers_locked($year, $count, $kode_hal);
    });
}
}

if (!function_exists('ppb_surat_generate_tracking_code')) {
function ppb_surat_generate_tracking_code($year) {
    global $wpdb;
    $table = ppb_surat_table_name();
    for ($attempt = 0; $attempt < 8; $attempt++) {
        $rand = strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
        $code = sprintf('BK-%d-%s', (int) $year, $rand);
        $exists = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table} WHERE tracking_code = %s", $code));
        if ($exists === 0) {
            return $code;
        }
    }
    return sprintf('BK-%d-%s', (int) $year, strtoupper(wp_generate_password(6, false, false)));
}
}

if (!function_exists('ppb_surat_normalize_id')) {
function ppb_surat_normalize_id($val) {
    return preg_replace('/[^A-Za-z0-9]/', '', (string) $val);
}
}

if (!function_exists('ppb_surat_lookup_dosen_by_nip')) {
function ppb_surat_lookup_dosen_by_nip($nip_input) {
    $norm = ppb_surat_normalize_id($nip_input);
    if (strlen($norm) < 8) {
        return ['found' => false, 'name' => '', 'nip' => '', 'email' => ''];
    }

    $found_name  = '';
    $found_nip   = '';
    $found_email = '';

    // 1. Cek di bk_dosen_data_cache dan dosen-data.json (memiliki data email dosen)
    $sources = [];
    $cached = get_option('bk_dosen_data_cache', []);
    if (is_array($cached) && !empty($cached)) {
        $sources[] = $cached;
    }
    $json_path = function_exists('get_template_directory') ? (get_template_directory() . '/dosen-data.json') : '';
    if ($json_path !== '' && file_exists($json_path)) {
        $list = json_decode((string) file_get_contents($json_path), true);
        if (is_array($list) && !empty($list)) {
            $sources[] = $list;
        }
    }
    foreach ($sources as $list) {
        foreach ($list as $d) {
            if (!is_array($d)) continue;
            $raw_nip = (string) ($d['nip'] ?? '');
            if ($raw_nip !== '' && ppb_surat_normalize_id($raw_nip) === $norm) {
                $found_nip = $raw_nip;
                if ($found_name === '') {
                    $found_name = (string) ($d['nama'] ?? ($d['nama_lengkap'] ?? ''));
                }
                if ($found_email === '' && !empty($d['email'])) {
                    $found_email = sanitize_email((string) $d['email']);
                }
            }
        }
        if ($found_nip !== '' && $found_email !== '') {
            break;
        }
    }

    // 2. Cek juga di CPT ppb_dosen jika belum ketemu atau untuk melengkapi
    if ($found_nip === '') {
        $q = new WP_Query([
            'post_type'      => 'ppb_dosen',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'no_found_rows'  => true,
        ]);
        if (!empty($q->posts)) {
            foreach ($q->posts as $did) {
                $raw_nip = (string) get_post_meta($did, '_ppb_dosen_nip', true);
                if ($raw_nip !== '' && ppb_surat_normalize_id($raw_nip) === $norm) {
                    $found_nip  = $raw_nip;
                    $found_name = (string) get_the_title($did);
                    $meta_email = (string) (get_post_meta($did, '_ppb_dosen_email', true) ?: get_post_meta($did, '_dosen_email', true));
                    if ($found_email === '' && $meta_email !== '') {
                        $found_email = sanitize_email($meta_email);
                    }
                    break;
                }
            }
        }
    }

    if ($found_nip !== '') {
        return [
            'found' => true,
            'name'  => $found_name,
            'nip'   => $found_nip,
            'email' => $found_email,
        ];
    }

    return ['found' => false, 'name' => '', 'nip' => '', 'email' => ''];
}
}

if (!function_exists('ppb_surat_get_pending_count')) {
function ppb_surat_get_pending_count() {
    global $wpdb;
    $table = ppb_surat_table_name();
    $exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table));
    if ($exists !== $table) {
        return 0;
    }
    return (int) $wpdb->get_var("SELECT COUNT(DISTINCT tracking_code) FROM {$table} WHERE status = 'pending'");
}
}

if (!function_exists('ppb_surat_append_audit')) {
function ppb_surat_append_audit($existing_log, $entry_text) {
    $user = wp_get_current_user();
    $actor = ($user && !empty($user->user_login)) ? $user->user_login : 'system';
    $line = '[' . current_time('Y-m-d H:i') . ' @' . $actor . '] ' . trim((string) $entry_text);
    $lines = array_filter(array_map('trim', explode("\n", (string) $existing_log)));
    $lines[] = $line;
    if (count($lines) > 15) {
        $lines = array_slice($lines, -15);
    }
    return implode("\n", $lines);
}
}

if (!function_exists('ppb_surat_lookup_mahasiswa_by_nim')) {
function ppb_surat_lookup_mahasiswa_by_nim($nim_input) {
    global $wpdb;
    $norm = ppb_surat_normalize_id($nim_input);
    if (strlen($norm) < 6) {
        return ['found' => false, 'nim' => '', 'nama' => '', 'jenjang' => 's1', 'status' => ''];
    }
    $mhs_table = ppb_surat_mhs_table_name();
    $exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $mhs_table));
    if ($exists !== $mhs_table) {
        return ['found' => false, 'nim' => '', 'nama' => '', 'jenjang' => 's1', 'status' => ''];
    }
    $row = $wpdb->get_row($wpdb->prepare("SELECT nim, nama, jenjang, status FROM {$mhs_table} WHERE nim = %s LIMIT 1", $norm), ARRAY_A);
    if (!$row) {
        return ['found' => false, 'nim' => '', 'nama' => '', 'jenjang' => 's1', 'status' => ''];
    }
    return [
        'found'   => true,
        'nim'     => (string) $row['nim'],
        'nama'    => (string) $row['nama'],
        'jenjang' => (string) ($row['jenjang'] ?: 's1'),
        'status'  => (string) ($row['status'] ?: 'aktif'),
    ];
}
}

if (!function_exists('ppb_surat_import_mhs_rows')) {
function ppb_surat_import_mhs_rows($parsed_rows, $mhs_table, $now) {
    global $wpdb;
    if (empty($parsed_rows) || !is_array($parsed_rows)) {
        return 0;
    }

    $col_aliases = [
        'nim'                 => ['nim', 'c_npm', 'npm'],
        'nama'                => ['nama lengkap', 'nama_mahasiswa', 'nama', 'nama mahasiswa'],
        'jenjang'             => ['jenjang'],
        'angkatan'            => ['angkatan', 'tahun_masuk', 'tahun masuk'],
        'status'              => ['status', 'status_ket', 'status_kode', 'c_kode_status_aktif_mhs'],
        'jenis_kelamin'       => ['jenis kelamin', 'jenis_kelamin', 'jk'],
        'tempat_lahir'        => ['tempat lahir', 'tempat_lahir'],
        'tgl_lahir'           => ['tanggal lahir', 'tgl_lahir'],
        'agama'               => ['agama', 'c_kode_agama'],
        'email'               => ['email'],
        'no_hp'               => ['no hp', 'no_hp', 'hp', 'whatsapp'],
        'alamat'              => ['alamat'],
        'nama_sekolah'        => ['asal sekolah', 'nama_sekolah', 'sekolah'],
        'jurusan_sekolah'     => ['jurusan sekolah', 'jurusan_sekolah'],
        'tahun_lulus_sekolah' => ['tahun lulus sekolah', 'tahun_lulus_sekolah', 'tahun_lulus'],
        'jalur_penerimaan'    => ['jalur penerimaan', 'jalur_penerimaan', 'c_kode_jalur_penerimaan'],
        'semester_awal'       => ['semester awal', 'semester_awal', 'thn_semester_awal_masuk'],
        'batas_studi'         => ['batas studi', 'batas_studi'],
        'tgl_lulus'           => ['tanggal lulus', 'tgl_lulus'],
        'nomor_sk_kelulusan'  => ['nomor sk kelulusan', 'nomor_sk_kelulusan'],
        'nomor_seri_ijazah'   => ['nomor seri ijazah', 'nomor_seri_ijazah'],
    ];
    $default_order = array_keys($col_aliases);

    $col_map    = [];
    $start_idx  = 0;
    $first_row  = reset($parsed_rows);
    if (is_array($first_row)) {
        $norm_headers = array_map(function($h) {
            return strtolower(trim(preg_replace('/\s+/', ' ', (string) $h)));
        }, $first_row);
        $has_nim_hdr = false;
        foreach ($norm_headers as $nh) {
            if (in_array($nh, ['nim', 'c_npm', 'npm'], true)) {
                $has_nim_hdr = true;
                break;
            }
        }
        if ($has_nim_hdr) {
            $start_idx = 1;
            foreach ($col_aliases as $field => $aliases) {
                foreach ($norm_headers as $c_idx => $nh) {
                    if (in_array($nh, $aliases, true)) {
                        $col_map[$field] = $c_idx;
                        break;
                    }
                }
            }
        }
    }
    if (empty($col_map)) {
        foreach ($default_order as $pos => $field) {
            $col_map[$field] = $pos;
        }
    }

    $clean_str = function($val) {
        $s = trim(sanitize_text_field((string) ($val ?? '')));
        return ($s === '' || $s === '-' || $s === '0000-00-00') ? null : $s;
    };
    $get_val = function($r, $field) use ($col_map) {
        if (!isset($col_map[$field])) return null;
        return $r[$col_map[$field]] ?? null;
    };

    $cnt_inserted = 0;
    $cnt_updated  = 0;
    $row_list = array_values($parsed_rows);
    for ($i = $start_idx; $i < count($row_list); $i++) {
        $r = $row_list[$i];
        if (!is_array($r) || count($r) < 2) continue;

        $nim_val = ppb_surat_normalize_id((string) ($get_val($r, 'nim') ?? ''));
        $nm_val  = trim(sanitize_text_field((string) ($get_val($r, 'nama') ?? '')));
        if ($nim_val === '' || $nm_val === '') continue;

        $j_raw = strtolower(trim((string) ($get_val($r, 'jenjang') ?? 's1')));
        $j_val = in_array($j_raw, ['s1', 's2', 's3'], true) ? $j_raw : (strpos($j_raw, '2') !== false ? 's2' : (strpos($j_raw, '3') !== false ? 's3' : 's1'));

        $a_raw = trim((string) ($get_val($r, 'angkatan') ?? ''));
        $a_val = ($a_raw !== '' && (int) $a_raw > 0) ? (int) $a_raw : null;

        $s_raw = strtolower(trim((string) ($get_val($r, 'status') ?? 'aktif')));
        if (in_array($s_raw, ['aktif', 'a'], true)) {
            $s_val = 'aktif';
        } elseif (in_array($s_raw, ['lulus', 'l'], true)) {
            $s_val = 'lulus';
        } elseif (in_array($s_raw, ['cuti', 'c'], true)) {
            $s_val = 'cuti';
        } elseif (in_array($s_raw, ['nonaktif', 'non-aktif', 'keluar', 'tidak aktif', 'tidak aktif / do', 'k', 't', 'n'], true)) {
            $s_val = 'nonaktif';
        } else {
            $s_val = 'aktif';
        }

        $hp_raw = $clean_str($get_val($r, 'no_hp'));
        if ($hp_raw !== null) {
            $hp_digits = preg_replace('/[^0-9]/', '', $hp_raw);
            if (strpos($hp_digits, '628') === 0) {
                $hp_digits = '0' . substr($hp_digits, 2);
            } elseif (strpos($hp_digits, '8') === 0 && strlen($hp_digits) >= 9) {
                $hp_digits = '0' . $hp_digits;
            }
            $hp_raw = $hp_digits !== '' ? $hp_digits : null;
        }

        $tls_raw = $clean_str($get_val($r, 'tahun_lulus_sekolah'));
        $tls_val = ($tls_raw !== null && (int) $tls_raw > 0) ? (int) $tls_raw : null;

        $payload = [
            'nim'                 => $nim_val,
            'nama'                => $nm_val,
            'jenjang'             => $j_val,
            'angkatan'            => $a_val,
            'status'              => $s_val,
            'jenis_kelamin'       => $clean_str($get_val($r, 'jenis_kelamin')),
            'tempat_lahir'        => $clean_str($get_val($r, 'tempat_lahir')),
            'tgl_lahir'           => $clean_str($get_val($r, 'tgl_lahir')),
            'agama'               => $clean_str($get_val($r, 'agama')),
            'email'               => $clean_str($get_val($r, 'email')),
            'no_hp'               => $hp_raw,
            'alamat'              => $clean_str($get_val($r, 'alamat')),
            'nama_sekolah'        => $clean_str($get_val($r, 'nama_sekolah')),
            'jurusan_sekolah'     => $clean_str($get_val($r, 'jurusan_sekolah')),
            'tahun_lulus_sekolah' => $tls_val,
            'jalur_penerimaan'    => $clean_str($get_val($r, 'jalur_penerimaan')),
            'semester_awal'       => $clean_str($get_val($r, 'semester_awal')),
            'batas_studi'         => $clean_str($get_val($r, 'batas_studi')),
            'tgl_lulus'           => $clean_str($get_val($r, 'tgl_lulus')),
            'nomor_sk_kelulusan'  => $clean_str($get_val($r, 'nomor_sk_kelulusan')),
            'nomor_seri_ijazah'   => $clean_str($get_val($r, 'nomor_seri_ijazah')),
            'updated_at'          => $now,
        ];

        $existing_id = (int) $wpdb->get_var($wpdb->prepare("SELECT id FROM {$mhs_table} WHERE nim = %s LIMIT 1", $nim_val));
        if ($existing_id > 0) {
            $update_data = ['updated_at' => $now];
            foreach ($payload as $k => $v) {
                if ($k === 'nim' || $k === 'updated_at') continue;
                if ($v !== null) {
                    $update_data[$k] = $v;
                }
            }
            $wpdb->update($mhs_table, $update_data, ['id' => $existing_id]);
            $cnt_updated++;
        } else {
            $wpdb->insert($mhs_table, $payload);
            $cnt_inserted++;
        }
    }
    return [
        'total'    => $cnt_inserted + $cnt_updated,
        'inserted' => $cnt_inserted,
        'updated'  => $cnt_updated,
    ];
}
}

/* ========================================================================== */
/* 4. EMAIL OTP HELPERS & FRONTEND AJAX HANDLERS                              */
/* ========================================================================== */

if (!function_exists('ppb_surat_mask_email')) {
function ppb_surat_mask_email($email) {
    $email = trim((string) $email);
    if ($email === '' || strpos($email, '@') === false) {
        return '';
    }
    list($local, $domain) = explode('@', $email, 2);
    $len = strlen($local);
    if ($len <= 2) {
        $masked_local = substr($local, 0, 1) . '***';
    } else {
        $masked_local = substr($local, 0, 2) . str_repeat('*', min(5, $len - 2));
    }
    return $masked_local . '@' . $domain;
}
}

if (!function_exists('ppb_surat_lookup_mahasiswa_email')) {
function ppb_surat_lookup_mahasiswa_email($nim_input) {
    global $wpdb;
    $norm = ppb_surat_normalize_id($nim_input);
    if (strlen($norm) < 6) {
        return ['found' => false, 'nim' => '', 'nama' => '', 'status' => '', 'email' => ''];
    }
    $mhs_table = ppb_surat_mhs_table_name();
    $exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $mhs_table));
    if ($exists !== $mhs_table) {
        return ['found' => false, 'nim' => '', 'nama' => '', 'status' => '', 'email' => ''];
    }
    $row = $wpdb->get_row($wpdb->prepare("SELECT nim, nama, status, email FROM {$mhs_table} WHERE nim = %s LIMIT 1", $norm), ARRAY_A);
    if (!$row) {
        return ['found' => false, 'nim' => '', 'nama' => '', 'status' => '', 'email' => ''];
    }
    return [
        'found'  => true,
        'nim'    => (string) $row['nim'],
        'nama'   => (string) $row['nama'],
        'status' => (string) ($row['status'] ?: 'aktif'),
        'email'  => sanitize_email((string) ($row['email'] ?? '')),
    ];
}
}

if (!function_exists('ppb_surat_otp_transient_key')) {
function ppb_surat_otp_transient_key($peran, $norm_id) {
    $role = ($peran === 'dosen') ? 'dosen' : 'mahasiswa';
    return 'ppb_surat_otp_' . $role . '_' . md5((string) $norm_id);
}
}

if (!function_exists('ppb_surat_verify_otp')) {
function ppb_surat_verify_otp($peran, $norm_id, $otp_input) {
    $otp_clean = preg_replace('/[^0-9]/', '', (string) $otp_input);
    if (strlen($otp_clean) !== 6) {
        return new WP_Error('otp_format', 'Masukkan 6 digit kode OTP yang dikirim ke email terdaftar.');
    }
    $key  = ppb_surat_otp_transient_key($peran, $norm_id);
    $data = get_transient($key);
    if (!is_array($data) || empty($data['hash'])) {
        return new WP_Error('otp_missing', 'Kode OTP belum diminta atau sudah kedaluwarsa. Silakan klik "Kirim Kode OTP" terlebih dahulu.');
    }
    $attempts = (int) ($data['attempts'] ?? 0);
    if ($attempts >= 5) {
        delete_transient($key);
        return new WP_Error('otp_locked', 'Terlalu banyak percobaan OTP salah. Silakan minta kode OTP baru.');
    }
    if (!wp_check_password($otp_clean, (string) $data['hash'])) {
        $data['attempts'] = $attempts + 1;
        set_transient($key, $data, 10 * MINUTE_IN_SECONDS);
        $left = max(0, 5 - $data['attempts']);
        return new WP_Error('otp_invalid', $left > 0
            ? sprintf('Kode OTP tidak sesuai. Sisa percobaan: %d kali.', $left)
            : 'Kode OTP salah 5 kali. Silakan minta kode OTP baru.');
    }
    return true;
}
}

if (!function_exists('ppb_surat_consume_otp')) {
function ppb_surat_consume_otp($peran, $norm_id) {
    delete_transient(ppb_surat_otp_transient_key($peran, $norm_id));
}
}

if (!function_exists('ppb_ajax_send_surat_otp')) {
function ppb_ajax_send_surat_otp() {
    check_ajax_referer('ppb_nomor_surat_nonce', 'nonce');
    if (function_exists('ppb_check_public_rate_limit') && !ppb_check_public_rate_limit('ns_send_otp', 15, 300)) {
        wp_send_json_error(['message' => 'Terlalu banyak permintaan kode OTP. Silakan tunggu beberapa menit.'], 429);
    }

    ppb_surat_maybe_install_table();
    $settings  = ppb_surat_get_settings();
    $peran     = isset($_POST['pemohon_peran']) ? sanitize_key(wp_unslash($_POST['pemohon_peran'])) : 'mahasiswa';
    $identitas = isset($_POST['pemohon_identitas']) ? sanitize_text_field(wp_unslash($_POST['pemohon_identitas'])) : '';
    $peran     = ($peran === 'dosen') ? 'dosen' : 'mahasiswa';
    $norm_id   = ppb_surat_normalize_id($identitas);

    if ($norm_id === '' || strlen($norm_id) < ($peran === 'dosen' ? 8 : 6)) {
        wp_send_json_error(['message' => $peran === 'dosen' ? 'Masukkan NIP/NIDN Dosen yang valid terlebih dahulu.' : 'Masukkan NIM Mahasiswa yang valid terlebih dahulu.']);
    }

    if ($peran === 'dosen' && empty($settings['require_otp_dosen'])) {
        wp_send_json_error(['message' => 'Verifikasi OTP untuk Dosen sedang tidak diwajibkan.']);
    }
    if ($peran !== 'dosen' && empty($settings['require_otp_mahasiswa'])) {
        wp_send_json_error(['message' => 'Verifikasi OTP untuk Mahasiswa sedang tidak diwajibkan.']);
    }

    $key      = ppb_surat_otp_transient_key($peran, $norm_id);
    $existing = get_transient($key);
    if (is_array($existing) && !empty($existing['sent_at'])) {
        $elapsed = time() - (int) $existing['sent_at'];
        if ($elapsed < 60) {
            wp_send_json_error(['message' => sprintf('Tunggu %d detik sebelum meminta kode OTP ulang.', 60 - $elapsed)]);
        }
    }

    $rl_key = 'ppb_surat_otp_rl_' . $peran . '_' . md5($norm_id);
    $rl_cnt = (int) get_transient($rl_key);
    if ($rl_cnt >= 5) {
        wp_send_json_error(['message' => 'Batas pengiriman OTP tercapai (maks. 5 kali/jam). Silakan coba lagi nanti.']);
    }

    $target_email = '';
    $target_name  = '';
    if ($peran === 'dosen') {
        $dosen = ppb_surat_lookup_dosen_by_nip($identitas);
        if (!$dosen['found']) {
            $mhs_dup = ppb_surat_lookup_mahasiswa_by_nim($identitas);
            if ($mhs_dup['found']) {
                wp_send_json_error(['message' => 'Nomor tersebut tercatat sebagai NIM Mahasiswa. Silakan pilih peran Mahasiswa.']);
            }
            wp_send_json_error(['message' => 'NIP tidak ditemukan pada direktori Dosen BK FIP UNM.']);
        }
        $target_email = sanitize_email((string) ($dosen['email'] ?? ''));
        $target_name  = (string) ($dosen['name'] ?? 'Dosen');
        if ($target_email === '' || !is_email($target_email)) {
            wp_send_json_error(['message' => 'Email resmi dosen belum tercatat di direktori. Hubungi Admin/TU untuk melengkapi data email dosen.']);
        }
    } else {
        $mhs = ppb_surat_lookup_mahasiswa_email($identitas);
        if (!$mhs['found']) {
            wp_send_json_error(['message' => 'NIM tidak terdaftar pada Master Data Mahasiswa.']);
        }
        if (!empty($settings['require_active_student']) && strtolower((string) $mhs['status']) !== 'aktif') {
            wp_send_json_error(['message' => sprintf('Pengajuan tidak tersedia karena status mahasiswa tercatat "%s".', strtoupper($mhs['status']))]);
        }
        $target_email = sanitize_email((string) ($mhs['email'] ?? ''));
        $target_name  = (string) ($mhs['nama'] ?? 'Mahasiswa');
        if ($target_email === '' || !is_email($target_email)) {
            wp_send_json_error(['message' => 'Alamat email Anda belum tercatat di Master Mahasiswa. Hubungi Admin/TU untuk memperbarui email.']);
        }
    }

    $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    set_transient($key, [
        'hash'     => wp_hash_password($otp),
        'attempts' => 0,
        'sent_at'  => time(),
    ], 10 * MINUTE_IN_SECONDS);

    $site_name = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES) ?: 'Portal Persuratan BK FIP UNM';
    $subject   = '[' . $site_name . '] Kode Verifikasi (OTP) Pengajuan Nomor Surat';
    $body      = "Halo {$target_name},\n\n"
        . "Berikut adalah kode verifikasi (OTP) untuk pengajuan nomor surat Anda:\n\n"
        . "    {$otp}\n\n"
        . "Kode ini berlaku selama 10 menit. Jangan bagikan kode ini kepada siapa pun.\n"
        . "Jika Anda tidak merasa mengajukan nomor surat, abaikan email ini.\n";

    $mail_err = '';
    $on_mail_failed = function ($wp_err) use (&$mail_err) {
        if (is_wp_error($wp_err)) {
            $mail_err = $wp_err->get_error_message();
        }
    };
    $from_name_cb = function () {
        return 'Bimbingan dan Konseling UNM';
    };
    add_filter('wp_mail_from_name', $from_name_cb, 999);
    add_action('wp_mail_failed', $on_mail_failed);
    $sent = wp_mail($target_email, $subject, $body, ['Content-Type: text/plain; charset=UTF-8']);
    remove_action('wp_mail_failed', $on_mail_failed);
    remove_filter('wp_mail_from_name', $from_name_cb, 999);
    if (!$sent) {
        delete_transient($key);
        $err_detail = $mail_err !== '' ? (' (' . $mail_err . ')') : '';
        wp_send_json_error(['message' => 'Gagal mengirim email OTP dari server. Pastikan plugin SMTP (mis. WP Mail SMTP) sudah aktif.' . $err_detail]);
    }

    set_transient($rl_key, $rl_cnt + 1, HOUR_IN_SECONDS);
    $masked = ppb_surat_mask_email($target_email);
    wp_send_json_success([
        'masked_email' => $masked,
        'cooldown'     => 60,
        'message'      => sprintf('Kode OTP 6 digit telah dikirim ke %s (berlaku 10 menit). Cek Inbox atau folder Spam.', $masked),
    ]);
}
}
add_action('wp_ajax_ppb_send_surat_otp', 'ppb_ajax_send_surat_otp');
add_action('wp_ajax_nopriv_ppb_send_surat_otp', 'ppb_ajax_send_surat_otp');

if (!function_exists('ppb_ajax_check_dosen_nip')) {
function ppb_ajax_check_dosen_nip() {
    check_ajax_referer('ppb_nomor_surat_nonce', 'nonce');
    if (function_exists('ppb_check_public_rate_limit') && !ppb_check_public_rate_limit('ns_check_nip', 20, 300)) {
        wp_send_json_error(['message' => 'Terlalu banyak permintaan verifikasi NIP. Silakan tunggu beberapa menit.'], 429);
    }
    $nip = isset($_POST['nip']) ? sanitize_text_field(wp_unslash($_POST['nip'])) : '';
    $res = ppb_surat_lookup_dosen_by_nip($nip);
    if (is_array($res)) {
        unset($res['email']);
    }
    wp_send_json_success($res);
}
}
add_action('wp_ajax_ppb_check_dosen_nip', 'ppb_ajax_check_dosen_nip');
add_action('wp_ajax_nopriv_ppb_check_dosen_nip', 'ppb_ajax_check_dosen_nip');

if (!function_exists('ppb_ajax_check_mahasiswa_nim')) {
function ppb_ajax_check_mahasiswa_nim() {
    check_ajax_referer('ppb_nomor_surat_nonce', 'nonce');
    if (function_exists('ppb_check_public_rate_limit') && !ppb_check_public_rate_limit('ns_check_nim', 20, 300)) {
        wp_send_json_error(['message' => 'Terlalu banyak permintaan verifikasi NIM. Silakan tunggu beberapa menit.'], 429);
    }
    ppb_surat_maybe_install_table();
    $nim = isset($_POST['nim']) ? sanitize_text_field(wp_unslash($_POST['nim'])) : '';
    $res = ppb_surat_lookup_mahasiswa_by_nim($nim);
    wp_send_json_success($res);
}
}
add_action('wp_ajax_ppb_check_mahasiswa_nim', 'ppb_ajax_check_mahasiswa_nim');
add_action('wp_ajax_nopriv_ppb_check_mahasiswa_nim', 'ppb_ajax_check_mahasiswa_nim');

if (!function_exists('ppb_ajax_submit_nomor_surat')) {
function ppb_ajax_submit_nomor_surat() {
    check_ajax_referer('ppb_nomor_surat_nonce', 'nonce');
    ppb_surat_maybe_install_table();

    global $wpdb;
    $table    = ppb_surat_table_name();
    $settings = ppb_surat_get_settings();
    $year     = (int) current_time('Y');
    $now      = current_time('mysql');

    $jenis_id  = isset($_POST['jenis_surat_id']) ? sanitize_key(wp_unslash($_POST['jenis_surat_id'])) : '';
    $peran     = isset($_POST['pemohon_peran']) ? sanitize_key(wp_unslash($_POST['pemohon_peran'])) : 'mahasiswa';
    $nama      = isset($_POST['pemohon_nama']) ? sanitize_text_field(wp_unslash($_POST['pemohon_nama'])) : '';
    $identitas = isset($_POST['pemohon_identitas']) ? sanitize_text_field(wp_unslash($_POST['pemohon_identitas'])) : '';
    $email     = isset($_POST['pemohon_email']) ? sanitize_email(wp_unslash($_POST['pemohon_email'])) : '';
    $wa        = isset($_POST['pemohon_wa']) ? sanitize_text_field(wp_unslash($_POST['pemohon_wa'])) : '';
    $unit      = isset($_POST['unit_jenjang']) ? sanitize_key(wp_unslash($_POST['unit_jenjang'])) : 's1';
    $perihal   = isset($_POST['perihal_tujuan']) ? sanitize_textarea_field(wp_unslash($_POST['perihal_tujuan'])) : '';
    $link      = isset($_POST['link_berkas']) ? esc_url_raw(trim((string) wp_unslash($_POST['link_berkas']))) : '';
    $jumlah    = isset($_POST['jumlah_nomor']) ? (int) $_POST['jumlah_nomor'] : 1;
    $otp_code  = isset($_POST['otp_code']) ? sanitize_text_field(wp_unslash($_POST['otp_code'])) : '';

    if (!in_array($peran, ['mahasiswa', 'dosen'], true)) {
        $peran = 'mahasiswa';
    }

    $jenis = ppb_surat_find_jenis($jenis_id, true);
    if (!$jenis) {
        wp_send_json_error(['message' => 'Jenis surat tidak ditemukan atau sedang nonaktif.']);
    }

    if ($nama === '' || $identitas === '' || !is_email($email) || $perihal === '') {
        wp_send_json_error(['message' => 'Harap lengkapi Nama, NIM/NIP, Email yang valid, dan Perihal/Tujuan surat.']);
    }

    // Anti-spam: batasi pengajuan berulang dari NIM/NIP yang sama
    $norm_id = ppb_surat_normalize_id($identitas);
    $rl_key  = 'ppb_surat_rl_' . md5($norm_id);
    $rl_cnt  = (int) get_transient($rl_key);
    $rl_max  = ($peran === 'dosen') ? 10 : 5;
    if ($rl_cnt >= $rl_max) {
        wp_send_json_error(['message' => 'Batas pengajuan sementara tercapai (maks. ' . $rl_max . ' pengajuan/jam per NIM/NIP). Silakan coba lagi nanti.']);
    }
    $dup_recent = (int) $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$table} WHERE pemohon_identitas = %s AND jenis_surat_id = %s AND perihal_tujuan = %s AND created_at >= DATE_SUB(%s, INTERVAL 2 MINUTE)",
        $identitas,
        $jenis_id,
        $perihal,
        $now
    ));
    if ($dup_recent > 0) {
        wp_send_json_error(['message' => 'Pengajuan yang sama baru saja dikirim. Silakan cek tab Tracking atau tunggu 2 menit sebelum mengajukan ulang.']);
    }

    $berkas_mode = $jenis['berkas_mode'] ?? 'optional';
    if ($berkas_mode === 'required' && $link === '') {
        wp_send_json_error(['message' => 'Jenis surat ini mewajibkan lampiran Link Google Drive / URL berkas persyaratan.']);
    }
    if ($berkas_mode === 'hidden') {
        $link = '';
    }

    $otp_required = false;
    if ($peran !== 'dosen') {
        $jumlah = 1;
        $mhs_check = ppb_surat_lookup_mahasiswa_by_nim($identitas);
        if (!empty($settings['require_registered_nim']) && !$mhs_check['found']) {
            wp_send_json_error(['message' => 'NIM tidak terdaftar pada Master Data Mahasiswa Jurusan PPB/BK. Hubungi Tata Usaha jika Anda mahasiswa baru yang belum terdata.']);
        }
        if ($mhs_check['found']) {
            $identitas = $mhs_check['nim'];
            if (!empty($settings['require_active_student']) && strtolower((string) $mhs_check['status']) !== 'aktif') {
                wp_send_json_error(['message' => sprintf('Pengajuan ditolak karena status mahasiswa tercatat "%s" (hanya mahasiswa Aktif yang dapat mengajukan).', strtoupper($mhs_check['status']))]);
            }
        }
        $quota_limit = (int) ($settings['mhs_quota_limit'] ?? 1);
        $quota_days  = max(1, (int) ($settings['mhs_quota_days'] ?? 30));
        if ($quota_limit > 0) {
            $used_quota = (int) $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$table} WHERE REPLACE(REPLACE(pemohon_identitas,' ',''),'-','') = %s AND jenis_surat_id = %s AND status IN ('pending','approved','frozen') AND created_at >= DATE_SUB(%s, INTERVAL %d DAY)",
                $norm_id,
                $jenis_id,
                $now,
                $quota_days
            ));
            if ($used_quota >= $quota_limit) {
                wp_send_json_error(['message' => sprintf('Batas kuota tercapai: NIM %s hanya dapat mengajukan "%s" maksimal %d kali dalam %d hari.', $identitas, $jenis['nama'], $quota_limit, $quota_days)]);
            }
        }
        if (!empty($settings['require_otp_mahasiswa'])) {
            $otp_required = true;
            $otp_res = ppb_surat_verify_otp('mahasiswa', $norm_id, $otp_code);
            if (is_wp_error($otp_res)) {
                wp_send_json_error(['message' => $otp_res->get_error_message()]);
            }
        }
    } else {
        $max_batch = (int) $settings['max_batch_dosen'];
        if ($jumlah < 1 || $jumlah > $max_batch) {
            wp_send_json_error(['message' => sprintf('Jumlah nomor untuk Dosen harus antara 1 sampai %d.', $max_batch)]);
        }
        $dosen_check = ppb_surat_lookup_dosen_by_nip($identitas);
        if (!$dosen_check['found']) {
            $mhs_dup = ppb_surat_lookup_mahasiswa_by_nim($identitas);
            if ($mhs_dup['found']) {
                wp_send_json_error(['message' => 'Identitas yang dimasukkan tercatat sebagai NIM Mahasiswa. Silakan pilih peran Mahasiswa untuk mengajukan surat.']);
            }
            if (!empty($settings['validate_dosen_nip'])) {
                wp_send_json_error(['message' => 'NIP tidak ditemukan pada direktori Dosen BK FIP UNM. Pengajuan peran Dosen hanya tersedia untuk Dosen terdaftar.']);
            }
        }
        if (!empty($settings['require_otp_dosen'])) {
            $otp_required = true;
            $otp_res = ppb_surat_verify_otp('dosen', $norm_id, $otp_code);
            if (is_wp_error($otp_res)) {
                wp_send_json_error(['message' => $otp_res->get_error_message()]);
            }
        }
    }

    $tracking_code = ppb_surat_generate_tracking_code($year);
    $mode          = ($jenis['mode'] === 'auto') ? 'auto' : 'approval';
    $kode_hal      = strtoupper((string) ($jenis['kode_hal'] ?: 'PP'));
    $result_numbers = [];

    if ($mode === 'auto') {
        $tx_res = ppb_surat_with_year_lock($year, function () use ($wpdb, $table, $year, $jumlah, $kode_hal, $tracking_code, $jenis, $mode, $peran, $nama, $identitas, $email, $wa, $unit, $perihal, $link, $now) {
            $allocated = ppb_surat_allocate_numbers_locked($year, $jumlah, $kode_hal);
            if (is_wp_error($allocated)) {
                return $allocated;
            }
            $nums = [];
            for ($i = 0; $i < $jumlah; $i++) {
                $seq_num = $allocated[$i]['nomor_urut'];
                $str_num = $allocated[$i]['nomor_surat'];

                // Double-check tepat sebelum INSERT bahwa nomor belum terpakai
                if (ppb_surat_number_exists($year, $seq_num, $str_num)) {
                    $retry = ppb_surat_allocate_numbers_locked($year, 1, $kode_hal);
                    if (is_wp_error($retry)) {
                        $wpdb->delete($table, ['tracking_code' => $tracking_code]);
                        return $retry;
                    }
                    $seq_num = $retry[0]['nomor_urut'];
                    $str_num = $retry[0]['nomor_surat'];
                }

                $inserted = $wpdb->insert($table, [
                    'tracking_code'     => $tracking_code,
                    'batch_index'       => $i + 1,
                    'batch_total'       => $jumlah,
                    'jenis_surat_id'    => $jenis['id'],
                    'jenis_surat_nama'  => $jenis['nama'],
                    'kode_hal'          => $kode_hal,
                    'mode_penerbitan'   => $mode,
                    'pemohon_peran'     => $peran,
                    'pemohon_nama'      => $nama,
                    'pemohon_identitas' => $identitas,
                    'pemohon_email'     => $email,
                    'pemohon_wa'        => $wa,
                    'unit_jenjang'      => $unit,
                    'perihal_tujuan'    => $perihal,
                    'link_berkas'       => $link,
                    'status'            => 'approved',
                    'nomor_urut'        => $seq_num,
                    'tahun'             => $year,
                    'nomor_surat'       => $str_num,
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ]);

                if ($inserted === false) {
                    $wpdb->delete($table, ['tracking_code' => $tracking_code]);
                    return new WP_Error('insert_conflict', 'Terjadi bentrokan nomor surat bersamaan. Silakan klik Ajukan lagi.');
                }
                $nums[] = $str_num;
            }
            return $nums;
        });

        if (is_wp_error($tx_res)) {
            wp_send_json_error(['message' => $tx_res->get_error_message()]);
        }
        $result_numbers = $tx_res;
    } else {
        for ($i = 0; $i < $jumlah; $i++) {
            $wpdb->insert($table, [
                'tracking_code'     => $tracking_code,
                'batch_index'       => $i + 1,
                'batch_total'       => $jumlah,
                'jenis_surat_id'    => $jenis['id'],
                'jenis_surat_nama'  => $jenis['nama'],
                'kode_hal'          => $kode_hal,
                'mode_penerbitan'   => $mode,
                'pemohon_peran'     => $peran,
                'pemohon_nama'      => $nama,
                'pemohon_identitas' => $identitas,
                'pemohon_email'     => $email,
                'pemohon_wa'        => $wa,
                'unit_jenjang'      => $unit,
                'perihal_tujuan'    => $perihal,
                'link_berkas'       => $link,
                'status'            => 'pending',
                'nomor_urut'        => null,
                'tahun'             => $year,
                'nomor_surat'       => null,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);
        }
    }

    if (!empty($otp_required)) {
        ppb_surat_consume_otp($peran, $norm_id);
    }
    set_transient($rl_key, $rl_cnt + 1, HOUR_IN_SECONDS);
    $verify_url = add_query_arg('cek', $tracking_code, home_url('/layanan/persuratan/'));

    wp_send_json_success([
        'tracking_code'    => $tracking_code,
        'verify_url'       => $verify_url,
        'status'           => ($mode === 'auto') ? 'approved' : 'pending',
        'mode'             => $mode,
        'jenis_surat_id'   => $jenis['id'],
        'jenis_surat_nama' => $jenis['nama'],
        'kode_hal'         => $kode_hal,
        'pemohon_nama'     => $nama,
        'pemohon_peran'    => $peran,
        'pemohon_identitas'=> $identitas,
        'unit_jenjang'     => $unit,
        'perihal_tujuan'   => $perihal,
        'batch_total'      => $jumlah,
        'nomor_list'       => $result_numbers,
        'created_at'       => $now,
    ]);
}
}
add_action('wp_ajax_ppb_submit_nomor_surat', 'ppb_ajax_submit_nomor_surat');
add_action('wp_ajax_nopriv_ppb_submit_nomor_surat', 'ppb_ajax_submit_nomor_surat');

if (!function_exists('ppb_ajax_track_nomor_surat')) {
function ppb_ajax_track_nomor_surat() {
    check_ajax_referer('ppb_nomor_surat_nonce', 'nonce');
    if (function_exists('ppb_check_public_rate_limit') && !ppb_check_public_rate_limit('ns_track', 30, 300)) {
        wp_send_json_error(['message' => 'Terlalu banyak permintaan pelacakan surat. Silakan tunggu beberapa menit.'], 429);
    }
    ppb_surat_maybe_install_table();

    global $wpdb;
    $table = ppb_surat_table_name();
    $query = isset($_POST['query']) ? trim(sanitize_text_field(wp_unslash($_POST['query']))) : '';

    if ($query === '') {
        wp_send_json_error(['message' => 'Masukkan Kode Tracking (mis. BK-2026-XXXXXX) atau Nomor Surat resmi.']);
    }

    $matched_by = 'tracking_code';
    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM {$table} WHERE tracking_code = %s ORDER BY batch_index ASC, id ASC",
        strtoupper($query)
    ), ARRAY_A);

    if (empty($rows)) {
        $matched_by = 'nomor_surat';
        $norm_num = preg_replace('/\s+/', '', strtoupper($query));
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$table} WHERE REPLACE(UPPER(COALESCE(nomor_surat, '')), ' ', '') = %s ORDER BY batch_index ASC, id ASC",
            $norm_num
        ), ARRAY_A);
    }

    if (empty($rows)) {
        wp_send_json_error(['message' => 'Data atau Nomor Surat tidak ditemukan di buku registrasi resmi.']);
    }

    $is_full_detail = ($matched_by === 'tracking_code' || current_user_can('manage_options'));
    $mask_name = function($name) {
        $parts = preg_split('/\s+/', trim((string) $name));
        $out = [];
        foreach ($parts as $p) {
            if ($p === '') continue;
            $len = function_exists('mb_strlen') ? mb_strlen($p) : strlen($p);
            if ($len <= 2) {
                $out[] = (function_exists('mb_substr') ? mb_substr($p, 0, 1) : substr($p, 0, 1)) . '*';
            } else {
                $out[] = (function_exists('mb_substr') ? mb_substr($p, 0, 2) : substr($p, 0, 2)) . str_repeat('*', min(5, $len - 2));
            }
        }
        return implode(' ', $out);
    };

    $batches = [];
    foreach ($rows as $r) {
        $tc = $r['tracking_code'];
        if (!isset($batches[$tc])) {
            $raw_arsip = (string) ($r['link_arsip_final'] ?? '');
            $safe_arsip = $raw_arsip !== ''
                ? (function_exists('ppb_clean_document_url') ? ppb_clean_document_url($raw_arsip) : esc_url_raw($raw_arsip))
                : '';
            $batches[$tc] = [
                'verification_only' => !$is_full_detail,
                'tracking_code'     => $is_full_detail ? $tc : '',
                'verify_url'        => $is_full_detail ? add_query_arg('cek', $tc, home_url('/layanan/persuratan/')) : '',
                'jenis_surat_id'    => $r['jenis_surat_id'],
                'jenis_surat_nama'  => $r['jenis_surat_nama'],
                'kode_hal'          => $r['kode_hal'],
                'pemohon_peran'     => $r['pemohon_peran'],
                'pemohon_nama'      => $is_full_detail ? $r['pemohon_nama'] : $mask_name($r['pemohon_nama']),
                'pemohon_identitas' => $is_full_detail ? $r['pemohon_identitas'] : '***',
                'unit_jenjang'      => $r['unit_jenjang'],
                'perihal_tujuan'    => $is_full_detail ? $r['perihal_tujuan'] : '',
                'status'            => $r['status'],
                'catatan_admin'     => $is_full_detail ? (string) ($r['catatan_admin'] ?? '') : '',
                'link_arsip_final'  => $is_full_detail ? $safe_arsip : '',
                'batch_total'       => (int) $r['batch_total'],
                'created_at'        => $r['created_at'],
                'items'             => [],
            ];
        }
        $batches[$tc]['items'][] = [
            'batch_index' => (int) $r['batch_index'],
            'status'      => $r['status'],
            'nomor_surat' => (string) ($r['nomor_surat'] ?? ''),
        ];
    }

    wp_send_json_success(['batches' => array_values($batches)]);
}
}
add_action('wp_ajax_ppb_track_nomor_surat', 'ppb_ajax_track_nomor_surat');
add_action('wp_ajax_nopriv_ppb_track_nomor_surat', 'ppb_ajax_track_nomor_surat');

/* ========================================================================== */
/* 5. FRONTEND WIDGET & SHORTCODE                                             */
/* ========================================================================== */

if (!function_exists('ppb_render_nomor_surat_widget')) {
function ppb_render_nomor_surat_widget($atts = []) {
    $jenis_list = ppb_surat_get_jenis_list(true);
    $settings   = ppb_surat_get_settings();
    $nonce      = wp_create_nonce('ppb_nomor_surat_nonce');
    $ajax_url   = admin_url('admin-ajax.php');

    $unit_opts = [
        's1'      => 'S1 Bimbingan dan Konseling',
        's2'      => 'S2 Bimbingan dan Konseling',
        's3'      => 'S3 Bimbingan dan Konseling',
        'jurusan' => 'Jurusan PPB / Umum',
    ];
    if (function_exists('ppb_get_unit_options')) {
        $unit_opts = ppb_get_unit_options(true);
    }

    ob_start();
    ?>
    <div id="ppb-permintaan-nomor-surat" class="ppb-ns-box" style="background:#ffffff;border:1.5px solid #D4E3D8;border-radius:20px;padding:28px;margin:32px 0;box-shadow:0 8px 24px rgba(13,59,34,0.06);font-family:'Plus Jakarta Sans',sans-serif;">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:14px;margin-bottom:22px;padding-bottom:18px;border-bottom:1px solid #E5E7EB;">
            <div>
                <span style="display:inline-block;background:#E8F0EA;color:#0D3B22;font-size:11px;font-weight:800;padding:3px 10px;border-radius:999px;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:6px;">
                    Portal Registrasi Surat Resmi
                </span>
                <h3 style="font-family:'Fraunces',Georgia,serif;font-size:22px;color:#0D3B22;margin:0;">
                    Permintaan &amp; Pelacakan Nomor Surat
                </h3>
            </div>
            <div style="display:flex;gap:8px;background:#FAF8F5;padding:5px;border-radius:12px;border:1px solid #D4E3D8;">
                <button type="button" class="ppb-ns-tab-btn is-active" data-tab="form" style="padding:8px 16px;border-radius:9px;border:none;background:#0D3B22;color:#F5B82E;font-size:13px;font-weight:700;cursor:pointer;">
                    📝 Ajukan Nomor
                </button>
                <button type="button" class="ppb-ns-tab-btn" data-tab="track" style="padding:8px 16px;border-radius:9px;border:none;background:transparent;color:#374151;font-size:13px;font-weight:700;cursor:pointer;">
                    🔍 Cek Status / Tracking
                </button>
            </div>
        </div>

        <!-- TAB 1: FORM PENGAJUAN -->
        <div id="ppb-ns-panel-form" class="ppb-ns-panel">
            <form id="ppb-ns-form" autocomplete="off">
                <input type="hidden" name="action" value="ppb_submit_nomor_surat">
                <input type="hidden" name="nonce" value="<?php echo esc_attr($nonce); ?>">

                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px;margin-bottom:16px;">
                    <div>
                        <label style="display:block;font-size:12.5px;font-weight:700;color:#0D3B22;margin-bottom:6px;">Peran Pemohon *</label>
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                            <label class="ppb-ns-role-card" style="display:flex;align-items:center;gap:8px;padding:10px 12px;border:1.5px solid #0D3B22;background:#F0F6F2;border-radius:10px;cursor:pointer;font-size:13px;font-weight:700;color:#0D3B22;">
                                <input type="radio" name="pemohon_peran" value="mahasiswa" checked> 🎓 Mahasiswa
                            </label>
                            <label class="ppb-ns-role-card" style="display:flex;align-items:center;gap:8px;padding:10px 12px;border:1.5px solid #D1D5DB;background:#ffffff;border-radius:10px;cursor:pointer;font-size:13px;font-weight:700;color:#374151;">
                                <input type="radio" name="pemohon_peran" value="dosen"> 👨‍🏫 Dosen
                            </label>
                        </div>
                    </div>

                    <div>
                        <label for="ppb_ns_jenis" style="display:block;font-size:12.5px;font-weight:700;color:#0D3B22;margin-bottom:6px;">Jenis Surat *</label>
                        <select id="ppb_ns_jenis" name="jenis_surat_id" required style="width:100%;padding:10px 12px;border:1px solid #CBD5E1;border-radius:10px;font-size:13.5px;background:#ffffff;">
                            <?php foreach ($jenis_list as $j) : ?>
                                <option
                                    value="<?php echo esc_attr($j['id']); ?>"
                                    data-mode="<?php echo esc_attr($j['mode']); ?>"
                                    data-hal="<?php echo esc_attr($j['kode_hal']); ?>"
                                    data-berkas="<?php echo esc_attr($j['berkas_mode']); ?>"
                                    data-desc="<?php echo esc_attr($j['deskripsi']); ?>">
                                    [<?php echo esc_html($j['kode_hal']); ?>] <?php echo esc_html($j['nama']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div id="ppb-ns-jenis-info" style="margin-top:6px;font-size:11.5px;color:#4B5563;"></div>
                    </div>
                </div>

                <!-- Opsi Jumlah Banyak Nomor (Khusus Dosen) -->
                <div id="ppb-ns-dosen-batch-box" style="display:none;background:#FFFBEB;border:1.5px solid #F5B82E;border-radius:12px;padding:14px 16px;margin-bottom:16px;">
                    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;">
                        <div style="flex:1;min-width:220px;">
                            <strong style="font-size:13px;color:#92400E;display:block;">📦 Permintaan Banyak Nomor Sekaligus (Khusus Dosen)</strong>
                            <span style="font-size:12px;color:#78350F;">Anda dapat meminta hingga <?php echo (int) $settings['max_batch_dosen']; ?> nomor surat berurutan sekaligus untuk jenis surat yang sama.</span>
                        </div>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <label for="ppb_ns_jumlah" style="font-size:12.5px;font-weight:700;color:#92400E;">Jumlah Nomor:</label>
                            <input type="number" id="ppb_ns_jumlah" name="jumlah_nomor" min="1" max="<?php echo (int) $settings['max_batch_dosen']; ?>" value="1" style="width:86px;padding:8px 10px;border:1.5px solid #D97706;border-radius:8px;font-size:14px;font-weight:700;text-align:center;">
                        </div>
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;margin-bottom:14px;">
                    <div>
                        <label id="ppb-ns-id-label" for="ppb_ns_identitas" style="display:block;font-size:12.5px;font-weight:700;color:#0D3B22;margin-bottom:5px;">NIM *</label>
                        <div style="display:flex;gap:6px;">
                            <input type="text" id="ppb_ns_identitas" name="pemohon_identitas" required placeholder="Contoh: 220404501001" style="flex:1;padding:10px 12px;border:1px solid #CBD5E1;border-radius:10px;font-size:13.5px;">
                            <button type="button" id="ppb-ns-check-nip" style="display:none;padding:0 12px;border-radius:10px;border:1px solid #0D3B22;background:#E8F0EA;color:#0D3B22;font-size:12px;font-weight:700;cursor:pointer;white-space:nowrap;">Cek NIP</button>
                        </div>
                        <span id="ppb-ns-nip-status" style="display:none;font-size:11.5px;margin-top:4px;"></span>
                    </div>
                    <div>
                        <label for="ppb_ns_nama" style="display:block;font-size:12.5px;font-weight:700;color:#0D3B22;margin-bottom:5px;">Nama Lengkap *</label>
                        <input type="text" id="ppb_ns_nama" name="pemohon_nama" required placeholder="Nama lengkap sesuai data akademik" style="width:100%;padding:10px 12px;border:1px solid #CBD5E1;border-radius:10px;font-size:13.5px;">
                    </div>
                    <div>
                        <label for="ppb_ns_unit" style="display:block;font-size:12.5px;font-weight:700;color:#0D3B22;margin-bottom:5px;">Jenjang / Unit *</label>
                        <select id="ppb_ns_unit" name="unit_jenjang" style="width:100%;padding:10px 12px;border:1px solid #CBD5E1;border-radius:10px;font-size:13.5px;background:#ffffff;">
                            <?php foreach ($unit_opts as $ukey => $ulabel) : ?>
                                <option value="<?php echo esc_attr($ukey); ?>"><?php echo esc_html($ulabel); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;margin-bottom:14px;">
                    <div>
                        <label for="ppb_ns_email" style="display:block;font-size:12.5px;font-weight:700;color:#0D3B22;margin-bottom:5px;">Email Aktif *</label>
                        <input type="email" id="ppb_ns_email" name="pemohon_email" required placeholder="nama@unm.ac.id / gmail.com" style="width:100%;padding:10px 12px;border:1px solid #CBD5E1;border-radius:10px;font-size:13.5px;">
                    </div>
                    <div>
                        <label for="ppb_ns_wa" style="display:block;font-size:12.5px;font-weight:700;color:#0D3B22;margin-bottom:5px;">No. WhatsApp</label>
                        <input type="text" id="ppb_ns_wa" name="pemohon_wa" placeholder="08xxxxxxxxxx" style="width:100%;padding:10px 12px;border:1px solid #CBD5E1;border-radius:10px;font-size:13.5px;">
                    </div>
                </div>

                <div style="margin-bottom:14px;">
                    <label for="ppb_ns_perihal" style="display:block;font-size:12.5px;font-weight:700;color:#0D3B22;margin-bottom:5px;">Perihal / Instansi Tujuan Surat *</label>
                    <textarea id="ppb_ns_perihal" name="perihal_tujuan" rows="2" required placeholder="Contoh: Permohonan Izin Penelitian Skripsi di SMAN 1 Makassar" style="width:100%;padding:10px 12px;border:1px solid #CBD5E1;border-radius:10px;font-size:13.5px;"></textarea>
                </div>

                <div id="ppb-ns-berkas-wrap" style="margin-bottom:18px;">
                    <label id="ppb-ns-berkas-label" for="ppb_ns_berkas" style="display:block;font-size:12.5px;font-weight:700;color:#0D3B22;margin-bottom:5px;">Link Google Drive / URL Berkas Persyaratan</label>
                    <input type="url" id="ppb_ns_berkas" name="link_berkas" placeholder="https://drive.google.com/..." style="width:100%;padding:10px 12px;border:1px solid #CBD5E1;border-radius:10px;font-size:13.5px;">
                    <span style="display:block;font-size:11.5px;color:#6B7280;margin-top:4px;">Pastikan akses link Google Drive disetel ke "Anyone with the link can view" agar Admin/TU dapat memverifikasi.</span>
                </div>

                <div id="ppb-ns-otp-box" style="display:none;background:#F0F6F2;border:1.5px solid #0D3B22;border-radius:12px;padding:14px 16px;margin-bottom:16px;">
                    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;margin-bottom:10px;">
                        <div>
                            <strong style="font-size:13px;color:#0D3B22;display:block;">🔐 Verifikasi Identitas via OTP Email</strong>
                            <span id="ppb-ns-otp-hint" style="font-size:12px;color:#374151;">Kode OTP 6 digit akan dikirim ke email resmi yang terdaftar pada direktori.</span>
                        </div>
                        <button type="button" id="ppb-ns-send-otp-btn" style="padding:8px 14px;border-radius:9px;border:1.5px solid #0D3B22;background:#0D3B22;color:#F5B82E;font-size:12.5px;font-weight:700;cursor:pointer;white-space:nowrap;">📩 Kirim Kode OTP</button>
                    </div>
                    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:10px;">
                        <input type="text" id="ppb_ns_otp" name="otp_code" maxlength="6" inputmode="numeric" pattern="[0-9]{6}" placeholder="Masukkan 6 digit kode OTP" style="width:220px;padding:9px 12px;border:1px solid #CBD5E1;border-radius:9px;font-size:14px;font-family:monospace;font-weight:700;letter-spacing:2px;background:#ffffff;">
                        <span id="ppb-ns-otp-status" style="font-size:12px;color:#374151;"></span>
                    </div>
                </div>

                <div id="ppb-ns-error" style="display:none;background:#FEF2F2;border:1px solid #FCA5A5;color:#991B1B;padding:10px 14px;border-radius:10px;font-size:13px;margin-bottom:14px;"></div>

                <button type="submit" id="ppb-ns-submit-btn" style="background:#0D3B22;color:#F5B82E;border:none;padding:12px 24px;border-radius:10px;font-size:14px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:8px;">
                    Ajukan Nomor Surat &rarr;
                </button>
            </form>

            <!-- Hasil / Resi Pengajuan -->
            <div id="ppb-ns-result" style="display:none;margin-top:22px;background:#F0F6F2;border:1.5px solid #0D3B22;border-radius:16px;padding:22px;"></div>
        </div>

        <!-- TAB 2: TRACKING STATUS -->
        <div id="ppb-ns-panel-track" class="ppb-ns-panel" style="display:none;">
            <form id="ppb-ns-track-form" style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:18px;">
                <input type="text" id="ppb_ns_track_q" placeholder="Masukkan Kode Tracking (BK-2026-...) atau Nomor Surat (B/...)..." required style="flex:1;min-width:240px;padding:11px 14px;border:1px solid #CBD5E1;border-radius:10px;font-size:13.5px;">
                <button type="submit" style="background:#0D3B22;color:#F5B82E;border:none;padding:11px 22px;border-radius:10px;font-size:13.5px;font-weight:700;cursor:pointer;">
                    🔍 Lacak Pengajuan
                </button>
            </form>
            <div id="ppb-ns-track-result"></div>
        </div>
    </div>

    <script>
    (function(){
        var ajaxUrl = <?php echo wp_json_encode($ajax_url); ?>;
        var nonce   = <?php echo wp_json_encode($nonce); ?>;
        var requireOtpDosen = <?php echo !empty($settings['require_otp_dosen']) ? 'true' : 'false'; ?>;
        var requireOtpMhs   = <?php echo !empty($settings['require_otp_mahasiswa']) ? 'true' : 'false'; ?>;
        var root    = document.getElementById('ppb-permintaan-nomor-surat');
        if (!root) return;

        // Tab switching
        root.querySelectorAll('.ppb-ns-tab-btn').forEach(function(btn){
            btn.addEventListener('click', function(){
                var tab = btn.getAttribute('data-tab');
                root.querySelectorAll('.ppb-ns-tab-btn').forEach(function(b){
                    var act = (b === btn);
                    b.style.background = act ? '#0D3B22' : 'transparent';
                    b.style.color = act ? '#F5B82E' : '#374151';
                });
                document.getElementById('ppb-ns-panel-form').style.display  = (tab === 'form') ? 'block' : 'none';
                document.getElementById('ppb-ns-panel-track').style.display = (tab === 'track') ? 'block' : 'none';
            });
        });

        // Role toggle (Mahasiswa vs Dosen)
        var roleInputs   = root.querySelectorAll('input[name="pemohon_peran"]');
        var batchBox     = document.getElementById('ppb-ns-dosen-batch-box');
        var jumlahInput  = document.getElementById('ppb_ns_jumlah');
        var idLabel      = document.getElementById('ppb-ns-id-label');
        var idInput      = document.getElementById('ppb_ns_identitas');
        var checkNipBtn  = document.getElementById('ppb-ns-check-nip');
        var nipStatus    = document.getElementById('ppb-ns-nip-status');
        var otpBox       = document.getElementById('ppb-ns-otp-box');
        var otpInput     = document.getElementById('ppb_ns_otp');
        var sendOtpBtn   = document.getElementById('ppb-ns-send-otp-btn');
        var otpStatus    = document.getElementById('ppb-ns-otp-status');
        var otpTimer     = null;

        function isOtpRequiredForRole(isDosen) {
            return isDosen ? requireOtpDosen : requireOtpMhs;
        }

        function resetOtpState() {
            if (otpInput) otpInput.value = '';
            if (otpStatus) {
                otpStatus.textContent = '';
                otpStatus.style.color = '#374151';
            }
        }

        function syncRoleUI() {
            var selected = root.querySelector('input[name="pemohon_peran"]:checked');
            var isDosen  = selected && selected.value === 'dosen';
            root.querySelectorAll('.ppb-ns-role-card').forEach(function(lbl){
                var inp = lbl.querySelector('input');
                var act = inp && inp.checked;
                lbl.style.borderColor = act ? '#0D3B22' : '#D1D5DB';
                lbl.style.background  = act ? '#F0F6F2' : '#ffffff';
                lbl.style.color       = act ? '#0D3B22' : '#374151';
            });
            batchBox.style.display    = isDosen ? 'block' : 'none';
            checkNipBtn.style.display = 'inline-block';
            checkNipBtn.textContent   = isDosen ? 'Cek NIP' : 'Cek NIM';
            nipStatus.style.display   = 'none';
            if (!isDosen) {
                jumlahInput.value = 1;
            }
            idLabel.textContent = isDosen ? 'NIP / NIDN Dosen *' : 'NIM Mahasiswa *';
            idInput.placeholder = isDosen ? 'Contoh: 19720817 200212 1 001' : 'Contoh: 220404501001';
            var needOtp = isOtpRequiredForRole(isDosen);
            if (otpBox) otpBox.style.display = needOtp ? 'block' : 'none';
            if (otpInput) otpInput.required = needOtp;
            resetOtpState();
        }
        function clearIdentityFields() {
            var namaEl  = document.getElementById('ppb_ns_nama');
            var emailEl = document.getElementById('ppb_ns_email');
            if (idInput) idInput.value = '';
            if (namaEl) {
                namaEl.value = '';
                delete namaEl.dataset.autofilled;
            }
            if (emailEl && emailEl.dataset.autofilled === '1') {
                emailEl.value = '';
                delete emailEl.dataset.autofilled;
            }
            if (otpTimer) {
                clearInterval(otpTimer);
                otpTimer = null;
            }
            if (sendOtpBtn) {
                sendOtpBtn.disabled = false;
                sendOtpBtn.textContent = '📩 Kirim Kode OTP';
            }
        }

        roleInputs.forEach(function(r){
            r.addEventListener('change', function(){
                clearIdentityFields();
                syncRoleUI();
            });
        });
        if (idInput) idInput.addEventListener('input', resetOtpState);
        syncRoleUI();

        if (sendOtpBtn) {
            sendOtpBtn.addEventListener('click', function(){
                var selected = root.querySelector('input[name="pemohon_peran"]:checked');
                var peran    = (selected && selected.value === 'dosen') ? 'dosen' : 'mahasiswa';
                var idVal    = idInput.value.trim();
                if (!idVal) {
                    otpStatus.style.color = '#DC2626';
                    otpStatus.textContent = peran === 'dosen' ? 'Isi NIP/NIDN terlebih dahulu.' : 'Isi NIM terlebih dahulu.';
                    idInput.focus();
                    return;
                }
                sendOtpBtn.disabled = true;
                sendOtpBtn.textContent = 'Mengirim OTP...';
                otpStatus.style.color = '#6B7280';
                otpStatus.textContent = 'Mengirim kode verifikasi ke email terdaftar...';

                var fd = new FormData();
                fd.append('action', 'ppb_send_surat_otp');
                fd.append('nonce', nonce);
                fd.append('pemohon_peran', peran);
                fd.append('pemohon_identitas', idVal);

                fetch(ajaxUrl, { method: 'POST', body: fd })
                    .then(function(r){ return r.json(); })
                    .then(function(res){
                        if (res && res.success) {
                            otpStatus.style.color = '#059669';
                            otpStatus.textContent = '✓ ' + (res.data && res.data.message ? res.data.message : 'Kode OTP terkirim.');
                            var sec = (res.data && res.data.cooldown) ? parseInt(res.data.cooldown, 10) : 60;
                            if (otpTimer) clearInterval(otpTimer);
                            otpTimer = setInterval(function(){
                                sec--;
                                if (sec <= 0) {
                                    clearInterval(otpTimer);
                                    sendOtpBtn.disabled = false;
                                    sendOtpBtn.textContent = '📩 Kirim Ulang OTP';
                                } else {
                                    sendOtpBtn.textContent = 'Kirim ulang (' + sec + 'd)';
                                }
                            }, 1000);
                            if (otpInput) otpInput.focus();
                        } else {
                            sendOtpBtn.disabled = false;
                            sendOtpBtn.textContent = '📩 Kirim Kode OTP';
                            otpStatus.style.color = '#DC2626';
                            otpStatus.textContent = (res && res.data && res.data.message) ? res.data.message : 'Gagal mengirim kode OTP.';
                        }
                    })
                    .catch(function(){
                        sendOtpBtn.disabled = false;
                        sendOtpBtn.textContent = '📩 Kirim Kode OTP';
                        otpStatus.style.color = '#DC2626';
                        otpStatus.textContent = 'Terjadi gangguan jaringan saat mengirim OTP.';
                    });
            });
        }

        // Check NIP Dosen / NIM Mahasiswa (tombol & otomatis saat selesai isi)
        function runIdentitasLookup() {
            var selected = root.querySelector('input[name="pemohon_peran"]:checked');
            var isDosen  = selected && selected.value === 'dosen';
            var val = idInput.value.trim();
            var normLen = val.replace(/[^A-Za-z0-9]/g, '').length;
            if (normLen < (isDosen ? 8 : 6)) return;
            nipStatus.style.display = 'block';
            nipStatus.style.color = '#6B7280';
            nipStatus.textContent = isDosen ? 'Memeriksa NIP...' : 'Memeriksa NIM...';
            var fd = new FormData();
            fd.append('action', isDosen ? 'ppb_check_dosen_nip' : 'ppb_check_mahasiswa_nim');
            fd.append('nonce', nonce);
            fd.append(isDosen ? 'nip' : 'nim', val);
            fetch(ajaxUrl, { method: 'POST', body: fd }).then(function(r){ return r.json(); }).then(function(res){
                var namaEl  = document.getElementById('ppb_ns_nama');
                var emailEl = document.getElementById('ppb_ns_email');
                var unitEl  = document.getElementById('ppb_ns_unit');
                if (res && res.success && res.data && res.data.found) {
                    if (isDosen) {
                        nipStatus.style.color = '#059669';
                        nipStatus.textContent = '✓ Terverifikasi: ' + res.data.name;
                        if (namaEl && res.data.name) {
                            namaEl.value = res.data.name;
                            namaEl.dataset.autofilled = '1';
                        }
                        if (emailEl && !emailEl.value.trim() && res.data.email) {
                            emailEl.value = res.data.email;
                            emailEl.dataset.autofilled = '1';
                        }
                    } else {
                        var st = (res.data.status || 'aktif').toLowerCase();
                        nipStatus.style.color = (st === 'aktif') ? '#059669' : '#DC2626';
                        nipStatus.textContent = (st === 'aktif')
                            ? ('✓ Terdata: ' + res.data.nama + ' (' + (res.data.jenjang || 'S1').toUpperCase() + ' - Aktif)')
                            : ('⚠️ Status: ' + res.data.nama + ' (' + st.toUpperCase() + ')');
                        if (namaEl && res.data.nama) {
                            namaEl.value = res.data.nama;
                            namaEl.dataset.autofilled = '1';
                        }
                        if (unitEl && res.data.jenjang) unitEl.value = res.data.jenjang;
                    }
                } else {
                    if (namaEl && namaEl.dataset.autofilled === '1') {
                        namaEl.value = '';
                        delete namaEl.dataset.autofilled;
                    }
                    nipStatus.style.color = '#B45309';
                    nipStatus.textContent = isDosen ? 'NIP belum terdaftar di direktori Dosen.' : 'NIM belum terdaftar di Master Data Mahasiswa.';
                }
            }).catch(function(){ nipStatus.style.display = 'none'; });
        }
        checkNipBtn.addEventListener('click', runIdentitasLookup);
        idInput.addEventListener('blur', runIdentitasLookup);

        // Jenis surat metadata sync
        var jenisSel    = document.getElementById('ppb_ns_jenis');
        var jenisInfo   = document.getElementById('ppb-ns-jenis-info');
        var berkasWrap  = document.getElementById('ppb-ns-berkas-wrap');
        var berkasLabel = document.getElementById('ppb-ns-berkas-label');
        var berkasInput = document.getElementById('ppb_ns_berkas');

        function escHtml(v) {
            return String(v == null ? '' : v)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }
        function safeUrl(u) {
            var s = String(u == null ? '' : u).trim();
            if (!s) return '';
            if (s.indexOf('/') === 0 && s.indexOf('//') !== 0) return s;
            if (/^https?:\/\//i.test(s)) return s;
            return '';
        }

        function syncJenisUI() {
            var opt = jenisSel.options[jenisSel.selectedIndex];
            if (!opt) return;
            var mode   = opt.getAttribute('data-mode');
            var berkas = opt.getAttribute('data-berkas');
            var desc   = opt.getAttribute('data-desc') || '';
            var badge  = (mode === 'auto')
                ? '<span style="background:#D1FAE5;color:#065F46;padding:2px 7px;border-radius:5px;font-weight:700;">⚡ Terbit Otomatis</span>'
                : '<span style="background:#FEF3C7;color:#92400E;padding:2px 7px;border-radius:5px;font-weight:700;">⏳ Perlu Verifikasi Admin/TU</span>';
            jenisInfo.innerHTML = badge + (desc ? ' &mdash; ' + escHtml(desc) : '');

            if (berkas === 'hidden') {
                berkasWrap.style.display = 'none';
                berkasInput.required = false;
            } else if (berkas === 'required') {
                berkasWrap.style.display = 'block';
                berkasInput.required = true;
                berkasLabel.textContent = 'Link Google Drive / URL Berkas Persyaratan * (Wajib)';
            } else {
                berkasWrap.style.display = 'block';
                berkasInput.required = false;
                berkasLabel.textContent = 'Link Google Drive / URL Berkas Persyaratan (Opsional)';
            }
        }
        jenisSel.addEventListener('change', syncJenisUI);
        syncJenisUI();

        // Allow external catalog buttons to pre-select jenis surat and scroll
        window.ppbSelectJenisSurat = function(jenisId) {
            if (jenisSel) {
                for (var i = 0; i < jenisSel.options.length; i++) {
                    if (jenisSel.options[i].value === jenisId) {
                        jenisSel.selectedIndex = i;
                        syncJenisUI();
                        break;
                    }
                }
            }
            var formTab = root.querySelector('.ppb-ns-tab-btn[data-tab="form"]');
            if (formTab) formTab.click();
            root.scrollIntoView({ behavior: 'smooth', block: 'start' });
        };

        // Helper render receipt
        function renderNumbersList(list) {
            if (!list || !list.length) return '';
            var html = '<div style="margin-top:12px;background:#ffffff;border:1px solid #D4E3D8;border-radius:10px;padding:12px;">';
            html += '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">';
            html += '<strong style="font-size:12.5px;color:#0D3B22;">Daftar Nomor Surat Resmi (' + escHtml(list.length) + '):</strong>';
            html += '<button type="button" class="ppb-ns-copy-all" data-text="' + escHtml(list.join('\n')) + '" style="background:#0D3B22;color:#F5B82E;border:none;padding:5px 10px;border-radius:6px;font-size:11.5px;font-weight:700;cursor:pointer;">📋 Salin Semua</button>';
            html += '</div><ol style="margin:0;padding-left:20px;font-family:monospace;font-size:13.5px;color:#0D3B22;font-weight:700;line-height:1.7;">';
            list.forEach(function(num){ html += '<li>' + escHtml(num) + '</li>'; });
            html += '</ol></div>';
            return html;
        }

        // Submit Form
        var form   = document.getElementById('ppb-ns-form');
        var errBox = document.getElementById('ppb-ns-error');
        var resBox = document.getElementById('ppb-ns-result');
        var subBtn = document.getElementById('ppb-ns-submit-btn');

        form.addEventListener('submit', function(e){
            e.preventDefault();
            errBox.style.display = 'none';
            resBox.style.display = 'none';
            subBtn.disabled = true;
            var origText = subBtn.innerHTML;
            subBtn.textContent = 'Memproses pengajuan...';

            fetch(ajaxUrl, { method: 'POST', body: new FormData(form) })
                .then(function(r){ return r.json(); })
                .then(function(res){
                    subBtn.disabled = false;
                    subBtn.innerHTML = origText;
                    if (!res || !res.success) {
                        errBox.textContent = (res && res.data && res.data.message) ? res.data.message : 'Terjadi kesalahan saat mengirim pengajuan.';
                        errBox.style.display = 'block';
                        return;
                    }
                    var d = res.data;
                    var isApproved = (d.status === 'approved');
                    var badge = isApproved
                        ? '<span style="background:#059669;color:#ffffff;padding:4px 10px;border-radius:999px;font-size:11.5px;font-weight:700;">✓ Nomor Terbit Resmi</span>'
                        : '<span style="background:#D97706;color:#ffffff;padding:4px 10px;border-radius:999px;font-size:11.5px;font-weight:700;">⏳ Menunggu Verifikasi TU</span>';

                    var qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=130x130&data=' + encodeURIComponent(d.verify_url || '');
                    var html = '<div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px;margin-bottom:10px;">';
                    html += '<strong style="font-size:16px;color:#0D3B22;">Bukti Pengajuan Nomor Surat</strong>' + badge + '</div>';
                    html += '<div style="display:flex;flex-wrap:wrap;gap:16px;align-items:flex-start;">';
                    html += '<div style="flex:1;min-width:220px;font-size:13px;color:#374151;line-height:1.65;">';
                    html += 'Kode Tracking: <code style="background:#ffffff;padding:3px 8px;border-radius:6px;border:1px solid #D4E3D8;font-weight:800;color:#0D3B22;font-size:14px;">' + escHtml(d.tracking_code) + '</code><br>';
                    html += 'Pemohon: <strong>' + escHtml(d.pemohon_nama) + '</strong> (' + escHtml(d.pemohon_identitas) + ') &bull; ' + escHtml(d.jenis_surat_nama) + ' (' + escHtml(d.batch_total) + ' nomor)</div>';
                    html += '<div style="text-align:center;background:#ffffff;padding:8px;border-radius:10px;border:1px solid #D4E3D8;">';
                    html += '<img src="' + escHtml(qrUrl) + '" alt="QR Verifikasi" style="width:96px;height:96px;display:block;margin:0 auto;">';
                    html += '<span style="font-size:10px;color:#6B7280;display:block;margin-top:4px;">Scan Verifikasi</span></div></div>';
                    if (isApproved) {
                        html += renderNumbersList(d.nomor_list);
                        html += '<p style="margin:10px 0 0;font-size:12.5px;color:#065F46;background:#ECFDF5;padding:10px;border-radius:8px;border:1px solid #A7F3D0;"><strong>Wajib dicatat/disalin:</strong> Simpan Nomor Surat, Kode Tracking, dan QR Verifikasi di atas (sistem tidak mengirim email otomatis).</p>';
                    } else {
                        html += '<p style="margin:10px 0 0;font-size:12.5px;color:#78350F;background:#FFFBEB;padding:10px;border-radius:8px;border:1px solid #FDE68A;"><strong>Wajib dicatat/disalin:</strong> Simpan <strong>Kode Tracking</strong> atau scan QR di atas untuk mengecek status persetujuan &amp; mengambil nomor surat di tab <strong>Cek Status / Tracking</strong>.</p>';
                    }
                    html += '<div style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap;"><button type="button" class="ppb-ns-print-btn" style="background:#ffffff;color:#0D3B22;border:1px solid #0D3B22;padding:7px 14px;border-radius:8px;font-size:12px;font-weight:700;cursor:pointer;">🖨️ Cetak Resi</button></div>';
                    resBox.innerHTML = html;
                    resBox.style.display = 'block';
                    form.reset();
                    syncRoleUI();
                    syncJenisUI();
                })
                .catch(function(){
                    subBtn.disabled = false;
                    subBtn.innerHTML = origText;
                    errBox.textContent = 'Koneksi gagal. Silakan coba lagi.';
                    errBox.style.display = 'block';
                });
        });

        // Copy & Print & Resubmit button handlers
        var lastTrackedBatches = {};
        root.addEventListener('click', function(e){
            if (e.target && e.target.classList.contains('ppb-ns-copy-all')) {
                var txt = e.target.getAttribute('data-text') || '';
                if (navigator.clipboard) {
                    navigator.clipboard.writeText(txt);
                    e.target.textContent = '✓ Tersalin!';
                    setTimeout(function(){ e.target.textContent = '📋 Salin Semua'; }, 1800);
                }
            }
            if (e.target && e.target.classList.contains('ppb-ns-print-btn')) {
                var card = e.target.closest('#ppb-ns-result, .ppb-ns-track-card');
                if (!card) return;
                var w = window.open('', '_blank', 'width=720,height=600');
                if (w) {
                    var doc = w.document;
                    doc.open();
                    doc.write('<!doctype html><html><head><title>Resi Nomor Surat - BK FIP UNM</title><style>body{font-family:sans-serif;padding:24px;color:#111;}button{display:none!important;}</style></head><body></body></html>');
                    doc.close();
                    doc.body.appendChild(doc.importNode(card, true));
                    setTimeout(function(){ w.focus(); w.print(); }, 150);
                }
            }
            if (e.target && e.target.classList.contains('ppb-ns-resubmit-btn')) {
                var tc = e.target.getAttribute('data-tc') || '';
                var b  = lastTrackedBatches[tc];
                if (!b) return;
                var formTab = root.querySelector('.ppb-ns-tab-btn[data-tab="form"]');
                if (formTab) formTab.click();
                var rInput = root.querySelector('input[name="pemohon_peran"][value="' + (b.pemohon_peran === 'dosen' ? 'dosen' : 'mahasiswa') + '"]');
                if (rInput) { rInput.checked = true; syncRoleUI(); }
                if (b.jenis_surat_id) { jenisSel.value = b.jenis_surat_id; syncJenisUI(); }
                document.getElementById('ppb_ns_identitas').value = b.pemohon_identitas || '';
                document.getElementById('ppb_ns_nama').value      = b.pemohon_nama || '';
                document.getElementById('ppb_ns_unit').value      = b.unit_jenjang || 's1';
                document.getElementById('ppb_ns_perihal').value   = b.perihal_tujuan || '';
                root.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });

        // Track Form & ?cek= auto-verification
        var trackForm = document.getElementById('ppb-ns-track-form');
        var trackRes  = document.getElementById('ppb-ns-track-result');
        function runTrackLookup(q) {
            if (!q) return;
            trackRes.innerHTML = '<div style="font-size:13px;color:#6B7280;">Memeriksa buku registrasi...</div>';
            var fd = new FormData();
            fd.append('action', 'ppb_track_nomor_surat');
            fd.append('nonce', nonce);
            fd.append('query', q);
            fetch(ajaxUrl, { method: 'POST', body: fd }).then(function(r){ return r.json(); }).then(function(res){
                if (!res || !res.success) {
                    trackRes.innerHTML = '<div style="background:#FEF2F2;border:1px solid #FCA5A5;color:#991B1B;padding:12px;border-radius:10px;font-size:13px;">❌ ' + escHtml((res && res.data && res.data.message) || 'Tidak ditemukan.') + '</div>';
                    return;
                }
                var out = '';
                res.data.batches.forEach(function(b){
                    if (b.tracking_code) {
                        lastTrackedBatches[b.tracking_code] = b;
                    }
                    var stBadge = b.status === 'approved'
                        ? '<span style="background:#D1FAE5;color:#065F46;padding:3px 9px;border-radius:999px;font-size:11px;font-weight:700;">✓ Terdaftar / Valid</span>'
                        : (b.status === 'reserved'
                            ? '<span style="background:#EDE9FE;color:#5B21B6;padding:3px 9px;border-radius:999px;font-size:11px;font-weight:700;">📌 Direservasi Admin</span>'
                            : (b.status === 'frozen'
                                ? '<span style="background:#E0F2FE;color:#075985;padding:3px 9px;border-radius:999px;font-size:11px;font-weight:700;">❄️ Dibekukan (Freeze)</span>'
                                : (b.status === 'rejected'
                                    ? '<span style="background:#FEE2E2;color:#991B1B;padding:3px 9px;border-radius:999px;font-size:11px;font-weight:700;">Ditolak</span>'
                                    : (b.status === 'revision'
                                        ? '<span style="background:#FFEDD5;color:#9A3412;padding:3px 9px;border-radius:999px;font-size:11px;font-weight:700;">✏️ Perlu Revisi</span>'
                                        : '<span style="background:#FEF3C7;color:#92400E;padding:3px 9px;border-radius:999px;font-size:11px;font-weight:700;">Menunggu Verifikasi</span>'))));
                    var nums = b.items.map(function(it){ return it.nomor_surat; }).filter(Boolean);
                    var headerLabel = b.tracking_code
                        ? (escHtml(b.tracking_code) + ' &mdash; ' + escHtml(b.jenis_surat_nama))
                        : ('Verifikasi Nomor Surat &mdash; ' + escHtml(b.jenis_surat_nama));
                    out += '<div class="ppb-ns-track-card" style="background:#FAF8F5;border:1px solid #D4E3D8;border-radius:12px;padding:16px;margin-bottom:12px;">';
                    out += '<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:8px;">';
                    out += '<strong style="color:#0D3B22;font-size:14px;">' + headerLabel + '</strong>' + stBadge + '</div>';
                    out += '<div style="display:flex;flex-wrap:wrap;gap:14px;align-items:flex-start;">';
                    out += '<div style="flex:1;min-width:220px;font-size:12.5px;color:#4B5563;line-height:1.6;">';
                    if (b.verification_only) {
                        out += 'Pemohon: <strong>' + escHtml(b.pemohon_nama) + '</strong> &bull; ' + escHtml((b.unit_jenjang || '').toUpperCase()) + '<br>';
                        out += 'Tanggal Registrasi: ' + escHtml(b.created_at) + '</div>';
                    } else {
                        out += 'Pemohon: <strong>' + escHtml(b.pemohon_nama) + '</strong> (' + escHtml(b.pemohon_identitas) + ') &bull; ' + escHtml((b.unit_jenjang || '').toUpperCase()) + '<br>';
                        out += 'Perihal/Tujuan: ' + escHtml(b.perihal_tujuan || '-') + '<br>';
                        out += 'Tanggal Pengajuan: ' + escHtml(b.created_at) + '</div>';
                    }
                    if (!b.verification_only && b.verify_url) {
                        var qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=110x110&data=' + encodeURIComponent(b.verify_url);
                        out += '<img src="' + escHtml(qrUrl) + '" alt="QR" style="width:76px;height:76px;border-radius:8px;border:1px solid #D4E3D8;background:#fff;padding:4px;">';
                    }
                    out += '</div>';
                    if (!b.verification_only && b.catatan_admin) {
                        out += '<div style="font-size:12px;color:#78350F;margin-top:6px;">Catatan Admin: ' + escHtml(b.catatan_admin) + '</div>';
                    }
                    if (nums.length) out += renderNumbersList(nums);
                    out += '<div style="margin-top:10px;display:flex;gap:8px;flex-wrap:wrap;">';
                    out += '<button type="button" class="ppb-ns-print-btn" style="background:#ffffff;color:#0D3B22;border:1px solid #0D3B22;padding:6px 12px;border-radius:8px;font-size:12px;font-weight:700;cursor:pointer;">🖨️ Cetak Resi</button>';
                    var arsipUrl = !b.verification_only ? safeUrl(b.link_arsip_final) : '';
                    if (arsipUrl) {
                        out += '<a href="' + escHtml(arsipUrl) + '" target="_blank" rel="noopener noreferrer" style="background:#0D3B22;color:#F5B82E;padding:6px 12px;border-radius:8px;font-size:12px;font-weight:700;text-decoration:none;">📄 Unduh Surat Final &#8599;</a>';
                    }
                    if (!b.verification_only && (b.status === 'rejected' || b.status === 'revision') && b.tracking_code) {
                        out += '<button type="button" class="ppb-ns-resubmit-btn" data-tc="' + escHtml(b.tracking_code) + '" style="background:#FEF3C7;color:#92400E;border:1px solid #F5B82E;padding:6px 12px;border-radius:8px;font-size:12px;font-weight:700;cursor:pointer;">' + (b.status === 'revision' ? '✏️ Perbaiki &amp; Ajukan Ulang' : '🔄 Ajukan Ulang') + '</button>';
                    }
                    out += '</div></div>';
                });
                trackRes.innerHTML = out;
            }).catch(function(){
                trackRes.innerHTML = '<div style="color:#991B1B;font-size:13px;">Gagal menghubungi server.</div>';
            });
        }
        trackForm.addEventListener('submit', function(e){
            e.preventDefault();
            runTrackLookup(document.getElementById('ppb_ns_track_q').value.trim());
        });

        var urlParams = new URLSearchParams(window.location.search);
        var cekParam  = urlParams.get('cek');
        if (cekParam) {
            var trackTab = root.querySelector('.ppb-ns-tab-btn[data-tab="track"]');
            if (trackTab) trackTab.click();
            var qInput = document.getElementById('ppb_ns_track_q');
            if (qInput) qInput.value = cekParam;
            runTrackLookup(cekParam);
            root.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    })();
    </script>
    <?php
    return ob_get_clean();
}
}
add_shortcode('ppb_permintaan_nomor_surat', 'ppb_render_nomor_surat_widget');

/* ========================================================================== */
/* 6. ADMIN EXPORT EXCEL (.XLSX / .CSV) HANDLER                               */
/* ========================================================================== */

if (!function_exists('ppb_surat_build_admin_where')) {
function ppb_surat_build_admin_where($args = []) {
    global $wpdb;
    $where  = ['1=1'];
    $params = [];

    if (!empty($args['status']) && in_array($args['status'], ['pending', 'approved', 'rejected', 'frozen', 'reserved'], true)) {
        $where[]  = 'status = %s';
        $params[] = $args['status'];
    }
    if (!empty($args['tahun'])) {
        $where[]  = 'tahun = %d';
        $params[] = (int) $args['tahun'];
    }
    if (!empty($args['kode_hal'])) {
        $where[]  = 'kode_hal = %s';
        $params[] = strtoupper(sanitize_text_field($args['kode_hal']));
    }
    if (!empty($args['peran']) && in_array($args['peran'], ['mahasiswa', 'dosen', 'admin'], true)) {
        $where[]  = 'pemohon_peran = %s';
        $params[] = $args['peran'];
    }
    if (!empty($args['s'])) {
        $like = '%' . $wpdb->esc_like($args['s']) . '%';
        $where[]  = '(tracking_code LIKE %s OR nomor_surat LIKE %s OR pemohon_nama LIKE %s OR pemohon_identitas LIKE %s OR perihal_tujuan LIKE %s)';
        array_push($params, $like, $like, $like, $like, $like);
    }

    $sql = implode(' AND ', $where);
    return empty($params) ? $sql : $wpdb->prepare($sql, $params);
}
}

if (!function_exists('ppb_surat_handle_admin_export')) {
function ppb_surat_handle_admin_export() {
    if (!is_admin() || !isset($_GET['page']) || !in_array($_GET['page'], ['ppb-nomor-surat', 'ppb-master-mahasiswa'], true)) {
        return;
    }
    if (!empty($_GET['ppb_mhs_export'])) {
        if (!current_user_can('edit_posts')) {
            wp_die('Tidak memiliki izin export.');
        }
        check_admin_referer('ppb_mhs_export_nonce');
        ppb_surat_maybe_install_table();

        global $wpdb;
        $mhs_table = ppb_surat_mhs_table_name();
        $mode      = sanitize_key(wp_unslash($_GET['ppb_mhs_export']));
        $headers   = [
            'NIM', 'Nama Lengkap', 'Jenjang', 'Angkatan', 'Status',
            'Jenis Kelamin', 'Tempat Lahir', 'Tanggal Lahir', 'Agama', 'Email',
            'No HP', 'Alamat', 'Asal Sekolah', 'Jurusan Sekolah', 'Tahun Lulus Sekolah',
            'Jalur Penerimaan', 'Semester Awal', 'Batas Studi', 'Tanggal Lulus',
            'Nomor SK Kelulusan', 'Nomor Seri Ijazah',
        ];
        $rows_out  = [];

        if ($mode === 'template') {
            $rows_out[] = [
                '220404501001', 'Contoh Mahasiswa S1', 'S1', '2022', 'Aktif',
                'P', 'Makassar', '2004-05-12', 'Islam', 'contoh.mhs@gmail.com',
                '081234567890', 'Jl. Pendidikan No. 1', 'SMAN 1 Makassar', 'SMA/MA IPA', '2022',
                'SNMPTN', '20221', '20282', '', '', '',
            ];
            $rows_out[] = [
                '200404500001', 'Contoh Alumni S1', 'S1', '2020', 'Lulus',
                'L', 'Soppeng', '2002-07-12', 'Islam', 'alumni.bk@gmail.com',
                '085256423816', 'Jl. Merdeka No. 10', 'SMAN 2 Soppeng', 'SMA/MA IPS', '2020',
                'SBMPTN', '20201', '20262', '2025-01-09', '270/UN36.4/PP/2025', '001036862012025100014',
            ];
            $fname = 'Template-Import-Mahasiswa';
        } else {
            $m_rows = $wpdb->get_results("SELECT * FROM {$mhs_table} ORDER BY angkatan DESC, nim ASC", ARRAY_A);
            foreach ($m_rows as $mr) {
                $rows_out[] = [
                    (string) $mr['nim'],
                    (string) $mr['nama'],
                    strtoupper((string) $mr['jenjang']),
                    $mr['angkatan'] ? (int) $mr['angkatan'] : '',
                    ucfirst((string) $mr['status']),
                    (string) ($mr['jenis_kelamin'] ?? ''),
                    (string) ($mr['tempat_lahir'] ?? ''),
                    (string) ($mr['tgl_lahir'] ?? ''),
                    (string) ($mr['agama'] ?? ''),
                    (string) ($mr['email'] ?? ''),
                    (string) ($mr['no_hp'] ?? ''),
                    (string) ($mr['alamat'] ?? ''),
                    (string) ($mr['nama_sekolah'] ?? ''),
                    (string) ($mr['jurusan_sekolah'] ?? ''),
                    !empty($mr['tahun_lulus_sekolah']) ? (int) $mr['tahun_lulus_sekolah'] : '',
                    (string) ($mr['jalur_penerimaan'] ?? ''),
                    (string) ($mr['semester_awal'] ?? ''),
                    (string) ($mr['batas_studi'] ?? ''),
                    (string) ($mr['tgl_lulus'] ?? ''),
                    (string) ($mr['nomor_sk_kelulusan'] ?? ''),
                    (string) ($mr['nomor_seri_ijazah'] ?? ''),
                ];
            }
            $fname = 'Master-Data-Mahasiswa-' . current_time('Y-m-d');
        }

        if (function_exists('ppb_io_xlsx_build')) {
            $bytes = ppb_io_xlsx_build([
                ['name' => 'Data Mahasiswa', 'rows' => array_merge([$headers], $rows_out)],
            ]);
            nocache_headers();
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $fname . '.xlsx"');
            header('Content-Length: ' . strlen($bytes));
            echo $bytes;
            exit;
        }
        nocache_headers();
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $fname . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        $safe_csv = function($row) {
            if (!function_exists('ppb_neutralize_csv_cell')) return $row;
            return array_map('ppb_neutralize_csv_cell', $row);
        };
        fputcsv($out, $safe_csv($headers));
        foreach ($rows_out as $dr) {
            fputcsv($out, $safe_csv($dr));
        }
        fclose($out);
        exit;
    }

    if (empty($_GET['ppb_surat_export'])) {
        return;
    }
    if (!current_user_can('edit_posts')) {
        wp_die('Tidak memiliki izin export.');
    }
    check_admin_referer('ppb_surat_export_nonce');
    ppb_surat_maybe_install_table();

    global $wpdb;
    $table  = ppb_surat_table_name();
    $format = sanitize_key(wp_unslash($_GET['ppb_surat_export']));
    $where  = ppb_surat_build_admin_where([
        'status'   => isset($_GET['status']) ? sanitize_key(wp_unslash($_GET['status'])) : '',
        'tahun'    => isset($_GET['tahun']) ? (int) $_GET['tahun'] : 0,
        'kode_hal' => isset($_GET['kode_hal']) ? sanitize_text_field(wp_unslash($_GET['kode_hal'])) : '',
        'peran'    => isset($_GET['peran']) ? sanitize_key(wp_unslash($_GET['peran'])) : '',
        's'        => isset($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '',
    ]);

    $rows = $wpdb->get_results("SELECT * FROM {$table} WHERE {$where} ORDER BY tahun DESC, COALESCE(nomor_urut, 9999999) ASC, id DESC", ARRAY_A);

    $headers = [
        'No', 'Nomor Surat', 'Nomor Urut', 'Tahun', 'Kode Hal', 'Jenis Surat',
        'Status', 'Peran', 'Nama Pemohon', 'NIM / NIP', 'Email', 'WhatsApp',
        'Unit / Jenjang', 'Perihal / Tujuan', 'Link Berkas', 'Link Arsip Final',
        'Kode Tracking', 'Batch', 'Tanggal Pengajuan', 'Catatan Admin',
    ];

    $data_rows = [];
    foreach ($rows as $idx => $r) {
        $data_rows[] = [
            $idx + 1,
            (string) ($r['nomor_surat'] ?: '-'),
            $r['nomor_urut'] !== null ? (int) $r['nomor_urut'] : '-',
            (int) $r['tahun'],
            (string) $r['kode_hal'],
            (string) $r['jenis_surat_nama'],
            strtoupper((string) $r['status']),
            strtoupper((string) $r['pemohon_peran']),
            (string) $r['pemohon_nama'],
            (string) $r['pemohon_identitas'],
            (string) $r['pemohon_email'],
            (string) $r['pemohon_wa'],
            strtoupper((string) $r['unit_jenjang']),
            (string) $r['perihal_tujuan'],
            (string) ($r['link_berkas'] ?: ''),
            (string) ($r['link_arsip_final'] ?: ''),
            (string) $r['tracking_code'],
            ((int) $r['batch_index']) . '/' . ((int) $r['batch_total']),
            (string) $r['created_at'],
            (string) ($r['catatan_admin'] ?: ''),
        ];
    }

    $fname_base = 'Buku-Registrasi-Nomor-Surat-' . current_time('Y-m-d');

    if ($format === 'xlsx' && function_exists('ppb_io_xlsx_build')) {
        $bytes = ppb_io_xlsx_build([
            [
                'name' => 'Registrasi Surat',
                'rows' => array_merge([$headers], $data_rows),
            ],
        ]);
        nocache_headers();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $fname_base . '.xlsx"');
        header('Content-Length: ' . strlen($bytes));
        echo $bytes;
        exit;
    }

    // Fallback CSV (UTF-8 BOM agar rapi dibuka Excel)
    nocache_headers();
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $fname_base . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    $safe_csv = function($row) {
        if (!function_exists('ppb_neutralize_csv_cell')) return $row;
        return array_map('ppb_neutralize_csv_cell', $row);
    };
    fputcsv($out, $safe_csv($headers));
    foreach ($data_rows as $dr) {
        fputcsv($out, $safe_csv($dr));
    }
    fclose($out);
    exit;
}
}
add_action('admin_init', 'ppb_surat_handle_admin_export');

/* ========================================================================== */
/* 7. WP ADMIN PAGE: ANTREAN, MASTER JENIS & PENGATURAN                       */
/* ========================================================================== */

if (!function_exists('ppb_render_nomor_surat_admin_page')) {
function ppb_render_nomor_surat_admin_page() {
    if (!current_user_can('edit_posts')) {
        wp_die('Anda tidak memiliki izin mengakses halaman ini.');
    }
    ppb_surat_maybe_install_table();

    global $wpdb;
    $table    = ppb_surat_table_name();
    $settings = ppb_surat_get_settings();
    $tab      = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : 'registrasi';
    if (!in_array($tab, ['registrasi', 'mahasiswa', 'jenis', 'pengaturan'], true)) {
        $tab = 'registrasi';
    }

    $notice = '';
    $notice_type = 'success';

    // Handle POST actions
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ppb_surat_admin_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['ppb_surat_admin_nonce'])), 'ppb_surat_admin_action')) {
        $act = isset($_POST['ppb_surat_action']) ? sanitize_key(wp_unslash($_POST['ppb_surat_action'])) : '';
        $now = current_time('mysql');
        $uid = get_current_user_id();

        if ($act === 'approve_batch') {
            $tc      = isset($_POST['tracking_code']) ? sanitize_text_field(wp_unslash($_POST['tracking_code'])) : '';
            $catatan = isset($_POST['catatan_admin']) ? sanitize_textarea_field(wp_unslash($_POST['catatan_admin'])) : '';
            $manual  = isset($_POST['manual_start_seq']) ? (int) $_POST['manual_start_seq'] : 0;

            $pending_rows = $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM {$table} WHERE tracking_code = %s AND status = 'pending' ORDER BY batch_index ASC, id ASC",
                $tc
            ), ARRAY_A);

            if (!empty($pending_rows)) {
                $year     = (int) $pending_rows[0]['tahun'];
                $kode_hal = (string) $pending_rows[0]['kode_hal'];
                $count    = count($pending_rows);

                $lock_res = ppb_surat_with_year_lock($year, function () use ($wpdb, $table, $pending_rows, $year, $kode_hal, $count, $manual, $settings, $catatan, $uid, $now) {
                    if ($manual > 0) {
                        $alloc = [];
                        for ($i = 0; $i < $count; $i++) {
                            $seq = $manual + $i;
                            $fmt = ppb_surat_format_number($seq, $kode_hal, $year, $settings);
                            if (ppb_surat_number_exists($year, $seq, $fmt)) {
                                return new WP_Error('duplicate_manual', sprintf('Nomor urut %d (%s) sudah pernah diterbitkan! Gunakan nomor lain atau kosongkan untuk otomatis.', $seq, $fmt));
                            }
                            $alloc[] = [
                                'nomor_urut'  => $seq,
                                'nomor_surat' => $fmt,
                            ];
                        }
                        $cur_opt = (int) get_option('ppb_surat_counter_' . $year, 0);
                        if ($manual + $count - 1 > $cur_opt) {
                            update_option('ppb_surat_counter_' . $year, $manual + $count - 1, false);
                        }
                    } else {
                        $alloc = ppb_surat_allocate_numbers_locked($year, $count, $kode_hal);
                        if (is_wp_error($alloc)) {
                            return $alloc;
                        }
                    }

                    foreach ($pending_rows as $idx => $pr) {
                        $updated = $wpdb->update($table, [
                            'status'        => 'approved',
                            'nomor_urut'    => $alloc[$idx]['nomor_urut'],
                            'nomor_surat'   => $alloc[$idx]['nomor_surat'],
                            'catatan_admin' => $catatan,
                            'audit_log'     => ppb_surat_append_audit($pr['audit_log'] ?? '', 'Disetujui & terbit ' . $alloc[$idx]['nomor_surat']),
                            'processed_by'  => $uid,
                            'updated_at'    => $now,
                        ], ['id' => (int) $pr['id'], 'status' => 'pending']);

                        if ($updated === false) {
                            return new WP_Error('update_conflict', 'Terjadi konflik nomor surat saat menyimpan. Silakan coba lagi.');
                        }
                    }
                    return true;
                });

                if (is_wp_error($lock_res)) {
                    $notice = $lock_res->get_error_message();
                    $notice_type = 'error';
                } else {
                    $notice = sprintf('Berhasil menyetujui %d nomor surat untuk %s.', $count, $tc);
                }
            }
        } elseif ($act === 'reject_batch') {
            $tc      = isset($_POST['tracking_code']) ? sanitize_text_field(wp_unslash($_POST['tracking_code'])) : '';
            $catatan = isset($_POST['catatan_admin']) ? sanitize_textarea_field(wp_unslash($_POST['catatan_admin'])) : '';
            $wpdb->update($table, [
                'status'        => 'rejected',
                'catatan_admin' => $catatan,
                'processed_by'  => $uid,
                'updated_at'    => $now,
            ], ['tracking_code' => $tc, 'status' => 'pending']);
            $notice = sprintf('Pengajuan %s ditandai ditolak.', $tc);
        } elseif ($act === 'revision_batch') {
            $tc      = isset($_POST['tracking_code']) ? sanitize_text_field(wp_unslash($_POST['tracking_code'])) : '';
            $catatan = isset($_POST['catatan_admin']) ? sanitize_textarea_field(wp_unslash($_POST['catatan_admin'])) : '';
            if ($catatan === '') {
                $notice = 'Harap isi catatan revisi agar pemohon mengetahui bagian yang perlu diperbaiki.';
                $notice_type = 'error';
            } else {
                $wpdb->update($table, [
                    'status'        => 'revision',
                    'catatan_admin' => $catatan,
                    'processed_by'  => $uid,
                    'updated_at'    => $now,
                ], ['tracking_code' => $tc, 'status' => 'pending']);
                $notice = sprintf('Pengajuan %s dikembalikan untuk revisi.', $tc);
            }
        } elseif ($act === 'freeze_row') {
            $row_id = isset($_POST['row_id']) ? (int) $_POST['row_id'] : 0;
            if ($row_id > 0) {
                $cur_log = (string) $wpdb->get_var($wpdb->prepare("SELECT audit_log FROM {$table} WHERE id = %d", $row_id));
                $wpdb->update($table, [
                    'status'       => 'frozen',
                    'audit_log'    => ppb_surat_append_audit($cur_log, 'Dibekukan (Freeze)'),
                    'processed_by' => $uid,
                    'updated_at'   => $now,
                ], ['id' => $row_id]);
                $notice = 'Nomor surat berhasil dibekukan (Freeze).';
            }
        } elseif ($act === 'unfreeze_row') {
            $row_id = isset($_POST['row_id']) ? (int) $_POST['row_id'] : 0;
            if ($row_id > 0) {
                $row_obj = $wpdb->get_row($wpdb->prepare("SELECT nomor_surat, audit_log FROM {$table} WHERE id = %d", $row_id), ARRAY_A);
                $restore_status = (!empty($row_obj['nomor_surat'])) ? 'approved' : 'pending';
                $wpdb->update($table, [
                    'status'       => $restore_status,
                    'audit_log'    => ppb_surat_append_audit($row_obj['audit_log'] ?? '', 'Diaktifkan kembali (' . $restore_status . ')'),
                    'processed_by' => $uid,
                    'updated_at'   => $now,
                ], ['id' => $row_id]);
                $notice = 'Status nomor surat berhasil diaktifkan kembali.';
            }
        } elseif ($act === 'assign_reserved_row') {
            $row_id  = isset($_POST['row_id']) ? (int) $_POST['row_id'] : 0;
            $a_nama  = isset($_POST['a_nama']) ? sanitize_text_field(wp_unslash($_POST['a_nama'])) : '';
            $a_id    = isset($_POST['a_identitas']) ? sanitize_text_field(wp_unslash($_POST['a_identitas'])) : '';
            $a_hal   = isset($_POST['a_perihal']) ? sanitize_text_field(wp_unslash($_POST['a_perihal'])) : '';
            $a_email = isset($_POST['a_email']) ? sanitize_email(wp_unslash($_POST['a_email'])) : '';
            $a_wa    = isset($_POST['a_wa']) ? sanitize_text_field(wp_unslash($_POST['a_wa'])) : '';
            if ($row_id > 0 && $a_nama !== '') {
                $cur_log = (string) $wpdb->get_var($wpdb->prepare("SELECT audit_log FROM {$table} WHERE id = %d", $row_id));
                $wpdb->update($table, [
                    'pemohon_nama'      => $a_nama,
                    'pemohon_identitas' => $a_id ?: 'UMUM',
                    'pemohon_email'     => $a_email,
                    'pemohon_wa'        => $a_wa,
                    'perihal_tujuan'    => $a_hal ?: 'Surat Resmi',
                    'status'            => 'approved',
                    'audit_log'         => ppb_surat_append_audit($cur_log, 'Di-assign ke ' . $a_nama . ' (' . $a_id . ') & diterbitkan'),
                    'processed_by'      => $uid,
                    'updated_at'        => $now,
                ], ['id' => $row_id]);
                $notice = 'Nomor reservasi berhasil di-assign ke pemohon dan diaktifkan.';
            }
        } elseif ($act === 'save_arsip_row') {
            $row_id = isset($_POST['row_id']) ? (int) $_POST['row_id'] : 0;
            $arsip  = isset($_POST['link_arsip_final']) ? esc_url_raw(trim((string) wp_unslash($_POST['link_arsip_final']))) : '';
            if ($row_id > 0) {
                $cur_log = (string) $wpdb->get_var($wpdb->prepare("SELECT audit_log FROM {$table} WHERE id = %d", $row_id));
                $wpdb->update($table, [
                    'link_arsip_final' => $arsip,
                    'audit_log'        => ppb_surat_append_audit($cur_log, $arsip !== '' ? 'Arsip PDF final ditautkan' : 'Tautan arsip PDF dihapus'),
                    'processed_by'     => $uid,
                    'updated_at'       => $now,
                ], ['id' => $row_id]);
                $notice = 'Tautan arsip surat final berhasil disimpan.';
            }
        } elseif ($act === 'delete_row') {
            $row_id = isset($_POST['row_id']) ? (int) $_POST['row_id'] : 0;
            if ($row_id > 0) {
                $row_year = (int) $wpdb->get_var($wpdb->prepare("SELECT tahun FROM {$table} WHERE id = %d", $row_id));
                $wpdb->delete($table, ['id' => $row_id]);
                if ($row_year > 0) {
                    update_option('ppb_surat_counter_' . $row_year, ppb_surat_get_current_last_seq($row_year), false);
                }
                $notice = 'Data pengajuan nomor surat berhasil dihapus.';
            }
        } elseif ($act === 'delete_batch') {
            $tc = isset($_POST['tracking_code']) ? sanitize_text_field(wp_unslash($_POST['tracking_code'])) : '';
            if ($tc !== '') {
                $batch_years = $wpdb->get_col($wpdb->prepare("SELECT DISTINCT tahun FROM {$table} WHERE tracking_code = %s", $tc));
                $deleted_cnt = (int) $wpdb->delete($table, ['tracking_code' => $tc]);
                if (!empty($batch_years)) {
                    foreach ($batch_years as $by) {
                        $by = (int) $by;
                        if ($by > 0) {
                            update_option('ppb_surat_counter_' . $by, ppb_surat_get_current_last_seq($by), false);
                        }
                    }
                }
                $notice = sprintf('Berhasil menghapus seluruh batch %s (%d baris).', $tc, $deleted_cnt);
            }
        } elseif ($act === 'reserve_numbers') {
            $r_jenis_id = isset($_POST['r_jenis_id']) ? sanitize_key(wp_unslash($_POST['r_jenis_id'])) : '';
            $r_jumlah   = isset($_POST['r_jumlah']) ? max(1, min(100, (int) $_POST['r_jumlah'])) : 1;
            $r_start    = isset($_POST['r_start_seq']) ? (int) $_POST['r_start_seq'] : 0;
            $r_perihal  = isset($_POST['r_perihal']) ? sanitize_text_field(wp_unslash($_POST['r_perihal'])) : '';
            $r_status   = (isset($_POST['r_status']) && $_POST['r_status'] === 'approved') ? 'approved' : 'reserved';
            $r_tahun    = (int) current_time('Y');

            $jenis = ppb_surat_find_jenis($r_jenis_id, false);
            if (!$jenis) {
                $notice = 'Jenis surat untuk reservasi tidak ditemukan.';
                $notice_type = 'error';
            } else {
                $kode_hal = strtoupper((string) ($jenis['kode_hal'] ?: 'PP'));
                $tc       = 'RSV-' . $r_tahun . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
                $cur_user = wp_get_current_user();
                $adm_name = ($cur_user && !empty($cur_user->display_name)) ? $cur_user->display_name : 'Admin / TU';
                $perihal  = $r_perihal !== '' ? $r_perihal : 'Nomor direservasi oleh Admin/TU';

                $lock_res = ppb_surat_with_year_lock($r_tahun, function () use ($wpdb, $table, $r_tahun, $r_jumlah, $r_start, $kode_hal, $settings, $tc, $jenis, $adm_name, $perihal, $r_status, $uid, $now) {
                    if ($r_start > 0) {
                        $alloc = [];
                        for ($i = 0; $i < $r_jumlah; $i++) {
                            $seq = $r_start + $i;
                            $fmt = ppb_surat_format_number($seq, $kode_hal, $r_tahun, $settings);
                            if (ppb_surat_number_exists($r_tahun, $seq, $fmt)) {
                                return new WP_Error('rsv_conflict', sprintf('Nomor urut %d (%s) sudah terpakai/direservasi! Pilih nomor awal lain atau kosongkan untuk otomatis.', $seq, $fmt));
                            }
                            $alloc[] = ['nomor_urut' => $seq, 'nomor_surat' => $fmt];
                        }
                        $cur_opt = (int) get_option('ppb_surat_counter_' . $r_tahun, 0);
                        if ($r_start + $r_jumlah - 1 > $cur_opt) {
                            update_option('ppb_surat_counter_' . $r_tahun, $r_start + $r_jumlah - 1, false);
                        }
                    } else {
                        $alloc = ppb_surat_allocate_numbers_locked($r_tahun, $r_jumlah, $kode_hal);
                        if (is_wp_error($alloc)) {
                            return $alloc;
                        }
                    }

                    foreach ($alloc as $idx => $al) {
                        $ins = $wpdb->insert($table, [
                            'tracking_code'     => $tc,
                            'batch_index'       => $idx + 1,
                            'batch_total'       => $r_jumlah,
                            'jenis_surat_id'    => $jenis['id'],
                            'jenis_surat_nama'  => $jenis['nama'],
                            'kode_hal'          => $kode_hal,
                            'mode_penerbitan'   => 'reservasi',
                            'pemohon_peran'     => 'admin',
                            'pemohon_nama'      => $adm_name,
                            'pemohon_identitas' => 'RESERVASI',
                            'pemohon_email'     => '',
                            'pemohon_wa'        => '',
                            'unit_jenjang'      => 'jurusan',
                            'perihal_tujuan'    => $perihal,
                            'link_berkas'       => '',
                            'status'            => $r_status,
                            'nomor_urut'        => $al['nomor_urut'],
                            'tahun'             => $r_tahun,
                            'nomor_surat'       => $al['nomor_surat'],
                            'catatan_admin'     => 'Reservasi Admin',
                            'processed_by'      => $uid,
                            'created_at'        => $now,
                            'updated_at'        => $now,
                        ]);
                        if ($ins === false) {
                            $wpdb->delete($table, ['tracking_code' => $tc]);
                            return new WP_Error('rsv_insert_err', 'Gagal menyimpan reservasi karena konflik nomor.');
                        }
                    }
                    return $alloc;
                });

                if (is_wp_error($lock_res)) {
                    $notice = $lock_res->get_error_message();
                    $notice_type = 'error';
                } else {
                    $first_num = $lock_res[0]['nomor_surat'];
                    $last_num  = $lock_res[count($lock_res) - 1]['nomor_surat'];
                    $range_str = (count($lock_res) > 1) ? "{$first_num} s.d. {$last_num}" : $first_num;
                    $notice = sprintf('Berhasil mereservasi %d nomor surat (%s) dengan kode %s.', $r_jumlah, $range_str, $tc);
                }
            }
        } elseif ($act === 'save_jenis') {
            $tab = 'jenis';
            $ids    = $_POST['j_id'] ?? [];
            $names  = $_POST['j_nama'] ?? [];
            $hals   = $_POST['j_hal'] ?? [];
            $modes  = $_POST['j_mode'] ?? [];
            $berkas = $_POST['j_berkas'] ?? [];
            $descs  = $_POST['j_desc'] ?? [];
            $acts   = $_POST['j_active'] ?? [];

            $new_list = [];
            if (is_array($names)) {
                foreach ($names as $k => $raw_name) {
                    $nm = trim(sanitize_text_field(wp_unslash($raw_name)));
                    if ($nm === '') continue;
                    $jid = isset($ids[$k]) && trim($ids[$k]) !== '' ? sanitize_key(wp_unslash($ids[$k])) : sanitize_title($nm);
                    $new_list[] = [
                        'id'          => str_replace('-', '_', $jid),
                        'nama'        => $nm,
                        'kode_hal'    => strtoupper(sanitize_text_field(wp_unslash($hals[$k] ?? 'PP'))) ?: 'PP',
                        'mode'        => (isset($modes[$k]) && $modes[$k] === 'auto') ? 'auto' : 'approval',
                        'berkas_mode' => in_array($berkas[$k] ?? 'optional', ['required', 'optional', 'hidden'], true) ? $berkas[$k] : 'optional',
                        'deskripsi'   => sanitize_text_field(wp_unslash($descs[$k] ?? '')),
                        'active'      => isset($acts[$k]) ? 1 : 0,
                    ];
                }
            }
            if (!empty($new_list)) {
                update_option('ppb_surat_jenis_list', $new_list, false);
                $notice = 'Daftar Master Jenis Surat berhasil disimpan.';
            }
        } elseif ($act === 'save_mhs_single') {
            $tab       = 'mahasiswa';
            $mhs_table = ppb_surat_mhs_table_name();
            $m_nim     = ppb_surat_normalize_id(isset($_POST['m_nim']) ? wp_unslash($_POST['m_nim']) : '');
            $m_nama    = isset($_POST['m_nama']) ? sanitize_text_field(wp_unslash($_POST['m_nama'])) : '';
            $m_jenjang = isset($_POST['m_jenjang']) ? sanitize_key(wp_unslash($_POST['m_jenjang'])) : 's1';
            $m_angk    = isset($_POST['m_angkatan']) && $_POST['m_angkatan'] !== '' ? (int) $_POST['m_angkatan'] : null;
            $m_status  = isset($_POST['m_status']) ? sanitize_key(wp_unslash($_POST['m_status'])) : 'aktif';
            if (!in_array($m_jenjang, ['s1', 's2', 's3'], true)) $m_jenjang = 's1';
            if (!in_array($m_status, ['aktif', 'cuti', 'lulus', 'nonaktif'], true)) $m_status = 'aktif';

            if ($m_nim === '' || $m_nama === '') {
                $notice = 'NIM dan Nama Lengkap mahasiswa wajib diisi.';
                $notice_type = 'error';
            } else {
                $wpdb->replace($mhs_table, [
                    'nim'        => $m_nim,
                    'nama'       => $m_nama,
                    'jenjang'    => $m_jenjang,
                    'angkatan'   => $m_angk,
                    'status'     => $m_status,
                    'updated_at' => $now,
                ]);
                $notice = sprintf('Data mahasiswa %s (%s) berhasil disimpan.', $m_nama, $m_nim);
            }
        } elseif ($act === 'delete_mhs_row') {
            $tab       = 'mahasiswa';
            $mhs_table = ppb_surat_mhs_table_name();
            $m_id      = isset($_POST['m_id']) ? (int) $_POST['m_id'] : 0;
            if ($m_id > 0) {
                $wpdb->delete($mhs_table, ['id' => $m_id]);
                $notice = 'Data mahasiswa berhasil dihapus.';
            }
        } elseif ($act === 'import_mhs_excel') {
            $tab       = 'mahasiswa';
            $mhs_table = ppb_surat_mhs_table_name();
            if (empty($_FILES['mhs_excel_file']['tmp_name'])) {
                $notice = 'Pilih file Excel (.xlsx) atau CSV terlebih dahulu.';
                $notice_type = 'error';
            } else {
                $fname = strtolower((string) ($_FILES['mhs_excel_file']['name'] ?? ''));
                $bytes = (string) file_get_contents($_FILES['mhs_excel_file']['tmp_name']);
                $parsed_rows = [];

                if (substr($fname, -5) === '.xlsx' && function_exists('ppb_io_xlsx_parse')) {
                    $parsed = ppb_io_xlsx_parse($bytes);
                    if (!empty($parsed) && is_array($parsed) && !is_wp_error($parsed)) {
                        $sheets = isset($parsed['sheets']) && is_array($parsed['sheets']) ? $parsed['sheets'] : $parsed;
                        $first_sheet = reset($sheets);
                        if (is_array($first_sheet) && isset($first_sheet['rows'])) {
                            $parsed_rows = $first_sheet['rows'];
                        } elseif (is_array($first_sheet)) {
                            $parsed_rows = $first_sheet;
                        }
                    }
                } else {
                    $fp = fopen($_FILES['mhs_excel_file']['tmp_name'], 'r');
                    if ($fp) {
                        while (($r = fgetcsv($fp)) !== false) {
                            $parsed_rows[] = $r;
                        }
                        fclose($fp);
                    }
                }

                $imp_res = ppb_surat_import_mhs_rows($parsed_rows, $mhs_table, $now);
                $cnt_ok  = is_array($imp_res) ? (int) ($imp_res['total'] ?? 0) : (int) $imp_res;

                if ($cnt_ok > 0) {
                    $cnt_ins = is_array($imp_res) ? (int) ($imp_res['inserted'] ?? 0) : $cnt_ok;
                    $cnt_upd = is_array($imp_res) ? (int) ($imp_res['updated'] ?? 0) : 0;
                    $notice = sprintf('Impor selesai: %d mahasiswa baru ditambahkan, %d data mahasiswa (NIM sama) diperbarui.', $cnt_ins, $cnt_upd);
                } else {
                    $notice = 'Tidak ada baris mahasiswa yang valid ditemukan di file. Pastikan minimal terdapat kolom NIM dan Nama Lengkap.';
                    $notice_type = 'error';
                }
            }
        } elseif ($act === 'save_settings') {
            $tab = 'pengaturan';
            $cur_year = (int) current_time('Y');
            $new_set = [
                'prefix'                 => sanitize_text_field(wp_unslash($_POST['prefix'] ?? 'B')) ?: 'B',
                'kode_unit'              => sanitize_text_field(wp_unslash($_POST['kode_unit'] ?? 'UN36.1')) ?: 'UN36.1',
                'pad_digits'             => max(1, min(6, (int) ($_POST['pad_digits'] ?? 3))),
                'max_batch_dosen'        => max(2, min(200, (int) ($_POST['max_batch_dosen'] ?? 50))),
                'validate_dosen_nip'     => isset($_POST['validate_dosen_nip']) ? 1 : 0,
                'require_otp_dosen'      => isset($_POST['require_otp_dosen']) ? 1 : 0,
                'require_otp_mahasiswa'  => isset($_POST['require_otp_mahasiswa']) ? 1 : 0,
                'require_registered_nim' => isset($_POST['require_registered_nim']) ? 1 : 0,
                'require_active_student' => isset($_POST['require_active_student']) ? 1 : 0,
                'mhs_quota_limit'        => max(0, min(50, (int) ($_POST['mhs_quota_limit'] ?? 1))),
                'mhs_quota_days'         => max(1, min(365, (int) ($_POST['mhs_quota_days'] ?? 30))),
                'offsets'                => $settings['offsets'],
            ];
            $offset_val = isset($_POST['offset_current_year']) ? max(0, (int) $_POST['offset_current_year']) : 0;
            $new_set['offsets'][(string) $cur_year] = $offset_val;
            update_option('ppb_surat_settings', $new_set, false);
            $settings = ppb_surat_get_settings();
            $notice = 'Pengaturan penomoran & validasi mahasiswa berhasil disimpan.';
        }
    }

    $cur_year = (int) current_time('Y');
    $stats_pending  = ppb_surat_get_pending_count();
    $stats_approved = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table} WHERE status = 'approved' AND tahun = %d", $cur_year));
    $last_seq       = ppb_surat_get_current_last_seq($cur_year);
    ?>
    <div class="wrap ppb-sc-wrap">
        <div class="ppb-sc-page-header">
            <div>
                <span class="ppb-sc-page-kicker">Administrasi Persuratan Prodi BK</span>
                <h1 class="ppb-sc-page-title">📨 Permintaan &amp; Buku Registrasi Nomor Surat</h1>
                <p class="ppb-sc-page-desc">Kelola antrean persetujuan nomor surat mahasiswa &amp; dosen, reservasi nomor admin, master jenis surat, dan penomoran otomatis.</p>
            </div>
            <div class="ppb-sc-page-actions">
                <a href="<?php echo esc_url(admin_url('admin.php?page=ppb-master-mahasiswa')); ?>" class="ppb-sc-btn ppb-sc-btn-gold">🎓 Master Mahasiswa (NIM) &rarr;</a>
            </div>
        </div>

        <?php if ($notice !== '') : ?>
            <div class="notice notice-<?php echo $notice_type === 'error' ? 'error' : 'success'; ?> is-dismissible">
                <p><?php echo esc_html($notice); ?></p>
            </div>
        <?php endif; ?>

        <!-- Ringkasan Statistik -->
        <?php
        $next_seq     = ppb_surat_get_next_available_seq($cur_year);
        $next_preview = ppb_surat_format_number($next_seq, 'XX', $cur_year, $settings);
        ?>
        <div class="ppb-sc-kpi-grid">
            <div class="ppb-sc-kpi-card">
                <div class="ppb-sc-kpi-label">Antrean Menunggu Approval</div>
                <div class="ppb-sc-kpi-value" style="color:var(--shadcn-warning);"><?php echo (int) $stats_pending; ?></div>
                <div class="ppb-sc-kpi-sub">Pengajuan perlu tindak lanjut</div>
            </div>
            <div class="ppb-sc-kpi-card">
                <div class="ppb-sc-kpi-label">Nomor Terbit Tahun <?php echo $cur_year; ?></div>
                <div class="ppb-sc-kpi-value" style="color:var(--shadcn-success);"><?php echo (int) $stats_approved; ?></div>
                <div class="ppb-sc-kpi-sub">Surat disetujui / terbit</div>
            </div>
            <div class="ppb-sc-kpi-card is-primary">
                <div class="ppb-sc-kpi-label">Nomor Urut Terakhir &amp; Berikutnya</div>
                <div class="ppb-sc-kpi-value ppb-sc-mono"><?php echo esc_html(str_pad((string) $last_seq, (int) $settings['pad_digits'], '0', STR_PAD_LEFT)); ?></div>
                <div class="ppb-sc-kpi-sub ppb-sc-mono">Berikutnya: <?php echo esc_html($next_preview); ?></div>
            </div>
        </div>

        <?php
        $rekap_hal = $wpdb->get_results($wpdb->prepare(
            "SELECT kode_hal, COUNT(*) AS total, SUM(CASE WHEN status='approved' THEN 1 ELSE 0 END) AS terbit, SUM(CASE WHEN status='pending' THEN 1 ELSE 0 END) AS pending, SUM(CASE WHEN status='reserved' THEN 1 ELSE 0 END) AS reservasi, SUM(CASE WHEN status='frozen' THEN 1 ELSE 0 END) AS frozen FROM {$table} WHERE tahun = %d GROUP BY kode_hal ORDER BY total DESC",
            $cur_year
        ), ARRAY_A);
        $rekap_bln = $wpdb->get_results($wpdb->prepare(
            "SELECT MONTH(created_at) AS bln, COUNT(*) AS total FROM {$table} WHERE tahun = %d GROUP BY MONTH(created_at) ORDER BY bln ASC",
            $cur_year
        ), ARRAY_A);
        if (!empty($rekap_hal)) : ?>
        <details class="ppb-sc-sub-accordion" style="margin-bottom:16px;">
            <summary>📊 Rekap Statistik Surat Tahun <?php echo $cur_year; ?> (per Kode Hal &amp; Bulan)</summary>
            <div class="ppb-sc-sub-accordion-body">
                <div class="ppb-sc-grid-2">
                    <div class="ppb-sc-table-wrap">
                        <table class="widefat striped" style="border:none;">
                            <thead><tr><th>Kode Hal</th><th>Total</th><th>Terbit</th><th>Pending</th><th>Reservasi</th><th>Freeze</th></tr></thead>
                            <tbody>
                            <?php foreach ($rekap_hal as $rh) : ?>
                                <tr>
                                    <td><strong class="ppb-sc-mono"><?php echo esc_html($rh['kode_hal']); ?></strong></td>
                                    <td><?php echo (int) $rh['total']; ?></td>
                                    <td><?php echo (int) $rh['terbit']; ?></td>
                                    <td><?php echo (int) $rh['pending']; ?></td>
                                    <td><?php echo (int) $rh['reservasi']; ?></td>
                                    <td><?php echo (int) $rh['frozen']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="ppb-sc-table-wrap">
                        <table class="widefat striped" style="border:none;">
                            <thead><tr><th>Bulan (<?php echo $cur_year; ?>)</th><th>Jumlah Pengajuan/Nomor</th></tr></thead>
                            <tbody>
                            <?php
                            $bulan_names = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
                            foreach ($rekap_bln as $rb) : ?>
                                <tr>
                                    <td><?php echo esc_html($bulan_names[(int)$rb['bln']] ?? $rb['bln']); ?></td>
                                    <td><strong><?php echo (int) $rb['total']; ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </details>
        <?php endif; ?>

        <nav class="ppb-sc-tabs-list" role="tablist" style="margin-bottom:20px;">
            <a href="<?php echo esc_url(admin_url('admin.php?page=ppb-nomor-surat&tab=registrasi')); ?>" class="ppb-sc-tab-trigger<?php echo $tab === 'registrasi' ? ' is-active' : ''; ?>" aria-selected="<?php echo $tab === 'registrasi' ? 'true' : 'false'; ?>">📋 Antrean &amp; Buku Registrasi</a>
            <a href="<?php echo esc_url(admin_url('admin.php?page=ppb-nomor-surat&tab=jenis')); ?>" class="ppb-sc-tab-trigger<?php echo $tab === 'jenis' ? ' is-active' : ''; ?>" aria-selected="<?php echo $tab === 'jenis' ? 'true' : 'false'; ?>">🗂️ Master Jenis Surat</a>
            <a href="<?php echo esc_url(admin_url('admin.php?page=ppb-nomor-surat&tab=pengaturan')); ?>" class="ppb-sc-tab-trigger<?php echo $tab === 'pengaturan' ? ' is-active' : ''; ?>" aria-selected="<?php echo $tab === 'pengaturan' ? 'true' : 'false'; ?>">⚙️ Pengaturan Penomoran</a>
        </nav>

        <?php if ($tab === 'registrasi') :
            $f_status = isset($_GET['status']) ? sanitize_key(wp_unslash($_GET['status'])) : '';
            $f_tahun  = isset($_GET['tahun']) ? (int) $_GET['tahun'] : 0;
            $f_hal    = isset($_GET['kode_hal']) ? sanitize_text_field(wp_unslash($_GET['kode_hal'])) : '';
            $f_peran  = isset($_GET['peran']) ? sanitize_key(wp_unslash($_GET['peran'])) : '';
            $f_search = isset($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '';

            $where = ppb_surat_build_admin_where([
                'status'   => $f_status,
                'tahun'    => $f_tahun,
                'kode_hal' => $f_hal,
                'peran'    => $f_peran,
                's'        => $f_search,
            ]);
            $rows = $wpdb->get_results("SELECT * FROM {$table} WHERE {$where} ORDER BY CASE WHEN status='pending' THEN 0 ELSE 1 END, id DESC LIMIT 300", ARRAY_A);

            $export_base = wp_nonce_url(add_query_arg([
                'page'     => 'ppb-nomor-surat',
                'status'   => $f_status,
                'tahun'    => $f_tahun ?: '',
                'kode_hal' => $f_hal,
                'peran'    => $f_peran,
                's'        => $f_search,
            ], admin_url('admin.php')), 'ppb_surat_export_nonce');
        ?>
            <!-- Reservasi Nomor oleh Admin -->
            <details class="ppb-sc-sub-accordion" style="margin-bottom:14px;">
                <summary>📌 Reservasi / Booking Nomor Surat oleh Admin</summary>
                <div class="ppb-sc-sub-accordion-body">
                    <form method="post" style="display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end;">
                        <?php wp_nonce_field('ppb_surat_admin_action', 'ppb_surat_admin_nonce'); ?>
                        <input type="hidden" name="ppb_surat_action" value="reserve_numbers">
                        <div class="ppb-sc-field" style="min-width:210px;flex:1;">
                            <label class="ppb-sc-field-label">Jenis Surat</label>
                            <select name="r_jenis_id" class="ppb-sc-select">
                                <?php foreach (ppb_surat_get_jenis_list(false) as $rj) : ?>
                                    <option value="<?php echo esc_attr($rj['id']); ?>">[<?php echo esc_html($rj['kode_hal']); ?>] <?php echo esc_html($rj['nama']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="ppb-sc-field" style="width:95px;">
                            <label class="ppb-sc-field-label">Jumlah</label>
                            <input type="number" name="r_jumlah" min="1" max="100" value="1" class="ppb-sc-input">
                        </div>
                        <div class="ppb-sc-field" style="width:155px;">
                            <label class="ppb-sc-field-label">No. Urut Awal</label>
                            <input type="number" name="r_start_seq" min="1" placeholder="Otomatis" class="ppb-sc-input">
                        </div>
                        <div class="ppb-sc-field" style="min-width:210px;flex:1;">
                            <label class="ppb-sc-field-label">Keterangan / Peruntukan</label>
                            <input type="text" name="r_perihal" placeholder="Mis. Disimpan untuk SK / Surat Tugas" class="ppb-sc-input">
                        </div>
                        <div class="ppb-sc-field" style="width:150px;">
                            <label class="ppb-sc-field-label">Status Awal</label>
                            <select name="r_status" class="ppb-sc-select">
                                <option value="reserved">📌 Direservasi</option>
                                <option value="approved">✓ Langsung Terbit</option>
                            </select>
                        </div>
                        <div>
                            <button type="submit" class="ppb-sc-btn ppb-sc-btn-primary">📌 Reservasi Nomor</button>
                        </div>
                    </form>
                </div>
            </details>

            <!-- Filter & Export Bar -->
            <form method="get" class="ppb-sc-toolbar">
                <input type="hidden" name="page" value="ppb-nomor-surat">
                <input type="hidden" name="tab" value="registrasi">
                <select name="status" class="ppb-sc-select" style="width:auto;">
                    <option value="">Semua Status</option>
                    <option value="pending" <?php selected($f_status, 'pending'); ?>>Menunggu Approval</option>
                    <option value="approved" <?php selected($f_status, 'approved'); ?>>Disetujui / Terbit</option>
                    <option value="reserved" <?php selected($f_status, 'reserved'); ?>>Direservasi Admin</option>
                    <option value="frozen" <?php selected($f_status, 'frozen'); ?>>Dibekukan (Freeze)</option>
                    <option value="rejected" <?php selected($f_status, 'rejected'); ?>>Ditolak</option>
                </select>
                <select name="peran" class="ppb-sc-select" style="width:auto;">
                    <option value="">Semua Peran</option>
                    <option value="mahasiswa" <?php selected($f_peran, 'mahasiswa'); ?>>Mahasiswa</option>
                    <option value="dosen" <?php selected($f_peran, 'dosen'); ?>>Dosen</option>
                    <option value="admin" <?php selected($f_peran, 'admin'); ?>>Admin / Reservasi</option>
                </select>
                <input type="number" name="tahun" value="<?php echo $f_tahun ?: ''; ?>" placeholder="Tahun (<?php echo $cur_year; ?>)" class="ppb-sc-input" style="width:120px;">
                <input type="text" name="kode_hal" value="<?php echo esc_attr($f_hal); ?>" placeholder="Kode Hal (PP/PT)" class="ppb-sc-input" style="width:130px;">
                <input type="search" name="s" value="<?php echo esc_attr($f_search); ?>" placeholder="Cari Nama / NIM / NIP / Tracking / Nomor..." class="ppb-sc-input" style="min-width:240px;flex:1;">
                <button type="submit" class="ppb-sc-btn ppb-sc-btn-primary">Filter</button>
                <a href="<?php echo esc_url(admin_url('admin.php?page=ppb-nomor-surat&tab=registrasi')); ?>" class="ppb-sc-btn ppb-sc-btn-outline">Reset</a>
                <a href="<?php echo esc_url(add_query_arg('ppb_surat_export', 'xlsx', $export_base)); ?>" class="ppb-sc-btn ppb-sc-btn-gold">📥 Export Excel (.xlsx)</a>
                <a href="<?php echo esc_url(add_query_arg('ppb_surat_export', 'csv', $export_base)); ?>" class="ppb-sc-btn ppb-sc-btn-outline">📄 Export CSV</a>
            </form>

            <!-- Tabel Registrasi -->
            <div class="ppb-sc-card ppb-sc-table-wrap">
                <div style="overflow-x:auto;">
                    <table class="wp-list-table widefat fixed striped" style="border:none;">
                        <thead>
                            <tr>
                                <th style="width:135px;">Tracking &amp; Tgl</th>
                                <th style="width:195px;">Nomor Surat</th>
                                <th style="width:210px;">Pemohon</th>
                                <th>Jenis &amp; Perihal</th>
                                <th style="width:110px;">Status</th>
                                <th style="width:265px;">Aksi Admin</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($rows)) : ?>
                            <tr><td colspan="6"><div class="ppb-sc-empty-state">Belum ada data pengajuan nomor surat.</div></td></tr>
                        <?php else :
                            $max_seq_rows = $wpdb->get_results("SELECT tahun, MAX(nomor_urut) AS max_urut FROM {$table} WHERE nomor_urut IS NOT NULL GROUP BY tahun", ARRAY_A);
                            $max_seq_by_year = [];
                            if (!empty($max_seq_rows)) {
                                foreach ($max_seq_rows as $msr) {
                                    $max_seq_by_year[(int) $msr['tahun']] = (int) $msr['max_urut'];
                                }
                            }
                            $rendered_pending_batches = [];
                            foreach ($rows as $r) :
                                $tc = $r['tracking_code'];
                                $is_pending    = ($r['status'] === 'pending');
                                $is_frozen     = ($r['status'] === 'frozen');
                                $is_reserved   = ($r['status'] === 'reserved');
                                $b_total       = (int) $r['batch_total'];
                                $row_seq       = !empty($r['nomor_urut']) ? (int) $r['nomor_urut'] : 0;
                                $row_year_max  = $max_seq_by_year[(int) $r['tahun']] ?? 0;
                                $is_middle_seq = ($row_seq > 0 && $row_seq < $row_year_max);
                                $wa_raw        = trim((string) ($r['pemohon_wa'] ?? ''));
                                $wa_digits     = preg_replace('/[^0-9]/', '', $wa_raw);
                                if (strpos($wa_digits, '0') === 0) {
                                    $wa_digits = '62' . substr($wa_digits, 1);
                                }
                        ?>
                            <tr>
                                <td>
                                    <code class="ppb-sc-mono" style="font-weight:700;color:var(--shadcn-primary);"><?php echo esc_html($tc); ?></code>
                                    <?php if ($b_total > 1) : ?>
                                        <div style="margin-top:4px;"><span class="ppb-sc-badge-warning">Batch <?php echo (int) $r['batch_index'] . '/' . $b_total; ?></span></div>
                                    <?php endif; ?>
                                    <div class="ppb-sc-muted" style="margin-top:3px;"><?php echo esc_html($r['created_at']); ?></div>
                                </td>
                                <td>
                                    <?php if (!empty($r['nomor_surat'])) : ?>
                                        <strong class="ppb-sc-mono" style="font-size:12.5px;color:<?php echo $is_frozen ? 'var(--shadcn-info);text-decoration:line-through' : ($is_reserved ? '#6d28d9' : 'var(--shadcn-primary)'); ?>;"><?php echo esc_html($r['nomor_surat']); ?></strong>
                                    <?php else : ?>
                                        <span class="ppb-sc-muted" style="font-style:italic;">Belum terbit</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?php echo esc_html($r['pemohon_nama']); ?></strong>
                                    <span class="ppb-sc-badge-success" style="margin-left:4px;"><?php echo esc_html(strtoupper($r['pemohon_peran'])); ?></span>
                                    <div class="ppb-sc-muted" style="margin-top:2px;"><?php echo esc_html($r['pemohon_identitas']); ?> &bull; <?php echo esc_html(strtoupper($r['unit_jenjang'])); ?></div>
                                    <?php if (!empty($r['pemohon_email'])) : ?>
                                        <div style="font-size:11px;"><a href="mailto:<?php echo esc_attr($r['pemohon_email']); ?>" class="ppb-sc-muted" style="text-decoration:none;"><?php echo esc_html($r['pemohon_email']); ?></a></div>
                                    <?php endif; ?>
                                    <?php if ($wa_digits !== '') :
                                        $wa_msg = ($r['status'] === 'approved' && !empty($r['nomor_surat']))
                                            ? sprintf("Halo %s, pengajuan %s (%s) Anda telah terbit dengan Nomor Surat: %s", $r['pemohon_nama'], $r['jenis_surat_nama'], $tc, $r['nomor_surat'])
                                            : sprintf("Halo %s, terkait pengajuan %s (%s) Anda di BK FIP UNM.", $r['pemohon_nama'], $r['jenis_surat_nama'], $tc);
                                    ?>
                                        <div style="font-size:11px;margin-top:3px;"><a href="<?php echo esc_url('https://wa.me/' . $wa_digits . '?text=' . rawurlencode($wa_msg)); ?>" target="_blank" rel="noopener noreferrer" style="color:var(--shadcn-success);font-weight:700;text-decoration:none;">💬 WA: <?php echo esc_html($wa_raw); ?> &#8599;</a></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong>[<?php echo esc_html($r['kode_hal']); ?>] <?php echo esc_html($r['jenis_surat_nama']); ?></strong>
                                    <div style="font-size:12px;color:var(--shadcn-foreground);margin-top:2px;"><?php echo esc_html($r['perihal_tujuan']); ?></div>
                                    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:4px;">
                                        <?php if (!empty($r['link_berkas'])) : ?>
                                            <a href="<?php echo esc_url($r['link_berkas']); ?>" target="_blank" rel="noopener noreferrer" class="ppb-sc-btn ppb-sc-btn-sm ppb-sc-btn-outline">📎 Berkas Syarat &#8599;</a>
                                        <?php endif; ?>
                                        <?php if (!empty($r['link_arsip_final'])) : ?>
                                            <a href="<?php echo esc_url($r['link_arsip_final']); ?>" target="_blank" rel="noopener noreferrer" class="ppb-sc-btn ppb-sc-btn-sm ppb-sc-btn-secondary">📄 Arsip PDF Final &#8599;</a>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($r['audit_log'])) : ?>
                                        <details style="margin-top:6px;"><summary class="ppb-sc-muted" style="cursor:pointer;">🕒 Riwayat Audit</summary><pre class="ppb-sc-mono" style="font-size:10px;color:var(--shadcn-muted-foreground);white-space:pre-wrap;margin:4px 0 0;background:var(--shadcn-muted);padding:6px 8px;border-radius:var(--shadcn-radius-sm);border:1px solid var(--shadcn-border);"><?php echo esc_html($r['audit_log']); ?></pre></details>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($r['status'] === 'approved') : ?>
                                        <span class="ppb-sc-badge-success">Terbit</span>
                                    <?php elseif ($r['status'] === 'reserved') : ?>
                                        <span class="ppb-sc-badge-purple">📌 Reservasi</span>
                                    <?php elseif ($r['status'] === 'frozen') : ?>
                                        <span class="ppb-sc-badge-info">❄️ Freeze</span>
                                    <?php elseif ($r['status'] === 'rejected') : ?>
                                        <span class="ppb-sc-badge-danger">Ditolak</span>
                                    <?php else : ?>
                                        <span class="ppb-sc-badge-warning">Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($is_pending && !isset($rendered_pending_batches[$tc])) :
                                        $rendered_pending_batches[$tc] = true;
                                    ?>
                                        <form method="post" class="ppb-sc-stack" style="gap:6px;margin-bottom:8px;">
                                            <?php wp_nonce_field('ppb_surat_admin_action', 'ppb_surat_admin_nonce'); ?>
                                            <input type="hidden" name="tracking_code" value="<?php echo esc_attr($tc); ?>">
                                            <input type="text" name="catatan_admin" placeholder="Catatan / alasan penolakan" class="ppb-sc-input" style="font-size:11.5px;">
                                            <input type="number" name="manual_start_seq" min="1" placeholder="Override No. Urut (opsional)" class="ppb-sc-input" style="font-size:11.5px;">
                                            <div style="display:flex;gap:6px;">
                                                <button type="submit" name="ppb_surat_action" value="approve_batch" class="ppb-sc-btn ppb-sc-btn-sm ppb-sc-btn-primary" style="flex:1;">
                                                    ✓ Setujui<?php echo $b_total > 1 ? " ({$b_total})" : ''; ?>
                                                </button>
                                                <button type="submit" name="ppb_surat_action" value="revision_batch" class="ppb-sc-btn ppb-sc-btn-sm">✏️ Revisi</button>
                                                <button type="submit" name="ppb_surat_action" value="reject_batch" class="ppb-sc-btn ppb-sc-btn-sm ppb-sc-btn-danger">Tolak</button>
                                            </div>
                                        </form>
                                    <?php elseif ($is_pending) : ?>
                                        <div class="ppb-sc-muted" style="margin-bottom:5px;">Batch <code class="ppb-sc-mono"><?php echo esc_html($tc); ?></code></div>
                                    <?php elseif (!empty($r['catatan_admin'])) : ?>
                                        <div class="ppb-sc-muted" style="margin-bottom:5px;"><?php echo esc_html($r['catatan_admin']); ?></div>
                                    <?php endif; ?>

                                    <?php if ($is_reserved) : ?>
                                        <details class="ppb-sc-subcard" style="margin-bottom:6px;padding:8px 10px;">
                                            <summary style="font-size:11.5px;font-weight:700;color:#6d28d9;cursor:pointer;">✏️ Assign ke Pemohon</summary>
                                            <form method="post" class="ppb-sc-stack" style="gap:6px;margin-top:8px;">
                                                <?php wp_nonce_field('ppb_surat_admin_action', 'ppb_surat_admin_nonce'); ?>
                                                <input type="hidden" name="row_id" value="<?php echo (int) $r['id']; ?>">
                                                <input type="text" name="a_nama" required placeholder="Nama Pemohon *" class="ppb-sc-input" style="font-size:11.5px;">
                                                <input type="text" name="a_identitas" placeholder="NIM / NIP" class="ppb-sc-input" style="font-size:11.5px;">
                                                <input type="text" name="a_perihal" placeholder="Perihal / Tujuan" class="ppb-sc-input" style="font-size:11.5px;">
                                                <input type="email" name="a_email" placeholder="Email (opsional)" class="ppb-sc-input" style="font-size:11.5px;">
                                                <input type="text" name="a_wa" placeholder="No. WA (opsional)" class="ppb-sc-input" style="font-size:11.5px;">
                                                <button type="submit" name="ppb_surat_action" value="assign_reserved_row" class="ppb-sc-btn ppb-sc-btn-sm ppb-sc-btn-primary">✓ Simpan &amp; Terbitkan</button>
                                            </form>
                                        </details>
                                    <?php endif; ?>

                                    <details style="margin-bottom:6px;">
                                        <summary style="font-size:11.5px;color:var(--shadcn-primary);cursor:pointer;font-weight:600;">📄 Tautkan Arsip PDF Final</summary>
                                        <form method="post" style="display:flex;gap:6px;margin-top:6px;">
                                            <?php wp_nonce_field('ppb_surat_admin_action', 'ppb_surat_admin_nonce'); ?>
                                            <input type="hidden" name="row_id" value="<?php echo (int) $r['id']; ?>">
                                            <input type="url" name="link_arsip_final" value="<?php echo esc_attr($r['link_arsip_final'] ?? ''); ?>" placeholder="https://drive.google.com/..." class="ppb-sc-input" style="font-size:11.5px;flex:1;min-width:0;">
                                            <button type="submit" name="ppb_surat_action" value="save_arsip_row" class="ppb-sc-btn ppb-sc-btn-sm ppb-sc-btn-outline">Simpan</button>
                                        </form>
                                    </details>

                                    <form method="post" style="display:flex;gap:6px;flex-wrap:wrap;" class="ppb-sc-row-action-form">
                                        <?php wp_nonce_field('ppb_surat_admin_action', 'ppb_surat_admin_nonce'); ?>
                                        <input type="hidden" name="row_id" value="<?php echo (int) $r['id']; ?>">
                                        <input type="hidden" name="tracking_code" value="<?php echo esc_attr($tc); ?>">
                                        <?php if ($is_frozen || $is_reserved) : ?>
                                            <button type="submit" name="ppb_surat_action" value="unfreeze_row" class="ppb-sc-btn ppb-sc-btn-sm ppb-sc-btn-outline">✓ Aktifkan</button>
                                        <?php endif; ?>
                                        <?php if (!$is_frozen) : ?>
                                            <button type="submit" name="ppb_surat_action" value="freeze_row" class="ppb-sc-btn ppb-sc-btn-sm ppb-sc-btn-outline" title="Tandai nomor sebagai batal/nonaktif tanpa menghapus riwayat urutan">❄️ Freeze</button>
                                        <?php endif; ?>
                                        <button type="submit" name="ppb_surat_action" value="delete_row" class="ppb-sc-btn ppb-sc-btn-sm ppb-sc-btn-danger"
                                            <?php if ($is_middle_seq) : ?>
                                                data-middle-seq="1" data-nomor="<?php echo esc_attr($r['nomor_surat']); ?>" data-frozen="<?php echo $is_frozen ? '1' : '0'; ?>" onclick="return ppbSuratOpenMiddleDeleteModal(this, 'delete_row');"
                                            <?php else : ?>
                                                onclick="return confirm('Yakin hapus data nomor surat ini?');"
                                            <?php endif; ?>
                                        >🗑️ Hapus</button>
                                        <?php if ($b_total > 1) : ?>
                                            <button type="submit" name="ppb_surat_action" value="delete_batch" class="ppb-sc-btn ppb-sc-btn-sm ppb-sc-btn-danger"
                                                <?php if ($is_middle_seq) : ?>
                                                    data-middle-seq="1" data-nomor="<?php echo esc_attr($tc . ' (' . $b_total . ' nomor)'); ?>" data-frozen="<?php echo $is_frozen ? '1' : '0'; ?>" onclick="return ppbSuratOpenMiddleDeleteModal(this, 'delete_batch');"
                                                <?php else : ?>
                                                    onclick="return confirm('Yakin hapus SELURUH batch <?php echo esc_js($tc); ?> (<?php echo $b_total; ?> nomor)?');"
                                                <?php endif; ?>
                                            >🗑️ Batch (<?php echo $b_total; ?>)</button>
                                        <?php endif; ?>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Modal Peringatan Hapus Nomor Surat di Tengah Urutan -->
            <div id="ppb-sc-middle-delete-modal" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.55);backdrop-filter:blur(2px);z-index:100000;align-items:center;justify-content:center;padding:16px;" role="dialog" aria-modal="true" aria-labelledby="ppb-sc-md-title">
                <div style="background:#fff;border-radius:12px;max-width:480px;width:100%;padding:22px 24px;box-shadow:0 20px 50px rgba(15,23,42,0.25);border:1px solid #e2e8f0;">
                    <div style="display:flex;align-items:flex-start;gap:12px;margin-bottom:12px;">
                        <span style="font-size:24px;line-height:1;">⚠️</span>
                        <div>
                            <h3 id="ppb-sc-md-title" style="margin:0 0 6px;font-size:16px;font-weight:700;color:#0f172a;">Nomor Surat Berada di Tengah Urutan</h3>
                            <p id="ppb-sc-md-msg" style="margin:0;font-size:13px;color:#475569;line-height:1.55;"></p>
                        </div>
                    </div>
                    <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:10px 12px;font-size:12.5px;color:#334155;line-height:1.5;margin-bottom:16px;">
                        <strong>💡 Disarankan:</strong> Gunakan <strong>❄️ Freeze</strong> untuk menandai surat ini sebagai batal/nonaktif tanpa menghapus riwayat nomor, sehingga urutan arsip tetap utuh dan tidak membingungkan saat audit.
                    </div>
                    <div style="display:flex;gap:8px;justify-content:flex-end;flex-wrap:wrap;">
                        <button type="button" class="ppb-sc-btn ppb-sc-btn-outline" onclick="ppbSuratCloseMiddleDeleteModal();">Batal</button>
                        <button type="button" id="ppb-sc-md-freeze-btn" class="ppb-sc-btn ppb-sc-btn-primary" onclick="ppbSuratConfirmMiddleAction('freeze_row');">❄️ Tandai Freeze (Disarankan)</button>
                        <button type="button" id="ppb-sc-md-delete-btn" class="ppb-sc-btn ppb-sc-btn-danger" onclick="ppbSuratConfirmMiddleAction(null);">🗑️ Tetap Hapus Permanen</button>
                    </div>
                </div>
            </div>
            <script>
            (function(){
                var activeForm = null;
                var activeDeleteAction = 'delete_row';
                window.ppbSuratOpenMiddleDeleteModal = function(btn, actionName) {
                    activeForm = btn.closest('form');
                    activeDeleteAction = actionName || 'delete_row';
                    var nomor = btn.getAttribute('data-nomor') || 'ini';
                    var isFrozen = btn.getAttribute('data-frozen') === '1';
                    var msgEl = document.getElementById('ppb-sc-md-msg');
                    var freezeBtn = document.getElementById('ppb-sc-md-freeze-btn');
                    msgEl.innerHTML = 'Nomor surat <strong class="ppb-sc-mono">' + nomor.replace(/</g, '&lt;') + '</strong> berada di <strong>tengah urutan</strong> (sudah ada nomor lebih tinggi di tahun yang sama). Jika dihapus, nomor ini akan hilang permanen dan nomor baru tetap melanjutkan urutan terakhir agar tanggal tetap kronologis.';
                    if (freezeBtn) {
                        freezeBtn.style.display = isFrozen ? 'none' : 'inline-flex';
                    }
                    var modal = document.getElementById('ppb-sc-middle-delete-modal');
                    modal.style.display = 'flex';
                    return false;
                };
                window.ppbSuratCloseMiddleDeleteModal = function() {
                    var modal = document.getElementById('ppb-sc-middle-delete-modal');
                    if (modal) modal.style.display = 'none';
                    activeForm = null;
                };
                window.ppbSuratConfirmMiddleAction = function(overrideAction) {
                    if (!activeForm) return;
                    var act = overrideAction || activeDeleteAction;
                    var hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = 'ppb_surat_action';
                    hidden.value = act;
                    activeForm.appendChild(hidden);
                    activeForm.submit();
                };
                var modalEl = document.getElementById('ppb-sc-middle-delete-modal');
                if (modalEl) {
                    modalEl.addEventListener('click', function(e) {
                        if (e.target === modalEl) window.ppbSuratCloseMiddleDeleteModal();
                    });
                }
            })();
            </script>

        <?php elseif ($tab === 'jenis') :
            $jenis_list = ppb_surat_get_jenis_list(false);
        ?>
            <form method="post" class="ppb-sc-card">
                <?php wp_nonce_field('ppb_surat_admin_action', 'ppb_surat_admin_nonce'); ?>
                <input type="hidden" name="ppb_surat_action" value="save_jenis">
                <div class="ppb-sc-card-header">
                    <div>
                        <h2 class="ppb-sc-card-title">🗂️ Master Jenis Surat</h2>
                        <p class="ppb-sc-card-desc">Atur jenis surat yang tersedia di formulir publik, kode klasifikasi UNM (<code>PP</code>, <code>PT</code>, <code>KM</code>, <code>LL</code>), serta mode penerbitan otomatis atau approval Admin/TU.</p>
                    </div>
                </div>
                <div class="ppb-sc-card-body">
                    <div class="ppb-sc-table-wrap">
                        <table class="wp-list-table widefat fixed striped" id="ppb-jenis-table" style="border:none;">
                            <thead>
                                <tr>
                                    <th style="width:125px;">ID Slug</th>
                                    <th>Nama Jenis Surat</th>
                                    <th style="width:90px;">Kode Hal</th>
                                    <th style="width:155px;">Mode Penerbitan</th>
                                    <th style="width:140px;">Link Berkas</th>
                                    <th>Deskripsi Singkat</th>
                                    <th style="width:75px;text-align:center;">Aktif</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($jenis_list as $idx => $j) : ?>
                                <tr>
                                    <td><input type="text" name="j_id[<?php echo $idx; ?>]" value="<?php echo esc_attr($j['id']); ?>" class="ppb-sc-input ppb-sc-mono"></td>
                                    <td><input type="text" name="j_nama[<?php echo $idx; ?>]" value="<?php echo esc_attr($j['nama']); ?>" class="ppb-sc-input"></td>
                                    <td><input type="text" name="j_hal[<?php echo $idx; ?>]" value="<?php echo esc_attr($j['kode_hal']); ?>" class="ppb-sc-input ppb-sc-mono" style="text-transform:uppercase;"></td>
                                    <td>
                                        <select name="j_mode[<?php echo $idx; ?>]" class="ppb-sc-select">
                                            <option value="auto" <?php selected($j['mode'], 'auto'); ?>>Otomatis</option>
                                            <option value="approval" <?php selected($j['mode'], 'approval'); ?>>Perlu Approval</option>
                                        </select>
                                    </td>
                                    <td>
                                        <select name="j_berkas[<?php echo $idx; ?>]" class="ppb-sc-select">
                                            <option value="required" <?php selected($j['berkas_mode'], 'required'); ?>>Wajib</option>
                                            <option value="optional" <?php selected($j['berkas_mode'], 'optional'); ?>>Opsional</option>
                                            <option value="hidden" <?php selected($j['berkas_mode'], 'hidden'); ?>>Sembunyikan</option>
                                        </select>
                                    </td>
                                    <td><input type="text" name="j_desc[<?php echo $idx; ?>]" value="<?php echo esc_attr($j['deskripsi']); ?>" class="ppb-sc-input"></td>
                                    <td style="text-align:center;">
                                        <label class="ppb-sc-switch" style="justify-content:center;">
                                            <input type="checkbox" name="j_active[<?php echo $idx; ?>]" value="1" <?php checked(!empty($j['active'])); ?>>
                                            <span class="ppb-sc-switch-track" aria-hidden="true"></span>
                                        </label>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                                <tr style="background:var(--shadcn-muted);">
                                    <td><input type="text" name="j_id[new]" value="" placeholder="otomatis" class="ppb-sc-input ppb-sc-mono"></td>
                                    <td><input type="text" name="j_nama[new]" value="" placeholder="+ Tambah Jenis Surat Baru..." class="ppb-sc-input"></td>
                                    <td><input type="text" name="j_hal[new]" value="PP" class="ppb-sc-input ppb-sc-mono" style="text-transform:uppercase;"></td>
                                    <td>
                                        <select name="j_mode[new]" class="ppb-sc-select">
                                            <option value="approval">Perlu Approval</option>
                                            <option value="auto">Otomatis</option>
                                        </select>
                                    </td>
                                    <td>
                                        <select name="j_berkas[new]" class="ppb-sc-select">
                                            <option value="optional">Opsional</option>
                                            <option value="required">Wajib</option>
                                            <option value="hidden">Sembunyikan</option>
                                        </select>
                                    </td>
                                    <td><input type="text" name="j_desc[new]" value="" placeholder="Keterangan singkat" class="ppb-sc-input"></td>
                                    <td style="text-align:center;">
                                        <label class="ppb-sc-switch" style="justify-content:center;">
                                            <input type="checkbox" name="j_active[new]" value="1" checked>
                                            <span class="ppb-sc-switch-track" aria-hidden="true"></span>
                                        </label>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="ppb-sc-card-footer">
                    <span class="ppb-sc-muted">Perubahan langsung aktif di formulir permintaan nomor surat publik.</span>
                    <button type="submit" class="ppb-sc-btn ppb-sc-btn-primary">💾 Simpan Master Jenis Surat</button>
                </div>
            </form>

        <?php else :
            $cur_offset = isset($settings['offsets'][(string) $cur_year]) ? (int) $settings['offsets'][(string) $cur_year] : 0;
        ?>
            <form method="post" class="ppb-sc-card">
                <?php wp_nonce_field('ppb_surat_admin_action', 'ppb_surat_admin_nonce'); ?>
                <input type="hidden" name="ppb_surat_action" value="save_settings">
                <div class="ppb-sc-card-header">
                    <div>
                        <h2 class="ppb-sc-card-title">⚙️ Pengaturan Penomoran &amp; Validasi Pemohon</h2>
                        <p class="ppb-sc-card-desc">Konfigurasikan format nomor surat keluar, offset buku manual, serta aturan validasi NIP dosen dan NIM mahasiswa.</p>
                    </div>
                </div>
                <div class="ppb-sc-card-body ppb-sc-stack">
                    <div class="ppb-sc-field">
                        <label class="ppb-sc-field-label">Format Prefix &amp; Kode Unit</label>
                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                            <input type="text" name="prefix" value="<?php echo esc_attr($settings['prefix']); ?>" class="ppb-sc-input ppb-sc-mono" style="width:85px;">
                            <span class="ppb-sc-muted">/ [No] /</span>
                            <input type="text" name="kode_unit" value="<?php echo esc_attr($settings['kode_unit']); ?>" class="ppb-sc-input ppb-sc-mono" style="width:130px;">
                            <span class="ppb-sc-muted">/ [Kode Hal] / [Tahun]</span>
                        </div>
                    </div>

                    <div class="ppb-sc-grid-3">
                        <div class="ppb-sc-field">
                            <label class="ppb-sc-field-label">Digit Nomor Urut</label>
                            <input type="number" name="pad_digits" min="1" max="6" value="<?php echo (int) $settings['pad_digits']; ?>" class="ppb-sc-input">
                            <p class="ppb-sc-field-desc">Contoh: 3 digit &rarr; 001</p>
                        </div>
                        <div class="ppb-sc-field">
                            <label class="ppb-sc-field-label">Offset Nomor Awal (<?php echo $cur_year; ?>)</label>
                            <input type="number" name="offset_current_year" min="0" value="<?php echo (int) $cur_offset; ?>" class="ppb-sc-input">
                            <p class="ppb-sc-field-desc">Mis. 45 agar nomor mulai dari 046.</p>
                        </div>
                        <div class="ppb-sc-field">
                            <label class="ppb-sc-field-label">Maks. Batch Dosen</label>
                            <input type="number" name="max_batch_dosen" min="2" max="200" value="<?php echo (int) $settings['max_batch_dosen']; ?>" class="ppb-sc-input">
                            <p class="ppb-sc-field-desc">Maks. nomor dalam 1 pengajuan Dosen.</p>
                        </div>
                    </div>

                    <div class="ppb-sc-divider"></div>

                    <div class="ppb-sc-stack">
                        <label class="ppb-sc-switch">
                            <input type="checkbox" name="validate_dosen_nip" value="1" <?php checked(!empty($settings['validate_dosen_nip'])); ?>>
                            <span class="ppb-sc-switch-track" aria-hidden="true"></span>
                            <span class="ppb-sc-switch-label">Wajibkan NIP cocok dengan direktori Dosen (<code>ppb_dosen</code> / <code>dosen-data.json</code>) untuk <strong>semua pengajuan peran Dosen</strong></span>
                        </label>

                        <label class="ppb-sc-switch">
                            <input type="checkbox" name="require_otp_dosen" value="1" <?php checked(!empty($settings['require_otp_dosen'])); ?>>
                            <span class="ppb-sc-switch-track" aria-hidden="true"></span>
                            <span class="ppb-sc-switch-label">Wajibkan <strong>verifikasi OTP Email</strong> untuk pengajuan <strong>Dosen</strong> (dikirim ke email resmi dosen di direktori, default aktif)</span>
                        </label>

                        <label class="ppb-sc-switch">
                            <input type="checkbox" name="require_otp_mahasiswa" value="1" <?php checked(!empty($settings['require_otp_mahasiswa'])); ?>>
                            <span class="ppb-sc-switch-track" aria-hidden="true"></span>
                            <span class="ppb-sc-switch-label">Wajibkan <strong>verifikasi OTP Email</strong> untuk pengajuan <strong>Mahasiswa</strong> (dikirim ke email di Master Mahasiswa; pastikan kolom email sudah terisi)</span>
                        </label>

                        <label class="ppb-sc-switch">
                            <input type="checkbox" name="require_registered_nim" value="1" <?php checked(!empty($settings['require_registered_nim'])); ?>>
                            <span class="ppb-sc-switch-track" aria-hidden="true"></span>
                            <span class="ppb-sc-switch-label">Wajibkan NIM terdaftar di <a href="<?php echo esc_url(admin_url('admin.php?page=ppb-master-mahasiswa')); ?>"><strong>Master Mahasiswa</strong></a> (matikan sementara jika ada maba belum diimpor)</span>
                        </label>

                        <label class="ppb-sc-switch">
                            <input type="checkbox" name="require_active_student" value="1" <?php checked(!empty($settings['require_active_student'])); ?>>
                            <span class="ppb-sc-switch-track" aria-hidden="true"></span>
                            <span class="ppb-sc-switch-label">Hanya izinkan mahasiswa berstatus <strong>Aktif</strong> (tolak Cuti / Lulus / Nonaktif)</span>
                        </label>
                    </div>

                    <div class="ppb-sc-divider"></div>

                    <div class="ppb-sc-field">
                        <label class="ppb-sc-field-label">Kuota Pengajuan per NIM</label>
                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;font-size:13px;">
                            <span>Maksimal</span>
                            <input type="number" name="mhs_quota_limit" min="0" max="50" value="<?php echo (int) $settings['mhs_quota_limit']; ?>" class="ppb-sc-input" style="width:75px;">
                            <span>kali untuk jenis surat yang sama dalam</span>
                            <input type="number" name="mhs_quota_days" min="1" max="365" value="<?php echo (int) $settings['mhs_quota_days']; ?>" class="ppb-sc-input" style="width:80px;">
                            <span>hari terakhir</span>
                        </div>
                        <p class="ppb-sc-field-desc">Isi <code>0</code> untuk menonaktifkan pembatasan kuota. Pengajuan yang berstatus <em>Ditolak</em> atau dihapus tidak mengurangi kuota.</p>
                    </div>
                </div>
                <div class="ppb-sc-card-footer">
                    <span class="ppb-sc-muted">Format berikutnya: <code class="ppb-sc-mono"><?php echo esc_html($next_preview); ?></code></span>
                    <button type="submit" class="ppb-sc-btn ppb-sc-btn-primary">💾 Simpan Pengaturan</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
    <?php
}
}

/* ========================================================================== */
/* 8. WP ADMIN PAGE: MASTER DATA MAHASISWA (HALAMAN MANDIRI)                  */
/* ========================================================================== */

if (!function_exists('ppb_render_master_mahasiswa_admin_page')) {
function ppb_render_master_mahasiswa_admin_page() {
    if (!current_user_can('edit_posts')) {
        wp_die('Anda tidak memiliki izin mengakses halaman ini.');
    }
    ppb_surat_maybe_install_table();

    global $wpdb;
    $mhs_table   = ppb_surat_mhs_table_name();
    $now         = current_time('mysql');
    $notice      = '';
    $notice_type = 'success';

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ppb_mhs_admin_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['ppb_mhs_admin_nonce'])), 'ppb_mhs_admin_action')) {
        $act = isset($_POST['ppb_mhs_action']) ? sanitize_key(wp_unslash($_POST['ppb_mhs_action'])) : '';

        if ($act === 'save_mhs_single') {
            $m_nim     = ppb_surat_normalize_id(isset($_POST['m_nim']) ? wp_unslash($_POST['m_nim']) : '');
            $m_nama    = isset($_POST['m_nama']) ? sanitize_text_field(wp_unslash($_POST['m_nama'])) : '';
            $m_jenjang = isset($_POST['m_jenjang']) ? sanitize_key(wp_unslash($_POST['m_jenjang'])) : 's1';
            $m_angk    = isset($_POST['m_angkatan']) && $_POST['m_angkatan'] !== '' ? (int) $_POST['m_angkatan'] : null;
            $m_status  = isset($_POST['m_status']) ? sanitize_key(wp_unslash($_POST['m_status'])) : 'aktif';
            if (!in_array($m_jenjang, ['s1', 's2', 's3'], true)) $m_jenjang = 's1';
            if (!in_array($m_status, ['aktif', 'cuti', 'lulus', 'nonaktif'], true)) $m_status = 'aktif';

            if ($m_nim === '' || $m_nama === '') {
                $notice = 'NIM dan Nama Lengkap mahasiswa wajib diisi.';
                $notice_type = 'error';
            } else {
                $data = [
                    'nim'        => $m_nim,
                    'nama'       => $m_nama,
                    'jenjang'    => $m_jenjang,
                    'angkatan'   => $m_angk,
                    'status'     => $m_status,
                    'updated_at' => $now,
                ];
                $opt_text_fields = [
                    'm_jenis_kelamin'      => 'jenis_kelamin',
                    'm_tempat_lahir'       => 'tempat_lahir',
                    'm_tgl_lahir'          => 'tgl_lahir',
                    'm_agama'              => 'agama',
                    'm_email'              => 'email',
                    'm_no_hp'              => 'no_hp',
                    'm_alamat'             => 'alamat',
                    'm_nama_sekolah'       => 'nama_sekolah',
                    'm_jurusan_sekolah'    => 'jurusan_sekolah',
                    'm_jalur_penerimaan'   => 'jalur_penerimaan',
                    'm_semester_awal'      => 'semester_awal',
                    'm_batas_studi'        => 'batas_studi',
                    'm_tgl_lulus'          => 'tgl_lulus',
                    'm_nomor_sk_kelulusan' => 'nomor_sk_kelulusan',
                    'm_nomor_seri_ijazah'  => 'nomor_seri_ijazah',
                ];
                foreach ($opt_text_fields as $post_k => $db_col) {
                    if (array_key_exists($post_k, $_POST)) {
                        $val = trim(sanitize_text_field(wp_unslash($_POST[$post_k])));
                        $data[$db_col] = ($val !== '') ? $val : null;
                    }
                }
                if (array_key_exists('m_tahun_lulus_sekolah', $_POST)) {
                    $tls = trim((string) wp_unslash($_POST['m_tahun_lulus_sekolah']));
                    $data['tahun_lulus_sekolah'] = ($tls !== '' && (int) $tls > 0) ? (int) $tls : null;
                }

                $existing_id = (int) $wpdb->get_var($wpdb->prepare("SELECT id FROM {$mhs_table} WHERE nim = %s LIMIT 1", $m_nim));
                if ($existing_id > 0) {
                    $update_data = $data;
                    unset($update_data['nim']);
                    $wpdb->update($mhs_table, $update_data, ['id' => $existing_id]);
                } else {
                    $wpdb->insert($mhs_table, $data);
                }
                $notice = sprintf('Data mahasiswa %s (%s) berhasil disimpan.', $m_nama, $m_nim);
            }
        } elseif ($act === 'delete_mhs_row') {
            $m_id = isset($_POST['m_id']) ? (int) $_POST['m_id'] : 0;
            if ($m_id > 0) {
                $wpdb->delete($mhs_table, ['id' => $m_id]);
                $notice = 'Data mahasiswa berhasil dihapus.';
            }
        } elseif ($act === 'import_mhs_excel') {
            if (empty($_FILES['mhs_excel_file']['tmp_name'])) {
                $notice = 'Pilih file Excel (.xlsx) atau CSV terlebih dahulu.';
                $notice_type = 'error';
            } else {
                $fname = strtolower((string) ($_FILES['mhs_excel_file']['name'] ?? ''));
                $bytes = (string) file_get_contents($_FILES['mhs_excel_file']['tmp_name']);
                $parsed_rows = [];

                if (substr($fname, -5) === '.xlsx' && function_exists('ppb_io_xlsx_parse')) {
                    $parsed = ppb_io_xlsx_parse($bytes);
                    if (!empty($parsed) && is_array($parsed) && !is_wp_error($parsed)) {
                        $sheets = isset($parsed['sheets']) && is_array($parsed['sheets']) ? $parsed['sheets'] : $parsed;
                        $first_sheet = reset($sheets);
                        if (is_array($first_sheet) && isset($first_sheet['rows'])) {
                            $parsed_rows = $first_sheet['rows'];
                        } elseif (is_array($first_sheet)) {
                            $parsed_rows = $first_sheet;
                        }
                    }
                } else {
                    $fp = fopen($_FILES['mhs_excel_file']['tmp_name'], 'r');
                    if ($fp) {
                        while (($r = fgetcsv($fp)) !== false) {
                            $parsed_rows[] = $r;
                        }
                        fclose($fp);
                    }
                }

                $imp_res = ppb_surat_import_mhs_rows($parsed_rows, $mhs_table, $now);
                $cnt_ok  = is_array($imp_res) ? (int) ($imp_res['total'] ?? 0) : (int) $imp_res;

                if ($cnt_ok > 0) {
                    $cnt_ins = is_array($imp_res) ? (int) ($imp_res['inserted'] ?? 0) : $cnt_ok;
                    $cnt_upd = is_array($imp_res) ? (int) ($imp_res['updated'] ?? 0) : 0;
                    $notice = sprintf('Impor selesai: %d mahasiswa baru ditambahkan, %d data mahasiswa (NIM sama) diperbarui.', $cnt_ins, $cnt_upd);
                } else {
                    $notice = 'Tidak ada baris mahasiswa yang valid ditemukan di file. Pastikan minimal terdapat kolom NIM dan Nama Lengkap.';
                    $notice_type = 'error';
                }
            }
        }
    }

    $m_jenjang   = isset($_GET['m_jenjang']) ? sanitize_key(wp_unslash($_GET['m_jenjang'])) : '';
    $m_status    = isset($_GET['m_status']) ? sanitize_key(wp_unslash($_GET['m_status'])) : '';
    $m_angkatan  = isset($_GET['m_angkatan']) && $_GET['m_angkatan'] !== '' ? (int) $_GET['m_angkatan'] : 0;
    $m_search    = isset($_GET['m_s']) ? sanitize_text_field(wp_unslash($_GET['m_s'])) : '';
    $m_per_page  = isset($_GET['m_per_page']) ? (int) $_GET['m_per_page'] : 25;
    if (!in_array($m_per_page, [25, 50, 100], true)) {
        $m_per_page = 25;
    }
    $m_page      = isset($_GET['m_page']) ? max(1, (int) $_GET['m_page']) : 1;

    $m_where     = ['1=1'];
    $m_params    = [];
    if (in_array($m_jenjang, ['s1', 's2', 's3'], true)) {
        $m_where[]  = 'jenjang = %s';
        $m_params[] = $m_jenjang;
    }
    if (in_array($m_status, ['aktif', 'cuti', 'lulus', 'nonaktif'], true)) {
        $m_where[]  = 'status = %s';
        $m_params[] = $m_status;
    }
    if ($m_angkatan > 0) {
        $m_where[]  = 'angkatan = %d';
        $m_params[] = $m_angkatan;
    }
    if ($m_search !== '') {
        $mlike      = '%' . $wpdb->esc_like($m_search) . '%';
        $m_where[]  = '(nim LIKE %s OR nama LIKE %s OR email LIKE %s OR nama_sekolah LIKE %s)';
        $m_params[] = $mlike;
        $m_params[] = $mlike;
        $m_params[] = $mlike;
        $m_params[] = $mlike;
    }
    $m_sql_where      = empty($m_params) ? implode(' AND ', $m_where) : $wpdb->prepare(implode(' AND ', $m_where), $m_params);
    $m_total_all      = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$mhs_table}");
    $m_total_act      = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$mhs_table} WHERE status = 'aktif'");
    $m_total_filtered = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$mhs_table} WHERE {$m_sql_where}");
    $m_total_pages    = max(1, (int) ceil($m_total_filtered / $m_per_page));
    if ($m_page > $m_total_pages) {
        $m_page = $m_total_pages;
    }
    $m_offset         = ($m_page - 1) * $m_per_page;
    $m_rows           = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT * FROM {$mhs_table} WHERE {$m_sql_where} ORDER BY angkatan DESC, nim ASC LIMIT %d OFFSET %d",
            $m_per_page,
            $m_offset
        ),
        ARRAY_A
    );
    $m_angkatan_opts  = $wpdb->get_col("SELECT DISTINCT angkatan FROM {$mhs_table} WHERE angkatan IS NOT NULL AND angkatan > 0 ORDER BY angkatan DESC");
    $m_exp_url        = wp_nonce_url(admin_url('admin.php?page=ppb-master-mahasiswa'), 'ppb_mhs_export_nonce');
    $m_base_page_url  = add_query_arg(
        array_filter([
            'page'       => 'ppb-master-mahasiswa',
            'm_jenjang'  => $m_jenjang,
            'm_status'   => $m_status,
            'm_angkatan' => $m_angkatan > 0 ? $m_angkatan : '',
            'm_s'        => $m_search,
            'm_per_page' => $m_per_page !== 25 ? $m_per_page : '',
        ], function($v) { return $v !== '' && $v !== null; }),
        admin_url('admin.php')
    );
    ?>
    <div class="wrap ppb-sc-wrap">
        <style>
            .ppb-mhs-card-wrap { background: var(--shadcn-card, #ffffff); border: 1px solid var(--shadcn-border, #e2e8f0); border-radius: var(--shadcn-radius, 10px); box-shadow: var(--shadcn-shadow-sm); overflow: clip; }
            .ppb-mhs-scroll-wrap { overflow-x: auto; overflow-y: visible; position: relative; width: 100%; max-width: 100%; -webkit-overflow-scrolling: touch; }
            .ppb-mhs-table { width: max-content; min-width: 100%; border-collapse: separate; border-spacing: 0; border: none; table-layout: auto; overflow: visible !important; }
            .ppb-mhs-table th, .ppb-mhs-table td { box-sizing: border-box; padding: 10px 12px; vertical-align: middle; white-space: nowrap; border-bottom: 1px solid #e2e8f0; font-size: 12.5px; }
            .ppb-mhs-table thead th { background: #f8fafc; font-weight: 600; color: #334155; border-bottom: 1px solid #cbd5e1; }
            .ppb-mhs-table tbody tr { background: #ffffff; }
            .ppb-mhs-table tbody tr:nth-child(even) { background: #f8fafc; }
            .ppb-mhs-table tbody tr:hover td { background: #f1f5f9; }
            .ppb-mhs-table tbody tr td.ppb-mhs-sticky-1,
            .ppb-mhs-table tbody tr td.ppb-mhs-sticky-2 { position: -webkit-sticky; position: sticky; z-index: 3; background: #ffffff; }
            .ppb-mhs-table tbody tr:nth-child(even) td.ppb-mhs-sticky-1,
            .ppb-mhs-table tbody tr:nth-child(even) td.ppb-mhs-sticky-2 { background: #f8fafc; }
            .ppb-mhs-table tbody tr:hover td.ppb-mhs-sticky-1,
            .ppb-mhs-table tbody tr:hover td.ppb-mhs-sticky-2 { background: #f1f5f9; }
            .ppb-mhs-sticky-1 { left: 0; min-width: 140px; width: 140px; max-width: 140px; }
            .ppb-mhs-sticky-2 { left: 140px; min-width: 220px; width: 220px; max-width: 220px; overflow: hidden; text-overflow: ellipsis; box-shadow: 4px 0 8px -3px rgba(15, 23, 42, 0.14); border-right: 1px solid #e2e8f0; }
            .ppb-mhs-table thead th.ppb-mhs-sticky-1,
            .ppb-mhs-table thead th.ppb-mhs-sticky-2 { position: -webkit-sticky; position: sticky; z-index: 5; background: #f8fafc; }
            .ppb-mhs-cell-wrap { white-space: normal; min-width: 180px; max-width: 260px; line-height: 1.35; }
            .ppb-mhs-pagination { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; padding: 12px 16px; border-top: 1px solid #e2e8f0; background: #f8fafc; }
            .ppb-mhs-page-info { font-size: 12.5px; color: #475569; }
            .ppb-mhs-page-links { display: flex; align-items: center; gap: 4px; flex-wrap: wrap; }
            .ppb-mhs-page-btn { display: inline-flex; align-items: center; justify-content: center; min-width: 32px; height: 32px; padding: 0 10px; border-radius: 6px; border: 1px solid #cbd5e1; background: #ffffff; color: #0f172a; font-size: 12.5px; font-weight: 500; text-decoration: none; }
            .ppb-mhs-page-btn:hover { background: #f1f5f9; color: #0f172a; }
            .ppb-mhs-page-btn.is-active { background: #0f172a; color: #ffffff; border-color: #0f172a; }
            .ppb-mhs-page-btn.is-disabled { opacity: 0.45; pointer-events: none; }
            .ppb-mhs-mobile-cards { display: none; }
            .ppb-mhs-mcard { border: 1px solid #e2e8f0; border-radius: 10px; background: #ffffff; padding: 14px; display: flex; flex-direction: column; gap: 10px; }
            .ppb-mhs-mcard-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; border-bottom: 1px solid #f1f5f9; padding-bottom: 10px; }
            .ppb-mhs-mcard-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px 12px; font-size: 12px; }
            .ppb-mhs-mcard-item { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
            .ppb-mhs-mcard-item.is-full { grid-column: 1 / -1; }
            .ppb-mhs-mcard-lbl { font-size: 10.5px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.03em; color: #64748b; }
            .ppb-mhs-mcard-val { color: #0f172a; word-break: break-word; }
            .ppb-mhs-mcard-foot { display: flex; justify-content: flex-end; padding-top: 8px; border-top: 1px solid #f1f5f9; }
            .ppb-mhs-table tbody tr.ppb-mhs-row { cursor: pointer; transition: background-color 0.15s ease; }
            .ppb-mhs-table tbody tr.ppb-mhs-row.is-selected td,
            .ppb-mhs-table tbody tr.ppb-mhs-row.is-selected td.ppb-mhs-sticky-1,
            .ppb-mhs-table tbody tr.ppb-mhs-row.is-selected td.ppb-mhs-sticky-2 { background: #eff6ff !important; }
            .ppb-mhs-mcard.ppb-mhs-row { cursor: pointer; transition: border-color 0.15s ease, box-shadow 0.15s ease; }
            .ppb-mhs-mcard.ppb-mhs-row.is-selected { border-color: #2563eb; box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.15); }
            .ppb-mhs-drawer-backdrop { position: fixed; inset: 0; background: rgba(15, 23, 42, 0.42); backdrop-filter: blur(2px); z-index: 99990; opacity: 0; visibility: hidden; transition: opacity 0.22s ease, visibility 0.22s ease; }
            .ppb-mhs-drawer-backdrop.is-open { opacity: 1; visibility: visible; }
            .ppb-mhs-drawer { position: fixed; top: 32px; right: 0; bottom: 0; width: 460px; max-width: 100vw; background: #ffffff; border-left: 1px solid #e2e8f0; box-shadow: -12px 0 32px rgba(15, 23, 42, 0.16); z-index: 99991; display: flex; flex-direction: column; transform: translateX(100%); transition: transform 0.26s cubic-bezier(0.16, 1, 0.3, 1); }
            .ppb-mhs-drawer.is-open { transform: translateX(0); }
            @media (max-width: 782px) { .ppb-mhs-drawer { top: 46px; width: 100vw; } }
            .ppb-mhs-drawer-head { padding: 16px 20px; border-bottom: 1px solid #e2e8f0; display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; background: #f8fafc; }
            .ppb-mhs-drawer-actions { padding: 12px 20px; border-bottom: 1px solid #e2e8f0; display: flex; gap: 8px; align-items: center; justify-content: space-between; background: #ffffff; }
            .ppb-mhs-drawer-body { padding: 16px 20px 24px; overflow-y: auto; flex: 1; }
            .ppb-mhs-drawer-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
            .ppb-mhs-drawer-grid .is-full { grid-column: 1 / -1; }
            .ppb-mhs-modal-backdrop { position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); backdrop-filter: blur(2px); z-index: 100000; display: flex; align-items: center; justify-content: center; padding: 16px; opacity: 0; visibility: hidden; transition: opacity 0.18s ease, visibility 0.18s ease; }
            .ppb-mhs-modal-backdrop.is-open { opacity: 1; visibility: visible; }
            .ppb-mhs-modal { width: 100%; max-width: 420px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 20px 40px rgba(15, 23, 42, 0.25); padding: 20px; transform: scale(0.95); transition: transform 0.18s cubic-bezier(0.16, 1, 0.3, 1); }
            .ppb-mhs-modal-backdrop.is-open .ppb-mhs-modal { transform: scale(1); }
            @media (max-width: 782px) {
                .ppb-mhs-desktop-only { display: none !important; }
                .ppb-mhs-mobile-cards { display: flex; flex-direction: column; gap: 12px; padding: 12px; }
            }
        </style>

        <div class="ppb-sc-page-header">
            <div>
                <span class="ppb-sc-page-kicker">Direktori Persuratan Mahasiswa</span>
                <h1 class="ppb-sc-page-title">🎓 Master Data Mahasiswa (NIM)</h1>
                <p class="ppb-sc-page-desc">Kelola basis data NIM mahasiswa untuk validasi persuratan, demografi survey, dan tracking kelulusan.</p>
            </div>
            <div class="ppb-sc-page-actions">
                <a href="<?php echo esc_url(admin_url('admin.php?page=ppb-nomor-surat')); ?>" class="ppb-sc-btn ppb-sc-btn-gold">📨 Buka Permintaan Nomor Surat &rarr;</a>
            </div>
        </div>

        <?php if ($notice !== '') : ?>
            <div class="notice notice-<?php echo $notice_type === 'error' ? 'error' : 'success'; ?> is-dismissible">
                <p><?php echo esc_html($notice); ?></p>
            </div>
        <?php endif; ?>

        <div class="ppb-sc-kpi-grid" style="margin-bottom:16px;">
            <div class="ppb-sc-kpi-card is-primary">
                <div class="ppb-sc-kpi-label">Total Mahasiswa Terdata</div>
                <div class="ppb-sc-kpi-value"><?php echo (int) $m_total_all; ?></div>
                <div class="ppb-sc-kpi-sub">Jenjang S1 / S2 / S3</div>
            </div>
            <div class="ppb-sc-kpi-card">
                <div class="ppb-sc-kpi-label">Mahasiswa Berstatus Aktif</div>
                <div class="ppb-sc-kpi-value" style="color:var(--shadcn-success);"><?php echo (int) $m_total_act; ?></div>
                <div class="ppb-sc-kpi-sub">Terverifikasi untuk pengajuan surat</div>
            </div>
        </div>

        <!-- Action Buttons: Import, Tambah, Export -->
        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px;align-items:center;">
            <button type="button" id="ppb-mhs-btn-import" class="ppb-sc-btn ppb-sc-btn-primary" onclick="ppbMhsTogglePanel('import')">📥 Import Massal (.xlsx / .csv)</button>
            <button type="button" id="ppb-mhs-btn-single" class="ppb-sc-btn ppb-sc-btn-outline" onclick="ppbMhsTogglePanel('single')">➕ Tambah / Edit 1 Mahasiswa</button>
            <a href="<?php echo esc_url(add_query_arg('ppb_mhs_export', 'xlsx', $m_exp_url)); ?>" class="ppb-sc-btn ppb-sc-btn-outline">📤 Export Semua (.xlsx)</a>
        </div>

        <!-- Panel Import (tersembunyi secara default) -->
        <div id="ppb-mhs-panel-import" class="ppb-sc-card" style="display:none;margin-bottom:18px;">
            <div class="ppb-sc-card-header">
                <div>
                    <h3 class="ppb-sc-card-title">📥 Import Massal Data Mahasiswa (.xlsx / .csv)</h3>
                    <p class="ppb-sc-card-desc">Mendukung file Master 21 kolom (<code>NIM</code>, <code>Nama Lengkap</code>, <code>Jenjang</code>, <code>Angkatan</code>, <code>Status</code>, demografi, kontak, &amp; kelulusan) maupun template ringkas 5 kolom. Jika ditemukan <strong>NIM yang sama</strong>, data lama otomatis diperbarui tanpa membuat duplikat.</p>
                </div>
                <button type="button" class="ppb-sc-btn ppb-sc-btn-ghost ppb-sc-btn-sm" onclick="ppbMhsTogglePanel('import')">✕ Tutup</button>
            </div>
            <div class="ppb-sc-card-body ppb-sc-stack">
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <a href="<?php echo esc_url(add_query_arg('ppb_mhs_export', 'template', $m_exp_url)); ?>" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm">⬇️ Unduh Template .xlsx</a>
                    <a href="<?php echo esc_url(add_query_arg('ppb_mhs_export', 'xlsx', $m_exp_url)); ?>" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm">📤 Export Semua (.xlsx)</a>
                </div>
                <form method="post" enctype="multipart/form-data" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                    <?php wp_nonce_field('ppb_mhs_admin_action', 'ppb_mhs_admin_nonce'); ?>
                    <input type="hidden" name="ppb_mhs_action" value="import_mhs_excel">
                    <input type="file" name="mhs_excel_file" accept=".xlsx,.csv" required class="ppb-sc-input" style="flex:1;min-width:220px;">
                    <button type="submit" class="ppb-sc-btn ppb-sc-btn-primary">⬆️ Upload &amp; Import</button>
                </form>
            </div>
        </div>

        <!-- Panel Tambah / Edit Satuan (tersembunyi secara default) -->
        <div id="ppb-mhs-panel-single" class="ppb-sc-card" style="display:none;margin-bottom:18px;">
            <div class="ppb-sc-card-header">
                <div>
                    <h3 class="ppb-sc-card-title">➕ Tambah / Perbarui 1 Mahasiswa</h3>
                    <p class="ppb-sc-card-desc">Jika NIM sudah ada, data nama/jenjang/angkatan/status akan diperbarui.</p>
                </div>
                <button type="button" class="ppb-sc-btn ppb-sc-btn-ghost ppb-sc-btn-sm" onclick="ppbMhsTogglePanel('single')">✕ Tutup</button>
            </div>
            <div class="ppb-sc-card-body">
                <form method="post" class="ppb-sc-grid-2">
                    <?php wp_nonce_field('ppb_mhs_admin_action', 'ppb_mhs_admin_nonce'); ?>
                    <input type="hidden" name="ppb_mhs_action" value="save_mhs_single">
                    <div class="ppb-sc-field">
                        <label class="ppb-sc-field-label">NIM *</label>
                        <input type="text" name="m_nim" required placeholder="NIM *" class="ppb-sc-input ppb-sc-mono">
                    </div>
                    <div class="ppb-sc-field">
                        <label class="ppb-sc-field-label">Nama Lengkap *</label>
                        <input type="text" name="m_nama" required placeholder="Nama Lengkap *" class="ppb-sc-input">
                    </div>
                    <div class="ppb-sc-field">
                        <label class="ppb-sc-field-label">Jenjang</label>
                        <select name="m_jenjang" class="ppb-sc-select">
                            <option value="s1">S1</option>
                            <option value="s2">S2</option>
                            <option value="s3">S3</option>
                        </select>
                    </div>
                    <div class="ppb-sc-field">
                        <label class="ppb-sc-field-label">Angkatan</label>
                        <input type="number" name="m_angkatan" placeholder="mis. 2023" class="ppb-sc-input">
                    </div>
                    <div class="ppb-sc-field">
                        <label class="ppb-sc-field-label">Status</label>
                        <select name="m_status" class="ppb-sc-select">
                            <option value="aktif">Aktif</option>
                            <option value="cuti">Cuti</option>
                            <option value="lulus">Lulus</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                    <div class="ppb-sc-field" style="justify-content:flex-end;">
                        <button type="submit" class="ppb-sc-btn ppb-sc-btn-primary" style="width:100%;">💾 Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <script>
        function ppbMhsTogglePanel(which) {
            var pImp = document.getElementById('ppb-mhs-panel-import');
            var pSng = document.getElementById('ppb-mhs-panel-single');
            if (!pImp || !pSng) return;
            if (which === 'import') {
                var show = (pImp.style.display === 'none' || pImp.style.display === '');
                pImp.style.display = show ? 'block' : 'none';
                pSng.style.display = 'none';
            } else if (which === 'single') {
                var showS = (pSng.style.display === 'none' || pSng.style.display === '');
                pSng.style.display = showS ? 'block' : 'none';
                pImp.style.display = 'none';
            }
        }
        </script>

        <!-- Filter Mahasiswa -->
        <form method="get" class="ppb-sc-toolbar">
            <input type="hidden" name="page" value="ppb-master-mahasiswa">
            <select name="m_jenjang" class="ppb-sc-select" style="width:auto;">
                <option value="">Semua Jenjang</option>
                <option value="s1" <?php selected($m_jenjang, 's1'); ?>>S1</option>
                <option value="s2" <?php selected($m_jenjang, 's2'); ?>>S2</option>
                <option value="s3" <?php selected($m_jenjang, 's3'); ?>>S3</option>
            </select>
            <select name="m_angkatan" class="ppb-sc-select" style="width:auto;">
                <option value="">Semua Angkatan</option>
                <?php foreach ($m_angkatan_opts as $ang_opt) : ?>
                    <option value="<?php echo (int) $ang_opt; ?>" <?php selected($m_angkatan, (int) $ang_opt); ?>><?php echo (int) $ang_opt; ?></option>
                <?php endforeach; ?>
            </select>
            <select name="m_status" class="ppb-sc-select" style="width:auto;">
                <option value="">Semua Status</option>
                <option value="aktif" <?php selected($m_status, 'aktif'); ?>>Aktif</option>
                <option value="cuti" <?php selected($m_status, 'cuti'); ?>>Cuti</option>
                <option value="lulus" <?php selected($m_status, 'lulus'); ?>>Lulus</option>
                <option value="nonaktif" <?php selected($m_status, 'nonaktif'); ?>>Nonaktif</option>
            </select>
            <select name="m_per_page" class="ppb-sc-select" style="width:auto;">
                <option value="25" <?php selected($m_per_page, 25); ?>>25 / hal</option>
                <option value="50" <?php selected($m_per_page, 50); ?>>50 / hal</option>
                <option value="100" <?php selected($m_per_page, 100); ?>>100 / hal</option>
            </select>
            <input type="search" name="m_s" value="<?php echo esc_attr($m_search); ?>" placeholder="Cari NIM, Nama, Email, atau Sekolah..." class="ppb-sc-input" style="flex:1;min-width:220px;">
            <button type="submit" class="ppb-sc-btn ppb-sc-btn-primary">Filter</button>
            <a href="<?php echo esc_url(admin_url('admin.php?page=ppb-master-mahasiswa')); ?>" class="ppb-sc-btn ppb-sc-btn-outline">Reset</a>
        </form>

        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;font-size:12px;color:#64748b;">
            <span>💡 Klik nama atau bagian mana saja pada baris mahasiswa untuk membuka panel <strong>Edit / Hapus</strong> di sebelah kanan.</span>
        </div>

        <div class="ppb-mhs-card-wrap">
            <!-- Desktop Table with Frozen NIM & Nama -->
            <div class="ppb-mhs-scroll-wrap ppb-mhs-desktop-only">
                <table class="ppb-mhs-table">
                    <thead>
                        <tr>
                            <th class="ppb-mhs-sticky-1">NIM</th>
                            <th class="ppb-mhs-sticky-2">Nama Lengkap</th>
                            <th>Jenjang</th>
                            <th>Angkatan</th>
                            <th>Status</th>
                            <th>JK</th>
                            <th>Tempat Lahir</th>
                            <th>Tanggal Lahir</th>
                            <th>Agama</th>
                            <th>Email</th>
                            <th>No HP</th>
                            <th>Alamat</th>
                            <th>Asal Sekolah</th>
                            <th>Jurusan Sekolah</th>
                            <th>Thn Lulus SMA</th>
                            <th>Jalur Masuk</th>
                            <th>Sem. Awal</th>
                            <th>Batas Studi</th>
                            <th>Tgl Lulus</th>
                            <th>No. SK Kelulusan</th>
                            <th>No. Seri Ijazah</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($m_rows)) : ?>
                        <tr><td colspan="21"><div class="ppb-sc-empty-state">Belum ada data mahasiswa. Silakan impor melalui Excel (.xlsx/.csv) atau tambah manual di atas.</div></td></tr>
                    <?php else : foreach ($m_rows as $mr) :
                        $mr_json = wp_json_encode([
                            'id'                  => (int) $mr['id'],
                            'nim'                 => (string) $mr['nim'],
                            'nama'                => (string) $mr['nama'],
                            'jenjang'             => (string) ($mr['jenjang'] ?: 's1'),
                            'angkatan'            => !empty($mr['angkatan']) ? (string) (int) $mr['angkatan'] : '',
                            'status'              => (string) ($mr['status'] ?: 'aktif'),
                            'jenis_kelamin'       => (string) ($mr['jenis_kelamin'] ?? ''),
                            'tempat_lahir'        => (string) ($mr['tempat_lahir'] ?? ''),
                            'tgl_lahir'           => (string) ($mr['tgl_lahir'] ?? ''),
                            'agama'               => (string) ($mr['agama'] ?? ''),
                            'email'               => (string) ($mr['email'] ?? ''),
                            'no_hp'               => (string) ($mr['no_hp'] ?? ''),
                            'alamat'              => (string) ($mr['alamat'] ?? ''),
                            'nama_sekolah'        => (string) ($mr['nama_sekolah'] ?? ''),
                            'jurusan_sekolah'     => (string) ($mr['jurusan_sekolah'] ?? ''),
                            'tahun_lulus_sekolah' => !empty($mr['tahun_lulus_sekolah']) ? (string) (int) $mr['tahun_lulus_sekolah'] : '',
                            'jalur_penerimaan'    => (string) ($mr['jalur_penerimaan'] ?? ''),
                            'semester_awal'       => (string) ($mr['semester_awal'] ?? ''),
                            'batas_studi'         => (string) ($mr['batas_studi'] ?? ''),
                            'tgl_lulus'           => (string) ($mr['tgl_lulus'] ?? ''),
                            'nomor_sk_kelulusan'  => (string) ($mr['nomor_sk_kelulusan'] ?? ''),
                            'nomor_seri_ijazah'   => (string) ($mr['nomor_seri_ijazah'] ?? ''),
                        ]);
                    ?>
                        <tr class="ppb-mhs-row" data-mhs="<?php echo esc_attr($mr_json); ?>" onclick="ppbMhsOpenDrawer(this)">
                            <td class="ppb-mhs-sticky-1"><code class="ppb-sc-mono"><?php echo esc_html($mr['nim']); ?></code></td>
                            <td class="ppb-mhs-sticky-2" title="<?php echo esc_attr($mr['nama']); ?>"><strong><?php echo esc_html($mr['nama']); ?></strong></td>
                            <td><span class="ppb-sc-badge"><?php echo esc_html(strtoupper((string) $mr['jenjang'])); ?></span></td>
                            <td><?php echo !empty($mr['angkatan']) ? (int) $mr['angkatan'] : '-'; ?></td>
                            <td>
                                <?php if ($mr['status'] === 'aktif') : ?>
                                    <span class="ppb-sc-badge-success">Aktif</span>
                                <?php else : ?>
                                    <span class="ppb-sc-badge"><?php echo esc_html(ucfirst((string) $mr['status'])); ?></span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo !empty($mr['jenis_kelamin']) ? esc_html($mr['jenis_kelamin']) : '-'; ?></td>
                            <td><?php echo !empty($mr['tempat_lahir']) ? esc_html($mr['tempat_lahir']) : '-'; ?></td>
                            <td><span class="ppb-sc-mono"><?php echo !empty($mr['tgl_lahir']) ? esc_html($mr['tgl_lahir']) : '-'; ?></span></td>
                            <td><?php echo !empty($mr['agama']) ? esc_html($mr['agama']) : '-'; ?></td>
                            <td><?php echo !empty($mr['email']) ? esc_html($mr['email']) : '-'; ?></td>
                            <td><span class="ppb-sc-mono"><?php echo !empty($mr['no_hp']) ? esc_html($mr['no_hp']) : '-'; ?></span></td>
                            <td class="ppb-mhs-cell-wrap"><?php echo !empty($mr['alamat']) ? esc_html($mr['alamat']) : '-'; ?></td>
                            <td class="ppb-mhs-cell-wrap"><?php echo !empty($mr['nama_sekolah']) ? esc_html($mr['nama_sekolah']) : '-'; ?></td>
                            <td><?php echo !empty($mr['jurusan_sekolah']) ? esc_html($mr['jurusan_sekolah']) : '-'; ?></td>
                            <td><?php echo !empty($mr['tahun_lulus_sekolah']) ? (int) $mr['tahun_lulus_sekolah'] : '-'; ?></td>
                            <td><?php echo !empty($mr['jalur_penerimaan']) ? esc_html($mr['jalur_penerimaan']) : '-'; ?></td>
                            <td><span class="ppb-sc-mono"><?php echo !empty($mr['semester_awal']) ? esc_html($mr['semester_awal']) : '-'; ?></span></td>
                            <td><span class="ppb-sc-mono"><?php echo !empty($mr['batas_studi']) ? esc_html($mr['batas_studi']) : '-'; ?></span></td>
                            <td><span class="ppb-sc-mono"><?php echo !empty($mr['tgl_lulus']) ? esc_html($mr['tgl_lulus']) : '-'; ?></span></td>
                            <td><span class="ppb-sc-mono"><?php echo !empty($mr['nomor_sk_kelulusan']) ? esc_html($mr['nomor_sk_kelulusan']) : '-'; ?></span></td>
                            <td><span class="ppb-sc-mono"><?php echo !empty($mr['nomor_seri_ijazah']) ? esc_html($mr['nomor_seri_ijazah']) : '-'; ?></span></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Mobile Card View -->
            <div class="ppb-mhs-mobile-cards">
                <?php if (empty($m_rows)) : ?>
                    <div class="ppb-sc-empty-state">Belum ada data mahasiswa. Silakan impor melalui Excel (.xlsx/.csv) atau tambah manual di atas.</div>
                <?php else : foreach ($m_rows as $mr) :
                    $mr_json = wp_json_encode([
                        'id'                  => (int) $mr['id'],
                        'nim'                 => (string) $mr['nim'],
                        'nama'                => (string) $mr['nama'],
                        'jenjang'             => (string) ($mr['jenjang'] ?: 's1'),
                        'angkatan'            => !empty($mr['angkatan']) ? (string) (int) $mr['angkatan'] : '',
                        'status'              => (string) ($mr['status'] ?: 'aktif'),
                        'jenis_kelamin'       => (string) ($mr['jenis_kelamin'] ?? ''),
                        'tempat_lahir'        => (string) ($mr['tempat_lahir'] ?? ''),
                        'tgl_lahir'           => (string) ($mr['tgl_lahir'] ?? ''),
                        'agama'               => (string) ($mr['agama'] ?? ''),
                        'email'               => (string) ($mr['email'] ?? ''),
                        'no_hp'               => (string) ($mr['no_hp'] ?? ''),
                        'alamat'              => (string) ($mr['alamat'] ?? ''),
                        'nama_sekolah'        => (string) ($mr['nama_sekolah'] ?? ''),
                        'jurusan_sekolah'     => (string) ($mr['jurusan_sekolah'] ?? ''),
                        'tahun_lulus_sekolah' => !empty($mr['tahun_lulus_sekolah']) ? (string) (int) $mr['tahun_lulus_sekolah'] : '',
                        'jalur_penerimaan'    => (string) ($mr['jalur_penerimaan'] ?? ''),
                        'semester_awal'       => (string) ($mr['semester_awal'] ?? ''),
                        'batas_studi'         => (string) ($mr['batas_studi'] ?? ''),
                        'tgl_lulus'           => (string) ($mr['tgl_lulus'] ?? ''),
                        'nomor_sk_kelulusan'  => (string) ($mr['nomor_sk_kelulusan'] ?? ''),
                        'nomor_seri_ijazah'   => (string) ($mr['nomor_seri_ijazah'] ?? ''),
                    ]);
                ?>
                    <div class="ppb-mhs-mcard ppb-mhs-row" data-mhs="<?php echo esc_attr($mr_json); ?>" onclick="ppbMhsOpenDrawer(this)">
                        <div class="ppb-mhs-mcard-head">
                            <div>
                                <code class="ppb-sc-mono" style="font-size:12px;"><?php echo esc_html($mr['nim']); ?></code>
                                <div style="font-weight:700;font-size:14.5px;color:#0f172a;margin-top:2px;"><?php echo esc_html($mr['nama']); ?></div>
                                <div style="font-size:11.5px;color:#64748b;margin-top:2px;">
                                    <?php echo esc_html(strtoupper((string) $mr['jenjang'])); ?>
                                    <?php echo !empty($mr['angkatan']) ? ' • Angkatan ' . (int) $mr['angkatan'] : ''; ?>
                                    <?php echo !empty($mr['jenis_kelamin']) ? ' • ' . esc_html($mr['jenis_kelamin']) : ''; ?>
                                </div>
                            </div>
                            <div>
                                <?php if ($mr['status'] === 'aktif') : ?>
                                    <span class="ppb-sc-badge-success">Aktif</span>
                                <?php else : ?>
                                    <span class="ppb-sc-badge"><?php echo esc_html(ucfirst((string) $mr['status'])); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Informasi Penting (tampil awal) -->
                        <div class="ppb-mhs-mcard-grid">
                            <div class="ppb-mhs-mcard-item">
                                <span class="ppb-mhs-mcard-lbl">No HP</span>
                                <span class="ppb-mhs-mcard-val ppb-sc-mono"><?php echo !empty($mr['no_hp']) ? esc_html($mr['no_hp']) : '-'; ?></span>
                            </div>
                            <div class="ppb-mhs-mcard-item">
                                <span class="ppb-mhs-mcard-lbl">Jalur Masuk</span>
                                <span class="ppb-mhs-mcard-val"><?php echo !empty($mr['jalur_penerimaan']) ? esc_html($mr['jalur_penerimaan']) : '-'; ?></span>
                            </div>
                            <div class="ppb-mhs-mcard-item is-full">
                                <span class="ppb-mhs-mcard-lbl">Email</span>
                                <span class="ppb-mhs-mcard-val"><?php echo !empty($mr['email']) ? esc_html($mr['email']) : '-'; ?></span>
                            </div>
                        </div>

                        <!-- Informasi Lengkap (memanjang saat diklik Lihat Selengkapnya) -->
                        <div class="ppb-mhs-mcard-extra" style="display:none;padding-top:8px;border-top:1px dashed #e2e8f0;">
                            <div class="ppb-mhs-mcard-grid">
                                <div class="ppb-mhs-mcard-item">
                                    <span class="ppb-mhs-mcard-lbl">Tempat / Tgl Lahir</span>
                                    <span class="ppb-mhs-mcard-val"><?php echo esc_html(trim(($mr['tempat_lahir'] ?? '') . (!empty($mr['tgl_lahir']) ? ', ' . $mr['tgl_lahir'] : '')) ?: '-'); ?></span>
                                </div>
                                <div class="ppb-mhs-mcard-item">
                                    <span class="ppb-mhs-mcard-lbl">Agama</span>
                                    <span class="ppb-mhs-mcard-val"><?php echo !empty($mr['agama']) ? esc_html($mr['agama']) : '-'; ?></span>
                                </div>
                                <div class="ppb-mhs-mcard-item is-full">
                                    <span class="ppb-mhs-mcard-lbl">Alamat</span>
                                    <span class="ppb-mhs-mcard-val"><?php echo !empty($mr['alamat']) ? esc_html($mr['alamat']) : '-'; ?></span>
                                </div>
                                <div class="ppb-mhs-mcard-item is-full">
                                    <span class="ppb-mhs-mcard-lbl">Asal Sekolah</span>
                                    <span class="ppb-mhs-mcard-val">
                                        <?php
                                        $sek_parts = array_filter([
                                            $mr['nama_sekolah'] ?? '',
                                            $mr['jurusan_sekolah'] ?? '',
                                            !empty($mr['tahun_lulus_sekolah']) ? 'Lulus ' . (int) $mr['tahun_lulus_sekolah'] : '',
                                        ]);
                                        echo !empty($sek_parts) ? esc_html(implode(' • ', $sek_parts)) : '-';
                                        ?>
                                    </span>
                                </div>
                                <div class="ppb-mhs-mcard-item">
                                    <span class="ppb-mhs-mcard-lbl">Sem. Awal</span>
                                    <span class="ppb-mhs-mcard-val ppb-sc-mono"><?php echo !empty($mr['semester_awal']) ? esc_html($mr['semester_awal']) : '-'; ?></span>
                                </div>
                                <div class="ppb-mhs-mcard-item">
                                    <span class="ppb-mhs-mcard-lbl">Batas Studi</span>
                                    <span class="ppb-mhs-mcard-val ppb-sc-mono"><?php echo !empty($mr['batas_studi']) ? esc_html($mr['batas_studi']) : '-'; ?></span>
                                </div>
                                <?php if (!empty($mr['tgl_lulus']) || !empty($mr['nomor_sk_kelulusan']) || !empty($mr['nomor_seri_ijazah'])) : ?>
                                    <div class="ppb-mhs-mcard-item is-full" style="background:#f8fafc;padding:8px;border-radius:6px;border:1px solid #e2e8f0;">
                                        <span class="ppb-mhs-mcard-lbl">Data Kelulusan</span>
                                        <span class="ppb-mhs-mcard-val" style="font-size:11.5px;">
                                            Tgl Lulus: <strong><?php echo esc_html($mr['tgl_lulus'] ?: '-'); ?></strong><br>
                                            No. SK: <?php echo esc_html($mr['nomor_sk_kelulusan'] ?: '-'); ?><br>
                                            No. Seri Ijazah: <?php echo esc_html($mr['nomor_seri_ijazah'] ?: '-'); ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="ppb-mhs-mcard-foot" style="justify-content:space-between;align-items:center;">
                            <button type="button" class="ppb-sc-btn ppb-sc-btn-ghost ppb-sc-btn-sm" style="padding:4px 8px;font-size:11.5px;" onclick="ppbMhsToggleCard(this, event)">▾ Lihat Selengkapnya</button>
                            <span style="font-size:11px;color:#2563eb;font-weight:600;">✏️ Edit / Hapus &rarr;</span>
                        </div>
                    </div>
                <?php endforeach; endif; ?>
            </div>

            <!-- Pagination Bar -->
            <?php
            $m_show_from = $m_total_filtered > 0 ? ($m_offset + 1) : 0;
            $m_show_to   = min($m_offset + count($m_rows), $m_total_filtered);
            ?>
            <div class="ppb-mhs-pagination">
                <div class="ppb-mhs-page-info">
                    Menampilkan <strong><?php echo (int) $m_show_from; ?>–<?php echo (int) $m_show_to; ?></strong> dari <strong><?php echo number_format_i18n($m_total_filtered); ?></strong> mahasiswa
                    (Halaman <?php echo (int) $m_page; ?> / <?php echo (int) $m_total_pages; ?>)
                </div>
                <?php if ($m_total_pages > 1) : ?>
                    <div class="ppb-mhs-page-links">
                        <a href="<?php echo esc_url(add_query_arg('m_page', max(1, $m_page - 1), $m_base_page_url)); ?>" class="ppb-mhs-page-btn <?php echo $m_page <= 1 ? 'is-disabled' : ''; ?>">&lsaquo; Prev</a>
                        <?php
                        $start_p = max(1, $m_page - 2);
                        $end_p   = min($m_total_pages, $m_page + 2);
                        if ($start_p > 1) {
                            echo '<a href="' . esc_url(add_query_arg('m_page', 1, $m_base_page_url)) . '" class="ppb-mhs-page-btn">1</a>';
                            if ($start_p > 2) echo '<span style="padding:0 4px;color:#64748b;">&hellip;</span>';
                        }
                        for ($p_i = $start_p; $p_i <= $end_p; $p_i++) {
                            $cls = $p_i === $m_page ? 'is-active' : '';
                            echo '<a href="' . esc_url(add_query_arg('m_page', $p_i, $m_base_page_url)) . '" class="ppb-mhs-page-btn ' . esc_attr($cls) . '">' . (int) $p_i . '</a>';
                        }
                        if ($end_p < $m_total_pages) {
                            if ($end_p < $m_total_pages - 1) echo '<span style="padding:0 4px;color:#64748b;">&hellip;</span>';
                            echo '<a href="' . esc_url(add_query_arg('m_page', $m_total_pages, $m_base_page_url)) . '" class="ppb-mhs-page-btn">' . (int) $m_total_pages . '</a>';
                        }
                        ?>
                        <a href="<?php echo esc_url(add_query_arg('m_page', min($m_total_pages, $m_page + 1), $m_base_page_url)); ?>" class="ppb-mhs-page-btn <?php echo $m_page >= $m_total_pages ? 'is-disabled' : ''; ?>">Next &rsaquo;</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Slide-over Drawer (kanan) untuk Edit & Hapus Mahasiswa -->
        <div id="ppb-mhs-drawer-backdrop" class="ppb-mhs-drawer-backdrop" onclick="ppbMhsCloseDrawer()"></div>
        <aside id="ppb-mhs-drawer" class="ppb-mhs-drawer" aria-hidden="true">
            <div class="ppb-mhs-drawer-head">
                <div>
                    <code id="ppb-drw-nim-badge" class="ppb-sc-mono" style="font-size:12px;">-</code>
                    <h3 id="ppb-drw-title" style="margin:4px 0 2px;font-size:16px;font-weight:700;color:#0f172a;">Detail Mahasiswa</h3>
                    <div id="ppb-drw-subtitle" style="font-size:12px;color:#64748b;">-</div>
                </div>
                <button type="button" class="ppb-sc-btn ppb-sc-btn-ghost ppb-sc-btn-sm" onclick="ppbMhsCloseDrawer()" aria-label="Tutup panel">✕</button>
            </div>
            <div class="ppb-mhs-drawer-actions">
                <span style="font-size:12px;font-weight:600;color:#334155;">✏️ Edit Data Mahasiswa</span>
                <button type="button" class="ppb-sc-btn ppb-sc-btn-danger ppb-sc-btn-sm" onclick="ppbMhsOpenDeleteModal()">🗑️ Hapus Mahasiswa</button>
            </div>
            <div class="ppb-mhs-drawer-body">
                <form id="ppb-drw-edit-form" method="post" class="ppb-mhs-drawer-grid">
                    <?php wp_nonce_field('ppb_mhs_admin_action', 'ppb_mhs_admin_nonce'); ?>
                    <input type="hidden" name="ppb_mhs_action" value="save_mhs_single">
                    <input type="hidden" name="m_nim" id="ppb-drw-nim">

                    <div class="ppb-sc-field is-full">
                        <label class="ppb-sc-field-label">Nama Lengkap *</label>
                        <input type="text" name="m_nama" id="ppb-drw-nama" required class="ppb-sc-input">
                    </div>
                    <div class="ppb-sc-field">
                        <label class="ppb-sc-field-label">Jenjang</label>
                        <select name="m_jenjang" id="ppb-drw-jenjang" class="ppb-sc-select">
                            <option value="s1">S1</option>
                            <option value="s2">S2</option>
                            <option value="s3">S3</option>
                        </select>
                    </div>
                    <div class="ppb-sc-field">
                        <label class="ppb-sc-field-label">Angkatan</label>
                        <input type="number" name="m_angkatan" id="ppb-drw-angkatan" class="ppb-sc-input">
                    </div>
                    <div class="ppb-sc-field">
                        <label class="ppb-sc-field-label">Status</label>
                        <select name="m_status" id="ppb-drw-status" class="ppb-sc-select">
                            <option value="aktif">Aktif</option>
                            <option value="cuti">Cuti</option>
                            <option value="lulus">Lulus</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                    <div class="ppb-sc-field">
                        <label class="ppb-sc-field-label">Jenis Kelamin</label>
                        <select name="m_jenis_kelamin" id="ppb-drw-jk" class="ppb-sc-select">
                            <option value="">-</option>
                            <option value="L">L (Laki-laki)</option>
                            <option value="P">P (Perempuan)</option>
                        </select>
                    </div>
                    <div class="ppb-sc-field">
                        <label class="ppb-sc-field-label">Tempat Lahir</label>
                        <input type="text" name="m_tempat_lahir" id="ppb-drw-tmp" class="ppb-sc-input">
                    </div>
                    <div class="ppb-sc-field">
                        <label class="ppb-sc-field-label">Tanggal Lahir</label>
                        <input type="text" name="m_tgl_lahir" id="ppb-drw-tgl" placeholder="YYYY-MM-DD" class="ppb-sc-input ppb-sc-mono">
                    </div>
                    <div class="ppb-sc-field">
                        <label class="ppb-sc-field-label">Agama</label>
                        <input type="text" name="m_agama" id="ppb-drw-agama" class="ppb-sc-input">
                    </div>
                    <div class="ppb-sc-field">
                        <label class="ppb-sc-field-label">No HP</label>
                        <input type="text" name="m_no_hp" id="ppb-drw-hp" class="ppb-sc-input ppb-sc-mono">
                    </div>
                    <div class="ppb-sc-field is-full">
                        <label class="ppb-sc-field-label">Email</label>
                        <input type="email" name="m_email" id="ppb-drw-email" class="ppb-sc-input">
                    </div>
                    <div class="ppb-sc-field is-full">
                        <label class="ppb-sc-field-label">Alamat</label>
                        <textarea name="m_alamat" id="ppb-drw-alamat" rows="2" class="ppb-sc-input"></textarea>
                    </div>
                    <div class="ppb-sc-field is-full">
                        <label class="ppb-sc-field-label">Asal Sekolah</label>
                        <input type="text" name="m_nama_sekolah" id="ppb-drw-sekolah" class="ppb-sc-input">
                    </div>
                    <div class="ppb-sc-field">
                        <label class="ppb-sc-field-label">Jurusan Sekolah</label>
                        <input type="text" name="m_jurusan_sekolah" id="ppb-drw-jurusan" class="ppb-sc-input">
                    </div>
                    <div class="ppb-sc-field">
                        <label class="ppb-sc-field-label">Thn Lulus SMA</label>
                        <input type="number" name="m_tahun_lulus_sekolah" id="ppb-drw-thn-sma" class="ppb-sc-input">
                    </div>
                    <div class="ppb-sc-field">
                        <label class="ppb-sc-field-label">Jalur Masuk</label>
                        <input type="text" name="m_jalur_penerimaan" id="ppb-drw-jalur" class="ppb-sc-input">
                    </div>
                    <div class="ppb-sc-field">
                        <label class="ppb-sc-field-label">Semester Awal</label>
                        <input type="text" name="m_semester_awal" id="ppb-drw-sem" class="ppb-sc-input ppb-sc-mono">
                    </div>
                    <div class="ppb-sc-field">
                        <label class="ppb-sc-field-label">Batas Studi</label>
                        <input type="text" name="m_batas_studi" id="ppb-drw-batas" class="ppb-sc-input ppb-sc-mono">
                    </div>
                    <div class="ppb-sc-field">
                        <label class="ppb-sc-field-label">Tanggal Lulus</label>
                        <input type="text" name="m_tgl_lulus" id="ppb-drw-tgl-lulus" placeholder="YYYY-MM-DD" class="ppb-sc-input ppb-sc-mono">
                    </div>
                    <div class="ppb-sc-field is-full">
                        <label class="ppb-sc-field-label">Nomor SK Kelulusan</label>
                        <input type="text" name="m_nomor_sk_kelulusan" id="ppb-drw-sk" class="ppb-sc-input ppb-sc-mono">
                    </div>
                    <div class="ppb-sc-field is-full">
                        <label class="ppb-sc-field-label">Nomor Seri Ijazah</label>
                        <input type="text" name="m_nomor_seri_ijazah" id="ppb-drw-ijazah" class="ppb-sc-input ppb-sc-mono">
                    </div>

                    <div class="is-full" style="display:flex;gap:8px;margin-top:6px;">
                        <button type="submit" class="ppb-sc-btn ppb-sc-btn-primary" style="flex:1;">💾 Simpan Perubahan</button>
                        <button type="button" class="ppb-sc-btn ppb-sc-btn-outline" onclick="ppbMhsCloseDrawer()">Batal</button>
                    </div>
                </form>
            </div>
        </aside>

        <!-- Popup Alert Konfirmasi Hapus -->
        <div id="ppb-mhs-delete-modal" class="ppb-mhs-modal-backdrop" role="dialog" aria-modal="true" aria-hidden="true">
            <div class="ppb-mhs-modal">
                <div style="display:flex;align-items:flex-start;gap:12px;">
                    <div style="width:38px;height:38px;border-radius:999px;background:#fee2e2;color:#dc2626;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;">⚠️</div>
                    <div>
                        <h4 style="margin:0 0 4px;font-size:15.5px;font-weight:700;color:#0f172a;">Hapus Data Mahasiswa?</h4>
                        <p id="ppb-del-msg" style="margin:0;font-size:13px;color:#475569;line-height:1.5;">Data mahasiswa yang dihapus tidak dapat dikembalikan.</p>
                    </div>
                </div>
                <form id="ppb-del-form" method="post" style="display:flex;justify-content:flex-end;gap:8px;margin-top:18px;">
                    <?php wp_nonce_field('ppb_mhs_admin_action', 'ppb_mhs_admin_nonce'); ?>
                    <input type="hidden" name="ppb_mhs_action" value="delete_mhs_row">
                    <input type="hidden" name="m_id" id="ppb-del-id" value="">
                    <button type="button" class="ppb-sc-btn ppb-sc-btn-outline" onclick="ppbMhsCloseDeleteModal()">Batal</button>
                    <button type="submit" class="ppb-sc-btn ppb-sc-btn-danger">🗑️ Ya, Hapus Permanen</button>
                </form>
            </div>
        </div>

        <script>
        function ppbMhsToggleCard(btn, e) {
            if (e && e.stopPropagation) e.stopPropagation();
            var card = btn.closest('.ppb-mhs-mcard');
            if (!card) return;
            var extra = card.querySelector('.ppb-mhs-mcard-extra');
            if (!extra) return;
            var isHidden = (extra.style.display === 'none' || extra.style.display === '');
            extra.style.display = isHidden ? 'block' : 'none';
            btn.textContent = isHidden ? '▴ Sembunyikan' : '▾ Lihat Selengkapnya';
        }
        var ppbMhsActiveData = null;
        function ppbMhsOpenDrawer(el) {
            if (!el) return;
            var raw = el.getAttribute('data-mhs');
            if (!raw) return;
            var d;
            try { d = JSON.parse(raw); } catch (e) { return; }
            ppbMhsActiveData = d;

            var prev = document.querySelectorAll('.ppb-mhs-row.is-selected');
            for (var i = 0; i < prev.length; i++) prev[i].classList.remove('is-selected');
            el.classList.add('is-selected');

            document.getElementById('ppb-drw-nim-badge').textContent = d.nim || '-';
            document.getElementById('ppb-drw-title').textContent = d.nama || 'Detail Mahasiswa';
            document.getElementById('ppb-drw-subtitle').textContent = (d.jenjang || 'S1').toUpperCase() + (d.angkatan ? ' • Angkatan ' + d.angkatan : '') + ' • ' + (d.status || 'aktif').toUpperCase();

            document.getElementById('ppb-drw-nim').value = d.nim || '';
            document.getElementById('ppb-drw-nama').value = d.nama || '';
            document.getElementById('ppb-drw-jenjang').value = d.jenjang || 's1';
            document.getElementById('ppb-drw-angkatan').value = d.angkatan || '';
            document.getElementById('ppb-drw-status').value = d.status || 'aktif';
            document.getElementById('ppb-drw-jk').value = d.jenis_kelamin || '';
            document.getElementById('ppb-drw-tmp').value = d.tempat_lahir || '';
            document.getElementById('ppb-drw-tgl').value = d.tgl_lahir || '';
            document.getElementById('ppb-drw-agama').value = d.agama || '';
            document.getElementById('ppb-drw-hp').value = d.no_hp || '';
            document.getElementById('ppb-drw-email').value = d.email || '';
            document.getElementById('ppb-drw-alamat').value = d.alamat || '';
            document.getElementById('ppb-drw-sekolah').value = d.nama_sekolah || '';
            document.getElementById('ppb-drw-jurusan').value = d.jurusan_sekolah || '';
            document.getElementById('ppb-drw-thn-sma').value = d.tahun_lulus_sekolah || '';
            document.getElementById('ppb-drw-jalur').value = d.jalur_penerimaan || '';
            document.getElementById('ppb-drw-sem').value = d.semester_awal || '';
            document.getElementById('ppb-drw-batas').value = d.batas_studi || '';
            document.getElementById('ppb-drw-tgl-lulus').value = d.tgl_lulus || '';
            document.getElementById('ppb-drw-sk').value = d.nomor_sk_kelulusan || '';
            document.getElementById('ppb-drw-ijazah').value = d.nomor_seri_ijazah || '';

            document.getElementById('ppb-mhs-drawer-backdrop').classList.add('is-open');
            document.getElementById('ppb-mhs-drawer').classList.add('is-open');
            document.getElementById('ppb-mhs-drawer').setAttribute('aria-hidden', 'false');
        }
        function ppbMhsCloseDrawer() {
            document.getElementById('ppb-mhs-drawer-backdrop').classList.remove('is-open');
            document.getElementById('ppb-mhs-drawer').classList.remove('is-open');
            document.getElementById('ppb-mhs-drawer').setAttribute('aria-hidden', 'true');
            var prev = document.querySelectorAll('.ppb-mhs-row.is-selected');
            for (var i = 0; i < prev.length; i++) prev[i].classList.remove('is-selected');
        }
        function ppbMhsOpenDeleteModal() {
            if (!ppbMhsActiveData) return;
            document.getElementById('ppb-del-id').value = ppbMhsActiveData.id || '';
            document.getElementById('ppb-del-msg').innerHTML = 'Anda yakin ingin menghapus data mahasiswa <strong>' + (ppbMhsActiveData.nama || '') + '</strong> (NIM: <code>' + (ppbMhsActiveData.nim || '') + '</code>)? Tindakan ini tidak dapat dibatalkan.';
            var modal = document.getElementById('ppb-mhs-delete-modal');
            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
        }
        function ppbMhsCloseDeleteModal() {
            var modal = document.getElementById('ppb-mhs-delete-modal');
            modal.classList.remove('is-open');
            modal.setAttribute('aria-hidden', 'true');
        }
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                var modal = document.getElementById('ppb-mhs-delete-modal');
                if (modal && modal.classList.contains('is-open')) {
                    ppbMhsCloseDeleteModal();
                } else {
                    ppbMhsCloseDrawer();
                }
            }
        });
        </script>
    </div>
    <?php
}
}
