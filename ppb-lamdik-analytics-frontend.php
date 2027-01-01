<?php
/**
 * Module: PPB FIP UNM - Frontend Visualisasi Grafis & 8 Halaman Publik LAMDIK IAPSK 3.0
 * Description: Virtual router, enqueue Chart.js v4 lokal, sub-navigasi /akreditasi/*,
 *              badge transparansi sumber data, filter jenjang/periode, ekspor PNG/CSV,
 *              dan tampilan ramah cetak PDF untuk ke-8 halaman akreditasi LAMDIK.
 * Author: Jurusan PPB FIP UNM
 */

if (!defined('ABSPATH')) exit;

/* ========================================================================== */
/* 1. HELPER ROUTING & ENQUEUE ASET LOKAL (CONDITIONAL)                       */
/* ========================================================================== */

if (!function_exists('ppb_lamdik_get_public_route_slugs')) {
function ppb_lamdik_get_public_route_slugs() {
    return array(
        'dashboard'       => 'dashboard',
        'bkd'             => 'bkd',
        'tracer-study'    => 'tracer_study',
        'luaran'          => 'luaran',
        'keuangan'        => 'keuangan',
        'rekognisi-mitra' => 'rekognisi_mitra',
        'ami-ppepp'       => 'ami_ppepp',
        'capaian-studi'   => 'capaian_studi',
    );
}
}

if (!function_exists('ppb_lamdik_detect_virtual_slug')) {
function ppb_lamdik_detect_virtual_slug() {
    $req_path = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    // Hapus prefix subfolder WP jika ada
    $home_path = trim((string) parse_url(home_url('/'), PHP_URL_PATH), '/');
    if ($home_path !== '' && strpos($req_path, $home_path . '/') === 0) {
        $req_path = substr($req_path, strlen($home_path) + 1);
    }
    if (preg_match('#^akreditasi/([a-z0-9-]+)$#i', $req_path, $m)) {
        $sub = strtolower($m[1]);
        $routes = ppb_lamdik_get_public_route_slugs();
        if (isset($routes[$sub])) {
            return $sub;
        }
    }
    return '';
}
}

if (!function_exists('ppb_lamdik_enqueue_analytics_assets')) {
function ppb_lamdik_enqueue_analytics_assets() {
    static $enqueued = false;
    if ($enqueued) return;
    $enqueued = true;

    $base_url = plugin_dir_url(__DIR__ . '/bk-connect-core.php');
    $base_dir = __DIR__;

    $css_ver   = file_exists($base_dir . '/assets/css/ppb-lamdik-analytics.css') ? (string) filemtime($base_dir . '/assets/css/ppb-lamdik-analytics.css') : '1.0.0';
    $chart_ver = file_exists($base_dir . '/assets/js/vendor/chart.umd.min.js') ? '4.4.8' : '1.0.0';
    $js_ver    = file_exists($base_dir . '/assets/js/ppb-lamdik-charts.js') ? (string) filemtime($base_dir . '/assets/js/ppb-lamdik-charts.js') : '1.0.0';

    wp_enqueue_style('ppb-lamdik-analytics', $base_url . 'assets/css/ppb-lamdik-analytics.css', array(), $css_ver);
    wp_enqueue_script('ppb-chartjs-v4', $base_url . 'assets/js/vendor/chart.umd.min.js', array(), $chart_ver, true);
    wp_enqueue_script('ppb-lamdik-charts', $base_url . 'assets/js/ppb-lamdik-charts.js', array('ppb-chartjs-v4'), $js_ver, true);
}
}

add_action('wp_enqueue_scripts', function() {
    $vslug = ppb_lamdik_detect_virtual_slug();
    if ($vslug !== '') {
        ppb_lamdik_enqueue_analytics_assets();
        return;
    }
    $path = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    if (preg_match('#(?:^|/)(akreditasi|kemahasiswaan/(?:alumni|statistik|prestasi|karya|penerimaan)|akademik/statistik|profil(?:/(?:struktur|dosen|kerjasama-tridharma|kepakaran-dosen|buku-dosen))?|mis-pnbp|jurnal-bk|survei)(?:/|$)#i', $path)) {
        ppb_lamdik_enqueue_analytics_assets();
    }
}, 20);

/* ========================================================================== */
/* 2. KOMPONEN UI BERSAMA (SUBNAV, BADGE, TOOLBAR, CHART CARD)                */
/* ========================================================================== */

