<?php
/**
 * Module: PPB FIP UNM - Manajemen Berita & Informasi Resmi
 * Description: Mengubah menu standar Posts menjadi "Berita & Informasi" dengan kategori resmi, meta box redaksi, kolom thumbnail, dan shortcode portal berita Scholaro.
 * Author: Jurusan PPB FIP UNM
 */

if (!defined('ABSPATH')) exit;

/* ========================================================================== */
/* 1. KUSTOMISASI MENU WP ADMIN: POSTS -> BERITA & INFORMASI                  */
/* ========================================================================== */
if (!function_exists('ppb_customize_berita_menu')) {
function ppb_customize_berita_menu() {
    global $menu, $submenu;

    // Ubah nama menu utama "Posts"
    foreach ($menu as $key => $item) {
        if ($item[2] === 'edit.php') {
            $menu[$key][0] = 'Berita & Informasi';
            $menu[$key][6] = 'dashicons-megaphone'; // Icon pengumuman/berita
            break;
        }
    }

    // Ubah sub-menu
    if (isset($submenu['edit.php'])) {
        $submenu['edit.php'][5][0]  = 'Semua Berita';
        $submenu['edit.php'][10][0] = 'Tambah Berita Baru';
        $submenu['edit.php'][15][0] = 'Kategori Berita';
        $submenu['edit.php'][16][0] = 'Tag Berita';
    }
}
}
add_action('admin_menu', 'ppb_customize_berita_menu');

// Ubah label post type post
if (!function_exists('ppb_change_post_labels')) {
function ppb_change_post_labels() {
    global $wp_post_types;
    $labels = &$wp_post_types['post']->labels;
    $labels->name               = 'Berita & Informasi';
    $labels->singular_name      = 'Berita';
    $labels->add_new            = 'Tambah Berita Baru';
    $labels->add_new_item       = 'Tambah Berita Baru';
    $labels->edit_item          = 'Edit Berita';
    $labels->new_item           = 'Berita Baru';
    $labels->view_item          = 'Lihat Berita';
    $labels->search_items       = 'Cari Berita';
    $labels->not_found          = 'Tidak ada berita ditemukan';
    $labels->not_found_in_trash = 'Tidak ada berita di tempat sampah';
    $labels->all_items          = 'Semua Berita';
    $labels->menu_name          = 'Berita & Informasi';
    $labels->name_admin_bar     = 'Berita Baru';
}
}
add_action('init', 'ppb_change_post_labels');

/* ========================================================================== */
/* 2. AUTO-ENSURE 6 KATEGORI RESMI PRODI BK                                   */
/* ========================================================================== */
if (!function_exists('ppb_get_official_berita_category_slugs')) {
function ppb_get_official_berita_category_slugs() {
    return ['pengumuman', 'berita', 'opini', 'prestasi', 'psikologi_bk', 'ilmiah_populer'];
}
}

if (!function_exists('ppb_ensure_berita_categories')) {
function ppb_ensure_berita_categories() {
    $categories = [
        'pengumuman' => [
            'name' => 'Pengumuman Resmi',
            'desc' => 'Pengumuman formal jurusan, dekanat, rektorat, dan akademik.',
        ],
        'berita' => [
            'name' => 'Berita & Kegiatan',
            'desc' => 'Liputan kegiatan tridharma, seminar, workshop, dan agenda kampus.',
        ],
        'opini' => [
            'name' => 'Opini Mahasiswa',
            'desc' => 'Refleksi, esai, dan pandangan kritis mahasiswa bimbingan konseling.',
        ],
        'prestasi' => [
            'name' => 'Prestasi & Inovasi',
            'desc' => 'Kabar pencapaian kejuaraan, hibah, dan inovasi civitas akademika.',
        ],
        'psikologi_bk' => [
            'name' => 'Artikel BK & Psikologi',
            'desc' => 'Kajian keilmuan bimbingan konseling, asesmen, dan kesehatan mental.',
        ],
        'ilmiah_populer' => [
            'name' => 'Karya Ilmiah Populer',
            'desc' => 'Publikasi ringkasan riset, jurnal, dan naskah ilmiah adaptif.',
        ],
    ];

    foreach ($categories as $slug => $cat) {
        if (!term_exists($slug, 'category')) {
            wp_insert_term($cat['name'], 'category', [
                'slug'        => $slug,
                'description' => $cat['desc'],
            ]);
        }
    }
}
}
add_action('init', 'ppb_ensure_berita_categories');

/**
 * Filter daftar kategori di editor Classic (post.php / post-new.php) agar hanya
 * menampilkan 6 kategori resmi BK FIP (+ kategori yang sudah terpasang pada post terkait).
 */
if (!function_exists('ppb_filter_post_editor_categories')) {
function ppb_filter_post_editor_categories($terms, $taxonomies, $query_vars, $term_query = null) {
    static $filtering = false;
    if ($filtering || !is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return $terms;
    }
    if (!is_array($terms) || empty($terms)) {
        return $terms;
    }
    $tax_list = array_values((array) $taxonomies);
    if ($tax_list !== ['category']) {
        return $terms;
    }

    global $pagenow;
    if (!in_array($pagenow, ['post.php', 'post-new.php'], true)) {
        return $terms;
    }

    $post_id = isset($_GET['post']) ? absint($_GET['post']) : 0;
    $post_type = '';
    if ($post_id > 0) {
        $post_type = (string) get_post_type($post_id);
    } elseif (!empty($_GET['post_type'])) {
        $post_type = sanitize_key(wp_unslash($_GET['post_type']));
    } elseif (!empty($GLOBALS['typenow'])) {
        $post_type = (string) $GLOBALS['typenow'];
    } else {
        $post_type = 'post';
    }
    if ($post_type !== 'post') {
        return $terms;
    }

    $filtering = true;
    $official = ppb_get_official_berita_category_slugs();
    $assigned_ids = $post_id > 0
        ? array_map('intval', (array) wp_get_post_terms($post_id, 'category', ['fields' => 'ids']))
        : [];

    $is_allowed_term = function($term_obj) use ($official, $assigned_ids) {
        if (!$term_obj || is_wp_error($term_obj)) {
            return false;
        }
        return in_array($term_obj->slug, $official, true)
            || in_array((int) $term_obj->term_id, $assigned_ids, true);
    };

    $filtered = [];
    foreach ($terms as $k => $t) {
        if (is_object($t) && isset($t->slug)) {
            if ($is_allowed_term($t)) {
                $filtered[$k] = $t;
            }
        } elseif (is_int($t) || (is_string($t) && ctype_digit($t))) {
            $term_obj = get_term((int) $t, 'category');
            if ($is_allowed_term($term_obj)) {
                $filtered[$k] = $t;
            }
        } elseif (is_int($k) && $k > 0) {
            $term_obj = get_term($k, 'category');
            if ($is_allowed_term($term_obj)) {
                $filtered[$k] = $t;
            }
        } else {
            $filtered[$k] = $t;
        }
    }

    $filtering = false;
    return is_int(array_key_first($terms)) ? array_values($filtered) : $filtered;
}
}
add_filter('get_terms', 'ppb_filter_post_editor_categories', 20, 4);

/**
 * Filter endpoint Gutenberg REST API (context=edit) agar hanya menampilkan
 * 6 kategori resmi BK FIP (+ kategori yang sudah terpasang pada post terkait).
 */
if (!function_exists('ppb_filter_rest_editor_categories')) {
function ppb_filter_rest_editor_categories($prepared_args, $request) {
    if (!$request || $request->get_param('context') !== 'edit' || !current_user_can('edit_posts')) {
        return $prepared_args;
    }
    if (!empty($prepared_args['slug'])) {
        return $prepared_args;
    }

    $post_id = absint($request->get_param('post'));
    if ($post_id > 0 && get_post_type($post_id) !== 'post') {
        return $prepared_args;
    }

    $official_ids = get_terms([
        'taxonomy'   => 'category',
        'slug'       => ppb_get_official_berita_category_slugs(),
        'hide_empty' => false,
        'fields'     => 'ids',
    ]);
    if (is_wp_error($official_ids)) {
        return $prepared_args;
    }
    $allowed_ids = array_map('intval', (array) $official_ids);

    if ($post_id > 0) {
        $assigned = wp_get_post_terms($post_id, 'category', ['fields' => 'ids']);
        if (!is_wp_error($assigned) && is_array($assigned)) {
            $allowed_ids = array_values(array_unique(array_merge($allowed_ids, array_map('intval', $assigned))));
        }
    }

    if (!empty($prepared_args['include'])) {
        $allowed_ids = array_values(array_intersect(array_map('intval', (array) $prepared_args['include']), $allowed_ids));
    }

    $prepared_args['include'] = !empty($allowed_ids) ? $allowed_ids : [0];
    return $prepared_args;
}
}
add_filter('rest_category_query', 'ppb_filter_rest_editor_categories', 20, 2);

/**
 * Admin Notice + Pembersih Kategori Non-Resmi / Bawaan Template Lama dari Database.
 */
