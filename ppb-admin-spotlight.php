<?php
/**
 * Module: PPB FIP UNM - Manajemen Hero Spotlight & Media Beranda (Editorial Calm v3.0)
 * Description: Pengelolaan slide spotlight beranda 100vh penuh layar:
 *              - Video Profil (`video`),
 *              - Kartu Panggung Akreditasi LAMDIK (`card` dengan 3 metrik),
 *              - Foto / Brosur Pengumuman (`image`),
 *              - Berita Tersemat (`pinned_post`).
 *              Mendukung teks editorial (kicker, headline, summary, mode tag), tombol CTA,
 *              serta konfirmasi anti salah-klik (`prompt_text` / `prompt_url`).
 * Author: Jurusan PPB FIP UNM
 */

if (!defined('ABSPATH')) exit;

/* ========================================================================== */
/* 1. DATA DEFAULT & HELPER RETRIEVAL                                         */
/* ========================================================================== */
if (!function_exists('ppb_spotlight_extract_gdrive_id')) {
    function ppb_spotlight_extract_gdrive_id($url) {
        $url = trim((string) $url);
        if ($url === '') return '';
        if (preg_match('#drive\.google\.com/(?:file/d/|thumbnail\?id=|open\?id=|uc\?(?:[^&]*&)*id=)([a-zA-Z0-9_-]{10,})#i', $url, $m)) {
            return $m[1];
        }
        if (preg_match('#drive\.google\.com/[^\s]*?/d/([a-zA-Z0-9_-]{10,})#i', $url, $m)) {
            return $m[1];
        }
        if (preg_match('#lh3\.googleusercontent\.com/d/([a-zA-Z0-9_-]{10,})#i', $url, $m)) {
            return $m[1];
        }
        return '';
    }
}

if (!function_exists('ppb_spotlight_resolve_preview_url')) {
    function ppb_spotlight_resolve_preview_url($url) {
        $url = trim((string) $url);
        if ($url === '') return '';
        $gd_id = ppb_spotlight_extract_gdrive_id($url);
        if ($gd_id !== '') {
            return 'https://drive.google.com/thumbnail?id=' . $gd_id . '&sz=w1200';
        }
        if (strpos($url, 'dropbox.com') !== false) {
            $url = str_replace('www.dropbox.com', 'dl.dropboxusercontent.com', $url);
            return preg_replace('/\?dl=[01]$/', '', $url);
        }
        return function_exists('bk_resolve_theme_asset_url') ? bk_resolve_theme_asset_url($url) : $url;
    }
}

if (!function_exists('ppb_spotlight_sanitize_asset_or_url')) {
    /**
     * Sanitasi URL/path sambil mempertahankan link Google Drive asli (untuk gambar, video, dan CTA),
     * link YouTube/Vimeo, anchor (#section), URL penuh, maupun path relatif tema (assets/...).
     */
    function ppb_spotlight_sanitize_asset_or_url($val) {
        $val = trim(wp_strip_all_tags((string) $val));
        if ($val === '') return '';
        if ($val[0] === '#') {
            return preg_replace('/[^A-Za-z0-9_\-#]/', '', $val);
        }
        if (preg_match('#^(https?:)?//#i', $val)) {
            return esc_url_raw($val);
        }
        if (strpos($val, '..') !== false || preg_match('#^[a-z0-9+.-]+:#i', $val)) {
            return '';
        }
        return preg_replace('#[^A-Za-z0-9/_\-.%~?=&]#', '', $val);
    }
}

if (!function_exists('ppb_get_default_spotlight_slides')) {
function ppb_get_default_spotlight_slides() {
    return [
        [
            'id'               => 'slide-video-profil',
            'type'             => 'video',
            'device_target'    => 'all',
            'mode_tag'         => 'VIDEO PROFIL',
            'kicker'           => 'Sorotan 01 · Video Profil 1969–2025',
            'eyebrow'          => '',
            'headline'         => 'Membentuk Konselor Humanis, Adaptif, dan Berintegritas.',
            'summary'          => 'Jurusan PPB / Prodi Bimbingan & Konseling FIP UNM memadukan sains perilaku, kearifan Bugis-Makassar, dan teknologi asesmen sejak 1969.',
            'caption_title'    => '57 Tahun Mendidik Calon Konselor Nusantara — Kampus Tidung FIP UNM',
            'video_url'        => 'assets/video/video-profil-ppb-fip-unm.mp4',
            'image_url'        => 'assets/img/hero-campus.jpg',
            'image_mobile_url' => '',
            'target_url'       => home_url('/akademik/kurikulum/'),
            'action_text'      => 'Jelajahi Kurikulum OBE',
            'prompt_text'      => 'Lihat Sejarah 1969 & Profil',
            'prompt_url'       => home_url('/profil/sejarah/'),
            'metrics'          => [],
            'pinned_post_id'   => '',
            'active'           => 1,
            'order'            => 1,
        ],
        [
            'id'               => 'slide-akreditasi-unggul',
            'type'             => 'card',
            'device_target'    => 'all',
            'mode_tag'         => 'AKREDITASI UNGGUL',
            'kicker'           => 'Sorotan 02 · Mutu Nasional LAMDIK',
            'eyebrow'          => 'AKREDITASI UNGGUL · LAMDIK',
            'headline'         => 'Prodi S1 & S2 Terakreditasi Unggul',
            'summary'          => 'Ditopang 25 dosen (4 Guru Besar & Doktor), Kurikulum OBE 2025 (144 SKS), serta siklus penjaminan mutu PPEPP.',
            'caption_title'    => 'Akreditasi Unggul S1 & S2 Bimbingan dan Konseling FIP UNM',
            'video_url'        => '',
            'image_url'        => 'assets/img/hero-campus.jpg',
            'image_mobile_url' => '',
            'target_url'       => home_url('/akreditasi/'),
            'action_text'      => 'Lihat 9 Kriteria LAMDIK',
            'prompt_text'      => 'Lihat 9 Kriteria LAMDIK',
            'prompt_url'       => home_url('/akreditasi/'),
            'metrics'          => [
                ['label' => 'S1 Sarjana',  'val' => 'SK 742/SK/LAMDIK (s.d. 2028)'],
                ['label' => 'S2 Magister', 'val' => 'SK 412/SK/LAMDIK (Unggul)'],
                ['label' => 'S3 Doktoral', 'val' => 'Baik Sekali · Riset Indigenos'],
            ],
            'pinned_post_id'   => '',
            'active'           => 1,
            'order'            => 2,
        ],
        [
            'id'               => 'slide-laboratorium-bk',
            'type'             => 'image',
            'device_target'    => 'all',
            'mode_tag'         => 'LAB BK GUNUNGSARI',
            'kicker'           => 'Sorotan 03 · Fasilitas Praktikum',
            'eyebrow'          => '',
            'headline'         => 'Laboratorium Mikrokonseling & Asesmen Psikologi Terstandar.',
            'summary'          => 'Dilengkapi 4 bilik kedap suara one-way mirror, studio cybercounseling, dan inventaris instrumen tes IST, CFIT, RMIB, serta SDS.',
            'caption_title'    => 'Laboratorium Mikrokonseling 4 Bilik & Asesmen Psikologi Terstandar',
            'video_url'        => '',
            'image_url'        => 'assets/img/lab-studio.jpg',
            'image_mobile_url' => '',
            'target_url'       => home_url('/laboratorium/'),
            'action_text'      => 'Buka Lab BK & Alat Tes',
            'prompt_text'      => 'Buka Lab BK & Alat Tes',
            'prompt_url'       => home_url('/laboratorium/'),
            'metrics'          => [],
            'pinned_post_id'   => '',
            'active'           => 1,
            'order'            => 3,
        ],
    ];
}
}

if (!function_exists('ppb_get_spotlight_slides')) {
function ppb_get_spotlight_slides() {
    // Migrasi non-destruktif v2: PERTAHANKAN semua slide lama user, hanya lengkapi metadata v2
    // dan tambahkan slide default Editorial Calm yang belum ada (tidak pernah menimpa/menghapus).
    if (get_option('ppb_spotlight_defaults_v2') !== '1') {
        $existing = get_option('ppb_spotlight_slides', null);
        $defaults = ppb_get_default_spotlight_slides();
        $default_by_id = [];
        foreach ($defaults as $def) {
            $default_by_id[$def['id']] = $def;
        }

        if (is_array($existing) && !empty($existing)) {
            if (get_option('ppb_spotlight_slides_legacy_backup', null) === null) {
                update_option('ppb_spotlight_slides_legacy_backup', $existing, false);
            }
            $merged = [];
            $seen_ids = [];
            foreach ($existing as $idx => $ex) {
                if (!is_array($ex)) continue;
                $sid = (string) ($ex['id'] ?? ('slide-legacy-' . $idx));
                $seen_ids[$sid] = true;
                if (isset($default_by_id[$sid])) {
                    $def = $default_by_id[$sid];
                    foreach (['mode_tag', 'kicker', 'eyebrow', 'headline', 'summary', 'caption_title', 'prompt_text', 'prompt_url'] as $k) {
                        if (empty($ex[$k]) && !empty($def[$k])) {
                            $ex[$k] = $def[$k];
                        }
                    }
                    if (empty($ex['metrics']) && !empty($def['metrics'])) {
                        $ex['metrics'] = $def['metrics'];
                    }
                } else {
                    if (empty($ex['headline']) && !empty($ex['caption_title'])) {
                        $ex['headline'] = $ex['caption_title'];
                    }
                    if (empty($ex['prompt_text']) && !empty($ex['action_text'])) {
                        $ex['prompt_text'] = $ex['action_text'];
                    }
                    if (empty($ex['prompt_url']) && !empty($ex['target_url'])) {
                        $ex['prompt_url'] = $ex['target_url'];
                    }
                }
                if (!isset($ex['order'])) {
                    $ex['order'] = $idx + 1;
                }
                $merged[] = $ex;
            }
            $next_order = count($merged) + 1;
            foreach ($defaults as $def) {
                if (!isset($seen_ids[$def['id']])) {
                    $def['order'] = $next_order++;
                    $merged[] = $def;
                }
            }
            update_option('ppb_spotlight_slides', $merged, false);
        } else {
            update_option('ppb_spotlight_slides', $defaults, false);
        }
        update_option('ppb_spotlight_defaults_v2', '1', false);
    }

    $saved = get_option('ppb_spotlight_slides', null);
    if ($saved === null || !is_array($saved) || empty($saved)) {
        return ppb_get_default_spotlight_slides();
    }
    usort($saved, function($a, $b) {
        return (int)($a['order'] ?? 0) - (int)($b['order'] ?? 0);
    });
    return $saved;
}
}

if (!function_exists('ppb_get_spotlight_settings')) {
function ppb_get_spotlight_settings() {
    $auto_count = (int) get_option('ppb_spotlight_auto_news_count', 3);
    if ($auto_count < 0) $auto_count = 0;
    if ($auto_count > 5) $auto_count = 5;

    $auto_pos = get_option('ppb_spotlight_auto_news_position', 'after');
    if (!in_array($auto_pos, ['after', 'before', 'custom'], true)) {
        $auto_pos = 'after';
    }

    $seq_raw = get_option('ppb_spotlight_sequence', []);
    $seq = [];
    if (is_array($seq_raw)) {
        foreach ($seq_raw as $item) {
            if (is_string($item) && $item !== '') {
                $seq[] = $item;
            }
        }
    }

    return [
        'autoplay'           => get_option('ppb_spotlight_autoplay', '1'),
        'speed'              => (int)get_option('ppb_spotlight_speed', 8),
        'fit_mode'           => get_option('ppb_spotlight_fit_mode', 'cover'),
        'height_mode'        => get_option('ppb_spotlight_height', 'fullscreen'),
        'mobile_height_mode' => get_option('ppb_spotlight_mobile_height', 'fullscreen'),
        'auto_news_count'    => $auto_count,
        'auto_news_position' => $auto_pos,
        'sequence'           => $seq,
    ];
}
}

if (!function_exists('ppb_get_auto_news_spotlight_slides')) {
function ppb_get_auto_news_spotlight_slides($count = 3, $exclude_post_ids = []) {
    $count = max(0, min(5, (int) $count));
    if ($count === 0 || !function_exists('get_posts')) {
        return [];
    }

    $exclude_ids = array_values(array_unique(array_filter(array_map('intval', (array) $exclude_post_ids))));

    $query_args = [
        'post_type'      => 'post',
        'post_status'    => 'publish',
        'posts_per_page' => max(15, $count * 4),
        'orderby'        => 'date',
        'order'          => 'DESC',
        'no_found_rows'  => true,
        'meta_query'     => [
            'relation' => 'AND',
            [
                'key'     => '_thumbnail_id',
                'compare' => 'EXISTS',
            ],
            [
                'relation' => 'OR',
                [
                    'key'     => '_ppb_berita_exclude_spotlight',
                    'compare' => 'NOT EXISTS',
                ],
                [
                    'key'     => '_ppb_berita_exclude_spotlight',
                    'value'   => '1',
                    'compare' => '!=',
                ],
            ],
        ],
    ];
    if (!empty($exclude_ids)) {
        $query_args['post__not_in'] = $exclude_ids;
    }

    $posts = get_posts($query_args);
    if (empty($posts)) {
        return [];
    }

    $auto_slides = [];
    foreach ($posts as $p) {
        if (!has_post_thumbnail($p->ID)) {
            continue;
        }
        $thumb_url = (string) get_the_post_thumbnail_url($p->ID, 'large');
        if ($thumb_url === '') {
            continue;
        }

        $cats = get_the_category($p->ID);
        $cat_name = (!empty($cats) && !is_wp_error($cats)) ? $cats[0]->name : 'Warta & Berita';

        $ringkasan = get_post_meta($p->ID, '_ppb_berita_ringkasan', true);
        if (empty($ringkasan)) {
            $ringkasan = has_excerpt($p->ID) ? get_the_excerpt($p->ID) : wp_strip_all_tags($p->post_content);
        }
        $ringkasan = wp_trim_words(trim((string) $ringkasan), 24, '…');
        $permalink = get_permalink($p->ID);
        $date_str  = get_the_date('d M Y', $p->ID);

        $auto_slides[] = [
            'id'               => 'auto-news-' . (int) $p->ID,
            'type'             => 'pinned_post',
            'display_mode'     => 'poster',
            'mobile_layout'    => 'stacked',
            'device_target'    => 'all',
            'mode_tag'         => function_exists('mb_strtoupper') ? mb_strtoupper($cat_name, 'UTF-8') : strtoupper($cat_name),
            'kicker'           => 'Warta Terkini · ' . $cat_name . ' · ' . $date_str,
            'eyebrow'          => '',
            'headline'         => get_the_title($p->ID),
            'summary'          => $ringkasan,
            'caption_title'    => get_the_title($p->ID),
            'video_url'        => '',
            'image_url'        => $thumb_url,
            'image_mobile_url' => '',
            'target_url'       => $permalink,
            'action_text'      => 'Baca Berita',
            'prompt_text'      => 'Baca Berita Selengkapnya',
            'prompt_url'       => $permalink,
            'metrics'          => [],
            'pinned_post_id'   => (int) $p->ID,
            'active'           => 1,
            'is_auto_news'     => true,
        ];

        if (count($auto_slides) >= $count) {
            break;
        }
    }

    return $auto_slides;
}
}

