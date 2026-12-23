<?php
/**
 * Module: PPB FIP UNM - SI-PADU-BK (Pendaftaran Ujian Proposal & Ujian Hasil)
 * Description: Meniru alur, daftar field, jumlah audiensi (6 Proposal / 10 Hasil), berkas Drive
 *              (struktur {angkatan}/{nim}_{nama}/ & nama {tahun}_{nim}_{jenis}_{judul40}.{ext}),
 *              status (menunggu_review / revisi / diterima + is_locked), Export CSV, dan
 *              Surat Keterangan Bukti SI-PADU-BK dari raisardhi/BK-Connect.
 *
 * Shortcode: [ppb_sipadu_portal]
 * Admin    : wp-admin/admin.php?page=ppb-sipadu-manager
 */

if (!defined('ABSPATH')) {
    exit;
}

define('PPB_SIPADU_DB_VERSION', '1.0.3');
define('PPB_SIPADU_ROLE_VERSION', '1.0.0');

if (file_exists(__DIR__ . '/ppb-sipadu-qr.php')) {
    require_once __DIR__ . '/ppb-sipadu-qr.php';
}

/* ========================================================================== */
/* 1. DATABASE, SETTINGS & HELPERS                                            */
/* ========================================================================== */

if (!function_exists('ppb_sipadu_admin_cap')) {
function ppb_sipadu_admin_cap() {
    // Least privilege: khusus Administrator & role Pengelola SI-PADU-BK (ppb_manage_sipadu).
    // Author/Contributor tidak dapat membaca PII mahasiswa atau mengekspor CSV.
    return apply_filters('ppb_sipadu_admin_cap', 'ppb_manage_sipadu');
}
}

if (!function_exists('ppb_sipadu_is_operator_only')) {
function ppb_sipadu_is_operator_only() {
    return is_user_logged_in()
        && current_user_can('ppb_manage_sipadu')
        && !current_user_can('manage_options');
}
}

if (!function_exists('ppb_sipadu_register_operator_role')) {
function ppb_sipadu_register_operator_role() {
    $admin = get_role('administrator');
    if ($admin && !$admin->has_cap('ppb_manage_sipadu')) {
        $admin->add_cap('ppb_manage_sipadu');
    }

    if (get_option('ppb_sipadu_role_version') === PPB_SIPADU_ROLE_VERSION && get_role('sipadu_operator')) {
        return;
    }

    $caps = [
        'read'              => true,
        'ppb_manage_sipadu' => true,
    ];
    $role = get_role('sipadu_operator');
    if (!$role) {
        add_role('sipadu_operator', 'Pengelola SI-PADU-BK', $caps);
    } else {
        foreach ($caps as $cap => $grant) {
            if ($grant && !$role->has_cap($cap)) {
                $role->add_cap($cap);
            }
        }
    }
    update_option('ppb_sipadu_role_version', PPB_SIPADU_ROLE_VERSION, false);
}
}
add_action('init', 'ppb_sipadu_register_operator_role', 5);

if (!function_exists('ppb_sipadu_register_operator_menu')) {
function ppb_sipadu_register_operator_menu() {
    if (!ppb_sipadu_is_operator_only()) {
        return;
    }

    $spd_pending = function_exists('ppb_sipadu_admin_pending_count') ? ppb_sipadu_admin_pending_count() : 0;
    $spd_badge   = $spd_pending > 0 ? ' <span class="awaiting-mod count-' . $spd_pending . '"><span class="pending-count">' . $spd_pending . '</span></span>' : '';

    add_menu_page(
        'SI-PADU-BK — Pendaftaran Ujian Proposal & Hasil',
        '🎓 SI-PADU-BK' . $spd_badge,
        'ppb_manage_sipadu',
        'ppb-sipadu-manager',
        'ppb_render_sipadu_admin_page',
        'dashicons-welcome-learn-more',
        26
    );

    // Sembunyikan menu WP-Admin lain yang tidak relevan bagi Pengelola SI-PADU-BK
    $hidden_menus = [
        'index.php',
        'edit.php',
        'upload.php',
        'edit-comments.php',
        'tools.php',
        'edit.php?post_type=page',
        'ppb-portal-hub',
    ];
    foreach ($hidden_menus as $slug) {
        remove_menu_page($slug);
    }
}
}
add_action('admin_menu', 'ppb_sipadu_register_operator_menu', 99);

if (!function_exists('ppb_sipadu_operator_login_redirect')) {
function ppb_sipadu_operator_login_redirect($redirect_to, $requested_redirect_to, $user) {
    if ($user instanceof WP_User && $user->has_cap('ppb_manage_sipadu') && !$user->has_cap('manage_options')) {
        return admin_url('admin.php?page=ppb-sipadu-manager');
    }
    return $redirect_to;
}
}
add_filter('login_redirect', 'ppb_sipadu_operator_login_redirect', 20, 3);

if (!function_exists('ppb_sipadu_operator_admin_guard')) {
function ppb_sipadu_operator_admin_guard() {
    if (!ppb_sipadu_is_operator_only()) {
        return;
    }
    if (function_exists('wp_doing_ajax') && wp_doing_ajax()) {
        return;
    }
    if (defined('DOING_CRON') && DOING_CRON) {
        return;
    }

    global $pagenow;
    $page   = sanitize_key(wp_unslash($_GET['page'] ?? ''));
    $action = sanitize_key(wp_unslash($_REQUEST['action'] ?? ''));

    $allowed = false;
    if ($pagenow === 'admin.php' && $page === 'ppb-sipadu-manager') {
        $allowed = true;
    } elseif ($pagenow === 'profile.php') {
        $allowed = true;
    } elseif ($pagenow === 'admin-post.php' && strpos($action, 'ppb_sipadu_') === 0) {
        $allowed = true;
    }

    if (!$allowed) {
        wp_safe_redirect(admin_url('admin.php?page=ppb-sipadu-manager'));
        exit;
    }
}
}
add_action('admin_init', 'ppb_sipadu_operator_admin_guard', 1);

if (!function_exists('ppb_sipadu_clean_webapp_url')) {
function ppb_sipadu_clean_webapp_url($url) {
    $u = trim((string) $url);
    if ($u === '') return '';
    $parts = wp_parse_url($u);
    if (!is_array($parts)) return '';
    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    $host   = strtolower((string) ($parts['host'] ?? ''));
    $path   = (string) ($parts['path'] ?? '');
    if ($scheme !== 'https' || $host !== 'script.google.com' || strpos($path, '/macros/s/') !== 0) {
        return '';
    }
    return esc_url_raw($u);
}
}

if (!function_exists('ppb_sipadu_csv_cell')) {
function ppb_sipadu_csv_cell($value) {
    $s = (string) ($value ?? '');
    if ($s !== '' && preg_match('/^[=+\-@\t\r]/', $s)) {
        return "'" . $s;
    }
    return $s;
}
}

if (!function_exists('ppb_sipadu_mask_email')) {
function ppb_sipadu_mask_email($email) {
    $email = sanitize_email((string) $email);
    if ($email === '' || strpos($email, '@') === false) return '';
    list($local, $domain) = explode('@', $email, 2);
    $keep = strlen($local) <= 2 ? 1 : 2;
    return substr($local, 0, $keep) . str_repeat('*', max(3, strlen($local) - $keep)) . '@' . $domain;
}
}

if (!function_exists('ppb_sipadu_mask_name')) {
function ppb_sipadu_mask_name($name) {
    $words = preg_split('/\s+/', trim((string) $name));
    if (!is_array($words)) return '';
    $out = [];
    foreach ($words as $w) {
        $len = mb_strlen($w);
        $out[] = $len <= 1 ? $w : (mb_substr($w, 0, 1) . str_repeat('*', max(2, $len - 1)));
    }
    return implode(' ', $out);
}
}

if (!function_exists('ppb_sipadu_table_name')) {
function ppb_sipadu_table_name() {
    global $wpdb;
    return $wpdb->prefix . 'ppb_sipadu_ujian';
}
}

if (!function_exists('ppb_sipadu_maybe_install_table')) {
function ppb_sipadu_maybe_install_table() {
    if (get_option('ppb_sipadu_db_version') === PPB_SIPADU_DB_VERSION) {
        return;
    }
    global $wpdb;
    $table   = ppb_sipadu_table_name();
    $charset = $wpdb->get_charset_collate();

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    $sql = "CREATE TABLE {$table} (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        tracking_code VARCHAR(32) NOT NULL,
        edit_token_hash VARCHAR(128) NOT NULL DEFAULT '',
        jenis VARCHAR(20) NOT NULL DEFAULT 'proposal',
        nim VARCHAR(32) NOT NULL,
        nama VARCHAR(191) NOT NULL,
        nama_input VARCHAR(191) NOT NULL DEFAULT '',
        email VARCHAR(191) NOT NULL,
        angkatan SMALLINT UNSIGNED NOT NULL,
        prodi VARCHAR(120) NOT NULL DEFAULT 'S1 Bimbingan dan Konseling',
        jenjang VARCHAR(16) NOT NULL DEFAULT 's1',
        no_hp VARCHAR(40) NOT NULL DEFAULT '',
        alamat TEXT NULL,
        pas_foto_link VARCHAR(500) NOT NULL DEFAULT '',
        pas_foto_file_id VARCHAR(120) NOT NULL DEFAULT '',
        nama_wali VARCHAR(191) NOT NULL DEFAULT '',
        hubungan_wali VARCHAR(100) NOT NULL DEFAULT '',
        kontak_wali VARCHAR(60) NOT NULL DEFAULT '',
        judul TEXT NOT NULL,
        pembimbing_1 VARCHAR(191) NOT NULL DEFAULT '',
        pembimbing_2 VARCHAR(191) NOT NULL DEFAULT '',
        moderator VARCHAR(191) NOT NULL DEFAULT '',
        notulen VARCHAR(191) NOT NULL DEFAULT '',
        penanggap_1 VARCHAR(191) NOT NULL DEFAULT '',
        penanggap_2 VARCHAR(191) NOT NULL DEFAULT '',
        audiensi_json LONGTEXT NULL,
        judul_artikel TEXT NULL,
        link_artikel VARCHAR(500) NOT NULL DEFAULT '',
        validator_artikel VARCHAR(191) NOT NULL DEFAULT '',
        berkas_json LONGTEXT NULL,
        status VARCHAR(30) NOT NULL DEFAULT 'menunggu_review',
        catatan_admin TEXT NULL,
        is_locked TINYINT(1) NOT NULL DEFAULT 0,
        jadwal_post_id BIGINT UNSIGNED NULL,
        tahun SMALLINT UNSIGNED NOT NULL,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        PRIMARY KEY (id),
        UNIQUE KEY uniq_tracking_code (tracking_code),
        KEY idx_nim_jenis (nim, jenis),
        KEY idx_status_jenis (jenis, status),
        KEY idx_angkatan (angkatan)
    ) {$charset};";

    dbDelta($sql);
    update_option('ppb_sipadu_db_version', PPB_SIPADU_DB_VERSION, false);
}
}
add_action('init', 'ppb_sipadu_maybe_install_table', 22);

if (!function_exists('ppb_sipadu_get_settings')) {
function ppb_sipadu_get_settings() {
    $defaults = [
        'gdrive_webapp_url'      => '',
        'gdrive_secret_token'    => '',
        'gdrive_max_mb'          => 5,
        'gdrive_fallback_link'   => 1,
        'require_registered_nim' => 1,
        'require_active_student' => 1,
        'require_otp'            => 0,
        'notify_email_admin'     => '',
        'label_s3_promotor'      => 1,
    ];
    $saved = get_option('ppb_sipadu_settings', []);
    if (!is_array($saved)) {
        $saved = [];
    }
    $merged = array_merge($defaults, $saved);
    $merged['gdrive_webapp_url']      = ppb_sipadu_clean_webapp_url((string) $merged['gdrive_webapp_url']);
    $merged['gdrive_secret_token']    = trim((string) $merged['gdrive_secret_token']);
    $merged['gdrive_max_mb']          = max(1, min(8, (int) $merged['gdrive_max_mb']));
    $merged['gdrive_fallback_link']   = !empty($merged['gdrive_fallback_link']) ? 1 : 0;
    $merged['require_registered_nim'] = !empty($merged['require_registered_nim']) ? 1 : 0;
    $merged['require_active_student'] = !empty($merged['require_active_student']) ? 1 : 0;
    $merged['require_otp']            = !empty($merged['require_otp']) ? 1 : 0;
    $merged['notify_email_admin']     = sanitize_email((string) $merged['notify_email_admin']);
    $merged['label_s3_promotor']      = !empty($merged['label_s3_promotor']) ? 1 : 0;
    return $merged;
}
}

if (!function_exists('ppb_sipadu_has_bridge')) {
function ppb_sipadu_has_bridge($settings = null) {
    if ($settings === null) {
        $settings = ppb_sipadu_get_settings();
    }
    return $settings['gdrive_webapp_url'] !== '' && $settings['gdrive_secret_token'] !== '';
}
}

if (!function_exists('ppb_sipadu_admin_pending_count')) {
function ppb_sipadu_admin_pending_count() {
    global $wpdb;
    $table = ppb_sipadu_table_name();
    $exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table));
    if ($exists !== $table) {
        return 0;
    }
    return (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE is_locked = 0 AND status = 'menunggu_review'");
}
}

if (!function_exists('ppb_sipadu_get_dosen_options')) {
function ppb_sipadu_get_dosen_options() {
    $raw = function_exists('ppb_get_dosen_directory_cached') ? ppb_get_dosen_directory_cached() : [];
    $out = [];
    $seen = [];
    if (is_array($raw)) {
        foreach ($raw as $d) {
            if (!is_array($d)) continue;
            $nama = trim((string) ($d['nama_lengkap'] ?? $d['nama'] ?? ''));
            if ($nama === '') continue;
            $key = mb_strtolower($nama);
            if (isset($seen[$key])) continue;
            $seen[$key] = true;
            $out[] = [
                'nama' => $nama,
                'nip'  => trim((string) ($d['nip'] ?? '')),
                'unit' => trim((string) ($d['unit'] ?? '')),
            ];
        }
    }
    usort($out, function ($a, $b) {
        return strcasecmp($a['nama'], $b['nama']);
    });
    return $out;
}
}

if (!function_exists('ppb_sipadu_get_prodi_options')) {
function ppb_sipadu_get_prodi_options() {
    $units = function_exists('ppb_get_jurusan_units') ? ppb_get_jurusan_units() : [];
    $prodi = isset($units['prodi']) && is_array($units['prodi']) ? $units['prodi'] : [];
    $out   = [];
    foreach ($prodi as $slug => $p) {
        if (!is_array($p)) continue;
        $status = sanitize_key($p['status'] ?? 'aktif');
        if ($status !== 'aktif' && $status !== '') continue;
        $out[sanitize_key($slug)] = trim((string) ($p['nama'] ?? strtoupper($slug)));
    }
    if (empty($out)) {
        $out = [
            's1' => 'S1 Bimbingan dan Konseling',
            's2' => 'S2 Bimbingan dan Konseling',
            's3' => 'S3 Ilmu Pendidikan (Konsentrasi BK)',
        ];
    }
    return $out;
}
}

if (!function_exists('ppb_sipadu_normalize_text')) {
function ppb_sipadu_normalize_text($str) {
    $s = mb_strtolower(trim((string) $str));
    $s = preg_replace('/[^a-z0-9\s]/u', ' ', $s);
    $s = preg_replace('/\s+/', ' ', (string) $s);
    return trim((string) $s);
}
}

if (!function_exists('ppb_sipadu_names_match')) {
function ppb_sipadu_names_match($input_name, $master_name) {
    $a = ppb_sipadu_normalize_text($input_name);
    $b = ppb_sipadu_normalize_text($master_name);
    if ($a === '' || $b === '') return false;
    if ($a === $b) return true;
    // Izinkan perbedaan gelar akademik umum di akhir, tetapi nama inti harus sama persis
    $strip_titles = function ($s) {
        return trim((string) preg_replace('/\b(s pd|s psi|m pd|m psi|dr|prof|s h|s kom|m kom|m sc|ph d|s ag|m ag|s e|m m|m si)(\s+(s pd|s psi|m pd|m psi|dr|prof|s h|s kom|m kom|m sc|ph d|s ag|m ag|s e|m m|m si))*\s*$/i', '', $s));
    };
    return $strip_titles($a) === $strip_titles($b);
}
}

if (!function_exists('ppb_sipadu_clean_gdrive_url')) {
function ppb_sipadu_clean_gdrive_url($url) {
    $u = trim((string) $url);
    if ($u === '') return '';
    if (!preg_match('#^https?://#i', $u)) return '';
    $host = strtolower((string) wp_parse_url($u, PHP_URL_HOST));
    $allowed = ['drive.google.com', 'docs.google.com', 'lh3.googleusercontent.com'];
    $ok = false;
    foreach ($allowed as $ah) {
        if ($host === $ah || substr($host, -strlen('.' . $ah)) === '.' . $ah) {
            $ok = true;
            break;
        }
    }
    return $ok ? esc_url_raw($u) : '';
}
}

if (!function_exists('ppb_sipadu_extract_gdrive_id')) {
function ppb_sipadu_extract_gdrive_id($url) {
    $u = trim((string) $url);
    if ($u === '') return '';
    if (preg_match('#/d/([a-zA-Z0-9_-]{12,})#', $u, $m)) {
        return $m[1];
    }
    $query = (string) wp_parse_url($u, PHP_URL_QUERY);
    if ($query !== '') {
        parse_str($query, $q);
        if (!empty($q['id']) && preg_match('/^[a-zA-Z0-9_-]{12,}$/', (string) $q['id'])) {
            return (string) $q['id'];
        }
    }
    return '';
}
}

if (!function_exists('ppb_sipadu_generate_tracking_code')) {
function ppb_sipadu_generate_tracking_code($jenis, $year) {
    global $wpdb;
    $table  = ppb_sipadu_table_name();
    $prefix = ($jenis === 'hasil') ? 'SHS' : 'SPR';
    $year   = (int) $year;
    $chars  = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    for ($i = 0; $i < 20; $i++) {
        $rand = '';
        for ($j = 0; $j < 10; $j++) {
            $rand .= $chars[random_int(0, strlen($chars) - 1)];
        }
        $code   = sprintf('%s-%d-%s', $prefix, $year, $rand);
        $exists = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table} WHERE tracking_code = %s", $code));
        if ($exists === 0) {
            return $code;
        }
    }
    return sprintf('%s-%d-%s', $prefix, $year, strtoupper(substr(bin2hex(random_bytes(6)), 0, 10)));
}
}