if (!function_exists('ppb_berita_categories_cleanup_notice')) {
function ppb_berita_categories_cleanup_notice() {
    if (!current_user_can('manage_options')) {
        return;
    }
    global $pagenow;
    $is_posts_list = ($pagenow === 'edit.php' && (empty($_GET['post_type']) || $_GET['post_type'] === 'post'));
    $is_cats_page  = ($pagenow === 'edit-tags.php' && isset($_GET['taxonomy']) && $_GET['taxonomy'] === 'category');
    if (!$is_posts_list && !$is_cats_page) {
        return;
    }

    if (isset($_GET['ppb_cats_cleaned'])) {
        $cleaned = absint($_GET['ppb_cats_cleaned']);
        echo '<div class="notice notice-success is-dismissible"><p><strong>Pembersihan Kategori Selesai:</strong> ' . esc_html((string) $cleaned) . ' kategori non-resmi berhasil dihapus dan berita terkait dialihkan aman ke kategori <em>Berita &amp; Kegiatan</em>.</p></div>';
        return;
    }

    $all_cats = get_terms([
        'taxonomy'   => 'category',
        'hide_empty' => false,
    ]);
    if (is_wp_error($all_cats) || empty($all_cats)) {
        return;
    }

    $official = ppb_get_official_berita_category_slugs();
    $extra = [];
    foreach ($all_cats as $cat) {
        if (!in_array($cat->slug, $official, true)) {
            $extra[] = $cat->name . ' (' . $cat->slug . ')';
        }
    }
    if (empty($extra)) {
        return;
    }

    $preview = array_slice($extra, 0, 10);
    $remaining = count($extra) - count($preview);
    ?>
    <div class="notice notice-warning">
        <p><strong>Ditemukan <?php echo esc_html((string) count($extra)); ?> kategori non-resmi / bawaan template di database:</strong>
            <code><?php echo esc_html(implode(', ', $preview)); ?></code><?php echo $remaining > 0 ? ' <em>(+ ' . esc_html((string) $remaining) . ' lainnya)</em>' : ''; ?>.
            Editor Berita sudah menyaring tampilan menjadi 6 kategori resmi Prodi BK, namun Anda disarankan menghapus kategori sisa ini dari database.
        </p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin:0 0 10px;" onsubmit="return confirm('Hapus seluruh kategori non-resmi dari database? Berita yang memakai kategori tersebut akan dipindahkan aman ke Berita & Kegiatan.');">
            <?php wp_nonce_field('ppb_cleanup_berita_cats_action'); ?>
            <input type="hidden" name="action" value="ppb_cleanup_berita_categories" />
            <button type="submit" class="button button-primary" style="background:#0D3B22;border-color:#0D3B22;">
                🧹 Bersihkan Kategori Non-Resmi Sekarang
            </button>
        </form>
    </div>
    <?php
}
}
add_action('admin_notices', 'ppb_berita_categories_cleanup_notice');

if (!function_exists('ppb_handle_cleanup_berita_categories')) {
function ppb_handle_cleanup_berita_categories() {
    if (!current_user_can('manage_options')) {
        wp_die('Akses ditolak.', 403);
    }
    check_admin_referer('ppb_cleanup_berita_cats_action');

    ppb_ensure_berita_categories();
    $berita_term = get_term_by('slug', 'berita', 'category');
    $default_id  = ($berita_term && !is_wp_error($berita_term)) ? (int) $berita_term->term_id : 0;
    if ($default_id > 0) {
        update_option('default_category', $default_id);
    }

    $all_cats = get_terms([
        'taxonomy'   => 'category',
        'hide_empty' => false,
    ]);
    $official = ppb_get_official_berita_category_slugs();
    $deleted  = 0;

    if (!is_wp_error($all_cats) && is_array($all_cats)) {
        foreach ($all_cats as $cat) {
            if (!in_array($cat->slug, $official, true)) {
                $args = $default_id > 0 ? ['default' => $default_id, 'force_default' => true] : [];
                $res  = wp_delete_term((int) $cat->term_id, 'category', $args);
                if ($res === true) {
                    $deleted++;
                }
            }
        }
    }

    $fallback = admin_url('edit-tags.php?taxonomy=category');
    $referer  = wp_get_referer();
    $redirect = $referer ? $referer : $fallback;
    wp_safe_redirect(add_query_arg('ppb_cats_cleaned', $deleted, remove_query_arg('ppb_cats_cleaned', $redirect)));
    exit;
}
}
add_action('admin_post_ppb_cleanup_berita_categories', 'ppb_handle_cleanup_berita_categories');

/* ========================================================================== */
/* 3. META BOX REDAKSI BERITA & INFORMASI                                     */
/* ========================================================================== */
add_action('admin_enqueue_scripts', function($hook) {
    if (in_array($hook, ['post.php', 'post-new.php'])) {
        wp_enqueue_media();
    }
});

if (!function_exists('ppb_berita_add_meta_box')) {
function ppb_berita_add_meta_box() {
    add_meta_box(
        'ppb_berita_editorial_meta',
        'Informasi Redaksi & Publikasi Artikel',
        'ppb_berita_render_meta_box',
        'post',
        'normal',
        'high'
    );
}
}
add_action('add_meta_boxes', 'ppb_berita_add_meta_box');

