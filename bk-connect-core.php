<?php
/**
 * Plugin Name: BK Connect Suite & PPB Engine
 * Plugin URI: https://bk-fip.unm.ac.id/
 * Description: Paket Lengkap Sistem Digital Prodi BK / Jurusan PPB FIP UNM: Desain Scholaro, Tipografi, Fixed Header, Filter Dosen & Mutu, Manajemen Akademik, Jadwal Ujian, Berita, Kemahasiswaan, dan Layanan Mahasiswa.
 * Version: 1.3.0
 * Author: Jurusan PPB / BK FIP UNM
 * License: GPL-2.0+
 * Text Domain: bk-connect
 */

if (!defined('ABSPATH')) exit;

/**
 * --------------------------------------------------------------------------
 * SECURITY HARDENING & STAGING COMPATIBILITY STUBS
 * --------------------------------------------------------------------------
 */
if (!function_exists('ppb_is_yamato_staging')) {
    function ppb_is_yamato_staging() {
        return false;
    }
}

if (!function_exists('ppb_filter_yamato_url')) {
    function ppb_filter_yamato_url($url) {
        return $url;
    }
}

// Baseline HTTP security headers on frontend/admin responses
add_action('send_headers', function() {
    if (!headers_sent()) {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }
});

// Disable XML-RPC pingback DDoS/SSRF vector while preserving other integrations if needed
add_filter('xmlrpc_methods', function($methods) {
    unset($methods['pingback.ping'], $methods['pingback.extensions.getPingbacks']);
    return $methods;
});


require_once __DIR__ . '/bk-fonts.php';
require_once __DIR__ . '/ppb-admin-helpers.php';
require_once __DIR__ . '/ppb-unit-registry.php';
require_once __DIR__ . '/ppb-portal-hub.php';
require_once __DIR__ . '/ppb-admin-matkul.php';
require_once __DIR__ . '/ppb-admin-lamdik.php';
require_once __DIR__ . '/ppb-admin-akademik.php';
require_once __DIR__ . '/ppb-admin-berita.php';
require_once __DIR__ . '/ppb-admin-spotlight.php';
require_once __DIR__ . '/ppb-admin-data.php';
require_once __DIR__ . '/ppb-admin-kemahasiswaan.php';
require_once __DIR__ . '/includes/ppb-elibrary.php';
require_once __DIR__ . '/ppb-admin-layanan.php';
require_once __DIR__ . '/ppb-admin-survei.php';
require_once __DIR__ . '/includes/ppb-lamdik-data-engine.php';
require_once __DIR__ . '/includes/ppb-lamdik-gsheet-sync.php';
require_once __DIR__ . '/ppb-admin-lamdik-data.php';
require_once __DIR__ . '/ppb-lamdik-analytics-frontend.php';
require_once __DIR__ . '/ppb-admin-excel.php';
require_once __DIR__ . '/includes/ppb-7jurus-canvas.php';
require_once __DIR__ . '/includes/ppb-nomor-surat.php';
require_once __DIR__ . '/includes/ppb-pengajuan-mandiri.php';
require_once __DIR__ . '/includes/ppb-sipadu.php';