if (!function_exists('ppb_get_effective_spotlight_slides')) {
function ppb_get_effective_spotlight_slides() {
    $manual_slides = ppb_get_spotlight_slides();
    $active_manual = array_values(array_filter($manual_slides, function($s) {
        return !isset($s['active']) || !empty($s['active']);
    }));

    $settings = ppb_get_spotlight_settings();
    $auto_count = (int) ($settings['auto_news_count'] ?? 3);
    $position   = $settings['auto_news_position'] ?? 'after';

    if ($auto_count <= 0) {
        return $manual_slides;
    }

    $pinned_ids = [];
    foreach ($active_manual as $ms) {
        if (($ms['type'] ?? '') === 'pinned_post' && !empty($ms['pinned_post_id'])) {
            $pinned_ids[] = (int) $ms['pinned_post_id'];
        }
    }

    $auto_slides = ppb_get_auto_news_spotlight_slides($auto_count, $pinned_ids);
    if (empty($auto_slides)) {
        return $manual_slides;
    }

    if ($position === 'custom' && !empty($settings['sequence'])) {
        $manual_map = [];
        foreach ($active_manual as $idx => $ms) {
            $mid = !empty($ms['id']) ? (string) $ms['id'] : ('slide-' . $idx);
            $manual_map['manual:' . $mid] = $ms;
        }

        $auto_map = [];
        foreach ($auto_slides as $a_idx => $as) {
            $auto_map['auto_slot:' . ($a_idx + 1)] = $as;
        }

        $ordered = [];
        $seen = [];
        foreach ($settings['sequence'] as $token) {
            if (isset($seen[$token])) continue;
            if (isset($manual_map[$token])) {
                $ordered[] = $manual_map[$token];
                $seen[$token] = true;
            } elseif (isset($auto_map[$token])) {
                $ordered[] = $auto_map[$token];
                $seen[$token] = true;
            }
        }

        foreach ($manual_map as $token => $ms) {
            if (!isset($seen[$token])) {
                $ordered[] = $ms;
                $seen[$token] = true;
            }
        }

        foreach ($auto_map as $token => $as) {
            if (!isset($seen[$token])) {
                $ordered[] = $as;
                $seen[$token] = true;
            }
        }

        return $ordered;
    }

    if ($position === 'before') {
        return array_merge($auto_slides, $active_manual);
    }

    return array_merge($active_manual, $auto_slides);
}
}

/* ========================================================================== */
/* 2. REGISTRASI MENU ADMIN & ENQUEUE MEDIA LIBRARY SPOTLIGHT                 */
/* ========================================================================== */
if (!function_exists('ppb_register_spotlight_menu')) {
function ppb_register_spotlight_menu() {
    add_submenu_page(
        'ppb-portal-hub',
        'Hero Spotlight Beranda',
        '🌟 Spotlight Beranda',
        'manage_options',
        'ppb-spotlight-beranda',
        'ppb_render_spotlight_admin_page'
    );
}
}

if (!function_exists('ppb_spotlight_enqueue_admin_assets')) {
function ppb_spotlight_enqueue_admin_assets($hook_suffix = '') {
    $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';
    if ($page === 'ppb-spotlight-beranda' || strpos((string) $hook_suffix, 'ppb-spotlight-beranda') !== false) {
        wp_enqueue_media();
        wp_enqueue_script('jquery-ui-sortable');
    }
}
}
add_action('admin_enqueue_scripts', 'ppb_spotlight_enqueue_admin_assets');

/* ========================================================================== */
/* 3. PROSES SUBMIT & ACTION ADMIN SPOTLIGHT                                   */
/* ========================================================================== */
if (!function_exists('ppb_handle_spotlight_admin_actions')) {
function ppb_handle_spotlight_admin_actions() {
    if (!isset($_POST['ppb_spotlight_action']) || !current_user_can('manage_options')) {
        return;
    }

    check_admin_referer('ppb_spotlight_nonce', 'ppb_spotlight_nonce_field');

    $action = sanitize_text_field(wp_unslash($_POST['ppb_spotlight_action']));

    if ($action === 'save_slides') {
        $slides_raw = isset($_POST['slides']) && is_array($_POST['slides']) ? wp_unslash($_POST['slides']) : [];
        $cleaned_slides = [];

        foreach ($slides_raw as $idx => $s) {
            $type = in_array($s['type'] ?? '', ['video', 'card', 'image', 'pinned_post'], true) ? $s['type'] : 'image';
            if ($type !== 'card' && empty($s['video_url']) && empty($s['image_url']) && empty($s['image_mobile_url']) && empty($s['pinned_post_id']) && empty($s['headline'])) {
                continue;
            }

            $action_txt = trim(sanitize_text_field($s['action_text'] ?? ''));
            if ($action_txt === '') $action_txt = 'Lihat lebih lanjut';

            $prompt_txt = trim(sanitize_text_field($s['prompt_text'] ?? ''));
            if ($prompt_txt === '') $prompt_txt = $action_txt;

            $device = sanitize_text_field($s['device_target'] ?? 'all');
            if (!in_array($device, ['all', 'desktop_only', 'mobile_only'], true)) {
                $device = 'all';
            }

            $metrics = [];
            if (!empty($s['metrics']) && is_array($s['metrics'])) {
                foreach (array_slice($s['metrics'], 0, 3) as $m) {
                    $ml = trim(sanitize_text_field($m['label'] ?? ''));
                    $mv = trim(sanitize_text_field($m['val'] ?? ''));
                    if ($ml !== '' || $mv !== '') {
                        $metrics[] = ['label' => $ml, 'val' => $mv];
                    }
                }
            }

            $target_url = ppb_spotlight_sanitize_asset_or_url($s['target_url'] ?? '');
            $prompt_url = ppb_spotlight_sanitize_asset_or_url($s['prompt_url'] ?? '');
            if ($prompt_url === '') $prompt_url = $target_url;

            $display_mode = sanitize_text_field($s['display_mode'] ?? 'poster');
            if (!in_array($display_mode, ['poster', 'editorial'], true)) {
                $display_mode = 'poster';
            }

            $mobile_layout = sanitize_text_field($s['mobile_layout'] ?? 'stacked');
            if (!in_array($mobile_layout, ['stacked', 'overlay'], true)) {
                $mobile_layout = 'stacked';
            }

            $cleaned_slides[] = [
                'id'               => sanitize_text_field($s['id'] ?? ('slide-' . uniqid())),
                'type'             => $type,
                'display_mode'     => $display_mode,
                'mobile_layout'    => $mobile_layout,
                'device_target'    => $device,
                'mode_tag'         => sanitize_text_field($s['mode_tag'] ?? strtoupper($type)),
                'kicker'           => sanitize_text_field($s['kicker'] ?? ''),
                'eyebrow'          => sanitize_text_field($s['eyebrow'] ?? ''),
                'headline'         => sanitize_text_field($s['headline'] ?? ''),
                'summary'          => sanitize_textarea_field($s['summary'] ?? ''),
                'caption_title'    => sanitize_text_field($s['caption_title'] ?? ''),
                'video_url'        => ppb_spotlight_sanitize_asset_or_url($s['video_url'] ?? ''),
                'image_url'        => ppb_spotlight_sanitize_asset_or_url($s['image_url'] ?? ''),
                'image_mobile_url' => ppb_spotlight_sanitize_asset_or_url($s['image_mobile_url'] ?? ''),
                'target_url'       => $target_url,
                'action_text'      => $action_txt,
                'prompt_text'      => $prompt_txt,
                'prompt_url'       => $prompt_url,
                'metrics'          => $metrics,
                'pinned_post_id'   => !empty($s['pinned_post_id']) ? (int)$s['pinned_post_id'] : '',
                'active'           => !empty($s['active']) ? 1 : 0,
                'order'            => (int)($s['order'] ?? ($idx + 1)),
            ];
        }

        usort($cleaned_slides, function($a, $b) {
            return (int) ($a['order'] ?? 0) <=> (int) ($b['order'] ?? 0);
        });
        foreach ($cleaned_slides as $seq_i => &$cs) {
            $cs['order'] = $seq_i + 1;
        }
        unset($cs);

        update_option('ppb_spotlight_slides', $cleaned_slides, false);
        update_option('ppb_spotlight_defaults_v2', '1', false);

        update_option('ppb_spotlight_autoplay', !empty($_POST['spotlight_autoplay']) ? '1' : '0');
        update_option('ppb_spotlight_speed', max(4, min(30, (int)($_POST['spotlight_speed'] ?? 8))));
        update_option('ppb_spotlight_fit_mode', sanitize_text_field($_POST['spotlight_fit_mode'] ?? 'cover'));
        update_option('ppb_spotlight_height', sanitize_text_field($_POST['spotlight_height'] ?? 'fullscreen'));
        update_option('ppb_spotlight_mobile_height', sanitize_text_field($_POST['spotlight_mobile_height'] ?? 'fullscreen'));

        $auto_news_count = max(0, min(5, (int) ($_POST['spotlight_auto_news_count'] ?? 3)));
        update_option('ppb_spotlight_auto_news_count', $auto_news_count);

        $auto_news_pos = sanitize_text_field($_POST['spotlight_auto_news_position'] ?? 'after');
        if (!in_array($auto_news_pos, ['after', 'before', 'custom'], true)) {
            $auto_news_pos = 'after';
        }
        update_option('ppb_spotlight_auto_news_position', $auto_news_pos);

        if (isset($_POST['spotlight_sequence']) && is_array($_POST['spotlight_sequence'])) {
            $seq_raw = wp_unslash($_POST['spotlight_sequence']);
            $seq_clean = [];
            foreach ($seq_raw as $tok) {
                $tok = trim((string) $tok);
                if (preg_match('/^(manual:[A-Za-z0-9_\-]+|auto_slot:[1-5])$/', $tok)) {
                    $seq_clean[] = $tok;
                }
            }
            $seq_clean = array_values(array_unique($seq_clean));
            update_option('ppb_spotlight_sequence', $seq_clean, false);
        }

        if (isset($_POST['auto_news_listed_ids']) && is_array($_POST['auto_news_listed_ids'])) {
            $listed_ids   = array_map('intval', wp_unslash($_POST['auto_news_listed_ids']));
            $excluded_ids = isset($_POST['exclude_spotlight_posts']) && is_array($_POST['exclude_spotlight_posts'])
                ? array_map('intval', wp_unslash($_POST['exclude_spotlight_posts']))
                : [];
            $excluded_map = array_flip($excluded_ids);

            foreach ($listed_ids as $lid) {
                if ($lid <= 0) continue;
                if (isset($excluded_map[$lid])) {
                    update_post_meta($lid, '_ppb_berita_exclude_spotlight', '1');
                } else {
                    delete_post_meta($lid, '_ppb_berita_exclude_spotlight');
                }
            }
        }

        add_settings_error('ppb_spotlight_notices', 'saved', 'Semua perubahan Spotlight Beranda berhasil disimpan!', 'success');
    } elseif ($action === 'reset_default') {
        $current = get_option('ppb_spotlight_slides', []);
        if (is_array($current) && !empty($current)) {
            update_option('ppb_spotlight_slides_legacy_backup', $current, false);
        }
        update_option('ppb_spotlight_slides', ppb_get_default_spotlight_slides(), false);
        update_option('ppb_spotlight_defaults_v2', '1', false);
        update_option('ppb_spotlight_sequence', [], false);
        if (get_option('ppb_spotlight_auto_news_position', 'after') === 'custom') {
            update_option('ppb_spotlight_auto_news_position', 'after');
        }
        add_settings_error('ppb_spotlight_notices', 'reset', 'Spotlight Beranda dikembalikan ke 3 slide bawaan Editorial Calm.', 'info');
    } elseif ($action === 'restore_legacy_backup') {
        $backup = get_option('ppb_spotlight_slides_legacy_backup', null);
        if (is_array($backup) && !empty($backup)) {
            $current = ppb_get_spotlight_slides();
            $existing_ids = [];
            $merged = [];
            foreach ($backup as $b_idx => $b) {
                if (!is_array($b)) continue;
                $bid = (string) ($b['id'] ?? ('slide-restored-' . $b_idx));
                $existing_ids[$bid] = true;
                $merged[] = $b;
            }
            $ord = count($merged) + 1;
            foreach ($current as $c) {
                $cid = (string) ($c['id'] ?? '');
                if ($cid === '' || !isset($existing_ids[$cid])) {
                    $c['order'] = $ord++;
                    $merged[] = $c;
                }
            }
            update_option('ppb_spotlight_slides', $merged, false);
            add_settings_error('ppb_spotlight_notices', 'restored', 'Slide spotlight sebelumnya berhasil dipulihkan dan digabungkan!', 'success');
        }
    }
}
}
add_action('admin_init', 'ppb_handle_spotlight_admin_actions');