if (!function_exists('ppb_lamdik_render_subnav')) {
function ppb_lamdik_render_subnav($active_slug = '') {
    $items = array(
        ''                => array('label' => '9 Kriteria & Eviden', 'url' => '/akreditasi/', 'icon' => '🏅'),
        'dashboard'       => array('label' => 'Dashboard DKPS',      'url' => '/akreditasi/dashboard/', 'icon' => '📊'),
        'bkd'             => array('label' => 'BKD / EWMP',          'url' => '/akreditasi/bkd/', 'icon' => '👨‍🏫'),
        'tracer-study'    => array('label' => 'Tracer Study',        'url' => '/akreditasi/tracer-study/', 'icon' => '🎯'),
        'luaran'          => array('label' => 'Luaran & Inovasi',    'url' => '/akreditasi/luaran/', 'icon' => '📚'),
        'keuangan'        => array('label' => 'Keuangan',            'url' => '/akreditasi/keuangan/', 'icon' => '💰'),
        'rekognisi-mitra' => array('label' => 'Rekognisi & Mitra',   'url' => '/akreditasi/rekognisi-mitra/', 'icon' => '🤝'),
        'ami-ppepp'       => array('label' => 'AMI & PPEPP',         'url' => '/akreditasi/ami-ppepp/', 'icon' => '🛡️'),
        'capaian-studi'   => array('label' => 'Capaian Studi & CPL', 'url' => '/akreditasi/capaian-studi/', 'icon' => '🎓'),
        'sertifikat'      => array('label' => 'Sertifikat & SK',     'url' => '/akreditasi/sertifikat/', 'icon' => '📜'),
        'upm'             => array('label' => 'UPM / GPM',           'url' => '/akreditasi/upm/', 'icon' => '🏛️'),
    );

    ob_start();
    ?>
    <div class="ppb-la-subnav-wrap">
        <div class="ppb-la-container">
            <nav class="ppb-la-subnav" aria-label="Navigasi Akreditasi LAMDIK">
                <?php foreach ($items as $slug => $it) :
                    $is_act = ($active_slug === $slug);
                ?>
                    <a href="<?php echo esc_url(home_url($it['url'])); ?>" class="<?php echo $is_act ? 'is-active' : ''; ?>">
                        <span><?php echo esc_html($it['icon']); ?></span>
                        <span><?php echo esc_html($it['label']); ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
}

if (!function_exists('ppb_lamdik_render_source_banner')) {
function ppb_lamdik_render_source_banner($eff) {
    $variant = $eff['badge_variant'] ?? 'success';
    $label   = $eff['badge_label'] ?? 'Aktual Sistem';
    $updated = $eff['updated_at'] ?? '';
    $note    = $eff['note_public'] ?? '';
    $refs    = !empty($eff['source_refs']) ? implode(' · ', $eff['source_refs']) : '';

    $icon = ($variant === 'success') ? '✅' : (($variant === 'warning') ? '📌' : (($variant === 'info') ? '📈' : '📝'));
    ob_start();
    ?>
    <div class="ppb-la-source-banner is-<?php echo esc_attr($variant); ?>">
        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:10px;">
            <span class="ppb-la-badge ppb-la-badge-<?php echo esc_attr($variant); ?>"><?php echo esc_html($icon . ' ' . $label); ?></span>
            <?php if ($note !== '') : ?>
                <span><?php echo esc_html($note); ?></span>
            <?php elseif (!empty($eff['is_draft_seed'])) : ?>
                <span>Sebagian metrik masih menggunakan data contoh awal. Admin dapat menggantinya via WP Admin, Excel, atau Google Sheet.</span>
            <?php elseif ($refs !== '') : ?>
                <span style="opacity:.88;font-size:12px;">Sumber: <?php echo esc_html($refs); ?></span>
            <?php endif; ?>
        </div>
        <div style="display:flex;align-items:center;gap:10px;font-size:11.5px;opacity:.9;">
            <?php if ($updated !== '') : ?>
                <span class="ppb-la-mono">Update: <?php echo esc_html($updated); ?></span>
            <?php endif; ?>
            <?php if (function_exists('current_user_can') && current_user_can('manage_options')) : ?>
                <a href="<?php echo esc_url(admin_url('admin.php?page=ppb-lamdik-data-center&tab=editor&sel_module=' . rawurlencode($eff['module'] ?? 'dashboard'))); ?>" class="ppb-la-btn ppb-la-btn-sm ppb-la-no-print">✏️ Atur Data (Admin)</a>
            <?php endif; ?>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
}

if (!function_exists('ppb_lamdik_render_chart_card')) {
function ppb_lamdik_render_chart_card($id, $title, $desc, $chart_cfg, $box_class = '') {
    $json = esc_attr(wp_json_encode($chart_cfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    ob_start();
    ?>
    <div class="ppb-la-card">
        <div class="ppb-la-card-header">
            <div>
                <h3 class="ppb-la-card-title"><?php echo esc_html($title); ?></h3>
                <?php if ($desc !== '') : ?><p class="ppb-la-card-desc"><?php echo esc_html($desc); ?></p><?php endif; ?>
            </div>
            <button type="button" class="ppb-la-btn ppb-la-btn-sm ppb-la-no-print" data-la-download-png="<?php echo esc_attr($id); ?>" data-la-filename="<?php echo esc_attr($id); ?>">🖼 PNG</button>
        </div>
        <div class="ppb-la-card-body">
            <div class="ppb-la-chart-box <?php echo esc_attr($box_class); ?>">
                <canvas id="<?php echo esc_attr($id); ?>" data-la-chart="<?php echo $json; ?>"></canvas>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
}

/* ========================================================================== */
/* 3. RINGKASAN MINI UNTUK HUB /akreditasi/ & /akreditasi/upm/                */
/* ========================================================================== */

if (!function_exists('ppb_lamdik_render_hub_summary_card')) {
function ppb_lamdik_render_hub_summary_card() {
    if (!function_exists('ppb_lamdik_get_effective_module_data')) return '';
    ppb_lamdik_enqueue_analytics_assets();
    $dash = ppb_lamdik_get_effective_module_data('dashboard', 'all');
    $ami  = ppb_lamdik_get_effective_module_data('ami_ppepp', 'all');
    $ts   = ppb_lamdik_get_effective_module_data('tracer_study', 'all');
    $bkd  = ppb_lamdik_get_effective_module_data('bkd', 'all');
    $ev   = (float) ($dash['metrics']['eviden_terisi_pct'] ?? 0);
    ob_start();
    ?>
    <div class="ppb-la-card" style="margin:0 0 26px;border:1.5px solid #D4E3D8;">
        <div class="ppb-la-card-header" style="background:#FAF8F5;">
            <div>
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:4px;">
                    <span class="ppb-la-badge ppb-la-badge-primary">DKPS 3.0 &amp; Analitik</span>
                    <span class="ppb-la-badge ppb-la-badge-<?php echo esc_attr($dash['badge_variant']); ?>"><?php echo esc_html($dash['badge_label']); ?></span>
                </div>
                <h3 class="ppb-la-card-title">Ringkasan Grafis Kinerja Akreditasi LAMDIK</h3>
                <p class="ppb-la-card-desc">Akses visualisasi interaktif BKD/EWMP, Tracer Study, Luaran, Keuangan, Rekognisi, AMI/PPEPP &amp; CPL.</p>
            </div>
            <a href="<?php echo esc_url(home_url('/akreditasi/dashboard/')); ?>" class="ppb-la-btn ppb-la-btn-gold">📊 Buka Dashboard Lengkap &rarr;</a>
        </div>
        <div class="ppb-la-card-body">
            <div class="ppb-la-kpi-grid" style="margin-bottom:14px;">
                <div class="ppb-la-kpi-card" style="box-shadow:none;">
                    <span class="ppb-la-kpi-label">Kesiapan Eviden</span>
                    <span class="ppb-la-kpi-value"><?php echo number_format($ev, 1, ',', '.'); ?>%</span>
                </div>
                <div class="ppb-la-kpi-card" style="box-shadow:none;">
                    <span class="ppb-la-kpi-label">Rata-rata SKS BKD</span>
                    <span class="ppb-la-kpi-value"><?php echo number_format((float) ($bkd['metrics']['rata_sks_ewmp'] ?? 0), 1, ',', '.'); ?> SKS</span>
                </div>
                <div class="ppb-la-kpi-card" style="box-shadow:none;">
                    <span class="ppb-la-kpi-label">Response Rate Tracer</span>
                    <span class="ppb-la-kpi-value"><?php echo number_format((float) ($ts['metrics']['response_rate_pct'] ?? 0), 1, ',', '.'); ?>%</span>
                </div>
                <div class="ppb-la-kpi-card" style="box-shadow:none;">
                    <span class="ppb-la-kpi-label">Skor AMI Rata-rata</span>
                    <span class="ppb-la-kpi-value"><?php echo number_format((float) ($ami['metrics']['rata_skor_ami'] ?? 0), 2, ',', '.'); ?> / 4</span>
                </div>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:8px;">
                <a href="<?php echo esc_url(home_url('/akreditasi/bkd/')); ?>" class="ppb-la-btn ppb-la-btn-sm">👨‍🏫 BKD / EWMP</a>
                <a href="<?php echo esc_url(home_url('/akreditasi/tracer-study/')); ?>" class="ppb-la-btn ppb-la-btn-sm">🎯 Tracer Study</a>
                <a href="<?php echo esc_url(home_url('/akreditasi/luaran/')); ?>" class="ppb-la-btn ppb-la-btn-sm">📚 Luaran &amp; Inovasi</a>
                <a href="<?php echo esc_url(home_url('/akreditasi/keuangan/')); ?>" class="ppb-la-btn ppb-la-btn-sm">💰 Keuangan</a>
                <a href="<?php echo esc_url(home_url('/akreditasi/rekognisi-mitra/')); ?>" class="ppb-la-btn ppb-la-btn-sm">🤝 Rekognisi &amp; Mitra</a>
                <a href="<?php echo esc_url(home_url('/akreditasi/ami-ppepp/')); ?>" class="ppb-la-btn ppb-la-btn-sm">🛡️ AMI &amp; PPEPP</a>
                <a href="<?php echo esc_url(home_url('/akreditasi/capaian-studi/')); ?>" class="ppb-la-btn ppb-la-btn-sm">🎓 Capaian Studi &amp; CPL</a>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
}

if (!function_exists('ppb_lamdik_render_upm_ami_block')) {
function ppb_lamdik_render_upm_ami_block() {
    if (!function_exists('ppb_lamdik_get_effective_module_data')) return '';
    ppb_lamdik_enqueue_analytics_assets();
    $ami = ppb_lamdik_get_effective_module_data('ami_ppepp', 'all');
    $m   = $ami['metrics'];
    $sk  = $ami['breakdown']['skor_by_k'] ?? array();
    $radar_cfg = array(
        'kind' => 'radar', 'min' => 0, 'max' => 4,
        'labels' => array('K1', 'K2', 'K3', 'K4', 'K5', 'K6', 'K7', 'K8', 'K9'),
        'datasets' => array(
            array('label' => 'Skor AMI', 'data' => array(
                $sk['K1'] ?? 3.6, $sk['K2'] ?? 3.6, $sk['K3'] ?? 3.6, $sk['K4'] ?? 3.6,
                $sk['K5'] ?? 3.5, $sk['K6'] ?? 3.7, $sk['K7'] ?? 3.6, $sk['K8'] ?? 3.55, $sk['K9'] ?? 3.7
            ), 'borderColor' => '#0D3B22', 'backgroundColor' => 'rgba(13,59,34,0.18)', 'borderWidth' => 2),
        ),
    );
    ob_start();
    ?>
    <section class="ppb-la-container" style="margin:24px auto 40px;">
        <div class="ppb-la-card">
            <div class="ppb-la-card-header">
                <div>
                    <span class="ppb-la-badge ppb-la-badge-<?php echo esc_attr($ami['badge_variant']); ?>"><?php echo esc_html($ami['badge_label']); ?></span>
                    <h3 class="ppb-la-card-title" style="margin-top:6px;">Ringkasan Audit Mutu Internal (AMI) &amp; Siklus PPEPP</h3>
                    <p class="ppb-la-card-desc">Rata-rata Skor AMI: <strong><?php echo number_format((float) $m['rata_skor_ami'], 2, ',', '.'); ?> / 4.00</strong> · Progres RTL: <strong><?php echo number_format((float) $m['tindak_lanjut_pct'], 1, ',', '.'); ?>%</strong> · IKM GPM: <strong><?php echo number_format((float) $m['ikm_skor'], 2, ',', '.'); ?></strong></p>
                </div>
                <a href="<?php echo esc_url(home_url('/akreditasi/ami-ppepp/')); ?>" class="ppb-la-btn ppb-la-btn-primary">Buka Detail AMI &amp; PPEPP &rarr;</a>
            </div>
            <div class="ppb-la-card-body">
                <div class="ppb-la-chart-box"><canvas id="la_upm_radar" data-la-chart="<?php echo esc_attr(wp_json_encode($radar_cfg)); ?>"></canvas></div>
            </div>
        </div>
    </section>
    <?php
    return ob_get_clean();
}
}

/* ========================================================================== */
/* 4. RENDERER 8 HALAMAN PUBLIK LAMDIK IAPSK 3.0                              */
/* ========================================================================== */

if (!function_exists('ppb_lamdik_render_analytics_page')) {
function ppb_lamdik_render_analytics_page($route_slug = 'dashboard') {
    ppb_lamdik_enqueue_analytics_assets();
    $routes = ppb_lamdik_get_public_route_slugs();
    if (!isset($routes[$route_slug])) $route_slug = 'dashboard';
    $mkey = $routes[$route_slug];

    $modules   = ppb_lamdik_get_module_registry();
    $mmeta     = $modules[$mkey];
    $prodi_map = ppb_lamdik_get_prodi_map();
    $cfg       = ppb_lamdik_get_analytics_config();
    $periods   = ppb_lamdik_get_all_periods();

    $active_unit = isset($_GET['jenjang']) ? ppb_lamdik_normalize_unit(wp_unslash($_GET['jenjang']), true) : 'all';
    $eff   = ppb_lamdik_get_effective_module_data($mkey, $active_unit);
    $m     = $eff['metrics'];
    $bench = $eff['benchmarks'];

    ob_start();
    ?>
    <div class="ppb-la-page">
        <section class="ppb-la-hero">
            <div class="ppb-la-container">
                <div class="ppb-la-kicker">LAMDIK IAPSK 3.0 &middot; <?php echo esc_html($mmeta['kriteria']); ?> &middot; Tahun TS <?php echo esc_html($cfg['ts_label']); ?></div>
                <h1 class="ppb-la-title"><?php echo esc_html($mmeta['icon'] . ' ' . $mmeta['title']); ?></h1>
                <p class="ppb-la-subtitle"><?php echo esc_html($mmeta['desc']); ?></p>
            </div>
        </section>

        <?php echo ppb_lamdik_render_subnav($route_slug); ?>

        <div class="ppb-la-body">
            <div class="ppb-la-container">
                <?php echo ppb_lamdik_render_source_banner($eff); ?>

                <!-- Toolbar Filter & Aksi -->
                <div class="ppb-la-toolbar ppb-la-no-print">
                    <div class="ppb-la-filter-group">
                        <label style="font-size:12px;font-weight:700;color:#475569;">Filter Jenjang:</label>
                        <select class="ppb-la-select" data-la-unit-nav="1">
                            <option value="all" <?php selected($active_unit, 'all'); ?>>Semua Jenjang (Jurusan PPB)</option>
                            <?php foreach ($prodi_map as $ps => $pm) : ?>
                                <option value="<?php echo esc_attr($ps); ?>" <?php selected($active_unit, $ps); ?>><?php echo esc_html(($pm['kode'] ?? strtoupper($ps)) . ' — ' . ($pm['nama'] ?? '')); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="ppb-la-badge ppb-la-badge-muted ppb-la-mono">Periode: <?php echo esc_html($periods['TS-2']['year_label'] . ' → ' . $periods['TS']['year_label']); ?></span>
                    </div>
                    <div class="ppb-la-filter-group">
                        <button type="button" class="ppb-la-btn" data-la-download-csv="ppb-la-main-table" data-la-filename="lamdik-<?php echo esc_attr($route_slug . '-' . $active_unit); ?>">⬇ Unduh CSV</button>
                        <button type="button" class="ppb-la-btn ppb-la-btn-primary" data-la-print="1">🖨 Cetak / Simpan PDF</button>
                    </div>
                </div>

                <?php
                /* -------- ISI SPESIFIK PER MODUL -------- */
                switch ($mkey) {
                    case 'dashboard':
                        $bkd = ppb_lamdik_get_effective_module_data('bkd', $active_unit);
                        $ts  = ppb_lamdik_get_effective_module_data('tracer_study', $active_unit);
                        $lua = ppb_lamdik_get_effective_module_data('luaran', $active_unit);
                        $cs  = ppb_lamdik_get_effective_module_data('capaian_studi', $active_unit);
                        $ami = ppb_lamdik_get_effective_module_data('ami_ppepp', $active_unit);
                        ?>
                        <div class="ppb-la-grid-4">
                            <?php
                            echo ppb_lamdik_render_chart_card('la_dash_g1', 'Eviden Drive K1–K9', 'Kelengkapan folder eviden', array('kind' => 'gauge', 'value' => (float) $m['eviden_terisi_pct'], 'max' => 100, 'target' => (float) $bench['ami_tindak_lanjut_min_pct'], 'suffix' => '%'), 'is-gauge');
                            echo ppb_lamdik_render_chart_card('la_dash_g2', 'Response Rate Tracer', 'Standar minimal ≥ ' . $bench['ts_response_rate_min'] . '%', array('kind' => 'gauge', 'value' => (float) $ts['metrics']['response_rate_pct'], 'max' => 100, 'target' => (float) $bench['ts_response_rate_min'], 'suffix' => '%'), 'is-gauge');
                            echo ppb_lamdik_render_chart_card('la_dash_g3', 'Rata-rata SKS BKD', 'Rentang ideal ' . $bench['bkd_min_sks'] . '–' . $bench['bkd_max_sks'] . ' SKS', array('kind' => 'gauge', 'value' => (float) $bkd['metrics']['rata_sks_ewmp'], 'max' => 20, 'target' => (float) $bench['bkd_min_sks'], 'suffix' => ' SKS'), 'is-gauge');
                            echo ppb_lamdik_render_chart_card('la_dash_g4', 'Kelulusan Tepat Waktu', 'Target ≥ ' . $bench['ktw_min_pct'] . '%', array('kind' => 'gauge', 'value' => (float) $cs['metrics']['ktw_pct'], 'max' => 100, 'target' => (float) $bench['ktw_min_pct'], 'suffix' => '%'), 'is-gauge');
                            ?>
                        </div>
                        <div class="ppb-la-grid-2">
                            <?php
                            echo ppb_lamdik_render_chart_card('la_dash_radar', 'Profil Skor 9 Kriteria (K1–K9)', 'Perbandingan capaian saat ini terhadap target unggul', array(
                                'kind' => 'radar', 'min' => 0, 'max' => 4,
                                'labels' => array('K1 Visi', 'K2 Tata Kelola', 'K3 Mhs', 'K4 Dosen', 'K5 Keuangan', 'K6 Pendidikan', 'K7 Riset', 'K8 PkM', 'K9 Mutu'),
                                'datasets' => array(
                                    array('label' => 'Capaian', 'data' => array($m['skor_k1'], $m['skor_k2'], $m['skor_k3'], $m['skor_k4'], $m['skor_k5'], $m['skor_k6'], $m['skor_k7'], $m['skor_k8'], $m['skor_k9']), 'borderColor' => '#0D3B22', 'backgroundColor' => 'rgba(13,59,34,0.18)', 'borderWidth' => 2),
                                    array('label' => 'Target', 'data' => array_fill(0, 9, (float) $bench['ami_skor_min']), 'borderColor' => '#F5B82E', 'backgroundColor' => 'rgba(245,184,46,0.08)', 'borderDash' => array(5, 4), 'borderWidth' => 2),
                                ),
                            ), 'is-tall');
                            echo ppb_lamdik_render_chart_card('la_dash_luaran', 'Ringkasan Luaran & Inovasi', 'Publikasi, penelitian, PkM, buku, prestasi & karya', array(
                                'kind' => 'bar',
                                'labels' => array('Scopus', 'SINTA', 'Penelitian', 'PkM', 'Buku', 'Prestasi Mhs', 'Karya Mhs'),
                                'datasets' => array(
                                    array('label' => 'Jumlah', 'data' => array($lua['metrics']['publikasi_scopus'], $lua['metrics']['publikasi_sinta'], $lua['metrics']['jumlah_penelitian'], $lua['metrics']['jumlah_pkm'], $lua['metrics']['jumlah_buku'], $lua['metrics']['prestasi_mhs'], $lua['metrics']['karya_inovasi_mhs']), 'backgroundColor' => array('#0D3B22', '#059669', '#2563EB', '#0D9488', '#7C3AED', '#F5B82E', '#D97706'), 'borderRadius' => 6),
                                ),
                            ), 'is-tall');
                            ?>
                        </div>
                        <div class="ppb-la-card">
                            <div class="ppb-la-card-header"><h3 class="ppb-la-card-title">Status Sumber Data &amp; Ringkasan 8 Modul LAMDIK</h3></div>
                            <div class="ppb-la-card-body">
                                <div class="ppb-la-table-wrap">
                                    <table class="ppb-la-table" id="ppb-la-main-table">
                                        <thead><tr><th>Modul</th><th>Kriteria</th><th>Sumber Data Aktif</th><th>Tanggal Update</th><th>Halaman Detail</th></tr></thead>
                                        <tbody>
                                            <?php foreach ($modules as $mk_r => $mm_r) :
                                                $em = ppb_lamdik_get_effective_module_data($mk_r, $active_unit);
                                            ?>
                                                <tr>
                                                    <td><strong><?php echo esc_html($mm_r['icon'] . ' ' . $mm_r['title']); ?></strong></td>
                                                    <td class="ppb-la-mono"><?php echo esc_html($mm_r['kriteria']); ?></td>
                                                    <td><span class="ppb-la-badge ppb-la-badge-<?php echo esc_attr($em['badge_variant']); ?>"><?php echo esc_html($em['badge_label']); ?></span></td>
                                                    <td class="ppb-la-mono"><?php echo esc_html($em['updated_at'] ?: '—'); ?></td>
                                                    <td><a href="<?php echo esc_url(home_url('/akreditasi/' . $mm_r['slug'] . '/')); ?>" class="ppb-la-btn ppb-la-btn-sm">Buka &rarr;</a></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <?php
                        break;

                    case 'bkd':
                        $recs = $eff['records'];
                        $dh   = $eff['breakdown']['dharma_totals'] ?? array();
                        $bar_labels = array(); $s_ajar = array(); $s_bimb = array(); $s_pen = array(); $s_pkm = array(); $s_pnj = array();
                        foreach (array_slice($recs, 0, 12) as $r) {
                            $bar_labels[] = wp_trim_words($r['nama_dosen'] ?? 'Dosen', 3, '');
                            $s_ajar[] = (float) ($r['sks_pengajaran'] ?? 0);
                            $s_bimb[] = (float) ($r['sks_pembimbingan'] ?? 0);
                            $s_pen[]  = (float) ($r['sks_penelitian'] ?? 0);
                            $s_pkm[]  = (float) ($r['sks_pkm'] ?? 0);
                            $s_pnj[]  = (float) ($r['sks_penunjang'] ?? 0);
                        }
                        ?>
                        <div class="ppb-la-kpi-grid">
                            <div class="ppb-la-kpi-card"><span class="ppb-la-kpi-label">Jumlah DTPS (Tercatat)</span><span class="ppb-la-kpi-value"><?php echo (int) $m['jumlah_dtps']; ?></span><span class="ppb-la-kpi-sub">Dosen tetap terdata BKD</span></div>
                            <div class="ppb-la-kpi-card"><span class="ppb-la-kpi-label">Rata-rata SKS EWMP</span><span class="ppb-la-kpi-value"><?php echo number_format((float) $m['rata_sks_ewmp'], 2, ',', '.'); ?></span><span class="ppb-la-kpi-sub">Standar <?php echo $bench['bkd_min_sks'] . '–' . $bench['bkd_max_sks']; ?> SKS</span></div>
                            <div class="ppb-la-kpi-card"><span class="ppb-la-kpi-label">Memenuhi BKD</span><span class="ppb-la-kpi-value"><?php echo number_format((float) $m['persen_memenuhi_bkd'], 1, ',', '.'); ?>%</span><span class="ppb-la-kpi-sub">Berada di rentang ideal</span></div>
                            <div class="ppb-la-kpi-card"><span class="ppb-la-kpi-label">Rasio Mhs : DTPS</span><span class="ppb-la-kpi-value">1 : <?php echo number_format((float) $m['rasio_dtps_mhs'], 1, ',', '.'); ?></span><span class="ppb-la-kpi-sub">Batas maks 1 : <?php echo $bench['rasio_dtps_mhs_max']; ?></span></div>
                        </div>
                        <div class="ppb-la-grid-2">
                            <?php
                            echo ppb_lamdik_render_chart_card('la_bkd_stack', 'Komposisi SKS EWMP per Dosen', 'Stacked bar beban pengajaran, bimbingan, riset, PkM & penunjang', array(
                                'kind' => 'bar', 'stacked' => true, 'labels' => $bar_labels,
                                'targetLine' => array('value' => (float) $bench['bkd_min_sks'], 'label' => 'Min ' . $bench['bkd_min_sks'] . ' SKS', 'color' => '#DC2626'),
                                'datasets' => array(
                                    array('label' => 'Pengajaran', 'data' => $s_ajar, 'backgroundColor' => '#0D3B22'),
                                    array('label' => 'Pembimbingan', 'data' => $s_bimb, 'backgroundColor' => '#059669'),
                                    array('label' => 'Penelitian', 'data' => $s_pen, 'backgroundColor' => '#2563EB'),
                                    array('label' => 'PkM', 'data' => $s_pkm, 'backgroundColor' => '#F5B82E'),
                                    array('label' => 'Penunjang', 'data' => $s_pnj, 'backgroundColor' => '#94A3B8'),
                                ),
                            ), 'is-tall');
                            echo ppb_lamdik_render_chart_card('la_bkd_dharma', 'Proporsi Beban Total per Dharma', 'Distribusi akumulasi SKS tridharma', array(
                                'kind' => 'doughnut',
                                'labels' => array('Pengajaran', 'Pembimbingan', 'Penelitian', 'PkM', 'Penunjang'),
                                'datasets' => array(array('data' => array($dh['pengajaran'] ?? 0, $dh['pembimbingan'] ?? 0, $dh['penelitian'] ?? 0, $dh['pkm'] ?? 0, $dh['penunjang'] ?? 0), 'backgroundColor' => array('#0D3B22', '#059669', '#2563EB', '#F5B82E', '#94A3B8'))),
                            ), 'is-tall');
                            ?>
                        </div>
                        <div class="ppb-la-card">
                            <div class="ppb-la-card-header"><h3 class="ppb-la-card-title">Tabel Rincian BKD / EWMP Dosen</h3></div>
                            <div class="ppb-la-card-body">
                                <div class="ppb-la-table-wrap">
                                    <table class="ppb-la-table" id="ppb-la-main-table">
                                        <thead><tr><th>Nama Dosen</th><th>Jenjang</th><th>Periode</th><th>Jabfung</th><th>Ajar</th><th>Bimb</th><th>Riset</th><th>PkM</th><th>Penunjang</th><th>Total SKS</th><th>Mhs Bimb</th><th>Simpulan</th></tr></thead>
                                        <tbody>
                                            <?php foreach ($recs as $r) :
                                                $simp = strtoupper((string) ($r['simpulan_bkd'] ?? 'M'));
                                                $scls = ($simp === 'M') ? 'ppb-la-badge-success' : 'ppb-la-badge-warning';
                                            ?>
                                                <tr data-unit="<?php echo esc_attr($r['unit'] ?? 'all'); ?>" data-periode="<?php echo esc_attr($r['periode'] ?? 'TS'); ?>">
                                                    <td><strong><?php echo esc_html($r['nama_dosen'] ?? ''); ?></strong></td>
                                                    <td class="ppb-la-mono"><?php echo esc_html(strtoupper($r['unit'] ?? '')); ?></td>
                                                    <td class="ppb-la-mono"><?php echo esc_html($r['periode'] ?? 'TS'); ?></td>
                                                    <td><?php echo esc_html($r['jabatan_fungsional'] ?? ''); ?></td>
                                                    <td><?php echo number_format((float) ($r['sks_pengajaran'] ?? 0), 1); ?></td>
                                                    <td><?php echo number_format((float) ($r['sks_pembimbingan'] ?? 0), 1); ?></td>
                                                    <td><?php echo number_format((float) ($r['sks_penelitian'] ?? 0), 1); ?></td>
                                                    <td><?php echo number_format((float) ($r['sks_pkm'] ?? 0), 1); ?></td>
                                                    <td><?php echo number_format((float) ($r['sks_penunjang'] ?? 0), 1); ?></td>
                                                    <td><strong><?php echo number_format((float) ($r['total_sks'] ?? 0), 2); ?></strong></td>
                                                    <td><?php echo (int) ($r['jumlah_mhs_bimbingan'] ?? 0); ?></td>
                                                    <td><span class="ppb-la-badge <?php echo $scls; ?>"><?php echo esc_html($simp); ?></span></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <?php
                        break;

                    case 'tracer_study':
                        $prof = $eff['breakdown']['profesi'] ?? array();
                        $asp  = $eff['breakdown']['aspek_kepuasan'] ?? array();
                        $ser  = $eff['series'];
                        $recs = $eff['records'];
                        ?>
                        <div class="ppb-la-kpi-grid">
                            <div class="ppb-la-kpi-card"><span class="ppb-la-kpi-label">Response Rate</span><span class="ppb-la-kpi-value"><?php echo number_format((float) $m['response_rate_pct'], 1, ',', '.'); ?>%</span><span class="ppb-la-kpi-sub">Standar ≥ <?php echo $bench['ts_response_rate_min']; ?>%</span></div>
                            <div class="ppb-la-kpi-card"><span class="ppb-la-kpi-label">Tunggu &lt; 3 Bulan</span><span class="ppb-la-kpi-value"><?php echo number_format((float) $m['tunggu_lt_3bln_pct'], 1, ',', '.'); ?>%</span><span class="ppb-la-kpi-sub">Rata-rata <?php echo number_format((float) $m['rata_waktu_tunggu_bln'], 1, ',', '.'); ?> bulan</span></div>
                            <div class="ppb-la-kpi-card"><span class="ppb-la-kpi-label">Keselarasan Tinggi</span><span class="ppb-la-kpi-value"><?php echo number_format((float) $m['keselarasan_tinggi_pct'], 1, ',', '.'); ?>%</span><span class="ppb-la-kpi-sub">Target ≥ <?php echo $bench['ts_keselarasan_min']; ?>%</span></div>
                            <div class="ppb-la-kpi-card"><span class="ppb-la-kpi-label">Kepuasan Pengguna</span><span class="ppb-la-kpi-value"><?php echo number_format((float) $m['kepuasan_pengguna_sangat_baik'], 1, ',', '.'); ?>%</span><span class="ppb-la-kpi-sub">Kategori Sangat Baik</span></div>
                        </div>
                        <div class="ppb-la-grid-2">
                            <?php
                            echo ppb_lamdik_render_chart_card('la_ts_tren', 'Tren Indikator Tracer Study (TS-2 s.d. TS)', 'Response rate, keselarasan & kepuasan pengguna lulusan', array(
                                'kind' => 'line', 'suggestedMax' => 100, 'labels' => $ser['labels'] ?? array(),
                                'datasets' => array(
                                    array('label' => 'Response Rate (%)', 'data' => $ser['response'] ?? array(), 'borderColor' => '#0D3B22', 'backgroundColor' => 'rgba(13,59,34,0.1)', 'tension' => 0.35, 'fill' => true),
                                    array('label' => 'Keselarasan (%)', 'data' => $ser['keselarasan'] ?? array(), 'borderColor' => '#2563EB', 'tension' => 0.35),
                                    array('label' => 'Kepuasan (%)', 'data' => $ser['kepuasan'] ?? array(), 'borderColor' => '#F5B82E', 'tension' => 0.35),
                                ),
                            ));
                            echo ppb_lamdik_render_chart_card('la_ts_profesi', 'Sebaran Profesi Alumni', 'Distribusi lapangan pekerjaan lulusan', array(
                                'kind' => 'doughnut',
                                'labels' => array_column($prof, 'label'),
                                'datasets' => array(array('data' => array_column($prof, 'pct'), 'backgroundColor' => array('#0D3B22', '#059669', '#2563EB', '#7C3AED', '#F5B82E'))),
                            ));
                            echo ppb_lamdik_render_chart_card('la_ts_tunggu', 'Distribusi Waktu Tunggu Kerja', 'Proporsi lulusan berdasarkan masa tunggu pertama', array(
                                'kind' => 'bar', 'suggestedMax' => 100,
                                'labels' => array('< 3 Bulan', '3–6 Bulan', '> 6 Bulan'),
                                'datasets' => array(array('label' => 'Persentase Lulusan (%)', 'data' => array($m['tunggu_lt_3bln_pct'], $m['tunggu_3_6bln_pct'], $m['tunggu_gt_6bln_pct']), 'backgroundColor' => array('#059669', '#2563EB', '#94A3B8'), 'borderRadius' => 8)),
                            ));
                            echo ppb_lamdik_render_chart_card('la_ts_radar', 'Penilaian Kompetensi oleh Pengguna Lulusan', 'Skor sangat baik (%) pada 5 aspek utama', array(
                                'kind' => 'radar', 'min' => 0, 'max' => 100,
                                'labels' => array_keys($asp),
                                'datasets' => array(array('label' => 'Sangat Baik (%)', 'data' => array_values($asp), 'borderColor' => '#0D3B22', 'backgroundColor' => 'rgba(13,59,34,0.2)', 'borderWidth' => 2)),
                            ));
                            ?>
                        </div>
                        <div class="ppb-la-card">
                            <div class="ppb-la-card-header"><h3 class="ppb-la-card-title">Riwayat Tracer Study (TS-2 s.d. TS)</h3></div>
                            <div class="ppb-la-card-body">
                                <div class="ppb-la-table-wrap">
                                    <table class="ppb-la-table" id="ppb-la-main-table">
                                        <thead><tr><th>Jenjang</th><th>Periode</th><th>Thn Lulus</th><th>Lulusan</th><th>Responden</th><th>Resp. Rate</th><th>&lt;3 Bln</th><th>Keselarasan</th><th>Kepuasan</th><th>Gaji (Jt)</th></tr></thead>
                                        <tbody>
                                            <?php foreach ($recs as $r) : ?>
                                                <tr>
                                                    <td class="ppb-la-mono"><?php echo esc_html(strtoupper($r['unit'] ?? '')); ?></td>
                                                    <td class="ppb-la-mono"><?php echo esc_html($r['periode'] ?? ''); ?></td>
                                                    <td><?php echo (int) ($r['tahun_lulus'] ?? 0); ?></td>
                                                    <td><?php echo (int) ($r['jumlah_lulusan'] ?? 0); ?></td>
                                                    <td><?php echo (int) ($r['jumlah_responden'] ?? 0); ?></td>
                                                    <td><?php echo number_format((float) ($r['response_rate_pct'] ?? 0), 1); ?>%</td>
                                                    <td><?php echo number_format((float) ($r['tunggu_lt_3bln_pct'] ?? 0), 1); ?>%</td>
                                                    <td><?php echo number_format((float) ($r['keselarasan_tinggi_pct'] ?? 0), 1); ?>%</td>
                                                    <td><?php echo number_format((float) ($r['kepuasan_pengguna_sangat_baik_pct'] ?? 0), 1); ?>%</td>
                                                    <td>Rp <?php echo number_format((float) ($r['gaji_rata_juta'] ?? 0), 1); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <?php
                        break;

                    case 'luaran':
                        $ser = $eff['series'];
                        $pt  = $eff['breakdown']['prestasi_tingkat'] ?? array();
                        ?>
                        <div class="ppb-la-kpi-grid">
                            <div class="ppb-la-kpi-card"><span class="ppb-la-kpi-label">Publikasi Scopus / WoS</span><span class="ppb-la-kpi-value"><?php echo (int) $m['publikasi_scopus']; ?></span><span class="ppb-la-kpi-sub"><?php echo number_format((float) $m['scopus_per_dtps'], 2); ?> / DTPS</span></div>
                            <div class="ppb-la-kpi-card"><span class="ppb-la-kpi-label">Publikasi SINTA 1–6</span><span class="ppb-la-kpi-value"><?php echo (int) $m['publikasi_sinta']; ?></span><span class="ppb-la-kpi-sub"><?php echo number_format((float) $m['sinta_per_dtps'], 2); ?> / DTPS</span></div>
                            <div class="ppb-la-kpi-card"><span class="ppb-la-kpi-label">Penelitian &amp; PkM</span><span class="ppb-la-kpi-value"><?php echo (int) ($m['jumlah_penelitian'] + $m['jumlah_pkm']); ?></span><span class="ppb-la-kpi-sub"><?php echo (int) $m['jumlah_penelitian']; ?> Riset · <?php echo (int) $m['jumlah_pkm']; ?> PkM</span></div>
                            <div class="ppb-la-kpi-card"><span class="ppb-la-kpi-label">Prestasi &amp; Karya Mhs</span><span class="ppb-la-kpi-value"><?php echo (int) ($m['prestasi_mhs'] + $m['karya_inovasi_mhs']); ?></span><span class="ppb-la-kpi-sub"><?php echo (int) $m['prestasi_mhs']; ?> Prestasi · <?php echo (int) $m['karya_inovasi_mhs']; ?> Karya</span></div>
                        </div>
                        <div class="ppb-la-grid-2">
                            <?php
                            echo ppb_lamdik_render_chart_card('la_luaran_tren', 'Tren Publikasi Ilmiah per Tahun', 'Berdasarkan data SINTA & Scopus dosen', array(
                                'kind' => 'bar', 'labels' => $ser['labels'] ?? array(),
                                'datasets' => array(
                                    array('label' => 'Scopus / WoS', 'data' => $ser['scopus'] ?? array(), 'backgroundColor' => '#0D3B22'),
                                    array('label' => 'SINTA 1–6', 'data' => $ser['sinta'] ?? array(), 'backgroundColor' => '#059669'),
                                    array('label' => 'Prosiding / Lain', 'data' => $ser['lain'] ?? array(), 'backgroundColor' => '#F5B82E'),
                                ),
                            ));
                            echo ppb_lamdik_render_chart_card('la_luaran_mhs', 'Prestasi Mahasiswa per Tingkat', 'Capaian kompetisi mahasiswa terdata', array(
                                'kind' => 'doughnut', 'labels' => array_keys($pt),
                                'datasets' => array(array('data' => array_values($pt), 'backgroundColor' => array('#0D3B22', '#2563EB', '#F5B82E'))),
                            ));
                            ?>
                        </div>
                        <div class="ppb-la-card">
                            <div class="ppb-la-card-header"><h3 class="ppb-la-card-title">Rekapitulasi Indikator Produktivitas Luaran</h3></div>
                            <div class="ppb-la-card-body">
                                <div class="ppb-la-table-wrap">
                                    <table class="ppb-la-table" id="ppb-la-main-table">
                                        <thead><tr><th>Indikator Luaran</th><th>Nilai</th><th>Satuan</th><th>Tautan Sistem</th></tr></thead>
                                        <tbody>
                                            <tr><td>Publikasi Scopus / WoS</td><td><strong><?php echo (int) $m['publikasi_scopus']; ?></strong></td><td>artikel</td><td><a href="<?php echo esc_url(home_url('/profil/dosen/')); ?>">Direktori Dosen &rarr;</a></td></tr>
                                            <tr><td>Publikasi SINTA 1–6</td><td><strong><?php echo (int) $m['publikasi_sinta']; ?></strong></td><td>artikel</td><td><a href="<?php echo esc_url(home_url('/jurnal-bk/')); ?>">Jurnal BK &rarr;</a></td></tr>
                                            <tr><td>Prosiding / Google Scholar / Lain</td><td><strong><?php echo (int) $m['publikasi_lain']; ?></strong></td><td>artikel</td><td><a href="<?php echo esc_url(home_url('/profil/kepakaran-dosen/')); ?>">Kepakaran &rarr;</a></td></tr>
                                            <tr><td>Judul Penelitian</td><td><strong><?php echo (int) $m['jumlah_penelitian']; ?></strong></td><td>judul</td><td><a href="<?php echo esc_url(home_url('/mis-pnbp/')); ?>">MIS PNBP &rarr;</a></td></tr>
                                            <tr><td>Judul Pengabdian (PkM)</td><td><strong><?php echo (int) $m['jumlah_pkm']; ?></strong></td><td>judul</td><td><a href="<?php echo esc_url(home_url('/mis-pnbp/#pkm')); ?>">MIS PNBP PkM &rarr;</a></td></tr>
                                            <tr><td>Buku Ajar / Monograf</td><td><strong><?php echo (int) $m['jumlah_buku']; ?></strong></td><td>judul</td><td><a href="<?php echo esc_url(home_url('/profil/buku-dosen/')); ?>">Koleksi Buku &rarr;</a></td></tr>
                                            <tr><td>HKI / Paten / Hak Cipta</td><td><strong><?php echo (int) $m['jumlah_hki']; ?></strong></td><td>karya</td><td>—</td></tr>
                                            <tr><td>Prestasi Mahasiswa</td><td><strong><?php echo (int) $m['prestasi_mhs']; ?></strong></td><td>prestasi</td><td><a href="<?php echo esc_url(home_url('/kemahasiswaan/prestasi/')); ?>">Prestasi &rarr;</a></td></tr>
                                            <tr><td>Karya Inovasi Mahasiswa</td><td><strong><?php echo (int) $m['karya_inovasi_mhs']; ?></strong></td><td>karya</td><td><a href="<?php echo esc_url(home_url('/kemahasiswaan/karya/')); ?>">Karya &rarr;</a></td></tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <?php
                        break;

                    case 'keuangan':
                        $by_kat = $eff['breakdown']['by_kategori'] ?? array();
                        $by_smb = $eff['breakdown']['by_sumber'] ?? array();
                        $recs   = $eff['records'];
                        ?>
                        <div class="ppb-la-kpi-grid">
                            <div class="ppb-la-kpi-card"><span class="ppb-la-kpi-label">Total Pagu (TS)</span><span class="ppb-la-kpi-value" style="font-size:21px;">Rp <?php echo number_format((float) $m['total_pagu_rp'], 0, ',', '.'); ?></span></div>
                            <div class="ppb-la-kpi-card"><span class="ppb-la-kpi-label">Total Realisasi (TS)</span><span class="ppb-la-kpi-value" style="font-size:21px;">Rp <?php echo number_format((float) $m['total_realisasi_rp'], 0, ',', '.'); ?></span><span class="ppb-la-kpi-sub">Serapan <?php echo number_format((float) $m['serapan_pct'], 1, ',', '.'); ?>%</span></div>
                            <div class="ppb-la-kpi-card"><span class="ppb-la-kpi-label">Dana Riset / DTPS</span><span class="ppb-la-kpi-value" style="font-size:21px;">Rp <?php echo number_format((float) $m['dana_penelitian_dtps'], 0, ',', '.'); ?></span><span class="ppb-la-kpi-sub">Target ≥ Rp <?php echo number_format((float) $bench['dana_penelitian_dtps_min'], 0, ',', '.'); ?></span></div>
                            <div class="ppb-la-kpi-card"><span class="ppb-la-kpi-label">Dana PkM / DTPS</span><span class="ppb-la-kpi-value" style="font-size:21px;">Rp <?php echo number_format((float) $m['dana_pkm_dtps'], 0, ',', '.'); ?></span><span class="ppb-la-kpi-sub">Target ≥ Rp <?php echo number_format((float) $bench['dana_pkm_dtps_min'], 0, ',', '.'); ?></span></div>
                        </div>
                        <div class="ppb-la-grid-2">
                            <?php
                            echo ppb_lamdik_render_chart_card('la_keu_bar', 'Pagu vs Realisasi per Kategori (Juta Rp)', 'Perbandingan alokasi dan serapan anggaran TS', array(
                                'kind' => 'bar', 'labels' => array_keys($by_kat),
                                'datasets' => array(
                                    array('label' => 'Pagu (Jt Rp)', 'data' => array_map(function($x) { return round(($x['pagu'] ?? 0) / 1000000, 1); }, array_values($by_kat)), 'backgroundColor' => '#CBD5E1'),
                                    array('label' => 'Realisasi (Jt Rp)', 'data' => array_map(function($x) { return round(($x['realisasi'] ?? 0) / 1000000, 1); }, array_values($by_kat)), 'backgroundColor' => '#0D3B22'),
                                ),
                            ));
                            echo ppb_lamdik_render_chart_card('la_keu_sumber', 'Komposisi Sumber Dana Tridharma', 'Distribusi realisasi berdasarkan sumber', array(
                                'kind' => 'doughnut', 'labels' => array_map('strtoupper', array_keys($by_smb)),
                                'datasets' => array(array('data' => array_map(function($v) { return round($v / 1000000, 1); }, array_values($by_smb)), 'backgroundColor' => array('#0D3B22', '#059669', '#2563EB', '#F5B82E', '#7C3AED', '#94A3B8'))),
                            ));
                            ?>
                        </div>
                        <div class="ppb-la-card">
                            <div class="ppb-la-card-header"><h3 class="ppb-la-card-title">Rincian Anggaran &amp; Realisasi Tridharma</h3></div>
                            <div class="ppb-la-card-body">
                                <div class="ppb-la-table-wrap">
                                    <table class="ppb-la-table" id="ppb-la-main-table">
                                        <thead><tr><th>Periode</th><th>Kategori</th><th>Sumber Dana</th><th>Pagu (Rp)</th><th>Realisasi (Rp)</th><th>Serapan</th><th>Keterangan</th></tr></thead>
                                        <tbody>
                                            <?php foreach ($recs as $r) :
                                                $pg = (float) ($r['pagu_rp'] ?? 0); $rl = (float) ($r['realisasi_rp'] ?? 0);
                                            ?>
                                                <tr>
                                                    <td class="ppb-la-mono"><?php echo esc_html($r['periode'] ?? ''); ?></td>
                                                    <td><?php echo esc_html($r['kategori'] ?? ''); ?></td>
                                                    <td><span class="ppb-la-badge ppb-la-badge-muted"><?php echo esc_html(strtoupper($r['sumber_dana'] ?? '')); ?></span></td>
                                                    <td class="ppb-la-mono"><?php echo number_format($pg, 0, ',', '.'); ?></td>
                                                    <td class="ppb-la-mono"><?php echo number_format($rl, 0, ',', '.'); ?></td>
                                                    <td class="ppb-la-mono"><?php echo $pg > 0 ? number_format(($rl / $pg) * 100, 1) . '%' : '—'; ?></td>
                                                    <td><?php echo esc_html($r['keterangan'] ?? ''); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <?php
                        break;

                    case 'rekognisi_mitra':
                        $ser  = $eff['series'];
                        $bt   = $eff['breakdown']['by_tingkat'] ?? array();
                        $recs = $eff['records'];
                        ?>
                        <div class="ppb-la-kpi-grid">
                            <div class="ppb-la-kpi-card"><span class="ppb-la-kpi-label">Rekognisi Dosen</span><span class="ppb-la-kpi-value"><?php echo (int) $m['rekognisi_dosen']; ?></span></div>
                            <div class="ppb-la-kpi-card"><span class="ppb-la-kpi-label">Rekognisi Mahasiswa</span><span class="ppb-la-kpi-value"><?php echo (int) $m['rekognisi_mhs']; ?></span></div>
                            <div class="ppb-la-kpi-card"><span class="ppb-la-kpi-label">Praktisi Mengajar</span><span class="ppb-la-kpi-value"><?php echo (int) $m['praktisi_mengajar']; ?></span></div>
                            <div class="ppb-la-kpi-card"><span class="ppb-la-kpi-label">Kerjasama MoA/IA Aktif</span><span class="ppb-la-kpi-value"><?php echo (int) $m['kerjasama_aktif']; ?></span></div>
                        </div>
                        <div class="ppb-la-grid-2">
                            <?php
                            echo ppb_lamdik_render_chart_card('la_rek_tingkat', 'Sebaran Rekognisi & Mitra per Tingkat', 'Internasional, Nasional & Lokal', array(
                                'kind' => 'bar', 'horizontal' => true,
                                'labels' => array_map('ucfirst', array_keys($bt)),
                                'datasets' => array(array('label' => 'Jumlah', 'data' => array_values($bt), 'backgroundColor' => array('#0D3B22', '#2563EB', '#F5B82E'), 'borderRadius' => 6)),
                            ));
                            echo ppb_lamdik_render_chart_card('la_rek_tren', 'Aktivitas Rekognisi, Mitra & Praktisi per Periode', 'TS-2 s.d. TS', array(
                                'kind' => 'bar', 'labels' => $ser['labels'] ?? array(),
                                'datasets' => array(
                                    array('label' => 'Rekognisi', 'data' => $ser['rekognisi'] ?? array(), 'backgroundColor' => '#0D3B22'),
                                    array('label' => 'Kerjasama', 'data' => $ser['kerjasama'] ?? array(), 'backgroundColor' => '#059669'),
                                    array('label' => 'Praktisi', 'data' => $ser['praktisi'] ?? array(), 'backgroundColor' => '#F5B82E'),
                                ),
                            ));
                            ?>
                        </div>
                        <div class="ppb-la-card">
                            <div class="ppb-la-card-header"><h3 class="ppb-la-card-title">Daftar Rekognisi, Praktisi &amp; Kerjasama Mitra</h3></div>
                            <div class="ppb-la-card-body">
                                <div class="ppb-la-table-wrap">
                                    <table class="ppb-la-table" id="ppb-la-main-table">
                                        <thead><tr><th>Periode</th><th>Tipe</th><th>Tingkat</th><th>Subjek</th><th>Judul Kegiatan</th><th>Mitra</th><th>Status</th></tr></thead>
                                        <tbody>
                                            <?php foreach ($recs as $r) : ?>
                                                <tr>
                                                    <td class="ppb-la-mono"><?php echo esc_html($r['periode'] ?? ''); ?></td>
                                                    <td><?php echo esc_html($r['tipe'] ?? ''); ?></td>
                                                    <td><span class="ppb-la-badge ppb-la-badge-info"><?php echo esc_html(ucfirst($r['tingkat'] ?? '')); ?></span></td>
                                                    <td><?php echo esc_html($r['nama_subjek'] ?? ''); ?></td>
                                                    <td><strong><?php echo esc_html($r['judul_kegiatan'] ?? ''); ?></strong></td>
                                                    <td><?php echo esc_html($r['mitra_lembaga'] ?? ''); ?></td>
                                                    <td><span class="ppb-la-badge <?php echo ($r['status'] ?? '') === 'aktif' ? 'ppb-la-badge-success' : 'ppb-la-badge-muted'; ?>"><?php echo esc_html(ucfirst($r['status'] ?? '')); ?></span></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <?php
                        break;

                    case 'ami_ppepp':
                        $sk   = $eff['breakdown']['skor_by_k'] ?? array();
                        $st   = $eff['breakdown']['status_temuan'] ?? array();
                        $ssec = $eff['breakdown']['survei_sections'] ?? array();
                        $recs = $eff['records'];
                        ?>
                        <div class="ppb-la-kpi-grid">
                            <div class="ppb-la-kpi-card"><span class="ppb-la-kpi-label">Rata-rata Skor AMI</span><span class="ppb-la-kpi-value"><?php echo number_format((float) $m['rata_skor_ami'], 2, ',', '.'); ?></span><span class="ppb-la-kpi-sub">Skala 4.00 · Target ≥ <?php echo $bench['ami_skor_min']; ?></span></div>
                            <div class="ppb-la-kpi-card"><span class="ppb-la-kpi-label">Progres RTL</span><span class="ppb-la-kpi-value"><?php echo number_format((float) $m['tindak_lanjut_pct'], 1, ',', '.'); ?>%</span><span class="ppb-la-kpi-sub">Target ≥ <?php echo $bench['ami_tindak_lanjut_min_pct']; ?>%</span></div>
                            <div class="ppb-la-kpi-card"><span class="ppb-la-kpi-label">Temuan KTS Terbuka</span><span class="ppb-la-kpi-value"><?php echo (int) $m['jumlah_kts']; ?></span><span class="ppb-la-kpi-sub">Dari <?php echo (int) $m['jumlah_temuan']; ?> butir audit</span></div>
                            <div class="ppb-la-kpi-card"><span class="ppb-la-kpi-label">IKM Survei GPM</span><span class="ppb-la-kpi-value"><?php echo number_format((float) $m['ikm_skor'], 2, ',', '.'); ?></span><span class="ppb-la-kpi-sub"><?php echo number_format((float) $m['ikm_pct'], 1, ',', '.'); ?>% kepuasan</span></div>
                        </div>
                        <div class="ppb-la-grid-2">
                            <?php
                            echo ppb_lamdik_render_chart_card('la_ami_radar', 'Skor AMI per Kriteria (K1–K9)', 'Target standar mutu internal & LAMDIK', array(
                                'kind' => 'radar', 'min' => 0, 'max' => 4,
                                'labels' => array('K1', 'K2', 'K3', 'K4', 'K5', 'K6', 'K7', 'K8', 'K9'),
                                'datasets' => array(
                                    array('label' => 'Skor AMI', 'data' => array($sk['K1'] ?? 0, $sk['K2'] ?? 0, $sk['K3'] ?? 0, $sk['K4'] ?? 0, $sk['K5'] ?? 0, $sk['K6'] ?? 0, $sk['K7'] ?? 0, $sk['K8'] ?? 0, $sk['K9'] ?? 0), 'borderColor' => '#0D3B22', 'backgroundColor' => 'rgba(13,59,34,0.2)', 'borderWidth' => 2),
                                    array('label' => 'Target', 'data' => array_fill(0, 9, (float) $bench['ami_skor_min']), 'borderColor' => '#F5B82E', 'borderDash' => array(5, 4), 'borderWidth' => 2),
                                ),
                            ));
                            echo ppb_lamdik_render_chart_card('la_ami_status', 'Status Temuan AMI & Penyelesaian RTL', 'Distribusi hasil Audit Mutu Internal', array(
                                'kind' => 'bar',
                                'labels' => array('Sesuai', 'OB', 'KTS Minor', 'KTS Mayor', 'Selesai RTL'),
                                'datasets' => array(array('label' => 'Jumlah Butir', 'data' => array($st['sesuai'] ?? 0, $st['ob'] ?? 0, $st['kts_minor'] ?? 0, $st['kts_mayor'] ?? 0, $st['selesai_rtl'] ?? 0), 'backgroundColor' => array('#059669', '#2563EB', '#F5B82E', '#DC2626', '#0D3B22'), 'borderRadius' => 6)),
                            ));
                            ?>
                        </div>
                        <div class="ppb-la-card">
                            <div class="ppb-la-card-header"><h3 class="ppb-la-card-title">Matriks Temuan AMI &amp; Rencana Tindak Lanjut (PPEPP)</h3></div>
                            <div class="ppb-la-card-body">
                                <div class="ppb-la-table-wrap">
                                    <table class="ppb-la-table" id="ppb-la-main-table">
                                        <thead><tr><th>Kriteria</th><th>Tahap</th><th>Aspek Standar</th><th>Skor</th><th>Status</th><th>RTL</th><th>PIC</th><th>Progres</th></tr></thead>
                                        <tbody>
                                            <?php foreach ($recs as $r) :
                                                $sval = (string) ($r['status_temuan'] ?? 'sesuai');
                                                $bcls = ($sval === 'sesuai' || $sval === 'selesai_rtl') ? 'ppb-la-badge-success' : (($sval === 'ob') ? 'ppb-la-badge-info' : 'ppb-la-badge-warning');
                                            ?>
                                                <tr>
                                                    <td class="ppb-la-mono"><strong><?php echo esc_html($r['kode_kriteria'] ?? ''); ?></strong></td>
                                                    <td class="ppb-la-mono"><?php echo esc_html($r['tahap_ppepp'] ?? ''); ?></td>
                                                    <td><?php echo esc_html($r['aspek_standar'] ?? ''); ?></td>
                                                    <td class="ppb-la-mono"><?php echo number_format((float) ($r['skor_ami'] ?? 0), 2); ?></td>
                                                    <td><span class="ppb-la-badge <?php echo $bcls; ?>"><?php echo esc_html(strtoupper($sval)); ?></span></td>
                                                    <td><?php echo esc_html($r['rencana_tindak_lanjut'] ?? ''); ?></td>
                                                    <td><?php echo esc_html($r['pic'] ?? ''); ?></td>
                                                    <td class="ppb-la-mono"><?php echo number_format((float) ($r['progres_rtl_pct'] ?? 0), 0); ?>%</td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <?php
                        break;

                    case 'capaian_studi':
                        $ser  = $eff['series'];
                        $cpl  = $eff['breakdown']['cpl'] ?? array();
                        $ipkr = $eff['breakdown']['ipk_range'] ?? array();
                        $recs = $eff['records'];
                        ?>
                        <div class="ppb-la-kpi-grid">
                            <div class="ppb-la-kpi-card"><span class="ppb-la-kpi-label">Mahasiswa Aktif</span><span class="ppb-la-kpi-value"><?php echo number_format_i18n((int) $m['total_mhs_aktif']); ?></span></div>
                            <div class="ppb-la-kpi-card"><span class="ppb-la-kpi-label">Kelulusan Tepat Waktu</span><span class="ppb-la-kpi-value"><?php echo number_format((float) $m['ktw_pct'], 1, ',', '.'); ?>%</span><span class="ppb-la-kpi-sub">Target ≥ <?php echo $bench['ktw_min_pct']; ?>%</span></div>
                            <div class="ppb-la-kpi-card"><span class="ppb-la-kpi-label">IPK Rata-rata Lulusan</span><span class="ppb-la-kpi-value"><?php echo number_format((float) $m['ipk_rata'], 2, ',', '.'); ?></span><span class="ppb-la-kpi-sub">Masa studi <?php echo number_format((float) $m['rata_masa_studi_thn'], 2, ',', '.'); ?> thn</span></div>
                            <div class="ppb-la-kpi-card"><span class="ppb-la-kpi-label">Rata-rata CPL</span><span class="ppb-la-kpi-value"><?php echo number_format((float) $m['cpl_rata_pct'], 1, ',', '.'); ?>%</span><span class="ppb-la-kpi-sub">Target ≥ <?php echo $bench['cpl_min_pct']; ?>%</span></div>
                        </div>
                        <div class="ppb-la-grid-2">
                            <?php
                            echo ppb_lamdik_render_chart_card('la_cs_tren', 'Tren KTW & Keberhasilan Studi', 'TS-2 s.d. TS (%)', array(
                                'kind' => 'line', 'suggestedMax' => 100, 'labels' => $ser['labels'] ?? array(),
                                'targetLine' => array('value' => (float) $bench['ktw_min_pct'], 'label' => 'Target KTW ' . $bench['ktw_min_pct'] . '%', 'color' => '#DC2626'),
                                'datasets' => array(
                                    array('label' => 'KTW (%)', 'data' => $ser['ktw'] ?? array(), 'borderColor' => '#0D3B22', 'backgroundColor' => 'rgba(13,59,34,0.1)', 'fill' => true, 'tension' => 0.35),
                                    array('label' => 'Keberhasilan Studi (%)', 'data' => $ser['keberhasilan'] ?? array(), 'borderColor' => '#059669', 'tension' => 0.35),
                                ),
                            ));
                            echo ppb_lamdik_render_chart_card('la_cs_cpl', 'Ketercapaian 4 Aspek CPL', 'Sikap, Pengetahuan, Keterampilan Umum & Khusus', array(
                                'kind' => 'radar', 'min' => 0, 'max' => 100, 'labels' => array_keys($cpl),
                                'datasets' => array(
                                    array('label' => 'Capaian CPL (%)', 'data' => array_values($cpl), 'borderColor' => '#0D3B22', 'backgroundColor' => 'rgba(13,59,34,0.2)', 'borderWidth' => 2),
                                    array('label' => 'Target (%)', 'data' => array_fill(0, 4, (float) $bench['cpl_min_pct']), 'borderColor' => '#F5B82E', 'borderDash' => array(5, 4), 'borderWidth' => 2),
                                ),
                            ));
                            ?>
                        </div>
                        <div class="ppb-la-card">
                            <div class="ppb-la-card-header"><h3 class="ppb-la-card-title">Tabel Kohort Angkatan, IPK, Masa Studi &amp; CPL</h3></div>
                            <div class="ppb-la-card-body">
                                <div class="ppb-la-table-wrap">
                                    <table class="ppb-la-table" id="ppb-la-main-table">
                                        <thead><tr><th>Jenjang</th><th>Periode</th><th>Angkatan</th><th>Masuk</th><th>Aktif</th><th>Lulus TW</th><th>KTW</th><th>Masa Studi</th><th>IPK Min/Rata/Maks</th><th>DO</th><th>CPL Rata</th></tr></thead>
                                        <tbody>
                                            <?php foreach ($recs as $r) :
                                                $cr = round(((float) ($r['cpl_sikap_pct'] ?? 0) + (float) ($r['cpl_pengetahuan_pct'] ?? 0) + (float) ($r['cpl_ket_umum_pct'] ?? 0) + (float) ($r['cpl_ket_khusus_pct'] ?? 0)) / 4, 1);
                                            ?>
                                                <tr>
                                                    <td class="ppb-la-mono"><?php echo esc_html(strtoupper($r['unit'] ?? '')); ?></td>
                                                    <td class="ppb-la-mono"><?php echo esc_html($r['periode'] ?? ''); ?></td>
                                                    <td><?php echo esc_html($r['angkatan'] ?? ''); ?></td>
                                                    <td><?php echo (int) ($r['jumlah_mhs_masuk'] ?? 0); ?></td>
                                                    <td><?php echo (int) ($r['jumlah_mhs_aktif'] ?? 0); ?></td>
                                                    <td><?php echo (int) ($r['jumlah_lulus_tepat_waktu'] ?? 0); ?></td>
                                                    <td><strong><?php echo number_format((float) ($r['ktw_pct'] ?? 0), 1); ?>%</strong></td>
                                                    <td><?php echo number_format((float) ($r['rata_masa_studi_thn'] ?? 0), 2); ?> thn</td>
                                                    <td class="ppb-la-mono"><?php echo number_format((float) ($r['ipk_min'] ?? 0), 2) . ' / ' . number_format((float) ($r['ipk_rata'] ?? 0), 2) . ' / ' . number_format((float) ($r['ipk_max'] ?? 0), 2); ?></td>
                                                    <td><?php echo number_format((float) ($r['rasio_do_pct'] ?? 0), 1); ?>%</td>
                                                    <td><?php echo number_format($cr, 1); ?>%</td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <?php
                        break;
                }
                ?>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
}

add_shortcode('ppb_lamdik_analytics', function($atts) {
    $a = shortcode_atts(array('page' => 'dashboard'), $atts);
    return ppb_lamdik_render_analytics_page(sanitize_key($a['page']));
});

/* ========================================================================== */
/* 5. VIRTUAL ROUTING /akreditasi/{slug}/ DENGAN CHROME TEMA                  */
/* ========================================================================== */

add_filter('document_title_parts', function($parts) {
    $vslug = ppb_lamdik_detect_virtual_slug();
    if ($vslug !== '') {
        $routes = ppb_lamdik_get_public_route_slugs();
        $modules = ppb_lamdik_get_module_registry();
        $mkey = $routes[$vslug] ?? 'dashboard';
        $parts['title'] = $modules[$mkey]['title'] ?? 'Akreditasi LAMDIK';
    }
    return $parts;
}, 20);

add_filter('template_include', function($template) {
    $vslug = ppb_lamdik_detect_virtual_slug();
    if ($vslug === '') return $template;

    global $wp_query;
    if (isset($wp_query)) {
        $wp_query->is_404 = false;
        $wp_query->is_page = true;
        $wp_query->is_singular = true;
    }
    status_header(200);
    $GLOBALS['ppb_lamdik_active_virtual_slug'] = $vslug;
    ppb_lamdik_enqueue_analytics_assets();

    get_header();
    echo '<main class="flex-grow w-full" style="width:100%;margin:0;padding:0;overflow-x:hidden;">';
    echo ppb_lamdik_render_analytics_page($vslug);
    echo '</main>';
    get_footer();
    exit;
}, 99);

/* ========================================================================== */
/* 6. SINKRONISASI GLOBAL SINGLE-SOURCE-OF-TRUTH KE SEMUA HALAMAN PUBLIK      */
/* ========================================================================== */

if (!function_exists('ppb_lamdik_render_compact_sync_strip')) {
function ppb_lamdik_render_compact_sync_strip($strip_id, $eff, $title, $items, $cta_url = '', $cta_label = 'Lihat Grafik Lengkap') {
    $variant = $eff['badge_variant'] ?? 'success';
    $label   = $eff['badge_label'] ?? 'Aktual Sistem';
    $icon    = ($variant === 'success') ? '✅' : (($variant === 'warning') ? '📌' : (($variant === 'info') ? '📈' : '📝'));
    ob_start();
    ?>
    <section id="<?php echo esc_attr($strip_id); ?>" class="ppb-la-container" style="margin:24px auto 34px;">
        <div class="ppb-la-card" style="border:1.5px solid #D4E3D8;">
            <div class="ppb-la-card-header" style="background:#FAF8F5;align-items:center;">
                <div style="display:flex;flex-wrap:wrap;align-items:center;gap:10px;">
                    <span class="ppb-la-badge ppb-la-badge-<?php echo esc_attr($variant); ?>"><?php echo esc_html($icon . ' ' . $label); ?></span>
                    <strong style="font-family:'Fraunces',Georgia,serif;font-size:16.5px;color:#0D3B22;"><?php echo esc_html($title); ?></strong>
                    <?php if (!empty($eff['note_public'])) : ?>
                        <span style="font-size:12px;color:#64748B;">· <?php echo esc_html($eff['note_public']); ?></span>
                    <?php endif; ?>
                </div>
                <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
                    <?php if (!empty($eff['updated_at'])) : ?>
                        <span class="ppb-la-mono" style="font-size:11px;color:#64748B;">Update: <?php echo esc_html($eff['updated_at']); ?></span>
                    <?php endif; ?>
                    <?php if ($cta_url !== '') : ?>
                        <a href="<?php echo esc_url($cta_url); ?>" class="ppb-la-btn ppb-la-btn-primary ppb-la-btn-sm"><?php echo esc_html($cta_label); ?> &rarr;</a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="ppb-la-card-body">
                <div class="ppb-la-kpi-grid" style="margin-bottom:0;">
                    <?php foreach ($items as $it) : ?>
                        <div class="ppb-la-kpi-card" style="box-shadow:none;padding:14px 16px;">
                            <span class="ppb-la-kpi-label"><?php echo esc_html($it['label']); ?></span>
                            <span class="ppb-la-kpi-value" style="font-size:22px;"><?php echo esc_html($it['value']); ?></span>
                            <?php if (!empty($it['sub'])) : ?>
                                <span class="ppb-la-kpi-sub"><?php echo esc_html($it['sub']); ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>
    <?php
    return ob_get_clean();
}
}

add_filter('the_content', function($content) {
    if (is_admin() || !is_string($content) || $content === '') return $content;
    if (!function_exists('ppb_lamdik_get_effective_module_data')) return $content;

    $req = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    $slug_path = function_exists('ppb_get_current_page_slug_path') ? trim((string) ppb_get_current_page_slug_path(), '/') : '';
    $match = function($pattern) use ($req, $slug_path) {
        return (bool) (preg_match($pattern, $req) || ($slug_path !== '' && preg_match($pattern, $slug_path)));
    };

    $is_ak_stat  = $match('#(?:^|/)akademik/statistik/?$#i');
    $is_km_stat  = $match('#(?:^|/)kemahasiswaan/statistik/?$#i');
    $is_akred    = $match('#(?:^|/)akreditasi/?$#i');
    $is_profil   = $match('#(?:^|/)profil/?$#i');
    $is_struktur = $match('#(?:^|/)profil/struktur/?$#i');
    $is_dosen    = $match('#(?:^|/)profil/dosen/?$#i');
    $is_kerjasama= $match('#(?:^|/)profil/kerjasama-tridharma/?$#i');
    $is_kepakar  = $match('#(?:^|/)profil/kepakaran-dosen/?$#i');
    $is_buku     = $match('#(?:^|/)profil/buku-dosen/?$#i');
    $is_pnbp     = ($match('#(?:^|/)mis-pnbp/?$#i') || strpos($content, 'ppb-mis-pnbp-wrapper') !== false);
    $is_jurnal   = $match('#(?:^|/)jurnal-bk/?$#i');
    $is_prestasi = $match('#(?:^|/)kemahasiswaan/prestasi/?$#i');
    $is_karya    = $match('#(?:^|/)kemahasiswaan/karya/?$#i');
    $is_maba     = $match('#(?:^|/)kemahasiswaan/penerimaan/?$#i');
    $is_survei   = $match('#(?:^|/)survei/?$#i');

    if (!$is_ak_stat && !$is_km_stat && !$is_akred && !$is_profil && !$is_struktur && !$is_dosen
        && !$is_kerjasama && !$is_kepakar && !$is_buku && !$is_pnbp && !$is_jurnal
        && !$is_prestasi && !$is_karya && !$is_maba && !$is_survei) {
        return $content;
    }

    ppb_lamdik_enqueue_analytics_assets();

    // 1. /akademik/statistik/ & /kemahasiswaan/statistik/ -> Sync angka statis + Chart.js interaktif
    if ($is_ak_stat || $is_km_stat) {
        $cs   = ppb_lamdik_get_effective_module_data('capaian_studi', 'all');
        $lua  = ppb_lamdik_get_effective_module_data('luaran', 'all');
        $m_cs = $cs['metrics'];

        if ($is_ak_stat) {
            if (!empty($m_cs['total_mhs_aktif'])) {
                $content = str_replace('Total 412 Mhs', 'Total ' . number_format_i18n((int) round((float) $m_cs['total_mhs_aktif'])) . ' Mhs', $content);
            }
            if (!empty($m_cs['keberhasilan_studi_pct']) && !empty($cs['is_snapshot'])) {
                $content = str_replace('94.2%', number_format((float) $m_cs['keberhasilan_studi_pct'], 1, '.', '') . '%', $content);
            }
        }

        if (strpos($content, 'id="ppb-la-stat-enrich"') === false) {
            $ser  = $cs['series'];
            $cpl  = $cs['breakdown']['cpl'] ?? array();
            $lser = $lua['series'];

            ob_start();
            ?>
            <section id="ppb-la-stat-enrich" class="ppb-la-container" style="margin:28px auto 40px;">
                <?php echo ppb_lamdik_render_source_banner($cs); ?>
                <div class="ppb-la-grid-2">
                    <?php
                    echo ppb_lamdik_render_chart_card('la_stat_ktw', 'Tren KTW & Keberhasilan Studi (TS-2 s.d. TS)', 'Tersinkronisasi langsung dengan Pusat Data Akreditasi LAMDIK', array(
                        'kind' => 'line', 'suggestedMax' => 100, 'labels' => $ser['labels'] ?? array(),
                        'datasets' => array(
                            array('label' => 'KTW (%)', 'data' => $ser['ktw'] ?? array(), 'borderColor' => '#0D3B22', 'backgroundColor' => 'rgba(13,59,34,0.1)', 'fill' => true, 'tension' => 0.35),
                            array('label' => 'Keberhasilan Studi (%)', 'data' => $ser['keberhasilan'] ?? array(), 'borderColor' => '#059669', 'tension' => 0.35),
                        ),
                    ));
                    if ($is_ak_stat) {
                        echo ppb_lamdik_render_chart_card('la_stat_pub', 'Tren Produktivitas Publikasi Dosen', 'Scopus, SINTA & Prosiding', array(
                            'kind' => 'bar', 'labels' => $lser['labels'] ?? array(),
                            'datasets' => array(
                                array('label' => 'Scopus / WoS', 'data' => $lser['scopus'] ?? array(), 'backgroundColor' => '#0D3B22'),
                                array('label' => 'SINTA 1–6', 'data' => $lser['sinta'] ?? array(), 'backgroundColor' => '#059669'),
                                array('label' => 'Lainnya', 'data' => $lser['lain'] ?? array(), 'backgroundColor' => '#F5B82E'),
                            ),
                        ));
                    } else {
                        echo ppb_lamdik_render_chart_card('la_stat_cpl', 'Profil Ketercapaian 4 Aspek CPL', 'Sikap, Pengetahuan, Keterampilan Umum & Khusus', array(
                            'kind' => 'radar', 'min' => 0, 'max' => 100, 'labels' => array_keys($cpl),
                            'datasets' => array(array('label' => 'Capaian (%)', 'data' => array_values($cpl), 'borderColor' => '#0D3B22', 'backgroundColor' => 'rgba(13,59,34,0.2)', 'borderWidth' => 2)),
                        ));
                    }
                    ?>
                </div>
                <div style="text-align:right;margin-top:8px;">
                    <a href="<?php echo esc_url(home_url('/akreditasi/capaian-studi/')); ?>" class="ppb-la-btn ppb-la-btn-primary">📊 Lihat Analisis Lengkap Capaian Studi &amp; CPL &rarr;</a>
                </div>
            </section>
            <?php
            $content .= ob_get_clean();
        }
    }

    // 2. /akreditasi/ -> Sync angka statis 94.2% bila Snapshot capaian_studi aktif
    if ($is_akred && strpos($content, '94.2%') !== false) {
        $cs = ppb_lamdik_get_effective_module_data('capaian_studi', 'all');
        if (!empty($cs['is_snapshot']) && !empty($cs['metrics']['keberhasilan_studi_pct'])) {
            $content = str_replace('94.2%', number_format((float) $cs['metrics']['keberhasilan_studi_pct'], 1, '.', '') . '%', $content);
        }
    }

    // 3. /profil/, /profil/struktur/, /profil/dosen/ -> Sync strip BKD & Rasio DTPS
    if (($is_profil || $is_struktur || $is_dosen) && strpos($content, 'id="ppb-la-sync-bkd"') === false) {
        $bkd = ppb_lamdik_get_effective_module_data('bkd', 'all');
        $mb  = $bkd['metrics'];
        if (($is_profil || $is_struktur) && !empty($bkd['is_snapshot']) && !empty($mb['jumlah_dtps'])) {
            $content = preg_replace('/Profil\s+\d+\s+dosen\s+tetap/i', 'Profil ' . (int) round((float) $mb['jumlah_dtps']) . ' dosen tetap', $content);
        }
        $content .= ppb_lamdik_render_compact_sync_strip(
            'ppb-la-sync-bkd',
            $bkd,
            'Ringkasan SDM, BKD / EWMP & Rasio DTPS (Tersinkronisasi)',
            array(
                array('label' => 'Jumlah DTPS', 'value' => (string) (int) round((float) ($mb['jumlah_dtps'] ?? 0)), 'sub' => 'Dosen tetap terdata'),
                array('label' => 'Rata-rata SKS BKD', 'value' => number_format((float) ($mb['rata_sks_ewmp'] ?? 0), 2, ',', '.') . ' SKS', 'sub' => 'Standar 12–16 SKS'),
                array('label' => 'Rasio Mhs : DTPS', 'value' => '1 : ' . number_format((float) ($mb['rasio_dtps_mhs'] ?? 0), 1, ',', '.'), 'sub' => 'Beban pembimbingan ideal'),
                array('label' => 'DTPS S3 / Guru Besar', 'value' => number_format((float) ($mb['persen_doktor_gb'] ?? 0), 1, ',', '.') . '%', 'sub' => 'Kualifikasi akademik'),
            ),
            home_url('/akreditasi/bkd/'),
            'Grafik BKD & Rasio'
        );
    }

    // 4. /profil/kerjasama-tridharma/ -> Sync strip Rekognisi & Mitra
    if ($is_kerjasama && strpos($content, 'id="ppb-la-sync-rekognisi"') === false) {
        $rek = ppb_lamdik_get_effective_module_data('rekognisi_mitra', 'all');
        $mr  = $rek['metrics'];
        if (!empty($rek['is_snapshot']) && !empty($mr['kerjasama_aktif'])) {
            $content = str_replace('35+ SMA/SMK/SMP Mitra', (int) round((float) $mr['kerjasama_aktif']) . ' Mitra Aktif (termasuk SMA/SMK/SMP Mitra)', $content);
        }
        $content .= ppb_lamdik_render_compact_sync_strip(
            'ppb-la-sync-rekognisi',
            $rek,
            'Ringkasan Kerjasama, Praktisi & Rekognisi (Tersinkronisasi)',
            array(
                array('label' => 'Kerjasama MoA/IA Aktif', 'value' => (string) (int) round((float) ($mr['kerjasama_aktif'] ?? 0)), 'sub' => 'Lembaga & sekolah mitra'),
                array('label' => 'Mitra Internasional', 'value' => (string) (int) round((float) ($mr['mitra_internasional'] ?? 0)), 'sub' => 'Jejaring luar negeri'),
                array('label' => 'Praktisi Mengajar', 'value' => (string) (int) round((float) ($mr['praktisi_mengajar'] ?? 0)), 'sub' => 'Sesi dosen praktisi'),
                array('label' => 'Rekognisi Dosen & Mhs', 'value' => (string) (int) round((float) (($mr['rekognisi_dosen'] ?? 0) + ($mr['rekognisi_mhs'] ?? 0))), 'sub' => 'Nasional & internasional'),
            ),
            home_url('/akreditasi/rekognisi-mitra/'),
            'Grafik Rekognisi & Mitra'
        );
    }

    // 5. /profil/kepakaran-dosen/, /profil/buku-dosen/, /jurnal-bk/, /mis-pnbp/ -> Sync strip Luaran & Keuangan
    if (($is_kepakar || $is_buku || $is_jurnal || $is_pnbp) && strpos($content, 'id="ppb-la-sync-luaran"') === false) {
        $lua = ppb_lamdik_get_effective_module_data('luaran', 'all');
        $ml  = $lua['metrics'];
        $items = array(
            array('label' => 'Publikasi Scopus / WoS', 'value' => (string) (int) round((float) ($ml['publikasi_scopus'] ?? 0)), 'sub' => number_format((float) ($ml['scopus_per_dtps'] ?? 0), 2, ',', '.') . ' / DTPS'),
            array('label' => 'Publikasi SINTA 1–6', 'value' => (string) (int) round((float) ($ml['publikasi_sinta'] ?? 0)), 'sub' => number_format((float) ($ml['sinta_per_dtps'] ?? 0), 2, ',', '.') . ' / DTPS'),
            array('label' => 'Penelitian & PkM', 'value' => (string) (int) round((float) (($ml['jumlah_penelitian'] ?? 0) + ($ml['jumlah_pkm'] ?? 0))), 'sub' => (int) ($ml['jumlah_penelitian'] ?? 0) . ' Riset · ' . (int) ($ml['jumlah_pkm'] ?? 0) . ' PkM'),
            array('label' => 'Buku & HKI', 'value' => (string) (int) round((float) (($ml['jumlah_buku'] ?? 0) + ($ml['jumlah_hki'] ?? 0))), 'sub' => (int) ($ml['jumlah_buku'] ?? 0) . ' Buku · ' . (int) ($ml['jumlah_hki'] ?? 0) . ' HKI'),
        );
        $content .= ppb_lamdik_render_compact_sync_strip(
            'ppb-la-sync-luaran',
            $lua,
            'Rekap Produktivitas Luaran & Publikasi (Tersinkronisasi)',
            $items,
            home_url('/akreditasi/luaran/'),
            'Grafik Luaran & Inovasi'
        );
        if ($is_pnbp) {
            $keu = ppb_lamdik_get_effective_module_data('keuangan', 'all');
            $mk  = $keu['metrics'];
            $content .= ppb_lamdik_render_compact_sync_strip(
                'ppb-la-sync-keuangan',
                $keu,
                'Ringkasan Pendanaan Riset & PkM Tridharma (Tersinkronisasi)',
                array(
                    array('label' => 'Total Realisasi TS', 'value' => 'Rp ' . number_format((float) ($mk['total_realisasi_rp'] ?? 0), 0, ',', '.'), 'sub' => 'Serapan ' . number_format((float) ($mk['serapan_pct'] ?? 0), 1, ',', '.') . '%'),
                    array('label' => 'Dana Riset / DTPS', 'value' => 'Rp ' . number_format((float) ($mk['dana_penelitian_dtps'] ?? 0), 0, ',', '.'), 'sub' => 'Per tahun'),
                    array('label' => 'Dana PkM / DTPS', 'value' => 'Rp ' . number_format((float) ($mk['dana_pkm_dtps'] ?? 0), 0, ',', '.'), 'sub' => 'Per tahun'),
                ),
                home_url('/akreditasi/keuangan/'),
                'Grafik Keuangan Tridharma'
            );
        }
    }

    // 6. /kemahasiswaan/prestasi/ & /kemahasiswaan/karya/ -> Sync strip Prestasi & Karya
    if (($is_prestasi || $is_karya) && strpos($content, 'id="ppb-la-sync-luaran-mhs"') === false) {
        $lua = ppb_lamdik_get_effective_module_data('luaran', 'all');
        $ml  = $lua['metrics'];
        $content .= ppb_lamdik_render_compact_sync_strip(
            'ppb-la-sync-luaran-mhs',
            $lua,
            'Ringkasan Prestasi & Karya Inovasi Mahasiswa (Tersinkronisasi)',
            array(
                array('label' => 'Prestasi Mahasiswa', 'value' => (string) (int) round((float) ($ml['prestasi_mhs'] ?? 0)), 'sub' => 'Lokal / Nasional / Internasional'),
                array('label' => 'Karya Inovasi Mahasiswa', 'value' => (string) (int) round((float) ($ml['karya_inovasi_mhs'] ?? 0)), 'sub' => 'Produk & media BK'),
            ),
            home_url('/akreditasi/luaran/'),
            'Grafik Luaran Mahasiswa'
        );
    }

    // 7. /kemahasiswaan/penerimaan/ -> Sync strip Mahasiswa Aktif & KTW
    if ($is_maba && strpos($content, 'id="ppb-la-sync-maba"') === false) {
        $cs = ppb_lamdik_get_effective_module_data('capaian_studi', 'all');
        $mc = $cs['metrics'];
        $content .= ppb_lamdik_render_compact_sync_strip(
            'ppb-la-sync-maba',
            $cs,
            'Ringkasan Daya Serap & Capaian Studi (Tersinkronisasi)',
            array(
                array('label' => 'Mahasiswa Aktif', 'value' => number_format_i18n((int) round((float) ($mc['total_mhs_aktif'] ?? 0))), 'sub' => 'Lintas S1, S2 & S3'),
                array('label' => 'Kelulusan Tepat Waktu', 'value' => number_format((float) ($mc['ktw_pct'] ?? 0), 1, ',', '.') . '%', 'sub' => 'Target ≥ 50%'),
                array('label' => 'IPK Rata-rata', 'value' => number_format((float) ($mc['ipk_rata'] ?? 0), 2, ',', '.'), 'sub' => 'Skala 4.00'),
            ),
            home_url('/akreditasi/capaian-studi/'),
            'Grafik Capaian Studi'
        );
    }

    // 8. /survei/ -> Sync strip IKM & AMI GPM
    if ($is_survei && strpos($content, 'id="ppb-la-sync-survei"') === false) {
        $ami = ppb_lamdik_get_effective_module_data('ami_ppepp', 'all');
        $ma  = $ami['metrics'];
        $content .= ppb_lamdik_render_compact_sync_strip(
            'ppb-la-sync-survei',
            $ami,
            'Ringkasan IKM GPM & Audit Mutu Internal (Tersinkronisasi)',
            array(
                array('label' => 'Indeks Kepuasan (IKM)', 'value' => number_format((float) ($ma['ikm_skor'] ?? 0), 2, ',', '.') . ' / 4', 'sub' => number_format((float) ($ma['ikm_pct'] ?? 0), 1, ',', '.') . '% kepuasan'),
                array('label' => 'Skor AMI Rata-rata', 'value' => number_format((float) ($ma['rata_skor_ami'] ?? 0), 2, ',', '.') . ' / 4', 'sub' => 'Lintas K1–K9'),
                array('label' => 'Progres RTL', 'value' => number_format((float) ($ma['tindak_lanjut_pct'] ?? 0), 1, ',', '.') . '%', 'sub' => 'Tindak lanjut mutu'),
            ),
            home_url('/akreditasi/ami-ppepp/'),
            'Grafik AMI & PPEPP'
        );
    }

    return $content;
}, 13);