if (!function_exists('ppb_berita_render_meta_box')) {
function ppb_berita_render_meta_box($post) {
    wp_nonce_field('ppb_berita_save_meta', 'ppb_berita_meta_nonce');

    $thumb_id     = get_post_thumbnail_id($post->ID);
    $thumb_url    = $thumb_id ? wp_get_attachment_image_url($thumb_id, 'medium') : '';
    $ringkasan    = get_post_meta($post->ID, '_ppb_berita_ringkasan', true);
    if (empty($ringkasan)) $ringkasan = $post->post_excerpt;

    $penulis_nama = get_post_meta($post->ID, '_ppb_berita_author_nama', true);
    if (empty($penulis_nama)) {
        $user = get_userdata($post->post_author);
        $penulis_nama = $user ? $user->display_name : 'Admin Program Studi';
    }
    $penulis_role = get_post_meta($post->ID, '_ppb_berita_author_role', true) ?: 'admin';
    ?>
    <style>
        .ppb-berita-row { margin-bottom: 16px; }
        .ppb-berita-row label { display: block; font-weight: 600; margin-bottom: 6px; color: var(--shadcn-fg, #09090b); font-size: 13px; }
        .ppb-berita-row input[type="text"],
        .ppb-berita-row input[type="number"],
        .ppb-berita-row select,
        .ppb-berita-row textarea {
            width: 100%; max-width: 720px; padding: 7px 11px;
            border: 1px solid var(--shadcn-input, #e4e4e7);
            border-radius: calc(var(--shadcn-radius, 0.5rem) - 2px);
            font-size: 13px; color: var(--shadcn-fg, #09090b); background: var(--shadcn-bg, #ffffff);
            box-shadow: 0 1px 2px rgba(0,0,0,0.02);
        }
        .ppb-berita-row input:focus, .ppb-berita-row select:focus, .ppb-berita-row textarea:focus {
            outline: none; border-color: var(--shadcn-ring, #0D3B22);
            box-shadow: 0 0 0 2px #ffffff, 0 0 0 4px rgba(13,59,34,0.22);
        }
        .ppb-berita-hint { display: block; font-size: 12px; color: var(--shadcn-muted-fg, #71717a); margin-top: 5px; line-height: 1.45; }
        .ppb-berita-tip { background: var(--shadcn-surface, #fafafa); border: 1px solid var(--shadcn-border, #e4e4e7); border-left: 3px solid var(--shadcn-gold, #F5B82E); padding: 10px 14px; border-radius: var(--shadcn-radius, 0.5rem); margin-bottom: 16px; font-size: 12.5px; color: var(--shadcn-fg, #09090b); }
    </style>

    <!-- KOTAK UPLOAD & GANTI FOTO SAMPUL LANGSUNG -->
    <div class="ppb-sc-card" style="padding:16px 18px;margin-bottom:18px;background:var(--shadcn-surface, #fafafa);">
        <label class="ppb-sc-label" style="color:var(--shadcn-primary, #0D3B22);display:flex;align-items:center;gap:6px;margin-bottom:10px;">
            <span>📸</span> Foto Sampul Berita (Banner Utama)
        </label>
        
        <div style="display:flex;align-items:center;gap:18px;flex-wrap:wrap;">
            <div id="ppb-thumb-preview" style="width:160px;height:100px;border-radius:calc(var(--shadcn-radius, 0.5rem) - 2px);background:#eef2ef;border:1px dashed var(--shadcn-primary, #0D3B22);display:flex;align-items:center;justify-content:center;overflow:hidden;position:relative;">
                <?php if ($thumb_url) : ?>
                    <img src="<?php echo esc_url($thumb_url); ?>" style="width:100%;height:100%;object-fit:cover;">
                <?php else : ?>
                    <span style="font-size:11px;color:var(--shadcn-primary, #0D3B22);font-weight:600;text-align:center;padding:6px;">Belum ada foto</span>
                <?php endif; ?>
            </div>

            <div>
                <input type="hidden" id="ppb_berita_thumb_id" name="ppb_berita_thumb_id" value="<?php echo esc_attr($thumb_id); ?>">
                
                <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
                    <button type="button" id="ppb_btn_select_thumb" class="ppb-sc-btn ppb-sc-btn-primary ppb-sc-btn-sm">
                        <?php echo $thumb_url ? '📷 Ganti Foto Sampul' : '📷 Pilih / Unggah Foto Sampul'; ?>
                    </button>

                    <button type="button" id="ppb_btn_remove_thumb" class="ppb-sc-btn ppb-sc-btn-destructive ppb-sc-btn-sm" style="<?php echo $thumb_url ? '' : 'display:none;'; ?>">
                        ✕ Hapus Foto
                    </button>
                </div>

                <span class="ppb-berita-hint">
                    Format yang disarankan: JPG, PNG, atau WebP. Rasio ideal lanskap <strong>16:9</strong> (misal: 1200 × 675 piksel).
                </span>
            </div>
        </div>
    </div>

    <script>
    jQuery(document).ready(function($){
        var frame;
        $('#ppb_btn_select_thumb').on('click', function(e){
            e.preventDefault();
            if (frame) {
                frame.open();
                return;
            }
            frame = wp.media({
                title: 'Pilih atau Unggah Foto Sampul Berita',
                button: { text: 'Gunakan Foto Ini Sebagai Sampul' },
                multiple: false
            });
            frame.on('select', function(){
                var attachment = frame.state().get('selection').first().toJSON();
                var url = attachment.sizes && attachment.sizes.medium ? attachment.sizes.medium.url : attachment.url;
                $('#ppb_berita_thumb_id').val(attachment.id);
                $('#ppb-thumb-preview').empty().append(
                    $('<img>', {
                        src: url,
                        style: 'width:100%;height:100%;object-fit:cover;'
                    })
                );
                $('#ppb_btn_select_thumb').text('📷 Ganti Foto Sampul');
                $('#ppb_btn_remove_thumb').show();
            });
            frame.open();
        });

        $('#ppb_btn_remove_thumb').on('click', function(e){
            e.preventDefault();
            $('#ppb_berita_thumb_id').val('');
            $('#ppb-thumb-preview').html('<span style="font-size:11px;color:#0D3B22;font-weight:600;text-align:center;padding:6px;">Belum ada foto</span>');
            $('#ppb_btn_select_thumb').text('📷 Pilih / Unggah Foto Sampul');
            $(this).hide();
        });
    });
    </script>

    <div class="ppb-berita-row">
        <label for="ppb_berita_ringkasan">Ringkasan / Sinopsis Artikel (Excerpt):</label>
        <textarea id="ppb_berita_ringkasan" name="ppb_berita_ringkasan" rows="3" placeholder="Tuliskan 1 - 2 kalimat ringkasan yang menarik untuk ditampilkan pada kartu berita di halaman depan..."><?php echo esc_textarea($ringkasan); ?></textarea>
        <span class="ppb-berita-hint">Tampil sebagai teks pengantar di kartu warta dan di bawah judul artikel.</span>
    </div>

    <div style="display:flex;flex-wrap:wrap;gap:16px;">
        <div class="ppb-berita-row" style="flex:1;min-width:240px;">
            <label for="ppb_berita_author_nama">Nama Penulis / Kontributor:</label>
            <input type="text" id="ppb_berita_author_nama" name="ppb_berita_author_nama" value="<?php echo esc_attr($penulis_nama); ?>" placeholder="Contoh: Dr. Suciani Latif atau Nurul Fadhilah">
        </div>

        <div class="ppb-berita-row" style="flex:1;min-width:240px;">
            <label for="ppb_berita_author_role">Status / Peran Penulis:</label>
            <select id="ppb_berita_author_role" name="ppb_berita_author_role">
                <option value="admin" <?php selected($penulis_role, 'admin'); ?>>Admin Program Studi / Pengelola</option>
                <option value="dosen" <?php selected($penulis_role, 'dosen'); ?>>Dosen Bimbingan &amp; Konseling</option>
                <option value="mahasiswa" <?php selected($penulis_role, 'mahasiswa'); ?>>Mahasiswa BK FIP UNM</option>
                <option value="alumni" <?php selected($penulis_role, 'alumni'); ?>>Alumni BK / Mitra Kelembagaan</option>
            </select>
        </div>
    </div>

    <?php $exclude_spotlight = get_post_meta($post->ID, '_ppb_berita_exclude_spotlight', true); ?>
    <label class="ppb-sc-switch-row" style="margin-top:6px;">
        <input type="checkbox" name="ppb_berita_exclude_spotlight" value="1" <?php checked($exclude_spotlight, '1'); ?> style="margin-top:2px;">
        <span>
            <strong style="display:block;font-size:13px;color:var(--shadcn-fg, #09090b);">Jangan tampilkan di Spotlight Beranda (kecualikan dari 3–5 berita otomatis)</strong>
            <span class="ppb-berita-hint" style="margin-top:2px;">
                Secara bawaan, 3–5 berita terbaru yang memiliki foto sampul otomatis tampil di Hero Spotlight Beranda. Centang opsi ini jika berita ini tidak ingin dimasukkan ke Spotlight.
            </span>
        </span>
    </label>
    <?php
}
}

if (!function_exists('ppb_berita_save_meta')) {
function ppb_berita_save_meta($post_id) {
    if (!isset($_POST['ppb_berita_meta_nonce']) || !wp_verify_nonce($_POST['ppb_berita_meta_nonce'], 'ppb_berita_save_meta')) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $post_id)) return;

    // Simpan / update Foto Sampul (Featured Image)
    if (isset($_POST['ppb_berita_thumb_id'])) {
        $new_thumb = intval($_POST['ppb_berita_thumb_id']);
        if ($new_thumb > 0) {
            set_post_thumbnail($post_id, $new_thumb);
        } elseif ($_POST['ppb_berita_thumb_id'] === '') {
            delete_post_thumbnail($post_id);
        }
    }

    if (isset($_POST['ppb_berita_ringkasan'])) {
        $ring = sanitize_textarea_field($_POST['ppb_berita_ringkasan']);
        update_post_meta($post_id, '_ppb_berita_ringkasan', $ring);

        // Sinkronkan juga ke post_excerpt bawaan WP
        remove_action('save_post', 'ppb_berita_save_meta');
        wp_update_post([
            'ID' => $post_id,
            'post_excerpt' => $ring,
        ]);
        add_action('save_post', 'ppb_berita_save_meta');
    }

    if (isset($_POST['ppb_berita_author_nama'])) {
        update_post_meta($post_id, '_ppb_berita_author_nama', sanitize_text_field($_POST['ppb_berita_author_nama']));
    }

    if (isset($_POST['ppb_berita_author_role'])) {
        update_post_meta($post_id, '_ppb_berita_author_role', sanitize_text_field($_POST['ppb_berita_author_role']));
    }

    if (!empty($_POST['ppb_berita_exclude_spotlight'])) {
        update_post_meta($post_id, '_ppb_berita_exclude_spotlight', '1');
    } else {
        delete_post_meta($post_id, '_ppb_berita_exclude_spotlight');
    }

    // Purge element cache untuk halaman Berita (Post 20)
    delete_post_meta(20, '_elementor_element_cache');
    delete_post_meta(20, '_elementor_css');
}
}
add_action('save_post', 'ppb_berita_save_meta');

/* ========================================================================== */
/* 4. KOLOM TABEL DAFTAR BERITA DI WP ADMIN                                   */
/* ========================================================================== */
add_filter('manage_post_posts_columns', function($columns) {
    $new = [];
    $new['cb']         = $columns['cb'];
    $new['foto']       = 'Sampul';
    $new['title']      = 'Judul Berita & Warta';
    $new['kategori']   = 'Kategori';
    $new['penulis']    = 'Penulis Redaksi';
    $new['date']       = $columns['date'];
    $new['view_link']  = 'Lihat';
    return $new;
});

add_action('manage_post_posts_custom_column', function($column, $post_id) {
    switch ($column) {
        case 'foto':
            if (has_post_thumbnail($post_id)) {
                echo get_the_post_thumbnail($post_id, [60, 42], ['style' => 'border-radius:6px;object-fit:cover;width:60px;height:42px;border:1px solid #E2E8F0;']);
            } else {
                echo '<div style="width:60px;height:42px;border-radius:6px;background:#E8F0EA;display:flex;align-items:center;justify-content:center;color:#0D3B22;font-size:10px;font-weight:700;">Tanpa Foto</div>';
            }
            break;

        case 'kategori':
            $cats = get_the_category($post_id);
            if (!empty($cats)) {
                $c = $cats[0];
                $bg = '#E8F0EA';
                $color = '#0D3B22';
                if ($c->slug === 'pengumuman') { $bg = '#E0F2FE'; $color = '#0369A1'; }
                elseif ($c->slug === 'prestasi') { $bg = '#FEF3C7'; $color = '#92400E'; }
                elseif ($c->slug === 'opini') { $bg = '#EDE9FE'; $color = '#6D28D9'; }
                elseif ($c->slug === 'psikologi_bk') { $bg = '#CCFBF1'; $color = '#0F766E'; }
                elseif ($c->slug === 'ilmiah_populer') { $bg = '#E0E7FF'; $color = '#3730A3'; }

                echo '<span style="background:' . $bg . ';color:' . $color . ';font-size:10.5px;font-weight:700;padding:2px 8px;border-radius:9999px;">' . esc_html($c->name) . '</span>';
            } else {
                echo '-';
            }
            if (get_post_meta($post_id, '_ppb_berita_exclude_spotlight', true) === '1') {
                echo '<div style="margin-top:4px;"><span style="background:#FEE2E2;color:#991B1B;font-size:10px;font-weight:600;padding:1px 6px;border-radius:9999px;">Dikecualikan dari Spotlight</span></div>';
            }
            break;

        case 'penulis':
            $p_nama = get_post_meta($post_id, '_ppb_berita_author_nama', true);
            $p_role = get_post_meta($post_id, '_ppb_berita_author_role', true) ?: 'admin';
            if (!$p_nama) {
                $user = get_userdata(get_post_field('post_author', $post_id));
                $p_nama = $user ? $user->display_name : 'Admin Prodi';
            }
            echo '<strong style="display:block;font-size:12px;color:#1e293b;">' . esc_html($p_nama) . '</strong>';
            echo '<span style="font-size:10.5px;color:#64748b;">' . esc_html(ucfirst($p_role)) . '</span>';
            break;

        case 'view_link':
            echo '<a href="' . esc_url(get_permalink($post_id)) . '" target="_blank" style="display:inline-block;padding:3px 8px;background:#0D3B22;color:#F5B82E;font-size:11px;font-weight:700;border-radius:4px;text-decoration:none;">Buka ↗</a>';
            break;
    }
}, 10, 2);

/* ========================================================================== */
/* 5. ENGINE FRONTEND SHORTCODE: [ppb_berita_grid]                            */
/* ========================================================================== */

if (!function_exists('ppb_get_sample_berita_items')) {
function ppb_get_sample_berita_items() {
    $theme_uri = get_template_directory_uri();
    return [
        [
            'id'             => 99901,
            'title'          => 'Seminar Nasional Konseling Multikultural & Penguatan Karakter Nusantara di FIP UNM',
            'url'            => home_url('/berita/'),
            'date_formatted' => date_i18n('j F Y', strtotime('-2 days')),
            'date_iso'       => date('c', strtotime('-2 days')),
            'thumb'          => $theme_uri . '/assets/img/hero-campus.jpg',
            'cat_slug'       => 'berita',
            'cat_name'       => 'Berita & Kegiatan',
            'ringkasan'      => 'Jurusan PPB FIP UNM menggelar seminar keilmuan menghadirkan pakar bimbingan dan konseling nasional guna membedah integrasi kearifan lokal Nusantara dalam intervensi konseling modern.',
            'author_name'    => 'Dr. Farida M., M.Pd.',
            'author_role'    => 'Dosen BK',
        ],
        [
            'id'             => 99902,
            'title'          => 'Pengumuman Pelaksanaan Ujian Skripsi & Yudisium Semester Ganjil TA 2026/2027',
            'url'            => home_url('/berita/'),
            'date_formatted' => date_i18n('j F Y', strtotime('-5 days')),
            'date_iso'       => date('c', strtotime('-5 days')),
            'thumb'          => $theme_uri . '/assets/img/lab-studio.jpg',
            'cat_slug'       => 'pengumuman',
            'cat_name'       => 'Pengumuman Resmi',
            'ringkasan'      => 'Bagi mahasiswa tingkat akhir S1, S2, dan S3 BK FIP UNM, pendaftaran berkas ujian skripsi dan yudisium telah dibuka melalui portal akademik jurusan.',
            'author_name'    => 'Tim Akademik Jurusan',
            'author_role'    => 'Pengelola',
        ],
        [
            'id'             => 99903,
            'title'          => 'Mahasiswa BK FIP UNM Raih Juara 1 Lomba Inovasi Media Konseling Tingkat Nasional',
            'url'            => home_url('/berita/'),
            'date_formatted' => date_i18n('j F Y', strtotime('-8 days')),
            'date_iso'       => date('c', strtotime('-8 days')),
            'thumb'          => '',
            'cat_slug'       => 'prestasi',
            'cat_name'       => 'Prestasi & Inovasi',
            'ringkasan'      => 'Karya inovatif berbasis digital asesmen konseling yang dirancang mahasiswa BK berhasil menyabet penghargaan bergengsi dalam kompetisi inovasi mahasiswa se-Indonesia.',
            'author_name'    => 'Siti Nurhaliza',
            'author_role'    => 'Mahasiswa BK',
        ],
        [
            'id'             => 99904,
            'title'          => 'Pendekatan Solution-Focused Brief Therapy (SFBT) dalam Pelayanan Siswa di Era Digital',
            'url'            => home_url('/berita/'),
            'date_formatted' => date_i18n('j F Y', strtotime('-12 days')),
            'date_iso'       => date('c', strtotime('-12 days')),
            'thumb'          => '',
            'cat_slug'       => 'psikologi_bk',
            'cat_name'       => 'Artikel BK & Psikologi',
            'ringkasan'      => 'Ulasan mendalam mengenai efektivitas konseling singkat berfokus solusi untuk menangani tantangan kesehatan mental dan kecemasan akademik peserta didik.',
            'author_name'    => 'Prof. Dr. H. M. Arifin',
            'author_role'    => 'Guru Besar BK',
        ],
        [
            'id'             => 99905,
            'title'          => 'Menemukan Kembali Nilai Sipakatau dalam Relasi Konselor dan Klien di Sekolah',
            'url'            => home_url('/berita/'),
            'date_formatted' => date_i18n('j F Y', strtotime('-15 days')),
            'date_iso'       => date('c', strtotime('-15 days')),
            'thumb'          => '',
            'cat_slug'       => 'ilmiah_populer',
            'cat_name'       => 'Karya Ilmiah Populer',
            'ringkasan'      => 'Eksplorasi falsafah etika Bugis-Makassar sebagai modalitas relasi terapeutik konseling yang memanusiakan dan menumbuhkan rasa saling menghormati.',
            'author_name'    => 'Dr. Ahmad Harum, M.Pd.',
            'author_role'    => 'Dosen BK',
        ],
        [
            'id'             => 99906,
            'title'          => 'Opini: Tantangan Etika Kerahasiaan Konseling di Tengah Ledakan Media Sosial',
            'url'            => home_url('/berita/'),
            'date_formatted' => date_i18n('j F Y', strtotime('-20 days')),
            'date_iso'       => date('c', strtotime('-20 days')),
            'thumb'          => '',
            'cat_slug'       => 'opini',
            'cat_name'       => 'Opini Mahasiswa',
            'ringkasan'      => 'Bagaimana calon konselor menjaga asas kerahasiaan ABKIN saat batasan privasi personal dan publik semakin kabur di era digital?',
            'author_name'    => 'Andi Muh. Rian',
            'author_role'    => 'Mahasiswa BK',
        ],
    ];
}
}

/* ========================================================================== */
/* 5. ENGINE FRONTEND SHORTCODE: [ppb_berita_grid]                            */
/* Swiss Modernism 2.0 + Academic Editorial + shadcn/ui                       */
/* ========================================================================== */
if (!function_exists('ppb_render_berita_grid_swiss')) {
function ppb_render_berita_grid_swiss() {
    $paged = (get_query_var('paged')) ? get_query_var('paged') : 1;
    $query = new WP_Query([
        'post_type'      => 'post',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'date',
        'order'          => 'DESC',
    ]);

    $all_posts = [];
    while ($query->have_posts()) {
        $query->the_post();
        $id = get_the_ID();

        // Kategori
        $cats = get_the_category($id);
        $cat_slug = !empty($cats) ? $cats[0]->slug : 'berita';
        $cat_name = !empty($cats) ? $cats[0]->name : 'Berita & Kegiatan';

        // Thumbnail / Gambar Sampul
        $thumb_url = '';
        if (has_post_thumbnail($id)) {
            $thumb_url = get_the_post_thumbnail_url($id, 'large');
        }

        // Meta Redaksi
        $ringkasan = get_post_meta($id, '_ppb_berita_ringkasan', true);
        if (empty($ringkasan)) $ringkasan = wp_trim_words(get_the_excerpt(), 22, '...');

        $author_name  = get_post_meta($id, '_ppb_berita_author_nama', true);
        if (empty($author_name)) $author_name = get_the_author();

        $author_role  = get_post_meta($id, '_ppb_berita_author_role', true) ?: 'admin';
        $role_label   = 'Pengelola';
        if ($author_role === 'dosen') $role_label = 'Dosen BK';
        elseif ($author_role === 'mahasiswa') $role_label = 'Mahasiswa BK';
        elseif ($author_role === 'alumni') $role_label = 'Alumni BK';

        $all_posts[] = [
            'id'             => $id,
            'title'          => get_the_title(),
            'url'            => get_permalink($id),
            'date_formatted' => get_the_date('j F Y'),
            'date_iso'       => get_the_date('c'),
            'thumb'          => $thumb_url,
            'cat_slug'       => $cat_slug,
            'cat_name'       => $cat_name,
            'ringkasan'      => $ringkasan,
            'author_name'    => $author_name,
            'author_role'    => $role_label,
        ];
    }
    wp_reset_postdata();

    // Fallback sample data if no posts in DB yet
    if (empty($all_posts) && function_exists('ppb_get_sample_berita_items')) {
        $all_posts = ppb_get_sample_berita_items();
    }

    $cat_tabs = [
        'semua'          => 'Semua Kategori',
        'pengumuman'     => 'Pengumuman Resmi',
        'berita'         => 'Berita & Kegiatan',
        'opini'          => 'Opini Mahasiswa',
        'prestasi'       => 'Prestasi & Inovasi',
        'psikologi_bk'   => 'Artikel BK & Psikologi',
        'ilmiah_populer' => 'Karya Ilmiah Populer',
    ];

    ob_start();
    ?>
    <style>
        .bk-berita-grid-layout {
            display: grid !important;
            grid-template-columns: 1fr !important;
            gap: 24px !important;
            width: 100% !important;
        }
        @media (min-width: 640px) {
            .bk-berita-grid-layout {
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            }
        }
        @media (min-width: 1024px) {
            .bk-berita-grid-layout {
                grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
            }
        }
    </style>
    <section class="bk-berita-section" style="padding:32px 0 60px;font-family:'Plus Jakarta Sans',system-ui,-apple-system,sans-serif;width:100%;">
        <div class="bk-container" style="width:100%;box-sizing:border-box;">

            <!-- =========================================================== -->
            <!-- CONTROL PANEL: ARCHITECTURAL SEARCH & SWISS LEDGER TABS    -->
            <!-- =========================================================== -->
            <div style="margin-bottom:32px;display:flex;flex-direction:column;gap:18px;">
                <!-- Row 1: Search & Ledger Counter -->
                <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:16px;">
                    <!-- Search Input (shadcn/ui style with subtle focus ring) -->
                    <div style="position:relative;flex:1;max-width:440px;min-width:260px;">
                        <span style="position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#64748B;display:flex;align-items:center;pointer-events:none;">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        </span>
                        <input type="text" id="bk-berita-search" placeholder="Cari judul artikel, topik, atau penulis…" style="width:100%;height:42px;padding:0 16px 0 40px;border-radius:6px;border:1px solid #E2E8F0;background:#ffffff;font-size:13px;font-family:'Plus Jakarta Sans',system-ui,sans-serif;color:#0F172A;box-shadow:0 1px 2px rgba(0,0,0,0.03);outline:none;box-sizing:border-box;transition:border-color 0.15s ease, box-shadow 0.15s ease;" onfocus="this.style.borderColor='#0D3B22';this.style.boxShadow='0 0 0 2px rgba(13,59,34,0.12)'" onblur="this.style.borderColor='#E2E8F0';this.style.boxShadow='0 1px 2px rgba(0,0,0,0.03)'">
                    </div>

                    <!-- Ledger Counter -->
                    <div style="font-family:'IBM Plex Mono',monospace;font-size:11.5px;font-weight:600;color:#64748B;text-transform:uppercase;letter-spacing:0.08em;" id="bk-berita-count">
                        ARSIP // <span style="color:#0D3B22;font-weight:700;"><?php echo count($all_posts); ?></span> DOKUMEN TERDATA
                    </div>
                </div>

                <!-- Row 2: Swiss Segmented Category Ledger Tabs -->
                <div style="display:flex;align-items:center;flex-wrap:wrap;gap:6px;padding-bottom:4px;" id="bk-berita-cat-pills">
                    <?php foreach ($cat_tabs as $slug => $label) : 
                        $isActive = ($slug === 'semua');
                    ?>
                    <button type="button" class="bk-berita-pill <?php echo $isActive ? 'active' : ''; ?>" data-cat="<?php echo esc_attr($slug); ?>" style="border-radius:6px;font-family:'IBM Plex Mono',monospace;font-size:11px;font-weight:<?php echo $isActive ? '700' : '600'; ?>;text-transform:uppercase;letter-spacing:0.06em;padding:7px 14px;background:<?php echo $isActive ? '#0D3B22' : '#ffffff'; ?>;color:<?php echo $isActive ? '#F5B82E' : '#475569'; ?>;border:1px solid <?php echo $isActive ? '#0D3B22' : '#E2E8F0'; ?>;cursor:pointer;white-space:nowrap;transition:all 0.15s ease;box-shadow:0 1px 2px rgba(0,0,0,0.02);">
                        <?php echo esc_html($label); ?>
                    </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- =========================================================== -->
            <!-- NEWS GRID: SWISS MODERNISM 2.0 EDITORIAL CARDS              -->
            <!-- =========================================================== -->
            <div id="bk-berita-grid" class="bk-berita-grid-layout">
                <?php foreach ($all_posts as $idx => $p) : 
                    $num_formatted = sprintf('%02d', $idx + 1);
                    $searchable = strtolower($p['title'] . ' ' . $p['ringkasan'] . ' ' . $p['author_name'] . ' ' . $p['cat_name']);
                ?>
                <article class="bk-berita-card-item" data-cat="<?php echo esc_attr($p['cat_slug']); ?>" data-text="<?php echo esc_attr($searchable); ?>" style="background:#ffffff;border:1px solid #E2E8F0;border-radius:8px;overflow:hidden;display:flex;flex-direction:column;justify-content:space-between;box-shadow:0 1px 3px rgba(0,0,0,0.03);transition:all 0.25s cubic-bezier(0.16, 1, 0.3, 1);" onmouseover="this.style.borderColor='#CBD5E1';this.style.boxShadow='0 10px 24px -6px rgba(13,59,34,0.09)';this.style.transform='translateY(-2px)'" onmouseout="this.style.borderColor='#E2E8F0';this.style.boxShadow='0 1px 3px rgba(0,0,0,0.03)';this.style.transform='translateY(0)'">
                    <div>
                        <!-- 1. Top Metadata Ledger Strip -->
                        <div style="padding:10px 18px;border-bottom:1px solid #E2E8F0;display:flex;justify-content:space-between;align-items:center;background:#FAF8F5;">
                            <span style="font-family:'IBM Plex Mono',monospace;font-size:10.5px;font-weight:600;color:#0D3B22;text-transform:uppercase;letter-spacing:0.08em;">
                                <?php echo esc_html($num_formatted . ' // ' . $p['cat_name']); ?>
                            </span>
                            <time style="font-family:'IBM Plex Mono',monospace;font-size:11px;color:#64748B;">
                                <?php echo esc_html($p['date_formatted']); ?>
                            </time>
                        </div>

                        <!-- 2. Cover Image / Academic Monograph Placeholder -->
                        <div style="position:relative;height:185px;overflow:hidden;border-bottom:1px solid #E2E8F0;background:#F8FAFC;">
                            <?php if (!empty($p['thumb'])) : ?>
                                <img src="<?php echo esc_url($p['thumb']); ?>" alt="<?php echo esc_attr($p['title']); ?>" style="width:100%;height:100%;object-fit:cover;display:block;transition:transform 0.4s ease;" onmouseover="this.style.transform='scale(1.04)'" onmouseout="this.style.transform='scale(1)'">
                            <?php else : ?>
                                <!-- Architectural Blueprint Grid Monograph (Clean academic elegance - NO toy icons) -->
                                <div style="width:100%;height:100%;display:flex;flex-direction:column;align-items:center;justify-content:center;background-color:#FAF8F5;background-image:linear-gradient(rgba(13,59,34,0.05) 1px, transparent 1px), linear-gradient(90deg, rgba(13,59,34,0.05) 1px, transparent 1px);background-size:20px 20px;position:relative;">
                                    <div style="padding:8px 18px;border:1px solid rgba(13,59,34,0.18);background:rgba(255,255,255,0.94);border-radius:4px;text-align:center;box-shadow:0 1px 3px rgba(0,0,0,0.02);">
                                        <div style="font-family:'Fraunces',Georgia,serif;font-size:17px;font-weight:600;color:#0D3B22;letter-spacing:0.04em;line-height:1.2;">PPB FIP UNM</div>
                                        <div style="font-family:'IBM Plex Mono',monospace;font-size:9px;font-weight:600;color:#64748B;text-transform:uppercase;letter-spacing:0.12em;margin-top:2px;">Warta &amp; Dokumentasi</div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- 3. Editorial Card Body -->
                        <div style="padding:20px 20px 14px;">
                            <h3 style="font-family:'Fraunces',Georgia,serif;font-size:18px;font-weight:600;color:#0F172A;line-height:1.35;margin:0 0 10px 0;">
                                <a href="<?php echo esc_url($p['url']); ?>" style="color:inherit;text-decoration:none;transition:color 0.15s ease;" onmouseover="this.style.color='#0D3B22'" onmouseout="this.style.color='#0F172A'">
                                    <?php echo esc_html($p['title']); ?>
                                </a>
                            </h3>

                            <?php if (!empty($p['ringkasan'])) : ?>
                            <p style="font-family:'Plus Jakarta Sans',system-ui,sans-serif;font-size:13px;color:#475569;line-height:1.65;margin:0;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden;">
                                <?php echo esc_html($p['ringkasan']); ?>
                            </p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- 4. Academic Editorial Footer -->
                    <div style="padding:12px 20px;border-top:1px solid #E2E8F0;display:flex;align-items:center;justify-content:space-between;background:#FAF8F5;">
                        <div style="display:flex;align-items:center;gap:8px;">
                            <div style="width:24px;height:24px;border-radius:4px;background:#0D3B22;color:#F5B82E;display:flex;align-items:center;justify-content:center;font-family:'IBM Plex Mono',monospace;font-size:10px;font-weight:700;">
                                <?php echo strtoupper(substr($p['author_name'], 0, 1)); ?>
                            </div>
                            <div>
                                <span style="font-family:'Plus Jakarta Sans',sans-serif;font-size:11.5px;font-weight:600;color:#1E293B;display:block;line-height:1.1;">
                                    <?php echo esc_html($p['author_name']); ?>
                                </span>
                                <span style="font-family:'IBM Plex Mono',monospace;font-size:9.5px;color:#64748B;"><?php echo esc_html($p['author_role']); ?></span>
                            </div>
                        </div>

                        <a href="<?php echo esc_url($p['url']); ?>" class="bk-berita-read-link" style="font-family:'Plus Jakarta Sans',sans-serif;display:inline-flex;align-items:center;gap:4px;font-size:12px;font-weight:700;color:#0D3B22;text-decoration:none;transition:all 0.15s ease;" onmouseover="this.style.color='#185333';this.querySelector('.arrow-ic').style.transform='translateX(3px)'" onmouseout="this.style.color='#0D3B22';this.querySelector('.arrow-ic').style.transform='translateX(0)'">
                            <span>Baca</span>
                            <span class="arrow-ic" aria-hidden="true" style="color:#F5B82E;font-size:13px;font-weight:700;transition:transform 0.15s ease;">&rarr;</span>
                        </a>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>

            <!-- Empty State Box -->
            <div id="bk-berita-empty" style="display:none;padding:48px 24px;text-align:center;background:#ffffff;border:1px dashed #CBD5E1;border-radius:8px;margin-top:24px;">
                <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="1.75" style="margin-bottom:12px;margin-left:auto;margin-right:auto;display:block;"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <h4 style="font-family:'Fraunces',Georgia,serif;font-size:18px;font-weight:600;color:#0F172A;margin:0 0 6px 0;">Tidak Ada Publikasi Ditemukan</h4>
                <p style="font-family:'Plus Jakarta Sans',sans-serif;font-size:13px;color:#64748B;margin:0;">Gunakan kata kunci pencarian lain atau pilih tab "Semua Kategori".</p>
            </div>

            <!-- Numbered Pagination Bar (6 artikel per halaman default, dapat diuji ?per_page=N) -->
            <div id="bk-berita-pagination" style="display:none;margin-top:32px;padding-top:24px;border-top:1px solid #E2E8F0;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:16px;">
                <div id="bk-berita-page-status" style="font-family:'IBM Plex Mono',monospace;font-size:11.5px;font-weight:600;color:#64748B;letter-spacing:0.04em;"></div>
                <nav id="bk-berita-page-nav" aria-label="Navigasi Halaman Berita" style="display:flex;align-items:center;flex-wrap:wrap;gap:6px;"></nav>
            </div>

            <!-- =========================================================== -->
            <!-- BOTTOM CTA BANNER: RUANG PUBLIKASI CIVITAS AKADEMIKA (ADMIN) -->
            <!-- =========================================================== -->
            <?php if (is_user_logged_in() && current_user_can('edit_posts')) : ?>
            <div style="margin-top:48px;background:#0D3B22;color:#ffffff;border-radius:8px;padding:clamp(24px, 3.5vw, 36px);border:1px solid rgba(255,255,255,0.15);box-shadow:0 4px 16px rgba(13,59,34,0.12);display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:24px;position:relative;overflow:hidden;">
                <div style="position:absolute;inset:0;background-image:linear-gradient(rgba(255,255,255,0.03) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,0.03) 1px, transparent 1px);background-size:24px 24px;pointer-events:none;"></div>
                
                <div style="position:relative;max-width:680px;">
                    <div style="display:inline-flex;align-items:center;gap:6px;font-family:'IBM Plex Mono',monospace;font-size:10.5px;font-weight:600;color:#F5B82E;text-transform:uppercase;letter-spacing:0.1em;margin-bottom:10px;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#F5B82E" stroke-width="2.5"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                        <span>Ruang Publikasi Admin / Editor</span>
                    </div>
                    <h2 style="font-family:'Fraunces',Georgia,serif;font-size:clamp(22px, 2.5vw, 28px);line-height:1.25;margin:0 0 10px 0;font-weight:500;color:#ffffff;">
                        Punya gagasan, opini, liputan kegiatan, atau kabar prestasi?
                    </h2>
                    <p style="font-family:'Plus Jakarta Sans',sans-serif;font-size:13.5px;color:rgba(255,255,255,0.85);line-height:1.65;margin:0;">
                        Khusus Admin &amp; Editor yang sudah login: tulis dan terbitkan artikel resmi langsung melalui editor WordPress.
                    </p>
                </div>

                <div style="position:relative;">
                    <a href="<?php echo esc_url(admin_url('post-new.php')); ?>" style="display:inline-flex;align-items:center;gap:8px;padding:12px 24px;border-radius:6px;background:#F5B82E;color:#0D3B22;font-family:'Plus Jakarta Sans',sans-serif;font-size:13px;font-weight:700;text-decoration:none;box-shadow:0 2px 10px rgba(245,184,46,0.3);transition:all 0.15s ease;white-space:nowrap;" onmouseover="this.style.background='#E5A93B';this.style.transform='translateY(-1px)'" onmouseout="this.style.background='#F5B82E';this.style.transform='translateY(0)'">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                        <span>Tulis Artikel Baru</span>
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                </div>
            </div>
            <?php endif; ?>
            <?php
            if (function_exists('ppb_pm_render_inline_cta')) {
                echo ppb_pm_render_inline_cta('berita');
            }
            ?>
        </div>

        <!-- Script Live Search, Filter Kategori & Pagination -->
        <script>
        (function(){
            var section = document.querySelector(".bk-berita-section");
            var input = document.getElementById("bk-berita-search");
            var pills = document.querySelectorAll("#bk-berita-cat-pills .bk-berita-pill");
            var cards = Array.prototype.slice.call(document.querySelectorAll("#bk-berita-grid .bk-berita-card-item"));
            var emptyBox = document.getElementById("bk-berita-empty");
            var countInfo = document.getElementById("bk-berita-count");
            var pagWrap = document.getElementById("bk-berita-pagination");
            var pagStatus = document.getElementById("bk-berita-page-status");
            var pagNav = document.getElementById("bk-berita-page-nav");
            var urlPerPage = parseInt(new URLSearchParams(window.location.search).get("per_page"), 10);
            var activeCat = "semua";
            var currentPage = 1;
            var perPage = (!isNaN(urlPerPage) && urlPerPage >= 1 && urlPerPage <= 24) ? urlPerPage : 6;

            function makeBtn(label, page, isActive, isDisabled, ariaLabel) {
                var btn = document.createElement("button");
                btn.type = "button";
                btn.textContent = label;
                if (ariaLabel) btn.setAttribute("aria-label", ariaLabel);
                btn.disabled = !!isDisabled;
                btn.style.cssText = [
                    "min-width:36px",
                    "height:36px",
                    "padding:0 12px",
                    "border-radius:6px",
                    "font-family:'IBM Plex Mono',monospace",
                    "font-size:12px",
                    "font-weight:" + (isActive ? "700" : "600"),
                    "border:1px solid " + (isActive ? "#0D3B22" : "#E2E8F0"),
                    "background:" + (isActive ? "#0D3B22" : (isDisabled ? "#F8FAFC" : "#ffffff")),
                    "color:" + (isActive ? "#F5B82E" : (isDisabled ? "#94A3B8" : "#1E293B")),
                    "cursor:" + (isDisabled ? "not-allowed" : "pointer"),
                    "transition:all 0.15s ease"
                ].join(";");
                if (isActive) btn.setAttribute("aria-current", "page");
                if (!isDisabled && !isActive) {
                    btn.addEventListener("click", function() {
                        currentPage = page;
                        renderPage(true);
                    });
                }
                return btn;
            }

            function renderPage(shouldScroll) {
                var query = (input ? input.value : "").toLowerCase().trim();
                var matched = [];

                cards.forEach(function(card) {
                    var text = card.getAttribute("data-text") || "";
                    var cat  = card.getAttribute("data-cat") || "";
                    var matchQuery = !query || text.indexOf(query) !== -1;
                    var matchCat   = (activeCat === "semua") || (cat === activeCat);
                    if (matchQuery && matchCat) {
                        matched.push(card);
                    } else {
                        card.style.display = "none";
                    }
                });

                var totalMatched = matched.length;
                var totalPages = Math.max(1, Math.ceil(totalMatched / perPage));
                if (currentPage > totalPages) currentPage = totalPages;
                if (currentPage < 1) currentPage = 1;

                var startIdx = (currentPage - 1) * perPage;
                var endIdx = startIdx + perPage;

                matched.forEach(function(card, idx) {
                    card.style.display = (idx >= startIdx && idx < endIdx) ? "flex" : "none";
                });

                if (emptyBox) {
                    emptyBox.style.display = (totalMatched === 0) ? "block" : "none";
                }

                if (countInfo) {
                    if (query || activeCat !== "semua") {
                        countInfo.innerHTML = "ARSIP // <span style='color:#0D3B22;font-weight:700;'>" + totalMatched + "</span> DOKUMEN DITEMUKAN";
                    } else {
                        countInfo.innerHTML = "ARSIP // <span style='color:#0D3B22;font-weight:700;'>" + cards.length + "</span> DOKUMEN TERDATA";
                    }
                }

                if (pagWrap && pagNav && pagStatus) {
                    if (totalMatched > 0) {
                        pagWrap.style.display = "flex";
                        var showFrom = startIdx + 1;
                        var showTo = Math.min(endIdx, totalMatched);
                        pagStatus.textContent = "HALAMAN " + currentPage + " DARI " + totalPages + " · MENAMPILKAN " + showFrom + "–" + showTo + " DARI " + totalMatched + " ARTIKEL";

                        pagNav.innerHTML = "";
                        pagNav.appendChild(makeBtn("← Sebelumnya", currentPage - 1, false, currentPage === 1, "Halaman Sebelumnya"));
                        for (var p = 1; p <= totalPages; p++) {
                            if (totalPages > 7 && p !== 1 && p !== totalPages && Math.abs(p - currentPage) > 1) {
                                if (p === 2 || p === totalPages - 1) {
                                    var ell = document.createElement("span");
                                    ell.textContent = "…";
                                    ell.style.cssText = "padding:0 6px;color:#64748B;font-family:'IBM Plex Mono',monospace;";
                                    pagNav.appendChild(ell);
                                }
                                continue;
                            }
                            pagNav.appendChild(makeBtn(String(p), p, p === currentPage, false, "Halaman " + p));
                        }
                        pagNav.appendChild(makeBtn("Berikutnya →", currentPage + 1, false, currentPage === totalPages, "Halaman Berikutnya"));
                    } else {
                        pagWrap.style.display = "none";
                    }
                }

                if (shouldScroll && section) {
                    var top = section.getBoundingClientRect().top + window.pageYOffset - 90;
                    window.scrollTo({ top: Math.max(0, top), behavior: "smooth" });
                }
            }

            if (input) {
                input.addEventListener("input", function() {
                    currentPage = 1;
                    renderPage(false);
                });
            }

            pills.forEach(function(pill) {
                pill.addEventListener("click", function(){
                    pills.forEach(function(p) {
                        p.style.background = "#ffffff";
                        p.style.color = "#475569";
                        p.style.borderColor = "#E2E8F0";
                        p.style.fontWeight = "600";
                        p.classList.remove("active");
                    });
                    this.style.background = "#0D3B22";
                    this.style.color = "#F5B82E";
                    this.style.borderColor = "#0D3B22";
                    this.style.fontWeight = "700";
                    this.classList.add("active");

                    activeCat = this.getAttribute("data-cat") || "semua";
                    currentPage = 1;
                    renderPage(false);
                });
            });

            renderPage(false);
        })();
        </script>
    </section>
    <?php
    return ob_get_clean();
}
}
add_shortcode('ppb_berita_grid', 'ppb_render_berita_grid_swiss');

/* ========================================================================== */
/* 6. SHORTCODE BERITA HOMEPAGE: [ppb_home_news]                             */
/* UGM-Inspired Lead Featured Card + 3-Column Companion Grid + Category Pills */
/* ========================================================================== */
if (!function_exists('ppb_render_home_news_ugm')) {
function ppb_render_home_news_ugm($atts = []) {
    $a = shortcode_atts([
        'count'       => 4,
        'show_header' => '1',
    ], $atts, 'ppb_home_news');
    $count = intval($a['count']) > 0 ? intval($a['count']) : 4;
    $show_header = ($a['show_header'] !== '0');

    $query = new WP_Query([
        'post_type'      => 'post',
        'post_status'    => 'publish',
        'posts_per_page' => max($count * 3, 12),
        'orderby'        => 'date',
        'order'          => 'DESC',
    ]);

    $items = [];
    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            $id = get_the_ID();
            $cats = get_the_category($id);
            $cat_slug = !empty($cats) ? $cats[0]->slug : 'berita';
            $cat_name = !empty($cats) ? $cats[0]->name : 'Berita';
            $filter_cat = 'Berita';
            if (stripos($cat_slug, 'pengumuman') !== false || stripos($cat_name, 'pengumuman') !== false) {
                $filter_cat = 'Pengumuman';
            } elseif (stripos($cat_slug, 'prestasi') !== false || stripos($cat_name, 'prestasi') !== false) {
                $filter_cat = 'Prestasi';
            } elseif (stripos($cat_slug, 'opini') !== false || stripos($cat_name, 'opini') !== false) {
                $filter_cat = 'Opini';
            }

            $ringkasan = get_post_meta($id, '_ppb_berita_ringkasan', true);
            if (empty($ringkasan)) {
                $ringkasan = wp_trim_words(get_the_excerpt(), 24, '...');
            }
            $author_name = get_post_meta($id, '_ppb_berita_author_nama', true);
            if (empty($author_name)) {
                $author_name = get_the_author() ?: 'Jurusan PPB FIP UNM';
            }

            $items[] = [
                'id'             => $id,
                'title'          => get_the_title(),
                'url'            => get_permalink($id),
                'date_formatted' => get_the_date('j M Y'),
                'cat_slug'       => $cat_slug,
                'cat_name'       => $cat_name,
                'filter_cat'     => $filter_cat,
                'ringkasan'      => $ringkasan,
                'author_name'    => $author_name,
                'thumb'          => has_post_thumbnail($id) ? get_the_post_thumbnail_url($id, 'large') : '',
            ];
        }
        wp_reset_postdata();
    }

    // Supplement with sample items if DB has fewer items so category pills always have rich content
    if (count($items) < 6 && function_exists('ppb_get_sample_berita_items')) {
        $sample_items = ppb_get_sample_berita_items();
        foreach ($sample_items as $s) {
            $c_slug = $s['cat_slug'] ?? 'berita';
            $c_name = $s['cat_name'] ?? 'Berita';
            $f_cat = 'Berita';
            if (stripos($c_slug, 'pengumuman') !== false) $f_cat = 'Pengumuman';
            elseif (stripos($c_slug, 'prestasi') !== false) $f_cat = 'Prestasi';
            elseif (stripos($c_slug, 'opini') !== false) $f_cat = 'Opini';

            $items[] = [
                'id'             => $s['id'] ?? 0,
                'title'          => $s['title'] ?? '',
                'url'            => $s['url'] ?? home_url('/berita/'),
                'date_formatted' => $s['date_formatted'] ?? '',
                'cat_slug'       => $c_slug,
                'cat_name'       => $c_name,
                'filter_cat'     => $f_cat,
                'ringkasan'      => $s['ringkasan'] ?? '',
                'author_name'    => $s['author_name'] ?? 'Jurusan PPB FIP UNM',
                'thumb'          => $s['thumb'] ?? '',
            ];
        }
    }

    if (empty($items)) {
        return '<div class="bk-empty">Belum ada artikel warta akademik terbit.</div>';
    }

    $visible_items = array_slice($items, 0, $count);
    $lead = $visible_items[0];
    $companions = array_slice($visible_items, 1, max(0, $count - 1));
    $pills = ['Semua', 'Berita', 'Pengumuman', 'Prestasi', 'Opini'];

    $render_media = function($it) {
        if (!empty($it['thumb'])) {
            return '<img src="' . esc_url($it['thumb']) . '" alt="' . esc_attr($it['title']) . '" loading="lazy" onerror="this.style.display=\'none\';if(this.nextElementSibling)this.nextElementSibling.style.display=\'flex\';">'
                 . '<div class="bk-news-poster" style="display:none;"><span class="bk-news-poster-cat">' . esc_html($it['filter_cat'] . ' · ' . $it['date_formatted']) . '</span><div class="bk-news-poster-sub">' . esc_html($it['author_name']) . '</div></div>';
        }
        return '<div class="bk-news-poster"><span class="bk-news-poster-cat">' . esc_html($it['filter_cat'] . ' · ' . $it['date_formatted']) . '</span><div class="bk-news-poster-sub">' . esc_html($it['author_name']) . '</div></div>';
    };

    ob_start();
    ?>
    <div class="bk-home-news-ugm" data-count="<?php echo esc_attr($count); ?>">
        <?php if ($show_header) : ?>
        <div class="bk-ugm-head">
            <div class="bk-ugm-title-block">
                <div class="bk-kicker">Warta Jurusan &amp; Pengumuman</div>
                <h2 class="bk-section-h2">Berita &amp; Agenda Terkini</h2>
            </div>
            <div class="bk-sec-rule" aria-hidden="true"></div>
            <div class="bk-ugm-actions">
                <div class="bk-filter-pills" id="bk-home-news-pills" role="tablist" aria-label="Filter Kategori Berita">
                    <?php foreach ($pills as $idx => $p_label) : ?>
                        <button type="button" class="bk-pill <?php echo $idx === 0 ? 'is-active' : ''; ?>" data-home-cat="<?php echo esc_attr($p_label); ?>" role="tab" aria-selected="<?php echo $idx === 0 ? 'true' : 'false'; ?>">
                            <?php echo esc_html($p_label); ?>
                        </button>
                    <?php endforeach; ?>
                </div>
                <a href="<?php echo esc_url(home_url('/berita/')); ?>" class="bk-btn bk-btn-ghost bk-btn-sm">Semua Berita &rarr;</a>
            </div>
        </div>
        <?php endif; ?>

        <div id="bk-home-news-stage">
            <!-- Lead Featured Article (UGM Split Layout) -->
            <a href="<?php echo esc_url($lead['url']); ?>" class="bk-news-featured" data-cat="<?php echo esc_attr($lead['filter_cat']); ?>">
                <div class="bk-news-featured-media">
                    <?php echo $render_media($lead); ?>
                </div>
                <div class="bk-news-featured-body">
                    <div>
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;font-size:12px;color:var(--text-muted, #55625B);margin-bottom:10px;">
                            <span class="bk-tag <?php echo $lead['filter_cat'] === 'Pengumuman' ? 'bk-tag-gold' : 'bk-tag-sage'; ?>">
                                <?php echo esc_html($lead['filter_cat']); ?>
                            </span>
                            <time class="bk-mono" style="font-size:11.5px;"><?php echo esc_html($lead['date_formatted']); ?></time>
                        </div>
                        <h3 class="bk-news-featured-title"><?php echo esc_html($lead['title']); ?></h3>
                        <p style="font-size:14px;color:var(--text-secondary, #2E3D35);line-height:1.62;margin:0;">
                            <?php echo esc_html($lead['ringkasan']); ?>
                        </p>
                    </div>
                    <span style="font-size:13px;font-weight:600;color:var(--unm-forest, #0D3B22);display:inline-flex;align-items:center;gap:6px;">
                        <span>Baca artikel utama</span>
                        <span aria-hidden="true">&rarr;</span>
                    </span>
                </div>
            </a>

            <!-- Companion 3-Column News Cards -->
            <?php if (!empty($companions)) : ?>
            <div class="bk-grid-3" id="bk-home-news-companions">
                <?php foreach ($companions as $c_item) : ?>
                <a href="<?php echo esc_url($c_item['url']); ?>" class="bk-news-item has-media" data-cat="<?php echo esc_attr($c_item['filter_cat']); ?>">
                    <div class="bk-news-thumb">
                        <?php echo $render_media($c_item); ?>
                    </div>
                    <div class="bk-news-card-body">
                        <div>
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;font-size:12px;color:var(--text-muted, #55625B);margin-bottom:10px;">
                                <span class="bk-tag <?php echo $c_item['filter_cat'] === 'Pengumuman' ? 'bk-tag-gold' : 'bk-tag-sage'; ?>">
                                    <?php echo esc_html($c_item['filter_cat']); ?>
                                </span>
                                <time class="bk-mono" style="font-size:11.5px;"><?php echo esc_html($c_item['date_formatted']); ?></time>
                            </div>
                            <h3 class="bk-news-title"><?php echo esc_html($c_item['title']); ?></h3>
                            <p class="bk-news-excerpt"><?php echo esc_html($c_item['ringkasan']); ?></p>
                        </div>
                        <span style="font-size:12.5px;font-weight:600;color:var(--unm-forest, #0D3B22);display:inline-flex;align-items:center;gap:5px;">
                            <span>Baca selengkapnya</span>
                            <span aria-hidden="true">&rarr;</span>
                        </span>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <script type="application/json" id="bk-home-news-data"><?php echo wp_json_encode($items); ?></script>
        <script>
        (function(){
            var pillsWrap = document.getElementById('bk-home-news-pills');
            var stage = document.getElementById('bk-home-news-stage');
            var dataEl = document.getElementById('bk-home-news-data');
            if (!pillsWrap || !stage || !dataEl) return;

            var allItems = [];
            try { allItems = JSON.parse(dataEl.textContent || '[]'); } catch(e) {}
            var maxCount = <?php echo intval($count); ?>;

            function esc(s) {
                return String(s == null ? '' : s)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            }

            function renderThumb(it) {
                var poster = '<div class="bk-news-poster"><span class="bk-news-poster-cat">' + esc(it.filter_cat + ' · ' + it.date_formatted) + '</span><div class="bk-news-poster-sub">' + esc(it.author_name || 'Jurusan PPB FIP UNM') + '</div></div>';
                if (it.thumb) {
                    return '<img src="' + esc(it.thumb) + '" alt="' + esc(it.title) + '" loading="lazy">' +
                           '<div class="bk-news-poster" style="display:none;"><span class="bk-news-poster-cat">' + esc(it.filter_cat + ' · ' + it.date_formatted) + '</span><div class="bk-news-poster-sub">' + esc(it.author_name || 'Jurusan PPB FIP UNM') + '</div></div>';
                }
                return poster;
            }

            function renderCat(cat) {
                var filtered = (cat === 'Semua')
                    ? allItems.slice(0, maxCount)
                    : allItems.filter(function(x){ return x.filter_cat === cat; }).slice(0, maxCount);

                if (!filtered.length) {
                    stage.innerHTML = '<div class="bk-empty">Belum ada artikel pada kategori <strong>' + esc(cat) + '</strong>.</div>';
                    return;
                }

                var lead = filtered[0];
                var comp = filtered.slice(1);
                var leadTagClass = (lead.filter_cat === 'Pengumuman') ? 'bk-tag-gold' : 'bk-tag-sage';
                var html = '<a href="' + esc(lead.url) + '" class="bk-news-featured">' +
                    '<div class="bk-news-featured-media">' + renderThumb(lead) + '</div>' +
                    '<div class="bk-news-featured-body"><div>' +
                    '<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;font-size:12px;color:var(--text-muted, #55625B);margin-bottom:10px;">' +
                    '<span class="bk-tag ' + leadTagClass + '">' + esc(lead.filter_cat) + '</span>' +
                    '<time class="bk-mono" style="font-size:11.5px;">' + esc(lead.date_formatted) + '</time></div>' +
                    '<h3 class="bk-news-featured-title">' + esc(lead.title) + '</h3>' +
                    '<p style="font-size:14px;color:var(--text-secondary, #2E3D35);line-height:1.62;margin:0;">' + esc(lead.ringkasan) + '</p>' +
                    '</div><span style="font-size:13px;font-weight:600;color:var(--unm-forest, #0D3B22);display:inline-flex;align-items:center;gap:6px;"><span>Baca artikel utama</span><span aria-hidden="true">&rarr;</span></span></div></a>';

                if (comp.length) {
                    html += '<div class="bk-grid-3">';
                    comp.forEach(function(b) {
                        var tCls = (b.filter_cat === 'Pengumuman') ? 'bk-tag-gold' : 'bk-tag-sage';
                        html += '<a href="' + esc(b.url) + '" class="bk-news-item has-media">' +
                            '<div class="bk-news-thumb">' + renderThumb(b) + '</div>' +
                            '<div class="bk-news-card-body"><div>' +
                            '<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;font-size:12px;color:var(--text-muted, #55625B);margin-bottom:10px;">' +
                            '<span class="bk-tag ' + tCls + '">' + esc(b.filter_cat) + '</span>' +
                            '<time class="bk-mono" style="font-size:11.5px;">' + esc(b.date_formatted) + '</time></div>' +
                            '<h3 class="bk-news-title">' + esc(b.title) + '</h3>' +
                            '<p class="bk-news-excerpt">' + esc(b.ringkasan) + '</p>' +
                            '</div><span style="font-size:12.5px;font-weight:600;color:var(--unm-forest, #0D3B22);display:inline-flex;align-items:center;gap:5px;"><span>Baca selengkapnya</span><span aria-hidden="true">&rarr;</span></span></div></a>';
                    });
                    html += '</div>';
                }

                stage.innerHTML = html;
                stage.querySelectorAll('img').forEach(function(img) {
                    img.onerror = function() {
                        this.style.display = 'none';
                        if (this.nextElementSibling) this.nextElementSibling.style.display = 'flex';
                    };
                });
            }

            pillsWrap.querySelectorAll('[data-home-cat]').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    var cat = this.getAttribute('data-home-cat') || 'Semua';
                    pillsWrap.querySelectorAll('[data-home-cat]').forEach(function(b) {
                        var act = (b === btn);
                        b.classList.toggle('is-active', act);
                        b.setAttribute('aria-selected', act ? 'true' : 'false');
                    });
                    renderCat(cat);
                });
            });
        })();
        </script>
    </div>
    <?php
    return ob_get_clean();
}
}

if (!function_exists('ppb_shortcode_home_news')) {
function ppb_shortcode_home_news($atts = []) {
    return ppb_render_home_news_ugm($atts);
}
}
add_shortcode('ppb_home_news', 'ppb_shortcode_home_news');


/**
 * Gunakan template khusus Scholaro Editorial untuk Single Post Berita
 */
add_filter('single_template', function($template) {
    if (is_singular('post')) {
        $custom = __DIR__ . '/templates/single-berita.php';
        if (file_exists($custom)) {
            return $custom;
        }
    }
    return $template;
});


if (!function_exists('ppb_shortcode_berita_grid')) {
    function ppb_shortcode_berita_grid() {
        return ppb_render_berita_grid_swiss();
    }
}


// Force Editorial Calm & UGM News shortcodes to override any legacy mu-plugins or old theme callbacks
add_action('init', function() {
    remove_shortcode('ppb_berita_grid');
    add_shortcode('ppb_berita_grid', 'ppb_render_berita_grid_swiss');
    if (function_exists('ppb_shortcode_home_news')) {
        remove_shortcode('ppb_home_news');
        add_shortcode('ppb_home_news', 'ppb_shortcode_home_news');
    }
}, 9999);