/* ========================================================================== */
/* 4. TAMPILAN ADMIN PAGE SPOTLIGHT (EDITORIAL CALM v3.0)                     */
/* ========================================================================== */
if (!function_exists('ppb_render_spotlight_slide_card')) {
function ppb_render_spotlight_slide_card($index, $slide, $recent_posts, $is_template = false) {
    $idx_attr      = $is_template ? '__INDEX__' : (int) $index;
    $num_display   = $is_template ? '__NUM__' : ((int) $index + 1);
    $slide_type    = $slide['type'] ?? 'image';
    $slide_id      = $is_template ? '__SLIDE_ID__' : ($slide['id'] ?? ('slide-' . $index));
    $default_dm    = ($slide_type === 'image' && $slide_id !== 'slide-laboratorium-bk') ? 'poster' : 'editorial';
    $display_mode  = !empty($slide['display_mode']) ? $slide['display_mode'] : $default_dm;
    $mobile_layout = !empty($slide['mobile_layout']) ? $slide['mobile_layout'] : 'stacked';
    $device        = $slide['device_target'] ?? 'all';
    $action_text   = !empty($slide['action_text']) ? $slide['action_text'] : 'Lihat lebih lanjut';
    $prompt_text   = $slide['prompt_text'] ?? $action_text;
    $img_raw       = $slide['image_url'] ?? '';
    $img_prev      = ppb_spotlight_resolve_preview_url($img_raw);
    $img_gd_id     = ppb_spotlight_extract_gdrive_id($img_raw);
    $img_mobile    = $slide['image_mobile_url'] ?? '';
    $img_mob_p     = ppb_spotlight_resolve_preview_url($img_mobile);
    $mob_gd_id     = ppb_spotlight_extract_gdrive_id($img_mobile);
    $video_raw     = $slide['video_url'] ?? '';
    $vid_gd_id     = ppb_spotlight_extract_gdrive_id($video_raw);
    $metrics       = isset($slide['metrics']) && is_array($slide['metrics']) ? $slide['metrics'] : [];
    $headline_txt  = trim((string) ($slide['headline'] ?? ($slide['caption_title'] ?? '')));
    if ($headline_txt === '') $headline_txt = '(Slide Tanpa Judul)';
    $type_labels = [
        'image'       => 'Foto / Poster',
        'video'       => 'Video',
        'card'        => 'Kartu LAMDIK',
        'pinned_post' => 'Berita Tersemat',
    ];
    $type_label = $type_labels[$slide_type] ?? strtoupper($slide_type);
    $is_active  = !isset($slide['active']) || !empty($slide['active']);
    ?>
    <div class="ppb-slide-card ppb-sc-accordion-item" data-index="<?php echo esc_attr($idx_attr); ?>" data-slide-id="<?php echo esc_attr($slide_id); ?>">
        <!-- Compact Accordion Header -->
        <div class="ppb-slide-header ppb-sc-accordion-header">
            <div style="display:flex;align-items:center;gap:10px;min-width:0;flex:1;">
                <span class="slide-handle" title="Seret untuk ubah urutan" style="cursor:grab;color:var(--shadcn-muted-fg, #71717a);font-size:15px;line-height:1;padding:4px 2px;user-select:none;">&#8942;&#8942;</span>

                <div style="display:inline-flex;align-items:center;gap:3px;flex-shrink:0;">
                    <button type="button" class="btn-move-up ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-icon" title="Pindah ke atas" aria-label="Pindah slide ke atas">&uarr;</button>
                    <button type="button" class="btn-move-down ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-icon" title="Pindah ke bawah" aria-label="Pindah slide ke bawah">&darr;</button>
                </div>

                <div class="slide-header-thumb" style="width:44px;height:30px;border-radius:4px;background:var(--shadcn-muted, #f4f4f5);border:1px solid var(--shadcn-border, #e4e4e7);overflow:hidden;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <?php if ($slide_type === 'card') : ?>
                        <span style="font-size:13px;" title="Kartu LAMDIK">🏛️</span>
                    <?php elseif (!empty($img_prev)) : ?>
                        <img src="<?php echo esc_url($img_prev); ?>" alt="" style="width:100%;height:100%;object-fit:cover;">
                    <?php else : ?>
                        <span style="font-size:12px;color:var(--shadcn-muted-fg, #71717a);">🖼</span>
                    <?php endif; ?>
                </div>

                <span class="ppb-sc-badge ppb-sc-badge-default" style="flex-shrink:0;">
                    #<span class="slide-number-display"><?php echo esc_html($num_display); ?></span>
                </span>
                <span class="slide-type-badge ppb-sc-badge ppb-sc-badge-secondary" style="flex-shrink:0;">
                    <?php echo esc_html($type_label); ?>
                </span>
                <span class="slide-headline-preview" style="font-size:13px;color:var(--shadcn-fg, #09090b);font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;min-width:0;">
                    <?php echo esc_html($headline_txt); ?>
                </span>
            </div>

            <div style="display:flex;align-items:center;gap:10px;flex-shrink:0;">
                <label class="ppb-sc-switch" title="Aktif / Nonaktifkan slide di beranda">
                    <input type="checkbox" name="slides[<?php echo esc_attr($idx_attr); ?>][active]" class="slide-active-checkbox" value="1" <?php checked($is_active); ?>>
                    <span class="ppb-sc-switch-track"></span>
                    <span>Aktif</span>
                </label>
                <input type="hidden" name="slides[<?php echo esc_attr($idx_attr); ?>][id]" class="slide-id-input" value="<?php echo esc_attr($slide_id); ?>">
                <input type="hidden" name="slides[<?php echo esc_attr($idx_attr); ?>][order]" class="slide-order-input" value="<?php echo esc_attr($is_template ? '__NUM__' : ($slide['order'] ?? ($index + 1))); ?>">
                <button type="button" class="btn-toggle-slide ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm"><?php echo $is_template ? 'Tutup &#9652;' : 'Edit &#9662;'; ?></button>
                <button type="button" class="btn-delete-slide ppb-sc-btn ppb-sc-btn-ghost ppb-sc-btn-sm" style="color:var(--shadcn-destructive, #dc2626) !important;">Hapus</button>
            </div>
        </div>

        <!-- Collapsible Slide Body (Collapsed by default for existing slides) -->
        <div class="slide-body ppb-sc-accordion-body" style="<?php echo $is_template ? '' : 'display:none;'; ?>">
            <div class="ppb-sp-editor-grid">
                <!-- Left Column: Media & Editorial Content -->
                <div style="display:flex;flex-direction:column;gap:14px;">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                        <div class="ppb-sc-field">
                            <label class="ppb-sc-label">Tipe Slide</label>
                            <select name="slides[<?php echo esc_attr($idx_attr); ?>][type]" class="slide-type-select ppb-sc-select">
                                <option value="image" <?php selected($slide_type, 'image'); ?>>🖼 Foto / Brosur Pengumuman</option>
                                <option value="video" <?php selected($slide_type, 'video'); ?>>🎥 Video Profil / Sinematik</option>
                                <option value="card" <?php selected($slide_type, 'card'); ?>>🏛 Kartu Panggung LAMDIK (3 Metrik)</option>
                                <option value="pinned_post" <?php selected($slide_type, 'pinned_post'); ?>>📌 Berita Tersemat</option>
                            </select>
                        </div>
                        <div class="ppb-sc-field">
                            <label class="ppb-sc-label">Target Perangkat</label>
                            <select name="slides[<?php echo esc_attr($idx_attr); ?>][device_target]" class="slide-device-select ppb-sc-select">
                                <option value="all" <?php selected($device, 'all'); ?>>🌐 Semua Perangkat</option>
                                <option value="desktop_only" <?php selected($device, 'desktop_only'); ?>>🖥 Khusus Desktop</option>
                                <option value="mobile_only" <?php selected($device, 'mobile_only'); ?>>📱 Khusus Mobile (HP)</option>
                            </select>
                        </div>
                    </div>

                    <div class="field-display-mode" style="background:var(--shadcn-surface, #fafafa);border:1px solid var(--shadcn-border, #e4e4e7);border-radius:calc(var(--shadcn-radius, 0.5rem) - 2px);padding:12px 14px;<?php echo in_array($slide_type, ['image', 'pinned_post'], true) ? '' : 'display:none;'; ?>">
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                            <div class="ppb-sc-field">
                                <label class="ppb-sc-label">Mode Tampilan Gambar</label>
                                <select name="slides[<?php echo esc_attr($idx_attr); ?>][display_mode]" class="slide-display-mode-select ppb-sc-select">
                                    <option value="poster" <?php selected($display_mode, 'poster'); ?>>Poster / Infografis Utuh</option>
                                    <option value="editorial" <?php selected($display_mode, 'editorial'); ?>>Latar Penuh + Teks Overlay</option>
                                </select>
                            </div>
                            <div class="ppb-sc-field">
                                <label class="ppb-sc-label">Tampilan Mobile (HP)</label>
                                <select name="slides[<?php echo esc_attr($idx_attr); ?>][mobile_layout]" class="slide-mobile-layout-select ppb-sc-select">
                                    <option value="stacked" <?php selected($mobile_layout, 'stacked'); ?>>Gambar Atas, Teks Bawah</option>
                                    <option value="overlay" <?php selected($mobile_layout, 'overlay'); ?>>Gambar Latar (Overlay)</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Editorial Caption Fields -->
                    <div style="background:var(--shadcn-surface, #fafafa);border:1px solid var(--shadcn-border, #e4e4e7);border-radius:calc(var(--shadcn-radius, 0.5rem) - 2px);padding:14px;display:flex;flex-direction:column;gap:10px;">
                        <div style="font-family:'IBM Plex Mono',monospace;font-size:11px;font-weight:600;color:var(--shadcn-muted-fg, #71717a);letter-spacing:0.06em;">TEKS PANGGUNG &amp; CAPTION EDITORIAL</div>
                        <div style="display:grid;grid-template-columns:160px 1fr;gap:10px;">
                            <div class="ppb-sc-field">
                                <label class="ppb-sc-label" style="font-size:12px;">Badge Kiri Atas</label>
                                <input type="text" class="ppb-sc-input" name="slides[<?php echo esc_attr($idx_attr); ?>][mode_tag]" value="<?php echo esc_attr($slide['mode_tag'] ?? ''); ?>" placeholder="SOROTAN UTAMA">
                            </div>
                            <div class="ppb-sc-field">
                                <label class="ppb-sc-label" style="font-size:12px;">Kicker / Baris Sorotan</label>
                                <input type="text" class="ppb-sc-input" name="slides[<?php echo esc_attr($idx_attr); ?>][kicker]" value="<?php echo esc_attr($slide['kicker'] ?? ''); ?>" placeholder="Sorotan · Pengumuman / Kegiatan">
                            </div>
                        </div>
                        <div class="ppb-sc-field">
                            <label class="ppb-sc-label" style="font-size:12px;">Judul Utama Slide (Headline)</label>
                            <input type="text" name="slides[<?php echo esc_attr($idx_attr); ?>][headline]" class="slide-headline-input ppb-sc-input" value="<?php echo esc_attr($slide['headline'] ?? ''); ?>" placeholder="Judul utama slide..." style="font-weight:600;">
                        </div>
                        <div class="ppb-sc-field">
                            <label class="ppb-sc-label" style="font-size:12px;">Ringkasan (Summary)</label>
                            <textarea name="slides[<?php echo esc_attr($idx_attr); ?>][summary]" rows="2" class="ppb-sc-textarea" placeholder="Keterangan singkat yang tampil di overlay atau panel poster..."><?php echo esc_textarea($slide['summary'] ?? ''); ?></textarea>
                        </div>
                        <div class="ppb-sc-field">
                            <label class="ppb-sc-label" style="font-size:12px;">Judul Bar Bawah (Caption Bar)</label>
                            <input type="text" class="ppb-sc-input" name="slides[<?php echo esc_attr($idx_attr); ?>][caption_title]" value="<?php echo esc_attr($slide['caption_title'] ?? ''); ?>">
                        </div>
                    </div>

                    <!-- Card Metrics (shown when type == card) -->
                    <div class="field-card-metrics" style="background:#fffbeb;border:1px solid #fde68a;border-radius:calc(var(--shadcn-radius, 0.5rem) - 2px);padding:14px;<?php echo $slide_type === 'card' ? '' : 'display:none;'; ?>">
                        <div style="font-family:'IBM Plex Mono',monospace;font-size:11px;font-weight:600;color:#92400e;margin-bottom:8px;">KARTU PANGGUNG AKREDITASI (EYEBROW &amp; 3 METRIK)</div>
                        <div class="ppb-sc-field" style="margin-bottom:10px;">
                            <label class="ppb-sc-label" style="font-size:12px;color:#92400e;">Eyebrow Kartu</label>
                            <input type="text" class="ppb-sc-input" name="slides[<?php echo esc_attr($idx_attr); ?>][eyebrow]" value="<?php echo esc_attr($slide['eyebrow'] ?? 'AKREDITASI UNGGUL · LAMDIK'); ?>">
                        </div>
                        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;">
                            <?php for ($mi = 0; $mi < 3; $mi++) :
                                $ml = $metrics[$mi]['label'] ?? '';
                                $mv = $metrics[$mi]['val'] ?? '';
                            ?>
                                <div style="background:#ffffff;padding:8px;border-radius:6px;border:1px solid #fde68a;display:flex;flex-direction:column;gap:4px;">
                                    <input type="text" class="ppb-sc-input" name="slides[<?php echo esc_attr($idx_attr); ?>][metrics][<?php echo $mi; ?>][label]" value="<?php echo esc_attr($ml); ?>" placeholder="Jenjang (mis. S1)" style="font-weight:600;font-size:12px;">
                                    <input type="text" class="ppb-sc-input" name="slides[<?php echo esc_attr($idx_attr); ?>][metrics][<?php echo $mi; ?>][val]" value="<?php echo esc_attr($mv); ?>" placeholder="Nomor SK / Status" style="font-size:11.5px;">
                                </div>
                            <?php endfor; ?>
                        </div>
                    </div>

                    <!-- Pinned Post Selector -->
                    <div class="field-pinned-post ppb-sc-field" style="<?php echo $slide_type === 'pinned_post' ? '' : 'display:none;'; ?>">
                        <label class="ppb-sc-label">Pilih Berita dari Database</label>
                        <select name="slides[<?php echo esc_attr($idx_attr); ?>][pinned_post_id]" class="pinned-post-select ppb-sc-select">
                            <option value="">-- Pilih Berita --</option>
                            <?php foreach ($recent_posts as $p) : ?>
                                <option value="<?php echo (int)$p->ID; ?>" <?php selected($slide['pinned_post_id'] ?? '', $p->ID); ?> data-title="<?php echo esc_attr($p->post_title); ?>" data-url="<?php echo esc_url(get_permalink($p->ID)); ?>" data-thumb="<?php echo esc_url(get_the_post_thumbnail_url($p->ID, 'large') ?: ''); ?>">
                                    <?php echo esc_html($p->post_title); ?> (<?php echo esc_html(get_the_date('d M Y', $p->ID)); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Video URL Field -->
                    <div class="field-video-url" style="background:var(--shadcn-surface, #fafafa);border:1px solid var(--shadcn-border, #e4e4e7);border-radius:calc(var(--shadcn-radius, 0.5rem) - 2px);padding:12px 14px;<?php echo $slide_type === 'video' ? '' : 'display:none;'; ?>">
                        <label class="ppb-sc-label" style="display:block;margin-bottom:8px;">
                            🎥 Sumber Video Spotlight (MP4, Google Drive, atau YouTube)
                        </label>
                        <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:8px;">
                            <button type="button" class="btn-select-video ppb-sc-btn ppb-sc-btn-primary ppb-sc-btn-sm">🎞 Unggah / Pilih Video MP4</button>
                            <button type="button" class="btn-gdrive-video ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm">☁️ Link Google Drive / YouTube</button>
                            <button type="button" class="btn-clear-video ppb-sc-btn ppb-sc-btn-destructive ppb-sc-btn-sm">✕ Hapus</button>
                        </div>
                        <input type="text" name="slides[<?php echo esc_attr($idx_attr); ?>][video_url]" class="slide-video-url ppb-sc-input" value="<?php echo esc_attr($video_raw); ?>" placeholder="https://www.youtube.com/watch?v=... | https://drive.google.com/file/d/.../view | assets/video/...">
                        <div class="video-source-status ppb-sc-hint" style="margin-top:5px;">
                            <?php
                            if ($vid_gd_id !== '') {
                                echo '☁️ <strong style="color:#0D3B22;">Google Drive Video terdeteksi</strong> (ID: ' . esc_html($vid_gd_id) . ') — pastikan akses <em>Siapa saja yang memiliki link</em>.';
                            } elseif (preg_match('/youtu(\.be|be\.com)/i', $video_raw)) {
                                echo '▶️ <strong style="color:#0D3B22;">Video YouTube terdeteksi</strong> — diputar di modal video saat diklik.';
                            } elseif ($video_raw !== '') {
                                echo '🎬 <strong style="color:#0D3B22;">Video MP4 / URL</strong> — jangan lupa pasang Gambar Latar/Poster Desktop di bawah sebagai sampul awal.';
                            } else {
                                echo 'Unggah MP4 lewat Media Library atau tempel link YouTube / Google Drive video.';
                            }
                            ?>
                        </div>
                    </div>

                    <!-- Desktop Image Field -->
                    <div class="field-image-url" style="background:var(--shadcn-bg, #ffffff);border:1px solid var(--shadcn-border, #e4e4e7);border-radius:calc(var(--shadcn-radius, 0.5rem) - 2px);padding:12px 14px;">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:8px;">
                            <label class="ppb-sc-label" style="margin:0;">
                                🖼 Gambar Latar / Poster Desktop
                            </label>
                            <span class="image-source-badge ppb-sc-badge <?php echo $img_gd_id ? 'ppb-sc-badge-warning' : ($img_raw ? 'ppb-sc-badge-success' : 'ppb-sc-badge-secondary'); ?>">
                                <?php
                                if ($img_gd_id !== '') {
                                    echo '☁️ Google Drive';
                                } elseif ($img_raw !== '' && strpos($img_raw, 'assets/') === 0) {
                                    echo '📁 Aset Tema';
                                } elseif ($img_raw !== '') {
                                    echo '🖼 Media Library / URL';
                                } else {
                                    echo 'Belum dipilih';
                                }
                                ?>
                            </span>
                        </div>
                        <div style="display:flex;gap:12px;align-items:flex-start;">
                            <div class="image-preview-box" style="width:140px;height:86px;background:var(--shadcn-muted, #f4f4f5);border:1px dashed var(--shadcn-border, #e4e4e7);border-radius:6px;display:flex;align-items:center;justify-content:center;overflow:hidden;flex-shrink:0;text-align:center;">
                                <?php if (!empty($img_prev)) : ?>
                                    <img src="<?php echo esc_url($img_prev); ?>" style="width:100%;height:100%;object-fit:cover;" onerror="this.style.display='none';this.parentNode.innerHTML='<span style=&quot;font-size:10px;color:#B45309;padding:4px;&quot;>Pratinjau gagal dimuat.</span>';">
                                <?php else : ?>
                                    <span style="font-size:10.5px;color:var(--shadcn-muted-fg, #71717a);padding:6px;">Belum ada gambar</span>
                                <?php endif; ?>
                            </div>
                            <div style="flex:1;min-width:0;">
                                <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:8px;">
                                    <button type="button" class="btn-select-image ppb-sc-btn ppb-sc-btn-primary ppb-sc-btn-sm">📷 Unggah / Pilih Gambar</button>
                                    <button type="button" class="btn-gdrive-image ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm">☁️ Link Google Drive</button>
                                    <button type="button" class="btn-clear-image ppb-sc-btn ppb-sc-btn-destructive ppb-sc-btn-sm" style="<?php echo $img_raw !== '' ? '' : 'display:none;'; ?>">✕ Hapus</button>
                                </div>
                                <input type="text" name="slides[<?php echo esc_attr($idx_attr); ?>][image_url]" class="slide-image-url ppb-sc-input" value="<?php echo esc_attr($img_raw); ?>" placeholder="Tempel link Google Drive, URL Media, atau assets/img/...">
                            </div>
                        </div>
                    </div>

                    <!-- Optional Mobile Portrait Image (Collapsible Accordion) -->
                    <details class="ppb-sc-sub-accordion field-image-mobile-url">
                        <summary>
                            <span>📱 Gambar Khusus Mobile / HP (Opsional)</span>
                            <span class="image-mobile-source-badge ppb-sc-badge <?php echo $mob_gd_id ? 'ppb-sc-badge-warning' : ($img_mobile ? 'ppb-sc-badge-success' : 'ppb-sc-badge-secondary'); ?>">
                                <?php echo $mob_gd_id ? '☁️ GDrive' : ($img_mobile ? '🖼 Terpasang' : 'Opsional'); ?>
                            </span>
                        </summary>
                        <div style="padding:12px 14px;background:var(--shadcn-bg, #ffffff);display:flex;gap:12px;align-items:flex-start;">
                            <div class="image-mobile-preview-box" style="width:58px;height:74px;background:var(--shadcn-muted, #f4f4f5);border:1px dashed var(--shadcn-border, #e4e4e7);border-radius:6px;display:flex;align-items:center;justify-content:center;overflow:hidden;flex-shrink:0;text-align:center;">
                                <?php if (!empty($img_mob_p)) : ?>
                                    <img src="<?php echo esc_url($img_mob_p); ?>" style="width:100%;height:100%;object-fit:cover;">
                                <?php else : ?>
                                    <span style="font-size:9.5px;color:var(--shadcn-muted-fg, #71717a);">HP</span>
                                <?php endif; ?>
                            </div>
                            <div style="flex:1;min-width:0;">
                                <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:6px;">
                                    <button type="button" class="btn-select-image-mobile ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm">📷 Pilih Gambar HP</button>
                                    <button type="button" class="btn-gdrive-image-mobile ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm">☁️ Link GDrive HP</button>
                                    <button type="button" class="btn-clear-image-mobile ppb-sc-btn ppb-sc-btn-destructive ppb-sc-btn-sm" style="<?php echo $img_mobile !== '' ? '' : 'display:none;'; ?>">✕ Hapus</button>
                                </div>
                                <input type="text" name="slides[<?php echo esc_attr($idx_attr); ?>][image_mobile_url]" class="slide-image-mobile-url ppb-sc-input" value="<?php echo esc_attr($img_mobile); ?>" placeholder="Opsional brosur vertikal HP atau link Google Drive...">
                            </div>
                        </div>
                    </details>
                </div>

                <!-- Right Column: CTA & Collapsible Anti-Misclick Prompt -->
                <div style="background:var(--shadcn-surface, #fafafa);border:1px solid var(--shadcn-border, #e4e4e7);border-radius:calc(var(--shadcn-radius, 0.5rem) - 2px);padding:16px 18px;display:flex;flex-direction:column;gap:14px;align-self:start;">
                    <div style="font-family:'IBM Plex Mono',monospace;font-size:11px;font-weight:600;color:var(--shadcn-muted-fg, #71717a);letter-spacing:0.06em;">
                        TOMBOL AKSI (CTA)
                    </div>

                    <div class="ppb-sc-field">
                        <label class="ppb-sc-label">Teks Tombol Utama</label>
                        <input type="text" name="slides[<?php echo esc_attr($idx_attr); ?>][action_text]" class="slide-action-text-input ppb-sc-input" value="<?php echo esc_attr($action_text); ?>" style="font-weight:600;">
                    </div>

                    <div class="ppb-sc-field">
                        <label class="ppb-sc-label">URL Tujuan Tombol Utama</label>
                        <input type="text" name="slides[<?php echo esc_attr($idx_attr); ?>][target_url]" class="slide-target-url ppb-sc-input" value="<?php echo esc_attr($slide['target_url'] ?? ''); ?>" placeholder="/akademik/kurikulum/ atau https://...">
                    </div>

                    <details class="ppb-sc-sub-accordion">
                        <summary>🎯 Konfirmasi Klik Tengah (Anti Salah-Klik)</summary>
                        <div style="padding:12px 14px;background:var(--shadcn-bg, #ffffff);display:flex;flex-direction:column;gap:10px;">
                            <div class="ppb-sc-field">
                                <label class="ppb-sc-label" style="font-size:12px;">Teks Prompt Konfirmasi Tengah</label>
                                <input type="text" class="ppb-sc-input" name="slides[<?php echo esc_attr($idx_attr); ?>][prompt_text]" value="<?php echo esc_attr($prompt_text); ?>" placeholder="Lihat lebih lanjut">
                            </div>
                            <div class="ppb-sc-field">
                                <label class="ppb-sc-label" style="font-size:12px;">URL Tujuan Prompt Tengah</label>
                                <input type="text" class="ppb-sc-input" name="slides[<?php echo esc_attr($idx_attr); ?>][prompt_url]" value="<?php echo esc_attr($slide['prompt_url'] ?? ($slide['target_url'] ?? '')); ?>" placeholder="/profil/sejarah/ atau https://...">
                            </div>
                            <p class="ppb-sc-hint">Saat pengunjung menyentuh area kanvas, tombol konfirmasi muncul di tengah layar sebelum berpindah halaman.</p>
                        </div>
                    </details>
                </div>
            </div>
        </div>
    </div>
    <?php
}
}

if (!function_exists('ppb_render_spotlight_admin_page')) {
function ppb_render_spotlight_admin_page() {
    if (!current_user_can('manage_options')) return;

    wp_enqueue_media();
    wp_enqueue_script('jquery-ui-sortable');

    $slides   = ppb_get_spotlight_slides();
    $settings = ppb_get_spotlight_settings();
    $legacy_backup = get_option('ppb_spotlight_slides_legacy_backup', null);
    $has_unmerged_backup = false;
    if (is_array($legacy_backup) && !empty($legacy_backup)) {
        $curr_ids = array_map(function($s) { return (string) ($s['id'] ?? ''); }, $slides);
        foreach ($legacy_backup as $b) {
            $bid = (string) ($b['id'] ?? '');
            if ($bid !== '' && !in_array($bid, $curr_ids, true)) {
                $has_unmerged_backup = true;
                break;
            }
        }
    }

    $recent_posts = get_posts([
        'post_type'      => 'post',
        'post_status'    => 'publish',
        'posts_per_page' => 40,
        'orderby'        => 'date',
        'order'          => 'DESC',
    ]);

    $allowed_tabs = ['manual', 'order', 'auto-news', 'settings'];
    $active_tab = 'manual';
    if (!empty($_POST['ppb_active_tab'])) {
        $cand = sanitize_key(wp_unslash($_POST['ppb_active_tab']));
        if (in_array($cand, $allowed_tabs, true)) {
            $active_tab = $cand;
        }
    } elseif (!empty($_GET['tab'])) {
        $cand = sanitize_key(wp_unslash($_GET['tab']));
        if (in_array($cand, $allowed_tabs, true)) {
            $active_tab = $cand;
        }
    }

    $active_manual = array_values(array_filter($slides, function($s) {
        return !isset($s['active']) || !empty($s['active']);
    }));
    $pinned_ids = [];
    foreach ($active_manual as $ms) {
        if (($ms['type'] ?? '') === 'pinned_post' && !empty($ms['pinned_post_id'])) {
            $pinned_ids[] = (int) $ms['pinned_post_id'];
        }
    }

    $auto_count = (int) ($settings['auto_news_count'] ?? 3);
    $auto_pos   = $settings['auto_news_position'] ?? 'after';

    $auto_news_pool = function_exists('ppb_get_auto_news_spotlight_slides')
        ? ppb_get_auto_news_spotlight_slides(5, $pinned_ids)
        : [];
    $auto_news_preview = array_slice($auto_news_pool, 0, $auto_count);
    $active_auto_ids = array_map(function($s) { return (int) ($s['pinned_post_id'] ?? 0); }, $auto_news_preview);

    // Build unified sequence items for Tab "Urutan Tampil"
    $manual_seq_map = [];
    foreach ($active_manual as $m_idx => $ms) {
        $ms_id = !empty($ms['id']) ? (string) $ms['id'] : ('slide-' . $m_idx);
        $tok   = 'manual:' . $ms_id;
        $ms_title = trim((string) ($ms['headline'] ?? ($ms['caption_title'] ?? '')));
        if ($ms_title === '') $ms_title = '(Slide Tanpa Judul)';
        $manual_seq_map[$tok] = [
            'token'    => $tok,
            'kind'     => 'manual',
            'slide_id' => $ms_id,
            'title'    => $ms_title,
            'meta'     => 'Slide Manual · ' . strtoupper((string) ($ms['type'] ?? 'image')),
            'thumb'    => ppb_spotlight_resolve_preview_url($ms['image_url'] ?? ''),
            'is_card'  => (($ms['type'] ?? '') === 'card'),
        ];
    }

    $auto_seq_map = [];
    for ($ak = 1; $ak <= $auto_count; $ak++) {
        $tok = 'auto_slot:' . $ak;
        $as  = $auto_news_preview[$ak - 1] ?? null;
        $auto_seq_map[$tok] = [
            'token'    => $tok,
            'kind'     => 'auto',
            'slot'     => $ak,
            'title'    => $as ? $as['headline'] : ('Slot Berita Otomatis #' . $ak),
            'meta'     => $as ? ($as['kicker'] ?? ('Berita Otomatis #' . $ak)) : 'Menunggu berita terbaru berfoto sampul',
            'thumb'    => $as ? ($as['image_url'] ?? '') : '',
            'is_card'  => false,
        ];
    }

    $seq_items = [];
    $seq_seen  = [];
    if ($auto_pos === 'custom' && !empty($settings['sequence'])) {
        foreach ($settings['sequence'] as $tok) {
            if (isset($seq_seen[$tok])) continue;
            if (isset($manual_seq_map[$tok])) {
                $seq_items[] = $manual_seq_map[$tok];
                $seq_seen[$tok] = true;
            } elseif (isset($auto_seq_map[$tok])) {
                $seq_items[] = $auto_seq_map[$tok];
                $seq_seen[$tok] = true;
            }
        }
        foreach ($manual_seq_map as $tok => $it) {
            if (!isset($seq_seen[$tok])) {
                $seq_items[] = $it;
                $seq_seen[$tok] = true;
            }
        }
        foreach ($auto_seq_map as $tok => $it) {
            if (!isset($seq_seen[$tok])) {
                $seq_items[] = $it;
                $seq_seen[$tok] = true;
            }
        }
    } elseif ($auto_pos === 'before') {
        $seq_items = array_merge(array_values($auto_seq_map), array_values($manual_seq_map));
    } else {
        $seq_items = array_merge(array_values($manual_seq_map), array_values($auto_seq_map));
    }

    $auto_news_js_data = [];
    for ($ak = 1; $ak <= 5; $ak++) {
        $as = $auto_news_pool[$ak - 1] ?? null;
        $auto_news_js_data[(string) $ak] = [
            'title' => $as ? $as['headline'] : ('Slot Berita Otomatis #' . $ak),
            'meta'  => $as ? ($as['kicker'] ?? ('Berita Otomatis #' . $ak)) : 'Menunggu berita terbaru berfoto sampul',
            'thumb' => $as ? ($as['image_url'] ?? '') : '',
        ];
    }
    ?>
    <style id="ppb-spotlight-sc-css">
        .ppb-sp-editor-grid { display: grid; grid-template-columns: 1.15fr 0.85fr; gap: 20px; }
        @media (max-width: 960px) { .ppb-sp-editor-grid { grid-template-columns: 1fr; } }
        .ppb-seq-row {
            display: flex; align-items: center; justify-content: space-between; gap: 12px;
            padding: 10px 14px; background: var(--shadcn-bg, #ffffff);
            border: 1px solid var(--shadcn-border, #e4e4e7);
            border-radius: calc(var(--shadcn-radius, 0.5rem) - 2px);
            box-shadow: var(--shadcn-shadow-sm, 0 1px 2px rgba(0,0,0,0.04));
        }
        .ppb-seq-row:hover { border-color: #d4d4d8; background: var(--shadcn-surface, #fafafa); }
        .ppb-seq-row.is-auto { border-left: 3px solid var(--shadcn-primary, #0D3B22); }
        .ppb-auto-news-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 10px; }
        .ppb-sc-tabs-list { display: inline-flex; align-items: center; flex-wrap: wrap; gap: 4px; background: var(--shadcn-muted, #f4f4f5); border: 1px solid var(--shadcn-border, #e4e4e7); padding: 4px; border-radius: var(--shadcn-radius, 0.5rem); margin-bottom: 16px; }
        .ppb-sc-tab-trigger { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 6px; font-size: 13px; font-weight: 500; color: var(--shadcn-muted-fg, #71717a); background: transparent; border: none; cursor: pointer; }
        .ppb-sc-tab-trigger.is-active { background: var(--shadcn-bg, #ffffff); color: var(--shadcn-fg, #09090b); font-weight: 600; box-shadow: 0 1px 2px rgba(0,0,0,0.08); }
        .ppb-sc-tab-panel { display: none; }
        .ppb-sc-tab-panel.is-active { display: block; }
        .ppb-sc-accordion-item { background: var(--shadcn-card, #ffffff); border: 1px solid var(--shadcn-border, #e4e4e7); border-radius: var(--shadcn-radius, 0.5rem); overflow: hidden; }
        .ppb-sc-accordion-header { padding: 12px 16px; background: var(--shadcn-bg, #ffffff); display: flex; align-items: center; justify-content: space-between; gap: 12px; cursor: pointer; }
        .ppb-sc-accordion-body { padding: 18px 20px; border-top: 1px solid var(--shadcn-border, #e4e4e7); background: var(--shadcn-bg, #ffffff); }
        .ppb-sc-sortable-placeholder { border: 2px dashed #a1a1aa; background: var(--shadcn-muted, #f4f4f5); border-radius: 8px; min-height: 56px; }
    </style>

    <div class="wrap ppb-sc-wrap">

        <!-- Page Header (shadcn/ui clean surface) -->
        <div class="ppb-sc-card" style="padding:20px 24px;margin-bottom:18px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;">
            <div>
                <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px;flex-wrap:wrap;">
                    <span class="ppb-sc-badge ppb-sc-badge-secondary">PPB FIP UNM · Hero Stage 100vh</span>
                    <span class="ppb-sc-badge ppb-sc-badge-success">
                        <span id="ppb-header-total-active"><?php echo count($seq_items); ?></span> Slide Aktif di Beranda
                    </span>
                </div>
                <h1 style="margin:0 0 4px;font-size:22px;font-weight:700;color:var(--shadcn-fg, #09090b);line-height:1.25;">
                    Spotlight Beranda
                </h1>
                <p class="ppb-sc-card-desc" style="margin:0;">
                    Kelola slide manual, atur urutan tampil gabungan, pilih jumlah berita otomatis (0–5), dan pengecualian per berita.
                </p>
            </div>
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <a href="<?php echo esc_url(home_url('/')); ?>" target="_blank" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm">
                    <span>Lihat Beranda</span>
                    <span>&nearr;</span>
                </a>
                <button type="submit" form="ppb-spotlight-form" class="ppb-sc-btn ppb-sc-btn-primary ppb-sc-btn-sm">
                    Simpan Perubahan
                </button>
            </div>
        </div>

        <?php settings_errors('ppb_spotlight_notices'); ?>

        <?php if ($has_unmerged_backup) : ?>
        <div class="notice notice-warning" style="padding:12px 16px;border-left:4px solid #F5B82E;display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;margin:0 0 16px;">
            <div style="font-size:13px;color:var(--shadcn-fg, #09090b);">
                <strong>Cadangan slide spotlight sebelumnya terdeteksi.</strong> Pulihkan untuk menggabungkan slide lama tanpa menimpa slide baru.
            </div>
            <button type="button" id="btn-restore-legacy" class="ppb-sc-btn ppb-sc-btn-primary ppb-sc-btn-sm">
                Pulihkan &amp; Gabungkan Slide
            </button>
        </div>
        <?php endif; ?>

        <form method="post" action="" id="ppb-spotlight-form">
            <?php wp_nonce_field('ppb_spotlight_nonce', 'ppb_spotlight_nonce_field'); ?>
            <input type="hidden" name="ppb_spotlight_action" id="ppb_spotlight_action" value="save_slides">
            <input type="hidden" name="ppb_active_tab" id="ppb_active_tab" value="<?php echo esc_attr($active_tab); ?>">

            <!-- Tabs Navigation -->
            <div class="ppb-sc-tabs-list" role="tablist" aria-label="Kategori Pengaturan Spotlight">
                <button type="button" role="tab" class="ppb-sc-tab-trigger <?php echo $active_tab === 'manual' ? 'is-active' : ''; ?>" data-sp-tab="manual" aria-selected="<?php echo $active_tab === 'manual' ? 'true' : 'false'; ?>">
                    <span>Slide Manual</span>
                    <span class="ppb-sc-badge ppb-sc-badge-secondary" id="ppb-tab-count-manual"><?php echo count($slides); ?></span>
                </button>
                <button type="button" role="tab" class="ppb-sc-tab-trigger <?php echo $active_tab === 'order' ? 'is-active' : ''; ?>" data-sp-tab="order" aria-selected="<?php echo $active_tab === 'order' ? 'true' : 'false'; ?>">
                    <span>Urutan Tampil</span>
                    <span class="ppb-sc-badge ppb-sc-badge-secondary" id="ppb-tab-count-order"><?php echo count($seq_items); ?></span>
                </button>
                <button type="button" role="tab" class="ppb-sc-tab-trigger <?php echo $active_tab === 'auto-news' ? 'is-active' : ''; ?>" data-sp-tab="auto-news" aria-selected="<?php echo $active_tab === 'auto-news' ? 'true' : 'false'; ?>">
                    <span>Berita Otomatis</span>
                    <span class="ppb-sc-badge ppb-sc-badge-secondary" id="ppb-tab-count-auto"><?php echo (int) $auto_count; ?></span>
                </button>
                <button type="button" role="tab" class="ppb-sc-tab-trigger <?php echo $active_tab === 'settings' ? 'is-active' : ''; ?>" data-sp-tab="settings" aria-selected="<?php echo $active_tab === 'settings' ? 'true' : 'false'; ?>">
                    <span>Pengaturan</span>
                </button>
            </div>

            <!-- TAB 1: SLIDE MANUAL (ACCORDION + SORTABLE) -->
            <div class="ppb-sc-tab-panel <?php echo $active_tab === 'manual' ? 'is-active' : ''; ?>" data-sp-panel="manual">
                <div class="ppb-sc-card" style="margin-bottom:20px;">
                    <div class="ppb-sc-card-header">
                        <div>
                            <h2 class="ppb-sc-card-title">Daftar Slide Manual (<span id="ppb-slide-total-count"><?php echo count($slides); ?></span>)</h2>
                            <p class="ppb-sc-card-desc">Seret ikon <strong>⋮⋮</strong> atau gunakan tombol <strong>↑ / ↓</strong> untuk mengubah urutan, lalu klik <strong>Edit</strong> untuk membuka detail slide.</p>
                        </div>
                        <div style="display:flex;gap:6px;flex-wrap:wrap;">
                            <button type="button" id="btn-expand-all-slides" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm">Buka Semua</button>
                            <button type="button" id="btn-collapse-all-slides" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm">Tutup Semua</button>
                            <button type="button" id="btn-add-slide" class="ppb-sc-btn ppb-sc-btn-primary ppb-sc-btn-sm">+ Tambah Slide</button>
                        </div>
                    </div>
                    <div class="ppb-sc-card-body">
                        <div id="slides-container" style="display:flex;flex-direction:column;gap:10px;">
                            <?php foreach ($slides as $index => $slide) : ?>
                                <?php ppb_render_spotlight_slide_card($index, $slide, $recent_posts, false); ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 2: URUTAN TAMPIL GABUNGAN (MANUAL + BERITA OTOMATIS) -->
            <div class="ppb-sc-tab-panel <?php echo $active_tab === 'order' ? 'is-active' : ''; ?>" data-sp-panel="order">
                <div class="ppb-sc-card" style="margin-bottom:20px;">
                    <div class="ppb-sc-card-header">
                        <div>
                            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                <h2 class="ppb-sc-card-title">Urutan Tampil Spotlight di Beranda</h2>
                                <span id="ppb-seq-mode-badge" class="ppb-sc-badge <?php echo $auto_pos === 'custom' ? 'ppb-sc-badge-default' : 'ppb-sc-badge-secondary'; ?>">
                                    <?php echo $auto_pos === 'custom' ? 'Urutan Kustom' : ($auto_pos === 'before' ? 'Berita di Awal' : 'Berita di Akhir'); ?>
                                </span>
                            </div>
                            <p class="ppb-sc-card-desc">
                                Atur posisi tampil gabungan antara slide manual aktif dan slot berita terbaru otomatis. Seret atau klik <strong>↑ / ↓</strong> untuk menyusun urutan bebas (misal menyisipkan berita di antara slide manual).
                            </p>
                        </div>
                        <div style="display:flex;gap:6px;flex-wrap:wrap;">
                            <button type="button" id="btn-seq-preset-after" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm">Berita di Akhir</button>
                            <button type="button" id="btn-seq-preset-before" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm">Berita di Awal</button>
                        </div>
                    </div>
                    <div class="ppb-sc-card-body">
                        <div id="ppb-sequence-list" style="display:flex;flex-direction:column;gap:8px;">
                            <?php foreach ($seq_items as $s_i => $item) :
                                $is_auto = ($item['kind'] === 'auto');
                            ?>
                            <div class="ppb-seq-row <?php echo $is_auto ? 'is-auto' : 'is-manual'; ?>" data-seq-token="<?php echo esc_attr($item['token']); ?>" data-seq-kind="<?php echo esc_attr($item['kind']); ?>">
                                <input type="hidden" name="spotlight_sequence[]" value="<?php echo esc_attr($item['token']); ?>">
                                <div style="display:flex;align-items:center;gap:10px;min-width:0;flex:1;">
                                    <span class="seq-handle" title="Seret untuk ubah urutan" style="cursor:grab;color:var(--shadcn-muted-fg, #71717a);font-size:15px;line-height:1;padding:4px 2px;user-select:none;">&#8942;&#8942;</span>
                                    <div style="display:inline-flex;align-items:center;gap:3px;flex-shrink:0;">
                                        <button type="button" class="btn-seq-up ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-icon" title="Naikkan">&uarr;</button>
                                        <button type="button" class="btn-seq-down ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-icon" title="Turunkan">&darr;</button>
                                    </div>
                                    <span class="seq-pos-num ppb-sc-badge ppb-sc-badge-secondary" style="font-family:'IBM Plex Mono',monospace;min-width:28px;justify-content:center;"><?php echo esc_html(sprintf('%02d', $s_i + 1)); ?></span>
                                    <div style="width:44px;height:30px;border-radius:4px;background:var(--shadcn-muted, #f4f4f5);border:1px solid var(--shadcn-border, #e4e4e7);overflow:hidden;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                        <?php if (!empty($item['is_card'])) : ?>
                                            <span style="font-size:13px;">🏛️</span>
                                        <?php elseif (!empty($item['thumb'])) : ?>
                                            <img src="<?php echo esc_url($item['thumb']); ?>" alt="" style="width:100%;height:100%;object-fit:cover;">
                                        <?php else : ?>
                                            <span style="font-size:11px;color:var(--shadcn-muted-fg, #71717a);"><?php echo $is_auto ? '📰' : '🖼'; ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div style="min-width:0;">
                                        <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                            <span class="ppb-sc-badge <?php echo $is_auto ? 'ppb-sc-badge-default' : 'ppb-sc-badge-outline'; ?>">
                                                <?php echo $is_auto ? ('Berita Otomatis #' . (int) $item['slot']) : 'Slide Manual'; ?>
                                            </span>
                                            <span style="font-size:13px;font-weight:600;color:var(--shadcn-fg, #09090b);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                                <?php echo esc_html($item['title']); ?>
                                            </span>
                                        </div>
                                        <div style="font-size:11.5px;color:var(--shadcn-muted-fg, #71717a);margin-top:2px;">
                                            <?php echo esc_html($item['meta']); ?>
                                        </div>
                                    </div>
                                </div>
                                <div style="flex-shrink:0;">
                                    <?php if ($is_auto) : ?>
                                        <button type="button" class="btn-seq-goto-auto ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm">Atur Berita</button>
                                    <?php else : ?>
                                        <button type="button" class="btn-seq-edit-manual ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm" data-slide-id="<?php echo esc_attr($item['slide_id']); ?>">Edit Slide</button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <p id="ppb-sequence-empty" class="ppb-sc-hint" style="<?php echo empty($seq_items) ? '' : 'display:none;'; ?>margin-top:8px;">
                            Belum ada slide aktif. Aktifkan minimal satu slide manual atau pilih jumlah berita otomatis di tab Berita Otomatis.
                        </p>
                    </div>
                </div>
            </div>

            <!-- TAB 3: BERITA OTOMATIS & PENGECUALIAN -->
            <div class="ppb-sc-tab-panel <?php echo $active_tab === 'auto-news' ? 'is-active' : ''; ?>" data-sp-panel="auto-news">
                <div class="ppb-sc-card" style="margin-bottom:20px;">
                    <div class="ppb-sc-card-header">
                        <div>
                            <h2 class="ppb-sc-card-title">Berita Terbaru Otomatis &amp; Pengecualian</h2>
                            <p class="ppb-sc-card-desc">
                                Tentukan jumlah berita terbaru (0–5) yang otomatis masuk ke Spotlight Beranda. Berita tanpa foto sampul dilewati otomatis.
                            </p>
                        </div>
                        <a href="<?php echo esc_url(admin_url('edit.php')); ?>" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm">
                            Kelola Semua Berita &rarr;
                        </a>
                    </div>
                    <div class="ppb-sc-card-body">
                        <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(240px, 1fr));gap:16px;margin-bottom:18px;padding-bottom:16px;border-bottom:1px solid var(--shadcn-border, #e4e4e7);">
                            <div class="ppb-sc-field">
                                <label class="ppb-sc-label" for="spotlight_auto_news_count">Jumlah Berita Otomatis</label>
                                <select id="spotlight_auto_news_count" name="spotlight_auto_news_count" class="ppb-sc-select">
                                    <option value="0" <?php selected($auto_count, 0); ?>>Nonaktif (0 berita)</option>
                                    <option value="1" <?php selected($auto_count, 1); ?>>1 Berita Terbaru</option>
                                    <option value="2" <?php selected($auto_count, 2); ?>>2 Berita Terbaru</option>
                                    <option value="3" <?php selected($auto_count, 3); ?>>3 Berita Terbaru (Bawaan)</option>
                                    <option value="4" <?php selected($auto_count, 4); ?>>4 Berita Terbaru</option>
                                    <option value="5" <?php selected($auto_count, 5); ?>>5 Berita Terbaru</option>
                                </select>
                            </div>

                            <div class="ppb-sc-field">
                                <label class="ppb-sc-label" for="spotlight_auto_news_position">Posisi Slide Berita Otomatis</label>
                                <select id="spotlight_auto_news_position" name="spotlight_auto_news_position" class="ppb-sc-select">
                                    <option value="after" <?php selected($auto_pos, 'after'); ?>>Setelah Slide Manual (Bawaan)</option>
                                    <option value="before" <?php selected($auto_pos, 'before'); ?>>Sebelum Slide Manual (Paling Awal)</option>
                                    <option value="custom" <?php selected($auto_pos, 'custom'); ?>>Urutan Kustom (Atur di Tab Urutan Tampil)</option>
                                </select>
                            </div>
                        </div>

                        <?php $preview_recent_posts = array_slice((array) $recent_posts, 0, 15); ?>
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:12px;">
                            <div class="ppb-sc-label">Daftar Berita Terbaru (Centang Kecualikan untuk menyembunyikan dari Spotlight)</div>
                            <input type="search" id="ppb-auto-news-filter" class="ppb-sc-input" placeholder="Cari judul berita..." style="max-width:260px;">
                        </div>

                        <?php if (empty($preview_recent_posts)) : ?>
                            <p class="ppb-sc-hint">Belum ada berita terbit.</p>
                        <?php else : ?>
                            <div class="ppb-auto-news-grid" id="ppb-auto-news-list">
                                <?php foreach ($preview_recent_posts as $rp) :
                                    $rp_id        = (int) $rp->ID;
                                    $rp_has_thumb = has_post_thumbnail($rp_id);
                                    $rp_thumb     = $rp_has_thumb ? get_the_post_thumbnail_url($rp_id, 'thumbnail') : '';
                                    $rp_excluded  = (get_post_meta($rp_id, '_ppb_berita_exclude_spotlight', true) === '1');
                                    $rp_in_spot   = in_array($rp_id, $active_auto_ids, true);
                                    $rp_cats      = get_the_category($rp_id);
                                    $rp_cat_name  = (!empty($rp_cats) && !is_wp_error($rp_cats)) ? $rp_cats[0]->name : 'Berita';
                                ?>
                                <div class="ppb-auto-news-item" data-title="<?php echo esc_attr(strtolower($rp->post_title)); ?>" style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 12px;border:1px solid <?php echo $rp_in_spot ? '#86efac' : 'var(--shadcn-border, #e4e4e7)'; ?>;background:<?php echo $rp_in_spot ? '#f0fdf4' : 'var(--shadcn-surface, #fafafa)'; ?>;border-radius:calc(var(--shadcn-radius, 0.5rem) - 2px);">
                                    <input type="hidden" name="auto_news_listed_ids[]" value="<?php echo $rp_id; ?>">
                                    <div style="display:flex;align-items:center;gap:10px;min-width:0;flex:1;">
                                        <?php if ($rp_thumb) : ?>
                                            <img src="<?php echo esc_url($rp_thumb); ?>" alt="" style="width:44px;height:36px;object-fit:cover;border-radius:4px;flex-shrink:0;border:1px solid var(--shadcn-border, #e4e4e7);">
                                        <?php else : ?>
                                            <div style="width:44px;height:36px;border-radius:4px;background:var(--shadcn-muted, #f4f4f5);color:var(--shadcn-muted-fg, #71717a);font-size:9.5px;font-weight:700;display:flex;align-items:center;justify-content:center;text-align:center;flex-shrink:0;border:1px solid var(--shadcn-border, #e4e4e7);">No Foto</div>
                                        <?php endif; ?>
                                        <div style="min-width:0;">
                                            <div style="font-size:12.5px;font-weight:600;color:var(--shadcn-fg, #09090b);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="<?php echo esc_attr($rp->post_title); ?>">
                                                <?php echo esc_html($rp->post_title); ?>
                                            </div>
                                            <div style="font-size:11px;color:var(--shadcn-muted-fg, #71717a);margin-top:3px;display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                                <span><?php echo esc_html($rp_cat_name); ?> &middot; <?php echo esc_html(get_the_date('d M Y', $rp_id)); ?></span>
                                                <?php if ($rp_in_spot) : ?>
                                                    <span class="ppb-sc-badge ppb-sc-badge-success" style="font-size:10px;padding:1px 6px;">Aktif</span>
                                                <?php elseif ($rp_excluded) : ?>
                                                    <span class="ppb-sc-badge ppb-sc-badge-destructive" style="font-size:10px;padding:1px 6px;">Dikecualikan</span>
                                                <?php elseif (!$rp_has_thumb) : ?>
                                                    <span class="ppb-sc-badge ppb-sc-badge-warning" style="font-size:10px;padding:1px 6px;">Tanpa Foto</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <label class="ppb-sc-switch" title="Kecualikan berita ini dari Spotlight">
                                        <input type="checkbox" name="exclude_spotlight_posts[]" value="<?php echo $rp_id; ?>" <?php checked($rp_excluded); ?>>
                                        <span class="ppb-sc-switch-track"></span>
                                        <span>Kecualikan</span>
                                    </label>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- TAB 4: PENGATURAN GLOBAL & PEMULIHAN -->
            <div class="ppb-sc-tab-panel <?php echo $active_tab === 'settings' ? 'is-active' : ''; ?>" data-sp-panel="settings">
                <div class="ppb-sc-card" style="margin-bottom:16px;">
                    <div class="ppb-sc-card-header">
                        <div>
                            <h2 class="ppb-sc-card-title">Pengaturan Tampilan &amp; Slider</h2>
                            <p class="ppb-sc-card-desc">Konfigurasi transisi autoplay, kecepatan, rasio media, dan ketinggian di layar mobile.</p>
                        </div>
                    </div>
                    <div class="ppb-sc-card-body" style="display:grid;grid-template-columns:repeat(auto-fit, minmax(230px, 1fr));gap:18px;align-items:start;">
                        <div class="ppb-sc-field">
                            <span class="ppb-sc-label">Autoplay Slider</span>
                            <label class="ppb-sc-switch-row" style="padding:9px 12px;justify-content:space-between;align-items:center;">
                                <span class="ppb-sc-hint" style="color:var(--shadcn-fg, #09090b);font-weight:500;">Slide berganti otomatis</span>
                                <span class="ppb-sc-switch">
                                    <input type="checkbox" name="spotlight_autoplay" value="1" <?php checked($settings['autoplay'], '1'); ?>>
                                    <span class="ppb-sc-switch-track"></span>
                                </span>
                            </label>
                        </div>

                        <div class="ppb-sc-field">
                            <label class="ppb-sc-label" for="spotlight_speed">Durasi Per Slide (detik)</label>
                            <input id="spotlight_speed" type="number" name="spotlight_speed" min="4" max="30" value="<?php echo esc_attr($settings['speed']); ?>" class="ppb-sc-input" style="max-width:140px;">
                        </div>

                        <div class="ppb-sc-field">
                            <label class="ppb-sc-label" for="spotlight_fit_mode">Kesesuaian Media</label>
                            <select id="spotlight_fit_mode" name="spotlight_fit_mode" class="ppb-sc-select">
                                <option value="cover" <?php selected($settings['fit_mode'], 'cover'); ?>>Penuhi Layar 100vh (Cover)</option>
                                <option value="contain" <?php selected($settings['fit_mode'], 'contain'); ?>>Utuh Tidak Terpotong (Contain)</option>
                            </select>
                        </div>

                        <div class="ppb-sc-field">
                            <label class="ppb-sc-label" for="spotlight_mobile_height">Tinggi di Layar HP (Mobile)</label>
                            <select id="spotlight_mobile_height" name="spotlight_mobile_height" class="ppb-sc-select">
                                <option value="fullscreen" <?php selected($settings['mobile_height_mode'] ?? 'fullscreen', 'fullscreen'); ?>>Layar Penuh (100dvh)</option>
                                <option value="cinema" <?php selected($settings['mobile_height_mode'] ?? 'fullscreen', 'cinema'); ?>>Proporsional Cinema (72vh)</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="ppb-sc-card" style="margin-bottom:20px;">
                    <div class="ppb-sc-card-header">
                        <div>
                            <h3 class="ppb-sc-card-title">Reset &amp; Pemulihan Slide Bawaan</h3>
                            <p class="ppb-sc-card-desc">Kembalikan daftar slide manual ke 3 slide standar Editorial Calm (slide lama otomatis dicadangkan).</p>
                        </div>
                        <button type="button" id="btn-reset-default" class="ppb-sc-btn ppb-sc-btn-destructive ppb-sc-btn-sm">
                            Reset ke 3 Slide Bawaan
                        </button>
                    </div>
                </div>
            </div>

            <!-- Sticky Save Floating Bar -->
            <div class="ppb-sc-sticky-bar">
                <div style="color:var(--shadcn-muted-fg, #71717a);font-size:13px;">
                    Perubahan pada seluruh tab disimpan bersamaan saat Anda menekan tombol simpan.
                </div>
                <div style="display:flex;gap:8px;align-items:center;">
                    <button type="submit" class="ppb-sc-btn ppb-sc-btn-primary">
                        Simpan Semua Perubahan
                    </button>
                </div>
            </div>
        </form>
    </div>

    <?php
    $blank_slide = [
        'id'               => '',
        'type'             => 'image',
        'display_mode'     => 'poster',
        'mobile_layout'    => 'stacked',
        'device_target'    => 'all',
        'mode_tag'         => 'SOROTAN BARU',
        'kicker'           => '',
        'eyebrow'          => 'AKREDITASI UNGGUL · LAMDIK',
        'headline'         => '',
        'summary'          => '',
        'caption_title'    => '',
        'video_url'        => '',
        'image_url'        => '',
        'image_mobile_url' => '',
        'target_url'       => '/profil/',
        'action_text'      => 'Lihat lebih lanjut',
        'prompt_text'      => 'Lihat lebih lanjut',
        'prompt_url'       => '/profil/',
        'metrics'          => [],
        'pinned_post_id'   => '',
        'active'           => 1,
        'order'            => 1,
    ];
    ?>
    <script type="text/html" id="tmpl-ppb-spotlight-slide">
        <?php ppb_render_spotlight_slide_card('__INDEX__', $blank_slide, $recent_posts, true); ?>
    </script>

    <script>
    jQuery(document).ready(function($) {
        var themeBase = <?php echo wp_json_encode(trailingslashit(get_template_directory_uri())); ?>;
        var autoNewsData = <?php echo wp_json_encode($auto_news_js_data); ?>;
        var nextSlideIndex = $('#slides-container > .ppb-slide-card').length;

        function escHtml(str) {
            return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }

        function extractGdriveId(val) {
            if (!val) return '';
            var m = val.match(/drive\.google\.com\/(?:file\/d\/|thumbnail\?id=|open\?id=|uc\?(?:[^&]*&)*id=)([a-zA-Z0-9_-]{10,})/i)
                || val.match(/drive\.google\.com\/[^\s]*?\/d\/([a-zA-Z0-9_-]{10,})/i)
                || val.match(/lh3\.googleusercontent\.com\/d\/([a-zA-Z0-9_-]{10,})/i);
            return m ? m[1] : '';
        }

        function resolvePreviewUrl(val) {
            val = (val || '').trim();
            if (!val) return '';
            var gdId = extractGdriveId(val);
            if (gdId) {
                return 'https://drive.google.com/thumbnail?id=' + gdId + '&sz=w1200';
            }
            if (val.indexOf('dropbox.com') !== -1) {
                return val.replace('www.dropbox.com', 'dl.dropboxusercontent.com').replace(/\?dl=[01]$/, '');
            }
            return val.indexOf('assets/') === 0 ? (themeBase + val) : val;
        }

        /* ── Tabs Management ── */
        function switchSpotlightTab(tabKey) {
            if (!tabKey) return;
            $('.ppb-sc-tab-trigger').each(function() {
                var active = ($(this).attr('data-sp-tab') === tabKey);
                $(this).toggleClass('is-active', active).attr('aria-selected', active ? 'true' : 'false');
            });
            $('.ppb-sc-tab-panel').each(function() {
                $(this).toggleClass('is-active', $(this).attr('data-sp-panel') === tabKey);
            });
            $('#ppb_active_tab').val(tabKey);
            try {
                window.sessionStorage.setItem('ppb_spotlight_active_tab', tabKey);
            } catch (err) {}
        }

        $(document).on('click', '.ppb-sc-tab-trigger', function() {
            switchSpotlightTab($(this).attr('data-sp-tab'));
        });

        // Restore last active tab when not explicitly overridden by GET/POST
        <?php if (empty($_POST['ppb_active_tab']) && empty($_GET['tab'])) : ?>
        try {
            var savedTab = window.sessionStorage.getItem('ppb_spotlight_active_tab');
            if (savedTab && $('.ppb-sc-tab-trigger[data-sp-tab="' + savedTab + '"]').length) {
                switchSpotlightTab(savedTab);
            }
        } catch (err) {}
        <?php endif; ?>

        /* ── Accordion Controls ── */
        function setCardOpen($card, open) {
            var $body = $card.find('.slide-body');
            var $btn  = $card.find('.btn-toggle-slide');
            if (open) {
                $body.stop(true, true).slideDown(160);
                $btn.html('Tutup &#9652;');
            } else {
                $body.stop(true, true).slideUp(160);
                $btn.html('Edit &#9662;');
            }
        }

        $(document).on('click', '.btn-toggle-slide', function(e) {
            e.stopPropagation();
            var $card = $(this).closest('.ppb-slide-card');
            setCardOpen($card, !$card.find('.slide-body').is(':visible'));
        });

        $(document).on('click', '.ppb-slide-header', function(e) {
            if ($(e.target).closest('button, input, label, select, a, .slide-handle').length) {
                return;
            }
            var $card = $(this).closest('.ppb-slide-card');
            setCardOpen($card, !$card.find('.slide-body').is(':visible'));
        });

        $('#btn-expand-all-slides').on('click', function() {
            $('#slides-container > .ppb-slide-card').each(function() {
                setCardOpen($(this), true);
            });
        });

        $('#btn-collapse-all-slides').on('click', function() {
            $('#slides-container > .ppb-slide-card').each(function() {
                setCardOpen($(this), false);
            });
        });

        /* ── Unified Sequence Builder & Sync ── */
        function updateSequenceNumbersAndBadge() {
            var $rows = $('#ppb-sequence-list > .ppb-seq-row');
            $rows.each(function(idx) {
                var num = idx + 1;
                $(this).find('.seq-pos-num').text(num < 10 ? ('0' + num) : String(num));
            });
            $('#ppb-sequence-empty').toggle($rows.length === 0);
            $('#ppb-tab-count-order').text($rows.length);
            $('#ppb-header-total-active').text($rows.length);

            var pos = $('#spotlight_auto_news_position').val() || 'after';
            var $badge = $('#ppb-seq-mode-badge');
            if (pos === 'custom') {
                $badge.text('Urutan Kustom').removeClass('ppb-sc-badge-secondary').addClass('ppb-sc-badge-default');
            } else if (pos === 'before') {
                $badge.text('Berita di Awal').removeClass('ppb-sc-badge-default').addClass('ppb-sc-badge-secondary');
            } else {
                $badge.text('Berita di Akhir').removeClass('ppb-sc-badge-default').addClass('ppb-sc-badge-secondary');
            }
        }

        function buildSequenceRowHtml(item, posNum) {
            var numStr = posNum < 10 ? ('0' + posNum) : String(posNum);
            var isAuto = (item.kind === 'auto');
            var thumbHtml = '';
            if (item.isCard) {
                thumbHtml = '<span style="font-size:13px;">🏛️</span>';
            } else if (item.thumb) {
                thumbHtml = '<img src="' + escHtml(item.thumb) + '" alt="" style="width:100%;height:100%;object-fit:cover;">';
            } else {
                thumbHtml = '<span style="font-size:11px;color:var(--shadcn-muted-fg, #71717a);">' + (isAuto ? '📰' : '🖼') + '</span>';
            }
            var badgeClass = isAuto ? 'ppb-sc-badge-default' : 'ppb-sc-badge-outline';
            var badgeText  = isAuto ? ('Berita Otomatis #' + item.slot) : 'Slide Manual';
            var actionBtn  = isAuto
                ? '<button type="button" class="btn-seq-goto-auto ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm">Atur Berita</button>'
                : '<button type="button" class="btn-seq-edit-manual ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm" data-slide-id="' + escHtml(item.slideId) + '">Edit Slide</button>';

            return '<div class="ppb-seq-row ' + (isAuto ? 'is-auto' : 'is-manual') + '" data-seq-token="' + escHtml(item.token) + '" data-seq-kind="' + escHtml(item.kind) + '">'
                + '<input type="hidden" name="spotlight_sequence[]" value="' + escHtml(item.token) + '">'
                + '<div style="display:flex;align-items:center;gap:10px;min-width:0;flex:1;">'
                + '<span class="seq-handle" title="Seret untuk ubah urutan" style="cursor:grab;color:var(--shadcn-muted-fg, #71717a);font-size:15px;line-height:1;padding:4px 2px;user-select:none;">&#8942;&#8942;</span>'
                + '<div style="display:inline-flex;align-items:center;gap:3px;flex-shrink:0;">'
                + '<button type="button" class="btn-seq-up ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-icon" title="Naikkan">&uarr;</button>'
                + '<button type="button" class="btn-seq-down ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-icon" title="Turunkan">&darr;</button>'
                + '</div>'
                + '<span class="seq-pos-num ppb-sc-badge ppb-sc-badge-secondary" style="font-family:\'IBM Plex Mono\',monospace;min-width:28px;justify-content:center;">' + numStr + '</span>'
                + '<div style="width:44px;height:30px;border-radius:4px;background:var(--shadcn-muted, #f4f4f5);border:1px solid var(--shadcn-border, #e4e4e7);overflow:hidden;display:flex;align-items:center;justify-content:center;flex-shrink:0;">' + thumbHtml + '</div>'
                + '<div style="min-width:0;">'
                + '<div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">'
                + '<span class="ppb-sc-badge ' + badgeClass + '">' + escHtml(badgeText) + '</span>'
                + '<span style="font-size:13px;font-weight:600;color:var(--shadcn-fg, #09090b);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + escHtml(item.title) + '</span>'
                + '</div>'
                + '<div style="font-size:11.5px;color:var(--shadcn-muted-fg, #71717a);margin-top:2px;">' + escHtml(item.meta) + '</div>'
                + '</div>'
                + '</div>'
                + '<div style="flex-shrink:0;">' + actionBtn + '</div>'
                + '</div>';
        }

        function syncSequenceListFromState() {
            var manualList = [];
            $('#slides-container > .ppb-slide-card').each(function() {
                var $card = $(this);
                if (!$card.find('.slide-active-checkbox').is(':checked')) return;
                var slideId = $card.find('.slide-id-input').val() || '';
                if (!slideId) return;
                var sType  = $card.find('.slide-type-select').val() || 'image';
                var title  = ($card.find('.slide-headline-input').val() || '').trim() || '(Slide Tanpa Judul)';
                var imgVal = ($card.find('.slide-image-url').val() || '').trim();
                manualList.push({
                    token: 'manual:' + slideId,
                    kind: 'manual',
                    slideId: slideId,
                    title: title,
                    meta: 'Slide Manual · ' + sType.toUpperCase(),
                    thumb: resolvePreviewUrl(imgVal),
                    isCard: (sType === 'card')
                });
            });

            var autoCount = parseInt($('#spotlight_auto_news_count').val(), 10) || 0;
            $('#ppb-tab-count-auto').text(autoCount);

            var autoList = [];
            for (var k = 1; k <= autoCount; k++) {
                var info = autoNewsData[String(k)] || {};
                autoList.push({
                    token: 'auto_slot:' + k,
                    kind: 'auto',
                    slot: k,
                    title: info.title || ('Slot Berita Otomatis #' + k),
                    meta: info.meta || 'Berita Terbaru Otomatis',
                    thumb: info.thumb || '',
                    isCard: false
                });
            }

            var pos = $('#spotlight_auto_news_position').val() || 'after';
            var finalItems = [];

            if (pos === 'custom') {
                var byToken = {};
                manualList.forEach(function(it) { byToken[it.token] = it; });
                autoList.forEach(function(it) { byToken[it.token] = it; });

                var seen = {};
                $('#ppb-sequence-list > .ppb-seq-row').each(function() {
                    var tok = $(this).attr('data-seq-token');
                    if (tok && byToken[tok] && !seen[tok]) {
                        finalItems.push(byToken[tok]);
                        seen[tok] = true;
                    }
                });
                manualList.forEach(function(it) {
                    if (!seen[it.token]) {
                        finalItems.push(it);
                        seen[it.token] = true;
                    }
                });
                autoList.forEach(function(it) {
                    if (!seen[it.token]) {
                        finalItems.push(it);
                        seen[it.token] = true;
                    }
                });
            } else if (pos === 'before') {
                finalItems = autoList.concat(manualList);
            } else {
                finalItems = manualList.concat(autoList);
            }

            var html = finalItems.map(function(it, i) {
                return buildSequenceRowHtml(it, i + 1);
            }).join('');
            $('#ppb-sequence-list').html(html);
            updateSequenceNumbersAndBadge();
        }

        function updateSlideNumbers() {
            var cards = $('#slides-container > .ppb-slide-card');
            cards.each(function(i) {
                $(this).find('.slide-number-display').text(i + 1);
                $(this).find('.slide-order-input').val(i + 1);
            });
            $('#ppb-slide-total-count').text(cards.length);
            $('#ppb-tab-count-manual').text(cards.length);
            syncSequenceListFromState();
        }

        /* ── Sortable Manual Slides + Up/Down ── */
        if ($.fn.sortable) {
            $('#slides-container').sortable({
                handle: '.slide-handle',
                axis: 'y',
                placeholder: 'ppb-sc-sortable-placeholder',
                tolerance: 'pointer',
                update: function() {
                    updateSlideNumbers();
                }
            });

            $('#ppb-sequence-list').sortable({
                handle: '.seq-handle',
                axis: 'y',
                placeholder: 'ppb-sc-sortable-placeholder',
                tolerance: 'pointer',
                update: function() {
                    $('#spotlight_auto_news_position').val('custom');
                    updateSequenceNumbersAndBadge();
                }
            });
        }

        $(document).on('click', '.btn-move-up', function(e) {
            e.stopPropagation();
            var $card = $(this).closest('.ppb-slide-card');
            var $prev = $card.prev('.ppb-slide-card');
            if ($prev.length) {
                $card.insertBefore($prev);
                updateSlideNumbers();
            }
        });

        $(document).on('click', '.btn-move-down', function(e) {
            e.stopPropagation();
            var $card = $(this).closest('.ppb-slide-card');
            var $next = $card.next('.ppb-slide-card');
            if ($next.length) {
                $card.insertAfter($next);
                updateSlideNumbers();
            }
        });

        /* ── Sequence Up/Down, Presets, and Row Shortcuts ── */
        $(document).on('click', '.btn-seq-up', function() {
            var $row = $(this).closest('.ppb-seq-row');
            var $prev = $row.prev('.ppb-seq-row');
            if ($prev.length) {
                $row.insertBefore($prev);
                $('#spotlight_auto_news_position').val('custom');
                updateSequenceNumbersAndBadge();
            }
        });

        $(document).on('click', '.btn-seq-down', function() {
            var $row = $(this).closest('.ppb-seq-row');
            var $next = $row.next('.ppb-seq-row');
            if ($next.length) {
                $row.insertAfter($next);
                $('#spotlight_auto_news_position').val('custom');
                updateSequenceNumbersAndBadge();
            }
        });

        $('#btn-seq-preset-after').on('click', function() {
            $('#spotlight_auto_news_position').val('after');
            syncSequenceListFromState();
        });

        $('#btn-seq-preset-before').on('click', function() {
            $('#spotlight_auto_news_position').val('before');
            syncSequenceListFromState();
        });

        $(document).on('click', '.btn-seq-edit-manual', function() {
            var sid = $(this).attr('data-slide-id');
            switchSpotlightTab('manual');
            var $target = $('#slides-container > .ppb-slide-card[data-slide-id="' + sid + '"]');
            if ($target.length) {
                setCardOpen($target, true);
                if ($target.offset()) {
                    $('html, body').animate({ scrollTop: $target.offset().top - 70 }, 240);
                }
            }
        });

        $(document).on('click', '.btn-seq-goto-auto', function() {
            switchSpotlightTab('auto-news');
        });

        $('#spotlight_auto_news_count, #spotlight_auto_news_position').on('change', function() {
            syncSequenceListFromState();
        });

        $(document).on('change', '.slide-active-checkbox', function() {
            syncSequenceListFromState();
        });

        /* ── Auto-News Search Filter ── */
        $('#ppb-auto-news-filter').on('input', function() {
            var q = ($(this).val() || '').trim().toLowerCase();
            $('#ppb-auto-news-list .ppb-auto-news-item').each(function() {
                var t = $(this).attr('data-title') || '';
                $(this).toggle(!q || t.indexOf(q) !== -1);
            });
        });

        /* ── Image & Video Field Sync ── */
        function refreshImageField(card, isMobile) {
            var inputSel   = isMobile ? '.slide-image-mobile-url' : '.slide-image-url';
            var boxSel     = isMobile ? '.image-mobile-preview-box' : '.image-preview-box';
            var badgeSel   = isMobile ? '.image-mobile-source-badge' : '.image-source-badge';
            var clearSel   = isMobile ? '.btn-clear-image-mobile' : '.btn-clear-image';
            var emptyLabel = isMobile ? 'HP' : 'Belum ada gambar';

            var val = (card.find(inputSel).val() || '').trim();
            var box = card.find(boxSel);
            var badge = card.find(badgeSel);
            var clearBtn = card.find(clearSel);

            if (!val) {
                box.html('<span style="font-size:10px;color:var(--shadcn-muted-fg, #71717a);padding:4px;">' + emptyLabel + '</span>');
                badge.text(isMobile ? 'Opsional' : 'Belum dipilih')
                     .removeClass('ppb-sc-badge-warning ppb-sc-badge-success').addClass('ppb-sc-badge-secondary');
                clearBtn.hide();
                if (!isMobile && card.find('.slide-type-select').val() !== 'card') {
                    card.find('.slide-header-thumb').html('<span style="font-size:12px;color:var(--shadcn-muted-fg, #71717a);">🖼</span>');
                }
                return;
            }

            clearBtn.show();
            var gdId = extractGdriveId(val);
            if (gdId) {
                badge.text(isMobile ? '☁️ GDrive' : '☁️ Google Drive')
                     .removeClass('ppb-sc-badge-secondary ppb-sc-badge-success').addClass('ppb-sc-badge-warning');
            } else if (val.indexOf('assets/') === 0) {
                badge.text(isMobile ? '📁 Aset' : '📁 Aset Tema')
                     .removeClass('ppb-sc-badge-secondary ppb-sc-badge-warning').addClass('ppb-sc-badge-success');
            } else {
                badge.text(isMobile ? '🖼 Terpasang' : '🖼 Media Library / URL')
                     .removeClass('ppb-sc-badge-secondary ppb-sc-badge-warning').addClass('ppb-sc-badge-success');
            }

            var previewUrl = resolvePreviewUrl(val);
            var fallbackAttr = gdId ? ' data-gd-fallback="' + escHtml('https://lh3.googleusercontent.com/d/' + gdId + '=w1200') + '"' : '';
            var img = $('<img style="width:100%;height:100%;object-fit:cover;"' + fallbackAttr + '>');
            img.on('error', function() {
                var fb = $(this).attr('data-gd-fallback');
                if (fb && $(this).attr('src') !== fb) {
                    $(this).attr('src', fb);
                } else {
                    box.html('<span style="font-size:10px;color:#B45309;padding:4px;">Pratinjau gagal dimuat.</span>');
                }
            });
            img.attr('src', previewUrl);
            box.empty().append(img);

            if (!isMobile && card.find('.slide-type-select').val() !== 'card') {
                card.find('.slide-header-thumb').empty().append($('<img style="width:100%;height:100%;object-fit:cover;">').attr('src', previewUrl));
            }
            syncSequenceListFromState();
        }

        function refreshVideoStatus(card) {
            var val = (card.find('.slide-video-url').val() || '').trim();
            var st  = card.find('.video-source-status');
            var gdId = extractGdriveId(val);
            if (gdId) {
                st.html('☁️ <strong style="color:#0D3B22;">Google Drive Video terdeteksi</strong> (ID: ' + escHtml(gdId) + ') — pastikan akses <em>Siapa saja yang memiliki link</em>.');
            } else if (/youtu(\.be|be\.com)/i.test(val)) {
                st.html('▶️ <strong style="color:#0D3B22;">Video YouTube terdeteksi</strong> — diputar di modal video saat diklik.');
            } else if (val !== '') {
                st.html('🎬 <strong style="color:#0D3B22;">Video MP4 / URL</strong> — pastikan Gambar Latar/Poster Desktop diisi sebagai sampul awal.');
            } else {
                st.text('Unggah MP4 lewat Media Library atau tempel link YouTube / Google Drive video.');
            }
        }

        function openWpMediaPicker(opts, onSelect) {
            if (typeof wp === 'undefined' || !wp.media) {
                alert('Media Library WordPress belum termuat pada halaman ini. Muat ulang halaman atau tempel link Google Drive / URL secara langsung pada kolom isian.');
                return;
            }
            var frame = wp.media(opts);
            frame.on('select', function() {
                var attachment = frame.state().get('selection').first().toJSON();
                onSelect(attachment);
            });
            frame.open();
        }

        $(document).on('click', '.btn-delete-slide', function(e) {
            e.stopPropagation();
            if (confirm('Hapus slide ini dari spotlight?')) {
                $(this).closest('.ppb-slide-card').fadeOut(180, function() {
                    $(this).remove();
                    updateSlideNumbers();
                });
            }
        });

        $(document).on('change', '.slide-type-select', function() {
            var card = $(this).closest('.ppb-slide-card');
            var val = $(this).val();
            var labelMap = { image: 'Foto / Poster', video: 'Video', card: 'Kartu LAMDIK', pinned_post: 'Berita Tersemat' };
            card.find('.slide-type-badge').text(labelMap[val] || val);
            card.find('.field-display-mode').toggle(val === 'image' || val === 'pinned_post');
            card.find('.field-video-url').toggle(val === 'video');
            card.find('.field-pinned-post').toggle(val === 'pinned_post');
            card.find('.field-card-metrics').toggle(val === 'card');
            if (val === 'card') {
                card.find('.slide-header-thumb').html('<span style="font-size:13px;">🏛️</span>');
            } else {
                refreshImageField(card, false);
            }
            syncSequenceListFromState();
        });

        $(document).on('change', '.pinned-post-select', function() {
            var opt = $(this).find('option:selected');
            if (!opt.val()) return;
            var card = $(this).closest('.ppb-slide-card');
            var title = opt.data('title');
            var url = opt.data('url');
            var thumb = opt.data('thumb');
            if (title && !card.find('.slide-headline-input').val()) {
                card.find('.slide-headline-input').val(title).trigger('input');
            }
            if (url) card.find('.slide-target-url').val(url);
            if (thumb) {
                card.find('.slide-image-url').val(thumb);
                refreshImageField(card, false);
            }
            if (!card.find('.slide-action-text-input').val()) {
                card.find('.slide-action-text-input').val('Baca berita selengkapnya').trigger('input');
            }
        });

        $(document).on('input paste change', '.slide-image-url', function() {
            refreshImageField($(this).closest('.ppb-slide-card'), false);
        });

        $(document).on('input paste change', '.slide-image-mobile-url', function() {
            refreshImageField($(this).closest('.ppb-slide-card'), true);
        });

        $(document).on('input paste change', '.slide-video-url', function() {
            refreshVideoStatus($(this).closest('.ppb-slide-card'));
        });

        $(document).on('input', '.slide-headline-input', function() {
            var val = ($(this).val() || '').trim() || '(Slide Tanpa Judul)';
            $(this).closest('.ppb-slide-card').find('.slide-headline-preview').text(val);
            syncSequenceListFromState();
        });

        $(document).on('click', '.btn-select-image', function(e) {
            e.preventDefault();
            var card = $(this).closest('.ppb-slide-card');
            openWpMediaPicker({
                title: 'Unggah atau Pilih Gambar Spotlight Desktop',
                button: { text: 'Gunakan Gambar Ini' },
                multiple: false,
                library: { type: 'image' }
            }, function(attachment) {
                card.find('.slide-image-url').val(attachment.url);
                refreshImageField(card, false);
            });
        });

        $(document).on('click', '.btn-gdrive-image', function(e) {
            e.preventDefault();
            var card = $(this).closest('.ppb-slide-card');
            var inp = card.find('.slide-image-url');
            var pasted = window.prompt('Tempel link bagikan Google Drive gambar (contoh: https://drive.google.com/file/d/.../view?usp=sharing):\n\nPastikan izin akses file Google Drive disetel ke "Siapa saja yang memiliki link" (Anyone with the link).', inp.val() || '');
            if (pasted !== null) {
                inp.val(pasted.trim());
                refreshImageField(card, false);
            } else {
                inp.focus();
            }
        });

        $(document).on('click', '.btn-clear-image', function(e) {
            e.preventDefault();
            var card = $(this).closest('.ppb-slide-card');
            card.find('.slide-image-url').val('');
            refreshImageField(card, false);
        });

        $(document).on('click', '.btn-select-image-mobile', function(e) {
            e.preventDefault();
            var card = $(this).closest('.ppb-slide-card');
            openWpMediaPicker({
                title: 'Unggah atau Pilih Gambar Mobile / HP',
                button: { text: 'Gunakan Gambar Ini' },
                multiple: false,
                library: { type: 'image' }
            }, function(attachment) {
                card.find('.slide-image-mobile-url').val(attachment.url);
                refreshImageField(card, true);
            });
        });

        $(document).on('click', '.btn-gdrive-image-mobile', function(e) {
            e.preventDefault();
            var card = $(this).closest('.ppb-slide-card');
            var inp = card.find('.slide-image-mobile-url');
            var pasted = window.prompt('Tempel link Google Drive gambar khusus HP (portrait):', inp.val() || '');
            if (pasted !== null) {
                inp.val(pasted.trim());
                refreshImageField(card, true);
            } else {
                inp.focus();
            }
        });

        $(document).on('click', '.btn-clear-image-mobile', function(e) {
            e.preventDefault();
            var card = $(this).closest('.ppb-slide-card');
            card.find('.slide-image-mobile-url').val('');
            refreshImageField(card, true);
        });

        $(document).on('click', '.btn-select-video', function(e) {
            e.preventDefault();
            var card = $(this).closest('.ppb-slide-card');
            openWpMediaPicker({
                title: 'Unggah atau Pilih Video MP4',
                button: { text: 'Gunakan Video Ini' },
                multiple: false,
                library: { type: 'video' }
            }, function(attachment) {
                card.find('.slide-video-url').val(attachment.url);
                refreshVideoStatus(card);
            });
        });

        $(document).on('click', '.btn-gdrive-video', function(e) {
            e.preventDefault();
            var card = $(this).closest('.ppb-slide-card');
            var inp = card.find('.slide-video-url');
            var pasted = window.prompt('Tempel link Google Drive video atau link YouTube:', inp.val() || '');
            if (pasted !== null) {
                inp.val(pasted.trim());
                refreshVideoStatus(card);
            } else {
                inp.focus();
            }
        });

        $(document).on('click', '.btn-clear-video', function(e) {
            e.preventDefault();
            var card = $(this).closest('.ppb-slide-card');
            card.find('.slide-video-url').val('');
            refreshVideoStatus(card);
        });

        $('#btn-add-slide').on('click', function() {
            var count = $('#slides-container > .ppb-slide-card').length;
            var newIdx = nextSlideIndex++;
            var tmpl = ($('#tmpl-ppb-spotlight-slide').html() || '')
                .replace(/__INDEX__/g, String(newIdx))
                .replace(/__NUM__/g, String(count + 1))
                .replace(/__SLIDE_ID__/g, 'slide-' + Date.now());
            var $card = $(tmpl);
            $card.css('border-color', 'var(--shadcn-primary, #0D3B22)');
            $('#slides-container').append($card);
            updateSlideNumbers();
            if ($card.offset()) {
                $('html, body').animate({ scrollTop: $card.offset().top - 70 }, 240);
            }
        });

        $('#btn-reset-default').on('click', function() {
            if (confirm('PERHATIAN: Ini akan mengganti daftar slide aktif ke 3 slide bawaan Editorial Calm.\n\nApakah Anda yakin? (Slide sebelumnya tetap tersimpan di cadangan.)')) {
                $('#ppb_spotlight_action').val('reset_default');
                $('#ppb-spotlight-form').submit();
            }
        });

        $('#btn-restore-legacy').on('click', function() {
            $('#ppb_spotlight_action').val('restore_legacy_backup');
            $('#ppb-spotlight-form').submit();
        });
    });
    </script>
    <?php
}
}