if (!function_exists('ppb_sipadu_generate_edit_token')) {
function ppb_sipadu_generate_edit_token() {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
    $out   = '';
    for ($i = 0; $i < 24; $i++) {
        $out .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $out;
}
}

if (!function_exists('ppb_sipadu_hash_edit_token')) {
function ppb_sipadu_hash_edit_token($token) {
    return hash_hmac('sha256', (string) $token, wp_salt('nonce'));
}
}

if (!function_exists('ppb_sipadu_verify_edit_token')) {
function ppb_sipadu_verify_edit_token($token_input, $stored_hash) {
    $t = trim((string) $token_input);
    $h = trim((string) $stored_hash);
    if (strlen($t) < 12 || $h === '') {
        return false;
    }
    return hash_equals($h, ppb_sipadu_hash_edit_token($t));
}
}

if (!function_exists('ppb_sipadu_bukti_signature')) {
function ppb_sipadu_bukti_signature($id, $tracking_code) {
    return hash_hmac('sha256', (int) $id . '|' . (string) $tracking_code, wp_salt('auth'));
}
}

if (!function_exists('ppb_sipadu_bukti_url')) {
function ppb_sipadu_bukti_url($id, $tracking_code) {
    return add_query_arg([
        'action' => 'ppb_sipadu_bukti',
        'id'     => (int) $id,
        'code'   => rawurlencode((string) $tracking_code),
        'sig'    => ppb_sipadu_bukti_signature($id, $tracking_code),
    ], admin_url('admin-post.php'));
}
}

if (!function_exists('ppb_sipadu_verify_signature')) {
function ppb_sipadu_verify_signature($id, $tracking_code) {
    // 24-hex (96-bit) HMAC-SHA256 terpisah domain agar URL QR tetap ringkas & mudah dipindai
    return substr(
        hash_hmac('sha256', 'verify|' . (int) $id . '|' . strtoupper(trim((string) $tracking_code)), wp_salt('auth')),
        0,
        24
    );
}
}

if (!function_exists('ppb_sipadu_verify_url')) {
function ppb_sipadu_verify_url($id, $tracking_code) {
    return add_query_arg([
        'spd_v' => '1',
        'id'    => (int) $id,
        'c'     => rawurlencode(strtoupper(trim((string) $tracking_code))),
        's'     => ppb_sipadu_verify_signature($id, $tracking_code),
    ], home_url('/'));
}
}

if (!function_exists('ppb_sipadu_check_rate_limit')) {
function ppb_sipadu_check_rate_limit($bucket, $limit = 15, $window = 3600) {
    $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '0.0.0.0';
    $key = 'ppb_spd_rl_' . md5($bucket . '|' . $ip);
    $count = (int) get_transient($key);
    if ($count >= $limit) {
        return false;
    }
    set_transient($key, $count + 1, $window);
    return true;
}
}

if (!function_exists('ppb_sipadu_check_nim_rate_limit')) {
function ppb_sipadu_check_nim_rate_limit($bucket, $nim, $limit = 10, $window = 3600) {
    $norm = preg_replace('/[^0-9A-Za-z]/', '', trim((string) $nim));
    if ($norm === '') return false;
    $key = 'ppb_spd_nrl_' . md5($bucket . '|' . $norm);
    $count = (int) get_transient($key);
    if ($count >= $limit) {
        return false;
    }
    set_transient($key, $count + 1, $window);
    return true;
}
}

if (!function_exists('ppb_sipadu_verify_student_identity')) {
function ppb_sipadu_verify_student_identity($nim_input, $nama_input, $settings = null) {
    if ($settings === null) {
        $settings = ppb_sipadu_get_settings();
    }
    $nim_clean = preg_replace('/[^0-9A-Za-z]/', '', trim((string) $nim_input));
    if (strlen($nim_clean) < 6) {
        return new WP_Error('invalid_nim', 'Format NIM tidak valid.');
    }
    if (trim((string) $nama_input) === '') {
        return new WP_Error('empty_name', 'Nama lengkap mahasiswa wajib diisi.');
    }

    $nama_clean = sanitize_text_field($nama_input);

    if (!function_exists('ppb_surat_lookup_mahasiswa_by_nim')) {
        return [
            'verified'     => false,
            'nim'          => $nim_clean,
            'nama'         => $nama_clean,
            'nama_db'      => '',
            'nama_input'   => $nama_clean,
            'nama_match'   => false,
            'jenjang'      => '',
            'master_email' => '',
        ];
    }

    $mhs = ppb_surat_lookup_mahasiswa_by_nim($nim_clean);
    if (empty($mhs['found'])) {
        if (!empty($settings['require_registered_nim'])) {
            return new WP_Error('nim_not_found', 'NIM belum terdaftar pada Master Data Mahasiswa Jurusan PPB. Silakan hubungi staf administrasi jika terdapat kendala.');
        }
        return [
            'verified'     => false,
            'nim'          => $nim_clean,
            'nama'         => $nama_clean,
            'nama_db'      => '',
            'nama_input'   => $nama_clean,
            'nama_match'   => false,
            'jenjang'      => '',
            'master_email' => '',
        ];
    }

    if (!empty($settings['require_active_student'])) {
        $st = mb_strtolower(trim((string) ($mhs['status'] ?? '')));
        if ($st !== '' && $st !== 'aktif' && $st !== 'a') {
            return new WP_Error('student_inactive', 'Status kemahasiswaan Anda tercatat tidak aktif untuk pendaftaran ujian.');
        }
    }

    // Tidak menolak perbedaan ejaan nama (mis. "Muh." vs "Muhammad");
    // admin akan mencocokkan nama di database vs nama yang dimasukkan mahasiswa.
    $nama_db    = trim((string) ($mhs['nama'] ?? ''));
    $nama_match = ppb_sipadu_names_match($nama_clean, $nama_db);

    $master_email = '';
    if (function_exists('ppb_surat_lookup_mahasiswa_email')) {
        $em_row = ppb_surat_lookup_mahasiswa_email($nim_clean);
        if (!empty($em_row['found']) && !empty($em_row['email'])) {
            $master_email = sanitize_email((string) $em_row['email']);
        }
    }

    return [
        'verified'     => true,
        'nim'          => (string) $mhs['nim'],
        'nama'         => $nama_db !== '' ? $nama_db : $nama_clean,
        'nama_db'      => $nama_db,
        'nama_input'   => $nama_clean,
        'nama_match'   => $nama_match,
        'jenjang'      => sanitize_key((string) ($mhs['jenjang'] ?? 's1')) ?: 's1',
        'master_email' => $master_email,
    ];
}
}

if (!function_exists('ppb_sipadu_clean_nim')) {
function ppb_sipadu_clean_nim($raw) {
    return preg_replace('/[^0-9A-Za-z]/', '', trim((string) $raw));
}
}

if (!function_exists('ppb_sipadu_is_nim_format')) {
function ppb_sipadu_is_nim_format($val) {
    return (bool) preg_match('/^[0-9]{6,20}$/', trim((string) $val));
}
}

if (!function_exists('ppb_sipadu_get_participation_counts')) {
function ppb_sipadu_get_participation_counts($filter_jenis = '', $exclude_tracking_code = '', $approved_only = true) {
    global $wpdb;
    $table = ppb_sipadu_table_name();
    $where = [];
    $params = [];
    if ($approved_only) {
        $where[] = 'is_locked = 1';
    }
    if ($filter_jenis === 'proposal' || $filter_jenis === 'hasil') {
        $where[]  = 'jenis = %s';
        $params[] = $filter_jenis;
    }
    if ($exclude_tracking_code !== '') {
        $where[]  = 'tracking_code <> %s';
        $params[] = strtoupper(trim((string) $exclude_tracking_code));
    }
    $sql = "SELECT tracking_code, jenis, nim, nama, notulen, audiensi_json, status, is_locked, created_at FROM {$table}";
    if (!empty($where)) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY created_at DESC';
    $rows = empty($params) ? $wpdb->get_results($sql, ARRAY_A) : $wpdb->get_results($wpdb->prepare($sql, $params), ARRAY_A);

    $stats = [];
    $legacy_non_nim = 0;
    if (is_array($rows)) {
        foreach ($rows as $r) {
            $is_row_approved = !empty($r['is_locked']);
            $meta = [
                'tracking_code' => (string) ($r['tracking_code'] ?? ''),
                'jenis'         => (string) ($r['jenis'] ?? ''),
                'owner_nama'    => (string) ($r['nama'] ?? ''),
                'status'        => (string) ($r['status'] ?? ''),
                'is_locked'     => $is_row_approved ? 1 : 0,
                'created_at'    => (string) ($r['created_at'] ?? ''),
            ];

            $not_raw = trim((string) ($r['notulen'] ?? ''));
            if ($not_raw !== '') {
                $not_clean = ppb_sipadu_clean_nim($not_raw);
                if (ppb_sipadu_is_nim_format($not_clean)) {
                    if (!isset($stats[$not_clean])) {
                        $stats[$not_clean] = ['nim' => $not_clean, 'notulen' => 0, 'audiensi' => 0, 'total' => 0, 'events' => []];
                    }
                    $stats[$not_clean]['notulen']++;
                    $stats[$not_clean]['total']++;
                    $stats[$not_clean]['events'][] = array_merge($meta, ['role' => 'Notulen']);
                } else {
                    $legacy_non_nim++;
                }
            }

            $auds = json_decode((string) ($r['audiensi_json'] ?? '[]'), true);
            if (is_array($auds)) {
                $seen_in_row = [];
                foreach ($auds as $a) {
                    $a_raw = trim((string) $a);
                    if ($a_raw === '') continue;
                    $a_clean = ppb_sipadu_clean_nim($a_raw);
                    if (ppb_sipadu_is_nim_format($a_clean)) {
                        if (isset($seen_in_row[$a_clean])) continue;
                        $seen_in_row[$a_clean] = true;
                        if (!isset($stats[$a_clean])) {
                            $stats[$a_clean] = ['nim' => $a_clean, 'notulen' => 0, 'audiensi' => 0, 'total' => 0, 'events' => []];
                        }
                        $stats[$a_clean]['audiensi']++;
                        $stats[$a_clean]['total']++;
                        $stats[$a_clean]['events'][] = array_merge($meta, ['role' => 'Audiensi']);
                    } else {
                        $legacy_non_nim++;
                    }
                }
            }
        }
    }

    return [
        'stats'          => $stats,
        'legacy_non_nim' => $legacy_non_nim,
    ];
}
}

if (!function_exists('ppb_sipadu_get_nim_participation')) {
function ppb_sipadu_get_nim_participation($nim, $exclude_tracking_code = '', $approved_only = true) {
    global $wpdb;
    $nim_clean = ppb_sipadu_clean_nim($nim);
    if (!ppb_sipadu_is_nim_format($nim_clean)) {
        return ['notulen' => 0, 'audiensi' => 0, 'total' => 0, 'pending_total' => 0];
    }
    $table = ppb_sipadu_table_name();
    $excl  = strtoupper(trim((string) $exclude_tracking_code));
    $like_pat = '%' . $wpdb->esc_like($nim_clean) . '%';

    $where_not = ['notulen = %s'];
    $params_not = [$nim_clean];
    $where_aud = ['audiensi_json LIKE %s'];
    $params_aud = [$like_pat];

    if ($excl !== '') {
        $where_not[]  = 'tracking_code <> %s';
        $params_not[] = $excl;
        $where_aud[]  = 'tracking_code <> %s';
        $params_aud[] = $excl;
    }

    $not_rows = $wpdb->get_results($wpdb->prepare(
        "SELECT is_locked FROM {$table} WHERE " . implode(' AND ', $where_not),
        $params_not
    ), ARRAY_A);
    $aud_rows = $wpdb->get_results($wpdb->prepare(
        "SELECT audiensi_json, is_locked FROM {$table} WHERE " . implode(' AND ', $where_aud),
        $params_aud
    ), ARRAY_A);

    $notulen_ok = 0;
    $notulen_pending = 0;
    if (is_array($not_rows)) {
        foreach ($not_rows as $nr) {
            if (!empty($nr['is_locked'])) $notulen_ok++;
            else $notulen_pending++;
        }
    }

    $audiensi_ok = 0;
    $audiensi_pending = 0;
    if (is_array($aud_rows)) {
        foreach ($aud_rows as $ar) {
            $arr = json_decode((string) ($ar['audiensi_json'] ?? '[]'), true);
            if (!is_array($arr)) continue;
            $matched = false;
            foreach ($arr as $a) {
                if (ppb_sipadu_clean_nim((string) $a) === $nim_clean) {
                    $matched = true;
                    break;
                }
            }
            if ($matched) {
                if (!empty($ar['is_locked'])) $audiensi_ok++;
                else $audiensi_pending++;
            }
        }
    }

    $not_cnt = $approved_only ? $notulen_ok : ($notulen_ok + $notulen_pending);
    $aud_cnt = $approved_only ? $audiensi_ok : ($audiensi_ok + $audiensi_pending);
    return [
        'notulen'       => $not_cnt,
        'audiensi'      => $aud_cnt,
        'total'         => $not_cnt + $aud_cnt,
        'pending_total' => $notulen_pending + $audiensi_pending,
    ];
}
}

if (!function_exists('ppb_sipadu_resolve_participant_label')) {
function ppb_sipadu_resolve_participant_label($val, array $all_counts = [], $with_counts = false) {
    $raw = trim((string) $val);
    if ($raw === '') return '-';
    $clean = ppb_sipadu_clean_nim($raw);
    if (!ppb_sipadu_is_nim_format($clean)) {
        return $raw;
    }
    static $name_cache = [];
    if (!array_key_exists($clean, $name_cache)) {
        $nama = '';
        if (function_exists('ppb_surat_lookup_mahasiswa_by_nim')) {
            $m = ppb_surat_lookup_mahasiswa_by_nim($clean);
            if (!empty($m['found']) && !empty($m['nama'])) {
                $nama = trim((string) $m['nama']);
            }
        }
        $name_cache[$clean] = $nama;
    }
    $label = $name_cache[$clean] !== '' ? ($clean . ' — ' . $name_cache[$clean]) : $clean;
    if ($with_counts) {
        $c = $all_counts[$clean] ?? null;
        if (is_array($c)) {
            $label .= sprintf(' (Resmi: Notulen %d× · Audiensi %d×)', (int) $c['notulen'], (int) $c['audiensi']);
        }
    }
    return $label;
}
}

if (!function_exists('ppb_sipadu_ajax_lookup_nim')) {
function ppb_sipadu_ajax_lookup_nim() {
    check_ajax_referer('ppb_sipadu_public_nonce', 'nonce');
    if (!ppb_sipadu_check_rate_limit('lookup_nim', 90, 60)) {
        wp_send_json_error(['message' => 'Terlalu banyak pencarian NIM. Tunggu sebentar.'], 429);
    }
    $nim_clean = ppb_sipadu_clean_nim(wp_unslash($_POST['nim'] ?? ''));
    $excl      = strtoupper(trim(sanitize_text_field(wp_unslash($_POST['exclude_tracking'] ?? ''))));
    if (!ppb_sipadu_is_nim_format($nim_clean)) {
        wp_send_json_error(['message' => 'NIM harus berupa 6–20 digit angka.']);
    }

    $found  = false;
    $nama   = '';
    $lookup_available = function_exists('ppb_surat_lookup_mahasiswa_by_nim');
    if ($lookup_available) {
        $mhs = ppb_surat_lookup_mahasiswa_by_nim($nim_clean);
        if (!empty($mhs['found'])) {
            $found = true;
            $nama  = sanitize_text_field((string) ($mhs['nama'] ?? ''));
        }
    }

    $cnt = ppb_sipadu_get_nim_participation($nim_clean, $excl, true);
    wp_send_json_success([
        'nim'              => $nim_clean,
        'found'            => $found,
        'lookup_available' => $lookup_available,
        'nama'             => $nama,
        'notulen_count'    => (int) $cnt['notulen'],
        'audiensi_count'   => (int) $cnt['audiensi'],
        'total_count'      => (int) $cnt['total'],
        'pending_total'    => (int) $cnt['pending_total'],
    ]);
}
}
add_action('wp_ajax_ppb_sipadu_lookup_nim', 'ppb_sipadu_ajax_lookup_nim');
add_action('wp_ajax_nopriv_ppb_sipadu_lookup_nim', 'ppb_sipadu_ajax_lookup_nim');

if (!function_exists('ppb_sipadu_send_otp_code')) {
function ppb_sipadu_send_otp_code($nim, $email) {
    $norm  = preg_replace('/[^0-9A-Za-z]/', '', trim((string) $nim));
    $clean_email = sanitize_email((string) $email);
    if ($norm === '' || $clean_email === '') return false;
    $key      = 'ppb_spd_otp_' . md5($norm);
    $fail_key = 'ppb_spd_otpf_' . md5($norm);
    $code     = (string) random_int(100000, 999999);
    set_transient($key, wp_json_encode([
        'hash'  => hash_hmac('sha256', $norm . '|' . strtolower($clean_email) . '|' . $code, wp_salt('auth')),
        'email' => strtolower($clean_email),
    ]), 10 * MINUTE_IN_SECONDS);
    delete_transient($fail_key);

    $subject = '[SI-PADU-BK] Kode OTP Verifikasi Pendaftaran Ujian';
    $body    = "Halo,\n\nKode OTP verifikasi SI-PADU-BK Anda adalah: {$code}\n\nKode ini berlaku selama 10 menit (maks. 5 percobaan). Abaikan email ini jika Anda tidak merasa melakukan pengajuan.\n\nSalam,\nJurusan PPB FIP UNM";
    return wp_mail($clean_email, $subject, $body);
}
}

if (!function_exists('ppb_sipadu_verify_otp_code')) {
function ppb_sipadu_verify_otp_code($nim, $email, $otp_input) {
    $norm        = preg_replace('/[^0-9A-Za-z]/', '', trim((string) $nim));
    $clean_email = strtolower(sanitize_email((string) $email));
    $key         = 'ppb_spd_otp_' . md5($norm);
    $fail_key    = 'ppb_spd_otpf_' . md5($norm);
    $fails       = (int) get_transient($fail_key);
    if ($fails >= 5) {
        delete_transient($key);
        return false;
    }

    $raw = get_transient($key);
    $rec = is_string($raw) ? json_decode($raw, true) : null;
    $clean_otp = preg_replace('/\D+/', '', (string) $otp_input);
    if (!is_array($rec) || empty($rec['hash']) || empty($rec['email']) || strlen($clean_otp) !== 6) {
        set_transient($fail_key, $fails + 1, 15 * MINUTE_IN_SECONDS);
        return false;
    }
    if ($clean_email !== '' && $rec['email'] !== $clean_email) {
        set_transient($fail_key, $fails + 1, 15 * MINUTE_IN_SECONDS);
        return false;
    }
    $expected = hash_hmac('sha256', $norm . '|' . $rec['email'] . '|' . $clean_otp, wp_salt('auth'));
    if (hash_equals((string) $rec['hash'], $expected)) {
        delete_transient($key);
        delete_transient($fail_key);
        return true;
    }
    $new_fails = $fails + 1;
    set_transient($fail_key, $new_fails, 15 * MINUTE_IN_SECONDS);
    if ($new_fails >= 5) {
        delete_transient($key);
    }
    return false;
}
}

if (!function_exists('ppb_sipadu_notify_email')) {
function ppb_sipadu_notify_email($row, $event = 'submitted', $plain_edit_token = '') {
    $email = sanitize_email((string) ($row['email'] ?? ''));
    if ($email === '') return false;

    $jenis_label = ($row['jenis'] === 'hasil') ? 'Ujian Hasil' : 'Ujian Proposal';
    $code        = preg_replace('/[\r\n]+/', ' ', (string) ($row['tracking_code'] ?? ''));
    $nama        = preg_replace('/[\r\n]+/', ' ', (string) ($row['nama'] ?? 'Mahasiswa'));
    $portal_url  = function_exists('ppb_get_active_sipadu_url') ? ppb_get_active_sipadu_url() : home_url('/sipadu/');
    $bukti_url   = ppb_sipadu_bukti_url((int) ($row['id'] ?? 0), $code);

    if ($event === 'submitted') {
        $subject = "[SI-PADU-BK] Bukti Pengajuan {$jenis_label} ({$code})";
        $body    = "Halo {$nama},\n\nPendaftaran {$jenis_label} Anda pada SI-PADU-BK telah diterima.\n\n"
                 . "Kode Tracking : {$code}\n"
                 . ($plain_edit_token !== '' ? "Token Edit    : {$plain_edit_token} (RAHASIA — jangan dibagikan!)\n" : '')
                 . "Judul         : {$row['judul']}\n"
                 . "Status        : Menunggu Review Admin\n\n"
                 . "Simpan Kode Tracking untuk memantau status, dan simpan Token Edit untuk membuka/memperbaiki berkas di:\n{$portal_url}\n\n"
                 . "Cetak Tanda Terima Sementara:\n{$bukti_url}\n\n"
                 . "Salam,\nJurusan PPB FIP UNM";
    } elseif ($event === 'revisi') {
        $catatan = (string) ($row['catatan_admin'] ?? '-');
        $subject = "[SI-PADU-BK] Revisi Diperlukan — {$jenis_label} ({$code})";
        $body    = "Halo {$nama},\n\nAdmin meminta revisi pada pendaftaran {$jenis_label} Anda ({$code}).\n\n"
                 . "Catatan Revisi:\n{$catatan}\n\n"
                 . "Silakan buka portal SI-PADU-BK dan gunakan tab Lacak & Edit Data dengan Kode Tracking {$code}, NIM, dan Token Edit Anda:\n{$portal_url}\n\n"
                 . "Salam,\nJurusan PPB FIP UNM";
    } elseif ($event === 'diterima') {
        $subject = "[SI-PADU-BK] Pendaftaran {$jenis_label} Diterima & Dikunci ({$code})";
        $body    = "Halo {$nama},\n\nSelamat! Pendaftaran {$jenis_label} Anda ({$code}) telah DITERIMA dan DIKUNCI oleh Admin.\n\n"
                 . "Unduh / Cetak Surat Keterangan Bukti Pendaftaran Resmi:\n{$bukti_url}\n\n"
                 . "Salam,\nJurusan PPB FIP UNM";
    } else {
        return false;
    }

    wp_mail($email, $subject, $body);

    if ($event === 'submitted') {
        $settings = ppb_sipadu_get_settings();
        if (!empty($settings['notify_email_admin'])) {
            $admin_sub  = "[Admin SI-PADU-BK] Pengajuan {$jenis_label} Baru: {$nama} ({$row['nim']})";
            $admin_body = "Ada pengajuan {$jenis_label} baru di SI-PADU-BK:\n\nNama: {$nama}\nNIM: {$row['nim']}\nKode: {$code}\nJudul: {$row['judul']}\n\nKelola di WP Admin:\n" . admin_url('admin.php?page=ppb-sipadu-manager&tab=' . $row['jenis']);
            wp_mail($settings['notify_email_admin'], $admin_sub, $admin_body);
        }
    }
    return true;
}
}

if (!function_exists('ppb_sipadu_format_row_for_client')) {
function ppb_sipadu_format_row_for_client($row) {
    $audiensi = json_decode((string) ($row['audiensi_json'] ?? '[]'), true);
    if (!is_array($audiensi)) $audiensi = [];
    $berkas = json_decode((string) ($row['berkas_json'] ?? '{}'), true);
    if (!is_array($berkas)) $berkas = [];

    return [
        'id'               => (int) $row['id'],
        'tracking_code'    => (string) $row['tracking_code'],
        'jenis'            => (string) $row['jenis'],
        'nim'              => (string) $row['nim'],
        'nama'             => (string) $row['nama'],
        'email'            => (string) $row['email'],
        'angkatan'         => (int) $row['angkatan'],
        'prodi'            => (string) $row['prodi'],
        'jenjang'          => (string) $row['jenjang'],
        'no_hp'            => (string) $row['no_hp'],
        'alamat'           => (string) $row['alamat'],
        'pas_foto_link'    => (string) $row['pas_foto_link'],
        'pas_foto_file_id' => (string) $row['pas_foto_file_id'],
        'nama_wali'        => (string) $row['nama_wali'],
        'hubungan_wali'    => (string) $row['hubungan_wali'],
        'kontak_wali'      => (string) $row['kontak_wali'],
        'judul'            => (string) $row['judul'],
        'pembimbing_1'     => (string) $row['pembimbing_1'],
        'pembimbing_2'     => (string) $row['pembimbing_2'],
        'moderator'        => (string) $row['moderator'],
        'notulen'          => (string) $row['notulen'],
        'penanggap_1'      => (string) $row['penanggap_1'],
        'penanggap_2'      => (string) $row['penanggap_2'],
        'audiensi'         => array_values($audiensi),
        'judul_artikel'    => (string) $row['judul_artikel'],
        'link_artikel'     => (string) $row['link_artikel'],
        'validator_artikel' => (string) ($row['validator_artikel'] ?? ''),
        'berkas'           => $berkas,
        'status'           => (string) $row['status'],
        'catatan_admin'    => (string) ($row['catatan_admin'] ?? ''),
        'is_locked'        => (int) $row['is_locked'] === 1,
        'jadwal_post_id'   => (int) ($row['jadwal_post_id'] ?? 0),
        'created_at'       => (string) $row['created_at'],
        'updated_at'       => (string) $row['updated_at'],
        'bukti_url'        => ppb_sipadu_bukti_url((int) $row['id'], (string) $row['tracking_code']),
    ];
}
}

if (!function_exists('ppb_sipadu_collect_drive_file_ids')) {
function ppb_sipadu_collect_drive_file_ids($row, $bridge_only = true) {
    $ids = [];
    if (!empty($row['pas_foto_file_id'])) {
        $ids[] = (string) $row['pas_foto_file_id'];
    } elseif (!$bridge_only && !empty($row['pas_foto_link'])) {
        $eid = ppb_sipadu_extract_gdrive_id($row['pas_foto_link']);
        if ($eid !== '') $ids[] = $eid;
    }
    $berkas = json_decode((string) ($row['berkas_json'] ?? '{}'), true);
    if (is_array($berkas)) {
        foreach ($berkas as $val) {
            if (!is_array($val)) continue;
            if (isset($val['url']) || isset($val['file_id']) || isset($val['mode'])) {
                if ($bridge_only && (($val['mode'] ?? '') !== 'gdrive_bridge')) {
                    continue;
                }
                if (!empty($val['file_id'])) {
                    $ids[] = (string) $val['file_id'];
                } elseif (!$bridge_only && !empty($val['url'])) {
                    $eid = ppb_sipadu_extract_gdrive_id($val['url']);
                    if ($eid !== '') $ids[] = $eid;
                }
            } else {
                // Multi-file list (hki_links / sertifikat_links)
                foreach ($val as $sub) {
                    if (is_array($sub)) {
                        if ($bridge_only && (($sub['mode'] ?? '') !== 'gdrive_bridge')) {
                            continue;
                        }
                        if (!empty($sub['file_id'])) {
                            $ids[] = (string) $sub['file_id'];
                        } elseif (!$bridge_only && !empty($sub['url'])) {
                            $eid = ppb_sipadu_extract_gdrive_id($sub['url']);
                            if ($eid !== '') $ids[] = $eid;
                        }
                    } elseif (!$bridge_only && is_string($sub)) {
                        $eid = ppb_sipadu_extract_gdrive_id($sub);
                        if ($eid !== '') $ids[] = $eid;
                    }
                }
            }
        }
    }
    return array_values(array_unique(array_filter($ids)));
}
}

if (!function_exists('ppb_sipadu_bridge_post')) {
function ppb_sipadu_bridge_post($url, array $payload, $timeout = 25) {
    $clean_url = ppb_sipadu_clean_webapp_url($url);
    if ($clean_url === '') {
        return new WP_Error('invalid_bridge_url', 'URL Bridge tidak valid. Harus https://script.google.com/macros/s/.../exec');
    }

    $resp = wp_safe_remote_post($clean_url, [
        'timeout'     => (int) $timeout,
        'redirection' => 0,
        'headers'     => ['Content-Type' => 'application/json'],
        'body'        => wp_json_encode($payload),
    ]);
    if (is_wp_error($resp)) {
        return $resp;
    }

    $status = (int) wp_remote_retrieve_response_code($resp);
    $body   = (string) wp_remote_retrieve_body($resp);

    // Google Apps Script Web App membalas POST dengan 302 ke script.googleusercontent.com
    if (in_array($status, [301, 302, 303, 307, 308], true)) {
        $loc = trim((string) wp_remote_retrieve_header($resp, 'location'));
        $lp  = $loc !== '' ? wp_parse_url($loc) : [];
        $lscheme = strtolower((string) ($lp['scheme'] ?? ''));
        $lhost   = strtolower((string) ($lp['host'] ?? ''));

        if ($lhost === 'accounts.google.com') {
            return new WP_Error('google_auth_required', 'Google mengarahkan ke halaman login. Pastikan di Apps Script "Who has access" diset ke "Anyone" lalu Deploy New version (atau izinkan akses publik di kebijakan Workspace).');
        }
        if ($lscheme !== 'https' || !in_array($lhost, ['script.googleusercontent.com', 'script.google.com'], true)) {
            return new WP_Error('unexpected_redirect', 'Redirect tidak terduga dari Google Apps Script (host: ' . ($lhost ?: '-') . ').');
        }

        $resp = wp_safe_remote_get($loc, [
            'timeout'     => (int) $timeout,
            'redirection' => 2,
        ]);
        if (is_wp_error($resp)) {
            return $resp;
        }
        $status = (int) wp_remote_retrieve_response_code($resp);
        $body   = (string) wp_remote_retrieve_body($resp);
    }

    $json = json_decode($body, true);
    return [
        'status' => $status,
        'body'   => $body,
        'json'   => is_array($json) ? $json : null,
    ];
}
}

if (!function_exists('ppb_sipadu_bridge_delete_files')) {
function ppb_sipadu_bridge_delete_files(array $file_ids) {
    $settings = ppb_sipadu_get_settings();
    if (!ppb_sipadu_has_bridge($settings) || empty($file_ids)) {
        return false;
    }
    $res = ppb_sipadu_bridge_post($settings['gdrive_webapp_url'], [
        'token'    => $settings['gdrive_secret_token'],
        'action'   => 'delete',
        'file_ids' => array_values($file_ids),
    ], 25);
    if (is_wp_error($res)) {
        error_log('SI-PADU-BK delete bridge error: ' . $res->get_error_message());
        return false;
    }
    return is_array($res['json']) && !empty($res['json']['ok']);
}
}

/* ========================================================================== */
/* 2. PUBLIC AJAX ENDPOINTS (UPLOAD PROXY, OTP, SUBMIT, TRACK)                */
/* ========================================================================== */

if (!function_exists('ppb_sipadu_ajax_send_otp')) {
function ppb_sipadu_ajax_send_otp() {
    check_ajax_referer('ppb_sipadu_public_nonce', 'nonce');
    if (!ppb_sipadu_check_rate_limit('otp', 6, 3600)) {
        wp_send_json_error(['message' => 'Terlalu banyak permintaan OTP. Silakan coba lagi nanti.'], 429);
    }
    $settings = ppb_sipadu_get_settings();
    $nim   = sanitize_text_field(wp_unslash($_POST['nim'] ?? ''));
    $nama  = sanitize_text_field(wp_unslash($_POST['nama'] ?? ''));
    $email_in = sanitize_email(wp_unslash($_POST['email'] ?? ''));
    $tracking_code = strtoupper(trim(sanitize_text_field(wp_unslash($_POST['tracking_code'] ?? ''))));

    if (!ppb_sipadu_check_nim_rate_limit('otp', $nim, 5, 3600)) {
        wp_send_json_error(['message' => 'Terlalu banyak permintaan OTP untuk NIM ini. Silakan coba lagi nanti.'], 429);
    }

    $target_email = '';
    if ($tracking_code !== '') {
        global $wpdb;
        $table = ppb_sipadu_table_name();
        $row = $wpdb->get_row($wpdb->prepare("SELECT nim, email FROM {$table} WHERE tracking_code = %s LIMIT 1", $tracking_code), ARRAY_A);
        $norm_nim = preg_replace('/[^0-9A-Za-z]/', '', $nim);
        if (!$row || preg_replace('/[^0-9A-Za-z]/', '', (string) $row['nim']) !== $norm_nim) {
            wp_send_json_error(['message' => 'Kombinasi Kode Tracking dan NIM tidak ditemukan.'], 404);
        }
        $target_email = sanitize_email((string) ($row['email'] ?? ''));
        $id_nim = (string) $row['nim'];
    } else {
        $id_check = ppb_sipadu_verify_student_identity($nim, $nama, $settings);
        if (is_wp_error($id_check)) {
            wp_send_json_error(['message' => $id_check->get_error_message()], 400);
        }
        $id_nim = $id_check['nim'];
        // Jika master data memiliki email terdaftar, WAJIB kirim OTP ke email master (bukan input bebas)
        if (!empty($id_check['master_email']) && is_email($id_check['master_email'])) {
            $target_email = $id_check['master_email'];
        } elseif (is_email($email_in)) {
            $target_email = $email_in;
        }
    }

    if (!is_email($target_email)) {
        wp_send_json_error(['message' => 'Alamat email valid tidak tersedia untuk NIM ini.'], 400);
    }

    $sent = ppb_sipadu_send_otp_code($id_nim, $target_email);
    if (!$sent) {
        wp_send_json_error(['message' => 'Gagal mengirim OTP ke email. Silakan coba lagi atau hubungi admin.'], 500);
    }
    wp_send_json_success([
        'message' => 'Kode OTP 6 digit telah dikirim ke ' . ppb_sipadu_mask_email($target_email) . '.',
    ]);
}
}
add_action('wp_ajax_ppb_sipadu_send_otp', 'ppb_sipadu_ajax_send_otp');
add_action('wp_ajax_nopriv_ppb_sipadu_send_otp', 'ppb_sipadu_ajax_send_otp');

if (!function_exists('ppb_sipadu_ajax_upload_file')) {
function ppb_sipadu_ajax_upload_file() {
    check_ajax_referer('ppb_sipadu_public_nonce', 'nonce');
    if (!ppb_sipadu_check_rate_limit('upload', 40, 3600)) {
        wp_send_json_error(['message' => 'Batas unggah sementara tercapai. Silakan coba lagi dalam beberapa menit.'], 429);
    }

    $settings = ppb_sipadu_get_settings();
    if (!ppb_sipadu_has_bridge($settings)) {
        wp_send_json_error([
            'code'    => 'bridge_unconfigured',
            'message' => 'Upload langsung ke Google Drive belum dikonfigurasi. Silakan tempelkan link Google Drive secara manual.',
        ], 503);
    }

    // Verifikasi identitas mahasiswa sebelum memproses upload & meneruskan ke Google Drive
    $nim_in   = sanitize_text_field(wp_unslash($_POST['nim'] ?? ''));
    $nama_in  = sanitize_text_field(wp_unslash($_POST['nama'] ?? ''));
    $id_check = ppb_sipadu_verify_student_identity($nim_in, $nama_in, $settings);
    if (is_wp_error($id_check)) {
        wp_send_json_error(['message' => $id_check->get_error_message()], 400);
    }
    if (!ppb_sipadu_check_nim_rate_limit('upload', $id_check['nim'], 25, 3600)) {
        wp_send_json_error(['message' => 'Batas unggah untuk NIM ini tercapai sementara. Silakan coba lagi nanti.'], 429);
    }

    if (empty($_FILES['file']) || !is_array($_FILES['file']) || (int) ($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        wp_send_json_error(['message' => 'File tidak diterima atau terjadi kesalahan saat mengunggah.'], 400);
    }

    $tmp_path = (string) ($_FILES['file']['tmp_name'] ?? '');
    if ($tmp_path === '' || !is_uploaded_file($tmp_path)) {
        wp_send_json_error(['message' => 'Berkas unggahan tidak valid.'], 400);
    }

    $max_bytes = (int) $settings['gdrive_max_mb'] * 1024 * 1024;
    $file_size = (int) ($_FILES['file']['size'] ?? 0);
    if ($file_size <= 0 || $file_size > $max_bytes) {
        wp_send_json_error(['message' => 'Ukuran file melebihi batas maksimal ' . (int) $settings['gdrive_max_mb'] . ' MB.'], 400);
    }

    $jenis = sanitize_text_field(wp_unslash($_POST['jenis'] ?? 'Dokumen'));
    $allowed_jenis = [
        'Pas_Foto', 'Draf_Proposal', 'Lembar_Pengesahan', 'SK_Turnitin',
        'Draf_Skripsi', 'Artikel', 'Kartu_Bimbingan', 'Bukti_Turnitin', 'HKI', 'Sertifikat',
    ];
    if (!in_array($jenis, $allowed_jenis, true)) {
        wp_send_json_error(['message' => 'Jenis berkas tidak dikenali.'], 400);
    }

    $raw_bytes = file_get_contents($tmp_path);
    if ($raw_bytes === false || strlen($raw_bytes) === 0) {
        wp_send_json_error(['message' => 'Gagal membaca isi berkas sementara.'], 500);
    }
    if (strlen($raw_bytes) > $max_bytes) {
        wp_send_json_error(['message' => 'Ukuran file melebihi batas maksimal ' . (int) $settings['gdrive_max_mb'] . ' MB.'], 400);
    }

    // Validasi ketat konten (magic bytes PDF / getimagesize untuk Pas Foto)
    $mime_type = 'application/pdf';
    if ($jenis === 'Pas_Foto') {
        $img_info = @getimagesize($tmp_path);
        $allowed_img_mimes = ['image/jpeg', 'image/png', 'image/webp'];
        if (!$img_info || empty($img_info['mime']) || !in_array($img_info['mime'], $allowed_img_mimes, true)) {
            wp_send_json_error(['message' => 'Pas Foto harus berupa file gambar JPG, PNG, atau WebP yang valid.'], 400);
        }
        $mime_type = $img_info['mime'];
    } else {
        if (substr($raw_bytes, 0, 5) !== '%PDF-') {
            wp_send_json_error(['message' => 'File dokumen wajib berformat PDF yang valid.'], 400);
        }
        $mime_type = 'application/pdf';
    }

    $nim      = preg_replace('/[^0-9A-Za-z_-]/', '', $id_check['nim']);
    $nama     = sanitize_text_field($id_check['nama']);
    $email_in = sanitize_email(wp_unslash($_POST['email'] ?? ''));
    $angkatan = preg_replace('/[^0-9]/', '', sanitize_text_field(wp_unslash($_POST['angkatan'] ?? date('Y'))));
    $judul    = sanitize_text_field(wp_unslash($_POST['judul'] ?? 'Dokumen'));
    $old_fid  = sanitize_text_field(wp_unslash($_POST['old_file_id'] ?? ''));
    $old_link = esc_url_raw(wp_unslash($_POST['old_link'] ?? ''));
    $trk_code = strtoupper(trim(sanitize_text_field(wp_unslash($_POST['tracking_code'] ?? ''))));
    $edit_tok = trim(sanitize_text_field(wp_unslash($_POST['edit_token'] ?? '')));

    if (strlen($angkatan) !== 4) {
        $angkatan = date('Y');
    }

    // Hanya izinkan penghapusan file lama jika record & kepemilikan edit_token + file_id valid di DB
    $allow_replace = false;
    $verified_old_fid = '';
    if ($trk_code !== '' && ($old_fid !== '' || $old_link !== '')) {
        global $wpdb;
        $table = ppb_sipadu_table_name();
        $ex = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE tracking_code = %s LIMIT 1", $trk_code), ARRAY_A);
        if ($ex && (int) $ex['is_locked'] === 0
            && preg_replace('/[^0-9A-Za-z]/', '', (string) $ex['nim']) === preg_replace('/[^0-9A-Za-z]/', '', $id_check['nim'])
            && (current_user_can(ppb_sipadu_admin_cap()) || ppb_sipadu_verify_edit_token($edit_tok, (string) ($ex['edit_token_hash'] ?? '')))
        ) {
            $owned_ids = ppb_sipadu_collect_drive_file_ids($ex, true);
            $cand = $old_fid !== '' ? $old_fid : ppb_sipadu_extract_gdrive_id($old_link);
            if ($cand !== '' && in_array($cand, $owned_ids, true)) {
                $allow_replace = true;
                $verified_old_fid = $cand;
            }
        }
    }

    // Hanya kirim undangan viewer Google Drive jika email cocok dengan master email akademik
    $allow_share_email = false;
    $share_email = '';
    if (!empty($id_check['master_email']) && is_email($id_check['master_email'])) {
        $allow_share_email = true;
        $share_email = $id_check['master_email'];
    } elseif ($email_in !== '' && !empty($trk_code) && !empty($edit_tok)) {
        global $wpdb;
        $table = ppb_sipadu_table_name();
        $ex_em = $wpdb->get_row($wpdb->prepare("SELECT email, edit_token_hash, nim FROM {$table} WHERE tracking_code = %s LIMIT 1", $trk_code), ARRAY_A);
        if ($ex_em && preg_replace('/[^0-9A-Za-z]/', '', (string) $ex_em['nim']) === preg_replace('/[^0-9A-Za-z]/', '', $id_check['nim'])
            && ppb_sipadu_verify_edit_token($edit_tok, (string) ($ex_em['edit_token_hash'] ?? ''))
            && strtolower((string) $ex_em['email']) === strtolower($email_in)
        ) {
            $allow_share_email = true;
            $share_email = $email_in;
        }
    }

    $payload = [
        'token'             => $settings['gdrive_secret_token'],
        'action'            => 'upload',
        'allow_replace'     => $allow_replace,
        'allow_share_email' => $allow_share_email,
        'mime_type'         => $mime_type,
        'file_base64'       => base64_encode($raw_bytes),
        'metadata'          => [
            'nim'         => $nim,
            'nama'        => $nama,
            'email'       => $share_email,
            'angkatan'    => $angkatan,
            'tahun'       => (int) date('Y'),
            'jenis'       => $jenis,
            'judul'       => $judul ?: $jenis,
            'old_file_id' => $verified_old_fid,
        ],
    ];

    // Langsung hapus buffer dari memory setelah encoded
    unset($raw_bytes);

    $res = ppb_sipadu_bridge_post($settings['gdrive_webapp_url'], $payload, 55);

    if (is_wp_error($res)) {
        error_log('SI-PADU-BK upload bridge error: ' . $res->get_error_message());
        wp_send_json_error([
            'code'    => 'bridge_timeout',
            'message' => 'Gagal menghubungi Google Drive Bridge. Silakan coba lagi atau gunakan tautan Google Drive manual.',
        ]);
    }

    $body = (string) $res['body'];
    $json = $res['json'];
    if (!is_array($json) || empty($json['ok']) || empty($json['drive_view_link'])) {
        error_log('SI-PADU-BK upload bridge invalid response (HTTP ' . (int) $res['status'] . '): ' . substr($body, 0, 300));
        $err_msg = (is_array($json) && !empty($json['error'])) ? sanitize_text_field((string) $json['error']) : 'Gagal memproses berkas pada Google Drive Bridge.';
        wp_send_json_error(['message' => $err_msg]);
    }

    wp_send_json_success([
        'drive_file_id'   => sanitize_text_field((string) ($json['drive_file_id'] ?? '')),
        'drive_view_link' => ppb_sipadu_clean_gdrive_url((string) $json['drive_view_link']),
        'nama_file'       => sanitize_text_field((string) ($json['nama_file'] ?? '')),
        'mode'            => 'gdrive_bridge',
    ]);
}
}
add_action('wp_ajax_ppb_sipadu_upload_file', 'ppb_sipadu_ajax_upload_file');
add_action('wp_ajax_nopriv_ppb_sipadu_upload_file', 'ppb_sipadu_ajax_upload_file');

if (!function_exists('ppb_sipadu_parse_file_entry')) {
function ppb_sipadu_parse_file_entry($raw) {
    if (!is_array($raw)) {
        return null;
    }
    $url = ppb_sipadu_clean_gdrive_url($raw['url'] ?? '');
    if ($url === '') {
        return null;
    }
    $file_id = sanitize_text_field((string) ($raw['file_id'] ?? ''));
    if ($file_id === '') {
        $file_id = ppb_sipadu_extract_gdrive_id($url);
    }
    $mode = (($raw['mode'] ?? '') === 'gdrive_bridge') ? 'gdrive_bridge' : 'gdrive_link';
    $name = sanitize_text_field((string) ($raw['name'] ?? 'Dokumen Drive'));
    return [
        'url'     => $url,
        'file_id' => $file_id,
        'name'    => $name ?: 'Dokumen Drive',
        'mode'    => $mode,
    ];
}
}

if (!function_exists('ppb_sipadu_ajax_submit')) {
function ppb_sipadu_ajax_submit() {
    check_ajax_referer('ppb_sipadu_public_nonce', 'nonce');
    if (!ppb_sipadu_check_rate_limit('submit', 12, 3600)) {
        wp_send_json_error(['message' => 'Terlalu banyak percobaan submit. Silakan tunggu beberapa menit.'], 429);
    }

    global $wpdb;
    $table    = ppb_sipadu_table_name();
    $settings = ppb_sipadu_get_settings();

    $jenis = sanitize_key(wp_unslash($_POST['jenis'] ?? 'proposal'));
    if (!in_array($jenis, ['proposal', 'hasil'], true)) {
        wp_send_json_error(['message' => 'Jenis ujian tidak valid.'], 400);
    }

    $tracking_code = strtoupper(trim(sanitize_text_field(wp_unslash($_POST['tracking_code'] ?? ''))));
    $edit_token_in = trim(sanitize_text_field(wp_unslash($_POST['edit_token'] ?? '')));
    $otp_code_in   = sanitize_text_field(wp_unslash($_POST['otp_code'] ?? ''));
    $is_update     = ($tracking_code !== '');
    $existing      = null;

    if ($is_update) {
        $existing = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE tracking_code = %s LIMIT 1", $tracking_code), ARRAY_A);
        if (!$existing) {
            wp_send_json_error(['message' => 'Data pendaftaran dengan kode tracking tersebut tidak ditemukan.'], 404);
        }
        if ((int) $existing['is_locked'] === 1) {
            wp_send_json_error(['message' => 'Pendaftaran ini telah diterima dan dikunci oleh Admin sehingga tidak dapat diubah lagi.'], 403);
        }
        $jenis = (string) $existing['jenis'];
    }

    // Identitas & Biodata Wajib
    $nim_in        = sanitize_text_field(wp_unslash($_POST['nim'] ?? ''));
    $nama_in       = sanitize_text_field(wp_unslash($_POST['nama'] ?? ''));
    $email         = sanitize_email(wp_unslash($_POST['email'] ?? ''));
    $angkatan      = (int) ($_POST['angkatan'] ?? 0);
    $jenjang       = sanitize_key(wp_unslash($_POST['jenjang'] ?? 's1'));
    $no_hp         = sanitize_text_field(wp_unslash($_POST['no_hp'] ?? ''));
    $alamat        = sanitize_textarea_field(wp_unslash($_POST['alamat'] ?? ''));
    $nama_wali     = sanitize_text_field(wp_unslash($_POST['nama_wali'] ?? ''));
    $hubungan_wali = sanitize_text_field(wp_unslash($_POST['hubungan_wali'] ?? ''));
    $kontak_wali   = sanitize_text_field(wp_unslash($_POST['kontak_wali'] ?? ''));

    $id_check = ppb_sipadu_verify_student_identity($nim_in, $nama_in, $settings);
    if (is_wp_error($id_check)) {
        wp_send_json_error(['message' => $id_check->get_error_message()], 400);
    }

    if (!ppb_sipadu_check_nim_rate_limit('submit', $id_check['nim'], 8, 3600)) {
        wp_send_json_error(['message' => 'Terlalu banyak percobaan pengiriman untuk NIM ini. Silakan tunggu beberapa menit.'], 429);
    }

    if ($is_update) {
        if (preg_replace('/[^0-9A-Za-z]/', '', (string) $existing['nim']) !== preg_replace('/[^0-9A-Za-z]/', '', $id_check['nim'])) {
            wp_send_json_error(['message' => 'NIM tidak sesuai dengan kode tracking pendaftaran.'], 403);
        }
        // Wajibkan bukti kepemilikan: Token Edit valid ATAU OTP email terdaftar
        $has_edit_auth = ppb_sipadu_verify_edit_token($edit_token_in, (string) ($existing['edit_token_hash'] ?? ''));
        $has_otp_auth  = (!$has_edit_auth && $otp_code_in !== '' && ppb_sipadu_verify_otp_code($id_check['nim'], (string) $existing['email'], $otp_code_in));
        if (!$has_edit_auth && !$has_otp_auth) {
            wp_send_json_error(['message' => 'Token Edit tidak valid. Gunakan Token Edit dari email bukti pendaftaran atau verifikasi OTP terlebih dahulu.'], 403);
        }
        // Jangan izinkan penggantian email tanpa OTP pada email baru
        if (strtolower($email) !== strtolower((string) $existing['email'])) {
            if (!ppb_sipadu_verify_otp_code($id_check['nim'], $email, $otp_code_in)) {
                $email = (string) $existing['email'];
            }
        }
    } else {
        // Cegah duplikasi pengajuan untuk NIM + jenis ujian yang sama
        $dup_code = (string) $wpdb->get_var($wpdb->prepare(
            "SELECT tracking_code FROM {$table} WHERE nim = %s AND jenis = %s LIMIT 1",
            $id_check['nim'],
            $jenis
        ));
        if ($dup_code !== '') {
            wp_send_json_error([
                'message' => 'NIM Anda sudah terdaftar untuk ujian ini (Kode: ' . $dup_code . '). Silakan gunakan tab Lacak, Edit & Revisi untuk memperbarui data.',
            ], 409);
        }
    }

    if (!is_email($email)) {
        wp_send_json_error(['message' => 'Email mahasiswa wajib diisi dengan format valid.'], 400);
    }
    if ($angkatan < 2000 || $angkatan > ((int) date('Y') + 1)) {
        wp_send_json_error(['message' => 'Tahun angkatan tidak valid.'], 400);
    }
    if ($no_hp === '' || $alamat === '' || $nama_wali === '' || $hubungan_wali === '' || $kontak_wali === '') {
        wp_send_json_error(['message' => 'Lengkapi seluruh biodata mahasiswa (No. HP, Alamat) dan Data Wali (Nama, Hubungan, Kontak).'], 400);
    }

    // OTP wajib pada pendaftaran baru bila toggle aktif
    if (!$is_update && !empty($settings['require_otp'])) {
        $otp_target = (!empty($id_check['master_email']) && is_email($id_check['master_email'])) ? $id_check['master_email'] : $email;
        if (!ppb_sipadu_verify_otp_code($id_check['nim'], $otp_target, $otp_code_in)) {
            wp_send_json_error(['message' => 'Kode OTP tidak valid atau sudah kedaluwarsa.'], 400);
        }
    }

    $prodi_options = ppb_sipadu_get_prodi_options();
    if (!isset($prodi_options[$jenjang])) {
        $jenjang = isset($prodi_options[$id_check['jenjang']]) ? $id_check['jenjang'] : array_key_first($prodi_options);
    }
    $prodi = $prodi_options[$jenjang] ?? 'S1 Bimbingan dan Konseling';

    // Pas Foto wajib
    $pas_foto_raw = json_decode((string) wp_unslash($_POST['pas_foto_json'] ?? '{}'), true);
    $pas_foto     = ppb_sipadu_parse_file_entry($pas_foto_raw);
    if (!$pas_foto) {
        wp_send_json_error(['message' => 'Pas Foto wajib diunggah (atau sertakan link Google Drive yang valid).'], 400);
    }

    // Data Ujian
    $judul        = sanitize_textarea_field(wp_unslash($_POST['judul'] ?? ''));
    $pembimbing_1 = sanitize_text_field(wp_unslash($_POST['pembimbing_1'] ?? ''));
    $pembimbing_2 = sanitize_text_field(wp_unslash($_POST['pembimbing_2'] ?? ''));
    $moderator    = sanitize_text_field(wp_unslash($_POST['moderator'] ?? ''));
    $notulen      = sanitize_text_field(wp_unslash($_POST['notulen'] ?? ''));
    $penanggap_1  = sanitize_text_field(wp_unslash($_POST['penanggap_1'] ?? ''));
    $penanggap_2  = sanitize_text_field(wp_unslash($_POST['penanggap_2'] ?? ''));

    // Validasi pembimbing & penanggap/penguji terhadap direktori dosen (bila tersedia)
    $dosen_opts = ppb_sipadu_get_dosen_options();
    if (!empty($dosen_opts)) {
        $allowed_dosen = array_map(function ($d) { return (string) $d['nama']; }, $dosen_opts);
        if (!in_array($pembimbing_1, $allowed_dosen, true) || !in_array($pembimbing_2, $allowed_dosen, true)) {
            wp_send_json_error(['message' => 'Pilihan Dosen Pembimbing 1 & 2 harus dipilih dari daftar resmi direktori dosen.'], 400);
        }
        $legacy_p1 = ($is_update && $existing) ? (string) ($existing['penanggap_1'] ?? '') : '';
        $legacy_p2 = ($is_update && $existing) ? (string) ($existing['penanggap_2'] ?? '') : '';
        $ok_p1 = in_array($penanggap_1, $allowed_dosen, true) || ($is_update && $penanggap_1 === $legacy_p1);
        $ok_p2 = in_array($penanggap_2, $allowed_dosen, true) || ($is_update && $penanggap_2 === $legacy_p2);
        if (!$ok_p1 || !$ok_p2) {
            wp_send_json_error(['message' => 'Pilihan Penanggap Utama / Penguji 1 & 2 harus dipilih dari daftar resmi direktori dosen.'], 400);
        }
    }

    // Validasi Notulen (cukup NIM saja agar keikutsertaan terdata akurat)
    $legacy_notulen = ($is_update && $existing) ? trim((string) ($existing['notulen'] ?? '')) : '';
    $notulen_is_legacy_same = ($is_update && $legacy_notulen !== '' && $notulen === $legacy_notulen && !ppb_sipadu_is_nim_format($legacy_notulen));
    if (!$notulen_is_legacy_same) {
        $notulen = ppb_sipadu_clean_nim($notulen);
        if (!ppb_sipadu_is_nim_format($notulen)) {
            wp_send_json_error(['message' => 'Notulen wajib diisi dengan NIM yang valid (6–20 digit angka).'], 400);
        }
        if ($notulen === ppb_sipadu_clean_nim($id_check['nim'])) {
            wp_send_json_error(['message' => 'NIM Notulen tidak boleh sama dengan NIM pendaftar.'], 400);
        }
        if (!empty($settings['require_registered_nim']) && function_exists('ppb_surat_lookup_mahasiswa_by_nim')) {
            $not_mhs = ppb_surat_lookup_mahasiswa_by_nim($notulen);
            if (empty($not_mhs['found'])) {
                wp_send_json_error(['message' => "NIM Notulen ({$notulen}) tidak ditemukan pada Master Data Mahasiswa."], 400);
            }
        }
    }

    // Validasi Daftar Audiensi (cukup NIM saja, tanpa duplikat)
    $legacy_aud_arr = [];
    if ($is_update && $existing) {
        $la = json_decode((string) ($existing['audiensi_json'] ?? '[]'), true);
        if (is_array($la)) {
            $legacy_aud_arr = array_map(function ($v) { return trim((string) $v); }, $la);
        }
    }
    $raw_audiensi = json_decode((string) wp_unslash($_POST['audiensi_json'] ?? '[]'), true);
    $audiensi     = [];
    $seen_aud     = [];
    $own_nim_cl   = ppb_sipadu_clean_nim($id_check['nim']);
    if (is_array($raw_audiensi)) {
        foreach ($raw_audiensi as $idx => $a) {
            $raw_a = trim(sanitize_text_field((string) $a));
            if ($raw_a === '') continue;
            $is_legacy_same = ($is_update && !empty($legacy_aud_arr) && in_array($raw_a, $legacy_aud_arr, true) && !ppb_sipadu_is_nim_format($raw_a));
            if ($is_legacy_same) {
                $audiensi[] = $raw_a;
                continue;
            }
            $clean_a = ppb_sipadu_clean_nim($raw_a);
            if (!ppb_sipadu_is_nim_format($clean_a)) {
                wp_send_json_error(['message' => 'Audiensi #' . ($idx + 1) . ' wajib diisi dengan NIM yang valid (6–20 digit angka).'], 400);
            }
            if ($clean_a === $own_nim_cl) {
                wp_send_json_error(['message' => "NIM Audiensi ({$clean_a}) tidak boleh sama dengan NIM pendaftar."], 400);
            }
            if (!$notulen_is_legacy_same && $clean_a === $notulen) {
                wp_send_json_error(['message' => "NIM Audiensi ({$clean_a}) tidak boleh sama dengan NIM Notulen."], 400);
            }
            if (isset($seen_aud[$clean_a])) {
                wp_send_json_error(['message' => "NIM Audiensi {$clean_a} diisi lebih dari satu kali. Setiap audiensi harus berbeda."], 400);
            }
            if (!empty($settings['require_registered_nim']) && function_exists('ppb_surat_lookup_mahasiswa_by_nim')) {
                $aud_mhs = ppb_surat_lookup_mahasiswa_by_nim($clean_a);
                if (empty($aud_mhs['found'])) {
                    wp_send_json_error(['message' => 'NIM Audiensi #' . ($idx + 1) . " ({$clean_a}) tidak ditemukan pada Master Data Mahasiswa."], 400);
                }
            }
            $seen_aud[$clean_a] = true;
            $audiensi[] = $clean_a;
        }
    }

    $required_aud = ($jenis === 'hasil') ? 10 : 6;
    if ($judul === '' || $pembimbing_1 === '' || $pembimbing_2 === '' || $notulen === '' || $penanggap_1 === '' || $penanggap_2 === '') {
        wp_send_json_error(['message' => 'Lengkapi judul, pembimbing 1 & 2, notulen, serta penanggap utama 1 & 2.'], 400);
    }
    if ($jenis === 'proposal' && $moderator === '') {
        wp_send_json_error(['message' => 'Nama Moderator wajib diisi untuk pendaftaran Ujian Proposal.'], 400);
    }
    if (count($audiensi) < $required_aud) {
        wp_send_json_error(['message' => "Daftar audiensi wajib diisi lengkap sebanyak {$required_aud} orang."], 400);
    }
    $audiensi = array_slice($audiensi, 0, $required_aud);

    $raw_berkas = json_decode((string) wp_unslash($_POST['berkas_json'] ?? '{}'), true);
    if (!is_array($raw_berkas)) $raw_berkas = [];
    $clean_berkas      = [];
    $judul_artikel     = '';
    $link_artikel      = '';
    $validator_artikel = '';

    if ($jenis === 'proposal') {
        $req_keys = [
            'draf_proposal'     => 'Draf Proposal (PDF)',
            'lembar_pengesahan' => 'Lembar Pengesahan (PDF)',
            'sk_turnitin'       => 'Surat Keterangan Turnitin (PDF)',
        ];
        foreach ($req_keys as $k => $lbl) {
            $parsed = ppb_sipadu_parse_file_entry($raw_berkas[$k] ?? null);
            if (!$parsed) {
                wp_send_json_error(['message' => "Berkas wajib belum lengkap: {$lbl}."], 400);
            }
            $clean_berkas[$k] = $parsed;
        }
    } else {
        $judul_artikel     = sanitize_text_field(wp_unslash($_POST['judul_artikel'] ?? ''));
        $link_artikel      = esc_url_raw(trim((string) wp_unslash($_POST['link_artikel'] ?? '')));
        $validator_artikel = sanitize_text_field(wp_unslash($_POST['validator_artikel'] ?? ''));
        if ($judul_artikel === '' || $link_artikel === '' || !preg_match('#^https?://#i', $link_artikel)) {
            wp_send_json_error(['message' => 'Judul Artikel dan Link Artikel (https://...) wajib diisi untuk Ujian Hasil.'], 400);
        }
        $legacy_validator = ($is_update && $existing) ? trim((string) ($existing['validator_artikel'] ?? '')) : '';
        if ($validator_artikel === '') {
            wp_send_json_error(['message' => 'Dosen Validator Artikel wajib dipilih untuk Ujian Hasil.'], 400);
        }
        if (!empty($dosen_opts)) {
            $allowed_dosen_val = array_map(function ($d) { return (string) $d['nama']; }, $dosen_opts);
            $ok_val = in_array($validator_artikel, $allowed_dosen_val, true) || ($is_update && $legacy_validator !== '' && $validator_artikel === $legacy_validator);
            if (!$ok_val) {
                wp_send_json_error(['message' => 'Pilihan Dosen Validator Artikel harus dipilih dari daftar resmi direktori dosen.'], 400);
            }
        }
        $req_keys = [
            'draf_skripsi'    => 'Draf Skripsi (PDF)',
            'file_artikel'    => 'File Artikel (PDF)',
            'kartu_bimbingan' => 'Kartu Bimbingan (PDF)',
            'bukti_turnitin'  => 'Bukti Turnitin (PDF)',
        ];
        foreach ($req_keys as $k => $lbl) {
            $parsed = ppb_sipadu_parse_file_entry($raw_berkas[$k] ?? null);
            if (!$parsed) {
                wp_send_json_error(['message' => "Berkas wajib belum lengkap: {$lbl}."], 400);
            }
            $clean_berkas[$k] = $parsed;
        }
        foreach (['hki_links', 'sertifikat_links'] as $mk) {
            $list = [];
            if (!empty($raw_berkas[$mk]) && is_array($raw_berkas[$mk])) {
                foreach ($raw_berkas[$mk] as $it) {
                    $parsed = ppb_sipadu_parse_file_entry($it);
                    if ($parsed) {
                        $list[] = $parsed;
                    }
                }
            }
            $clean_berkas[$mk] = $list;
        }
    }

    $now  = current_time('mysql');
    $year = (int) date('Y');

    $data = [
        'jenis'            => $jenis,
        'nim'              => $id_check['nim'],
        'nama'             => $id_check['nama'],
        'nama_input'       => (string) ($id_check['nama_input'] ?? $id_check['nama']),
        'email'            => $email,
        'angkatan'         => $angkatan,
        'prodi'            => $prodi,
        'jenjang'          => $jenjang,
        'no_hp'            => $no_hp,
        'alamat'           => $alamat,
        'pas_foto_link'    => $pas_foto['url'],
        'pas_foto_file_id' => $pas_foto['file_id'],
        'nama_wali'        => $nama_wali,
        'hubungan_wali'    => $hubungan_wali,
        'kontak_wali'      => $kontak_wali,
        'judul'            => $judul,
        'pembimbing_1'     => $pembimbing_1,
        'pembimbing_2'     => $pembimbing_2,
        'moderator'        => ($jenis === 'proposal') ? $moderator : '',
        'notulen'          => $notulen,
        'penanggap_1'      => $penanggap_1,
        'penanggap_2'      => $penanggap_2,
        'audiensi_json'    => wp_json_encode($audiensi, JSON_UNESCAPED_UNICODE),
        'judul_artikel'    => $judul_artikel,
        'link_artikel'     => $link_artikel,
        'validator_artikel' => $validator_artikel,
        'berkas_json'      => wp_json_encode($clean_berkas, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'status'           => 'menunggu_review',
        'updated_at'       => $now,
    ];

    if ($is_update) {
        $data['catatan_admin'] = $existing['status'] === 'revisi' ? '' : (string) ($existing['catatan_admin'] ?? '');
        $ok = $wpdb->update($table, $data, ['id' => (int) $existing['id']]);
        if ($ok === false) {
            wp_send_json_error(['message' => 'Gagal menyimpan perubahan pendaftaran.'], 500);
        }
        $saved = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", (int) $existing['id']), ARRAY_A);
        wp_send_json_success([
            'message' => 'Perubahan pendaftaran berhasil disimpan dan dikembalikan ke status Menunggu Review Admin.',
            'entry'   => ppb_sipadu_format_row_for_client($saved),
        ]);
    } else {
        $plain_edit_token      = ppb_sipadu_generate_edit_token();
        $data['tracking_code'] = ppb_sipadu_generate_tracking_code($jenis, $year);
        $data['edit_token_hash'] = ppb_sipadu_hash_edit_token($plain_edit_token);
        $data['is_locked']     = 0;
        $data['tahun']         = $year;
        $data['created_at']    = $now;
        $ok = $wpdb->insert($table, $data);
        if ($ok === false) {
            wp_send_json_error(['message' => 'Gagal menyimpan pendaftaran baru.'], 500);
        }
        $new_id = (int) $wpdb->insert_id;
        $saved  = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $new_id), ARRAY_A);
        ppb_sipadu_notify_email($saved, 'submitted', $plain_edit_token);
        wp_send_json_success([
            'message'    => 'Pendaftaran berhasil dikirim! Simpan Kode Tracking & Token Edit (rahasia) untuk memantau status atau memperbaiki berkas.',
            'edit_token' => $plain_edit_token,
            'entry'      => ppb_sipadu_format_row_for_client($saved),
        ]);
    }
}
}
add_action('wp_ajax_ppb_sipadu_submit', 'ppb_sipadu_ajax_submit');
add_action('wp_ajax_nopriv_ppb_sipadu_submit', 'ppb_sipadu_ajax_submit');

if (!function_exists('ppb_sipadu_ajax_track')) {
function ppb_sipadu_ajax_track() {
    check_ajax_referer('ppb_sipadu_public_nonce', 'nonce');
    if (!ppb_sipadu_check_rate_limit('track', 30, 3600)) {
        wp_send_json_error(['message' => 'Terlalu banyak percobaan pelacakan. Silakan coba lagi nanti.'], 429);
    }

    global $wpdb;
    $table = ppb_sipadu_table_name();
    $code  = strtoupper(trim(sanitize_text_field(wp_unslash($_POST['tracking_code'] ?? ''))));
    $nim   = preg_replace('/[^0-9A-Za-z]/', '', trim(sanitize_text_field(wp_unslash($_POST['nim'] ?? ''))));
    $edit_tok = trim(sanitize_text_field(wp_unslash($_POST['edit_token'] ?? '')));
    $otp_in   = sanitize_text_field(wp_unslash($_POST['otp_code'] ?? ''));

    if ($code === '' || strlen($nim) < 6) {
        wp_send_json_error(['message' => 'Masukkan Kode Tracking dan NIM yang valid.'], 400);
    }
    if (!ppb_sipadu_check_nim_rate_limit('track', $nim, 20, 3600)) {
        wp_send_json_error(['message' => 'Terlalu banyak percobaan pelacakan untuk NIM ini.'], 429);
    }

    $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE tracking_code = %s LIMIT 1", $code), ARRAY_A);
    if (!$row || preg_replace('/[^0-9A-Za-z]/', '', (string) $row['nim']) !== $nim) {
        wp_send_json_error(['message' => 'Kombinasi Kode Tracking dan NIM tidak ditemukan.'], 404);
    }

    $authorized = ppb_sipadu_verify_edit_token($edit_tok, (string) ($row['edit_token_hash'] ?? ''));
    $issued_token = '';
    if (!$authorized && $otp_in !== '') {
        if (ppb_sipadu_verify_otp_code((string) $row['nim'], (string) $row['email'], $otp_in)) {
            $authorized = true;
            // Terbitkan Token Edit baru yang tersimpan hashed agar sesi edit/upload lancar
            $issued_token = ppb_sipadu_generate_edit_token();
            $wpdb->update($table, ['edit_token_hash' => ppb_sipadu_hash_edit_token($issued_token)], ['id' => (int) $row['id']]);
        } else {
            wp_send_json_error(['message' => 'Kode OTP tidak valid atau sudah kedaluwarsa.'], 403);
        }
    }

    if (!$authorized) {
        // Tanpa Token Edit / OTP: kembalikan ringkasan status saja (tanpa PII, alamat, wali, atau link Drive!)
        wp_send_json_success([
            'authorized' => false,
            'summary'    => [
                'tracking_code' => (string) $row['tracking_code'],
                'jenis'         => (string) $row['jenis'],
                'nim'           => (string) $row['nim'],
                'nama_masked'   => ppb_sipadu_mask_name((string) $row['nama']),
                'email_masked'  => ppb_sipadu_mask_email((string) $row['email']),
                'status'        => (string) $row['status'],
                'catatan_admin' => (string) ($row['catatan_admin'] ?? ''),
                'is_locked'     => (int) $row['is_locked'] === 1,
                'created_at'    => (string) $row['created_at'],
            ],
        ]);
    }

    $resp = [
        'authorized' => true,
        'entry'      => ppb_sipadu_format_row_for_client($row),
    ];
    if ($issued_token !== '') {
        $resp['edit_token'] = $issued_token;
    }
    wp_send_json_success($resp);
}
}
add_action('wp_ajax_ppb_sipadu_track', 'ppb_sipadu_ajax_track');
add_action('wp_ajax_nopriv_ppb_sipadu_track', 'ppb_sipadu_ajax_track');

/* ========================================================================== */
/* 3. SURAT KETERANGAN BUKTI SI-PADU-BK (PRINT-READY HTML / SAVE AS PDF)      */
/* ========================================================================== */

if (!function_exists('ppb_sipadu_render_bukti_page')) {
function ppb_sipadu_render_bukti_page() {
    global $wpdb;
    $table = ppb_sipadu_table_name();
    $id    = (int) ($_GET['id'] ?? 0);
    $code  = sanitize_text_field(wp_unslash($_GET['code'] ?? ''));
    $sig   = sanitize_text_field(wp_unslash($_GET['sig'] ?? ''));

    if ($id <= 0) {
        wp_die('ID pendaftaran tidak valid.', 'SI-PADU-BK', ['response' => 400]);
    }
    $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d LIMIT 1", $id), ARRAY_A);
    if (!$row) {
        wp_die('Data pendaftaran tidak ditemukan.', 'SI-PADU-BK', ['response' => 404]);
    }

    $is_admin_ok = is_user_logged_in() && current_user_can(ppb_sipadu_admin_cap());
    $expected    = ppb_sipadu_bukti_signature((int) $row['id'], (string) $row['tracking_code']);
    $is_sig_ok   = ($code === (string) $row['tracking_code']) && $sig !== '' && hash_equals($expected, $sig);

    if (!$is_admin_ok && !$is_sig_ok) {
        wp_die('Tautan bukti pendaftaran tidak valid atau akses ditolak.', 'SI-PADU-BK', ['response' => 403]);
    }

    $units = function_exists('ppb_get_jurusan_units') ? ppb_get_jurusan_units() : [];
    $jur   = is_array($units['jurusan'] ?? null) ? $units['jurusan'] : [];
    $kajur_nama = trim((string) ($jur['pimpinan_nama'] ?? 'Dr. Suciani Latif, S.Pd., M.Pd.'));
    $kajur_nip  = trim((string) ($jur['pimpinan_nip'] ?? ''));

    $is_verified = !empty($row['is_locked']);
    $is_proposal = ($row['jenis'] === 'proposal');
    $jenis_label = $is_proposal ? 'Ujian Proposal' : 'Ujian Hasil';
    $judul_label = $is_proposal ? 'Judul Proposal' : ($row['jenjang'] === 's2' ? 'Judul Tesis' : ($row['jenjang'] === 's3' ? 'Judul Disertasi' : 'Judul Skripsi'));
    $p1_label    = ($row['jenjang'] === 's3') ? 'Promotor' : 'Pembimbing 1';
    $p2_label    = ($row['jenjang'] === 's3') ? 'Ko-Promotor' : 'Pembimbing 2';
    $status_text = $is_verified
        ? 'DITERIMA & DIKUNCI'
        : ($row['status'] === 'revisi' ? 'PERLU REVISI' : 'MENUNGGU REVIEW ADMIN');

    $tgl_str = date_i18n('d F Y', strtotime((string) $row['created_at']) ?: time());
    $logo_url = '';
    if (function_exists('get_template_directory_uri') && function_exists('get_template_directory')) {
        $candidates = [
            '/assets/img/logo_unm.png',
            '/assets/img/logo-black.png',
            '/assets/logo-unm.png',
        ];
        foreach ($candidates as $rel_logo) {
            if (file_exists(get_template_directory() . $rel_logo)) {
                $logo_url = get_template_directory_uri() . $rel_logo;
                break;
            }
        }
    }
    if ($logo_url === '' && function_exists('get_site_icon_url')) {
        $logo_url = (string) get_site_icon_url(128);
    }

    nocache_headers();
    if (!headers_sent()) {
        header('Referrer-Policy: no-referrer');
        header('X-Robots-Tag: noindex, nofollow');
    }
    ?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="referrer" content="no-referrer">
<meta name="robots" content="noindex,nofollow">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo $is_verified ? 'Surat Keterangan' : 'Tanda Terima Sementara'; ?> SI-PADU-BK — <?php echo esc_html($row['nim']); ?></title>
<style>
  * { box-sizing: border-box; }
  body { margin: 0; padding: 24px; background: #f4f4f5; color: #111; font-family: "Times New Roman", Times, Georgia, serif; font-size: 12pt; line-height: 1.55; }
  .toolbar { max-width: 210mm; margin: 0 auto 14px; display: flex; justify-content: space-between; align-items: center; gap: 12px; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
  .toolbar .badge { background: <?php echo $is_verified ? '#dcfce7' : '#fef9c3'; ?>; color: <?php echo $is_verified ? '#166534' : '#854d0e'; ?>; padding: 5px 12px; border-radius: 999px; font-size: 12px; font-weight: 700; }
  .btn-print { background: #0D3B22; color: #fff; border: 0; padding: 10px 18px; border-radius: 8px; font-weight: 600; cursor: pointer; font-size: 13px; }
  .sheet { position: relative; overflow: hidden; max-width: 210mm; min-height: 297mm; margin: 0 auto; background: #fff; padding: 18mm 20mm; box-shadow: 0 10px 30px rgba(0,0,0,.08); }
  .watermark { position: absolute; top: 44%; left: 50%; transform: translate(-50%, -50%) rotate(-32deg); font-size: 42pt; font-weight: bold; color: rgba(185, 28, 28, 0.11); white-space: nowrap; pointer-events: none; letter-spacing: 0.08em; font-family: sans-serif; }
  .kop { display: flex; align-items: center; gap: 14px; border-bottom: 3px solid #000; padding-bottom: 10px; position: relative; margin-bottom: 24px; }
  .kop::after { content: ""; position: absolute; left: 0; right: 0; bottom: -6px; border-bottom: 1px solid #000; }
  .kop img { width: 76px; height: 76px; object-fit: contain; flex-shrink: 0; }
  .kop-text { flex: 1; text-align: center; line-height: 1.25; }
  .kop-text .l1 { font-size: 11.5pt; }
  .kop-text .l2 { font-size: 13.5pt; }
  .kop-text .l3 { font-size: 13pt; font-weight: bold; }
  .kop-text .addr { font-size: 9.5pt; margin-top: 2px; }
  .title { text-align: center; font-size: 14pt; font-weight: bold; text-decoration: underline; margin: 18px 0 4px; }
  .subtitle { text-align: center; font-size: 10.5pt; color: #333; margin-bottom: 22px; }
  .pending-box { border: 1.5px solid #ca8a04; background: #fefce8; color: #854d0e; padding: 10px 14px; border-radius: 6px; font-family: sans-serif; font-size: 10pt; margin: 16px 0; text-align: center; }
  table.meta { width: 100%; border-collapse: collapse; margin: 10px 0 14px; }
  table.meta td { padding: 4px 2px; vertical-align: top; }
  table.meta td.lbl { width: 170px; }
  table.meta td.col { width: 14px; }
  table.meta td.val { font-weight: bold; }
  table.meta td.italic { font-style: italic; font-weight: normal; }
  p.body { text-align: justify; margin: 12px 0; }
  .sign-wrap { display: flex; justify-content: space-between; align-items: flex-end; gap: 24px; margin-top: 40px; }
  .sign-box { width: 250px; text-align: left; }
  .sign-space { height: 64px; }
  .sign-name { font-weight: bold; text-decoration: underline; }
  .qr-verify-box { display: flex; align-items: center; gap: 12px; border: 1px solid #d4d4d8; border-radius: 8px; padding: 8px 10px; background: #fafafa; max-width: 320px; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
  .qr-verify-box svg { display: block; flex-shrink: 0; border: 1px solid #e4e4e7; border-radius: 4px; background: #fff; }
  .qr-verify-meta { font-size: 8.5pt; line-height: 1.4; color: #3f3f46; }
  .qr-verify-meta .qr-t { font-size: 8.5pt; font-weight: 700; color: #0D3B22; letter-spacing: 0.04em; text-transform: uppercase; margin-bottom: 2px; }
  .qr-verify-meta .qr-code { font-family: monospace; font-size: 8pt; color: #52525b; margin-top: 3px; word-break: break-all; }
  .qr-pending-wrap { display: flex; justify-content: flex-start; margin-top: 28px; }
  .foot-code { margin-top: 28px; font-size: 9pt; color: #555; border-top: 1px dashed #ccc; padding-top: 8px; display: flex; justify-content: space-between; flex-wrap: wrap; gap: 6px; font-family: monospace; }
  @media print {
    body { background: #fff; padding: 0; }
    .toolbar { display: none !important; }
    .sheet { box-shadow: none; padding: 14mm 18mm; min-height: auto; }
    .qr-verify-box { background: #fff; }
  }
</style>
</head>
<body>
  <div class="toolbar">
    <div>
      <span class="badge">Status: <?php echo esc_html($status_text); ?></span>
      <span style="font-size:12px;color:#555;margin-left:8px;">Kode: <strong><?php echo esc_html($row['tracking_code']); ?></strong></span>
    </div>
    <button type="button" class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
  </div>

  <div class="sheet">
    <?php if (!$is_verified) : ?>
      <div class="watermark">BELUM DIVERIFIKASI</div>
    <?php endif; ?>

    <div class="kop">
      <?php if ($logo_url !== '') : ?>
        <img src="<?php echo esc_url($logo_url); ?>" alt="Logo UNM">
      <?php endif; ?>
      <div class="kop-text">
        <div class="l1">KEMENTERIAN PENDIDIKAN TINGGI, SAINS, DAN TEKNOLOGI</div>
        <div class="l2">UNIVERSITAS NEGERI MAKASSAR (UNM)</div>
        <div class="l2">FAKULTAS ILMU PENDIDIKAN (FIP)</div>
        <div class="l3">JURUSAN PSIKOLOGI PENDIDIKAN DAN BIMBINGAN</div>
        <div class="addr">Jalan: Tamalate I Tidung, Makassar KP. 90222</div>
        <div class="addr">Telepon: 884457, Fax. (0411) 884457 &bull; Laman: http://fip.unm.ac.id &bull; E-mail: fip@unm.ac.id</div>
      </div>
    </div>

    <div class="title"><?php echo $is_verified ? 'SURAT KETERANGAN' : 'TANDA TERIMA SEMENTARA'; ?></div>
    <div class="subtitle">
      <?php echo $is_verified ? 'Bukti Validasi Pendaftaran ' : 'Bukti Pengajuan Sementara (Belum Diverifikasi) '; ?><?php echo esc_html($jenis_label); ?> &mdash; SI-PADU-BK
    </div>

    <?php if (!$is_verified) : ?>
      <div class="pending-box">
        <strong>PERHATIAN:</strong> Dokumen ini bukan Surat Keterangan resmi. Pendaftaran masih berstatus <strong><?php echo esc_html($status_text); ?></strong> dan belum divalidasi oleh Admin Jurusan.
      </div>
    <?php endif; ?>

    <table class="meta">
      <tr><td class="lbl">Nama Mahasiswa</td><td class="col">:</td><td class="val"><?php echo esc_html($row['nama']); ?></td></tr>
      <tr><td class="lbl">NIM</td><td class="col">:</td><td class="val"><?php echo esc_html($row['nim']); ?></td></tr>
      <tr><td class="lbl">Program Studi</td><td class="col">:</td><td class="val"><?php echo esc_html($row['prodi']); ?></td></tr>
    </table>

    <?php if ($is_verified) : ?>
      <p class="body">
        Telah <strong>BERHASIL</strong> mengunggah data portofolio mandiri serta diverifikasi kesesuaiannya dengan seluruh dokumen syarat ujian dan luaran akademik pada aplikasi SI-PADU-BK, dengan rincian data sebagai berikut:
      </p>
    <?php else : ?>
      <p class="body">
        Telah mengirimkan pengajuan pendaftaran <strong><?php echo esc_html($jenis_label); ?></strong> pada aplikasi SI-PADU-BK dan saat ini menunggu pemeriksaan kelengkapan berkas oleh Admin, dengan rincian sementara sebagai berikut:
      </p>
    <?php endif; ?>

    <table class="meta">
      <tr><td class="lbl"><?php echo esc_html($judul_label); ?></td><td class="col">:</td><td class="italic"><?php echo esc_html($row['judul']); ?></td></tr>
      <tr><td class="lbl"><?php echo esc_html($p1_label); ?></td><td class="col">:</td><td class="val"><?php echo esc_html($row['pembimbing_1'] ?: '-'); ?></td></tr>
      <tr><td class="lbl"><?php echo esc_html($p2_label); ?></td><td class="col">:</td><td class="val"><?php echo esc_html($row['pembimbing_2'] ?: '-'); ?></td></tr>
    </table>

    <?php
    $verify_url = ppb_sipadu_verify_url((int) $row['id'], (string) $row['tracking_code']);
    $verify_sig = ppb_sipadu_verify_signature((int) $row['id'], (string) $row['tracking_code']);
    $verify_fp  = strtoupper(implode('-', str_split(substr($verify_sig, 0, 12), 4)));
    $qr_svg     = function_exists('ppb_sipadu_qr_svg') ? ppb_sipadu_qr_svg($verify_url, $is_verified ? 104 : 88, 4) : '';
    $qr_box_html = '';
    if ($qr_svg !== '') {
        $qr_box_html = '<div class="qr-verify-box">'
            . $qr_svg
            . '<div class="qr-verify-meta">'
            . '<div class="qr-t">' . ($is_verified ? 'Verifikasi Keaslian' : 'Cek Status Pengajuan') . '</div>'
            . '<div>Pindai QR dengan kamera HP untuk memeriksa status resmi langsung dari sistem <strong>SI-PADU-BK</strong>.</div>'
            . '<div class="qr-code">ID: ' . esc_html($verify_fp) . '</div>'
            . '</div></div>';
    }
    ?>

    <?php if ($is_verified) : ?>
      <p class="body">
        Surat keterangan ini diberikan kepada yang bersangkutan sebagai bukti validasi pendataan luaran mahasiswa dan dapat digunakan sebagai salah satu syarat pengajuan <strong><?php echo esc_html($jenis_label); ?></strong> / Bebas Perlengkapan Jurusan.
      </p>

      <div class="sign-wrap">
        <div><?php echo $qr_box_html; ?></div>
        <div class="sign-box">
          <div>Makassar, <?php echo esc_html($tgl_str); ?></div>
          <div>Ketua Jurusan PPB FIP UNM</div>
          <div class="sign-space"></div>
          <div class="sign-name"><?php echo esc_html($kajur_nama); ?></div>
          <?php if ($kajur_nip !== '') : ?>
            <div>NIP. <?php echo esc_html($kajur_nip); ?></div>
          <?php endif; ?>
        </div>
      </div>
    <?php elseif ($qr_box_html !== '') : ?>
      <div class="qr-pending-wrap"><?php echo $qr_box_html; ?></div>
    <?php endif; ?>

    <div class="foot-code">
      <span>Kode Tracking: <?php echo esc_html($row['tracking_code']); ?></span>
      <span>Kode Verifikasi: <?php echo esc_html($verify_fp); ?></span>
      <span>Status Sistem: <?php echo esc_html($status_text); ?></span>
    </div>
  </div>
</body>
</html><?php
    exit;
}
}
add_action('admin_post_ppb_sipadu_bukti', 'ppb_sipadu_render_bukti_page');
add_action('admin_post_nopriv_ppb_sipadu_bukti', 'ppb_sipadu_render_bukti_page');

if (!function_exists('ppb_sipadu_maybe_render_verify_page')) {
function ppb_sipadu_maybe_render_verify_page() {
    if (!isset($_GET['spd_v']) || (string) $_GET['spd_v'] !== '1') {
        return;
    }

    nocache_headers();
    if (!headers_sent()) {
        header('Referrer-Policy: no-referrer');
        header('X-Robots-Tag: noindex, nofollow');
    }

    $rate_ok = ppb_sipadu_check_rate_limit('verify_qr', 60, 60);
    $id      = (int) ($_GET['id'] ?? 0);
    $code    = strtoupper(trim(sanitize_text_field(wp_unslash($_GET['c'] ?? ''))));
    $sig     = strtolower(trim(sanitize_text_field(wp_unslash($_GET['s'] ?? ''))));

    $state     = 'invalid'; // invalid | approved | pending | revisi | limited
    $row       = null;
    $is_admin  = is_user_logged_in() && current_user_can(ppb_sipadu_admin_cap());

    if (!$rate_ok) {
        $state = 'limited';
        status_header(429);
    } elseif ($id > 0 && $code !== '' && preg_match('/^[a-f0-9]{24}$/', $sig)) {
        $expected = ppb_sipadu_verify_signature($id, $code);
        if (hash_equals($expected, $sig)) {
            global $wpdb;
            $table = ppb_sipadu_table_name();
            $found = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d AND tracking_code = %s LIMIT 1", $id, $code), ARRAY_A);
            if ($found) {
                $row = $found;
                if (!empty($row['is_locked'])) {
                    $state = 'approved';
                } elseif (($row['status'] ?? '') === 'revisi') {
                    $state = 'revisi';
                } else {
                    $state = 'pending';
                }
            }
        }
    }

    if ($state === 'invalid') {
        status_header(404);
    }

    $settings   = ppb_sipadu_get_settings();
    $is_s3      = ($row && ($row['jenjang'] ?? '') === 's3' && !empty($settings['label_s3_promotor']));
    $p1_label   = $is_s3 ? 'Promotor' : 'Pembimbing 1';
    $p2_label   = $is_s3 ? 'Ko-Promotor' : 'Pembimbing 2';
    $verify_fp  = ($sig !== '' && preg_match('/^[a-f0-9]{24}$/', $sig)) ? strtoupper(implode('-', str_split(substr($sig, 0, 12), 4))) : '-';
    $curr_url   = ($id > 0 && $code !== '' && $sig !== '')
        ? add_query_arg(['spd_v' => '1', 'id' => $id, 'c' => rawurlencode($code), 's' => $sig], home_url('/'))
        : home_url('/');

    $badge_map = [
        'approved' => ['cls' => 'is-ok',   'ico' => '✅', 'title' => 'DOKUMEN ASLI & TERVERIFIKASI',     'sub' => 'Surat keterangan ini tercatat resmi di database SI-PADU-BK dan telah disetujui serta dikunci oleh Admin Jurusan.'],
        'pending'  => ['cls' => 'is-wait', 'ico' => '⏳', 'title' => 'BELUM DIVERIFIKASI (MENUNGGU)',    'sub' => 'Pengajuan ditemukan di sistem, namun BELUM disetujui Admin. Dokumen ini belum sah sebagai Surat Keterangan resmi.'],
        'revisi'   => ['cls' => 'is-err',  'ico' => '⚠️', 'title' => 'STATUS PERLU REVISI (BELUM SAH)',  'sub' => 'Pengajuan ditemukan di sistem, namun masih diminta revisi oleh Admin dan belum disetujui.'],
        'limited'  => ['cls' => 'is-wait', 'ico' => '⏱️', 'title' => 'TERLALU BANYAK PERMINTAAN',        'sub' => 'Mohon tunggu sebentar lalu pindai ulang QR code.'],
        'invalid'  => ['cls' => 'is-err',  'ico' => '❌', 'title' => 'DOKUMEN TIDAK VALID / PALSU',      'sub' => 'Tanda tangan digital tidak cocok atau data pendaftaran tidak ditemukan di database SI-PADU-BK. Jangan terima dokumen ini tanpa konfirmasi ke Jurusan PPB.'],
    ];
    $bm = $badge_map[$state];
    ?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="referrer" content="no-referrer">
<meta name="robots" content="noindex,nofollow">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Verifikasi Surat SI-PADU-BK — Prodi BK FIP UNM</title>
<style>
  * { box-sizing: border-box; }
  body { margin: 0; padding: 20px 14px 40px; background: #FAF8F5; color: #111827; font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; line-height: 1.55; }
  .wrap { max-width: 560px; margin: 0 auto; }
  .brand { background: #0D3B22; color: #fff; border-radius: 14px 14px 0 0; border-bottom: 3px solid #F5B82E; padding: 18px 22px; }
  .brand .k { font-family: 'IBM Plex Mono', monospace; font-size: 11px; color: #F5B82E; letter-spacing: 0.08em; text-transform: uppercase; font-weight: 600; }
  .brand h1 { margin: 4px 0 0; font-family: 'Fraunces', Georgia, serif; font-size: 21px; font-weight: 500; letter-spacing: -0.015em; }
  .card { background: #fff; border: 1px solid #E6E2DA; border-top: 0; border-radius: 0 0 14px 14px; padding: 22px; box-shadow: 0 8px 24px -8px rgba(13,59,34,0.12); }
  .status { border-radius: 12px; padding: 16px 18px; margin-bottom: 18px; border: 1px solid transparent; text-align: center; }
  .status.is-ok { background: #f0fdf4; border-color: #86efac; color: #166534; }
  .status.is-wait { background: #fffbeb; border-color: #fde68a; color: #92400e; }
  .status.is-err { background: #fef2f2; border-color: #fecaca; color: #991b1b; }
  .status .ico { font-size: 32px; line-height: 1; margin-bottom: 8px; }
  .status .t { font-weight: 800; font-size: 15px; letter-spacing: 0.02em; }
  .status .s { font-size: 12.5px; margin-top: 6px; line-height: 1.5; opacity: 0.92; }
  .note { font-size: 12px; color: #6B7280; background: #F3F0EA; border: 1px solid #E6E2DA; border-radius: 8px; padding: 10px 12px; margin-bottom: 16px; }
  .rows { border-top: 1px solid #E6E2DA; }
  .row { display: flex; flex-direction: column; gap: 2px; padding: 10px 0; border-bottom: 1px solid #F3F0EA; font-size: 13.5px; }
  .row .lbl { font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: #6B7280; }
  .row .val { font-weight: 600; color: #111827; word-break: break-word; }
  .row .val.mono { font-family: 'IBM Plex Mono', monospace; }
  .admin-bar { margin-top: 18px; padding-top: 14px; border-top: 1px dashed #D4E3D8; display: flex; gap: 8px; flex-wrap: wrap; }
  .btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; padding: 10px 14px; border-radius: 8px; font-size: 13px; font-weight: 600; text-decoration: none; border: 1px solid transparent; cursor: pointer; }
  .btn-primary { background: #0D3B22; color: #fff; }
  .btn-outline { background: #fff; color: #0D3B22; border-color: #D4E3D8; }
  .foot { text-align: center; font-size: 11.5px; color: #6B7280; margin-top: 14px; line-height: 1.5; }
  .foot a { color: #0D3B22; font-weight: 600; text-decoration: none; }
</style>
</head>
<body>
  <div class="wrap">
    <div class="brand">
      <div class="k">Jurusan PPB &bull; FIP Universitas Negeri Makassar</div>
      <h1>Verifikasi Surat SI-PADU-BK</h1>
    </div>
    <div class="card">
      <div class="status <?php echo esc_attr($bm['cls']); ?>">
        <div class="ico"><?php echo $bm['ico']; ?></div>
        <div class="t"><?php echo esc_html($bm['title']); ?></div>
        <div class="s"><?php echo esc_html($bm['sub']); ?></div>
      </div>

      <?php if ($row) :
        $jenis_label = ($row['jenis'] === 'hasil') ? 'Ujian Hasil' : 'Ujian Proposal';
        $tgl_check   = !empty($row['is_locked'])
            ? date_i18n('d F Y, H:i', strtotime((string) ($row['updated_at'] ?: $row['created_at'])) ?: time())
            : date_i18n('d F Y, H:i', strtotime((string) ($row['created_at'] ?: 'now')) ?: time());
      ?>
        <div class="note">
          <strong>Panduan Pemeriksa:</strong> Cocokkan <strong>Nama, NIM, dan Judul</strong> di bawah ini dengan kertas/PDF yang diserahkan mahasiswa. Data pribadi sensitif (email, HP, alamat, wali, dan berkas Drive) disembunyikan demi privasi.
        </div>

        <div class="rows">
          <div class="row"><span class="lbl">Nama Mahasiswa (Database)</span><span class="val"><?php echo esc_html($row['nama']); ?></span></div>
          <div class="row"><span class="lbl">NIM</span><span class="val mono"><?php echo esc_html($row['nim']); ?></span></div>
          <div class="row"><span class="lbl">Program Studi</span><span class="val"><?php echo esc_html($row['prodi']); ?></span></div>
          <div class="row"><span class="lbl">Jenis Ujian</span><span class="val"><?php echo esc_html($jenis_label); ?></span></div>
          <div class="row"><span class="lbl"><?php echo $row['jenis'] === 'hasil' ? 'Judul Skripsi / Tesis / Disertasi' : 'Judul Proposal'; ?></span><span class="val" style="font-weight:500;"><?php echo esc_html($row['judul']); ?></span></div>
          <div class="row"><span class="lbl"><?php echo esc_html($p1_label); ?></span><span class="val"><?php echo esc_html($row['pembimbing_1'] ?: '-'); ?></span></div>
          <div class="row"><span class="lbl"><?php echo esc_html($p2_label); ?></span><span class="val"><?php echo esc_html($row['pembimbing_2'] ?: '-'); ?></span></div>
          <div class="row"><span class="lbl">Kode Tracking</span><span class="val mono"><?php echo esc_html($row['tracking_code']); ?></span></div>
          <div class="row"><span class="lbl">Kode Verifikasi Digital</span><span class="val mono"><?php echo esc_html($verify_fp); ?></span></div>
          <div class="row"><span class="lbl"><?php echo !empty($row['is_locked']) ? 'Terakhir Diverifikasi / Diperbarui' : 'Tanggal Pengajuan'; ?></span><span class="val"><?php echo esc_html($tgl_check); ?> WITA</span></div>
        </div>

        <?php if ($is_admin) : ?>
          <div class="admin-bar">
            <a class="btn btn-primary" href="<?php echo esc_url(admin_url('admin.php?page=ppb-sipadu-manager&tab=' . rawurlencode((string) $row['jenis']) . '&s=' . rawurlencode((string) $row['nim']))); ?>">Buka di Panel Admin &rarr;</a>
            <a class="btn btn-outline" href="<?php echo esc_url(ppb_sipadu_bukti_url((int) $row['id'], (string) $row['tracking_code'])); ?>" target="_blank" rel="noopener">Cetak Surat Resmi ↗</a>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>
    <div class="foot">
      Dicek langsung dari database resmi pada <?php echo esc_html(date_i18n('d M Y, H:i')); ?>.<br>
      <?php if (!$is_admin) : ?>
        <a href="<?php echo esc_url(wp_login_url($curr_url)); ?>">Login Admin untuk melihat berkas lengkap &rarr;</a>
      <?php else : ?>
        <a href="<?php echo esc_url(home_url('/sipadu/')); ?>">&larr; Kembali ke SI-PADU-BK</a>
      <?php endif; ?>
    </div>
  </div>
</body>
</html><?php
    exit;
}
}
add_action('template_redirect', 'ppb_sipadu_maybe_render_verify_page', 1);

/* ========================================================================== */
/* 4. ADMIN ACTIONS (EXPORT CSV, TEST BRIDGE, STATUS UPDATE, PUBLISH JADWAL)  */
/* ========================================================================== */

if (!function_exists('ppb_sipadu_handle_export_csv')) {
function ppb_sipadu_handle_export_csv() {
    if (!current_user_can(ppb_sipadu_admin_cap())) {
        wp_die('Akses ditolak.', 403);
    }
    check_admin_referer('ppb_sipadu_export_nonce', '_wpnonce');

    global $wpdb;
    $table    = ppb_sipadu_table_name();
    $jenis    = sanitize_key(wp_unslash($_GET['jenis'] ?? 'hasil'));
    if (!in_array($jenis, ['proposal', 'hasil'], true)) $jenis = 'hasil';
    $angkatan = (int) ($_GET['angkatan'] ?? 0);
    $status_f = sanitize_key(wp_unslash($_GET['status'] ?? ''));
    $search   = trim(sanitize_text_field(wp_unslash($_GET['s'] ?? '')));

    $where  = ['jenis = %s'];
    $params = [$jenis];
    if ($angkatan > 0) {
        $where[]  = 'angkatan = %d';
        $params[] = $angkatan;
    }
    if ($status_f === 'menunggu') {
        $where[] = "is_locked = 0 AND status <> 'revisi'";
    } elseif ($status_f === 'revisi') {
        $where[] = "is_locked = 0 AND status = 'revisi'";
    } elseif ($status_f === 'lulus') {
        $where[] = 'is_locked = 1';
    }
    if ($search !== '') {
        $like     = '%' . $wpdb->esc_like($search) . '%';
        $where[]  = '(nim LIKE %s OR nama LIKE %s OR judul LIKE %s OR tracking_code LIKE %s)';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $sql  = "SELECT * FROM {$table} WHERE " . implode(' AND ', $where) . ' ORDER BY created_at DESC';
    $rows = $wpdb->get_results($wpdb->prepare($sql, $params), ARRAY_A);

    $filename = 'rekap_ujian_' . $jenis . '_' . date('Y-m-d') . '.csv';
    nocache_headers();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $out = fopen('php://output', 'w');
    if ($jenis === 'proposal') {
        // Sama persis dengan AdminClient.tsx BK-Connect (+ sanitasi formula injection)
        fputcsv($out, ['No', 'NIM', 'Nama', 'Angkatan', 'Status', 'Judul Proposal', 'Moderator', 'Notulen', 'Tgl Submit']);
        $i = 1;
        foreach ($rows as $r) {
            fputcsv($out, array_map('ppb_sipadu_csv_cell', [
                $i++,
                $r['nim'],
                $r['nama'],
                $r['angkatan'],
                !empty($r['is_locked']) ? 'Dikunci' : $r['status'],
                $r['judul'],
                $r['moderator'],
                $r['notulen'],
                $r['created_at'],
            ]));
        }
    } else {
        // Sama persis dengan AdminClient.tsx BK-Connect (+ sanitasi formula injection)
        fputcsv($out, ['No', 'NIM', 'Nama', 'Angkatan', 'Status', 'Judul Skripsi', 'Judul Artikel', 'Link Artikel', 'Validator Artikel', 'Total HKI', 'Total Sertifikat', 'Tgl Submit']);
        $i = 1;
        foreach ($rows as $r) {
            $berkas = json_decode((string) ($r['berkas_json'] ?? '{}'), true);
            $hki_cnt  = (is_array($berkas) && isset($berkas['hki_links']) && is_array($berkas['hki_links'])) ? count($berkas['hki_links']) : 0;
            $sert_cnt = (is_array($berkas) && isset($berkas['sertifikat_links']) && is_array($berkas['sertifikat_links'])) ? count($berkas['sertifikat_links']) : 0;
            fputcsv($out, array_map('ppb_sipadu_csv_cell', [
                $i++,
                $r['nim'],
                $r['nama'],
                $r['angkatan'],
                !empty($r['is_locked']) ? 'Dikunci' : $r['status'],
                $r['judul'],
                $r['judul_artikel'],
                $r['link_artikel'],
                (string) ($r['validator_artikel'] ?? ''),
                $hki_cnt,
                $sert_cnt,
                $r['created_at'],
            ]));
        }
    }
    fclose($out);
    exit;
}
}
add_action('admin_post_ppb_sipadu_export_csv', 'ppb_sipadu_handle_export_csv');

if (!function_exists('ppb_sipadu_handle_export_partisipasi_csv')) {
function ppb_sipadu_handle_export_partisipasi_csv() {
    if (!current_user_can(ppb_sipadu_admin_cap())) {
        wp_die('Akses ditolak.');
    }
    check_admin_referer('ppb_sipadu_export_partisipasi_nonce');

    $p_jenis  = sanitize_key(wp_unslash($_GET['p_jenis'] ?? ''));
    if (!in_array($p_jenis, ['proposal', 'hasil'], true)) $p_jenis = '';
    $p_scope  = sanitize_key(wp_unslash($_GET['p_scope'] ?? 'approved'));
    if (!in_array($p_scope, ['approved', 'all'], true)) $p_scope = 'approved';
    $p_approved_only = ($p_scope === 'approved');
    $p_search = trim(sanitize_text_field(wp_unslash($_GET['ps'] ?? '')));

    $p_data  = ppb_sipadu_get_participation_counts($p_jenis, '', $p_approved_only);
    $p_stats = $p_data['stats'];
    $p_rows  = [];
    foreach ($p_stats as $nim_k => $st) {
        $nama_mhs = '';
        if (function_exists('ppb_surat_lookup_mahasiswa_by_nim')) {
            $m = ppb_surat_lookup_mahasiswa_by_nim($nim_k);
            if (!empty($m['found'])) {
                $nama_mhs = (string) ($m['nama'] ?? '');
            }
        }
        if ($p_search !== '') {
            $needle = mb_strtolower($p_search);
            if (strpos(mb_strtolower($nim_k), $needle) === false && strpos(mb_strtolower($nama_mhs), $needle) === false) {
                continue;
            }
        }
        $st['nama'] = $nama_mhs;
        $p_rows[] = $st;
    }
    usort($p_rows, function ($a, $b) {
        if ($b['total'] !== $a['total']) return $b['total'] - $a['total'];
        return strcmp($a['nim'], $b['nim']);
    });

    $fname = sprintf('rekap_partisipasi_sipadu_%s_%s.csv', $p_approved_only ? 'resmi' : 'semua', date('Ymd_His'));
    nocache_headers();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $fname . '"');

    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['No', 'NIM', 'Nama Mahasiswa', 'Notulen', 'Audiensi', 'Total', 'Riwayat Ujian']);
    foreach ($p_rows as $i => $pr) {
        $ev_txt = [];
        foreach ($pr['events'] as $ev) {
            $tag = !empty($ev['is_locked']) ? '[Resmi]' : '[Pending]';
            $ev_txt[] = $tag . ' ' . $ev['role'] . ' (' . ($ev['jenis'] === 'proposal' ? 'Proposal' : 'Hasil') . ' - ' . $ev['owner_nama'] . ' / ' . $ev['tracking_code'] . ')';
        }
        fputcsv($out, array_map('ppb_sipadu_csv_cell', [
            $i + 1,
            $pr['nim'],
            $pr['nama'],
            (int) $pr['notulen'],
            (int) $pr['audiensi'],
            (int) $pr['total'],
            implode('; ', $ev_txt),
        ]));
    }
    fclose($out);
    exit;
}
}
add_action('admin_post_ppb_sipadu_export_partisipasi_csv', 'ppb_sipadu_handle_export_partisipasi_csv');

if (!function_exists('ppb_sipadu_get_validator_counts')) {
function ppb_sipadu_get_validator_counts($approved_only = true) {
    global $wpdb;
    $table = ppb_sipadu_table_name();
    $where = ["jenis = 'hasil'"];
    if ($approved_only) {
        $where[] = 'is_locked = 1';
    }
    $sql = "SELECT id, tracking_code, nim, nama, angkatan, judul_artikel, link_artikel, validator_artikel, status, is_locked, created_at FROM {$table} WHERE " . implode(' AND ', $where) . ' ORDER BY created_at DESC';
    $rows = $wpdb->get_results($sql, ARRAY_A);

    $stats = [];
    $unassigned = 0;
    if (is_array($rows)) {
        foreach ($rows as $r) {
            $dosen = trim((string) ($r['validator_artikel'] ?? ''));
            if ($dosen === '') {
                $unassigned++;
                continue;
            }
            if (!isset($stats[$dosen])) {
                $stats[$dosen] = [
                    'dosen'  => $dosen,
                    'total'  => 0,
                    'events' => [],
                ];
            }
            $stats[$dosen]['total']++;
            $stats[$dosen]['events'][] = [
                'tracking_code' => (string) ($r['tracking_code'] ?? ''),
                'nim'           => (string) ($r['nim'] ?? ''),
                'nama'          => (string) ($r['nama'] ?? ''),
                'angkatan'      => (int) ($r['angkatan'] ?? 0),
                'judul_artikel' => (string) ($r['judul_artikel'] ?? ''),
                'link_artikel'  => (string) ($r['link_artikel'] ?? ''),
                'is_locked'     => !empty($r['is_locked']) ? 1 : 0,
                'created_at'    => (string) ($r['created_at'] ?? ''),
            ];
        }
    }

    return [
        'stats'      => $stats,
        'unassigned' => $unassigned,
    ];
}
}

if (!function_exists('ppb_sipadu_handle_export_validator_csv')) {
function ppb_sipadu_handle_export_validator_csv() {
    if (!current_user_can(ppb_sipadu_admin_cap())) {
        wp_die('Akses ditolak.');
    }
    check_admin_referer('ppb_sipadu_export_validator_nonce');

    $v_scope = sanitize_key(wp_unslash($_GET['v_scope'] ?? 'approved'));
    if (!in_array($v_scope, ['approved', 'all'], true)) $v_scope = 'approved';
    $v_approved_only = ($v_scope === 'approved');
    $v_search = trim(sanitize_text_field(wp_unslash($_GET['vs'] ?? '')));

    $v_data = ppb_sipadu_get_validator_counts($v_approved_only);
    $v_rows = [];
    foreach ($v_data['stats'] as $st) {
        if ($v_search !== '' && strpos(mb_strtolower($st['dosen']), mb_strtolower($v_search)) === false) {
            continue;
        }
        $v_rows[] = $st;
    }
    usort($v_rows, function ($a, $b) {
        if ($b['total'] !== $a['total']) return $b['total'] - $a['total'];
        return strcasecmp($a['dosen'], $b['dosen']);
    });

    $fname = sprintf('rekap_validator_artikel_%s_%s.csv', $v_approved_only ? 'resmi' : 'semua', date('Ymd_His'));
    nocache_headers();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $fname . '"');

    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['No', 'Nama Dosen Validator', 'Total Artikel Divalidasi', 'Daftar Mahasiswa & Artikel']);
    foreach ($v_rows as $i => $vr) {
        $ev_txt = [];
        foreach ($vr['events'] as $ev) {
            $tag = !empty($ev['is_locked']) ? '[Resmi]' : '[Pending]';
            $ev_txt[] = $tag . ' ' . $ev['nim'] . ' - ' . $ev['nama'] . ' (' . $ev['judul_artikel'] . ')';
        }
        fputcsv($out, array_map('ppb_sipadu_csv_cell', [
            $i + 1,
            $vr['dosen'],
            (int) $vr['total'],
            implode('; ', $ev_txt),
        ]));
    }
    fclose($out);
    exit;
}
}
add_action('admin_post_ppb_sipadu_export_validator_csv', 'ppb_sipadu_handle_export_validator_csv');

if (!function_exists('ppb_sipadu_ajax_test_bridge')) {
function ppb_sipadu_ajax_test_bridge() {
    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => 'Akses ditolak.'], 403);
    }
    check_ajax_referer('ppb_sipadu_admin_nonce', 'nonce');
    $settings = ppb_sipadu_get_settings();
    if (!ppb_sipadu_has_bridge($settings)) {
        wp_send_json_error(['message' => 'Web App URL (https://script.google.com/macros/s/...) atau Secret Token belum diisi dengan valid.'], 400);
    }
    // Kirim token di body JSON via POST (bukan query string GET) & tangani 302 Google secara eksplisit
    $res = ppb_sipadu_bridge_post($settings['gdrive_webapp_url'], [
        'action' => 'ping',
        'token'  => $settings['gdrive_secret_token'],
    ], 25);
    if (is_wp_error($res)) {
        $err_msg = $res->get_error_message();
        $err_code = $res->get_error_code();
        error_log('SI-PADU-BK ping bridge error (' . $err_code . '): ' . $err_msg);
        // Gunakan HTTP 200 (standar WP AJAX) agar Cloudflare tidak menimpa body JSON dengan halaman HTML 502 Bad Gateway.
        wp_send_json_error([
            'code'    => sanitize_key((string) $err_code),
            'message' => $err_msg . ($err_code ? ' [' . $err_code . ']' : ''),
        ]);
    }
    $status = (int) $res['status'];
    $json   = $res['json'];
    if (!is_array($json) || empty($json['ok'])) {
        if (is_array($json) && !empty($json['error'])) {
            $msg = sanitize_text_field((string) $json['error']);
        } elseif ($status === 401 || $status === 403) {
            $msg = 'Akses ditolak Google (HTTP ' . $status . '). Pastikan "Who has access" diset ke "Anyone" dan Deploy New version.';
        } elseif (stripos((string) $res['body'], '<html') !== false || stripos((string) $res['body'], '<!DOCTYPE') !== false) {
            $msg = 'Google membalas halaman HTML (HTTP ' . $status . '), bukan JSON. Biasanya karena akses Web App belum "Anyone", URL salah, atau kebijakan Workspace memblokir Web App publik.';
        } else {
            $snip = sanitize_text_field(substr(trim((string) $res['body']), 0, 120));
            $msg = 'Respons Apps Script tidak valid (HTTP ' . $status . ').' . ($snip !== '' ? ' Cuplikan: ' . $snip : ' Pastikan versi terbaru bridge sudah di-deploy sebagai New version.');
        }
        // Gunakan HTTP 200 (standar WP AJAX) agar Cloudflare tidak menimpa body JSON dengan halaman HTML 502 Bad Gateway.
        wp_send_json_error(['message' => $msg]);
    }
    wp_send_json_success([
        'message' => 'Terhubung! Folder root: "' . sanitize_text_field((string) ($json['root_folder_name'] ?? '-')) . '" (Maks. ' . (int) ($json['max_mb'] ?? 5) . ' MB).',
    ]);
}
}
add_action('wp_ajax_ppb_sipadu_test_bridge', 'ppb_sipadu_ajax_test_bridge');

if (!function_exists('ppb_sipadu_publish_to_jadwal')) {
function ppb_sipadu_publish_to_jadwal($row) {
    $jenis_ujian = ($row['jenis'] === 'proposal') ? 'seminar_proposal' : 'seminar_hasil';
    $title       = ($row['jenis'] === 'proposal' ? 'Seminar Proposal: ' : 'Ujian Hasil: ') . $row['nama'] . ' (' . $row['nim'] . ')';

    $post_id = !empty($row['jadwal_post_id']) ? (int) $row['jadwal_post_id'] : 0;
    if ($post_id > 0 && get_post_type($post_id) === 'ppb_jadwal') {
        wp_update_post(['ID' => $post_id, 'post_title' => $title]);
    } else {
        $post_id = wp_insert_post([
            'post_type'   => 'ppb_jadwal',
            'post_title'  => $title,
            'post_status' => 'draft',
        ], true);
        if (is_wp_error($post_id)) {
            return $post_id;
        }
    }

    $meta = [
        '_ppb_jenjang'          => sanitize_key($row['jenjang'] ?: 's1'),
        '_ppb_jenis_ujian'      => $jenis_ujian,
        '_ppb_status'           => 'terjadwal',
        '_ppb_nama_mahasiswa'   => (string) $row['nama'],
        '_ppb_nim'              => (string) $row['nim'],
        '_ppb_angkatan'         => (string) $row['angkatan'],
        '_ppb_judul_penelitian' => (string) $row['judul'],
        '_ppb_pembimbing_1'     => (string) $row['pembimbing_1'],
        '_ppb_pembimbing_2'     => (string) $row['pembimbing_2'],
        '_ppb_penguji_1'        => (string) $row['penanggap_1'],
        '_ppb_penguji_2'        => (string) $row['penanggap_2'],
    ];
    foreach ($meta as $mk => $mv) {
        update_post_meta($post_id, $mk, $mv);
    }

    global $wpdb;
    $wpdb->update(ppb_sipadu_table_name(), ['jadwal_post_id' => $post_id], ['id' => (int) $row['id']]);
    return $post_id;
}
}

/* ========================================================================== */
/* 5. ADMIN PAGE (ppb-sipadu-manager) — STANDAR SHADCN/UI (.ppb-sc-*)         */
/* ========================================================================== */

if (!function_exists('ppb_sipadu_unwrap_drive_proxy_url')) {
function ppb_sipadu_unwrap_drive_proxy_url($url) {
    $u = trim((string) $url);
    if ($u === '') return '';
    // Jika link berupa proxy /api/drive-image?link=..., ambil URL Drive aslinya
    if (stripos($u, '/api/drive-image') !== false) {
        $q = (string) wp_parse_url($u, PHP_URL_QUERY);
        if ($q !== '') {
            parse_str($q, $params);
            if (!empty($params['link'])) {
                $u = rawurldecode((string) $params['link']);
            }
        }
    }
    return ppb_sipadu_clean_gdrive_url($u);
}
}

if (!function_exists('ppb_sipadu_infer_jenjang_from_prodi')) {
function ppb_sipadu_infer_jenjang_from_prodi($prodi) {
    $p = mb_strtolower(trim((string) $prodi));
    if (strpos($p, 's3') !== false || strpos($p, 'doktor') !== false) return 's3';
    if (strpos($p, 's2') !== false || strpos($p, 'magister') !== false) return 's2';
    return 's1';
}
}

if (!function_exists('ppb_sipadu_parse_import_file_list')) {
function ppb_sipadu_parse_import_file_list($raw, $prefix_label = 'Dokumen') {
    if (is_string($raw)) {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            $raw = $decoded;
        } else {
            return [];
        }
    }
    if (!is_array($raw)) return [];
    $out = [];
    $idx = 1;
    foreach ($raw as $item) {
        $url_raw = is_array($item) ? (string) ($item['url'] ?? '') : (is_string($item) ? $item : '');
        $url = ppb_sipadu_unwrap_drive_proxy_url($url_raw);
        if ($url === '') continue;
        $name = is_array($item) && !empty($item['name']) ? sanitize_text_field((string) $item['name']) : ($prefix_label . ' #' . $idx);
        $out[] = [
            'url'     => $url,
            'file_id' => ppb_sipadu_extract_gdrive_id($url),
            'name'    => $name,
            // Arsip migrasi BK-Connect selalu gdrive_link agar tidak ikut terhapus oleh bulk-delete bridge
            'mode'    => 'gdrive_link',
        ];
        $idx++;
    }
    return $out;
}
}

if (!function_exists('ppb_sipadu_import_bk_connect_json')) {
function ppb_sipadu_import_bk_connect_json($raw_json, $jenis, $dry_run = true) {
    global $wpdb;
    $table = ppb_sipadu_table_name();
    $jenis = ($jenis === 'hasil') ? 'hasil' : 'proposal';

    $decoded = json_decode((string) $raw_json, true);
    if (!is_array($decoded)) {
        return new WP_Error('invalid_json', 'Format JSON tidak valid. Pastikan file/teks berupa JSON hasil export Supabase.');
    }

    // Dukung format array langsung [...] maupun terbungkus { "data": [...] } atau [{ "data": [...] }]
    $records = [];
    if (isset($decoded['data']) && is_array($decoded['data'])) {
        $records = $decoded['data'];
    } elseif (count($decoded) === 1 && isset($decoded[0]['data']) && is_array($decoded[0]['data'])) {
        $records = $decoded[0]['data'];
    } elseif (array_values($decoded) === $decoded) {
        $records = $decoded;
    } else {
        $records = [$decoded];
    }

    if (empty($records)) {
        return new WP_Error('empty_records', 'Tidak ada baris data ditemukan di dalam JSON.');
    }

    $stats = ['total' => 0, 'imported' => 0, 'skipped' => 0, 'invalid' => 0, 'rows' => []];
    $seen_in_batch = [];
    $now   = current_time('mysql');

    foreach ($records as $idx => $rec) {
        if (!is_array($rec)) {
            $stats['invalid']++;
            continue;
        }
        $stats['total']++;

        $nim  = preg_replace('/[^0-9A-Za-z]/', '', trim((string) ($rec['nim'] ?? '')));
        $nama = sanitize_text_field(trim((string) ($rec['nama'] ?? '')));
        $judul_key = ($jenis === 'proposal') ? 'judul_proposal' : 'judul_skripsi';
        $judul = sanitize_textarea_field(trim((string) ($rec[$judul_key] ?? $rec['judul'] ?? '')));

        if (strlen($nim) < 6 || $nama === '' || $judul === '') {
            $stats['invalid']++;
            $stats['rows'][] = [
                'nim'          => $nim ?: '-',
                'nama'         => $nama ?: '-',
                'judul'        => wp_trim_words($judul ?: '(kosong)', 8),
                'status'       => '-',
                'files'        => 0,
                'file_links'   => [],
                'participants' => [],
                'result'       => 'invalid',
                'note'         => 'NIM, Nama, atau Judul kosong',
            ];
            continue;
        }

        // Idempotent: lewati jika kombinasi NIM + jenis sudah ada di database atau di batch JSON yang sama
        $exists = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE nim = %s AND jenis = %s",
            $nim,
            $jenis
        ));
        $batch_key = $nim . '|' . $jenis;
        if ($exists > 0 || isset($seen_in_batch[$batch_key])) {
            $stats['skipped']++;
            $stats['rows'][] = [
                'nim'          => $nim,
                'nama'         => $nama,
                'judul'        => wp_trim_words($judul, 8),
                'status'       => sanitize_key((string) ($rec['status'] ?? 'menunggu_review')),
                'files'        => 0,
                'file_links'   => [],
                'participants' => [],
                'result'       => 'skipped',
                'note'         => $exists > 0 ? 'Sudah ada di database (duplikat NIM + jenis)' : 'Duplikat NIM di dalam file JSON',
            ];
            continue;
        }
        $seen_in_batch[$batch_key] = true;

        $email    = sanitize_email((string) ($rec['email'] ?? ''));
        $angkatan = (int) ($rec['angkatan'] ?? 0);
        if ($angkatan < 2000 || $angkatan > ((int) date('Y') + 1)) {
            $angkatan = (int) date('Y');
        }
        $prodi   = sanitize_text_field((string) ($rec['prodi'] ?? 'S1 Bimbingan dan Konseling')) ?: 'S1 Bimbingan dan Konseling';
        $jenjang = ppb_sipadu_infer_jenjang_from_prodi($prodi);
        $raw_st  = sanitize_key((string) ($rec['status'] ?? 'menunggu_review'));
        $is_lock = !empty($rec['is_locked']) ? 1 : 0;
        if (!in_array($raw_st, ['menunggu_review', 'revisi', 'diterima'], true)) {
            $raw_st = $is_lock ? 'diterima' : 'menunggu_review';
        }
        if ($is_lock && $raw_st !== 'diterima') {
            $raw_st = 'diterima';
        }

        $created_raw = (string) ($rec['created_at'] ?? '');
        $created_ts  = $created_raw !== '' ? strtotime($created_raw) : false;
        $created_at  = $created_ts ? gmdate('Y-m-d H:i:s', $created_ts) : $now;
        $tahun       = (int) ($rec['tahun'] ?? ($created_ts ? gmdate('Y', $created_ts) : date('Y')));

        $aud_raw = $rec['audiensi'] ?? [];
        if (is_string($aud_raw)) {
            $aud_dec = json_decode($aud_raw, true);
            $aud_raw = is_array($aud_dec) ? $aud_dec : [];
        }
        $audiensi = [];
        if (is_array($aud_raw)) {
            foreach ($aud_raw as $a) {
                $ca = sanitize_text_field((string) $a);
                if ($ca !== '') $audiensi[] = $ca;
            }
        }

        $p1_val  = sanitize_text_field((string) ($rec['pembimbing_1'] ?? ''));
        $p2_val  = sanitize_text_field((string) ($rec['pembimbing_2'] ?? ''));
        $mod_val = ($jenis === 'proposal') ? sanitize_text_field((string) ($rec['moderator'] ?? '')) : '';
        $not_val = sanitize_text_field((string) ($rec['notulen'] ?? ''));
        $pg1_val = sanitize_text_field((string) ($rec['penanggap_1'] ?? ''));
        $pg2_val = sanitize_text_field((string) ($rec['penanggap_2'] ?? ''));

        $pas_foto_url = ppb_sipadu_unwrap_drive_proxy_url($rec['pas_foto_link'] ?? '');
        $berkas = [];
        $file_count = 0;
        $preview_links = [];
        if ($pas_foto_url !== '') {
            $preview_links[] = ['label' => 'Pas Foto', 'url' => $pas_foto_url];
        }

        if ($jenis === 'proposal') {
            $map = [
                'draf_proposal'     => ['col' => 'draf_proposal_link', 'name' => 'Draf Proposal'],
                'lembar_pengesahan' => ['col' => 'lembar_pengesahan_link', 'name' => 'Lembar Pengesahan'],
                'sk_turnitin'       => ['col' => 'surat_keterangan_turnitin_link', 'name' => 'SK Turnitin'],
            ];
            foreach ($map as $k => $info) {
                $u = ppb_sipadu_unwrap_drive_proxy_url($rec[$info['col']] ?? '');
                if ($u !== '') {
                    $berkas[$k] = [
                        'url'     => $u,
                        'file_id' => ppb_sipadu_extract_gdrive_id($u),
                        'name'    => $info['name'] . ' (Migrasi)',
                        'mode'    => 'gdrive_link',
                    ];
                    $preview_links[] = ['label' => $info['name'], 'url' => $u];
                    $file_count++;
                }
            }
        } else {
            $map = [
                'draf_skripsi'    => ['col' => 'draf_skripsi_link', 'name' => 'Draf Skripsi'],
                'file_artikel'    => ['col' => 'file_artikel_link', 'name' => 'File Artikel'],
                'kartu_bimbingan' => ['col' => 'kartu_bimbingan_link', 'name' => 'Kartu Bimbingan'],
                'bukti_turnitin'  => ['col' => 'bukti_turnitin_link', 'name' => 'Bukti Turnitin'],
            ];
            foreach ($map as $k => $info) {
                $u = ppb_sipadu_unwrap_drive_proxy_url($rec[$info['col']] ?? '');
                if ($u !== '') {
                    $berkas[$k] = [
                        'url'     => $u,
                        'file_id' => ppb_sipadu_extract_gdrive_id($u),
                        'name'    => $info['name'] . ' (Migrasi)',
                        'mode'    => 'gdrive_link',
                    ];
                    $preview_links[] = ['label' => $info['name'], 'url' => $u];
                    $file_count++;
                }
            }
            $hki = ppb_sipadu_parse_import_file_list($rec['hki_links'] ?? [], 'HKI');
            $srt = ppb_sipadu_parse_import_file_list($rec['sertifikat_links'] ?? [], 'Sertifikat');
            $berkas['hki_links']        = $hki;
            $berkas['sertifikat_links'] = $srt;
            foreach ($hki as $hi => $hv) {
                if (!empty($hv['url'])) $preview_links[] = ['label' => 'HKI #' . ($hi + 1), 'url' => $hv['url']];
            }
            foreach ($srt as $si => $sv) {
                if (!empty($sv['url'])) $preview_links[] = ['label' => 'Sertifikat #' . ($si + 1), 'url' => $sv['url']];
            }
            $file_count += count($hki) + count($srt);
        }

        $link_artikel = '';
        if ($jenis === 'hasil' && !empty($rec['link_artikel'])) {
            $la = trim((string) $rec['link_artikel']);
            if (preg_match('#^https?://#i', $la)) {
                $link_artikel = esc_url_raw($la);
                $preview_links[] = ['label' => 'Link Artikel', 'url' => $link_artikel];
            }
        }

        $participants_meta = [
            'p1'        => $p1_val,
            'p2'        => $p2_val,
            'moderator' => $mod_val,
            'notulen'   => $not_val,
            'penguji_1' => $pg1_val,
            'penguji_2' => $pg2_val,
            'audiensi'  => count($audiensi),
        ];

        if (!$dry_run) {
            $insert_data = [
                'tracking_code'    => ppb_sipadu_generate_tracking_code($jenis, $tahun),
                'edit_token_hash'  => '', // Mahasiswa lama autentikasi via OTP email
                'jenis'            => $jenis,
                'nim'              => $nim,
                'nama'             => $nama,
                'nama_input'       => $nama,
                'email'            => $email,
                'angkatan'         => $angkatan,
                'prodi'            => $prodi,
                'jenjang'          => $jenjang,
                'no_hp'            => sanitize_text_field((string) ($rec['no_hp'] ?? '')),
                'alamat'           => sanitize_textarea_field((string) ($rec['alamat'] ?? '')),
                'pas_foto_link'    => $pas_foto_url,
                'pas_foto_file_id' => '',
                'nama_wali'        => sanitize_text_field((string) ($rec['nama_wali'] ?? '')),
                'hubungan_wali'    => sanitize_text_field((string) ($rec['hubungan_wali'] ?? '')),
                'kontak_wali'      => sanitize_text_field((string) ($rec['kontak_wali'] ?? '')),
                'judul'            => $judul,
                'pembimbing_1'     => $p1_val,
                'pembimbing_2'     => $p2_val,
                'moderator'        => $mod_val,
                'notulen'          => $not_val,
                'penanggap_1'      => $pg1_val,
                'penanggap_2'      => $pg2_val,
                'audiensi_json'    => wp_json_encode($audiensi, JSON_UNESCAPED_UNICODE),
                'judul_artikel'    => ($jenis === 'hasil') ? sanitize_text_field((string) ($rec['judul_artikel'] ?? '')) : '',
                'link_artikel'     => $link_artikel,
                'validator_artikel' => ($jenis === 'hasil') ? sanitize_text_field((string) ($rec['validator_artikel'] ?? '')) : '',
                'berkas_json'      => wp_json_encode($berkas, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'status'           => $raw_st,
                'catatan_admin'    => sanitize_textarea_field((string) ($rec['catatan_admin'] ?? '')),
                'is_locked'        => $is_lock,
                'tahun'            => $tahun,
                'created_at'       => $created_at,
                'updated_at'       => $now,
            ];
            $ok = $wpdb->insert($table, $insert_data);
            if ($ok === false) {
                $stats['invalid']++;
                $stats['rows'][] = [
                    'nim'          => $nim,
                    'nama'         => $nama,
                    'judul'        => wp_trim_words($judul, 8),
                    'status'       => $raw_st,
                    'files'        => $file_count,
                    'file_links'   => $preview_links,
                    'participants' => $participants_meta,
                    'result'       => 'invalid',
                    'note'         => 'Gagal insert database',
                ];
                continue;
            }
        }

        $stats['imported']++;
        $stats['rows'][] = [
            'nim'          => $nim,
            'nama'         => $nama,
            'judul'        => wp_trim_words($judul, 8),
            'status'       => $is_lock ? 'Dikunci' : $raw_st,
            'files'        => $file_count,
            'file_links'   => $preview_links,
            'participants' => $participants_meta,
            'result'       => $dry_run ? 'preview' : 'imported',
            'note'         => $dry_run ? 'Siap diimpor' : 'Berhasil diimpor',
        ];
    }

    return $stats;
}
}

if (!function_exists('ppb_render_sipadu_admin_page')) {
function ppb_render_sipadu_admin_page() {
    if (!current_user_can(ppb_sipadu_admin_cap())) {
        wp_die('Akses ditolak.');
    }
    ppb_sipadu_maybe_install_table();

    global $wpdb;
    $table  = ppb_sipadu_table_name();
    $notice = '';
    $import_result = null;
    $active_tab = sanitize_key(wp_unslash($_GET['tab'] ?? 'hasil'));
    if (!in_array($active_tab, ['hasil', 'proposal', 'partisipasi', 'validator', 'import', 'settings'], true)) {
        $active_tab = 'hasil';
    }
    if (in_array($active_tab, ['import', 'settings'], true) && !current_user_can('manage_options')) {
        $active_tab = 'hasil';
    }

    // Handle POST actions
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $act = sanitize_key(wp_unslash($_POST['ppb_sipadu_action'] ?? ''));

        if ($act === 'import_bk_connect' && current_user_can('manage_options') && check_admin_referer('ppb_sipadu_import_nonce')) {
            $active_tab = 'import';
            $imp_jenis  = sanitize_key(wp_unslash($_POST['import_jenis'] ?? 'proposal'));
            if (!in_array($imp_jenis, ['proposal', 'hasil'], true)) $imp_jenis = 'proposal';
            $dry_run    = !empty($_POST['import_dry_run']);
            $raw_json   = '';

            if (!empty($_FILES['import_file']) && is_array($_FILES['import_file']) && (int) ($_FILES['import_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $tmp = (string) ($_FILES['import_file']['tmp_name'] ?? '');
                $sz  = (int) ($_FILES['import_file']['size'] ?? 0);
                if ($tmp !== '' && is_uploaded_file($tmp) && $sz > 0 && $sz <= 10 * 1024 * 1024) {
                    $raw_json = (string) file_get_contents($tmp);
                } else {
                    $notice = '<div class="ppb-sc-alert is-danger">File JSON tidak valid atau melebihi batas 10 MB.</div>';
                }
            } elseif (!empty($_POST['import_json_text'])) {
                $raw_json = (string) wp_unslash($_POST['import_json_text']);
            }

            if ($raw_json !== '') {
                $res = ppb_sipadu_import_bk_connect_json($raw_json, $imp_jenis, $dry_run);
                if (is_wp_error($res)) {
                    $notice = '<div class="ppb-sc-alert is-danger">' . esc_html($res->get_error_message()) . '</div>';
                } else {
                    $import_result = [
                        'jenis'   => $imp_jenis,
                        'dry_run' => $dry_run,
                        'stats'   => $res,
                    ];
                    $label_mode = $dry_run ? 'Preview (Dry-Run — belum disimpan ke DB)' : 'Impor selesai';
                    $notice = '<div class="ppb-sc-alert is-success"><strong>' . esc_html($label_mode) . ':</strong> '
                        . (int) $res['total'] . ' baris terbaca &bull; '
                        . (int) $res['imported'] . ' ' . ($dry_run ? 'siap diimpor' : 'diimpor') . ' &bull; '
                        . (int) $res['skipped'] . ' dilewati (duplikat) &bull; '
                        . (int) $res['invalid'] . ' invalid.</div>';
                }
            } elseif ($notice === '') {
                $notice = '<div class="ppb-sc-alert is-danger">Unggah file <code>.json</code> atau tempelkan teks JSON terlebih dahulu.</div>';
            }
        } elseif ($act === 'save_settings' && current_user_can('manage_options') && check_admin_referer('ppb_sipadu_settings_nonce')) {
            $active_tab = 'settings';
            $cur = ppb_sipadu_get_settings();
            $raw_url   = trim((string) wp_unslash($_POST['gdrive_webapp_url'] ?? ''));
            $clean_url = $raw_url === '' ? '' : ppb_sipadu_clean_webapp_url($raw_url);
            $new_token = trim((string) wp_unslash($_POST['gdrive_secret_token'] ?? ''));
            if ($raw_url !== '' && $clean_url === '') {
                $notice = '<div class="ppb-sc-alert is-danger"><strong>URL Bridge ditolak:</strong> harus menggunakan HTTPS dari <code>https://script.google.com/macros/s/.../exec</code>.</div>';
            } else {
                $updated = [
                    'gdrive_webapp_url'      => $clean_url,
                    'gdrive_secret_token'    => ($new_token !== '') ? $new_token : $cur['gdrive_secret_token'],
                    'gdrive_max_mb'          => max(1, min(8, (int) ($_POST['gdrive_max_mb'] ?? 5))),
                    'gdrive_fallback_link'   => !empty($_POST['gdrive_fallback_link']) ? 1 : 0,
                    'require_registered_nim' => !empty($_POST['require_registered_nim']) ? 1 : 0,
                    'require_active_student' => !empty($_POST['require_active_student']) ? 1 : 0,
                    'require_otp'            => !empty($_POST['require_otp']) ? 1 : 0,
                    'notify_email_admin'     => sanitize_email(wp_unslash($_POST['notify_email_admin'] ?? '')),
                    'label_s3_promotor'      => !empty($_POST['label_s3_promotor']) ? 1 : 0,
                ];
                update_option('ppb_sipadu_settings', $updated, false);
                $notice = '<div class="ppb-sc-alert is-success"><strong>Pengaturan SI-PADU-BK disimpan.</strong></div>';
            }
        } elseif ($act === 'approve_lock' && check_admin_referer('ppb_sipadu_row_nonce')) {
            $id  = (int) ($_POST['entry_id'] ?? 0);
            $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id), ARRAY_A);
            if ($row) {
                $active_tab = $row['jenis'];
                $wpdb->update($table, ['status' => 'diterima', 'is_locked' => 1, 'updated_at' => current_time('mysql')], ['id' => $id]);
                $row['status']    = 'diterima';
                $row['is_locked'] = 1;
                ppb_sipadu_notify_email($row, 'diterima');
                $notice = '<div class="ppb-sc-alert is-success"><strong>Diterima &amp; Dikunci:</strong> ' . esc_html($row['nama']) . ' (' . esc_html($row['nim']) . ').</div>';
            }
        } elseif ($act === 'unlock' && check_admin_referer('ppb_sipadu_row_nonce')) {
            $id  = (int) ($_POST['entry_id'] ?? 0);
            $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id), ARRAY_A);
            if ($row) {
                $active_tab = $row['jenis'];
                $wpdb->update($table, ['status' => 'menunggu_review', 'is_locked' => 0, 'updated_at' => current_time('mysql')], ['id' => $id]);
                $notice = '<div class="ppb-sc-alert"><strong>Kunci dibuka</strong> untuk ' . esc_html($row['nama']) . '. Status kembali ke Menunggu Review.</div>';
            }
        } elseif ($act === 'request_revision' && check_admin_referer('ppb_sipadu_row_nonce')) {
            $id      = (int) ($_POST['entry_id'] ?? 0);
            $catatan = sanitize_textarea_field(wp_unslash($_POST['catatan_admin'] ?? ''));
            $row     = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id), ARRAY_A);
            if ($row && $catatan !== '') {
                $active_tab = $row['jenis'];
                $wpdb->update($table, [
                    'status'        => 'revisi',
                    'catatan_admin' => $catatan,
                    'is_locked'     => 0,
                    'updated_at'    => current_time('mysql'),
                ], ['id' => $id]);
                $row['status']        = 'revisi';
                $row['catatan_admin'] = $catatan;
                ppb_sipadu_notify_email($row, 'revisi');
                $notice = '<div class="ppb-sc-alert is-warning"><strong>Revisi dikirim</strong> kepada ' . esc_html($row['nama']) . '.</div>';
            } else {
                $notice = '<div class="ppb-sc-alert is-danger">Catatan revisi wajib diisi.</div>';
            }
        } elseif ($act === 'publish_jadwal' && (current_user_can('manage_options') || current_user_can('edit_posts')) && check_admin_referer('ppb_sipadu_row_nonce')) {
            $id  = (int) ($_POST['entry_id'] ?? 0);
            $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id), ARRAY_A);
            if ($row) {
                $active_tab = $row['jenis'];
                $pid = ppb_sipadu_publish_to_jadwal($row);
                if (is_wp_error($pid)) {
                    $notice = '<div class="ppb-sc-alert is-danger">Gagal membuat draft jadwal: ' . esc_html($pid->get_error_message()) . '</div>';
                } else {
                    $edit_url = get_edit_post_link($pid, 'raw') ?: admin_url('edit.php?post_type=ppb_jadwal');
                    $notice   = '<div class="ppb-sc-alert is-success"><strong>Draft Jadwal dibuat (#'.(int)$pid.').</strong> <a href="'.esc_url($edit_url).'">Lengkapi tanggal &amp; terbitkan &rarr;</a></div>';
                }
            }
        } elseif ($act === 'bulk_delete' && current_user_can('manage_options') && check_admin_referer('ppb_sipadu_bulk_nonce')) {
            $ids = isset($_POST['selected_ids']) && is_array($_POST['selected_ids']) ? array_map('intval', $_POST['selected_ids']) : [];
            $ids = array_values(array_filter($ids, function ($v) { return $v > 0; }));
            $del_drive = !empty($_POST['delete_drive_files']);
            $deleted_cnt = 0;
            $drive_ids = [];
            foreach ($ids as $did) {
                $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $did), ARRAY_A);
                if (!$row) continue;
                if ($del_drive) {
                    $drive_ids = array_merge($drive_ids, ppb_sipadu_collect_drive_file_ids($row, true));
                }
                $wpdb->delete($table, ['id' => $did]);
                $deleted_cnt++;
            }
            if ($del_drive && !empty($drive_ids)) {
                ppb_sipadu_bridge_delete_files(array_unique($drive_ids));
            }
            $notice = '<div class="ppb-sc-alert"><strong>' . $deleted_cnt . ' data pendaftaran dihapus.</strong>' . ($del_drive ? ' Permintaan hapus file Drive bridge terkait juga telah dikirim.' : '') . '</div>';
        }
    }

    $settings   = ppb_sipadu_get_settings();
    $has_bridge = ppb_sipadu_has_bridge($settings);
    $cnt_prop_wait = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE jenis='proposal' AND is_locked=0 AND status<>'revisi'");
    $cnt_hsl_wait  = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE jenis='hasil' AND is_locked=0 AND status<>'revisi'");
    $portal_url    = function_exists('ppb_get_active_sipadu_url') ? ppb_get_active_sipadu_url() : home_url('/sipadu/');
    ?>
    <div class="wrap ppb-sc-wrap">
        <style>
            .ppb-spd-kpis { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:12px; margin-bottom:18px; }
            @media (max-width:960px) { .ppb-spd-kpis { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
            .ppb-spd-kpi { background:var(--shadcn-card,#fff); border:1px solid var(--shadcn-border,#e4e4e7); border-radius:10px; padding:14px 16px; }
            .ppb-spd-kpi-lbl { font-size:12px; color:var(--shadcn-muted-foreground,#71717a); font-weight:500; }
            .ppb-spd-kpi-val { font-size:24px; font-weight:700; color:var(--shadcn-foreground,#09090b); margin-top:4px; line-height:1.1; }
            .ppb-spd-modal-bg { position:fixed; inset:0; background:rgba(9,9,11,.55); z-index:99999; display:none; align-items:center; justify-content:center; padding:16px; }
            .ppb-spd-modal-bg.is-open { display:flex; }
            .ppb-spd-modal { background:#fff; border-radius:12px; width:100%; max-width:760px; max-height:90vh; overflow-y:auto; box-shadow:0 24px 60px rgba(0,0,0,.22); border:1px solid var(--shadcn-border,#e4e4e7); }
            .ppb-spd-modal-head { display:flex; justify-content:space-between; align-items:center; padding:16px 20px; border-bottom:1px solid var(--shadcn-border,#e4e4e7); position:sticky; top:0; background:#fff; z-index:2; }
            .ppb-spd-modal-body { padding:20px; }
            .ppb-spd-detail-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; }
            @media (max-width:640px) { .ppb-spd-detail-grid { grid-template-columns:1fr; } }
            .ppb-spd-table-wrap { overflow-x:auto; }
            .ppb-spd-table { width:100%; border-collapse:collapse; font-size:13px; }
            .ppb-spd-table th, .ppb-spd-table td { padding:10px 12px; border-bottom:1px solid var(--shadcn-border,#e4e4e7); text-align:left; vertical-align:top; }
            .ppb-spd-table th { font-weight:600; color:var(--shadcn-muted-foreground,#71717a); background:#fafafa; white-space:nowrap; }
            .ppb-spd-chip { display:inline-flex; align-items:center; gap:4px; padding:3px 9px; border-radius:999px; font-size:11px; font-weight:600; white-space:nowrap; }
            .ppb-spd-chip.wait { background:#dbeafe; color:#1d4ed8; }
            .ppb-spd-chip.rev  { background:#fee2e2; color:#b91c1c; }
            .ppb-spd-chip.ok   { background:#dcfce7; color:#15803d; }
            .ppb-spd-aud-list { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:4px 14px; font-size:12px; margin:6px 0 0; padding-left:18px; }
            .ppb-spd-file-chip { display:inline-flex; align-items:center; gap:6px; padding:5px 10px; border:1px solid var(--shadcn-border,#e4e4e7); border-radius:8px; font-size:12px; text-decoration:none; color:#09090b; background:#fafafa; margin:0 6px 6px 0; }
            .ppb-spd-file-chip:hover { background:#f4f4f5; }
            .ppb-spd-filter-bar { display:flex; flex-wrap:wrap; gap:8px; align-items:center; justify-content:space-between; margin-bottom:14px; }
            .ppb-spd-filter-group { display:flex; flex-wrap:wrap; gap:8px; align-items:center; }
        </style>

        <div class="ppb-sc-page-header">
            <div>
                <span class="ppb-sc-page-kicker">Sistem Pendataan Terpadu &bull; Pengajuan Ujian</span>
                <h1 class="ppb-sc-page-title">🎓 SI-PADU-BK — Pendaftaran Ujian</h1>
                <p class="ppb-sc-page-desc">Verifikasi berkas Ujian Proposal (6 audiensi) &amp; Ujian Hasil (10 audiensi, artikel, HKI &amp; sertifikat) dengan penyimpanan Google Drive.</p>
            </div>
            <div class="ppb-sc-page-actions">
                <a href="<?php echo esc_url($portal_url); ?>" target="_blank" rel="noopener" class="ppb-sc-btn ppb-sc-btn-outline">↗ Buka Portal SI-PADU-BK</a>
                <?php if (current_user_can('manage_options')) : ?>
                <a href="<?php echo esc_url(admin_url('admin.php?page=ppb-layanan-settings&tab=umum')); ?>" class="ppb-sc-btn ppb-sc-btn-ghost">Mode URL Layanan</a>
                <?php endif; ?>
            </div>
        </div>

        <nav class="ppb-sc-tabs-list" role="tablist" style="margin-bottom:18px;">
            <a href="<?php echo esc_url(admin_url('admin.php?page=ppb-sipadu-manager&tab=hasil')); ?>" class="ppb-sc-tab-trigger<?php echo $active_tab === 'hasil' ? ' is-active' : ''; ?>">
                🎓 Ujian Hasil <?php echo $cnt_hsl_wait > 0 ? '<span class="ppb-sc-badge" style="margin-left:6px;">' . $cnt_hsl_wait . '</span>' : ''; ?>
            </a>
            <a href="<?php echo esc_url(admin_url('admin.php?page=ppb-sipadu-manager&tab=proposal')); ?>" class="ppb-sc-tab-trigger<?php echo $active_tab === 'proposal' ? ' is-active' : ''; ?>">
                📄 Ujian Proposal <?php echo $cnt_prop_wait > 0 ? '<span class="ppb-sc-badge" style="margin-left:6px;">' . $cnt_prop_wait . '</span>' : ''; ?>
            </a>
            <a href="<?php echo esc_url(admin_url('admin.php?page=ppb-sipadu-manager&tab=partisipasi')); ?>" class="ppb-sc-tab-trigger<?php echo $active_tab === 'partisipasi' ? ' is-active' : ''; ?>">
                📊 Rekap Partisipasi
            </a>
            <a href="<?php echo esc_url(admin_url('admin.php?page=ppb-sipadu-manager&tab=validator')); ?>" class="ppb-sc-tab-trigger<?php echo $active_tab === 'validator' ? ' is-active' : ''; ?>">
                👨‍🏫 Rekap Validator
            </a>
            <?php if (current_user_can('manage_options')) : ?>
            <a href="<?php echo esc_url(admin_url('admin.php?page=ppb-sipadu-manager&tab=import')); ?>" class="ppb-sc-tab-trigger<?php echo $active_tab === 'import' ? ' is-active' : ''; ?>">
                📥 Impor BK-Connect
            </a>
            <a href="<?php echo esc_url(admin_url('admin.php?page=ppb-sipadu-manager&tab=settings')); ?>" class="ppb-sc-tab-trigger<?php echo $active_tab === 'settings' ? ' is-active' : ''; ?>">
                ☁️ Pengaturan Drive Bridge <?php echo $has_bridge ? '✅' : '⚠️'; ?>
            </a>
            <?php endif; ?>
        </nav>

        <?php echo $notice; ?>

        <?php if ($active_tab === 'settings') : ?>
            <div class="ppb-sc-card">
                <div class="ppb-sc-card-header">
                    <div>
                        <h2 class="ppb-sc-card-title">Konfigurasi Google Drive Bridge &amp; Keamanan</h2>
                        <p class="ppb-sc-card-desc">File upload mahasiswa diteruskan langsung ke Google Drive Prodi (<code>{angkatan}/{nim}_{nama}/</code>) tanpa disimpan di server WordPress.</p>
                    </div>
                    <span class="ppb-sc-badge <?php echo $has_bridge ? 'is-success' : 'is-warning'; ?>">
                        <?php echo $has_bridge ? 'Bridge Aktif' : 'Mode Fallback Link Manual'; ?>
                    </span>
                </div>
                <form method="post" action="" class="ppb-sc-card-body ppb-sc-stack">
                    <?php wp_nonce_field('ppb_sipadu_settings_nonce'); ?>
                    <input type="hidden" name="ppb_sipadu_action" value="save_settings">

                    <div class="ppb-sc-field">
                        <label class="ppb-sc-field-label" for="gdrive_webapp_url">Web App URL Google Apps Script</label>
                        <input type="url" class="ppb-sc-input ppb-sc-mono" id="gdrive_webapp_url" name="gdrive_webapp_url" value="<?php echo esc_attr($settings['gdrive_webapp_url']); ?>" placeholder="https://script.google.com/macros/s/AKfycb.../exec" <?php disabled(!current_user_can('manage_options')); ?>>
                        <p class="ppb-sc-field-desc">Hasil deploy file <code>includes/sipadu-gdrive-bridge.gs</code> pada akun Google Jurusan/Prodi.</p>
                    </div>

                    <div class="ppb-sc-grid-2">
                        <div class="ppb-sc-field">
                            <label class="ppb-sc-field-label" for="gdrive_secret_token">Secret Token Bridge</label>
                            <input type="password" class="ppb-sc-input ppb-sc-mono" id="gdrive_secret_token" name="gdrive_secret_token" value="" autocomplete="new-password" placeholder="<?php echo $settings['gdrive_secret_token'] !== '' ? '•••••••• (tersimpan — kosongkan jika tidak diubah)' : 'Masukkan token acak sama dengan Script Properties'; ?>" <?php disabled(!current_user_can('manage_options')); ?>>
                            <p class="ppb-sc-field-desc">Tidak pernah dikirim ke browser publik. Harus identik dengan <code>SIPADU_SECRET_TOKEN</code> di Apps Script.</p>
                        </div>
                        <div class="ppb-sc-field">
                            <label class="ppb-sc-field-label" for="gdrive_max_mb">Batas Ukuran Upload per File (MB)</label>
                            <input type="number" min="1" max="8" class="ppb-sc-input" id="gdrive_max_mb" name="gdrive_max_mb" value="<?php echo (int) $settings['gdrive_max_mb']; ?>" <?php disabled(!current_user_can('manage_options')); ?>>
                            <p class="ppb-sc-field-desc">Default <strong>5 MB</strong> (maks. 8 MB agar aman terhadap <code>memory_limit</code> PHP).</p>
                        </div>
                    </div>

                    <div class="ppb-sc-field">
                        <label class="ppb-sc-field-label" for="notify_email_admin">Email Notifikasi Admin (Opsional)</label>
                        <input type="email" class="ppb-sc-input" id="notify_email_admin" name="notify_email_admin" value="<?php echo esc_attr($settings['notify_email_admin']); ?>" placeholder="admin-bk@unm.ac.id" <?php disabled(!current_user_can('manage_options')); ?>>
                    </div>

                    <div class="ppb-sc-divider"></div>

                    <div class="ppb-sc-stack" style="gap:10px;">
                        <label class="ppb-sc-switch">
                            <input type="checkbox" name="gdrive_fallback_link" value="1" <?php checked(1, $settings['gdrive_fallback_link']); ?> <?php disabled(!current_user_can('manage_options')); ?>>
                            <span class="ppb-sc-switch-track" aria-hidden="true"></span>
                            <span class="ppb-sc-switch-label">Izinkan fallback input <strong>tautan Google Drive manual</strong> bila bridge belum aktif / timeout</span>
                        </label>
                        <label class="ppb-sc-switch">
                            <input type="checkbox" name="require_registered_nim" value="1" <?php checked(1, $settings['require_registered_nim']); ?> <?php disabled(!current_user_can('manage_options')); ?>>
                            <span class="ppb-sc-switch-track" aria-hidden="true"></span>
                            <span class="ppb-sc-switch-label">Wajibkan <strong>NIM</strong> terdaftar di Master Data Mahasiswa (<code>wp_ppb_mahasiswa</code>) &mdash; ejaan nama dicocokkan manual oleh Admin</span>
                        </label>
                        <label class="ppb-sc-switch">
                            <input type="checkbox" name="require_active_student" value="1" <?php checked(1, $settings['require_active_student']); ?> <?php disabled(!current_user_can('manage_options')); ?>>
                            <span class="ppb-sc-switch-track" aria-hidden="true"></span>
                            <span class="ppb-sc-switch-label">Wajibkan status mahasiswa <strong>Aktif</strong> di master data</span>
                        </label>
                        <label class="ppb-sc-switch">
                            <input type="checkbox" name="require_otp" value="1" <?php checked(1, $settings['require_otp']); ?> <?php disabled(!current_user_can('manage_options')); ?>>
                            <span class="ppb-sc-switch-track" aria-hidden="true"></span>
                            <span class="ppb-sc-switch-label">Aktifkan verifikasi <strong>OTP Email</strong> pada pengajuan baru</span>
                        </label>
                        <label class="ppb-sc-switch">
                            <input type="checkbox" name="label_s3_promotor" value="1" <?php checked(1, $settings['label_s3_promotor']); ?> <?php disabled(!current_user_can('manage_options')); ?>>
                            <span class="ppb-sc-switch-track" aria-hidden="true"></span>
                            <span class="ppb-sc-switch-label">Gunakan label <strong>Promotor / Ko-Promotor</strong> otomatis saat jenjang S3 dipilih</span>
                        </label>
                    </div>

                    <?php if (current_user_can('manage_options')) : ?>
                    <div style="display:flex; gap:10px; flex-wrap:wrap; padding-top:8px;">
                        <button type="submit" class="ppb-sc-btn ppb-sc-btn-primary">💾 Simpan Pengaturan</button>
                        <button type="button" class="ppb-sc-btn ppb-sc-btn-outline" id="ppb-spd-test-bridge">🔌 Uji Koneksi Bridge</button>
                        <span id="ppb-spd-test-result" style="font-size:13px; align-self:center;"></span>
                    </div>
                    <?php endif; ?>
                </form>
            </div>

            <div class="ppb-sc-card" style="margin-top:18px;">
                <div class="ppb-sc-card-header">
                    <div>
                        <h3 class="ppb-sc-card-title">Panduan Deploy Google Apps Script Bridge</h3>
                        <p class="ppb-sc-card-desc">File sumber siap salin tersedia di <code>bk-connect-core/includes/sipadu-gdrive-bridge.gs</code>.</p>
                    </div>
                </div>
                <div class="ppb-sc-card-body" style="font-size:13px; line-height:1.7;">
                    <ol style="margin:0; padding-left:20px;">
                        <li>Buka <strong>script.google.com</strong> dengan akun Google Prodi/Jurusan &rarr; buat Project baru &rarr; salin isi <code>sipadu-gdrive-bridge.gs</code> ke <code>Code.gs</code>.</li>
                        <li>Tambahkan <strong>Script Properties</strong>: <code>SIPADU_SECRET_TOKEN</code>, <code>SIPADU_ROOT_FOLDER_ID</code>, dan opsional <code>SIPADU_MAX_MB</code> (default <code>5</code>).</li>
                        <li>Klik <strong>Deploy &rarr; New deployment &rarr; Web app</strong> (<em>Execute as: Me</em>, <em>Who has access: Anyone</em>).</li>
                        <li>Salin URL <code>/exec</code> dan <code>SIPADU_SECRET_TOKEN</code> ke form di atas, simpan, lalu klik <strong>Uji Koneksi Bridge</strong>.</li>
                    </ol>
                </div>
            </div>
            <script>
            (function(){
                var btn = document.getElementById('ppb-spd-test-bridge');
                var out = document.getElementById('ppb-spd-test-result');
                if (!btn) return;
                btn.addEventListener('click', function(){
                    btn.disabled = true;
                    out.style.color = '#52525b';
                    out.textContent = 'Menguji koneksi...';
                    var fd = new FormData();
                    fd.append('action', 'ppb_sipadu_test_bridge');
                    fd.append('nonce', <?php echo wp_json_encode(wp_create_nonce('ppb_sipadu_admin_nonce')); ?>);
                    var ep = <?php echo wp_json_encode(admin_url('admin-ajax.php')); ?>;
                    fetch(ep, { method: 'POST', body: fd, credentials: 'same-origin' })
                        .then(function(r){
                            return r.text().then(function(txt){
                                var res = null;
                                try { res = JSON.parse(txt); } catch (e) {}
                                return { status: r.status, txt: txt, res: res };
                            });
                        })
                        .then(function(pack){
                            btn.disabled = false;
                            if (pack.res && pack.res.success) {
                                out.style.color = '#15803d';
                                out.textContent = '✅ ' + (pack.res.data.message || 'Terhubung!');
                            } else if (pack.res && pack.res.data && pack.res.data.message) {
                                out.style.color = '#b91c1c';
                                out.textContent = '❌ ' + pack.res.data.message;
                            } else {
                                var snip = String(pack.txt || '').replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 140);
                                out.style.color = '#b91c1c';
                                out.textContent = '❌ HTTP ' + pack.status + (snip ? ': ' + snip : ' (respons bukan JSON — coba refresh halaman & login ulang).');
                            }
                        })
                        .catch(function(err){
                            btn.disabled = false;
                            out.style.color = '#b91c1c';
                            out.textContent = '❌ Gagal memanggil admin-ajax.php: ' + (err && err.message ? err.message : 'cek koneksi internet / firewall.');
                        });
                });
            })();
            </script>
        <?php elseif ($active_tab === 'import' && current_user_can('manage_options')) :
            $sql_proposal = "SELECT json_agg(row_to_json(t)) AS data\nFROM (\n  SELECT\n    p.nim, p.nama, p.email, p.angkatan, p.prodi, p.no_hp, p.alamat,\n    p.pas_foto_link, p.nama_wali, p.hubungan_wali, p.kontak_wali,\n    up.judul_proposal, up.draf_proposal_link, up.lembar_pengesahan_link,\n    up.surat_keterangan_turnitin_link,\n    d1.nama AS pembimbing_1, d2.nama AS pembimbing_2,\n    up.moderator, up.notulen, up.penanggap_1, up.penanggap_2,\n    up.audiensi, up.status, up.catatan_admin, up.is_locked,\n    up.tahun, up.created_at\n  FROM public.ujian_proposal up\n  JOIN public.profiles p ON p.id = up.mahasiswa_id\n  LEFT JOIN public.dosen d1 ON d1.id = up.pembimbing_1_id\n  LEFT JOIN public.dosen d2 ON d2.id = up.pembimbing_2_id\n  ORDER BY up.created_at ASC\n) t;";
            $sql_hasil = "SELECT json_agg(row_to_json(t)) AS data\nFROM (\n  SELECT\n    p.nim, p.nama, p.email, p.angkatan, p.prodi, p.no_hp, p.alamat,\n    p.pas_foto_link, p.nama_wali, p.hubungan_wali, p.kontak_wali,\n    ua.judul_skripsi, ua.draf_skripsi_link, ua.judul_artikel, ua.link_artikel,\n    ua.file_artikel_link, ua.kartu_bimbingan_link, ua.bukti_turnitin_link,\n    ua.hki_links, ua.sertifikat_links,\n    d1.nama AS pembimbing_1, d2.nama AS pembimbing_2,\n    ua.notulen, ua.penanggap_1, ua.penanggap_2,\n    ua.audiensi, ua.status, ua.catatan_admin, ua.is_locked,\n    ua.tahun, ua.created_at\n  FROM public.ujian_akhir ua\n  JOIN public.profiles p ON p.id = ua.mahasiswa_id\n  LEFT JOIN public.dosen d1 ON d1.id = ua.pembimbing_1_id\n  LEFT JOIN public.dosen d2 ON d2.id = ua.pembimbing_2_id\n  ORDER BY ua.created_at ASC\n) t;";
        ?>
            <div class="ppb-sc-card">
                <div class="ppb-sc-card-header">
                    <div>
                        <h2 class="ppb-sc-card-title">Impor Data Lama dari BK-Connect (JSON)</h2>
                        <p class="ppb-sc-card-desc">Impor bersifat <strong>idempotent</strong> (otomatis melewati duplikat <code>NIM + jenis</code>). File Google Drive lama otomatis diberi mode <code>gdrive_link</code> agar <strong>tidak pernah ikut terhapus</strong> oleh aksi hapus massal bridge.</p>
                    </div>
                </div>
                <form method="post" action="" enctype="multipart/form-data" class="ppb-sc-card-body ppb-sc-stack">
                    <?php wp_nonce_field('ppb_sipadu_import_nonce'); ?>
                    <input type="hidden" name="ppb_sipadu_action" value="import_bk_connect">

                    <div class="ppb-sc-grid-2">
                        <div class="ppb-sc-field">
                            <label class="ppb-sc-field-label" for="import_jenis">Jenis Data yang Diimpor</label>
                            <select name="import_jenis" id="import_jenis" class="ppb-sc-select">
                                <option value="proposal" <?php selected($import_result['jenis'] ?? 'proposal', 'proposal'); ?>>Ujian Proposal (dari public.ujian_proposal)</option>
                                <option value="hasil" <?php selected($import_result['jenis'] ?? '', 'hasil'); ?>>Ujian Hasil (dari public.ujian_akhir)</option>
                            </select>
                        </div>
                        <div class="ppb-sc-field">
                            <label class="ppb-sc-field-label" for="import_file">Upload File JSON (Maks. 10 MB)</label>
                            <input type="file" name="import_file" id="import_file" accept=".json,application/json" class="ppb-sc-input">
                        </div>
                    </div>

                    <div class="ppb-sc-field">
                        <label class="ppb-sc-field-label" for="import_json_text">Atau Tempel JSON Langsung</label>
                        <textarea name="import_json_text" id="import_json_text" rows="5" class="ppb-sc-textarea ppb-sc-mono" placeholder='[{"nim":"220404501001","nama":"...","judul_proposal":"..."}]'></textarea>
                    </div>

                    <label class="ppb-sc-switch">
                        <input type="checkbox" name="import_dry_run" value="1" checked>
                        <span class="ppb-sc-switch-track" aria-hidden="true"></span>
                        <span class="ppb-sc-switch-label"><strong>Mode Preview (Dry-Run)</strong> &mdash; cek validasi &amp; jumlah duplikat terlebih dahulu tanpa menyimpan ke database</span>
                    </label>

                    <div style="display:flex; gap:10px; flex-wrap:wrap;">
                        <button type="submit" class="ppb-sc-btn ppb-sc-btn-primary">▶ Jalankan Preview / Impor</button>
                    </div>
                </form>
            </div>

            <?php if (!empty($import_result) && !empty($import_result['stats']['rows'])) : ?>
            <div class="ppb-sc-card" style="margin-top:18px;">
                <div class="ppb-sc-card-header">
                    <div>
                        <h3 class="ppb-sc-card-title"><?php echo !empty($import_result['dry_run']) ? 'Hasil Preview (Belum Disimpan)' : 'Hasil Impor'; ?></h3>
                        <p class="ppb-sc-card-desc">Total: <?php echo (int) $import_result['stats']['total']; ?> &bull; <?php echo !empty($import_result['dry_run']) ? 'Siap diimpor' : 'Diimpor'; ?>: <?php echo (int) $import_result['stats']['imported']; ?> &bull; Dilewati: <?php echo (int) $import_result['stats']['skipped']; ?> &bull; Invalid: <?php echo (int) $import_result['stats']['invalid']; ?></p>
                    </div>
                </div>
                <div class="ppb-sc-card-body ppb-spd-table-wrap">
                    <table class="ppb-spd-table">
                        <thead>
                            <tr><th>NIM</th><th>Nama</th><th>Judul &amp; Pembimbing / Peserta</th><th>Status</th><th>Berkas (Klik untuk Cek)</th><th>Hasil</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach (array_slice($import_result['stats']['rows'], 0, 200) as $ir) :
                            $rc = $ir['result'] === 'invalid' ? 'rev' : ($ir['result'] === 'skipped' ? 'wait' : 'ok');
                            $pm = is_array($ir['participants'] ?? null) ? $ir['participants'] : [];
                            $fl = is_array($ir['file_links'] ?? null) ? $ir['file_links'] : [];
                        ?>
                            <tr>
                                <td style="font-family:monospace;"><?php echo esc_html($ir['nim']); ?></td>
                                <td><?php echo esc_html($ir['nama']); ?></td>
                                <td style="max-width:340px;">
                                    <div style="font-weight:500;"><?php echo esc_html($ir['judul']); ?></div>
                                    <?php if (!empty($pm)) : ?>
                                        <div style="font-size:11.5px;color:#52525b;margin-top:4px;line-height:1.45;">
                                            <strong>P1:</strong> <?php echo esc_html($pm['p1'] ?: '-'); ?> &bull; <strong>P2:</strong> <?php echo esc_html($pm['p2'] ?: '-'); ?><br>
                                            <strong>Penguji:</strong> <?php echo esc_html($pm['penguji_1'] ?: '-'); ?> / <?php echo esc_html($pm['penguji_2'] ?: '-'); ?><br>
                                            <?php if (($import_result['jenis'] ?? '') === 'proposal') : ?>
                                                <strong>Mod:</strong> <?php echo esc_html($pm['moderator'] ?: '-'); ?> &bull;
                                            <?php endif; ?>
                                            <strong>Not:</strong> <?php echo esc_html($pm['notulen'] ?: '-'); ?> &bull; <strong>Audiensi:</strong> <?php echo (int) ($pm['audiensi'] ?? 0); ?> org
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo esc_html($ir['status']); ?></td>
                                <td>
                                    <?php if (!empty($fl)) : ?>
                                        <div style="display:flex;flex-wrap:wrap;gap:4px;">
                                            <?php foreach ($fl as $fl_item) : ?>
                                                <a href="<?php echo esc_url($fl_item['url']); ?>" target="_blank" rel="noopener noreferrer" style="font-size:11px;padding:2px 7px;border:1px solid #d4d4d8;border-radius:6px;background:#fff;color:#0D3B22;text-decoration:none;white-space:nowrap;">
                                                    <?php echo esc_html($fl_item['label']); ?> ↗
                                                </a>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else : ?>
                                        <?php echo (int) $ir['files']; ?> link
                                    <?php endif; ?>
                                </td>
                                <td><span class="ppb-spd-chip <?php echo esc_attr($rc); ?>"><?php echo esc_html($ir['note']); ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <div class="ppb-sc-card" style="margin-top:18px;">
                <div class="ppb-sc-card-header">
                    <div>
                        <h3 class="ppb-sc-card-title">Query SQL Export dari Supabase (`BK-Connect`)</h3>
                        <p class="ppb-sc-card-desc">Jalankan di <strong>Supabase SQL Editor</strong> &rarr; klik hasil kolom <code>data</code> &rarr; Download JSON / Copy JSON &rarr; unggah di atas. (Mahasiswa lama tetap bisa mengakses/mengedit via <strong>verifikasi OTP email</strong>.)</p>
                    </div>
                </div>
                <div class="ppb-sc-card-body ppb-sc-stack">
                    <div>
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                            <strong style="font-size:13px;">1. Export Ujian Proposal</strong>
                            <button type="button" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm ppb-spd-copy-sql" data-target="ppb-spd-sql-prop">Salin SQL</button>
                        </div>
                        <textarea id="ppb-spd-sql-prop" class="ppb-sc-textarea ppb-sc-mono" rows="10" readonly><?php echo esc_textarea($sql_proposal); ?></textarea>
                    </div>
                    <div>
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                            <strong style="font-size:13px;">2. Export Ujian Hasil</strong>
                            <button type="button" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm ppb-spd-copy-sql" data-target="ppb-spd-sql-hasil">Salin SQL</button>
                        </div>
                        <textarea id="ppb-spd-sql-hasil" class="ppb-sc-textarea ppb-sc-mono" rows="10" readonly><?php echo esc_textarea($sql_hasil); ?></textarea>
                    </div>
                </div>
            </div>
            <script>
            (function(){
                document.querySelectorAll('.ppb-spd-copy-sql').forEach(function(btn){
                    btn.addEventListener('click', function(){
                        var ta = document.getElementById(btn.getAttribute('data-target'));
                        if (!ta) return;
                        ta.select();
                        if (navigator.clipboard && navigator.clipboard.writeText) {
                            navigator.clipboard.writeText(ta.value).then(function(){
                                var old = btn.textContent;
                                btn.textContent = '✅ Tersalin';
                                setTimeout(function(){ btn.textContent = old; }, 1500);
                            });
                        } else {
                            document.execCommand('copy');
                        }
                    });
                });
            })();
            </script>
        <?php elseif ($active_tab === 'validator') :
            $v_scope = sanitize_key(wp_unslash($_GET['v_scope'] ?? 'approved'));
            if (!in_array($v_scope, ['approved', 'all'], true)) $v_scope = 'approved';
            $v_approved_only = ($v_scope === 'approved');
            $v_search = trim(sanitize_text_field(wp_unslash($_GET['vs'] ?? '')));
            $v_data   = ppb_sipadu_get_validator_counts($v_approved_only);
            $v_stats  = $v_data['stats'];
            $v_unass  = (int) $v_data['unassigned'];

            $v_rows = [];
            $tot_val_articles = 0;
            foreach ($v_stats as $st) {
                $tot_val_articles += (int) $st['total'];
                if ($v_search !== '' && strpos(mb_strtolower($st['dosen']), mb_strtolower($v_search)) === false) {
                    continue;
                }
                $v_rows[] = $st;
            }
            usort($v_rows, function ($a, $b) {
                if ($b['total'] !== $a['total']) return $b['total'] - $a['total'];
                return strcasecmp($a['dosen'], $b['dosen']);
            });
            $val_csv_url = wp_nonce_url(add_query_arg([
                'action'  => 'ppb_sipadu_export_validator_csv',
                'v_scope' => $v_scope,
                'vs'      => $v_search,
            ], admin_url('admin-post.php')), 'ppb_sipadu_export_validator_nonce');
        ?>
            <div class="ppb-spd-kpis" style="grid-template-columns:repeat(3,minmax(0,1fr));">
                <div class="ppb-spd-kpi"><div class="ppb-spd-kpi-lbl">Dosen Validator Tercatat</div><div class="ppb-spd-kpi-val"><?php echo count($v_stats); ?></div></div>
                <div class="ppb-spd-kpi"><div class="ppb-spd-kpi-lbl">Total Artikel <?php echo $v_approved_only ? '(Resmi)' : '(Semua)'; ?></div><div class="ppb-spd-kpi-val" style="color:#0D3B22;"><?php echo $tot_val_articles; ?></div></div>
                <div class="ppb-spd-kpi"><div class="ppb-spd-kpi-lbl">Ujian Hasil Tanpa Validator</div><div class="ppb-spd-kpi-val" style="color:#71717a;"><?php echo $v_unass; ?></div></div>
            </div>

            <div class="ppb-sc-card">
                <div class="ppb-sc-card-header">
                    <div>
                        <h2 class="ppb-sc-card-title">Rekap Validator Artikel Publikasi (Dosen)</h2>
                        <p class="ppb-sc-card-desc">Menghitung berapa banyak artikel mahasiswa pada <strong>Ujian Hasil</strong> yang divalidasi oleh setiap dosen. Default hanya menghitung pengajuan yang sudah <strong>Disetujui &amp; Dikunci Admin</strong>.</p>
                    </div>
                </div>
                <div class="ppb-sc-card-body">
                    <form method="get" action="" class="ppb-spd-filter-bar" style="margin-bottom:14px;">
                        <input type="hidden" name="page" value="ppb-sipadu-manager">
                        <input type="hidden" name="tab" value="validator">
                        <div class="ppb-spd-filter-group">
                            <input type="search" name="vs" value="<?php echo esc_attr($v_search); ?>" placeholder="Cari nama dosen validator..." class="ppb-sc-input" style="min-width:240px;">
                            <select name="v_scope" class="ppb-sc-select">
                                <option value="approved" <?php selected($v_scope, 'approved'); ?>>Hanya Disetujui Admin (Resmi)</option>
                                <option value="all" <?php selected($v_scope, 'all'); ?>>Semua Status (termasuk Menunggu/Revisi)</option>
                            </select>
                            <button type="submit" class="ppb-sc-btn ppb-sc-btn-outline">Filter</button>
                        </div>
                        <a href="<?php echo esc_url($val_csv_url); ?>" class="ppb-sc-btn ppb-sc-btn-gold">📥 Export CSV Validator</a>
                    </form>

                    <div class="ppb-spd-table-wrap">
                        <table class="ppb-spd-table">
                            <thead>
                                <tr>
                                    <th style="width:44px;">No</th>
                                    <th>Nama Dosen Validator</th>
                                    <th style="text-align:center;">Total Validasi</th>
                                    <th>Daftar Mahasiswa &amp; Artikel</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if (empty($v_rows)) : ?>
                                <tr><td colspan="4" style="text-align:center;padding:30px;color:#71717a;">Belum ada data validator artikel <?php echo $v_approved_only ? 'yang sudah disetujui admin' : 'yang cocok'; ?>.</td></tr>
                            <?php else : foreach ($v_rows as $vi => $vr) : ?>
                                <tr>
                                    <td><?php echo (int) ($vi + 1); ?></td>
                                    <td style="font-weight:600;"><?php echo esc_html($vr['dosen']); ?></td>
                                    <td style="text-align:center;"><span class="ppb-spd-chip ok"><?php echo (int) $vr['total']; ?> artikel</span></td>
                                    <td style="font-size:11.5px;color:#52525b;max-width:460px;">
                                        <?php
                                        $fmt_vev = function ($ev) {
                                            $st_tag = !empty($ev['is_locked']) ? '<span style="color:#15803d;font-weight:600;">[Resmi]</span>' : '<span style="color:#b45309;font-weight:600;">[Pending]</span>';
                                            $art_lbl = esc_html(wp_trim_words($ev['judul_artikel'] ?: '-', 10));
                                            $art_html = !empty($ev['link_artikel'])
                                                ? '<a href="' . esc_url($ev['link_artikel']) . '" target="_blank" rel="noopener">' . $art_lbl . ' ↗</a>'
                                                : $art_lbl;
                                            return $st_tag . ' <strong>' . esc_html($ev['nama']) . '</strong> (' . esc_html($ev['nim']) . ') &mdash; ' . $art_html;
                                        };
                                        echo implode('<br>', array_map($fmt_vev, array_slice($vr['events'], 0, 5)));
                                        if (count($vr['events']) > 5) {
                                            $v_rest = array_map($fmt_vev, array_slice($vr['events'], 5));
                                            echo '<details style="margin-top:4px;"><summary style="cursor:pointer;color:#0D3B22;font-weight:600;">+ ' . (int) count($v_rest) . ' artikel lainnya</summary><div style="margin-top:4px;">' . implode('<br>', $v_rest) . '</div></details>';
                                        }
                                        ?>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php elseif ($active_tab === 'partisipasi') :
            $p_jenis  = sanitize_key(wp_unslash($_GET['p_jenis'] ?? ''));
            if (!in_array($p_jenis, ['proposal', 'hasil'], true)) $p_jenis = '';
            $p_scope  = sanitize_key(wp_unslash($_GET['p_scope'] ?? 'approved'));
            if (!in_array($p_scope, ['approved', 'all'], true)) $p_scope = 'approved';
            $p_approved_only = ($p_scope === 'approved');
            $p_search = trim(sanitize_text_field(wp_unslash($_GET['ps'] ?? '')));
            $p_data   = ppb_sipadu_get_participation_counts($p_jenis, '', $p_approved_only);
            $p_stats  = $p_data['stats'];
            $p_legacy = (int) $p_data['legacy_non_nim'];

            $p_rows = [];
            $tot_not_slots = 0;
            $tot_aud_slots = 0;
            foreach ($p_stats as $nim_k => $st) {
                $nama_mhs = '';
                if (function_exists('ppb_surat_lookup_mahasiswa_by_nim')) {
                    $m = ppb_surat_lookup_mahasiswa_by_nim($nim_k);
                    if (!empty($m['found'])) {
                        $nama_mhs = (string) ($m['nama'] ?? '');
                    }
                }
                $tot_not_slots += (int) $st['notulen'];
                $tot_aud_slots += (int) $st['audiensi'];
                if ($p_search !== '') {
                    $needle = mb_strtolower($p_search);
                    if (strpos(mb_strtolower($nim_k), $needle) === false && strpos(mb_strtolower($nama_mhs), $needle) === false) {
                        continue;
                    }
                }
                $st['nama'] = $nama_mhs;
                $p_rows[] = $st;
            }
            usort($p_rows, function ($a, $b) {
                if ($b['total'] !== $a['total']) return $b['total'] - $a['total'];
                return strcmp($a['nim'], $b['nim']);
            });
        ?>
            <div class="ppb-spd-kpis" style="grid-template-columns:repeat(3,minmax(0,1fr));">
                <div class="ppb-spd-kpi"><div class="ppb-spd-kpi-lbl">Mahasiswa (NIM) <?php echo $p_approved_only ? 'Disetujui' : 'Tercatat'; ?></div><div class="ppb-spd-kpi-val"><?php echo count($p_stats); ?></div></div>
                <div class="ppb-spd-kpi"><div class="ppb-spd-kpi-lbl">Total Notulen <?php echo $p_approved_only ? '(Resmi)' : '(Semua)'; ?></div><div class="ppb-spd-kpi-val" style="color:#0D3B22;"><?php echo $tot_not_slots; ?>×</div></div>
                <div class="ppb-spd-kpi"><div class="ppb-spd-kpi-lbl">Total Audiensi <?php echo $p_approved_only ? '(Resmi)' : '(Semua)'; ?></div><div class="ppb-spd-kpi-val" style="color:#1d4ed8;"><?php echo $tot_aud_slots; ?>×</div></div>
            </div>

            <?php if ($p_legacy > 0) : ?>
                <div class="ppb-sc-alert is-warning">
                    Terdapat <strong><?php echo $p_legacy; ?></strong> isian lama (non-NIM, biasanya hasil impor nama dari BK-Connect) yang tidak dimasukkan ke hitung statistik NIM.
                </div>
            <?php endif; ?>

            <div class="ppb-sc-card">
                <div class="ppb-sc-card-header">
                    <div>
                        <h2 class="ppb-sc-card-title">Rekap Partisipasi Notulen &amp; Audiensi (berdasarkan NIM)</h2>
                        <p class="ppb-sc-card-desc">Secara default <strong>hanya pengajuan yang sudah Disetujui &amp; Dikunci Admin</strong> yang dihitung sebagai partisipasi resmi Notulen dan Audiensi.</p>
                    </div>
                </div>
                <div class="ppb-sc-card-body">
                    <?php
                    $part_csv_url = wp_nonce_url(add_query_arg([
                        'action'  => 'ppb_sipadu_export_partisipasi_csv',
                        'p_scope' => $p_scope,
                        'p_jenis' => $p_jenis,
                        'ps'      => $p_search,
                    ], admin_url('admin-post.php')), 'ppb_sipadu_export_partisipasi_nonce');
                    ?>
                    <form method="get" action="" class="ppb-spd-filter-bar" style="margin-bottom:14px;">
                        <input type="hidden" name="page" value="ppb-sipadu-manager">
                        <input type="hidden" name="tab" value="partisipasi">
                        <div class="ppb-spd-filter-group">
                            <input type="search" name="ps" value="<?php echo esc_attr($p_search); ?>" placeholder="Cari NIM atau nama mahasiswa..." class="ppb-sc-input" style="min-width:240px;">
                            <select name="p_scope" class="ppb-sc-select">
                                <option value="approved" <?php selected($p_scope, 'approved'); ?>>Hanya Disetujui Admin (Resmi)</option>
                                <option value="all" <?php selected($p_scope, 'all'); ?>>Semua Status (termasuk Menunggu/Revisi)</option>
                            </select>
                            <select name="p_jenis" class="ppb-sc-select">
                                <option value="">Semua Jenis Ujian</option>
                                <option value="proposal" <?php selected($p_jenis, 'proposal'); ?>>Ujian Proposal</option>
                                <option value="hasil" <?php selected($p_jenis, 'hasil'); ?>>Ujian Hasil</option>
                            </select>
                            <button type="submit" class="ppb-sc-btn ppb-sc-btn-outline">Filter</button>
                        </div>
                        <a href="<?php echo esc_url($part_csv_url); ?>" class="ppb-sc-btn ppb-sc-btn-gold">📥 Export CSV Partisipasi</a>
                    </form>

                    <div class="ppb-spd-table-wrap">
                        <table class="ppb-spd-table">
                            <thead>
                                <tr>
                                    <th style="width:44px;">No</th>
                                    <th>NIM</th>
                                    <th>Nama Mahasiswa</th>
                                    <th style="text-align:center;">Notulen</th>
                                    <th style="text-align:center;">Audiensi</th>
                                    <th style="text-align:center;">Total</th>
                                    <th>Riwayat Ujian</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if (empty($p_rows)) : ?>
                                <tr><td colspan="7" style="text-align:center;padding:30px;color:#71717a;">Belum ada data partisipasi <?php echo $p_approved_only ? 'yang sudah disetujui admin' : 'berbasis NIM yang cocok'; ?>.</td></tr>
                            <?php else : foreach ($p_rows as $pi => $pr) : ?>
                                <tr>
                                    <td><?php echo (int) ($pi + 1); ?></td>
                                    <td style="font-family:monospace;font-weight:600;"><?php echo esc_html($pr['nim']); ?></td>
                                    <td><?php echo $pr['nama'] !== '' ? esc_html($pr['nama']) : '<span style="color:#71717a;font-style:italic;">Tidak di Master Mahasiswa</span>'; ?></td>
                                    <td style="text-align:center;"><span class="ppb-spd-chip wait"><?php echo (int) $pr['notulen']; ?>×</span></td>
                                    <td style="text-align:center;"><span class="ppb-spd-chip ok"><?php echo (int) $pr['audiensi']; ?>×</span></td>
                                    <td style="text-align:center;"><strong><?php echo (int) $pr['total']; ?>×</strong></td>
                                    <td style="font-size:11.5px;color:#52525b;max-width:360px;">
                                        <?php
                                        $format_ev = function ($ev) {
                                            $st_tag = !empty($ev['is_locked']) ? '<span style="color:#15803d;font-weight:600;">[Resmi]</span>' : '<span style="color:#b45309;font-weight:600;">[Pending]</span>';
                                            return $st_tag . ' ' . esc_html($ev['role'] . ' (' . ($ev['jenis'] === 'proposal' ? 'Proposal' : 'Hasil') . ' — ' . $ev['owner_nama'] . ')');
                                        };
                                        $ev_first = array_map($format_ev, array_slice($pr['events'], 0, 5));
                                        echo implode('<br>', $ev_first);
                                        if (count($pr['events']) > 5) {
                                            $ev_rest = array_map($format_ev, array_slice($pr['events'], 5));
                                            echo '<details style="margin-top:4px;"><summary style="cursor:pointer;color:#0D3B22;font-weight:600;">+ ' . (int) count($ev_rest) . ' riwayat lainnya</summary><div style="margin-top:4px;">' . implode('<br>', $ev_rest) . '</div></details>';
                                        }
                                        ?>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php else :
            $jenis = $active_tab;
            $s = trim(sanitize_text_field(wp_unslash($_GET['s'] ?? '')));
            $f_ang = (int) ($_GET['angkatan'] ?? 0);
            $f_st  = sanitize_key(wp_unslash($_GET['status'] ?? ''));

            $where  = ['jenis = %s'];
            $params = [$jenis];
            if ($f_ang > 0) {
                $where[]  = 'angkatan = %d';
                $params[] = $f_ang;
            }
            if ($f_st === 'menunggu') {
                $where[] = "is_locked = 0 AND status <> 'revisi'";
            } elseif ($f_st === 'revisi') {
                $where[] = "is_locked = 0 AND status = 'revisi'";
            } elseif ($f_st === 'lulus') {
                $where[] = 'is_locked = 1';
            }
            if ($s !== '') {
                $like = '%' . $wpdb->esc_like($s) . '%';
                $where[] = '(nim LIKE %s OR nama LIKE %s OR judul LIKE %s OR tracking_code LIKE %s)';
                $params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like;
            }

            $rows = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$table} WHERE " . implode(' AND ', $where) . ' ORDER BY created_at DESC LIMIT 500', $params), ARRAY_A);
            $angk_list = $wpdb->get_col($wpdb->prepare("SELECT DISTINCT angkatan FROM {$table} WHERE jenis = %s ORDER BY angkatan DESC", $jenis));

            $total_all  = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table} WHERE jenis = %s", $jenis));
            $total_wait = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table} WHERE jenis = %s AND is_locked = 0 AND status <> 'revisi'", $jenis));
            $total_rev  = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table} WHERE jenis = %s AND is_locked = 0 AND status = 'revisi'", $jenis));
            $total_ok   = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table} WHERE jenis = %s AND is_locked = 1", $jenis));

            $csv_url = wp_nonce_url(add_query_arg([
                'action'   => 'ppb_sipadu_export_csv',
                'jenis'    => $jenis,
                'angkatan' => $f_ang ?: '',
                'status'   => $f_st,
                's'        => $s,
            ], admin_url('admin-post.php')), 'ppb_sipadu_export_nonce');
            $row_nonce_field = wp_nonce_field('ppb_sipadu_row_nonce', '_wpnonce', true, false);
        ?>
            <div class="ppb-spd-kpis">
                <div class="ppb-spd-kpi"><div class="ppb-spd-kpi-lbl">Total Pendaftar</div><div class="ppb-spd-kpi-val"><?php echo $total_all; ?></div></div>
                <div class="ppb-spd-kpi"><div class="ppb-spd-kpi-lbl">Menunggu Review</div><div class="ppb-spd-kpi-val" style="color:#1d4ed8;"><?php echo $total_wait; ?></div></div>
                <div class="ppb-spd-kpi"><div class="ppb-spd-kpi-lbl">Perlu Revisi</div><div class="ppb-spd-kpi-val" style="color:#b91c1c;"><?php echo $total_rev; ?></div></div>
                <div class="ppb-spd-kpi"><div class="ppb-spd-kpi-lbl">Diterima &amp; Dikunci</div><div class="ppb-spd-kpi-val" style="color:#15803d;"><?php echo $total_ok; ?></div></div>
            </div>

            <div class="ppb-sc-card">
                <div class="ppb-sc-card-body">
                    <form method="get" action="" class="ppb-spd-filter-bar">
                        <input type="hidden" name="page" value="ppb-sipadu-manager">
                        <input type="hidden" name="tab" value="<?php echo esc_attr($jenis); ?>">
                        <div class="ppb-spd-filter-group">
                            <input type="search" name="s" value="<?php echo esc_attr($s); ?>" placeholder="Cari NIM, nama, judul, kode..." class="ppb-sc-input" style="min-width:240px;">
                            <select name="angkatan" class="ppb-sc-select">
                                <option value="">Semua Angkatan</option>
                                <?php foreach ($angk_list as $ag) : ?>
                                    <option value="<?php echo (int) $ag; ?>" <?php selected($f_ang, (int) $ag); ?>>Angkatan <?php echo (int) $ag; ?></option>
                                <?php endforeach; ?>
                            </select>
                            <select name="status" class="ppb-sc-select">
                                <option value="">Semua Status</option>
                                <option value="menunggu" <?php selected($f_st, 'menunggu'); ?>>Menunggu Review</option>
                                <option value="revisi" <?php selected($f_st, 'revisi'); ?>>Revisi</option>
                                <option value="lulus" <?php selected($f_st, 'lulus'); ?>>Dikunci / Diterima</option>
                            </select>
                            <button type="submit" class="ppb-sc-btn ppb-sc-btn-outline">Filter</button>
                        </div>
                        <a href="<?php echo esc_url($csv_url); ?>" class="ppb-sc-btn ppb-sc-btn-gold">📥 Export CSV (<?php echo $jenis === 'proposal' ? 'Proposal' : 'Hasil'; ?>)</a>
                    </form>

                    <form method="post" action="" id="ppb-spd-bulk-form">
                        <?php wp_nonce_field('ppb_sipadu_bulk_nonce'); ?>
                        <input type="hidden" name="ppb_sipadu_action" value="bulk_delete">
                        <?php if (current_user_can('manage_options') && !empty($rows)) : ?>
                        <div id="ppb-spd-bulk-bar" style="display:none; background:#fef2f2; border:1px solid #fecaca; border-radius:8px; padding:10px 14px; margin-bottom:12px; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap;">
                            <span style="font-size:13px; color:#991b1b;"><strong id="ppb-spd-bulk-count">0</strong> data dipilih</span>
                            <div style="display:flex; align-items:center; gap:12px;">
                                <label style="font-size:12px; color:#7f1d1d;"><input type="checkbox" name="delete_drive_files" value="1" checked> Hapus file Google Drive terkait</label>
                                <button type="submit" class="ppb-sc-btn ppb-sc-btn-outline" style="color:#b91c1c; border-color:#fca5a5;" onclick="return confirm('Hapus semua data terpilih?');">Hapus Terpilih</button>
                            </div>
                        </div>
                        <?php endif; ?>

                        <div class="ppb-spd-table-wrap">
                            <table class="ppb-spd-table">
                                <thead>
                                    <tr>
                                        <?php if (current_user_can('manage_options')) : ?>
                                        <th style="width:32px;"><input type="checkbox" id="ppb-spd-check-all"></th>
                                        <?php endif; ?>
                                        <th>Mahasiswa</th>
                                        <th><?php echo $jenis === 'proposal' ? 'Judul Proposal &amp; Tim' : 'Judul Skripsi &amp; Artikel'; ?></th>
                                        <th>Status</th>
                                        <th>Berkas</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php if (empty($rows)) : ?>
                                    <tr><td colspan="6" style="text-align:center; padding:32px; color:#71717a;">Belum ada data pendaftaran <?php echo $jenis === 'proposal' ? 'Ujian Proposal' : 'Ujian Hasil'; ?>.</td></tr>
                                <?php else :
                                    $adm_part_counts = ppb_sipadu_get_participation_counts()['stats'];
                                    foreach ($rows as $r) :
                                        $client_r = ppb_sipadu_format_row_for_client($r);
                                        $nama_input_val = trim((string) ($r['nama_input'] ?? ''));
                                        if ($nama_input_val === '') {
                                            $nama_input_val = trim((string) ($r['nama'] ?? ''));
                                        }
                                        $nama_db_val = '';
                                        if (function_exists('ppb_surat_lookup_mahasiswa_by_nim')) {
                                            $mdb = ppb_surat_lookup_mahasiswa_by_nim(ppb_sipadu_clean_nim($r['nim']));
                                            if (!empty($mdb['found']) && !empty($mdb['nama'])) {
                                                $nama_db_val = trim((string) $mdb['nama']);
                                            }
                                        }
                                        $nama_diff = ($nama_db_val !== '' && !ppb_sipadu_names_match($nama_input_val, $nama_db_val));
                                        $nama_exact_same = ($nama_db_val !== '' && mb_strtolower(trim($nama_input_val)) === mb_strtolower(trim($nama_db_val)));
                                        $client_r['nama_input']      = $nama_input_val;
                                        $client_r['nama_db']         = $nama_db_val;
                                        $client_r['nama_diff']       = $nama_diff;
                                        $client_r['nama_exact_same'] = $nama_exact_same;
                                        $client_r['notulen_label']   = ppb_sipadu_resolve_participant_label($r['notulen'] ?? '', $adm_part_counts, true);
                                        $client_r['audiensi_labels'] = array_map(function ($av) use ($adm_part_counts) {
                                            return ppb_sipadu_resolve_participant_label($av, $adm_part_counts, true);
                                        }, $client_r['audiensi']);
                                        $not_short_lbl = ppb_sipadu_resolve_participant_label($r['notulen'] ?? '', $adm_part_counts, false);
                                        $is_locked = !empty($r['is_locked']);
                                        $is_rev    = (!$is_locked && $r['status'] === 'revisi');
                                        $chip_cls  = $is_locked ? 'ok' : ($is_rev ? 'rev' : 'wait');
                                        $chip_lbl  = $is_locked ? '🔒 Dikunci' : ($is_rev ? '⚠️ Revisi' : '⏳ Menunggu');
                                        $berkas    = $client_r['berkas'];
                                        $berkas_cnt = 0;
                                        foreach ($berkas as $bk => $bv) {
                                            if ($bk === 'hki_links' || $bk === 'sertifikat_links') {
                                                $berkas_cnt += is_array($bv) ? count($bv) : 0;
                                            } elseif (!empty($bv['url'])) {
                                                $berkas_cnt++;
                                            }
                                        }
                                ?>
                                    <tr>
                                        <?php if (current_user_can('manage_options')) : ?>
                                        <td><input type="checkbox" name="selected_ids[]" value="<?php echo (int) $r['id']; ?>" class="ppb-spd-row-check"></td>
                                        <?php endif; ?>
                                        <td>
                                            <strong><?php echo esc_html($nama_db_val !== '' ? $nama_db_val : $r['nama']); ?></strong><br>
                                            <?php if ($nama_db_val !== '' && !$nama_exact_same) : ?>
                                                <div style="font-size:11px;margin:2px 0 3px;padding:2px 6px;border-radius:5px;display:inline-block;<?php echo $nama_diff ? 'background:#fef3c7;color:#92400e;border:1px solid #fde68a;' : 'background:#f4f4f5;color:#52525b;border:1px solid #e4e4e7;'; ?>">
                                                    <?php echo $nama_diff ? '⚠️ ' : ''; ?>Input: <?php echo esc_html($nama_input_val); ?>
                                                </div><br>
                                            <?php endif; ?>
                                            <span style="font-size:12px;color:#52525b;font-family:monospace;"><?php echo esc_html($r['nim']); ?> &bull; <?php echo (int) $r['angkatan']; ?></span><br>
                                            <span style="font-size:11px;color:#71717a;font-family:monospace;"><?php echo esc_html($r['tracking_code']); ?></span>
                                            <?php
                                            $own_nim_key = ppb_sipadu_clean_nim($r['nim']);
                                            $own_p       = $adm_part_counts[$own_nim_key] ?? null;
                                            $own_not     = is_array($own_p) ? (int) $own_p['notulen'] : 0;
                                            $own_aud     = is_array($own_p) ? (int) $own_p['audiensi'] : 0;
                                            $own_url     = admin_url('admin.php?page=ppb-sipadu-manager&tab=partisipasi&ps=' . rawurlencode($own_nim_key));
                                            ?>
                                            <div style="margin-top:4px;">
                                                <a href="<?php echo esc_url($own_url); ?>" style="font-size:11px;color:#0D3B22;text-decoration:none;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:999px;padding:1px 7px;display:inline-block;" title="Lihat riwayat lengkap partisipasi mahasiswa ini">
                                                    Notulen: <?php echo $own_not; ?>× &bull; Audiensi: <?php echo $own_aud; ?>×
                                                </a>
                                            </div>
                                        </td>
                                        <td style="max-width:340px;">
                                            <div style="font-weight:500;margin-bottom:4px;"><?php echo esc_html($r['judul']); ?></div>
                                            <div style="font-size:11.5px;color:#52525b;">
                                                P1: <?php echo esc_html($r['pembimbing_1'] ?: '-'); ?> &bull; P2: <?php echo esc_html($r['pembimbing_2'] ?: '-'); ?>
                                            </div>
                                            <?php if ($jenis === 'hasil' && $r['judul_artikel'] !== '') : ?>
                                            <div style="font-size:11.5px;color:#0D3B22;margin-top:3px;">Artikel: <a href="<?php echo esc_url($r['link_artikel']); ?>" target="_blank" rel="noopener"><?php echo esc_html(wp_trim_words($r['judul_artikel'], 8)); ?> ↗</a></div>
                                                <?php if (!empty($r['validator_artikel'])) : ?>
                                                <div style="font-size:11px;color:#52525b;margin-top:2px;">Validator: <a href="<?php echo esc_url(admin_url('admin.php?page=ppb-sipadu-manager&tab=validator&vs=' . rawurlencode((string) $r['validator_artikel']))); ?>" style="color:#0D3B22;text-decoration:none;font-weight:600;"><?php echo esc_html($r['validator_artikel']); ?></a></div>
                                                <?php endif; ?>
                                            <?php elseif ($jenis === 'proposal') : ?>
                                            <div style="font-size:11.5px;color:#71717a;margin-top:3px;">Mod: <?php echo esc_html($r['moderator'] ?: '-'); ?> &bull; Not: <?php echo esc_html($not_short_lbl); ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="ppb-spd-chip <?php echo esc_attr($chip_cls); ?>"><?php echo esc_html($chip_lbl); ?></span>
                                            <div style="font-size:11px;color:#71717a;margin-top:4px;"><?php echo esc_html(date_i18n('d M Y', strtotime($r['created_at']) ?: time())); ?></div>
                                            <?php if ($is_rev && $r['catatan_admin'] !== '') : ?>
                                            <div style="font-size:11px;color:#b91c1c;margin-top:3px;max-width:160px;"><?php echo esc_html(wp_trim_words($r['catatan_admin'], 10)); ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td style="white-space:nowrap;">
                                            <span style="font-size:12px;font-weight:600;"><?php echo $berkas_cnt; ?> file PDF</span>
                                            <?php if (!empty($r['pas_foto_link'])) : ?><div style="font-size:11px;"><a href="<?php echo esc_url($r['pas_foto_link']); ?>" target="_blank" rel="noopener">Pas Foto ↗</a></div><?php endif; ?>
                                        </td>
                                        <td style="white-space:nowrap;">
                                            <div style="display:flex; flex-direction:column; gap:5px; align-items:flex-start;">
                                                <button type="button" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm ppb-spd-open-detail" data-entry="<?php echo esc_attr(wp_json_encode($client_r)); ?>">Detail &amp; Berkas</button>
                                                <a href="<?php echo esc_url($client_r['bukti_url']); ?>" target="_blank" rel="noopener" class="ppb-sc-btn ppb-sc-btn-ghost ppb-sc-btn-sm">Cetak Bukti ↗</a>
                                                <?php if (!$is_locked) : ?>
                                                <button type="button" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm ppb-spd-open-revisi" data-id="<?php echo (int) $r['id']; ?>" data-name="<?php echo esc_attr($r['nama']); ?>" style="color:#b91c1c;border-color:#fca5a5;">Minta Revisi</button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Modal Detail Portofolio & Aksi -->
            <div class="ppb-spd-modal-bg" id="ppb-spd-detail-modal">
                <div class="ppb-spd-modal">
                    <div class="ppb-spd-modal-head">
                        <div>
                            <strong id="ppb-spd-m-title" style="font-size:16px;">Detail Pendaftaran</strong>
                            <div id="ppb-spd-m-sub" style="font-size:12px;color:#71717a;"></div>
                        </div>
                        <button type="button" class="ppb-sc-btn ppb-sc-btn-ghost ppb-sc-btn-sm" id="ppb-spd-detail-close">&times; Tutup</button>
                    </div>
                    <div class="ppb-spd-modal-body" id="ppb-spd-detail-body"></div>
                </div>
            </div>

            <!-- Modal Revisi -->
            <div class="ppb-spd-modal-bg" id="ppb-spd-revisi-modal">
                <div class="ppb-spd-modal" style="max-width:480px;">
                    <div class="ppb-spd-modal-head">
                        <strong>Minta Revisi Berkas</strong>
                        <button type="button" class="ppb-sc-btn ppb-sc-btn-ghost ppb-sc-btn-sm" id="ppb-spd-revisi-close">&times;</button>
                    </div>
                    <form method="post" action="" class="ppb-spd-modal-body ppb-sc-stack">
                        <?php echo $row_nonce_field; ?>
                        <input type="hidden" name="ppb_sipadu_action" value="request_revision">
                        <input type="hidden" name="entry_id" id="ppb-spd-rev-id" value="">
                        <p style="margin:0;font-size:13px;">Catatan ini akan dikirim ke <strong id="ppb-spd-rev-name"></strong> dan status berubah menjadi <strong>Revisi</strong>.</p>
                        <textarea name="catatan_admin" rows="4" class="ppb-sc-textarea" required placeholder="Jelaskan berkas atau isian yang perlu diperbaiki..."></textarea>
                        <div style="display:flex; justify-content:flex-end; gap:8px;">
                            <button type="button" class="ppb-sc-btn ppb-sc-btn-ghost" id="ppb-spd-revisi-cancel">Batal</button>
                            <button type="submit" class="ppb-sc-btn ppb-sc-btn-primary" style="background:#b91c1c;">Kirim Permintaan Revisi</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Hidden single-row action form template -->
            <form method="post" action="" id="ppb-spd-single-action-form" style="display:none;">
                <?php echo $row_nonce_field; ?>
                <input type="hidden" name="ppb_sipadu_action" id="ppb-spd-sa-action" value="">
                <input type="hidden" name="entry_id" id="ppb-spd-sa-id" value="">
            </form>

            <script>
            (function(){
                function esc(s){ var d=document.createElement('div'); d.textContent=s==null?'':String(s); return d.innerHTML; }
                function safeUrl(u){ return /^https?:\/\//i.test(String(u||'')) ? String(u) : '#'; }

                // Bulk checkbox
                var checkAll = document.getElementById('ppb-spd-check-all');
                var bulkBar  = document.getElementById('ppb-spd-bulk-bar');
                var bulkCnt  = document.getElementById('ppb-spd-bulk-count');
                function updateBulk(){
                    var checks = document.querySelectorAll('.ppb-spd-row-check:checked');
                    if (bulkBar) bulkBar.style.display = checks.length > 0 ? 'flex' : 'none';
                    if (bulkCnt) bulkCnt.textContent = checks.length;
                }
                if (checkAll) {
                    checkAll.addEventListener('change', function(){
                        document.querySelectorAll('.ppb-spd-row-check').forEach(function(cb){ cb.checked = checkAll.checked; });
                        updateBulk();
                    });
                }
                document.querySelectorAll('.ppb-spd-row-check').forEach(function(cb){ cb.addEventListener('change', updateBulk); });

                // Detail modal
                var dModal = document.getElementById('ppb-spd-detail-modal');
                var dBody  = document.getElementById('ppb-spd-detail-body');
                var dTitle = document.getElementById('ppb-spd-m-title');
                var dSub   = document.getElementById('ppb-spd-m-sub');
                var saForm = document.getElementById('ppb-spd-single-action-form');
                var saAct  = document.getElementById('ppb-spd-sa-action');
                var saId   = document.getElementById('ppb-spd-sa-id');

                var fileLabels = {
                    draf_proposal: 'Draf Proposal',
                    lembar_pengesahan: 'Lembar Pengesahan',
                    sk_turnitin: 'SK Turnitin',
                    draf_skripsi: 'Draf Skripsi',
                    file_artikel: 'File Artikel',
                    kartu_bimbingan: 'Kartu Bimbingan',
                    bukti_turnitin: 'Bukti Turnitin'
                };

                function submitRowAction(action, id){
                    saAct.value = action;
                    saId.value = id;
                    saForm.submit();
                }

                document.querySelectorAll('.ppb-spd-open-detail').forEach(function(btn){
                    btn.addEventListener('click', function(){
                        var e = JSON.parse(btn.getAttribute('data-entry') || '{}');
                        dTitle.textContent = e.nama + ' (' + e.nim + ')';
                        dSub.textContent = (e.jenis === 'proposal' ? 'Ujian Proposal' : 'Ujian Hasil') + ' • ' + e.tracking_code + ' • Angkatan ' + e.angkatan;

                        var audList = (Array.isArray(e.audiensi_labels) && e.audiensi_labels.length) ? e.audiensi_labels : (Array.isArray(e.audiensi) ? e.audiensi : []);
                        var audHtml = '';
                        if (audList.length) {
                            audHtml = '<ol class="ppb-spd-aud-list">' + audList.map(function(a){ return '<li>' + esc(a) + '</li>'; }).join('') + '</ol>';
                        } else {
                            audHtml = '<span style="color:#71717a;font-size:12px;">-</span>';
                        }

                        var filesHtml = '';
                        var b = e.berkas || {};
                        Object.keys(fileLabels).forEach(function(k){
                            if (b[k] && b[k].url) {
                                filesHtml += '<a class="ppb-spd-file-chip" href="' + esc(safeUrl(b[k].url)) + '" target="_blank" rel="noopener">📄 ' + esc(fileLabels[k]) + ' ↗</a>';
                            }
                        });
                        if (Array.isArray(b.hki_links) && b.hki_links.length) {
                            b.hki_links.forEach(function(it, idx){
                                filesHtml += '<a class="ppb-spd-file-chip" href="' + esc(safeUrl(it.url)) + '" target="_blank" rel="noopener">🏅 HKI #' + (idx+1) + ' ↗</a>';
                            });
                        }
                        if (Array.isArray(b.sertifikat_links) && b.sertifikat_links.length) {
                            b.sertifikat_links.forEach(function(it, idx){
                                filesHtml += '<a class="ppb-spd-file-chip" href="' + esc(safeUrl(it.url)) + '" target="_blank" rel="noopener">📜 Sertifikat #' + (idx+1) + ' ↗</a>';
                            });
                        }

                        var fotoHtml = '';
                        if (e.pas_foto_link) {
                            var fotoHref = safeUrl(e.pas_foto_link);
                            var fid = e.pas_foto_file_id || '';
                            if (!fid) {
                                var fm = String(e.pas_foto_link).match(/\/d\/([a-zA-Z0-9_-]{12,})/) || String(e.pas_foto_link).match(/[?&]id=([a-zA-Z0-9_-]{12,})/);
                                if (fm && fm[1]) fid = fm[1];
                            }
                            var fotoSrc = fid ? ('https://drive.google.com/thumbnail?id=' + encodeURIComponent(fid) + '&sz=w400') : fotoHref;
                            var fotoAlt = fid ? ('https://lh3.googleusercontent.com/d/' + encodeURIComponent(fid) + '=w400') : '';
                            fotoHtml = '<a href="' + esc(fotoHref) + '" target="_blank" rel="noopener" title="Buka Pas Foto ukuran penuh" style="display:flex;flex-direction:column;align-items:center;gap:4px;text-decoration:none;flex-shrink:0;">' +
                                '<img src="' + esc(fotoSrc) + '" data-alt-src="' + esc(fotoAlt) + '" referrerpolicy="no-referrer" alt="Pas Foto" style="width:78px;height:104px;object-fit:cover;border-radius:8px;border:1px solid #e4e4e7;background:#f4f4f5;" ' +
                                'onerror="if(!this.dataset.triedAlt&&this.dataset.altSrc){this.dataset.triedAlt=\'1\';this.src=this.dataset.altSrc;}else{this.style.display=\'none\';var fb=this.nextElementSibling;if(fb)fb.style.display=\'flex\';}">' +
                                '<span style="display:none;width:78px;height:104px;border-radius:8px;border:1px dashed #d4d4d8;background:#f4f4f5;color:#52525b;font-size:11px;align-items:center;justify-content:center;text-align:center;padding:6px;">Foto butuh akses Drive</span>' +
                                '<span style="font-size:11px;color:#0D3B22;font-weight:600;">Buka Foto ↗</span>' +
                                '</a>';
                        }

                        var nameCompareHtml = '';
                        if (e.nama_db) {
                            var nmStyle = e.nama_diff
                                ? 'background:#fffbeb;border:1px solid #fde68a;color:#92400e;'
                                : 'background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;';
                            var nmBadge = e.nama_exact_same
                                ? '✅ Sama persis'
                                : (e.nama_diff ? '⚠️ Berbeda ejaan — mohon cocokkan' : 'ℹ️ Variasi ejaan / gelar');
                            nameCompareHtml = '<div style="' + nmStyle + 'border-radius:8px;padding:8px 12px;margin-bottom:10px;font-size:12.5px;">' +
                                '<div style="font-weight:600;margin-bottom:3px;">' + nmBadge + '</div>' +
                                '<div><strong>Nama di Database:</strong> ' + esc(e.nama_db) + '</div>' +
                                '<div><strong>Nama yang Dimasukkan:</strong> ' + esc(e.nama_input || e.nama) + '</div>' +
                                '</div>';
                        } else {
                            nameCompareHtml = '<div style="background:#f4f4f5;border:1px solid #e4e4e7;color:#52525b;border-radius:8px;padding:8px 12px;margin-bottom:10px;font-size:12.5px;">' +
                                '<div><strong>Nama di Database:</strong> <em>Tidak ditemukan di Master Mahasiswa</em></div>' +
                                '<div><strong>Nama yang Dimasukkan:</strong> ' + esc(e.nama_input || e.nama) + '</div>' +
                                '</div>';
                        }

                        var html = '<div style="display:flex;gap:16px;align-items:flex-start;margin-bottom:16px;">' + fotoHtml +
                            '<div style="flex:1;font-size:13px;">' +
                            nameCompareHtml +
                            '<div><strong>Prodi:</strong> ' + esc(e.prodi) + '</div>' +
                            '<div><strong>Email:</strong> ' + esc(e.email) + ' &bull; <strong>No. HP:</strong> ' + esc(e.no_hp) + '</div>' +
                            '<div><strong>Alamat:</strong> ' + esc(e.alamat) + '</div>' +
                            '<div><strong>Wali:</strong> ' + esc(e.nama_wali) + ' (' + esc(e.hubungan_wali) + ') &bull; ' + esc(e.kontak_wali) + '</div>' +
                            '</div></div>' +
                            '<div class="ppb-spd-detail-grid" style="background:#fafafa;padding:12px;border-radius:8px;border:1px solid #e4e4e7;margin-bottom:14px;font-size:13px;">' +
                            '<div style="grid-column:1/-1;"><strong>Judul:</strong> ' + esc(e.judul) + '</div>' +
                            '<div><strong>Pembimbing 1:</strong> ' + esc(e.pembimbing_1) + '</div>' +
                            '<div><strong>Pembimbing 2:</strong> ' + esc(e.pembimbing_2) + '</div>' +
                            (e.jenis === 'proposal' ? '<div><strong>Moderator:</strong> ' + esc(e.moderator) + '</div>' : '') +
                            '<div><strong>Notulen:</strong> ' + esc(e.notulen_label || e.notulen) + '</div>' +
                            '<div><strong>Penanggap Utama 1 / Penguji 1:</strong> ' + esc(e.penanggap_1) + '</div>' +
                            '<div><strong>Penanggap Utama 2 / Penguji 2:</strong> ' + esc(e.penanggap_2) + '</div>' +
                            (e.jenis === 'hasil' ? '<div style="grid-column:1/-1;"><strong>Artikel:</strong> ' + esc(e.judul_artikel) + ' &mdash; <a href="' + esc(safeUrl(e.link_artikel)) + '" target="_blank" rel="noopener">Buka Link ↗</a>' + (e.validator_artikel ? '<br><strong>Validator Artikel:</strong> ' + esc(e.validator_artikel) : '') + '</div>' : '') +
                            '<div style="grid-column:1/-1;"><strong>Daftar Audiensi (' + audList.length + ' Orang):</strong>' + audHtml + '</div>' +
                            '</div>' +
                            '<div style="margin-bottom:16px;"><div style="font-weight:600;font-size:13px;margin-bottom:6px;">Berkas Google Drive</div>' + (filesHtml || '<span style="color:#71717a;font-size:12px;">-</span>') + '</div>';

                        if (e.catatan_admin) {
                            html += '<div class="ppb-sc-alert is-warning" style="margin-bottom:14px;"><strong>Catatan Admin:</strong> ' + esc(e.catatan_admin) + '</div>';
                        }

                        html += '<div style="display:flex;flex-wrap:wrap;gap:8px;justify-content:flex-end;border-top:1px solid #e4e4e7;padding-top:14px;">' +
                            '<a href="' + esc(safeUrl(e.bukti_url)) + '" target="_blank" rel="noopener" class="ppb-sc-btn ppb-sc-btn-outline">Cetak Surat Bukti ↗</a>' +
                            <?php if (current_user_can('manage_options') || current_user_can('edit_posts')) : ?>
                            '<button type="button" class="ppb-sc-btn ppb-sc-btn-outline" id="ppb-spd-btn-jadwal">' + (e.jadwal_post_id ? 'Perbarui Draft Jadwal' : 'Publikasikan ke Jadwal') + '</button>' +
                            <?php endif; ?>
                            (e.is_locked
                                ? '<button type="button" class="ppb-sc-btn ppb-sc-btn-outline" id="ppb-spd-btn-unlock">Buka Kunci</button>'
                                : '<button type="button" class="ppb-sc-btn ppb-sc-btn-primary" id="ppb-spd-btn-approve">✅ Terima &amp; Kunci</button>') +
                            '</div>';

                        dBody.innerHTML = html;
                        var bApprove = document.getElementById('ppb-spd-btn-approve');
                        if (bApprove) bApprove.addEventListener('click', function(){ submitRowAction('approve_lock', e.id); });
                        var bUnlock = document.getElementById('ppb-spd-btn-unlock');
                        if (bUnlock) bUnlock.addEventListener('click', function(){ if (confirm('Buka kunci agar mahasiswa dapat mengedit lagi?')) submitRowAction('unlock', e.id); });
                        var bJadwal = document.getElementById('ppb-spd-btn-jadwal');
                        if (bJadwal) bJadwal.addEventListener('click', function(){ submitRowAction('publish_jadwal', e.id); });

                        dModal.classList.add('is-open');
                    });
                });
                document.getElementById('ppb-spd-detail-close').addEventListener('click', function(){ dModal.classList.remove('is-open'); });
                dModal.addEventListener('click', function(ev){ if (ev.target === dModal) dModal.classList.remove('is-open'); });

                // Revisi modal
                var rModal = document.getElementById('ppb-spd-revisi-modal');
                document.querySelectorAll('.ppb-spd-open-revisi').forEach(function(btn){
                    btn.addEventListener('click', function(){
                        document.getElementById('ppb-spd-rev-id').value = btn.getAttribute('data-id');
                        document.getElementById('ppb-spd-rev-name').textContent = btn.getAttribute('data-name');
                        rModal.classList.add('is-open');
                    });
                });
                ['ppb-spd-revisi-close','ppb-spd-revisi-cancel'].forEach(function(id){
                    document.getElementById(id).addEventListener('click', function(){ rModal.classList.remove('is-open'); });
                });
                rModal.addEventListener('click', function(ev){ if (ev.target === rModal) rModal.classList.remove('is-open'); });
            })();
            </script>
        <?php endif; ?>
    </div>
    <?php
}
}

/* ========================================================================== */
/* 6. FRONTEND SHORTCODE: [ppb_sipadu_portal]                                 */
/* ========================================================================== */

if (!function_exists('ppb_render_sipadu_portal_shortcode')) {
function ppb_render_sipadu_portal_shortcode($atts = []) {
    ppb_sipadu_maybe_install_table();

    if (!defined('DONOTCACHEPAGE')) {
        define('DONOTCACHEPAGE', true);
    }

    $atts          = shortcode_atts(['hero' => '1'], $atts, 'ppb_sipadu_portal');
    $show_hero     = !in_array(strtolower(trim((string) $atts['hero'])), ['0', 'false', 'no'], true);

    $settings      = ppb_sipadu_get_settings();
    $has_bridge    = ppb_sipadu_has_bridge($settings);
    $dosen_list    = ppb_sipadu_get_dosen_options();
    $prodi_options = ppb_sipadu_get_prodi_options();
    $ajax_url      = admin_url('admin-ajax.php');
    $nonce         = wp_create_nonce('ppb_sipadu_public_nonce');
    $max_mb        = (int) $settings['gdrive_max_mb'];
    $allow_fb      = !empty($settings['gdrive_fallback_link']);
    $require_otp   = !empty($settings['require_otp']);
    $label_s3      = !empty($settings['label_s3_promotor']);

    ob_start();
    ?>
    <div id="ppb-sipadu-app" class="ppb-spd-root<?php echo $show_hero ? '' : ' is-embedded'; ?>">
        <style>
            .ppb-spd-root {
                --spd-green: var(--forest, #0D3B22);
                --spd-green-h: var(--forest-mid, #185333);
                --spd-gold: var(--gold, #F5B82E);
                --spd-gold-h: var(--gold-hover, #FCD34D);
                --spd-bg: var(--bg-canvas, #FAF8F5);
                --spd-surface: var(--bg-surface, #FFFFFF);
                --spd-subtle: var(--bg-subtle, #F3F0EA);
                --spd-sage: var(--bg-sage, #E8F0EA);
                --spd-sage-soft: var(--bg-sage-soft, #F2F6F3);
                --spd-border: var(--border, #E6E2DA);
                --spd-border-sage: var(--border-sage, #D4E3D8);
                --spd-ink: var(--ink, #111827);
                --spd-ink-2: var(--ink-2, #374151);
                --spd-muted: var(--ink-muted, #6B7280);
                --spd-r-sm: var(--r-sm, 6px);
                --spd-r-md: var(--r-md, 10px);
                --spd-r-lg: var(--r-lg, 14px);
                --spd-shadow-xs: var(--shadow-xs, 0 1px 2px rgba(17, 24, 39, 0.04));
                --spd-shadow-sm: var(--shadow-sm, 0 4px 16px -4px rgba(13, 59, 34, 0.08));
                --spd-font-sans: var(--font-sans, 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif);
                --spd-font-display: var(--font-display, 'Fraunces', Georgia, 'Times New Roman', serif);
                --spd-font-mono: var(--font-mono, 'IBM Plex Mono', ui-monospace, SFMono-Regular, Menlo, monospace);
                font-family: var(--spd-font-sans);
                color: var(--spd-ink);
                max-width: var(--max-w, 1160px);
                margin: 0 auto;
                line-height: 1.6;
            }
            .ppb-spd-root.is-embedded { max-width: 100%; margin: 0; }
            .ppb-spd-root * { box-sizing: border-box; }
            .ppb-spd-hero {
                background: radial-gradient(ellipse at 88% 15%, rgba(245, 184, 46, 0.14), transparent 52%), var(--spd-green);
                color: #fff;
                border-radius: var(--spd-r-lg);
                border-bottom: 3px solid var(--spd-gold);
                padding: clamp(24px, 3.5vw, 36px) clamp(22px, 3.5vw, 34px);
                margin-bottom: 24px;
                position: relative;
                overflow: hidden;
            }
            .ppb-spd-kicker {
                display: inline-block;
                font-family: var(--spd-font-mono);
                font-size: 11px;
                font-weight: 600;
                letter-spacing: 0.07em;
                text-transform: uppercase;
                color: var(--spd-gold);
                margin-bottom: 8px;
            }
            .ppb-spd-hero h2 {
                margin: 0 0 8px;
                font-family: var(--spd-font-display);
                font-weight: 500;
                letter-spacing: -0.02em;
                font-size: clamp(24px, 3.2vw, 34px);
                color: #fff;
                line-height: 1.2;
            }
            .ppb-spd-hero p { margin: 0; font-size: 14.5px; color: rgba(255, 255, 255, 0.84); max-width: 66ch; }
            .ppb-spd-nav {
                display: inline-flex;
                gap: 6px;
                flex-wrap: wrap;
                padding: 5px;
                background: var(--spd-subtle);
                border: 1px solid var(--spd-border);
                border-radius: var(--spd-r-md);
                margin-bottom: 22px;
            }
            .ppb-spd-tab {
                padding: 9px 18px;
                border-radius: calc(var(--spd-r-md) - 3px);
                border: 1px solid transparent;
                background: transparent;
                color: var(--spd-ink-2);
                font-family: var(--spd-font-sans);
                font-weight: 600;
                font-size: 13px;
                cursor: pointer;
                transition: background-color 0.16s ease, color 0.16s ease, border-color 0.16s ease, box-shadow 0.16s ease;
            }
            .ppb-spd-tab:hover { color: var(--spd-green); background: rgba(255, 255, 255, 0.65); }
            .ppb-spd-tab.is-active {
                background: var(--spd-green);
                color: var(--spd-gold);
                border-color: var(--spd-green);
                box-shadow: var(--spd-shadow-xs);
            }
            .ppb-spd-cards { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 20px; }
            @media (max-width: 860px) { .ppb-spd-cards { grid-template-columns: 1fr; } }
            .ppb-spd-card {
                background: var(--spd-surface);
                border: 1px solid var(--spd-border);
                border-radius: var(--spd-r-lg);
                padding: 26px;
                display: flex;
                flex-direction: column;
                justify-content: space-between;
                box-shadow: var(--spd-shadow-xs);
                transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
            }
            .ppb-spd-card:not(.is-locked):hover {
                transform: translateY(-2px);
                box-shadow: var(--spd-shadow-sm);
                border-color: var(--spd-border-sage);
            }
            .ppb-spd-card.is-locked { background: var(--spd-subtle); border-style: dashed; opacity: 0.85; }
            .ppb-spd-card-ico {
                width: 46px;
                height: 46px;
                border-radius: var(--spd-r-md);
                background: var(--spd-sage);
                border: 1px solid var(--spd-border-sage);
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 20px;
                margin-bottom: 16px;
            }
            .ppb-spd-card.is-locked .ppb-spd-card-ico { background: #E5E2DC; border-color: #D5D0C6; }
            .ppb-spd-card h3 {
                margin: 0 0 8px;
                font-family: var(--spd-font-display);
                font-size: 20px;
                font-weight: 500;
                letter-spacing: -0.015em;
                color: var(--spd-ink);
                line-height: 1.25;
            }
            .ppb-spd-card p { margin: 0 0 20px; font-size: 13.5px; color: var(--spd-muted); line-height: 1.6; }
            .ppb-spd-btn {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 8px;
                width: 100%;
                padding: 11px 18px;
                border-radius: var(--spd-r-md);
                border: 1px solid transparent;
                background: var(--spd-green);
                color: #fff;
                font-family: var(--spd-font-sans);
                font-weight: 600;
                font-size: 13.5px;
                cursor: pointer;
                text-decoration: none;
                transition: background-color 0.16s ease, border-color 0.16s ease, color 0.16s ease;
            }
            .ppb-spd-btn:hover { background: var(--spd-green-h); color: #fff; }
            .ppb-spd-btn:disabled { opacity: 0.55; cursor: not-allowed; }
            .ppb-spd-btn-outline { background: var(--spd-surface); color: var(--spd-green); border-color: var(--spd-border-sage); }
            .ppb-spd-btn-outline:hover { background: var(--spd-sage-soft); border-color: var(--spd-green); color: var(--spd-green); }
            .ppb-spd-btn-gold { background: var(--spd-gold); color: var(--spd-ink); }
            .ppb-spd-btn-gold:hover { background: var(--spd-gold-h); color: var(--spd-ink); }
            .ppb-spd-panel {
                background: var(--spd-surface);
                border: 1px solid var(--spd-border);
                border-radius: var(--spd-r-lg);
                padding: clamp(20px, 3vw, 30px);
                box-shadow: var(--spd-shadow-xs);
            }
            .ppb-spd-panel h2 {
                font-family: var(--spd-font-display);
                font-weight: 500;
                letter-spacing: -0.015em;
                color: var(--spd-ink);
            }
            .ppb-spd-sec { border-top: 1px solid var(--spd-border); padding-top: 22px; margin-top: 22px; }
            .ppb-spd-sec h3 {
                margin: 0 0 14px;
                font-family: var(--spd-font-display);
                font-size: 17px;
                font-weight: 500;
                color: var(--spd-green);
                letter-spacing: -0.01em;
            }
            .ppb-spd-grid2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
            .ppb-spd-grid4 { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
            @media (max-width: 780px) { .ppb-spd-grid2, .ppb-spd-grid4 { grid-template-columns: 1fr; } }
            .ppb-spd-field { display: flex; flex-direction: column; gap: 6px; }
            .ppb-spd-field label { font-size: 12.5px; font-weight: 600; color: var(--spd-ink-2); }
            .ppb-spd-req { color: #b91c1c; }
            .ppb-spd-input, .ppb-spd-select, .ppb-spd-textarea {
                width: 100%;
                padding: 10px 12px;
                border: 1px solid var(--spd-border);
                border-radius: var(--spd-r-sm);
                background: var(--spd-bg);
                font-size: 13.5px;
                color: var(--spd-ink);
                font-family: var(--spd-font-sans);
                transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
            }
            .ppb-spd-input:focus, .ppb-spd-select:focus, .ppb-spd-textarea:focus {
                outline: none;
                border-color: var(--spd-green);
                background: var(--spd-surface);
                box-shadow: 0 0 0 3px rgba(13, 59, 34, 0.10);
            }
            .ppb-spd-input:disabled, .ppb-spd-select:disabled, .ppb-spd-textarea:disabled { opacity: 0.65; cursor: not-allowed; }
            .ppb-spd-upload {
                border: 1.5px dashed var(--spd-border-sage);
                border-radius: var(--spd-r-md);
                padding: 14px;
                background: var(--spd-sage-soft);
            }
            .ppb-spd-upload-head { display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 6px; }
            .ppb-spd-upload-status { font-size: 12px; color: var(--spd-green); margin-top: 6px; word-break: break-word; }
            .ppb-spd-alert {
                padding: 12px 16px;
                border-radius: var(--spd-r-md);
                font-size: 13.5px;
                margin-bottom: 16px;
                border: 1px solid transparent;
            }
            .ppb-spd-alert.err { background: #fef2f2; border-color: #fecaca; color: #991b1b; }
            .ppb-spd-alert.ok  { background: var(--spd-sage-soft); border-color: var(--spd-border-sage); color: var(--spd-green); }
            .ppb-spd-alert.info{ background: var(--spd-subtle); border-color: var(--spd-border); border-left: 3px solid var(--spd-gold); color: var(--spd-ink-2); }
            .ppb-spd-badge-lock {
                display: inline-block;
                background: #E5E2DC;
                color: var(--spd-ink-2);
                font-family: var(--spd-font-mono);
                font-size: 10.5px;
                font-weight: 600;
                letter-spacing: 0.04em;
                text-transform: uppercase;
                padding: 3px 9px;
                border-radius: 9999px;
                float: right;
            }
            .ppb-spd-multi-item {
                display: flex;
                justify-content: space-between;
                align-items: center;
                gap: 8px;
                padding: 8px 11px;
                background: var(--spd-surface);
                border: 1px solid var(--spd-border);
                border-radius: var(--spd-r-sm);
                font-size: 12px;
                margin-top: 6px;
            }
            .ppb-spd-hide { display: none !important; }
            #ppb-spd-track-code, #spd-nim, #spd-angkatan, #spd-otp-code, #spd-notulen, .spd-aud-input { font-family: var(--spd-font-mono); }

            /* Searchable Combobox Dropdown */
            .ppb-spd-ss { position: relative; width: 100%; }
            .ppb-spd-ss-native { position: absolute !important; width: 1px !important; height: 1px !important; opacity: 0 !important; pointer-events: none !important; overflow: hidden !important; }
            .ppb-spd-ss-trigger {
                width: 100%;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
                padding: 10px 12px;
                border: 1px solid var(--spd-border);
                border-radius: var(--spd-r-sm);
                background: var(--spd-bg);
                font-size: 13.5px;
                color: var(--spd-ink);
                font-family: var(--spd-font-sans);
                text-align: left;
                cursor: pointer;
                transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
                min-height: 41px;
            }
            .ppb-spd-ss-trigger:hover:not(:disabled) { border-color: var(--spd-border-sage); background: var(--spd-surface); }
            .ppb-spd-ss.is-open .ppb-spd-ss-trigger,
            .ppb-spd-ss-trigger:focus { outline: none; border-color: var(--spd-green); background: var(--spd-surface); box-shadow: 0 0 0 3px rgba(13, 59, 34, 0.10); }
            .ppb-spd-ss-trigger:disabled { opacity: 0.65; cursor: not-allowed; }
            .ppb-spd-ss-val { flex: 1; min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
            .ppb-spd-ss-val.is-placeholder { color: var(--spd-muted); }
            .ppb-spd-ss-actions { display: inline-flex; align-items: center; gap: 4px; flex-shrink: 0; color: var(--spd-muted); }
            .ppb-spd-ss-clear { border: 0; background: transparent; color: var(--spd-muted); cursor: pointer; font-size: 15px; line-height: 1; padding: 0 4px; border-radius: 4px; }
            .ppb-spd-ss-clear:hover { background: var(--spd-subtle); color: var(--spd-ink); }
            .ppb-spd-ss-pop {
                position: absolute;
                top: calc(100% + 4px);
                left: 0;
                right: 0;
                z-index: 60;
                background: var(--spd-surface);
                border: 1px solid var(--spd-border-sage);
                border-radius: var(--spd-r-md);
                box-shadow: 0 12px 28px -6px rgba(13, 59, 34, 0.16);
                display: none;
                overflow: hidden;
            }
            .ppb-spd-ss.is-open .ppb-spd-ss-pop { display: block; }
            .ppb-spd-ss-search-wrap { padding: 8px; border-bottom: 1px solid var(--spd-border); background: var(--spd-bg); }
            .ppb-spd-ss-search {
                width: 100%;
                padding: 8px 10px;
                border: 1px solid var(--spd-border);
                border-radius: var(--spd-r-sm);
                background: var(--spd-surface);
                font-size: 13px;
                font-family: var(--spd-font-sans);
                color: var(--spd-ink);
            }
            .ppb-spd-ss-search:focus { outline: none; border-color: var(--spd-green); }
            .ppb-spd-ss-list { max-height: 230px; overflow-y: auto; padding: 4px; margin: 0; list-style: none; }
            .ppb-spd-ss-opt {
                padding: 8px 10px;
                border-radius: calc(var(--spd-r-sm) - 1px);
                cursor: pointer;
                font-size: 13px;
                color: var(--spd-ink);
                display: flex;
                flex-direction: column;
                gap: 2px;
            }
            .ppb-spd-ss-opt small { font-family: var(--spd-font-mono); font-size: 11px; color: var(--spd-muted); }
            .ppb-spd-ss-opt:hover, .ppb-spd-ss-opt.is-hi { background: var(--spd-sage-soft); color: var(--spd-green); }
            .ppb-spd-ss-opt.is-selected { background: var(--spd-sage); font-weight: 600; color: var(--spd-green); }
            .ppb-spd-ss-empty { padding: 12px; text-align: center; font-size: 12.5px; color: var(--spd-muted); }

            /* NIM Participation Hint */
            .ppb-spd-nim-hint { font-size: 11.5px; margin-top: 3px; line-height: 1.4; min-height: 15px; color: var(--spd-muted); }
            .ppb-spd-nim-hint.is-ok { color: var(--spd-green); }
            .ppb-spd-nim-hint.is-warn { color: #b45309; }
            .ppb-spd-nim-hint.is-err { color: #b91c1c; }
            .ppb-spd-aud-item { display: flex; align-items: flex-start; gap: 8px; }
            .ppb-spd-aud-num { font-family: var(--spd-font-mono); font-size: 12px; font-weight: 600; color: var(--spd-muted); width: 24px; padding-top: 11px; flex-shrink: 0; }
            .ppb-spd-aud-col { flex: 1; min-width: 0; }
        </style>

        <?php if ($show_hero) : ?>
        <div class="ppb-spd-hero">
            <span class="ppb-spd-kicker">Sistem Pendataan Terpadu &bull; Prodi BK FIP UNM</span>
            <h2>SI-PADU-BK</h2>
            <p>Lengkapi persyaratan akademik pendaftaran <strong>Ujian Proposal</strong> dan <strong>Ujian Hasil</strong>. Berkas diunggah ke Google Drive jurusan secara otomatis tanpa membebani server website.</p>
        </div>
        <?php endif; ?>

        <div class="ppb-spd-nav" role="tablist" aria-label="Menu SI-PADU-BK">
            <button type="button" class="ppb-spd-tab is-active" data-view="home">🏠 Menu Utama</button>
            <button type="button" class="ppb-spd-tab" data-view="track">🔎 Lacak, Edit &amp; Revisi</button>
        </div>

        <div id="ppb-spd-msg"></div>

        <!-- VIEW 1: HOME (3 KARTU PERSIS SipaduClient.tsx) -->
        <div id="ppb-spd-view-home">
            <div class="ppb-spd-cards">
                <div class="ppb-spd-card">
                    <div>
                        <div class="ppb-spd-card-ico">📄</div>
                        <h3>Daftar Ujian Proposal</h3>
                        <p>Upload berkas persyaratan Ujian Proposal: Draf Proposal, Lembar Pengesahan, SK Turnitin, Moderator, Notulen, 2 Penanggap &amp; 6 Audiensi.</p>
                    </div>
                    <button type="button" class="ppb-spd-btn" data-start-jenis="proposal">Mulai Pendaftaran &rarr;</button>
                </div>

                <div class="ppb-spd-card is-locked">
                    <div>
                        <span class="ppb-spd-badge-lock">🔒 Terkunci</span>
                        <div class="ppb-spd-card-ico">👥</div>
                        <h3>Daftar Seminar</h3>
                        <p>Pendaftaran seminar hasil penelitian. (Belum tersedia)</p>
                    </div>
                    <button type="button" class="ppb-spd-btn ppb-spd-btn-outline" disabled>Belum Tersedia</button>
                </div>

                <div class="ppb-spd-card">
                    <div>
                        <div class="ppb-spd-card-ico">🎓</div>
                        <h3>Daftar Ujian Hasil</h3>
                        <p>Upload berkas persyaratan Ujian Hasil: Draf Skripsi, Artikel Publikasi, Kartu Bimbingan, Bukti Turnitin, 10 Audiensi, HKI &amp; Sertifikat (opsional).</p>
                    </div>
                    <button type="button" class="ppb-spd-btn" data-start-jenis="hasil">Mulai Pendaftaran &rarr;</button>
                </div>
            </div>
            <?php if (!$has_bridge && $allow_fb) : ?>
                <div class="ppb-spd-alert info" style="margin-top:16px;">
                    <strong>Info Unggah Berkas:</strong> Upload langsung ke Google Drive belum diaktifkan admin. Anda tetap dapat mendaftar dengan menempelkan <strong>tautan Google Drive</strong> (akses <em>Anyone with the link can view</em>) pada setiap kolom berkas.
                </div>
            <?php endif; ?>
        </div>

        <!-- VIEW 2: LACAK / REVISI / EDIT -->
        <div id="ppb-spd-view-track" class="ppb-spd-hide">
            <div class="ppb-spd-panel">
                <h3 style="margin:0 0 6px;color:var(--spd-green);">Lacak Status, Perbaiki Revisi, atau Cetak Bukti</h3>
                <p style="margin:0 0 16px;font-size:13px;color:#6b7280;">Masukkan <strong>Kode Tracking</strong> dan <strong>NIM</strong> untuk cek status. Untuk membuka data lengkap / memperbaiki revisi, sertakan <strong>Token Edit</strong> (dari email) atau verifikasi OTP email.</p>
                <div class="ppb-spd-grid2">
                    <div class="ppb-spd-field">
                        <label>Kode Tracking <span class="ppb-spd-req">*</span></label>
                        <input type="text" id="ppb-spd-track-code" class="ppb-spd-input" placeholder="SPR-2026-XXXXXXXXXX atau SHS-2026-XXXXXXXXXX">
                    </div>
                    <div class="ppb-spd-field">
                        <label>NIM <span class="ppb-spd-req">*</span></label>
                        <input type="text" id="ppb-spd-track-nim" class="ppb-spd-input" placeholder="Masukkan NIM Anda">
                    </div>
                </div>
                <div class="ppb-spd-field" style="margin-top:12px;">
                    <label>Token Edit (Rahasia &mdash; opsional untuk buka edit / berkas)</label>
                    <input type="password" id="ppb-spd-track-token" class="ppb-spd-input" autocomplete="off" placeholder="Tempel Token Edit dari email bukti pendaftaran">
                </div>
                <div style="margin-top:14px;display:flex;gap:10px;flex-wrap:wrap;">
                    <button type="button" class="ppb-spd-btn" id="ppb-spd-track-btn" style="width:auto;padding:11px 22px;">🔎 Cari Data Pendaftaran</button>
                </div>
                <div id="ppb-spd-track-result" style="margin-top:18px;"></div>
            </div>
        </div>

        <!-- VIEW 3: FORMULIR PENDAFTARAN (PROPOSAL / HASIL) -->
        <div id="ppb-spd-view-form" class="ppb-spd-hide">
            <div style="margin-bottom:12px;">
                <button type="button" class="ppb-spd-btn ppb-spd-btn-outline" id="ppb-spd-back-home" style="width:auto;padding:8px 14px;">&larr; Kembali</button>
            </div>
            <div class="ppb-spd-panel">
                <div id="ppb-spd-form-banner"></div>
                <h2 id="ppb-spd-form-title" style="margin:0 0 4px;font-size:22px;color:#111827;">Pendaftaran Ujian</h2>
                <p id="ppb-spd-form-sub" style="margin:0 0 18px;font-size:13px;color:#6b7280;">Lengkapi biodata, data wali, peserta ujian, serta berkas PDF (maks. <?php echo $max_mb; ?> MB per file).</p>

                <form id="ppb-spd-form">
                    <input type="hidden" id="spd-jenis" value="proposal">
                    <input type="hidden" id="spd-tracking-code" value="">

                    <!-- 1. BIODATA & DATA WALI -->
                    <div class="ppb-spd-sec" style="border-top:0;padding-top:0;margin-top:0;">
                        <h3>1. Biodata Mahasiswa &amp; Data Wali (Wajib)</h3>
                        <div class="ppb-spd-grid2">
                            <div class="ppb-spd-field">
                                <label>NIM <span class="ppb-spd-req">*</span></label>
                                <input type="text" id="spd-nim" class="ppb-spd-input" required placeholder="Contoh: 210404501001">
                            </div>
                            <div class="ppb-spd-field">
                                <label>Nama Lengkap (sesuai SIAKAD) <span class="ppb-spd-req">*</span></label>
                                <input type="text" id="spd-nama" class="ppb-spd-input" required placeholder="Nama lengkap mahasiswa">
                            </div>
                            <div class="ppb-spd-field">
                                <label>Email Aktif <span class="ppb-spd-req">*</span></label>
                                <input type="email" id="spd-email" class="ppb-spd-input" required placeholder="nama@student.unm.ac.id atau gmail">
                            </div>
                            <div class="ppb-spd-field">
                                <label>Angkatan <span class="ppb-spd-req">*</span></label>
                                <input type="number" id="spd-angkatan" class="ppb-spd-input" required min="2000" max="<?php echo (int) date('Y') + 1; ?>" value="<?php echo (int) date('Y') - 4; ?>">
                            </div>
                            <div class="ppb-spd-field">
                                <label>Program Studi / Jenjang <span class="ppb-spd-req">*</span></label>
                                <select id="spd-jenjang" class="ppb-spd-select" required>
                                    <?php foreach ($prodi_options as $slug => $lbl) : ?>
                                        <option value="<?php echo esc_attr($slug); ?>"><?php echo esc_html($lbl); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="ppb-spd-field">
                                <label>No. HP / WhatsApp <span class="ppb-spd-req">*</span></label>
                                <input type="text" id="spd-no-hp" class="ppb-spd-input" required placeholder="08xxxxxxxxxx">
                            </div>
                        </div>
                        <div class="ppb-spd-field" style="margin-top:12px;">
                            <label>Alamat Lengkap <span class="ppb-spd-req">*</span></label>
                            <textarea id="spd-alamat" class="ppb-spd-textarea" rows="2" required placeholder="Alamat domisili saat ini"></textarea>
                        </div>
                        <div class="ppb-spd-grid2" style="margin-top:12px;">
                            <div class="ppb-spd-field">
                                <label>Nama Wali <span class="ppb-spd-req">*</span></label>
                                <input type="text" id="spd-nama-wali" class="ppb-spd-input" required placeholder="Nama orang tua / wali">
                            </div>
                            <div class="ppb-spd-field">
                                <label>Hubungan Wali <span class="ppb-spd-req">*</span></label>
                                <input type="text" id="spd-hubungan-wali" class="ppb-spd-input" required placeholder="Ayah / Ibu / Wali">
                            </div>
                            <div class="ppb-spd-field">
                                <label>Kontak Wali (No. HP) <span class="ppb-spd-req">*</span></label>
                                <input type="text" id="spd-kontak-wali" class="ppb-spd-input" required placeholder="08xxxxxxxxxx">
                            </div>
                            <div class="ppb-spd-field" id="spd-slot-pas-foto"></div>
                        </div>

                        <?php if ($require_otp) : ?>
                        <div id="spd-otp-wrap" style="margin-top:14px;padding:12px 14px;border:1px solid var(--spd-border-sage,#D4E3D8);background:var(--spd-sage-soft,#F2F6F3);border-radius:var(--spd-r-md,10px);">
                            <div style="font-size:12px;font-weight:600;color:var(--spd-green,#0D3B22);margin-bottom:8px;">Verifikasi OTP Email (Wajib untuk pengajuan baru)</div>
                            <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                                <button type="button" class="ppb-spd-btn ppb-spd-btn-outline" id="spd-send-otp-btn" style="width:auto;padding:8px 14px;">Kirim Kode OTP</button>
                                <input type="text" id="spd-otp-code" class="ppb-spd-input" maxlength="6" placeholder="6 digit OTP" style="max-width:160px;">
                                <span id="spd-otp-status" style="font-size:12px;color:var(--spd-green,#0D3B22);"></span>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- 2. JUDUL, PEMBIMBING & PESERTA UJIAN -->
                    <div class="ppb-spd-sec">
                        <h3 id="spd-sec-ujian-title">2. Data Ujian &amp; Peserta</h3>
                        <div class="ppb-spd-field" style="margin-bottom:12px;">
                            <label><span id="spd-lbl-judul">Judul Proposal</span> <span class="ppb-spd-req">*</span></label>
                            <textarea id="spd-judul" class="ppb-spd-textarea" rows="2" required placeholder="Masukkan judul lengkap"></textarea>
                        </div>
                        <div class="ppb-spd-grid2" style="margin-bottom:12px;">
                            <div class="ppb-spd-field">
                                <label><span id="spd-lbl-p1">Pembimbing 1</span> <span class="ppb-spd-req">*</span></label>
                                <select id="spd-p1" class="ppb-spd-select" data-searchable="1" data-placeholder="Cari &amp; pilih dosen pembimbing 1...">
                                    <option value="">— Pilih Dosen —</option>
                                    <?php foreach ($dosen_list as $ds) : ?>
                                        <option value="<?php echo esc_attr($ds['nama']); ?>" data-nip="<?php echo esc_attr($ds['nip']); ?>" data-unit="<?php echo esc_attr($ds['unit']); ?>"><?php echo esc_html($ds['nama']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="ppb-spd-field">
                                <label><span id="spd-lbl-p2">Pembimbing 2</span> <span class="ppb-spd-req">*</span></label>
                                <select id="spd-p2" class="ppb-spd-select" data-searchable="1" data-placeholder="Cari &amp; pilih dosen pembimbing 2...">
                                    <option value="">— Pilih Dosen —</option>
                                    <?php foreach ($dosen_list as $ds) : ?>
                                        <option value="<?php echo esc_attr($ds['nama']); ?>" data-nip="<?php echo esc_attr($ds['nip']); ?>" data-unit="<?php echo esc_attr($ds['unit']); ?>"><?php echo esc_html($ds['nama']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="ppb-spd-grid2" style="margin-bottom:12px;">
                            <div class="ppb-spd-field">
                                <label>Penanggap Utama 1 / Penguji 1 <span class="ppb-spd-req">*</span></label>
                                <select id="spd-penanggap1" class="ppb-spd-select" data-searchable="1" data-placeholder="Cari &amp; pilih penguji 1...">
                                    <option value="">— Pilih Dosen Penguji —</option>
                                    <?php foreach ($dosen_list as $ds) : ?>
                                        <option value="<?php echo esc_attr($ds['nama']); ?>" data-nip="<?php echo esc_attr($ds['nip']); ?>" data-unit="<?php echo esc_attr($ds['unit']); ?>"><?php echo esc_html($ds['nama']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="ppb-spd-field">
                                <label>Penanggap Utama 2 / Penguji 2 <span class="ppb-spd-req">*</span></label>
                                <select id="spd-penanggap2" class="ppb-spd-select" data-searchable="1" data-placeholder="Cari &amp; pilih penguji 2...">
                                    <option value="">— Pilih Dosen Penguji —</option>
                                    <?php foreach ($dosen_list as $ds) : ?>
                                        <option value="<?php echo esc_attr($ds['nama']); ?>" data-nip="<?php echo esc_attr($ds['nip']); ?>" data-unit="<?php echo esc_attr($ds['unit']); ?>"><?php echo esc_html($ds['nama']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div id="spd-peserta-grid" class="ppb-spd-grid2" style="margin-bottom:14px;">
                            <div class="ppb-spd-field" id="spd-moderator-wrap">
                                <label>Moderator <span class="ppb-spd-req">*</span></label>
                                <input type="text" id="spd-moderator" class="ppb-spd-input" placeholder="Nama Moderator">
                            </div>
                            <div class="ppb-spd-field">
                                <label>Notulen (Masukkan NIM saja) <span class="ppb-spd-req">*</span></label>
                                <input type="text" id="spd-notulen" class="ppb-spd-input" inputmode="numeric" autocomplete="off" required placeholder="Contoh: 220404501001">
                                <div id="spd-notulen-hint" class="ppb-spd-nim-hint">Nama &amp; jumlah keikutsertaan akan muncul otomatis.</div>
                            </div>
                        </div>
                        <div class="ppb-spd-field">
                            <label><span id="spd-lbl-audiensi">Daftar Audiensi (Wajib 6 Orang — NIM saja)</span> <span class="ppb-spd-req">*</span></label>
                            <div style="font-size:12px;color:var(--spd-muted);margin-bottom:4px;">Cukup ketik <strong>NIM</strong> masing-masing mahasiswa (angka saja, tanpa duplikat &amp; bukan NIM pendaftar/notulen) agar riwayat keikutsertaan terdata otomatis.</div>
                            <div id="spd-audiensi-grid" class="ppb-spd-grid2"></div>
                        </div>
                        <div id="spd-slot-draf" style="margin-top:14px;"></div>
                    </div>

                    <!-- 3A. KHUSUS PROPOSAL -->
                    <div class="ppb-spd-sec" id="spd-sec-proposal-docs">
                        <h3>3. Dokumen Wajib Tambahan</h3>
                        <div class="ppb-spd-grid2">
                            <div id="spd-slot-pengesahan"></div>
                            <div id="spd-slot-sk-turnitin"></div>
                        </div>
                    </div>

                    <!-- 3B. KHUSUS HASIL -->
                    <div class="ppb-spd-sec ppb-spd-hide" id="spd-sec-hasil-artikel">
                        <h3>3. Informasi Artikel Publikasi (Wajib)</h3>
                        <div class="ppb-spd-grid2" style="margin-bottom:12px;">
                            <div class="ppb-spd-field">
                                <label>Judul Artikel <span class="ppb-spd-req">*</span></label>
                                <input type="text" id="spd-judul-artikel" class="ppb-spd-input" placeholder="Masukkan judul artikel publikasi">
                            </div>
                            <div class="ppb-spd-field">
                                <label>Link Artikel (URL) <span class="ppb-spd-req">*</span></label>
                                <input type="url" id="spd-link-artikel" class="ppb-spd-input" placeholder="https://...">
                            </div>
                        </div>
                        <div class="ppb-spd-field" style="margin-bottom:12px;">
                            <label>Dosen Validator Artikel <span class="ppb-spd-req">*</span></label>
                            <select id="spd-validator-artikel" class="ppb-spd-select" data-searchable="1" data-placeholder="Cari &amp; pilih dosen validator artikel...">
                                <option value="">— Pilih Dosen Validator —</option>
                                <?php foreach ($dosen_list as $ds) : ?>
                                    <option value="<?php echo esc_attr($ds['nama']); ?>" data-nip="<?php echo esc_attr($ds['nip']); ?>" data-unit="<?php echo esc_attr($ds['unit']); ?>"><?php echo esc_html($ds['nama']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div id="spd-slot-file-artikel"></div>
                    </div>

                    <div class="ppb-spd-sec ppb-spd-hide" id="spd-sec-hasil-docs">
                        <h3>4. Dokumen Wajib Tambahan</h3>
                        <div class="ppb-spd-grid2">
                            <div id="spd-slot-kartu-bimbingan"></div>
                            <div id="spd-slot-bukti-turnitin"></div>
                        </div>
                    </div>

                    <div class="ppb-spd-sec ppb-spd-hide" id="spd-sec-hasil-opt">
                        <h3>5. Dokumen Pendukung Tambahan (Opsional)</h3>
                        <div class="ppb-spd-grid2">
                            <div id="spd-slot-hki"></div>
                            <div id="spd-slot-sertifikat"></div>
                        </div>
                    </div>

                    <div class="ppb-spd-sec" id="spd-submit-wrap">
                        <button type="submit" class="ppb-spd-btn" id="spd-submit-btn" style="padding:14px 20px;font-size:14px;">
                            ☁️ Submit Pendaftaran
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
    (function(){
        var CFG = {
            ajaxUrl: <?php echo wp_json_encode($ajax_url); ?>,
            nonce: <?php echo wp_json_encode($nonce); ?>,
            hasBridge: <?php echo $has_bridge ? 'true' : 'false'; ?>,
            allowFallback: <?php echo $allow_fb ? 'true' : 'false'; ?>,
            maxMb: <?php echo (int) $max_mb; ?>,
            labelS3: <?php echo $label_s3 ? 'true' : 'false'; ?>
        };

        var state = {
            jenis: 'proposal',
            locked: false,
            trackingCode: '',
            editToken: '',
            files: {},      // key -> {url, file_id, name, mode}
            multi: { hki_links: [], sertifikat_links: [] }
        };

        var msgEl = document.getElementById('ppb-spd-msg');
        function showMsg(html, type){
            msgEl.innerHTML = html ? '<div class="ppb-spd-alert ' + (type||'info') + '">' + html + '</div>' : '';
            if (html) msgEl.scrollIntoView({ behavior:'smooth', block:'nearest' });
        }
        function esc(s){ var d=document.createElement('div'); d.textContent=s==null?'':String(s); return d.innerHTML; }
        function safeUrl(u){ return /^https?:\/\//i.test(String(u||'')) ? String(u) : '#'; }

        function switchView(v){
            ['home','track','form'].forEach(function(k){
                document.getElementById('ppb-spd-view-' + k).classList.toggle('ppb-spd-hide', k !== v);
            });
            document.querySelectorAll('.ppb-spd-tab').forEach(function(t){
                t.classList.toggle('is-active', t.getAttribute('data-view') === v);
            });
            showMsg('');
        }

        document.querySelectorAll('.ppb-spd-tab').forEach(function(t){
            t.addEventListener('click', function(){ switchView(t.getAttribute('data-view')); });
        });
        document.getElementById('ppb-spd-back-home').addEventListener('click', function(){ switchView('home'); });

        function updateRoleLabels(){
            var isS3 = CFG.labelS3 && document.getElementById('spd-jenjang').value === 's3';
            document.getElementById('spd-lbl-p1').textContent = isS3 ? 'Promotor' : 'Pembimbing 1';
            document.getElementById('spd-lbl-p2').textContent = isS3 ? 'Ko-Promotor' : 'Pembimbing 2';
            if (state.jenis === 'hasil') {
                var jj = document.getElementById('spd-jenjang').value;
                document.getElementById('spd-lbl-judul').textContent = jj === 's2' ? 'Judul Tesis' : (jj === 's3' ? 'Judul Disertasi' : 'Judul Skripsi');
            } else {
                document.getElementById('spd-lbl-judul').textContent = 'Judul Proposal';
            }
        }
        document.getElementById('spd-jenjang').addEventListener('change', updateRoleLabels);

        function uploadToBridge(file, driveJenis, fileKey, onDone, onErr){
            if (file.size > CFG.maxMb * 1024 * 1024) {
                onErr('Ukuran file melebihi batas ' + CFG.maxMb + ' MB.');
                return;
            }
            var nim = document.getElementById('spd-nim').value.trim();
            var nama = document.getElementById('spd-nama').value.trim();
            if (nim.length < 6 || !nama) {
                onErr('Isi NIM dan Nama Lengkap sesuai SIAKAD terlebih dahulu sebelum mengunggah berkas.');
                return;
            }
            var fd = new FormData();
            fd.append('action', 'ppb_sipadu_upload_file');
            fd.append('nonce', CFG.nonce);
            fd.append('file', file);
            fd.append('jenis', driveJenis);
            fd.append('nim', nim);
            fd.append('nama', nama);
            fd.append('email', document.getElementById('spd-email').value.trim());
            fd.append('angkatan', document.getElementById('spd-angkatan').value.trim());
            fd.append('judul', document.getElementById('spd-judul').value.trim() || driveJenis);
            if (state.trackingCode) fd.append('tracking_code', state.trackingCode);
            if (state.editToken) fd.append('edit_token', state.editToken);
            var existing = fileKey ? state.files[fileKey] : null;
            if (existing && existing.file_id) fd.append('old_file_id', existing.file_id);
            if (existing && existing.url) fd.append('old_link', existing.url);

            fetch(CFG.ajaxUrl, { method:'POST', body:fd })
                .then(function(r){ return r.json(); })
                .then(function(res){
                    if (res && res.success && res.data && res.data.drive_view_link) {
                        onDone({
                            url: res.data.drive_view_link,
                            file_id: res.data.drive_file_id || '',
                            name: res.data.nama_file || file.name,
                            mode: 'gdrive_bridge'
                        });
                    } else {
                        onErr((res && res.data && res.data.message) || 'Gagal mengunggah berkas ke Google Drive.');
                    }
                })
                .catch(function(){ onErr('Koneksi gagal saat mengunggah berkas.'); });
        }

        function renderSingleUpload(containerId, key, label, driveJenis, isImage, required){
            var el = document.getElementById(containerId);
            if (!el) return;
            var accept = isImage ? 'image/jpeg,image/png,image/webp' : 'application/pdf';
            var cur = state.files[key] || null;
            var fbShow = (!CFG.hasBridge && CFG.allowFallback) ? '' : ' ppb-spd-hide';
            var html = '<div class="ppb-spd-upload" data-up-key="' + key + '">' +
                '<div class="ppb-spd-upload-head"><label style="font-size:12px;font-weight:700;color:#374151;margin:0;">' + esc(label) + (required ? ' <span class="ppb-spd-req">*</span>' : '') + '</label>' +
                (CFG.allowFallback ? '<button type="button" class="ppb-spd-toggle-fb" style="background:none;border:0;color:#0D3B22;font-size:11px;font-weight:600;cursor:pointer;text-decoration:underline;">' + (CFG.hasBridge ? 'Atau tempel link Drive' : 'Input link Google Drive') + '</button>' : '') +
                '</div>';
            if (CFG.hasBridge && !state.locked) {
                html += '<input type="file" accept="' + accept + '" class="ppb-spd-file-in" style="font-size:12px;width:100%;">';
            }
            if (CFG.allowFallback && !state.locked) {
                html += '<div class="ppb-spd-fb-box' + fbShow + '" style="margin-top:6px;"><input type="url" class="ppb-spd-input ppb-spd-fb-url" placeholder="https://drive.google.com/file/d/..." value="' + esc(cur && cur.mode === 'gdrive_link' ? cur.url : '') + '"></div>';
            }
            html += '<div class="ppb-spd-upload-status">';
            if (cur && cur.url) {
                html += '✅ Terlampir: <a href="' + esc(safeUrl(cur.url)) + '" target="_blank" rel="noopener">' + esc(cur.name || 'Buka File Drive') + ' ↗</a>';
            } else {
                html += '<span style="color:#6b7280;">Belum ada berkas (' + (isImage ? 'JPG/PNG/WebP' : 'PDF') + ', maks. ' + CFG.maxMb + ' MB).</span>';
            }
            html += '</div></div>';
            el.innerHTML = html;

            var tFb = el.querySelector('.ppb-spd-toggle-fb');
            var fbBox = el.querySelector('.ppb-spd-fb-box');
            if (tFb && fbBox) {
                tFb.addEventListener('click', function(){ fbBox.classList.toggle('ppb-spd-hide'); });
            }
            var fbIn = el.querySelector('.ppb-spd-fb-url');
            var stEl = el.querySelector('.ppb-spd-upload-status');
            if (fbIn) {
                fbIn.addEventListener('change', function(){
                    var v = fbIn.value.trim();
                    if (!v) return;
                    if (!/^https?:\/\/(drive|docs)\.google\.com\//i.test(v)) {
                        stEl.innerHTML = '<span style="color:#b91c1c;">❌ Link harus berasal dari drive.google.com atau docs.google.com.</span>';
                        return;
                    }
                    state.files[key] = { url:v, file_id:'', name:'Link Google Drive', mode:'gdrive_link' };
                    stEl.innerHTML = '✅ Link tersimpan: <a href="' + esc(safeUrl(v)) + '" target="_blank" rel="noopener">Buka ↗</a>';
                });
            }
            var fIn = el.querySelector('.ppb-spd-file-in');
            if (fIn) {
                fIn.addEventListener('change', function(){
                    if (!fIn.files || !fIn.files[0]) return;
                    var f = fIn.files[0];
                    stEl.innerHTML = '<span style="color:#1d4ed8;">⏳ Mengunggah ke Google Drive...</span>';
                    uploadToBridge(f, driveJenis, key, function(data){
                        state.files[key] = data;
                        stEl.innerHTML = '✅ Terunggah ke Drive: <a href="' + esc(safeUrl(data.url)) + '" target="_blank" rel="noopener">' + esc(data.name) + ' ↗</a>';
                    }, function(err){
                        stEl.innerHTML = '<span style="color:#b91c1c;">❌ ' + esc(err) + '</span>';
                        if (fbBox) fbBox.classList.remove('ppb-spd-hide');
                    });
                });
            }
        }

        function renderMultiUpload(containerId, arrKey, label, driveJenis){
            var el = document.getElementById(containerId);
            if (!el) return;
            var list = state.multi[arrKey] || [];
            var fbShow = (!CFG.hasBridge && CFG.allowFallback) ? '' : ' ppb-spd-hide';
            var html = '<div class="ppb-spd-upload"><div class="ppb-spd-upload-head"><label style="font-size:12px;font-weight:700;color:#374151;margin:0;">' + esc(label) + '</label>' +
                (CFG.allowFallback && !state.locked ? '<button type="button" class="ppb-spd-toggle-fb" style="background:none;border:0;color:#0D3B22;font-size:11px;font-weight:600;cursor:pointer;text-decoration:underline;">+ Tambah link Drive</button>' : '') + '</div>';
            if (CFG.hasBridge && !state.locked) {
                html += '<input type="file" accept="application/pdf" multiple class="ppb-spd-multi-in" style="font-size:12px;width:100%;">';
            }
            if (CFG.allowFallback && !state.locked) {
                html += '<div class="ppb-spd-fb-box' + fbShow + '" style="margin-top:6px;display:flex;gap:6px;"><input type="url" class="ppb-spd-input ppb-spd-fb-url" placeholder="https://drive.google.com/file/d/..."><button type="button" class="ppb-spd-btn ppb-spd-btn-outline ppb-spd-fb-add" style="width:auto;padding:8px 12px;">Tambah</button></div>';
            }
            html += '<div class="ppb-spd-upload-status"></div><div class="ppb-spd-multi-list">';
            list.forEach(function(it, idx){
                html += '<div class="ppb-spd-multi-item"><a href="' + esc(safeUrl(it.url)) + '" target="_blank" rel="noopener">📄 ' + esc(it.name || ('File #' + (idx+1))) + ' ↗</a>' +
                    (!state.locked ? '<button type="button" data-rm="' + idx + '" style="background:none;border:0;color:#b91c1c;font-weight:700;cursor:pointer;">&times;</button>' : '') + '</div>';
            });
            html += '</div></div>';
            el.innerHTML = html;

            var tFb = el.querySelector('.ppb-spd-toggle-fb');
            var fbBox = el.querySelector('.ppb-spd-fb-box');
            if (tFb && fbBox) tFb.addEventListener('click', function(){ fbBox.classList.toggle('ppb-spd-hide'); });
            var fbAdd = el.querySelector('.ppb-spd-fb-add');
            var fbIn  = el.querySelector('.ppb-spd-fb-url');
            var stEl  = el.querySelector('.ppb-spd-upload-status');
            if (fbAdd && fbIn) {
                fbAdd.addEventListener('click', function(){
                    var v = fbIn.value.trim();
                    if (!/^https?:\/\/(drive|docs)\.google\.com\//i.test(v)) {
                        stEl.innerHTML = '<span style="color:#b91c1c;">❌ Link harus dari drive.google.com / docs.google.com.</span>';
                        return;
                    }
                    state.multi[arrKey].push({ url:v, file_id:'', name:'Link Drive #' + (state.multi[arrKey].length+1), mode:'gdrive_link' });
                    renderMultiUpload(containerId, arrKey, label, driveJenis);
                });
            }
            var mIn = el.querySelector('.ppb-spd-multi-in');
            if (mIn) {
                mIn.addEventListener('change', function(){
                    var files = Array.prototype.slice.call(mIn.files || []);
                    if (!files.length) return;
                    var done = 0;
                    stEl.innerHTML = '<span style="color:#1d4ed8;">⏳ Mengunggah ' + files.length + ' file...</span>';
                    files.forEach(function(f){
                        uploadToBridge(f, driveJenis, '', function(data){
                            state.multi[arrKey].push(data);
                            done++;
                            if (done === files.length) renderMultiUpload(containerId, arrKey, label, driveJenis);
                        }, function(err){
                            stEl.innerHTML = '<span style="color:#b91c1c;">❌ ' + esc(err) + '</span>';
                        });
                    });
                });
            }
            el.querySelectorAll('[data-rm]').forEach(function(rb){
                rb.addEventListener('click', function(){
                    state.multi[arrKey].splice(parseInt(rb.getAttribute('data-rm'), 10), 1);
                    renderMultiUpload(containerId, arrKey, label, driveJenis);
                });
            });
        }

        // --- Searchable Select Combobox (Zero-dependency) ---
        var searchableRegistry = [];
        function closeAllSearchable(exceptWrap){
            searchableRegistry.forEach(function(item){
                if (item.wrap !== exceptWrap) item.wrap.classList.remove('is-open');
            });
        }
        function setSelectValueWithFallback(sel, val){
            var v = String(val || '');
            var oldDyn = sel.querySelector('option[data-legacy-val="1"]');
            if (oldDyn) oldDyn.remove();
            if (v !== '') {
                var found = false;
                for (var i = 0; i < sel.options.length; i++) {
                    if (sel.options[i].value === v) { found = true; break; }
                }
                if (!found) {
                    var opt = document.createElement('option');
                    opt.value = v;
                    opt.textContent = v + ' (data lama)';
                    opt.setAttribute('data-legacy-val', '1');
                    sel.appendChild(opt);
                }
            }
            sel.value = v;
        }
        function initSearchableSelect(sel){
            if (!sel || sel.getAttribute('data-ss-ready') === '1') return;
            sel.setAttribute('data-ss-ready', '1');

            var wrap = document.createElement('div');
            wrap.className = 'ppb-spd-ss';
            sel.parentNode.insertBefore(wrap, sel);
            wrap.appendChild(sel);
            sel.classList.add('ppb-spd-ss-native');

            var placeholder = sel.getAttribute('data-placeholder') || 'Cari & pilih...';
            var trigger = document.createElement('button');
            trigger.type = 'button';
            trigger.className = 'ppb-spd-ss-trigger';
            trigger.setAttribute('aria-haspopup', 'listbox');
            trigger.innerHTML = '<span class="ppb-spd-ss-val is-placeholder"></span>' +
                '<span class="ppb-spd-ss-actions">' +
                '<span class="ppb-spd-ss-clear ppb-spd-hide" role="button" tabindex="-1" title="Hapus pilihan">&times;</span>' +
                '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>' +
                '</span>';

            var pop = document.createElement('div');
            pop.className = 'ppb-spd-ss-pop';
            pop.innerHTML = '<div class="ppb-spd-ss-search-wrap"><input type="search" class="ppb-spd-ss-search" autocomplete="off" placeholder="Ketik nama / NIP dosen..."></div><ul class="ppb-spd-ss-list" role="listbox"></ul>';

            wrap.appendChild(trigger);
            wrap.appendChild(pop);

            var valSpan = trigger.querySelector('.ppb-spd-ss-val');
            var clearBtn = trigger.querySelector('.ppb-spd-ss-clear');
            var searchInp = pop.querySelector('.ppb-spd-ss-search');
            var listEl = pop.querySelector('.ppb-spd-ss-list');
            var hiIdx = -1;

            function sync(){
                var opt = sel.options[sel.selectedIndex];
                var hasVal = !!(opt && opt.value !== '');
                valSpan.textContent = hasVal ? opt.textContent : placeholder;
                valSpan.classList.toggle('is-placeholder', !hasVal);
                clearBtn.classList.toggle('ppb-spd-hide', !hasVal || sel.disabled);
                trigger.disabled = !!sel.disabled;
                if (sel.disabled) wrap.classList.remove('is-open');
            }

            function renderOptions(q){
                var ql = String(q || '').toLowerCase().trim();
                listEl.innerHTML = '';
                hiIdx = -1;
                var shown = 0;
                for (var i = 0; i < sel.options.length; i++) {
                    var o = sel.options[i];
                    if (o.value === '') continue;
                    var nip = o.getAttribute('data-nip') || '';
                    var unit = o.getAttribute('data-unit') || '';
                    var hay = (o.textContent + ' ' + nip + ' ' + unit).toLowerCase();
                    if (ql && hay.indexOf(ql) === -1) continue;
                    var li = document.createElement('li');
                    li.className = 'ppb-spd-ss-opt' + (o.value === sel.value ? ' is-selected' : '');
                    li.setAttribute('data-val', o.value);
                    li.setAttribute('role', 'option');
                    li.innerHTML = '<span>' + esc(o.textContent) + '</span>' + ((nip || unit) ? '<small>' + esc([nip, unit].filter(Boolean).join(' · ')) + '</small>' : '');
                    (function(val){
                        li.addEventListener('mousedown', function(ev){
                            ev.preventDefault();
                            sel.value = val;
                            sel.dispatchEvent(new Event('change', { bubbles: true }));
                            wrap.classList.remove('is-open');
                            sync();
                        });
                    })(o.value);
                    listEl.appendChild(li);
                    shown++;
                }
                if (shown === 0) {
                    listEl.innerHTML = '<li class="ppb-spd-ss-empty">Tidak ditemukan dosen yang cocok.</li>';
                }
            }

            function openPop(){
                if (sel.disabled) return;
                closeAllSearchable(wrap);
                wrap.classList.add('is-open');
                searchInp.value = '';
                renderOptions('');
                setTimeout(function(){ searchInp.focus(); }, 10);
            }

            trigger.addEventListener('click', function(){
                if (wrap.classList.contains('is-open')) {
                    wrap.classList.remove('is-open');
                } else {
                    openPop();
                }
            });
            clearBtn.addEventListener('click', function(ev){
                ev.stopPropagation();
                if (sel.disabled) return;
                sel.value = '';
                sel.dispatchEvent(new Event('change', { bubbles: true }));
                sync();
            });
            searchInp.addEventListener('input', function(){ renderOptions(searchInp.value); });
            searchInp.addEventListener('keydown', function(ev){
                var opts = listEl.querySelectorAll('.ppb-spd-ss-opt');
                if (ev.key === 'Escape') {
                    wrap.classList.remove('is-open');
                    trigger.focus();
                    return;
                }
                if (!opts.length) return;
                if (ev.key === 'ArrowDown') {
                    ev.preventDefault();
                    hiIdx = Math.min(opts.length - 1, hiIdx + 1);
                } else if (ev.key === 'ArrowUp') {
                    ev.preventDefault();
                    hiIdx = Math.max(0, hiIdx - 1);
                } else if (ev.key === 'Enter') {
                    ev.preventDefault();
                    var pick = opts[hiIdx >= 0 ? hiIdx : 0];
                    if (pick) {
                        sel.value = pick.getAttribute('data-val') || '';
                        sel.dispatchEvent(new Event('change', { bubbles: true }));
                        wrap.classList.remove('is-open');
                        sync();
                        trigger.focus();
                    }
                    return;
                } else {
                    return;
                }
                opts.forEach(function(el, idx){ el.classList.toggle('is-hi', idx === hiIdx); });
                if (opts[hiIdx] && opts[hiIdx].scrollIntoView) opts[hiIdx].scrollIntoView({ block: 'nearest' });
            });
            sel.addEventListener('change', sync);

            searchableRegistry.push({ sel: sel, wrap: wrap, sync: sync });
            sync();
        }
        function syncAllSearchable(){
            searchableRegistry.forEach(function(item){ item.sync(); });
        }
        document.querySelectorAll('#ppb-sipadu-app select[data-searchable="1"]').forEach(initSearchableSelect);
        document.addEventListener('click', function(ev){
            if (!ev.target.closest || !ev.target.closest('.ppb-spd-ss')) {
                closeAllSearchable(null);
            }
        });

        // --- Live NIM Lookup & Duplicate Checker (Notulen & Audiensi) ---
        var nimLookupCache = {};
        function isNimDigits(v){ return /^[0-9]{6,20}$/.test(String(v || '').trim()); }
        function setNimHint(hintEl, text, cls){
            if (!hintEl) return;
            hintEl.className = 'ppb-spd-nim-hint' + (cls ? ' ' + cls : '');
            hintEl.textContent = text || '';
        }
        function renderNimLookupData(hintEl, d){
            if (!d) return;
            var partTxt = 'Resmi: Notulen ' + d.notulen_count + '× · Audiensi ' + d.audiensi_count + '×' + (d.pending_total > 0 ? ' · ' + d.pending_total + ' menunggu review' : '');
            if (d.found) {
                setNimHint(hintEl, '✅ ' + d.nama + ' (' + partTxt + ')', 'is-ok');
            } else if (d.lookup_available) {
                setNimHint(hintEl, '❌ NIM tidak ditemukan di Master Mahasiswa (' + partTxt + ')', 'is-err');
            } else {
                setNimHint(hintEl, 'ℹ️ ' + partTxt, 'is-ok');
            }
        }
        function checkNimDuplicates(){
            var ownNim = String(document.getElementById('spd-nim').value || '').replace(/\D+/g, '');
            var notInp = document.getElementById('spd-notulen');
            var notVal = String(notInp.value || '').trim();
            var counts = {};
            document.querySelectorAll('.spd-aud-input').forEach(function(inp){
                var v = String(inp.value || '').trim();
                if (isNimDigits(v)) counts[v] = (counts[v] || 0) + 1;
            });

            function refreshOne(inp, hintEl, roleLabel){
                var v = String(inp.value || '').trim();
                if (v === '') {
                    setNimHint(hintEl, roleLabel === 'Notulen' ? 'Nama & jumlah keikutsertaan akan muncul otomatis.' : '', '');
                    return;
                }
                if (!isNimDigits(v)) {
                    if (state.trackingCode && v.length > 0 && !/^[0-9]+$/.test(v)) {
                        setNimHint(hintEl, 'Data lama (nama). Ubah ke NIM jika diperbarui.', 'is-warn');
                    } else {
                        setNimHint(hintEl, 'Masukkan NIM berupa 6–20 digit angka.', 'is-warn');
                    }
                    return;
                }
                if (ownNim && v === ownNim) {
                    setNimHint(hintEl, roleLabel === 'Notulen' ? '⚠️ NIM Notulen tidak boleh sama dengan NIM pendaftar.' : '⚠️ Tidak boleh sama dengan NIM pendaftar.', 'is-warn');
                    return;
                }
                if (roleLabel === 'Audiensi' && isNimDigits(notVal) && v === notVal) {
                    setNimHint(hintEl, '⚠️ Sama dengan NIM Notulen.', 'is-warn');
                    return;
                }
                if (roleLabel === 'Audiensi' && counts[v] > 1) {
                    setNimHint(hintEl, '⚠️ NIM duplikat pada daftar audiensi.', 'is-warn');
                    return;
                }
                var ck = v + '|' + (state.trackingCode || '');
                if (nimLookupCache[ck]) {
                    renderNimLookupData(hintEl, nimLookupCache[ck]);
                } else if (hintEl && hintEl.classList.contains('is-warn')) {
                    setNimHint(hintEl, '', '');
                    if (v.length >= 6) {
                        lookupNimHint(inp, hintEl, roleLabel);
                    }
                }
            }

            refreshOne(notInp, document.getElementById('spd-notulen-hint'), 'Notulen');
            document.querySelectorAll('.spd-aud-input').forEach(function(inp){
                refreshOne(inp, inp.parentNode.querySelector('.ppb-spd-nim-hint'), 'Audiensi');
            });
        }
        function lookupNimHint(inputEl, hintEl, roleLabel){
            var raw = String(inputEl.value || '').trim();
            if (raw === '' || !isNimDigits(raw)) {
                checkNimDuplicates();
                return;
            }
            var ownNim = String(document.getElementById('spd-nim').value || '').replace(/\D+/g, '');
            if (ownNim && raw === ownNim) {
                checkNimDuplicates();
                return;
            }
            var cacheKey = raw + '|' + (state.trackingCode || '');
            if (nimLookupCache[cacheKey]) {
                renderNimLookupData(hintEl, nimLookupCache[cacheKey]);
                checkNimDuplicates();
                return;
            }
            setNimHint(hintEl, 'Mengecek NIM...', '');
            var fd = new FormData();
            fd.append('action', 'ppb_sipadu_lookup_nim');
            fd.append('nonce', CFG.nonce);
            fd.append('nim', raw);
            fd.append('exclude_tracking', state.trackingCode || '');
            fetch(CFG.ajaxUrl, { method:'POST', body:fd })
                .then(function(r){ return r.json(); })
                .then(function(res){
                    if (res && res.success && res.data) {
                        nimLookupCache[cacheKey] = res.data;
                        if (String(inputEl.value || '').trim() === raw) {
                            renderNimLookupData(hintEl, res.data);
                        }
                        checkNimDuplicates();
                    } else {
                        setNimHint(hintEl, (res && res.data && res.data.message) || 'NIM tidak valid.', 'is-err');
                    }
                })
                .catch(function(){ setNimHint(hintEl, 'Gagal mengecek NIM.', 'is-err'); });
        }
        function bindNimInput(inputEl, hintEl, roleLabel){
            var timer = null;
            inputEl.addEventListener('input', function(){
                clearTimeout(timer);
                var cleaned = String(inputEl.value || '').trim();
                checkNimDuplicates();
                if (isNimDigits(cleaned) && cleaned.length >= 8) {
                    timer = setTimeout(function(){ lookupNimHint(inputEl, hintEl, roleLabel); }, 420);
                }
            });
            inputEl.addEventListener('blur', function(){
                clearTimeout(timer);
                lookupNimHint(inputEl, hintEl, roleLabel);
            });
        }
        document.getElementById('spd-nim').addEventListener('input', checkNimDuplicates);
        bindNimInput(document.getElementById('spd-notulen'), document.getElementById('spd-notulen-hint'), 'Notulen');

        function renderAudiensi(count, values){
            var grid = document.getElementById('spd-audiensi-grid');
            grid.innerHTML = '';
            for (var i = 0; i < count; i++) {
                var val = (values && values[i]) ? values[i] : '';
                var wrap = document.createElement('div');
                wrap.className = 'ppb-spd-aud-item';
                wrap.innerHTML = '<span class="ppb-spd-aud-num">' + (i+1) + '.</span>' +
                    '<div class="ppb-spd-aud-col">' +
                    '<input type="text" inputmode="numeric" autocomplete="off" class="ppb-spd-input spd-aud-input" required placeholder="NIM Audiensi ' + (i+1) + '" value="' + esc(val) + '"' + (state.locked ? ' disabled' : '') + '>' +
                    '<div class="ppb-spd-nim-hint"></div>' +
                    '</div>';
                grid.appendChild(wrap);
                var inp = wrap.querySelector('.spd-aud-input');
                var hnt = wrap.querySelector('.ppb-spd-nim-hint');
                bindNimInput(inp, hnt, 'Audiensi');
                if (val) lookupNimHint(inp, hnt, 'Audiensi');
            }
        }

        function openForm(jenis, existing){
            state.jenis = jenis;
            state.locked = !!(existing && existing.is_locked);
            state.trackingCode = existing ? existing.tracking_code : '';
            if (!existing) state.editToken = '';
            state.files = {};
            state.multi = { hki_links: [], sertifikat_links: [] };

            if (existing) {
                if (existing.pas_foto_link) {
                    state.files.pas_foto = { url: existing.pas_foto_link, file_id: existing.pas_foto_file_id || '', name: 'Pas Foto', mode: existing.pas_foto_file_id ? 'gdrive_bridge' : 'gdrive_link' };
                }
                var b = existing.berkas || {};
                Object.keys(b).forEach(function(k){
                    if (k === 'hki_links' || k === 'sertifikat_links') {
                        state.multi[k] = Array.isArray(b[k]) ? b[k].slice() : [];
                    } else if (b[k] && b[k].url) {
                        state.files[k] = b[k];
                    }
                });
            }

            document.getElementById('spd-jenis').value = jenis;
            document.getElementById('spd-tracking-code').value = state.trackingCode;
            var isProp = jenis === 'proposal';
            document.getElementById('ppb-spd-form-title').textContent = isProp ? 'Pendaftaran Ujian Proposal' : 'Pendaftaran Ujian Hasil';
            document.getElementById('spd-lbl-audiensi').textContent = isProp ? 'Daftar Audiensi (Wajib 6 Orang — NIM saja)' : 'Daftar Audiensi (Wajib 10 Orang — NIM saja)';
            document.getElementById('spd-moderator-wrap').classList.toggle('ppb-spd-hide', !isProp);
            document.getElementById('spd-moderator').required = isProp;
            document.getElementById('spd-peserta-grid').className = isProp ? 'ppb-spd-grid2' : 'ppb-spd-grid2';

            document.getElementById('spd-sec-proposal-docs').classList.toggle('ppb-spd-hide', !isProp);
            document.getElementById('spd-sec-hasil-artikel').classList.toggle('ppb-spd-hide', isProp);
            document.getElementById('spd-sec-hasil-docs').classList.toggle('ppb-spd-hide', isProp);
            document.getElementById('spd-sec-hasil-opt').classList.toggle('ppb-spd-hide', isProp);
            document.getElementById('spd-judul-artikel').required = !isProp;
            document.getElementById('spd-link-artikel').required = !isProp;

            var otpWrap = document.getElementById('spd-otp-wrap');
            if (otpWrap) otpWrap.classList.toggle('ppb-spd-hide', !!existing);

            // Populate values
            document.getElementById('spd-nim').value = existing ? existing.nim : '';
            document.getElementById('spd-nama').value = existing ? existing.nama : '';
            document.getElementById('spd-email').value = existing ? existing.email : '';
            document.getElementById('spd-angkatan').value = existing ? existing.angkatan : (new Date().getFullYear() - 4);
            if (existing && existing.jenjang) document.getElementById('spd-jenjang').value = existing.jenjang;
            document.getElementById('spd-no-hp').value = existing ? existing.no_hp : '';
            document.getElementById('spd-alamat').value = existing ? existing.alamat : '';
            document.getElementById('spd-nama-wali').value = existing ? existing.nama_wali : '';
            document.getElementById('spd-hubungan-wali').value = existing ? existing.hubungan_wali : '';
            document.getElementById('spd-kontak-wali').value = existing ? existing.kontak_wali : '';
            document.getElementById('spd-judul').value = existing ? existing.judul : '';
            setSelectValueWithFallback(document.getElementById('spd-p1'), existing ? existing.pembimbing_1 : '');
            setSelectValueWithFallback(document.getElementById('spd-p2'), existing ? existing.pembimbing_2 : '');
            document.getElementById('spd-moderator').value = existing ? existing.moderator : '';
            document.getElementById('spd-notulen').value = existing ? existing.notulen : '';
            setSelectValueWithFallback(document.getElementById('spd-penanggap1'), existing ? existing.penanggap_1 : '');
            setSelectValueWithFallback(document.getElementById('spd-penanggap2'), existing ? existing.penanggap_2 : '');
            document.getElementById('spd-judul-artikel').value = existing ? existing.judul_artikel : '';
            document.getElementById('spd-link-artikel').value = existing ? existing.link_artikel : '';
            setSelectValueWithFallback(document.getElementById('spd-validator-artikel'), existing ? existing.validator_artikel : '');

            // Toggle disabled for locked records (exclude combobox search box)
            document.querySelectorAll('#ppb-spd-form input, #ppb-spd-form select, #ppb-spd-form textarea').forEach(function(inp){
                if (inp.type === 'hidden' || inp.classList.contains('ppb-spd-ss-search')) return;
                inp.disabled = state.locked || (existing && inp.id === 'spd-nim');
            });
            syncAllSearchable();

            var notInpEl = document.getElementById('spd-notulen');
            var notHintEl = document.getElementById('spd-notulen-hint');
            if (notInpEl.value.trim()) {
                lookupNimHint(notInpEl, notHintEl, 'Notulen');
            } else {
                setNimHint(notHintEl, 'Nama & jumlah keikutsertaan akan muncul otomatis.', '');
            }

            document.getElementById('spd-submit-wrap').classList.toggle('ppb-spd-hide', state.locked);
            document.getElementById('spd-submit-btn').textContent = existing
                ? (existing.status === 'revisi' ? 'Submit Ulang Revisi' : 'Simpan Perubahan')
                : ('Submit Pendaftaran ' + (isProp ? 'Ujian Proposal' : 'Ujian Hasil'));

            var banner = '';
            if (existing) {
                if (existing.is_locked) {
                    banner = '<div class="ppb-spd-alert ok">🔒 <strong>Pendaftaran Diterima &amp; Dikunci</strong> (' + esc(existing.tracking_code) + '). Data bersifat baca-saja. <a href="' + esc(safeUrl(existing.bukti_url)) + '" target="_blank" rel="noopener"><strong>Cetak Surat Keterangan Bukti ↗</strong></a></div>';
                } else if (existing.status === 'revisi') {
                    banner = '<div class="ppb-spd-alert err">⚠️ <strong>Admin Meminta Revisi</strong> (' + esc(existing.tracking_code) + '): ' + esc(existing.catatan_admin) + '</div>';
                } else {
                    banner = '<div class="ppb-spd-alert info">⏳ <strong>Menunggu Review Admin</strong> (' + esc(existing.tracking_code) + '). Anda masih dapat memperbarui data sebelum dikunci.</div>';
                }
            }
            document.getElementById('ppb-spd-form-banner').innerHTML = banner;

            updateRoleLabels();
            renderAudiensi(isProp ? 6 : 10, existing ? existing.audiensi : []);
            renderSingleUpload('spd-slot-pas-foto', 'pas_foto', 'Pas Foto (JPG/PNG/WebP)', 'Pas_Foto', true, true);
            if (isProp) {
                renderSingleUpload('spd-slot-draf', 'draf_proposal', 'Draf Proposal (PDF)', 'Draf_Proposal', false, true);
                renderSingleUpload('spd-slot-pengesahan', 'lembar_pengesahan', 'Lembar Pengesahan (PDF)', 'Lembar_Pengesahan', false, true);
                renderSingleUpload('spd-slot-sk-turnitin', 'sk_turnitin', 'Surat Keterangan Turnitin (PDF)', 'SK_Turnitin', false, true);
            } else {
                renderSingleUpload('spd-slot-draf', 'draf_skripsi', 'Draf Skripsi (PDF)', 'Draf_Skripsi', false, true);
                renderSingleUpload('spd-slot-file-artikel', 'file_artikel', 'File Artikel (PDF)', 'Artikel', false, true);
                renderSingleUpload('spd-slot-kartu-bimbingan', 'kartu_bimbingan', 'Kartu Bimbingan (PDF)', 'Kartu_Bimbingan', false, true);
                renderSingleUpload('spd-slot-bukti-turnitin', 'bukti_turnitin', 'Bukti Turnitin (PDF)', 'Bukti_Turnitin', false, true);
                renderMultiUpload('spd-slot-hki', 'hki_links', 'Sertifikat HKI (PDF, Opsional)', 'HKI');
                renderMultiUpload('spd-slot-sertifikat', 'sertifikat_links', 'Sertifikat Lainnya (PDF, Opsional)', 'Sertifikat');
            }

            switchView('form');
        }

        document.querySelectorAll('[data-start-jenis]').forEach(function(btn){
            btn.addEventListener('click', function(){ openForm(btn.getAttribute('data-start-jenis'), null); });
        });

        // OTP sender
        var otpBtn = document.getElementById('spd-send-otp-btn');
        if (otpBtn) {
            otpBtn.addEventListener('click', function(){
                var st = document.getElementById('spd-otp-status');
                otpBtn.disabled = true;
                st.textContent = 'Mengirim OTP...';
                var fd = new FormData();
                fd.append('action', 'ppb_sipadu_send_otp');
                fd.append('nonce', CFG.nonce);
                fd.append('nim', document.getElementById('spd-nim').value.trim());
                fd.append('nama', document.getElementById('spd-nama').value.trim());
                fd.append('email', document.getElementById('spd-email').value.trim());
                fetch(CFG.ajaxUrl, { method:'POST', body:fd })
                    .then(function(r){ return r.json(); })
                    .then(function(res){
                        otpBtn.disabled = false;
                        st.textContent = (res && res.success) ? '✅ ' + res.data.message : '❌ ' + ((res && res.data && res.data.message) || 'Gagal kirim OTP');
                    })
                    .catch(function(){ otpBtn.disabled = false; st.textContent = '❌ Gagal terhubung.'; });
            });
        }

        // Submit handler
        document.getElementById('ppb-spd-form').addEventListener('submit', function(ev){
            ev.preventDefault();
            if (state.locked) return;
            var btn = document.getElementById('spd-submit-btn');
            var ownNim = String(document.getElementById('spd-nim').value || '').replace(/\D+/g, '');
            var p1v = document.getElementById('spd-p1').value;
            var p2v = document.getElementById('spd-p2').value;
            var peng1v = document.getElementById('spd-penanggap1').value;
            var peng2v = document.getElementById('spd-penanggap2').value;
            if (!p1v || !p2v || !peng1v || !peng2v) {
                showMsg('Pilih lengkap <strong>Pembimbing 1, Pembimbing 2, Penguji 1, dan Penguji 2</strong> dari daftar dosen.', 'err');
                return;
            }
            var notVal = String(document.getElementById('spd-notulen').value || '').trim();
            if (!notVal) {
                showMsg('NIM <strong>Notulen</strong> wajib diisi.', 'err');
                return;
            }
            if (!state.trackingCode && !isNimDigits(notVal)) {
                showMsg('<strong>Notulen</strong> cukup diisi dengan <strong>NIM</strong> (6–20 digit angka).', 'err');
                return;
            }
            if (isNimDigits(notVal) && ownNim && notVal === ownNim) {
                showMsg('NIM <strong>Notulen</strong> tidak boleh sama dengan NIM pendaftar.', 'err');
                return;
            }

            var auds = [];
            var seenAud = {};
            var audErr = '';
            document.querySelectorAll('.spd-aud-input').forEach(function(i, idx){
                var v = i.value.trim();
                auds.push(v);
                if (!audErr && v !== '' && isNimDigits(v)) {
                    if (ownNim && v === ownNim) audErr = 'NIM Audiensi #' + (idx+1) + ' tidak boleh sama dengan NIM pendaftar.';
                    else if (isNimDigits(notVal) && v === notVal) audErr = 'NIM Audiensi #' + (idx+1) + ' tidak boleh sama dengan NIM Notulen.';
                    else if (seenAud[v]) audErr = 'NIM Audiensi ' + v + ' diisi ganda. Setiap audiensi harus berbeda.';
                    seenAud[v] = true;
                } else if (!audErr && v !== '' && !state.trackingCode) {
                    audErr = 'Audiensi #' + (idx+1) + ' cukup diisi dengan NIM (6–20 digit angka).';
                }
            });
            var reqAud = state.jenis === 'hasil' ? 10 : 6;
            if (auds.filter(Boolean).length < reqAud) {
                showMsg('Lengkapi seluruh daftar audiensi sebanyak <strong>' + reqAud + ' orang</strong> (masukkan NIM).', 'err');
                return;
            }
            if (audErr) {
                showMsg(esc(audErr), 'err');
                return;
            }
            var validatorArtVal = String(document.getElementById('spd-validator-artikel').value || '').trim();
            if (state.jenis === 'hasil' && !validatorArtVal) {
                showMsg('Pilih <strong>Dosen Validator Artikel</strong> dari daftar dosen.', 'err');
                return;
            }
            if (!state.files.pas_foto || !state.files.pas_foto.url) {
                showMsg('Pas Foto wajib diunggah (atau sertakan link Google Drive).', 'err');
                return;
            }

            var berkas = {};
            if (state.jenis === 'proposal') {
                berkas.draf_proposal = state.files.draf_proposal || null;
                berkas.lembar_pengesahan = state.files.lembar_pengesahan || null;
                berkas.sk_turnitin = state.files.sk_turnitin || null;
            } else {
                berkas.draf_skripsi = state.files.draf_skripsi || null;
                berkas.file_artikel = state.files.file_artikel || null;
                berkas.kartu_bimbingan = state.files.kartu_bimbingan || null;
                berkas.bukti_turnitin = state.files.bukti_turnitin || null;
                berkas.hki_links = state.multi.hki_links || [];
                berkas.sertifikat_links = state.multi.sertifikat_links || [];
            }

            var fd = new FormData();
            fd.append('action', 'ppb_sipadu_submit');
            fd.append('nonce', CFG.nonce);
            fd.append('jenis', state.jenis);
            fd.append('tracking_code', state.trackingCode);
            fd.append('nim', document.getElementById('spd-nim').value.trim());
            fd.append('nama', document.getElementById('spd-nama').value.trim());
            fd.append('email', document.getElementById('spd-email').value.trim());
            fd.append('angkatan', document.getElementById('spd-angkatan').value.trim());
            fd.append('jenjang', document.getElementById('spd-jenjang').value);
            fd.append('no_hp', document.getElementById('spd-no-hp').value.trim());
            fd.append('alamat', document.getElementById('spd-alamat').value.trim());
            fd.append('nama_wali', document.getElementById('spd-nama-wali').value.trim());
            fd.append('hubungan_wali', document.getElementById('spd-hubungan-wali').value.trim());
            fd.append('kontak_wali', document.getElementById('spd-kontak-wali').value.trim());
            fd.append('pas_foto_json', JSON.stringify(state.files.pas_foto));
            fd.append('judul', document.getElementById('spd-judul').value.trim());
            fd.append('pembimbing_1', p1v);
            fd.append('pembimbing_2', p2v);
            fd.append('moderator', document.getElementById('spd-moderator').value.trim());
            fd.append('notulen', notVal);
            fd.append('penanggap_1', peng1v);
            fd.append('penanggap_2', peng2v);
            fd.append('audiensi_json', JSON.stringify(auds));
            fd.append('judul_artikel', document.getElementById('spd-judul-artikel').value.trim());
            fd.append('link_artikel', document.getElementById('spd-link-artikel').value.trim());
            fd.append('validator_artikel', state.jenis === 'hasil' ? validatorArtVal : '');
            fd.append('berkas_json', JSON.stringify(berkas));
            if (state.editToken) fd.append('edit_token', state.editToken);
            var otpIn = document.getElementById('spd-otp-code');
            if (otpIn) fd.append('otp_code', otpIn.value.trim());

            btn.disabled = true;
            var oldTxt = btn.textContent;
            btn.textContent = 'Menyimpan pendaftaran...';

            fetch(CFG.ajaxUrl, { method:'POST', body:fd })
                .then(function(r){ return r.json(); })
                .then(function(res){
                    btn.disabled = false;
                    btn.textContent = oldTxt;
                    if (res && res.success && res.data && res.data.entry) {
                        var en = res.data.entry;
                        state.trackingCode = en.tracking_code;
                        if (res.data.edit_token) {
                            state.editToken = res.data.edit_token;
                        }
                        document.getElementById('spd-tracking-code').value = en.tracking_code;
                        var tokHtml = res.data.edit_token
                            ? '<br>Token Edit (RAHASIA, simpan!): <code style="font-size:14px;font-weight:700;user-select:all;">' + esc(res.data.edit_token) + '</code>'
                            : '';
                        openForm(en.jenis, en);
                        showMsg('<strong>✅ ' + esc(res.data.message) + '</strong><br>Kode Tracking: <code style="font-size:15px;font-weight:700;">' + esc(en.tracking_code) + '</code>' + tokHtml + '<br><a href="' + esc(safeUrl(en.bukti_url)) + '" target="_blank" rel="noopener noreferrer"><strong>Download / Cetak ' + (en.is_locked ? 'Surat Keterangan' : 'Tanda Terima Sementara') + ' ↗</strong></a>', 'ok');
                    } else {
                        showMsg('❌ ' + esc((res && res.data && res.data.message) || 'Gagal menyimpan pendaftaran.'), 'err');
                    }
                })
                .catch(function(){
                    btn.disabled = false;
                    btn.textContent = oldTxt;
                    showMsg('❌ Terjadi kesalahan jaringan saat mengirim pendaftaran.', 'err');
                });
        });

        // Track handler (status summary tanpa PII vs full edit mode dengan Token Edit / OTP)
        function runTrack(otpCode){
            var code  = document.getElementById('ppb-spd-track-code').value.trim();
            var nim   = document.getElementById('ppb-spd-track-nim').value.trim();
            var token = document.getElementById('ppb-spd-track-token').value.trim();
            var out   = document.getElementById('ppb-spd-track-result');
            out.innerHTML = '<div class="ppb-spd-alert info">Mencari data...</div>';
            var fd = new FormData();
            fd.append('action', 'ppb_sipadu_track');
            fd.append('nonce', CFG.nonce);
            fd.append('tracking_code', code);
            fd.append('nim', nim);
            if (token) fd.append('edit_token', token);
            if (otpCode) fd.append('otp_code', otpCode);
            fetch(CFG.ajaxUrl, { method:'POST', body:fd })
                .then(function(r){ return r.json(); })
                .then(function(res){
                    if (res && res.success && res.data) {
                        if (res.data.authorized && res.data.entry) {
                            var en = res.data.entry;
                            state.editToken = res.data.edit_token || token || state.editToken;
                            var stBadge = en.is_locked
                                ? '<div class="ppb-spd-alert ok">🔒 <strong>Pendaftaran Diterima &amp; Dikunci</strong></div>'
                                : (en.status === 'revisi'
                                    ? '<div class="ppb-spd-alert err">⚠️ <strong>Admin meminta revisi:</strong> ' + esc(en.catatan_admin) + '</div>'
                                    : '<div class="ppb-spd-alert info">⏳ <strong>Menunggu Review Admin</strong></div>');
                            var newTokMsg = res.data.edit_token
                                ? '<div class="ppb-spd-alert ok">Token Edit baru Anda (simpan): <code style="font-weight:700;user-select:all;">' + esc(res.data.edit_token) + '</code></div>'
                                : '';
                            out.innerHTML = stBadge + newTokMsg +
                                '<div style="border:1px solid #e5e7eb;border-radius:14px;padding:16px;font-size:13px;">' +
                                '<div><strong>' + esc(en.nama) + '</strong> (' + esc(en.nim) + ') &bull; ' + (en.jenis === 'proposal' ? 'Ujian Proposal' : 'Ujian Hasil') + '</div>' +
                                '<div style="margin:6px 0 14px;color:#4b5563;">' + esc(en.judul) + '</div>' +
                                '<div style="display:flex;gap:10px;flex-wrap:wrap;">' +
                                '<button type="button" class="ppb-spd-btn" id="ppb-spd-open-tracked" style="width:auto;padding:10px 18px;">' + (en.is_locked ? 'Lihat Data Pendaftaran' : (en.status === 'revisi' ? 'Perbaiki Data' : 'Lihat & Edit Data')) + '</button>' +
                                '<a href="' + esc(safeUrl(en.bukti_url)) + '" target="_blank" rel="noopener noreferrer" class="ppb-spd-btn ppb-spd-btn-gold" style="width:auto;padding:10px 18px;">Download / Cetak ' + (en.is_locked ? 'Surat Keterangan' : 'Tanda Terima Sementara') + ' ↗</a>' +
                                '</div></div>';
                            document.getElementById('ppb-spd-open-tracked').addEventListener('click', function(){ openForm(en.jenis, en); });
                        } else if (res.data.summary) {
                            var sm = res.data.summary;
                            var smBadge = sm.is_locked
                                ? '<div class="ppb-spd-alert ok">🔒 <strong>Pendaftaran Diterima &amp; Dikunci</strong></div>'
                                : (sm.status === 'revisi'
                                    ? '<div class="ppb-spd-alert err">⚠️ <strong>Perlu Revisi</strong> (buka detail dengan Token Edit / OTP untuk melihat catatan &amp; memperbaiki)</div>'
                                    : '<div class="ppb-spd-alert info">⏳ <strong>Menunggu Review Admin</strong></div>');
                            out.innerHTML = smBadge +
                                '<div style="border:1px solid var(--spd-border,#E6E2DA);background:var(--spd-bg,#FAF8F5);border-radius:var(--spd-r-md,10px);padding:16px;font-size:13px;">' +
                                '<div><strong>' + esc(sm.nama_masked) + '</strong> (' + esc(sm.nim) + ') &bull; ' + (sm.jenis === 'proposal' ? 'Ujian Proposal' : 'Ujian Hasil') + '</div>' +
                                '<div style="margin:6px 0 12px;color:var(--spd-muted,#6B7280);">Untuk alasan privasi, biodata, link berkas, dan tombol edit disembunyikan. Masukkan <strong>Token Edit</strong> di atas atau minta OTP ke email terdaftar (<code>' + esc(sm.email_masked) + '</code>):</div>' +
                                '<div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">' +
                                '<button type="button" class="ppb-spd-btn ppb-spd-btn-outline" id="ppb-spd-trk-send-otp" style="width:auto;padding:8px 14px;">Kirim OTP ke Email</button>' +
                                '<input type="text" id="ppb-spd-trk-otp" class="ppb-spd-input" maxlength="6" placeholder="6 digit OTP" style="max-width:140px;">' +
                                '<button type="button" class="ppb-spd-btn" id="ppb-spd-trk-verify-otp" style="width:auto;padding:8px 14px;">Verifikasi OTP</button>' +
                                '</div><div id="ppb-spd-trk-otp-msg" style="font-size:12px;margin-top:8px;"></div></div>';
                            document.getElementById('ppb-spd-trk-send-otp').addEventListener('click', function(){
                                var m = document.getElementById('ppb-spd-trk-otp-msg');
                                m.style.color = '#0D3B22';
                                m.textContent = 'Mengirim OTP...';
                                var ofd = new FormData();
                                ofd.append('action', 'ppb_sipadu_send_otp');
                                ofd.append('nonce', CFG.nonce);
                                ofd.append('tracking_code', code);
                                ofd.append('nim', nim);
                                fetch(CFG.ajaxUrl, { method:'POST', body:ofd })
                                    .then(function(r){ return r.json(); })
                                    .then(function(or){
                                        m.style.color = (or && or.success) ? '#15803d' : '#b91c1c';
                                        m.textContent = (or && or.data && or.data.message) || 'Gagal mengirim OTP.';
                                    })
                                    .catch(function(){ m.style.color = '#b91c1c'; m.textContent = 'Gagal terhubung.'; });
                            });
                            document.getElementById('ppb-spd-trk-verify-otp').addEventListener('click', function(){
                                var ov = document.getElementById('ppb-spd-trk-otp').value.trim();
                                runTrack(ov);
                            });
                        }
                    } else {
                        out.innerHTML = '<div class="ppb-spd-alert err">❌ ' + esc((res && res.data && res.data.message) || 'Data tidak ditemukan.') + '</div>';
                    }
                })
                .catch(function(){ out.innerHTML = '<div class="ppb-spd-alert err">❌ Gagal terhubung ke server.</div>'; });
        }
        document.getElementById('ppb-spd-track-btn').addEventListener('click', function(){ runTrack(''); });
    })();
    </script>
    <?php
    return ob_get_clean();
}
}
add_shortcode('ppb_sipadu_portal', 'ppb_render_sipadu_portal_shortcode');
