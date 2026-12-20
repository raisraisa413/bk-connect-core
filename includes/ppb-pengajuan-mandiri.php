<?php
/**
 * Modul Pengajuan Mandiri Mahasiswa (Tanpa Login, Kode Tracking & Alur Revisi)
 * Mendukung: Jadwal Seminar/Ujian, Berita/Artikel, Prestasi, Karya, E-Library, dan Layanan Lab BK.
 *
 * Shortcode:
 *   [ppb_pengajuan_mandiri]                 -> Semua modul (pilihan tab/dropdown)
 *   [ppb_pengajuan_mandiri modul="berita"]  -> Langsung terkunci/terpilih ke satu modul
 */

if (!defined('ABSPATH')) exit;

/* ========================================================================== */
/* 1. DATABASE & KONFIGURASI MODUL                                            */
/* ========================================================================== */

if (!function_exists('ppb_pm_table_name')) {
function ppb_pm_table_name() {
    global $wpdb;
    return $wpdb->prefix . 'ppb_pengajuan_mandiri';
}
}

if (!function_exists('ppb_pm_maybe_install_table')) {
function ppb_pm_maybe_install_table() {
    $ver = '1.0.0';
    if (get_option('ppb_pm_db_version') === $ver) {
        return;
    }
    global $wpdb;
    $table   = ppb_pm_table_name();
    $charset = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE {$table} (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        tracking_code VARCHAR(32) NOT NULL,
        module_type VARCHAR(32) NOT NULL,
        pemohon_nama VARCHAR(180) NOT NULL,
        pemohon_nim VARCHAR(40) NOT NULL,
        pemohon_email VARCHAR(180) NOT NULL DEFAULT '',
        pemohon_wa VARCHAR(40) NOT NULL DEFAULT '',
        unit_jenjang VARCHAR(20) NOT NULL DEFAULT 's1',
        judul VARCHAR(255) NOT NULL DEFAULT '',
        payload_json LONGTEXT NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'pending',
        catatan_admin TEXT NULL,
        published_ref VARCHAR(120) NOT NULL DEFAULT '',
        published_url VARCHAR(500) NOT NULL DEFAULT '',
        revision_count INT(11) NOT NULL DEFAULT 0,
        processed_by BIGINT(20) UNSIGNED NULL,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        PRIMARY KEY (id),
        UNIQUE KEY uniq_tracking_code (tracking_code),
        KEY idx_module_status (module_type, status),
        KEY idx_nim (pemohon_nim)
    ) {$charset};";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta($sql);
    update_option('ppb_pm_db_version', $ver, false);
}
}
add_action('init', 'ppb_pm_maybe_install_table', 20);

if (!function_exists('ppb_pm_modules')) {
function ppb_pm_modules() {
    return [
        'jadwal' => [
            'label'       => 'Ajukan Jadwal Ujian',
            'short'       => 'Jadwal',
            'icon'        => '📅',
            'prefix'      => 'JDW',
            'badge'       => 'Pengajuan Mandiri Akademik · Tanpa Login',
            'hero_title'  => 'Ajukan Jadwal Seminar Proposal, Hasil, atau Ujian Akhir',
            'hero_desc'   => 'Mahasiswa dan dosen BK FIP UNM dapat mengusulkan jadwal Seminar Proposal, Seminar Hasil, Ujian Skripsi, atau Sidang Tesis/Disertasi untuk ditinjau Admin sebelum terbit.',
            'cta_label'   => 'Ajukan Jadwal Ujian →',
            'desc'        => 'Seminar Proposal, Seminar Hasil, Ujian Skripsi, atau Sidang Tesis/Disertasi.',
            'fields'      => [
                ['key' => 'jenis_ujian', 'label' => 'Jenis Ujian / Seminar', 'type' => 'select', 'required' => true, 'options' => [
                    'seminar_proposal' => 'Seminar Proposal',
                    'seminar_hasil'    => 'Seminar Hasil',
                    'ujian_skripsi'    => 'Ujian Skripsi / Tutup',
                    'sidang_tesis'     => 'Sidang Tesis (S2)',
                    'ujian_disertasi'  => 'Ujian Disertasi (S3)',
                ]],
                ['key' => 'angkatan', 'label' => 'Angkatan', 'type' => 'text', 'placeholder' => 'cth. 2022', 'required' => true],
                ['key' => 'judul_penelitian', 'label' => 'Judul Penelitian', 'type' => 'textarea', 'required' => true, 'placeholder' => 'Judul lengkap skripsi/tesis/disertasi...'],
                ['key' => 'tanggal', 'label' => 'Usulan Tanggal', 'type' => 'date', 'required' => true],
                ['key' => 'jam_mulai', 'label' => 'Jam Mulai', 'type' => 'text', 'placeholder' => 'cth. 09:00', 'required' => true],
                ['key' => 'jam_selesai', 'label' => 'Jam Selesai', 'type' => 'text', 'placeholder' => 'cth. 11:00', 'required' => false],
                ['key' => 'ruangan', 'label' => 'Ruangan / Tempat', 'type' => 'text', 'placeholder' => 'cth. Ruang Sidang Lt. 2 / Daring', 'required' => false],
                ['key' => 'link_daring', 'label' => 'Link Daring (Zoom/Meet jika ada)', 'type' => 'url', 'placeholder' => 'https://...', 'required' => false],
                ['key' => 'pembimbing_1', 'label' => 'Pembimbing 1', 'type' => 'text', 'required' => true],
                ['key' => 'pembimbing_2', 'label' => 'Pembimbing 2', 'type' => 'text', 'required' => false],
                ['key' => 'penguji_1', 'label' => 'Penguji 1', 'type' => 'text', 'required' => false],
                ['key' => 'penguji_2', 'label' => 'Penguji 2', 'type' => 'text', 'required' => false],
            ],
        ],
        'berita' => [
            'label'       => 'Ajukan Berita / Artikel',
            'short'       => 'Berita',
            'icon'        => '📰',
            'prefix'      => 'BRT',
            'badge'       => 'Kontribusi Redaksi Sivitas · Tanpa Login',
            'hero_title'  => 'Ajukan Berita Kegiatan, Opini, atau Liputan Sivitas BK',
            'hero_desc'   => 'Dosen, peneliti, dan mahasiswa BK FIP UNM dapat mengirimkan liputan kegiatan HMJ, komunitas, opini edukatif, maupun kabar prestasi untuk ditinjau redaksi sebelum tayang.',
            'cta_label'   => 'Ajukan Berita / Artikel →',
            'desc'        => 'Liputan kegiatan HMJ, komunitas mahasiswa, opini, atau kabar prestasi.',
            'fields'      => [
                ['key' => 'judul', 'label' => 'Judul Berita / Artikel', 'type' => 'text', 'required' => true, 'placeholder' => 'Judul berita yang jelas & informatif'],
                ['key' => 'ringkasan', 'label' => 'Ringkasan Singkat (1-2 kalimat)', 'type' => 'textarea', 'required' => true, 'placeholder' => 'Ringkasan yang akan muncul di kartu berita'],
                ['key' => 'konten', 'label' => 'Isi Berita Lengkap', 'type' => 'textarea', 'rows' => 10, 'required' => true, 'placeholder' => 'Tuliskan isi berita (minimal 40 karakter). Gunakan tombol format di atas untuk tebal, miring, subjudul, kutipan, daftar, atau sisipkan foto di tengah paragraf...'],
                ['key' => 'link_foto', 'label' => 'Link Folder Dokumentasi Lengkap (Google Drive, Opsional)', 'type' => 'url', 'required' => false, 'placeholder' => 'https://drive.google.com/...'],
            ],
        ],
        'prestasi' => [
            'label'       => 'Ajukan Prestasi Mahasiswa',
            'short'       => 'Prestasi',
            'icon'        => '🏆',
            'prefix'      => 'PRS',
            'badge'       => 'Pendataan Prestasi Mahasiswa · Tanpa Login',
            'hero_title'  => 'Laporkan Prestasi & Penghargaan Mahasiswa BK FIP UNM',
            'hero_desc'   => 'Usulkan capaian lomba, kejuaraan, hibah, maupun penghargaan akademik dan non-akademik tingkat daerah hingga internasional untuk diverifikasi Admin sebelum tampil.',
            'cta_label'   => 'Ajukan Prestasi →',
            'desc'        => 'Capaian lomba, kejuaraan, hibah, atau penghargaan akademik/non-akademik.',
            'fields'      => [
                ['key' => 'angkatan', 'label' => 'Angkatan', 'type' => 'text', 'placeholder' => 'cth. 2023', 'required' => true],
                ['key' => 'capaian', 'label' => 'Capaian / Juara', 'type' => 'text', 'placeholder' => 'cth. Juara 1 / Finalis / Medali Emas', 'required' => true],
                ['key' => 'nama_kegiatan', 'label' => 'Nama Kegiatan / Kompetisi', 'type' => 'text', 'required' => true],
                ['key' => 'penyelenggara', 'label' => 'Penyelenggara', 'type' => 'text', 'required' => true],
                ['key' => 'tingkat', 'label' => 'Tingkat', 'type' => 'select', 'required' => true, 'options' => [
                    'Lokal / Kampus' => 'Lokal / Kampus',
                    'Regional / Provinsi' => 'Regional / Provinsi',
                    'Nasional' => 'Nasional',
                    'Internasional' => 'Internasional',
                ]],
                ['key' => 'tahun', 'label' => 'Tahun', 'type' => 'text', 'placeholder' => date('Y'), 'required' => true],
                ['key' => 'dosen_pembimbing', 'label' => 'Dosen Pembimbing', 'type' => 'text', 'required' => false],
                ['key' => 'drive_sertifikat_link', 'label' => 'Link Sertifikat (Google Drive)', 'type' => 'url', 'required' => true, 'placeholder' => 'https://drive.google.com/...'],
                ['key' => 'drive_foto_link', 'label' => 'Link Foto Dokumentasi (Google Drive)', 'type' => 'url', 'required' => false, 'placeholder' => 'https://drive.google.com/...'],
                ['key' => 'deskripsi', 'label' => 'Deskripsi Singkat', 'type' => 'textarea', 'required' => false],
            ],
        ],
        'karya' => [
            'label'       => 'Ajukan Karya Mahasiswa',
            'short'       => 'Karya',
            'icon'        => '💡',
            'prefix'      => 'KRY',
            'badge'       => 'Etalase Karya & Inovasi · Tanpa Login',
            'hero_title'  => 'Ajukan Karya Inovasi, Media Bimbingan, atau Produk Mahasiswa',
            'hero_desc'   => 'Publikasikan media pembelajaran, modul psikoedukasi, instrumen asesmen, video edukasi, atau aplikasi digital karya mahasiswa BK FIP UNM setelah ditinjau Admin.',
            'cta_label'   => 'Ajukan Karya Mahasiswa →',
            'desc'        => 'Media BK, modul, aplikasi, buku saku, video edukasi, atau inovasi layanan.',
            'fields'      => [
                ['key' => 'karya_judul', 'label' => 'Judul Karya', 'type' => 'text', 'required' => true],
                ['key' => 'kategori', 'label' => 'Kategori Karya', 'type' => 'select', 'required' => true, 'options' => [
                    'Media Pembelajaran' => 'Media Pembelajaran',
                    'Modul / Buku Saku'  => 'Modul / Buku Saku',
                    'Aplikasi / Digital' => 'Aplikasi / Digital',
                    'Video Edukasi'      => 'Video Edukasi',
                    'Instrumen Asesmen'  => 'Instrumen Asesmen',
                    'Lainnya'            => 'Lainnya',
                ]],
                ['key' => 'angkatan', 'label' => 'Angkatan', 'type' => 'text', 'placeholder' => 'cth. 2023', 'required' => true],
                ['key' => 'mata_kuliah', 'label' => 'Mata Kuliah Terkait', 'type' => 'text', 'required' => false],
                ['key' => 'dosen_pembimbing', 'label' => 'Dosen Pembimbing / Pengampu', 'type' => 'text', 'required' => false],
                ['key' => 'tahun', 'label' => 'Tahun Karya', 'type' => 'text', 'placeholder' => date('Y'), 'required' => true],
                ['key' => 'manfaat', 'label' => 'Manfaat / Sasaran Pengguna', 'type' => 'textarea', 'required' => false],
                ['key' => 'deskripsi', 'label' => 'Deskripsi Karya', 'type' => 'textarea', 'required' => true],
                ['key' => 'drive_file_link', 'label' => 'Link File Karya (Google Drive / URL)', 'type' => 'url', 'required' => true, 'placeholder' => 'https://...'],
                ['key' => 'foto_karya_link', 'label' => 'Link Foto/Cover Karya (Opsional)', 'type' => 'url', 'required' => false, 'placeholder' => 'https://...'],
            ],
        ],
        'elibrary' => [
            'label'       => 'Ajukan Karya E-Library',
            'short'       => 'E-Library',
            'icon'        => '📚',
            'prefix'      => 'ELB',
            'badge'       => 'Kontribusi Sivitas & Dosen · Tanpa Login',
            'hero_title'  => 'Ajukan Karya: Modul, Artikel, atau Link Video Pembelajaran',
            'hero_desc'   => 'Dosen, peneliti, dan mahasiswa BK FIP UNM dapat mengusulkan artikel edukasi, modul praktikum, pedoman, instrumen asesmen, tautan video pembelajaran, maupun media referensi untuk ditinjau Admin sebelum terbit.',
            'cta_label'   => 'Ajukan Karya ke E-Library →',
            'desc'        => 'Usulkan modul, artikel, instrumen, pedoman, media, atau video pembelajaran.',
            'fields'      => [
                ['key' => 'title', 'label' => 'Judul Karya', 'type' => 'text', 'required' => true, 'placeholder' => 'Contoh: Video Praktik Teknik Kursi Kosong Gestalt'],
                ['key' => 'category_slug', 'label' => 'Kategori E-Library', 'type' => 'select', 'required' => true, 'options' => [
                    'modul'   => 'Modul Praktikum & Pembelajaran',
                    'artikel' => 'Artikel Ilmiah & Edukasi',
                    'video'   => 'Video Pembelajaran (YouTube / Drive / Vimeo)',
                    'buku'    => 'Pedoman Akademik & Buku Ajar',
                    'asesmen' => 'Instrumen & Asesmen BK',
                    'media'   => 'Media, Slide & Referensi Belajar',
                ]],
                ['key' => 'file_url', 'label' => 'Tautan Berkas PDF / Dokumen (Drive / OSF / Repositori) *', 'type' => 'url', 'required' => false, 'placeholder' => 'https://drive.google.com/...'],
                ['key' => 'video_url', 'label' => 'Tautan Video Pembelajaran (YouTube / Vimeo / Drive) *', 'type' => 'url', 'required' => false, 'placeholder' => 'https://www.youtube.com/watch?v=...'],
                ['key' => 'video_duration', 'label' => 'Durasi Video (Opsional)', 'type' => 'text', 'required' => false, 'placeholder' => 'cth. 14:25'],
                ['key' => 'article_draft', 'label' => 'Isi Draf Artikel (Opsional jika melampirkan tautan PDF)', 'type' => 'textarea', 'rows' => 5, 'required' => false, 'placeholder' => 'Tuliskan isi lengkap atau ringkasan naskah artikel edukasi BK Anda di sini…'],
                ['key' => 'notes', 'label' => 'Ringkasan Singkat & Mata Kuliah Terkait (Opsional)', 'type' => 'textarea', 'required' => false, 'placeholder' => 'Cantumkan abstrak singkat, sasaran mahasiswa, atau catatan lisensi…'],
            ],
        ],
        'lab_bk' => [
            'label'       => 'Daftar Layanan Lab BK',
            'short'       => 'Lab BK',
            'icon'        => '🔬',
            'prefix'      => 'LAB',
            'badge'       => 'Layanan Laboratorium BK · Tanpa Login',
            'hero_title'  => 'Ajukan Reservasi Ruang, Studio, atau Layanan Lab BK',
            'hero_desc'   => 'Usulkan reservasi ruang konseling, layanan asesmen psikologis, booking studio podcast, maupun kolaborasi program Laboratorium BK untuk diproses pengelola.',
            'cta_label'   => 'Ajukan Layanan Lab BK →',
            'desc'        => 'Reservasi ruang, asesmen, studio podcast, atau kolaborasi layanan Lab BK.',
            'fields'      => [
                ['key' => 'bidang', 'label' => 'Bidang Laboratorium', 'type' => 'text', 'required' => true, 'placeholder' => 'cth. Asesmen / Media & Podcast / Ruang Konseling'],
                ['key' => 'program', 'label' => 'Program / Layanan yang Diajukan', 'type' => 'text', 'required' => true, 'placeholder' => 'cth. Reservasi Ruang / Booking Studio'],
                ['key' => 'catatan', 'label' => 'Kebutuhan & Usulan Waktu', 'type' => 'textarea', 'required' => true, 'placeholder' => 'Jelaskan keperluan, tanggal, dan jam yang diinginkan...'],
            ],
        ],
    ];
}
}

if (!function_exists('ppb_pm_generate_code')) {
function ppb_pm_generate_code($module_type) {
    global $wpdb;
    $mods   = ppb_pm_modules();
    $prefix = $mods[$module_type]['prefix'] ?? 'PM';
    $year   = current_time('Y');
    $table  = ppb_pm_table_name();
    $chars  = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $max    = strlen($chars) - 1;

    for ($attempt = 0; $attempt < 15; $attempt++) {
        $rand = '';
        for ($i = 0; $i < 6; $i++) {
            $rand .= $chars[random_int(0, $max)];
        }
        $code   = $prefix . '-' . $year . '-' . $rand;
        $exists = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table} WHERE tracking_code = %s", $code));
        if ($exists === 0) {
            return $code;
        }
    }
    return $prefix . '-' . $year . '-' . strtoupper(substr(md5(uniqid('', true)), 0, 6));
}
}

if (!function_exists('ppb_pm_get_pending_count')) {
function ppb_pm_get_pending_count() {
    global $wpdb;
    $table = ppb_pm_table_name();
    if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) !== $table) {
        return 0;
    }
    return (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE status = 'pending'");
}
}

if (!function_exists('ppb_pm_status_badge')) {
function ppb_pm_status_badge($status) {
    $map = [
        'pending'  => ['label' => 'Menunggu Tinjauan', 'bg' => '#FEF3C7', 'fg' => '#92400E', 'bd' => '#F5B82E'],
        'revision' => ['label' => 'Perlu Revisi',      'bg' => '#FFEDD5', 'fg' => '#9A3412', 'bd' => '#FB923C'],
        'approved' => ['label' => 'Disetujui & Terbit','bg' => '#DCFCE7', 'fg' => '#166534', 'bd' => '#86EFAC'],
        'rejected' => ['label' => 'Ditolak',           'bg' => '#FEE2E2', 'fg' => '#991B1B', 'bd' => '#FCA5A5'],
    ];
    return $map[$status] ?? $map['pending'];
}
}

if (!function_exists('ppb_pm_sanitize_payload')) {
function ppb_pm_sanitize_payload($module_type, $raw_payload) {
    $mods = ppb_pm_modules();
    if (!isset($mods[$module_type])) {
        return new WP_Error('invalid_module', 'Jenis pengajuan tidak valid.');
    }
    $clean = [];
    foreach ($mods[$module_type]['fields'] as $f) {
        $k   = $f['key'];
        $val = isset($raw_payload[$k]) ? wp_unslash($raw_payload[$k]) : '';
        if ($f['type'] === 'url') {
            $val = trim((string) $val);
            if ($val !== '') {
                $val = function_exists('ppb_clean_document_url') ? ppb_clean_document_url($val) : esc_url_raw($val);
            }
        } elseif ($f['type'] === 'textarea') {
            $val = sanitize_textarea_field((string) $val);
        } elseif ($f['type'] === 'select') {
            $val = sanitize_text_field((string) $val);
            if (!isset($f['options'][$val])) {
                $val = array_key_first($f['options']);
            }
        } else {
            $val = sanitize_text_field((string) $val);
        }

        if (!empty($f['required']) && $val === '') {
            return new WP_Error('missing_field', sprintf('Kolom "%s" wajib diisi.', $f['label']));
        }
        $clean[$k] = $val;
    }

    if ($module_type === 'berita' && strlen(trim($clean['konten'] ?? '')) < 40) {
        return new WP_Error('short_content', 'Isi berita minimal 40 karakter.');
    }
    if ($module_type === 'elibrary') {
        $cat = $clean['category_slug'] ?? 'modul';
        if ($cat === 'video' && empty($clean['video_url'])) {
            return new WP_Error('missing_video', 'Kategori Video wajib menyertakan Link Video.');
        } elseif ($cat === 'artikel' && empty($clean['file_url']) && strlen(trim($clean['article_draft'] ?? '')) < 40) {
            return new WP_Error('missing_article', 'Kategori Artikel wajib menyertakan Link Berkas atau Draf Artikel (min. 40 karakter).');
        } elseif (!in_array($cat, ['video', 'artikel'], true) && empty($clean['file_url'])) {
            return new WP_Error('missing_file', 'Mohon sertakan Link Berkas / Materi yang valid.');
        }
    }

    return $clean;
}
}

if (!function_exists('ppb_pm_extract_title')) {
function ppb_pm_extract_title($module_type, $nama, $payload) {
    switch ($module_type) {
        case 'jadwal':
            $jm = [
                'seminar_proposal' => 'Seminar Proposal',
                'seminar_hasil'    => 'Seminar Hasil',
                'ujian_skripsi'    => 'Ujian Skripsi',
                'sidang_tesis'     => 'Sidang Tesis',
                'ujian_disertasi'  => 'Ujian Disertasi',
            ];
            return trim($nama . ' - ' . ($jm[$payload['jenis_ujian'] ?? ''] ?? 'Jadwal Ujian'));
        case 'berita':
            return (string) ($payload['judul'] ?? ('Berita dari ' . $nama));
        case 'prestasi':
            return trim(($payload['capaian'] ?? 'Prestasi') . ' - ' . ($payload['nama_kegiatan'] ?? $nama));
        case 'karya':
            return (string) ($payload['karya_judul'] ?? ('Karya ' . $nama));
        case 'elibrary':
            return (string) ($payload['title'] ?? ('Usulan E-Library ' . $nama));
        case 'lab_bk':
            return trim(($payload['program'] ?? 'Layanan Lab BK') . ' (' . ($payload['bidang'] ?? 'Lab BK') . ')');
        default:
            return 'Pengajuan ' . $nama;
    }
}
}

/* ========================================================================== */
/* 1b. HELPER UPLOAD GAMBAR STAGING & FORMATTER BERITA                        */
/* ========================================================================== */

if (!function_exists('ppb_pm_staging_dir')) {
function ppb_pm_staging_dir() {
    $upload = wp_upload_dir();
    $dir    = trailingslashit($upload['basedir']) . 'ppb-pm-staging';
    $url    = trailingslashit($upload['baseurl']) . 'ppb-pm-staging';
    if (!file_exists($dir)) {
        wp_mkdir_p($dir);
    }
    $idx = $dir . '/index.php';
    if (!file_exists($idx)) {
        @file_put_contents($idx, "<?php // Silence is golden.\n");
    }
    $ht = $dir . '/.htaccess';
    if (!file_exists($ht)) {
        $rules = "Options -Indexes\n<FilesMatch \"\\.(php|phtml|php\\d|phar|cgi|pl|py|sh)$\">\n    Require all denied\n</FilesMatch>\n";
        @file_put_contents($ht, $rules);
    }
    return ['dir' => $dir, 'url' => $url];
}
}

if (!function_exists('ppb_pm_handle_image_upload')) {
function ppb_pm_handle_image_upload($file_arr, $max_bytes = 3145728) {
    if (!is_array($file_arr) || empty($file_arr['name']) || empty($file_arr['tmp_name'])) {
        return null;
    }
    $err = isset($file_arr['error']) ? (int) $file_arr['error'] : UPLOAD_ERR_NO_FILE;
    if ($err === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($err !== UPLOAD_ERR_OK) {
        return new WP_Error('upload_err', 'Gagal mengunggah gambar. Pastikan ukuran file maksimal 3 MB.');
    }
    $size = isset($file_arr['size']) ? (int) $file_arr['size'] : 0;
    if ($size <= 0 || $size > $max_bytes) {
        return new WP_Error('file_too_large', 'Ukuran gambar maksimal 3 MB.');
    }
    $allowed_mimes = [
        'jpg|jpeg|jpe' => 'image/jpeg',
        'png'          => 'image/png',
        'webp'         => 'image/webp',
    ];
    $check = wp_check_filetype_and_ext($file_arr['tmp_name'], $file_arr['name'], $allowed_mimes);
    if (empty($check['ext']) || empty($check['type']) || !in_array($check['type'], $allowed_mimes, true)) {
        return new WP_Error('invalid_mime', 'Format gambar harus JPG, PNG, atau WebP.');
    }
    $img_info = @getimagesize($file_arr['tmp_name']);
    if (!$img_info || empty($img_info['mime']) || !in_array($img_info['mime'], $allowed_mimes, true)) {
        return new WP_Error('invalid_image', 'File yang diunggah bukan gambar yang valid.');
    }

    $staging = ppb_pm_staging_dir();
    $ext     = strtolower($check['ext']);
    if ($ext === 'jpe' || $ext === 'jpeg') {
        $ext = 'jpg';
    }
    $rand     = strtolower(wp_generate_password(10, false, false));
    $filename = 'pm-' . current_time('Ymd-His') . '-' . $rand . '.' . $ext;
    $dest     = trailingslashit($staging['dir']) . $filename;

    $moved = is_uploaded_file($file_arr['tmp_name'])
        ? @move_uploaded_file($file_arr['tmp_name'], $dest)
        : @copy($file_arr['tmp_name'], $dest);

    if (!$moved || !file_exists($dest)) {
        return new WP_Error('move_failed', 'Server tidak dapat menyimpan gambar sementara.');
    }
    @chmod($dest, 0644);

    return [
        'file' => $filename,
        'url'  => trailingslashit($staging['url']) . $filename,
    ];
}
}

if (!function_exists('ppb_pm_delete_staging_file')) {
function ppb_pm_delete_staging_file($basename) {
    $basename = basename(trim((string) $basename));
    if ($basename === '' || strpos($basename, 'pm-') !== 0) {
        return;
    }
    $staging = ppb_pm_staging_dir();
    $path    = trailingslashit($staging['dir']) . $basename;
    if (file_exists($path) && is_file($path)) {
        @unlink($path);
    }
}
}

if (!function_exists('ppb_pm_delete_staging_files_from_payload')) {
function ppb_pm_delete_staging_files_from_payload($payload) {
    if (!is_array($payload)) {
        return;
    }
    if (!empty($payload['cover_image']['file'])) {
        ppb_pm_delete_staging_file($payload['cover_image']['file']);
    }
    if (!empty($payload['inline_images']) && is_array($payload['inline_images'])) {
        foreach ($payload['inline_images'] as $img) {
            if (!empty($img['file'])) {
                ppb_pm_delete_staging_file($img['file']);
            }
        }
    }
}
}

if (!function_exists('ppb_pm_sideload_staging_image')) {
function ppb_pm_sideload_staging_image($item, $post_id, $caption = '') {
    $result = ['attach_id' => 0, 'url' => '', 'caption' => (string) $caption];
    if (!is_array($item)) {
        return $result;
    }
    $file = isset($item['file']) ? basename(trim((string) $item['file'])) : '';
    $url  = isset($item['url']) ? esc_url_raw(trim((string) $item['url'])) : '';

    if ($file !== '' && strpos($file, 'pm-') === 0) {
        $staging = ppb_pm_staging_dir();
        $src     = trailingslashit($staging['dir']) . $file;
        if (file_exists($src) && is_file($src)) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/media.php';
            require_once ABSPATH . 'wp-admin/includes/image.php';

            $tmp = wp_tempnam($file);
            if ($tmp && @copy($src, $tmp)) {
                $file_array = [
                    'name'     => $file,
                    'tmp_name' => $tmp,
                ];
                $att_id = media_handle_sideload($file_array, (int) $post_id, $caption);
                if (!is_wp_error($att_id) && $att_id > 0) {
                    if ($caption !== '') {
                        wp_update_post([
                            'ID'           => $att_id,
                            'post_excerpt' => $caption,
                        ]);
                        update_post_meta($att_id, '_wp_attachment_image_alt', $caption);
                    }
                    @unlink($src);
                    $result['attach_id'] = (int) $att_id;
                    $result['url']       = wp_get_attachment_image_url($att_id, 'large') ?: wp_get_attachment_url($att_id);
                    return $result;
                }
                @unlink($tmp);
            }
        }
    }

    if ($url !== '' && preg_match('/^https?:\/\//i', $url)) {
        $result['url'] = $url;
    }
    return $result;
}
}

if (!function_exists('ppb_pm_build_figure_html')) {
function ppb_pm_build_figure_html($img_data, $extra_class = '') {
    $url = isset($img_data['url']) ? esc_url($img_data['url']) : '';
    if ($url === '') {
        return '';
    }
    $cap    = trim((string) ($img_data['caption'] ?? ''));
    $att_id = isset($img_data['attach_id']) ? (int) $img_data['attach_id'] : 0;
    $cls    = trim('wp-block-image size-large ' . $extra_class);
    $img_cl = $att_id > 0 ? ' class="wp-image-' . $att_id . '"' : '';
    $html   = '<figure class="' . esc_attr($cls) . '"><img src="' . $url . '" alt="' . esc_attr($cap !== '' ? $cap : 'Dokumentasi berita') . '"' . $img_cl . ' />';
    if ($cap !== '') {
        $html .= '<figcaption>' . esc_html($cap) . '</figcaption>';
    }
    $html .= '</figure>';
    return $html;
}
}

if (!function_exists('ppb_pm_format_inline_text')) {
function ppb_pm_format_inline_text($text) {
    $safe = esc_html((string) $text);
    // **tebal**
    $safe = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $safe);
    // *miring* (hindari karakter spasi di tepi)
    $safe = preg_replace('/(?<!\*)\*([^\s*](?:.*?[^\s*])?)\*(?!\*)/s', '<em>$1</em>', $safe);
    return $safe;
}
}

if (!function_exists('ppb_pm_format_berita_content')) {
function ppb_pm_format_berita_content($raw, $inline_images_map = []) {
    $raw   = str_replace(["\r\n", "\r"], "\n", (string) $raw);
    $lines = explode("\n", $raw);
    $out   = [];
    $used  = [];
    $list  = [];
    $para  = [];

    $flush_list = function () use (&$list, &$out) {
        if (!empty($list)) {
            $out[] = '<ul>' . implode('', $list) . '</ul>';
            $list  = [];
        }
    };
    $flush_para = function () use (&$para, &$out) {
        if (!empty($para)) {
            $out[] = '<p>' . implode('<br />', $para) . '</p>';
            $para  = [];
        }
    };

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '') {
            $flush_list();
            $flush_para();
            continue;
        }
        // Baris marker foto tunggal: [foto1]
        if (preg_match('/^\[(foto\d+)\]$/i', $trimmed, $m)) {
            $flush_list();
            $flush_para();
            $key = strtolower($m[1]);
            if (!empty($inline_images_map[$key]['url'])) {
                $out[]      = ppb_pm_build_figure_html($inline_images_map[$key], 'ppb-pm-inline-figure');
                $used[$key] = true;
            }
            continue;
        }
        // Subjudul ## atau ###
        if (preg_match('/^###\s+(.+)$/', $trimmed, $m)) {
            $flush_list();
            $flush_para();
            $out[] = '<h3>' . ppb_pm_format_inline_text($m[1]) . '</h3>';
            continue;
        }
        if (preg_match('/^##\s+(.+)$/', $trimmed, $m)) {
            $flush_list();
            $flush_para();
            $out[] = '<h2>' . ppb_pm_format_inline_text($m[1]) . '</h2>';
            continue;
        }
        // Kutipan > ...
        if (preg_match('/^>\s*(.+)$/', $trimmed, $m)) {
            $flush_list();
            $flush_para();
            $out[] = '<blockquote><p>' . ppb_pm_format_inline_text($m[1]) . '</p></blockquote>';
            continue;
        }
        // Daftar poin - ... atau * ...
        if (preg_match('/^[-*]\s+(.+)$/', $trimmed, $m)) {
            $flush_para();
            $list[] = '<li>' . ppb_pm_format_inline_text($m[1]) . '</li>';
            continue;
        }

        $flush_list();
        // Dukung marker [fotoN] di tengah baris paragraf
        if (preg_match('/\[(foto\d+)\]/i', $trimmed)) {
            $parts = preg_split('/(\[foto\d+\])/i', $trimmed, -1, PREG_SPLIT_DELIM_CAPTURE);
            foreach ($parts as $part) {
                $pt = trim($part);
                if ($pt === '') {
                    continue;
                }
                if (preg_match('/^\[(foto\d+)\]$/i', $pt, $mm)) {
                    $flush_para();
                    $key = strtolower($mm[1]);
                    if (!empty($inline_images_map[$key]['url'])) {
                        $out[]      = ppb_pm_build_figure_html($inline_images_map[$key], 'ppb-pm-inline-figure');
                        $used[$key] = true;
                    }
                } else {
                    $para[] = ppb_pm_format_inline_text($pt);
                }
            }
            $flush_para();
            continue;
        }

        $para[] = ppb_pm_format_inline_text($trimmed);
    }

    $flush_list();
    $flush_para();

    // Lampirkan foto isi yang belum disisipkan via marker agar tidak ada foto hilang
    foreach ($inline_images_map as $key => $img_data) {
        if (empty($used[$key]) && !empty($img_data['url'])) {
            $out[] = ppb_pm_build_figure_html($img_data, 'ppb-pm-inline-figure');
        }
    }

    return wp_kses_post(implode("\n\n", $out));
}
}

if (!function_exists('ppb_pm_process_berita_media_from_request')) {
function ppb_pm_process_berita_media_from_request($existing_payload = []) {
    $staging     = ppb_pm_staging_dir();
    $allowed_old = [];
    if (!empty($existing_payload['cover_image']['file'])) {
        $allowed_old[] = basename((string) $existing_payload['cover_image']['file']);
    }
    if (!empty($existing_payload['inline_images']) && is_array($existing_payload['inline_images'])) {
        foreach ($existing_payload['inline_images'] as $old_img) {
            if (!empty($old_img['file'])) {
                $allowed_old[] = basename((string) $old_img['file']);
            }
        }
    }
    $kept_files = [];

    // 1. Foto Sampul
    $cover_raw = isset($_POST['cover_image']) && is_array($_POST['cover_image']) ? wp_unslash($_POST['cover_image']) : [];
    $cover_cap = sanitize_text_field((string) ($cover_raw['caption'] ?? ''));
    $cover_url = trim((string) ($cover_raw['url'] ?? ''));
    if ($cover_url !== '') {
        $cover_url = esc_url_raw($cover_url);
        if (!preg_match('/^https?:\/\//i', $cover_url)) {
            $cover_url = '';
        }
    }
    $cover_file = '';
    if (!empty($_FILES['cover_image_file']) && !empty($_FILES['cover_image_file']['name'])) {
        $up = ppb_pm_handle_image_upload($_FILES['cover_image_file']);
        if (is_wp_error($up)) {
            return $up;
        }
        if (is_array($up)) {
            $cover_file = $up['file'];
            $cover_url  = $up['url'];
        }
    } elseif (!empty($cover_raw['existing_file'])) {
        $ef = basename(trim((string) $cover_raw['existing_file']));
        if (in_array($ef, $allowed_old, true)) {
            $cover_file   = $ef;
            $cover_url    = trailingslashit($staging['url']) . $ef;
            $kept_files[] = $ef;
        }
    }
    $cover_data = ['file' => $cover_file, 'url' => $cover_url, 'caption' => $cover_cap];

    // 2. Foto Isi (maks. 5)
    $inline_raw   = isset($_POST['inline_images']) && is_array($_POST['inline_images']) ? wp_unslash($_POST['inline_images']) : [];
    $inline_files = isset($_FILES['inline_image_files']) && is_array($_FILES['inline_image_files']) ? $_FILES['inline_image_files'] : [];
    $inline_out   = [];

    $count = 0;
    foreach ($inline_raw as $idx => $ir) {
        if ($count >= 5) {
            break;
        }
        if (!is_array($ir)) {
            continue;
        }
        $key = isset($ir['key']) ? strtolower(sanitize_key((string) $ir['key'])) : ('foto' . ($idx + 1));
        if (!preg_match('/^foto\d+$/', $key)) {
            $key = 'foto' . ($idx + 1);
        }
        $cap = sanitize_text_field((string) ($ir['caption'] ?? ''));
        $url = trim((string) ($ir['url'] ?? ''));
        if ($url !== '') {
            $url = esc_url_raw($url);
            if (!preg_match('/^https?:\/\//i', $url)) {
                $url = '';
            }
        }
        $file = '';
        if (isset($inline_files['name'][$idx]) && $inline_files['name'][$idx] !== '') {
            $single_file = [
                'name'     => $inline_files['name'][$idx],
                'type'     => $inline_files['type'][$idx] ?? '',
                'tmp_name' => $inline_files['tmp_name'][$idx] ?? '',
                'error'    => $inline_files['error'][$idx] ?? UPLOAD_ERR_NO_FILE,
                'size'     => $inline_files['size'][$idx] ?? 0,
            ];
            $up = ppb_pm_handle_image_upload($single_file);
            if (is_wp_error($up)) {
                return $up;
            }
            if (is_array($up)) {
                $file = $up['file'];
                $url  = $up['url'];
            }
        } elseif (!empty($ir['existing_file'])) {
            $ef = basename(trim((string) $ir['existing_file']));
            if (in_array($ef, $allowed_old, true)) {
                $file         = $ef;
                $url          = trailingslashit($staging['url']) . $ef;
                $kept_files[] = $ef;
            }
        }

        if ($file !== '' || $url !== '') {
            $inline_out[] = [
                'key'     => $key,
                'file'    => $file,
                'url'     => $url,
                'caption' => $cap,
            ];
            $count++;
        }
    }

    // Hapus file staging lama yang tidak lagi dipakai saat revisi
    foreach ($allowed_old as $old_f) {
        if (!in_array($old_f, $kept_files, true)) {
            ppb_pm_delete_staging_file($old_f);
        }
    }

    return [
        'cover_image'   => $cover_data,
        'inline_images' => $inline_out,
    ];
}
}

/* ========================================================================== */
/* 2. PUBLIKASI OTOMATIS SAAT ADMIN APPROVE                                   */
/* ========================================================================== */

if (!function_exists('ppb_pm_publish_entry')) {
function ppb_pm_publish_entry($row) {
    $mod     = $row['module_type'];
    $payload = json_decode((string) ($row['payload_json'] ?? '{}'), true);
    if (!is_array($payload)) {
        $payload = [];
    }
    $nama   = $row['pemohon_nama'];
    $nim    = $row['pemohon_nim'];
    $jenjang = sanitize_key($row['unit_jenjang'] ?: 's1');

    if ($mod === 'jadwal') {
        $post_id = wp_insert_post([
            'post_type'   => 'ppb_jadwal',
            'post_title'  => $row['judul'],
            'post_status' => 'publish',
        ], true);
        if (is_wp_error($post_id)) return $post_id;
        $meta = [
            '_ppb_jenjang'          => $jenjang,
            '_ppb_jenis_ujian'      => $payload['jenis_ujian'] ?? 'seminar_proposal',
            '_ppb_status'           => 'terjadwal',
            '_ppb_nama_mahasiswa'   => $nama,
            '_ppb_nim'              => $nim,
            '_ppb_angkatan'         => $payload['angkatan'] ?? '',
            '_ppb_judul_penelitian' => $payload['judul_penelitian'] ?? '',
            '_ppb_tanggal'          => $payload['tanggal'] ?? '',
            '_ppb_jam_mulai'        => $payload['jam_mulai'] ?? '',
            '_ppb_jam_selesai'      => $payload['jam_selesai'] ?? '',
            '_ppb_ruangan'          => $payload['ruangan'] ?? '',
            '_ppb_link_daring'      => $payload['link_daring'] ?? '',
            '_ppb_pembimbing_1'     => $payload['pembimbing_1'] ?? '',
            '_ppb_pembimbing_2'     => $payload['pembimbing_2'] ?? '',
            '_ppb_penguji_1'        => $payload['penguji_1'] ?? '',
            '_ppb_penguji_2'        => $payload['penguji_2'] ?? '',
        ];
        foreach ($meta as $mk => $mv) update_post_meta($post_id, $mk, $mv);
        return ['ref' => 'Jadwal #' . $post_id, 'url' => get_edit_post_link($post_id, 'raw') ?: ''];
    }

    if ($mod === 'berita') {
        $post_id = wp_insert_post([
            'post_type'    => 'post',
            'post_title'   => $payload['judul'] ?? $row['judul'],
            'post_excerpt' => $payload['ringkasan'] ?? '',
            'post_content' => '',
            'post_status'  => 'draft',
        ], true);
        if (is_wp_error($post_id)) return $post_id;

        // 1. Sideload foto sampul (featured image) jika ada
        $cover_prefix = '';
        if (!empty($payload['cover_image']) && is_array($payload['cover_image'])) {
            $cover_cap = trim((string) ($payload['cover_image']['caption'] ?? ''));
            $cover_res = ppb_pm_sideload_staging_image($payload['cover_image'], $post_id, $cover_cap);
            if (!empty($cover_res['attach_id'])) {
                set_post_thumbnail($post_id, $cover_res['attach_id']);
            } elseif (!empty($cover_res['url'])) {
                $cover_prefix = ppb_pm_build_figure_html($cover_res, 'ppb-pm-cover-figure') . "\n\n";
            }
        }

        // 2. Sideload foto-foto isi ([foto1], [foto2], ...)
        $inline_map = [];
        if (!empty($payload['inline_images']) && is_array($payload['inline_images'])) {
            foreach ($payload['inline_images'] as $idx => $img_item) {
                $key = !empty($img_item['key']) ? strtolower(sanitize_key($img_item['key'])) : ('foto' . ($idx + 1));
                $cap = trim((string) ($img_item['caption'] ?? ''));
                $res = ppb_pm_sideload_staging_image($img_item, $post_id, $cap);
                if (!empty($res['url'])) {
                    $inline_map[$key] = $res;
                }
            }
        }

        // 3. Format markup teks & sisipkan foto sesuai posisi marker
        $content = $cover_prefix . ppb_pm_format_berita_content($payload['konten'] ?? '', $inline_map);
        if (!empty($payload['link_foto'])) {
            $content .= "\n\n<p><strong>Dokumentasi Lengkap:</strong> <a href=\"" . esc_url($payload['link_foto']) . "\" target=\"_blank\" rel=\"noopener noreferrer\">Lihat Folder Foto</a></p>";
        }

        wp_update_post([
            'ID'           => $post_id,
            'post_content' => $content,
        ]);

        $author_role = (($payload['_meta_peran'] ?? 'mahasiswa') === 'dosen') ? 'dosen' : 'mahasiswa';
        update_post_meta($post_id, '_ppb_berita_ringkasan', $payload['ringkasan'] ?? '');
        update_post_meta($post_id, '_ppb_berita_author_nama', $nama);
        update_post_meta($post_id, '_ppb_berita_author_role', $author_role);
        update_post_meta($post_id, '_ppb_pm_tracking_code', $row['tracking_code'] ?? '');
        return ['ref' => 'Draft Berita #' . $post_id, 'url' => get_edit_post_link($post_id, 'raw') ?: ''];
    }

    if ($mod === 'prestasi') {
        $post_id = wp_insert_post([
            'post_type'   => 'ppb_prestasi',
            'post_title'  => $row['judul'],
            'post_status' => 'publish',
        ], true);
        if (is_wp_error($post_id)) return $post_id;
        $meta = [
            '_ppb_nama_mahasiswa'        => $nama,
            '_ppb_nim'                   => $nim,
            '_ppb_angkatan'              => $payload['angkatan'] ?? '',
            '_ppb_jenjang'               => $jenjang,
            '_ppb_capaian'               => $payload['capaian'] ?? '',
            '_ppb_nama_kegiatan'         => $payload['nama_kegiatan'] ?? '',
            '_ppb_penyelenggara'         => $payload['penyelenggara'] ?? '',
            '_ppb_tingkat'               => $payload['tingkat'] ?? 'Nasional',
            '_ppb_tahun'                 => $payload['tahun'] ?? date('Y'),
            '_ppb_dosen_pembimbing'      => $payload['dosen_pembimbing'] ?? '',
            '_ppb_deskripsi'             => $payload['deskripsi'] ?? '',
            '_ppb_drive_sertifikat_link' => $payload['drive_sertifikat_link'] ?? '',
            '_ppb_drive_foto_link'       => $payload['drive_foto_link'] ?? '',
            '_ppb_is_featured'           => '0',
        ];
        foreach ($meta as $mk => $mv) update_post_meta($post_id, $mk, $mv);
        return ['ref' => 'Prestasi #' . $post_id, 'url' => get_edit_post_link($post_id, 'raw') ?: ''];
    }

    if ($mod === 'karya') {
        $post_id = wp_insert_post([
            'post_type'   => 'ppb_karya',
            'post_title'  => $payload['karya_judul'] ?? $row['judul'],
            'post_status' => 'publish',
        ], true);
        if (is_wp_error($post_id)) return $post_id;
        $meta = [
            '_ppb_karya_judul'      => $payload['karya_judul'] ?? $row['judul'],
            '_ppb_jenjang'          => $jenjang,
            '_ppb_kategori'         => $payload['kategori'] ?? 'Media Pembelajaran',
            '_ppb_pembuat'          => $nama,
            '_ppb_nim_ketua'        => $nim,
            '_ppb_angkatan'         => $payload['angkatan'] ?? '',
            '_ppb_dosen_pembimbing' => $payload['dosen_pembimbing'] ?? '',
            '_ppb_mata_kuliah'      => $payload['mata_kuliah'] ?? '',
            '_ppb_tahun'            => $payload['tahun'] ?? date('Y'),
            '_ppb_badge_unggulan'   => '',
            '_ppb_manfaat'          => $payload['manfaat'] ?? '',
            '_ppb_deskripsi'        => $payload['deskripsi'] ?? '',
            '_ppb_foto_karya_link'  => $payload['foto_karya_link'] ?? '',
            '_ppb_drive_file_link'  => $payload['drive_file_link'] ?? '',
        ];
        foreach ($meta as $mk => $mv) update_post_meta($post_id, $mk, $mv);
        return ['ref' => 'Karya #' . $post_id, 'url' => get_edit_post_link($post_id, 'raw') ?: ''];
    }

    if ($mod === 'elibrary') {
        if (!function_exists('ppb_elibrary_upsert_item')) {
            return new WP_Error('missing_elib', 'Fungsi E-Library belum tersedia.');
        }
        $cats  = function_exists('ppb_get_elibrary_categories') ? ppb_get_elibrary_categories() : [];
        $raw_cslug = (string) ($payload['category_slug'] ?? 'modul');
        $legacy_map = [
            'instrumen' => 'asesmen',
            'pedoman'   => 'buku',
        ];
        if (isset($legacy_map[$raw_cslug])) {
            $raw_cslug = $legacy_map[$raw_cslug];
        }
        $cslug = ($raw_cslug !== '' && isset($cats[$raw_cslug])) ? $raw_cslug : 'modul';
        $kode  = function_exists('ppb_elibrary_next_kode') ? ppb_elibrary_next_kode() : $row['tracking_code'];
        $id    = ppb_elibrary_upsert_item([
            'kode'           => $kode,
            'category'       => $cslug,
            'cat_label'      => $cats[$cslug]['full_label'] ?? ucfirst($cslug),
            'title'          => $payload['title'] ?? $row['judul'],
            'authors'        => $nama . ($nim ? ' (' . $nim . ')' : ''),
            'year'           => date('Y'),
            'format'         => $cats[$cslug]['default_format'] ?? 'PDF',
            'summary'        => !empty($payload['notes']) ? $payload['notes'] : 'Karya terkurasi melalui Pengajuan Mandiri Prodi BK FIP UNM.',
            'content'        => $payload['article_draft'] ?? '',
            'file_url'       => $payload['file_url'] ?? '',
            'video_url'      => $payload['video_url'] ?? '',
            'video_duration' => $payload['video_duration'] ?? '',
            'status'         => 'publish',
            'comments_open'  => 1,
        ]);
        if (is_wp_error($id)) return $id;
        delete_transient('ppb_elib_admin_alerts_v2');
        return ['ref' => 'E-Library ' . $kode, 'url' => home_url('/e-library/')];
    }

    if ($mod === 'lab_bk') {
        $list = get_option('ppb_lab_pendaftaran_list', []);
        if (!is_array($list)) $list = [];
        array_unshift($list, [
            'waktu'         => current_time('mysql'),
            'tracking_code' => $row['tracking_code'],
            'bidang'        => $payload['bidang'] ?? 'Lab BK',
            'program'       => $payload['program'] ?? 'Layanan Lab BK',
            'nama'          => $nama,
            'nim'           => $nim,
            'kontak'        => $row['pemohon_wa'] ?: $row['pemohon_email'],
            'catatan'       => $payload['catatan'] ?? '',
            'status'        => 'Disetujui',
        ]);
        update_option('ppb_lab_pendaftaran_list', array_slice($list, 0, 200), false);
        return ['ref' => 'Lab BK ' . $row['tracking_code'], 'url' => home_url('/lab-bk/')];
    }

    return new WP_Error('unsupported_module', 'Modul tidak dikenali.');
}
}

/* ========================================================================== */
/* 3. PUBLIC AJAX HANDLERS (TANPA LOGIN)                                      */
/* ========================================================================== */

if (!function_exists('ppb_ajax_pm_submit')) {
function ppb_ajax_pm_submit() {
    check_ajax_referer('ppb_pm_nonce', 'nonce');
    if (function_exists('ppb_check_public_rate_limit') && !ppb_check_public_rate_limit('pm_submit', 10, 300)) {
        wp_send_json_error(['message' => 'Terlalu banyak pengajuan. Silakan tunggu beberapa menit.'], 429);
    }
    ppb_pm_maybe_install_table();
    global $wpdb;
    $table = ppb_pm_table_name();
    $now   = current_time('mysql');

    $mod     = isset($_POST['module_type']) ? sanitize_key(wp_unslash($_POST['module_type'])) : '';
    $nama    = isset($_POST['pemohon_nama']) ? sanitize_text_field(wp_unslash($_POST['pemohon_nama'])) : '';
    $nim     = isset($_POST['pemohon_nim']) ? sanitize_text_field(wp_unslash($_POST['pemohon_nim'])) : '';
    $email   = isset($_POST['pemohon_email']) ? sanitize_email(wp_unslash($_POST['pemohon_email'])) : '';
    $wa      = isset($_POST['pemohon_wa']) ? sanitize_text_field(wp_unslash($_POST['pemohon_wa'])) : '';
    $jenjang = isset($_POST['unit_jenjang']) ? sanitize_key(wp_unslash($_POST['unit_jenjang'])) : 's1';
    $raw_p   = isset($_POST['payload']) && is_array($_POST['payload']) ? $_POST['payload'] : [];

    $peran   = isset($_POST['pemohon_peran']) ? sanitize_key(wp_unslash($_POST['pemohon_peran'])) : 'mahasiswa';
    if (!in_array($peran, ['mahasiswa', 'dosen'], true)) {
        $peran = 'mahasiswa';
    }

    if ($nama === '' || $nim === '') {
        wp_send_json_error(['message' => $peran === 'dosen' ? 'Nama Lengkap dan NIP wajib diisi.' : 'Nama Lengkap dan NIM wajib diisi.']);
    }

    $nama_input = $nama;
    if ($peran === 'dosen') {
        if (!function_exists('ppb_surat_lookup_dosen_by_nip')) {
            wp_send_json_error(['message' => 'Layanan verifikasi NIP Dosen belum tersedia. Hubungi Admin.']);
        }
        $chk = ppb_surat_lookup_dosen_by_nip($nim);
        if (empty($chk['found'])) {
            wp_send_json_error(['message' => 'NIP tidak ditemukan pada direktori Dosen BK FIP UNM.']);
        }
        $nim        = (string) ($chk['nip'] ?: $nim);
        $nama_sys   = (string) ($chk['name'] ?? '');
        $status_mhs = 'dosen';
    } else {
        if (!function_exists('ppb_surat_lookup_mahasiswa_by_nim')) {
            wp_send_json_error(['message' => 'Layanan verifikasi Master Data Mahasiswa belum tersedia. Hubungi Admin.']);
        }
        $chk = ppb_surat_lookup_mahasiswa_by_nim($nim);
        if (empty($chk['found'])) {
            wp_send_json_error(['message' => 'NIM tidak terdaftar pada Master Data Mahasiswa Jurusan PPB/BK. Pastikan penulisan NIM benar atau hubungi Tata Usaha jika Anda mahasiswa baru yang belum terdata.']);
        }
        $settings = function_exists('ppb_surat_get_settings') ? ppb_surat_get_settings() : [];
        if (!empty($settings['require_active_student']) && strtolower((string) ($chk['status'] ?? 'aktif')) !== 'aktif') {
            wp_send_json_error(['message' => sprintf('Pengajuan ditolak karena status mahasiswa tercatat "%s" (hanya mahasiswa Aktif yang dapat mengajukan).', strtoupper((string) $chk['status']))]);
        }
        $nim        = $chk['nim'];
        $nama_sys   = (string) ($chk['nama'] ?? '');
        $jenjang    = !empty($chk['jenjang']) ? sanitize_key($chk['jenjang']) : $jenjang;
        $status_mhs = (string) ($chk['status'] ?? 'aktif');
    }

    $clean = ppb_pm_sanitize_payload($mod, $raw_p);
    if (is_wp_error($clean)) {
        wp_send_json_error(['message' => $clean->get_error_message()]);
    }

    if ($mod === 'berita') {
        $media = ppb_pm_process_berita_media_from_request([]);
        if (is_wp_error($media)) {
            wp_send_json_error(['message' => $media->get_error_message()]);
        }
        $clean['cover_image']   = $media['cover_image'];
        $clean['inline_images'] = $media['inline_images'];
    }

    // Simpan perbandingan nama untuk verifikasi admin (tidak dikirim balik ke publik)
    $norm_cmp = function ($s) {
        return strtolower(trim(preg_replace('/\s+/', ' ', (string) $s)));
    };
    $clean['_meta_peran']       = $peran;
    $clean['_meta_nama_sistem'] = $nama_sys;
    $clean['_meta_nama_match']  = ($nama_sys !== '' && $norm_cmp($nama_input) === $norm_cmp($nama_sys)) ? '1' : '0';
    $clean['_meta_status_mhs']  = $status_mhs;

    $judul = ppb_pm_extract_title($mod, $nama_input, $clean);
    $code  = ppb_pm_generate_code($mod);

    $ok = $wpdb->insert($table, [
        'tracking_code'  => $code,
        'module_type'    => $mod,
        'pemohon_nama'   => $nama_input,
        'pemohon_nim'    => $nim,
        'pemohon_email'  => $email,
        'pemohon_wa'     => $wa,
        'unit_jenjang'   => $jenjang ?: 's1',
        'judul'          => $judul,
        'payload_json'   => wp_json_encode($clean),
        'status'         => 'pending',
        'catatan_admin'  => '',
        'published_ref'  => '',
        'published_url'  => '',
        'revision_count' => 0,
        'created_at'     => $now,
        'updated_at'     => $now,
    ]);

    if ($ok === false) {
        wp_send_json_error(['message' => 'Gagal menyimpan pengajuan. Silakan coba lagi.']);
    }

    wp_send_json_success([
        'tracking_code' => $code,
        'module_type'   => $mod,
        'judul'         => $judul,
        'status'        => 'pending',
        'message'       => 'Pengajuan berhasil dikirim! Simpan kode tracking ini untuk cek status atau melakukan revisi.',
    ]);
}
}
add_action('wp_ajax_ppb_pm_submit', 'ppb_ajax_pm_submit');
add_action('wp_ajax_nopriv_ppb_pm_submit', 'ppb_ajax_pm_submit');

if (!function_exists('ppb_ajax_pm_track')) {
function ppb_ajax_pm_track() {
    check_ajax_referer('ppb_pm_nonce', 'nonce');
    if (function_exists('ppb_check_public_rate_limit') && !ppb_check_public_rate_limit('pm_track', 30, 300)) {
        wp_send_json_error(['message' => 'Terlalu banyak permintaan. Silakan tunggu sebentar.'], 429);
    }
    ppb_pm_maybe_install_table();
    global $wpdb;
    $table = ppb_pm_table_name();
    $code  = isset($_POST['tracking_code']) ? strtoupper(trim(sanitize_text_field(wp_unslash($_POST['tracking_code'])))) : '';

    if ($code === '') {
        wp_send_json_error(['message' => 'Masukkan Kode Tracking pengajuan Anda (cth. BRT-2026-XXXXXX).']);
    }

    $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE tracking_code = %s LIMIT 1", $code), ARRAY_A);
    if (!$row) {
        wp_send_json_error(['message' => 'Kode Tracking tidak ditemukan. Periksa kembali penulisan kode Anda.']);
    }

    $mods    = ppb_pm_modules();
    $badge   = ppb_pm_status_badge($row['status']);
    $raw_pl  = json_decode((string) ($row['payload_json'] ?? '{}'), true) ?: [];
    $pub_pl  = [];
    foreach ($raw_pl as $pk => $pv) {
        if (strpos((string) $pk, '_meta_') === 0) {
            continue;
        }
        $pub_pl[$pk] = $pv;
    }
    wp_send_json_success([
        'tracking_code'  => $row['tracking_code'],
        'module_type'    => $row['module_type'],
        'module_label'   => $mods[$row['module_type']]['label'] ?? $row['module_type'],
        'pemohon_peran'  => (($raw_pl['_meta_peran'] ?? 'mahasiswa') === 'dosen') ? 'dosen' : 'mahasiswa',
        'pemohon_nama'   => $row['pemohon_nama'],
        'pemohon_nim'    => $row['pemohon_nim'],
        'pemohon_email'  => $row['pemohon_email'],
        'pemohon_wa'     => $row['pemohon_wa'],
        'unit_jenjang'   => $row['unit_jenjang'],
        'judul'          => $row['judul'],
        'payload'        => $pub_pl,
        'status'         => $row['status'],
        'status_label'   => $badge['label'],
        'status_bg'      => $badge['bg'],
        'status_fg'      => $badge['fg'],
        'catatan_admin'  => (string) ($row['catatan_admin'] ?? ''),
        'published_ref'  => (string) ($row['published_ref'] ?? ''),
        'published_url'  => (string) ($row['published_url'] ?? ''),
        'revision_count' => (int) $row['revision_count'],
        'updated_at'     => $row['updated_at'],
    ]);
}
}
add_action('wp_ajax_ppb_pm_track', 'ppb_ajax_pm_track');
add_action('wp_ajax_nopriv_ppb_pm_track', 'ppb_ajax_pm_track');

if (!function_exists('ppb_ajax_pm_revise')) {
function ppb_ajax_pm_revise() {
    check_ajax_referer('ppb_pm_nonce', 'nonce');
    if (function_exists('ppb_check_public_rate_limit') && !ppb_check_public_rate_limit('pm_revise', 15, 300)) {
        wp_send_json_error(['message' => 'Terlalu banyak percobaan revisi. Tunggu sebentar.'], 429);
    }
    ppb_pm_maybe_install_table();
    global $wpdb;
    $table = ppb_pm_table_name();

    $code  = isset($_POST['tracking_code']) ? strtoupper(trim(sanitize_text_field(wp_unslash($_POST['tracking_code'])))) : '';
    $nim   = isset($_POST['pemohon_nim']) ? sanitize_text_field(wp_unslash($_POST['pemohon_nim'])) : '';
    $nama  = isset($_POST['pemohon_nama']) ? sanitize_text_field(wp_unslash($_POST['pemohon_nama'])) : '';
    $email = isset($_POST['pemohon_email']) ? sanitize_email(wp_unslash($_POST['pemohon_email'])) : '';
    $wa    = isset($_POST['pemohon_wa']) ? sanitize_text_field(wp_unslash($_POST['pemohon_wa'])) : '';
    $raw_p = isset($_POST['payload']) && is_array($_POST['payload']) ? $_POST['payload'] : [];

    $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE tracking_code = %s LIMIT 1", $code), ARRAY_A);
    if (!$row) {
        wp_send_json_error(['message' => 'Kode Tracking tidak ditemukan.']);
    }
    if ($row['status'] !== 'revision') {
        wp_send_json_error(['message' => 'Pengajuan ini tidak sedang dalam status Perlu Revisi.']);
    }
    $old_pl = json_decode((string) ($row['payload_json'] ?? '{}'), true) ?: [];
    $peran  = (($old_pl['_meta_peran'] ?? 'mahasiswa') === 'dosen') ? 'dosen' : 'mahasiswa';

    if ($nim === '' || strtoupper(preg_replace('/\s+/', '', $nim)) !== strtoupper(preg_replace('/\s+/', '', $row['pemohon_nim']))) {
        wp_send_json_error(['message' => ($peran === 'dosen' ? 'NIP' : 'NIM') . ' wajib diisi dan harus cocok dengan pengajuan asal.']);
    }
    if ($peran === 'dosen') {
        if (!function_exists('ppb_surat_lookup_dosen_by_nip')) {
            wp_send_json_error(['message' => 'Layanan verifikasi NIP Dosen belum tersedia. Hubungi Admin.']);
        }
        $chk = ppb_surat_lookup_dosen_by_nip($nim);
        if (empty($chk['found'])) {
            wp_send_json_error(['message' => 'NIP tidak ditemukan pada direktori Dosen BK FIP UNM.']);
        }
        $nama_sys   = (string) ($chk['name'] ?? '');
        $status_mhs = 'dosen';
    } else {
        if (!function_exists('ppb_surat_lookup_mahasiswa_by_nim')) {
            wp_send_json_error(['message' => 'Layanan verifikasi Master Data Mahasiswa belum tersedia. Hubungi Admin.']);
        }
        $chk = ppb_surat_lookup_mahasiswa_by_nim($nim);
        if (empty($chk['found'])) {
            wp_send_json_error(['message' => 'NIM tidak terdaftar pada Master Data Mahasiswa Jurusan PPB/BK.']);
        }
        $nama_sys   = (string) ($chk['nama'] ?? '');
        $status_mhs = (string) ($chk['status'] ?? 'aktif');
    }

    $clean = ppb_pm_sanitize_payload($row['module_type'], $raw_p);
    if (is_wp_error($clean)) {
        wp_send_json_error(['message' => $clean->get_error_message()]);
    }

    if ($row['module_type'] === 'berita') {
        $media = ppb_pm_process_berita_media_from_request($old_pl);
        if (is_wp_error($media)) {
            wp_send_json_error(['message' => $media->get_error_message()]);
        }
        $clean['cover_image']   = $media['cover_image'];
        $clean['inline_images'] = $media['inline_images'];
    }

    $new_nama = $nama !== '' ? $nama : $row['pemohon_nama'];
    $norm_cmp = function ($s) {
        return strtolower(trim(preg_replace('/\s+/', ' ', (string) $s)));
    };
    $clean['_meta_peran']       = $peran;
    $clean['_meta_nama_sistem'] = $nama_sys;
    $clean['_meta_nama_match']  = ($nama_sys !== '' && $norm_cmp($new_nama) === $norm_cmp($nama_sys)) ? '1' : '0';
    $clean['_meta_status_mhs']  = $status_mhs;
    $judul    = ppb_pm_extract_title($row['module_type'], $new_nama, $clean);

    $wpdb->update($table, [
        'pemohon_nama'   => $new_nama,
        'pemohon_email'  => $email !== '' ? $email : $row['pemohon_email'],
        'pemohon_wa'     => $wa !== '' ? $wa : $row['pemohon_wa'],
        'judul'          => $judul,
        'payload_json'   => wp_json_encode($clean),
        'status'         => 'pending',
        'revision_count' => (int) $row['revision_count'] + 1,
        'updated_at'     => current_time('mysql'),
    ], ['id' => (int) $row['id']]);

    wp_send_json_success([
        'tracking_code' => $code,
        'status'        => 'pending',
        'message'       => 'Hasil revisi berhasil dikirim kembali untuk ditinjau Admin!',
    ]);
}
}
add_action('wp_ajax_ppb_pm_revise', 'ppb_ajax_pm_revise');
add_action('wp_ajax_nopriv_ppb_pm_revise', 'ppb_ajax_pm_revise');

/* ========================================================================== */
/* 4. SHORTCODE & UI FRONTEND                                                 */
/* ========================================================================== */

if (!function_exists('ppb_pm_render_styles_once')) {
function ppb_pm_render_styles_once() {
    static $printed = false;
    if ($printed) {
        return;
    }
    $printed = true;
    ?>
    <style id="ppb-pm-unified-styles">
        .ppb-pm-shell {
            width: 100%;
            max-width: var(--max-w, 1160px);
            margin: 28px auto 0;
            font-family: var(--font-sans, 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif);
            box-sizing: border-box;
        }
        .ppb-pm-shell *,
        .ppb-pm-shell *::before,
        .ppb-pm-shell *::after {
            box-sizing: border-box;
        }
        .ppb-pm-hero {
            padding: clamp(22px, 3vw, 28px);
            border-radius: var(--r-lg, 14px);
            background: radial-gradient(circle at 90% 18%, rgba(245, 184, 46, 0.16), transparent 50%),
                linear-gradient(145deg, var(--forest, #0D3B22) 0%, var(--forest-deep, #072314) 100%);
            border: 1px solid rgba(245, 184, 46, 0.34);
            color: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
            box-shadow: var(--shadow-sm, 0 4px 16px -4px rgba(13, 59, 34, 0.08));
            transition: border-radius 0.2s ease;
        }
        .ppb-pm-shell.is-open .ppb-pm-hero {
            border-radius: var(--r-lg, 14px) var(--r-lg, 14px) 0 0;
        }
        .ppb-pm-hero-copy {
            flex: 1 1 360px;
            min-width: 0;
        }
        .ppb-pm-hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(245, 184, 46, 0.18);
            border: 1px solid rgba(245, 184, 46, 0.45);
            color: var(--gold, #F5B82E);
            padding: 4px 11px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 600;
            line-height: 1.25;
            margin-bottom: 10px;
        }
        .ppb-pm-hero-title {
            font-family: var(--font-display, 'Fraunces', Georgia, serif);
            font-size: clamp(18px, 2.2vw, 22px);
            font-weight: 500;
            line-height: 1.3;
            color: #FFFFFF;
            margin: 0 0 6px 0;
        }
        .ppb-pm-hero-desc {
            font-size: 13.5px;
            line-height: 1.6;
            color: rgba(255, 255, 255, 0.84);
            margin: 0;
            max-width: 62ch;
        }
        .ppb-pm-hero-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            flex-shrink: 0;
        }
        .ppb-pm-btn-gold {
            background: var(--gold, #F5B82E);
            color: var(--forest-deep, #072314);
            border: 1px solid var(--gold, #F5B82E);
            font-family: inherit;
            font-weight: 700;
            font-size: 13.5px;
            padding: 11px 20px;
            min-height: 42px;
            border-radius: var(--r-md, 10px);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            white-space: nowrap;
            text-decoration: none;
            box-shadow: 0 8px 22px rgba(0, 0, 0, 0.24);
            transition: all 0.18s ease;
        }
        .ppb-pm-btn-gold:hover {
            background: var(--gold-hover, #FCD34D);
            border-color: var(--gold-hover, #FCD34D);
            color: var(--forest-deep, #072314);
            transform: translateY(-1px);
        }
        .ppb-pm-btn-glass {
            background: rgba(255, 255, 255, 0.12);
            color: #FFFFFF;
            border: 1px solid rgba(255, 255, 255, 0.32);
            font-family: inherit;
            font-weight: 600;
            font-size: 13px;
            padding: 11px 16px;
            min-height: 42px;
            border-radius: var(--r-md, 10px);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            white-space: nowrap;
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            transition: all 0.18s ease;
        }
        .ppb-pm-btn-glass:hover,
        .ppb-pm-btn-glass.is-active {
            background: rgba(255, 255, 255, 0.22);
            border-color: var(--gold, #F5B82E);
            color: var(--gold, #F5B82E);
        }
        .ppb-pm-panel {
            background: #FFFFFF;
            border: 1.5px solid var(--border-sage, #D4E3D8);
            border-top: none;
            border-radius: 0 0 var(--r-lg, 14px) var(--r-lg, 14px);
            padding: clamp(20px, 3vw, 28px);
            box-shadow: 0 14px 32px -12px rgba(13, 59, 34, 0.14);
        }
        .ppb-pm-panel-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding-bottom: 16px;
            margin-bottom: 20px;
            border-bottom: 1px solid #E5E7EB;
        }
        .ppb-pm-tabs {
            display: inline-flex;
            flex-wrap: wrap;
            gap: 6px;
            background: #FAF8F5;
            padding: 4px;
            border-radius: 11px;
            border: 1px solid var(--border-sage, #D4E3D8);
        }
        .ppb-pm-tab {
            padding: 8px 14px;
            border-radius: 8px;
            border: none;
            background: transparent;
            color: #374151;
            font-family: inherit;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .ppb-pm-tab.is-active {
            background: var(--forest, #0D3B22);
            color: var(--gold, #F5B82E);
        }
        .ppb-pm-close-btn {
            background: #F3F4F6;
            color: #374151;
            border: 1px solid #D1D5DB;
            border-radius: 9px;
            padding: 7px 12px;
            font-family: inherit;
            font-size: 12.5px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.15s ease;
        }
        .ppb-pm-close-btn:hover {
            background: #E5E7EB;
        }
        .ppb-pm-label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: var(--forest, #0D3B22);
            margin-bottom: 5px;
        }
        .ppb-pm-input {
            width: 100%;
            padding: 10px 12px;
            border: 1.5px solid #D1D5DB;
            border-radius: 10px;
            font-family: inherit;
            font-size: 13.5px;
            color: #111827;
            background: #FFFFFF;
            box-sizing: border-box;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .ppb-pm-input:focus {
            outline: none;
            border-color: var(--forest, #0D3B22);
            box-shadow: 0 0 0 3px rgba(13, 59, 34, 0.12);
        }
        .ppb-pm-mod-pill {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 10px 12px;
            border: 1.5px solid #D1D5DB;
            background: #FFFFFF;
            border-radius: 10px;
            cursor: pointer;
            font-size: 12.5px;
            font-weight: 700;
            color: var(--forest, #0D3B22);
            transition: all 0.15s ease;
        }
        .ppb-pm-mod-pill.is-checked {
            border-color: var(--forest, #0D3B22);
            background: #F0F6F2;
        }
        .ppb-pm-submit-btn {
            background: var(--forest, #0D3B22);
            color: var(--gold, #F5B82E);
            border: 1px solid var(--forest, #0D3B22);
            padding: 11px 22px;
            min-height: 42px;
            border-radius: 10px;
            font-family: inherit;
            font-size: 13.5px;
            font-weight: 800;
            cursor: pointer;
            transition: background 0.15s ease, transform 0.15s ease;
        }
        .ppb-pm-submit-btn:hover {
            background: var(--forest-mid, #185333);
            transform: translateY(-1px);
        }
        .ppb-pm-secondary-btn {
            background: #FFFFFF;
            color: #1F2937;
            border: 1.5px solid #D1D5DB;
            padding: 10px 16px;
            min-height: 42px;
            border-radius: 10px;
            font-family: inherit;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: background 0.15s ease, border-color 0.15s ease;
        }
        .ppb-pm-secondary-btn:hover {
            background: #F9FAFB;
            border-color: #9CA3AF;
            color: #111827;
        }
        .ppb-pm-btn-gold:focus-visible,
        .ppb-pm-btn-glass:focus-visible,
        .ppb-pm-tab:focus-visible,
        .ppb-pm-close-btn:focus-visible,
        .ppb-pm-submit-btn:focus-visible,
        .ppb-pm-secondary-btn:focus-visible {
            outline: 2px solid var(--gold, #F5B82E);
            outline-offset: 2px;
        }
        @media (max-width: 640px) {
            .ppb-pm-hero-actions {
                width: 100%;
            }
            .ppb-pm-hero-actions .ppb-pm-btn-gold,
            .ppb-pm-hero-actions .ppb-pm-btn-glass {
                flex: 1 1 auto;
                white-space: normal;
                text-align: center;
            }
            .ppb-pm-tabs {
                width: 100%;
            }
            .ppb-pm-tab {
                flex: 1 1 auto;
                text-align: center;
            }
        }
        /* --- Editor Berita Mandiri (Foto Sampul, Toolbar, Foto Isi, Pratinjau) --- */
        .ppb-pm-ed-box {
            border: 1px solid #D4E3D8;
            border-radius: 12px;
            background: #FAF8F5;
            padding: 14px;
            margin-bottom: 12px;
        }
        .ppb-pm-ed-box-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 8px;
        }
        .ppb-pm-ed-box-title {
            font-size: 13px;
            font-weight: 700;
            color: #0D3B22;
        }
        .ppb-pm-ed-hint {
            font-size: 11.5px;
            color: #6B7280;
            line-height: 1.45;
            margin: 4px 0 0;
        }
        .ppb-pm-ed-grid {
            display: grid;
            grid-template-columns: 140px 1fr;
            gap: 12px;
            align-items: start;
        }
        @media (max-width: 560px) {
            .ppb-pm-ed-grid { grid-template-columns: 1fr; }
        }
        .ppb-pm-ed-thumb {
            width: 100%;
            aspect-ratio: 16 / 10;
            border-radius: 8px;
            border: 1px dashed #B7C9BC;
            background: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #9CA3AF;
            font-size: 11.5px;
            overflow: hidden;
            text-align: center;
            padding: 4px;
        }
        .ppb-pm-ed-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            border-radius: 6px;
        }
        .ppb-pm-ed-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            flex-wrap: wrap;
            padding: 6px 8px;
            background: #FFFFFF;
            border: 1px solid #D4E3D8;
            border-bottom: none;
            border-radius: 10px 10px 0 0;
        }
        .ppb-pm-ed-tools {
            display: flex;
            align-items: center;
            gap: 4px;
            flex-wrap: wrap;
        }
        .ppb-pm-ed-btn {
            background: #F3F6F4;
            color: #0D3B22;
            border: 1px solid #D4E3D8;
            border-radius: 6px;
            padding: 5px 9px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            line-height: 1.2;
            font-family: inherit;
        }
        .ppb-pm-ed-btn:hover {
            background: #E8F0EA;
            border-color: #0D3B22;
        }
        .ppb-pm-ed-btn.is-primary {
            background: #0D3B22;
            color: #F5B82E;
            border-color: #0D3B22;
        }
        .ppb-pm-ed-btn.is-danger {
            background: #FEF2F2;
            color: #991B1B;
            border-color: #FECACA;
        }
        .ppb-pm-ed-mode {
            display: inline-flex;
            background: #F3F6F4;
            padding: 2px;
            border-radius: 7px;
            border: 1px solid #D4E3D8;
        }
        .ppb-pm-ed-mode button {
            border: none;
            background: transparent;
            color: #4B5563;
            font-size: 11.5px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 5px;
            cursor: pointer;
            font-family: inherit;
        }
        .ppb-pm-ed-mode button.is-active {
            background: #FFFFFF;
            color: #0D3B22;
            box-shadow: 0 1px 2px rgba(0,0,0,0.08);
        }
        .ppb-pm-ed-textarea {
            border-radius: 0 0 10px 10px !important;
            border-top: 1px solid #D4E3D8 !important;
            font-family: inherit;
            line-height: 1.65;
            min-height: 210px;
        }
        .ppb-pm-ed-preview {
            border: 1px solid #D4E3D8;
            border-top: 1px solid #D4E3D8;
            border-radius: 0 0 10px 10px;
            background: #FFFFFF;
            padding: 18px;
            min-height: 210px;
            font-size: 14.5px;
            line-height: 1.75;
            color: #374151;
        }
        .ppb-pm-ed-preview h2, .ppb-pm-ed-preview h3 {
            font-family: var(--font-display, 'Fraunces', Georgia, serif);
            color: #0D3B22;
            margin: 1em 0 0.45em;
            line-height: 1.3;
        }
        .ppb-pm-ed-preview p { margin: 0 0 1em; }
        .ppb-pm-ed-preview blockquote {
            border-left: 4px solid #F5B82E;
            background: #FAF8F5;
            padding: 10px 14px;
            margin: 14px 0;
            border-radius: 0 10px 10px 0;
            font-style: italic;
            color: #0D3B22;
        }
        .ppb-pm-ed-preview ul { margin: 0 0 1em; padding-left: 22px; }
        .ppb-pm-ed-preview figure {
            margin: 16px 0;
            background: #FAF8F5;
            border: 1px solid #E5E7EB;
            border-radius: 10px;
            overflow: hidden;
        }
        .ppb-pm-ed-preview figure img {
            width: 100%;
            max-height: 360px;
            object-fit: cover;
            display: block;
        }
        .ppb-pm-ed-preview figcaption {
            padding: 8px 12px;
            font-size: 12px;
            color: #6B7280;
            font-style: italic;
            text-align: center;
        }
        .ppb-pm-inline-card {
            background: #FFFFFF;
            border: 1px solid #D4E3D8;
            border-radius: 10px;
            padding: 10px;
            margin-top: 8px;
        }
    </style>
    <?php
}
}

if (!function_exists('ppb_render_pengajuan_mandiri_shortcode')) {
function ppb_render_pengajuan_mandiri_shortcode($atts = []) {
    $atts = shortcode_atts([
        'modul'       => '',
        'collapsible' => '0',
        'sipadu_url'  => '',
    ], $atts, 'ppb_pengajuan_mandiri');

    $mods        = ppb_pm_modules();
    $locked      = isset($mods[$atts['modul']]) ? $atts['modul'] : '';
    $collapsible = ($atts['collapsible'] === '1');
    $sipadu_url  = !empty($atts['sipadu_url']) ? esc_url($atts['sipadu_url']) : '';
    $nonce       = wp_create_nonce('ppb_pm_nonce');
    $ajax        = admin_url('admin-ajax.php');
    $uid         = function_exists('wp_unique_id') ? wp_unique_id('pm_') : ('pm_' . wp_rand(1000, 99999));
    $prefill_code = isset($_GET['kode']) ? strtoupper(sanitize_text_field(wp_unslash($_GET['kode']))) : '';

    $matches_prefill = ($prefill_code !== '' && ($locked === '' || strpos($prefill_code, $mods[$locked]['prefix'] . '-') === 0));
    $start_open      = !$collapsible || $matches_prefill;
    $initial_tab     = $matches_prefill ? 'track' : 'form';

    if ($locked) {
        $badge_text = $mods[$locked]['badge'] ?? 'Pengajuan Mandiri · Tanpa Login';
        $hero_title = $mods[$locked]['hero_title'] ?? ($mods[$locked]['icon'] . ' ' . $mods[$locked]['label']);
        $hero_desc  = $mods[$locked]['hero_desc'] ?? ($mods[$locked]['desc'] . ' Dapat kode tracking untuk cek status & revisi.');
        $cta_label  = $mods[$locked]['cta_label'] ?? ($mods[$locked]['label'] . ' →');
    } else {
        $badge_text = 'Portal Pengajuan Mandiri · Tanpa Login';
        $hero_title = 'Ajukan Jadwal, Berita, Prestasi, Karya, E-Library, atau Lab BK';
        $hero_desc  = 'Dosen, peneliti, dan mahasiswa BK FIP UNM dapat mengirim pengajuan secara mandiri tanpa login. Setiap pengajuan mendapat kode tracking untuk memantau status dan mengirim revisi.';
        $cta_label  = 'Ajukan Pengajuan →';
    }

    $unit_opts = function_exists('ppb_get_unit_options') ? ppb_get_unit_options(true) : [
        's1' => 'S1 Bimbingan dan Konseling',
        's2' => 'S2 Bimbingan dan Konseling',
        's3' => 'S3 Bimbingan dan Konseling',
    ];

    ob_start();
    ppb_pm_render_styles_once();
    ?>
    <aside id="<?php echo esc_attr($uid); ?>" class="ppb-pm-shell<?php echo $start_open ? ' is-open' : ''; ?>" data-collapsible="<?php echo $collapsible ? '1' : '0'; ?>" aria-label="<?php echo esc_attr($hero_title); ?>">
        <div class="ppb-pm-hero">
            <div class="ppb-pm-hero-copy">
                <span class="ppb-pm-hero-badge"><?php echo esc_html($badge_text); ?></span>
                <h3 class="ppb-pm-hero-title"><?php echo esc_html($hero_title); ?></h3>
                <p class="ppb-pm-hero-desc"><?php echo esc_html($hero_desc); ?></p>
            </div>
            <div class="ppb-pm-hero-actions">
                <button type="button" class="ppb-pm-btn-gold ppb-pm-hero-btn" data-open-tab="form" aria-expanded="<?php echo ($start_open && $initial_tab === 'form') ? 'true' : 'false'; ?>"><?php echo esc_html($cta_label); ?></button>
                <button type="button" class="ppb-pm-btn-glass ppb-pm-hero-btn<?php echo ($start_open && $initial_tab === 'track') ? ' is-active' : ''; ?>" data-open-tab="track" aria-expanded="<?php echo ($start_open && $initial_tab === 'track') ? 'true' : 'false'; ?>">Cek Status / Revisi</button>
            </div>
        </div>

        <div class="ppb-pm-panel"<?php echo $start_open ? '' : ' style="display:none;"'; ?>>
            <div class="ppb-pm-panel-bar">
                <div class="ppb-pm-tabs" role="tablist" aria-label="Mode Pengajuan Mandiri">
                    <button type="button" class="ppb-pm-tab<?php echo $initial_tab === 'form' ? ' is-active' : ''; ?>" data-tab="form" role="tab" aria-selected="<?php echo $initial_tab === 'form' ? 'true' : 'false'; ?>">📝 Formulir Pengajuan</button>
                    <button type="button" class="ppb-pm-tab<?php echo $initial_tab === 'track' ? ' is-active' : ''; ?>" data-tab="track" role="tab" aria-selected="<?php echo $initial_tab === 'track' ? 'true' : 'false'; ?>">🔍 Cek Status / Revisi</button>
                </div>
                <?php if ($collapsible) : ?>
                    <button type="button" class="ppb-pm-close-btn" aria-label="Tutup Panel Pengajuan">Tutup ✕</button>
                <?php endif; ?>
            </div>

            <!-- TAB FORM -->
            <div class="ppb-pm-panel-form"<?php echo $initial_tab === 'form' ? '' : ' style="display:none;"'; ?>>
                <form class="ppb-pm-form" autocomplete="off" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="ppb_pm_submit">
                    <input type="hidden" name="nonce" value="<?php echo esc_attr($nonce); ?>">
                    <input type="hidden" name="tracking_code" value="">

                    <?php if (!$locked) : ?>
                        <div style="margin-bottom:16px;">
                            <label class="ppb-pm-label" style="margin-bottom:8px;">Pilih Jenis Pengajuan *</label>
                            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:8px;">
                                <?php $first = true; foreach ($mods as $mkey => $mmeta) : ?>
                                    <label class="ppb-pm-mod-pill<?php echo $first ? ' is-checked' : ''; ?>">
                                        <input type="radio" name="module_type" value="<?php echo esc_attr($mkey); ?>" <?php checked($first); ?> style="margin:0;">
                                        <span><?php echo esc_html($mmeta['icon'] . ' ' . $mmeta['short']); ?></span>
                                    </label>
                                <?php $first = false; endforeach; ?>
                            </div>
                        </div>
                    <?php else : ?>
                        <input type="hidden" name="module_type" value="<?php echo esc_attr($locked); ?>">
                    <?php endif; ?>

                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:12px;margin-bottom:14px;">
                        <div>
                            <label class="ppb-pm-label">Peran Pengusul *</label>
                            <select name="pemohon_peran" class="ppb-pm-input ppb-pm-peran-sel">
                                <option value="mahasiswa">🎓 Mahasiswa (NIM)</option>
                                <option value="dosen">👨‍🏫 Dosen (NIP)</option>
                            </select>
                        </div>
                        <div>
                            <label class="ppb-pm-label ppb-pm-id-label">NIM (Terdaftar di Database) *</label>
                            <input type="text" name="pemohon_nim" class="ppb-pm-input ppb-pm-id-input" required placeholder="cth. 220404501001">
                            <span class="ppb-pm-id-hint" style="display:block;font-size:11px;color:#6B7280;margin-top:3px;">Wajib NIM yang terdaftar di Master Data Mahasiswa.</span>
                        </div>
                        <div>
                            <label class="ppb-pm-label">Nama Lengkap *</label>
                            <input type="text" name="pemohon_nama" class="ppb-pm-input" required placeholder="Sesuai KRS / Siakad">
                        </div>
                        <div>
                            <label class="ppb-pm-label">No. WhatsApp</label>
                            <input type="text" name="pemohon_wa" class="ppb-pm-input" placeholder="08xxxxxxxxxx">
                        </div>
                        <div>
                            <label class="ppb-pm-label">Email</label>
                            <input type="email" name="pemohon_email" class="ppb-pm-input" placeholder="nama@student.unm.ac.id">
                        </div>
                        <div>
                            <label class="ppb-pm-label">Jenjang / Prodi</label>
                            <select name="unit_jenjang" class="ppb-pm-input">
                                <?php foreach ($unit_opts as $uk => $ul) : ?>
                                    <option value="<?php echo esc_attr($uk); ?>"><?php echo esc_html($ul); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="ppb-pm-dyn-fields" style="border-top:1px dashed #D4E3D8;padding-top:14px;margin-top:8px;"></div>

                    <div class="ppb-pm-rev-banner" style="display:none;background:#FFEDD5;border:1px solid #FB923C;color:#9A3412;padding:12px 14px;border-radius:10px;margin:12px 0;font-size:13px;"></div>
                    <div class="ppb-pm-msg" style="display:none;padding:12px 14px;border-radius:10px;margin:12px 0;font-size:13px;"></div>

                    <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-top:16px;">
                        <button type="submit" class="ppb-pm-submit-btn">Kirim Pengajuan →</button>
                        <button type="button" class="ppb-pm-secondary-btn ppb-pm-cancel-rev" style="display:none;">Batal Mode Revisi</button>
                        <?php if ($sipadu_url !== '') : ?>
                            <a href="<?php echo $sipadu_url; ?>" target="_blank" rel="noopener noreferrer" class="ppb-pm-secondary-btn">Ajukan via SIPADU ↗</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- TAB TRACKING & REVISI -->
            <div class="ppb-pm-panel-track"<?php echo $initial_tab === 'track' ? '' : ' style="display:none;"'; ?>>
                <form class="ppb-pm-track-form" style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:16px;">
                    <input type="text" class="ppb-pm-input ppb-pm-track-input" value="<?php echo $matches_prefill ? esc_attr($prefill_code) : ''; ?>" placeholder="Masukkan Kode Tracking (cth. <?php echo esc_attr($locked ? $mods[$locked]['prefix'] : 'ELB'); ?>-2026-XXXXXX)" style="flex:1;min-width:220px;text-transform:uppercase;">
                    <button type="submit" class="ppb-pm-submit-btn">Cek Status</button>
                </form>
                <div class="ppb-pm-track-result"></div>
            </div>
        </div>
    </aside>

    <script>
    (function(){
        var root = document.getElementById(<?php echo wp_json_encode($uid); ?>);
        if (!root) return;
        var MODS = <?php echo wp_json_encode($mods); ?>;
        var AJAX = <?php echo wp_json_encode($ajax); ?>;
        var NONCE = <?php echo wp_json_encode($nonce); ?>;
        var LOCKED = <?php echo wp_json_encode($locked); ?>;
        var COLLAPSIBLE = root.getAttribute('data-collapsible') === '1';

        var panel = root.querySelector('.ppb-pm-panel');
        var heroBtns = root.querySelectorAll('.ppb-pm-hero-btn');
        var closeBtn = root.querySelector('.ppb-pm-close-btn');
        var tabBtns = root.querySelectorAll('.ppb-pm-tab');
        var panelForm = root.querySelector('.ppb-pm-panel-form');
        var panelTrack = root.querySelector('.ppb-pm-panel-track');
        var form = root.querySelector('.ppb-pm-form');
        var dynBox = root.querySelector('.ppb-pm-dyn-fields');
        var msgBox = root.querySelector('.ppb-pm-msg');
        var revBanner = root.querySelector('.ppb-pm-rev-banner');
        var submitBtn = root.querySelector('.ppb-pm-submit-btn');
        var cancelRevBtn = root.querySelector('.ppb-pm-cancel-rev');
        var trackForm = root.querySelector('.ppb-pm-track-form');
        var trackInput = root.querySelector('.ppb-pm-track-input');
        var trackRes = root.querySelector('.ppb-pm-track-result');

        var currentTab = <?php echo wp_json_encode($initial_tab); ?>;
        var isOpen = <?php echo $start_open ? 'true' : 'false'; ?>;

        function esc(s){ return String(s==null?'':s).replace(/[&<>"']/g, function(c){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }

        function syncHeroButtons(){
            heroBtns.forEach(function(btn){
                var target = btn.getAttribute('data-open-tab');
                var active = isOpen && currentTab === target;
                btn.setAttribute('aria-expanded', active ? 'true' : 'false');
                if (btn.classList.contains('ppb-pm-btn-glass')) {
                    btn.classList.toggle('is-active', active);
                }
            });
        }

        function setOpen(open){
            if (!COLLAPSIBLE) {
                isOpen = true;
                root.classList.add('is-open');
                if (panel) panel.style.display = 'block';
                syncHeroButtons();
                return;
            }
            isOpen = !!open;
            root.classList.toggle('is-open', isOpen);
            if (panel) panel.style.display = isOpen ? 'block' : 'none';
            syncHeroButtons();
        }

        function setTab(t){
            currentTab = t;
            tabBtns.forEach(function(b){
                var act = b.getAttribute('data-tab') === t;
                b.classList.toggle('is-active', act);
                b.setAttribute('aria-selected', act ? 'true' : 'false');
            });
            panelForm.style.display = t === 'form' ? 'block' : 'none';
            panelTrack.style.display = t === 'track' ? 'block' : 'none';
            syncHeroButtons();
        }

        function curMod(){
            if (LOCKED) return LOCKED;
            var r = form.querySelector('input[name="module_type"]:checked');
            return r ? r.value : 'jadwal';
        }

        function syncModPillUI(){
            root.querySelectorAll('.ppb-pm-mod-pill').forEach(function(p){
                var inp = p.querySelector('input');
                p.classList.toggle('is-checked', !!(inp && inp.checked));
            });
        }

        function syncElibFields(){
            var sel = dynBox.querySelector('select[name="payload[category_slug]"]');
            if (!sel) return;
            var val = sel.value || 'modul';
            if (val === 'instrumen') { val = 'asesmen'; }
            else if (val === 'pedoman') { val = 'buku'; }

            var grpVid  = dynBox.querySelector('[data-pm-field="video_url"]');
            var grpDur  = dynBox.querySelector('[data-pm-field="video_duration"]');
            var grpArt  = dynBox.querySelector('[data-pm-field="article_draft"]');
            var grpFile = dynBox.querySelector('[data-pm-field="file_url"]');

            var inpVid  = grpVid  ? grpVid.querySelector('input') : null;
            var inpFile = grpFile ? grpFile.querySelector('input') : null;
            var lblFile = grpFile ? grpFile.querySelector('label') : null;

            if (grpVid) grpVid.style.display = (val === 'video') ? '' : 'none';
            if (grpDur) grpDur.style.display = (val === 'video') ? '' : 'none';
            if (grpArt) grpArt.style.display = (val === 'artikel') ? '' : 'none';

            if (inpVid) inpVid.required = (val === 'video');
            if (inpFile) inpFile.required = (val !== 'video' && val !== 'artikel');
            if (lblFile) {
                if (val === 'video') {
                    lblFile.textContent = 'Tautan Materi Pendukung / Slide PDF (Opsional)';
                } else if (val === 'artikel') {
                    lblFile.textContent = 'Tautan Naskah PDF / Jurnal OJS (Opsional jika Draf Diisi)';
                } else if (val === 'media') {
                    lblFile.textContent = 'Tautan Slide / Infografis / Audio / Referensi *';
                } else {
                    lblFile.textContent = 'Tautan Berkas PDF / Dokumen (Drive / OSF / Repositori) *';
                }
            }
        }

        function renderFields(modKey, vals){
            vals = vals || {};
            var m = MODS[modKey];
            if (!m) return;
            if (modKey === 'elibrary' && vals.category_slug) {
                if (vals.category_slug === 'instrumen') vals.category_slug = 'asesmen';
                else if (vals.category_slug === 'pedoman') vals.category_slug = 'buku';
            }
            var html = '<p style="font-size:12.5px;color:#4B5563;margin:0 0 12px;">' + esc(m.desc) + '</p>';
            html += '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:12px;">';
            m.fields.forEach(function(f){
                var req = f.required ? ' required' : '';
                var star = f.required ? ' *' : '';
                var v = vals[f.key] || '';
                var full = f.type === 'textarea' ? 'grid-column:1/-1;' : '';
                html += '<div data-pm-field="' + esc(f.key) + '" style="' + full + '"><label class="ppb-pm-label">' + esc(f.label + star) + '</label>';
                if (f.type === 'select') {
                    html += '<select class="ppb-pm-input" name="payload[' + esc(f.key) + ']"' + req + '>';
                    Object.keys(f.options || {}).forEach(function(ok){
                        html += '<option value="' + esc(ok) + '"' + (v === ok ? ' selected' : '') + '>' + esc(f.options[ok]) + '</option>';
                    });
                    html += '</select>';
                } else if (f.type === 'textarea') {
                    html += '<textarea class="ppb-pm-input" name="payload[' + esc(f.key) + ']" rows="' + (f.rows || 3) + '"' + req + ' placeholder="' + esc(f.placeholder || '') + '" style="resize:vertical;">' + esc(v) + '</textarea>';
                } else {
                    html += '<input class="ppb-pm-input" type="' + esc(f.type || 'text') + '" name="payload[' + esc(f.key) + ']" value="' + esc(v) + '"' + req + ' placeholder="' + esc(f.placeholder || '') + '">';
                }
                html += '</div>';
            });
            html += '</div>';
            dynBox.innerHTML = html;

            if (modKey === 'elibrary') {
                var catSel = dynBox.querySelector('select[name="payload[category_slug]"]');
                if (catSel) {
                    catSel.addEventListener('change', syncElibFields);
                }
                syncElibFields();
            }
            if (modKey === 'berita') {
                initBeritaEditor(vals);
            }
        }

        function initBeritaEditor(vals){
            var judulWrap = dynBox.querySelector('[data-pm-field="judul"]');
            var kontenWrap = dynBox.querySelector('[data-pm-field="konten"]');
            if (!kontenWrap) return;

            var coverInit = (vals && vals.cover_image && typeof vals.cover_image === 'object') ? vals.cover_image : {};
            var inlineInit = (vals && Array.isArray(vals.inline_images)) ? vals.inline_images : [];

            // 1. Foto Sampul (di depan artikel)
            var coverBox = document.createElement('div');
            coverBox.className = 'ppb-pm-ed-box';
            coverBox.style.gridColumn = '1 / -1';
            coverBox.innerHTML =
                '<div class="ppb-pm-ed-box-head">' +
                    '<span class="ppb-pm-ed-box-title">🖼️ Foto Sampul / Utama (Ditampilkan di Depan Artikel)</span>' +
                    '<button type="button" class="ppb-pm-ed-btn is-danger ppb-pm-cover-clear" style="display:none;">Hapus Foto</button>' +
                '</div>' +
                '<div class="ppb-pm-ed-grid">' +
                    '<div class="ppb-pm-ed-thumb ppb-pm-cover-thumb">Belum ada foto</div>' +
                    '<div style="display:grid;gap:8px;">' +
                        '<div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">' +
                            '<input type="file" name="cover_image_file" class="ppb-pm-cover-file" accept="image/jpeg,image/png,image/webp" style="font-size:12px;max-width:100%;">' +
                            '<span style="font-size:11px;color:#6B7280;">JPG/PNG/WebP · Maks. 3 MB</span>' +
                        '</div>' +
                        '<input type="url" name="cover_image[url]" class="ppb-pm-input ppb-pm-cover-url" value="' + esc(coverInit.file ? '' : (coverInit.url || '')) + '" placeholder="Atau tempel URL gambar langsung (https://...)">' +
                        '<input type="text" name="cover_image[caption]" class="ppb-pm-input ppb-pm-cover-cap" value="' + esc(coverInit.caption || '') + '" placeholder="Keterangan foto sampul / kredit fotografer (opsional)">' +
                        '<input type="hidden" name="cover_image[existing_file]" class="ppb-pm-cover-existing" value="' + esc(coverInit.file || '') + '">' +
                    '</div>' +
                '</div>';

            if (judulWrap && judulWrap.parentNode) {
                judulWrap.parentNode.insertBefore(coverBox, judulWrap);
            }

            var coverFile = coverBox.querySelector('.ppb-pm-cover-file');
            var coverUrl = coverBox.querySelector('.ppb-pm-cover-url');
            var coverCap = coverBox.querySelector('.ppb-pm-cover-cap');
            var coverExisting = coverBox.querySelector('.ppb-pm-cover-existing');
            var coverThumb = coverBox.querySelector('.ppb-pm-cover-thumb');
            var coverClear = coverBox.querySelector('.ppb-pm-cover-clear');
            var coverPreviewSrc = coverInit.url || '';

            function updateCoverPreview(){
                if (coverPreviewSrc) {
                    coverThumb.innerHTML = '<img src="' + esc(coverPreviewSrc) + '" alt="Foto Sampul">';
                    coverClear.style.display = 'inline-block';
                } else {
                    coverThumb.textContent = 'Belum ada foto';
                    coverClear.style.display = 'none';
                }
            }
            updateCoverPreview();

            coverFile.addEventListener('change', function(){
                if (coverFile.files && coverFile.files[0]) {
                    coverPreviewSrc = URL.createObjectURL(coverFile.files[0]);
                    coverUrl.value = '';
                    coverExisting.value = '';
                    updateCoverPreview();
                }
            });
            coverUrl.addEventListener('input', function(){
                var u = coverUrl.value.trim();
                if (u) {
                    coverFile.value = '';
                    coverExisting.value = '';
                    coverPreviewSrc = /^https?:\/\//i.test(u) ? u : '';
                } else if (!coverFile.files || !coverFile.files[0]) {
                    coverPreviewSrc = coverExisting.value ? (coverInit.url || '') : '';
                }
                updateCoverPreview();
            });
            coverClear.addEventListener('click', function(){
                coverFile.value = '';
                coverUrl.value = '';
                coverCap.value = '';
                coverExisting.value = '';
                coverPreviewSrc = '';
                updateCoverPreview();
            });

            // 2. Toolbar Format + Tab Tulis/Pratinjau pada Isi Berita
            var ta = kontenWrap.querySelector('textarea[name="payload[konten]"]');
            if (!ta) return;
            ta.classList.add('ppb-pm-ed-textarea');

            var toolbar = document.createElement('div');
            toolbar.className = 'ppb-pm-ed-toolbar';
            toolbar.innerHTML =
                '<div class="ppb-pm-ed-tools">' +
                    '<button type="button" class="ppb-pm-ed-btn" data-fmt="bold" title="Tebal"><strong>B</strong></button>' +
                    '<button type="button" class="ppb-pm-ed-btn" data-fmt="italic" title="Miring"><em>I</em></button>' +
                    '<button type="button" class="ppb-pm-ed-btn" data-fmt="h2" title="Subjudul">H2</button>' +
                    '<button type="button" class="ppb-pm-ed-btn" data-fmt="quote" title="Kutipan">&ldquo;&rdquo; Kutipan</button>' +
                    '<button type="button" class="ppb-pm-ed-btn" data-fmt="list" title="Daftar Poin">&bull; Daftar</button>' +
                    '<button type="button" class="ppb-pm-ed-btn is-primary" data-fmt="add_photo" title="Tambah Foto Isi">+ Sisip Foto</button>' +
                '</div>' +
                '<div class="ppb-pm-ed-mode" role="tablist">' +
                    '<button type="button" class="is-active" data-ed-mode="write">✏️ Tulis</button>' +
                    '<button type="button" data-ed-mode="preview">👁️ Pratinjau</button>' +
                '</div>';

            var previewDiv = document.createElement('div');
            previewDiv.className = 'ppb-pm-ed-preview';
            previewDiv.style.display = 'none';

            ta.parentNode.insertBefore(toolbar, ta);
            ta.parentNode.insertBefore(previewDiv, ta.nextSibling);

            // 3. Panel Foto Isi ([foto1], [foto2], ...)
            var inlineBox = document.createElement('div');
            inlineBox.className = 'ppb-pm-ed-box';
            inlineBox.style.gridColumn = '1 / -1';
            inlineBox.style.marginTop = '12px';
            inlineBox.style.marginBottom = '0';
            inlineBox.innerHTML =
                '<div class="ppb-pm-ed-box-head">' +
                    '<div>' +
                        '<span class="ppb-pm-ed-box-title">📸 Foto di Tengah Artikel (Maks. 5 Foto)</span>' +
                        '<p class="ppb-pm-ed-hint">Tambahkan foto, lalu klik <strong>Sisipkan [fotoN]</strong> untuk menaruhnya tepat di posisi kursor pada teks berita.</p>' +
                    '</div>' +
                    '<button type="button" class="ppb-pm-ed-btn is-primary ppb-pm-add-inline-btn">+ Tambah Foto Isi</button>' +
                '</div>' +
                '<div class="ppb-pm-inline-list"></div>';
            kontenWrap.parentNode.insertBefore(inlineBox, kontenWrap.nextSibling);

            var inlineList = inlineBox.querySelector('.ppb-pm-inline-list');
            var addInlineBtn = inlineBox.querySelector('.ppb-pm-add-inline-btn');
            var nextFotoNum = 1;
            var MAX_INLINE = 5;

            function insertAtCursor(snippet){
                ta.focus();
                var start = ta.selectionStart || 0;
                var end = ta.selectionEnd || 0;
                var val = ta.value;
                ta.value = val.slice(0, start) + snippet + val.slice(end);
                var pos = start + snippet.length;
                ta.setSelectionRange(pos, pos);
                ta.dispatchEvent(new Event('input'));
            }

            function wrapSelection(before, after, fallbackText){
                ta.focus();
                var start = ta.selectionStart || 0;
                var end = ta.selectionEnd || 0;
                var sel = ta.value.slice(start, end) || fallbackText;
                var rep = before + sel + after;
                ta.value = ta.value.slice(0, start) + rep + ta.value.slice(end);
                ta.setSelectionRange(start + before.length, start + before.length + sel.length);
            }

            function countInlineCards(){
                return inlineList.querySelectorAll('.ppb-pm-inline-card').length;
            }

            function addInlineCard(data, insertNow){
                if (countInlineCards() >= MAX_INLINE) {
                    alert('Maksimal ' + MAX_INLINE + ' foto isi per berita.');
                    return;
                }
                data = data || {};
                var idx = nextFotoNum++;
                var key = (data.key && /^foto\d+$/i.test(data.key)) ? data.key.toLowerCase() : ('foto' + idx);
                var matchNum = key.match(/(\d+)$/);
                if (matchNum && parseInt(matchNum[1], 10) >= nextFotoNum) {
                    nextFotoNum = parseInt(matchNum[1], 10) + 1;
                }
                var card = document.createElement('div');
                card.className = 'ppb-pm-inline-card';
                card.setAttribute('data-foto-key', key);
                card.innerHTML =
                    '<div class="ppb-pm-ed-box-head" style="margin-bottom:6px;">' +
                        '<code style="font-size:12px;font-weight:800;color:#0D3B22;background:#E8F0EA;padding:2px 8px;border-radius:6px;">[' + esc(key) + ']</code>' +
                        '<div style="display:flex;gap:4px;flex-wrap:wrap;">' +
                            '<button type="button" class="ppb-pm-ed-btn is-primary ppb-pm-ins-btn">Sisipkan [' + esc(key) + ']</button>' +
                            '<button type="button" class="ppb-pm-ed-btn is-danger ppb-pm-del-btn">Hapus</button>' +
                        '</div>' +
                    '</div>' +
                    '<div class="ppb-pm-ed-grid">' +
                        '<div class="ppb-pm-ed-thumb ppb-pm-in-thumb">Belum ada foto</div>' +
                        '<div style="display:grid;gap:6px;">' +
                            '<input type="file" name="inline_image_files[' + idx + ']" class="ppb-pm-in-file" accept="image/jpeg,image/png,image/webp" style="font-size:12px;max-width:100%;">' +
                            '<input type="url" name="inline_images[' + idx + '][url]" class="ppb-pm-input ppb-pm-in-url" value="' + esc(data.file ? '' : (data.url || '')) + '" placeholder="Atau URL gambar langsung (https://...)">' +
                            '<input type="text" name="inline_images[' + idx + '][caption]" class="ppb-pm-input ppb-pm-in-cap" value="' + esc(data.caption || '') + '" placeholder="Keterangan foto (caption, opsional)">' +
                            '<input type="hidden" name="inline_images[' + idx + '][key]" value="' + esc(key) + '">' +
                            '<input type="hidden" name="inline_images[' + idx + '][existing_file]" class="ppb-pm-in-existing" value="' + esc(data.file || '') + '">' +
                        '</div>' +
                    '</div>';

                inlineList.appendChild(card);
                var thumb = card.querySelector('.ppb-pm-in-thumb');
                var fInp = card.querySelector('.ppb-pm-in-file');
                var uInp = card.querySelector('.ppb-pm-in-url');
                var cInp = card.querySelector('.ppb-pm-in-cap');
                var eInp = card.querySelector('.ppb-pm-in-existing');
                card._previewSrc = data.url || '';

                function syncThumb(){
                    if (card._previewSrc) {
                        thumb.innerHTML = '<img src="' + esc(card._previewSrc) + '" alt="' + esc(key) + '">';
                    } else {
                        thumb.textContent = 'Belum ada foto';
                    }
                }
                syncThumb();

                fInp.addEventListener('change', function(){
                    if (fInp.files && fInp.files[0]) {
                        card._previewSrc = URL.createObjectURL(fInp.files[0]);
                        uInp.value = '';
                        eInp.value = '';
                        syncThumb();
                    }
                });
                uInp.addEventListener('input', function(){
                    var u = uInp.value.trim();
                    if (u) {
                        fInp.value = '';
                        eInp.value = '';
                        card._previewSrc = /^https?:\/\//i.test(u) ? u : '';
                    } else if (!fInp.files || !fInp.files[0]) {
                        card._previewSrc = eInp.value ? (data.url || '') : '';
                    }
                    syncThumb();
                });
                card.querySelector('.ppb-pm-ins-btn').addEventListener('click', function(){
                    insertAtCursor('\n\n[' + key + ']\n\n');
                });
                card.querySelector('.ppb-pm-del-btn').addEventListener('click', function(){
                    card.remove();
                    addInlineBtn.disabled = countInlineCards() >= MAX_INLINE;
                });

                addInlineBtn.disabled = countInlineCards() >= MAX_INLINE;
                if (insertNow) {
                    insertAtCursor('\n\n[' + key + ']\n\n');
                }
            }

            if (inlineInit.length > 0) {
                inlineInit.forEach(function(it){ addInlineCard(it, false); });
            }
            addInlineBtn.addEventListener('click', function(){ addInlineCard({}, false); });

            function formatInlineJS(s){
                var out = esc(s);
                out = out.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
                out = out.replace(/(^|[^*])\*([^\s*](?:.*?[^\s*])?)\*(?!\*)/g, '$1<em>$2</em>');
                return out;
            }

            function buildPreviewHTML(){
                var imgMap = {};
                inlineList.querySelectorAll('.ppb-pm-inline-card').forEach(function(c){
                    var k = (c.getAttribute('data-foto-key') || '').toLowerCase();
                    var cap = (c.querySelector('.ppb-pm-in-cap').value || '').trim();
                    if (k && c._previewSrc) {
                        imgMap[k] = { url: c._previewSrc, caption: cap };
                    }
                });
                var html = '';
                var judulEl = dynBox.querySelector('input[name="payload[judul]"]');
                var ringEl = dynBox.querySelector('textarea[name="payload[ringkasan]"]');
                if (coverPreviewSrc) {
                    html += '<figure style="margin-top:0;"><img src="' + esc(coverPreviewSrc) + '" alt="Foto Sampul">';
                    if (coverCap.value.trim()) html += '<figcaption>' + esc(coverCap.value.trim()) + '</figcaption>';
                    html += '</figure>';
                }
                if (judulEl && judulEl.value.trim()) {
                    html += '<h2 style="margin-top:0.2em;">' + esc(judulEl.value.trim()) + '</h2>';
                }
                if (ringEl && ringEl.value.trim()) {
                    html += '<p style="font-style:italic;color:#4B5563;">' + esc(ringEl.value.trim()) + '</p>';
                }

                var raw = (ta.value || '').replace(/\r\n?/g, '\n');
                var lines = raw.split('\n');
                var out = [], list = [], para = [], used = {};
                function flushList(){ if (list.length) { out.push('<ul>' + list.join('') + '</ul>'); list = []; } }
                function flushPara(){ if (para.length) { out.push('<p>' + para.join('<br>') + '</p>'); para = []; } }
                function renderFig(d){
                    return '<figure><img src="' + esc(d.url) + '" alt="' + esc(d.caption || 'Foto') + '">' + (d.caption ? '<figcaption>' + esc(d.caption) + '</figcaption>' : '') + '</figure>';
                }
                lines.forEach(function(ln){
                    var t = ln.trim();
                    if (!t) { flushList(); flushPara(); return; }
                    var mf = t.match(/^\[(foto\d+)\]$/i);
                    if (mf) {
                        flushList(); flushPara();
                        var fk = mf[1].toLowerCase();
                        if (imgMap[fk]) { out.push(renderFig(imgMap[fk])); used[fk] = true; }
                        else { out.push('<p style="color:#B45309;font-size:12px;"><em>[Penanda ' + esc(t) + ' — foto belum dipilih]</em></p>'); }
                        return;
                    }
                    var m3 = t.match(/^###\s+(.+)$/);
                    if (m3) { flushList(); flushPara(); out.push('<h3>' + formatInlineJS(m3[1]) + '</h3>'); return; }
                    var m2 = t.match(/^##\s+(.+)$/);
                    if (m2) { flushList(); flushPara(); out.push('<h2>' + formatInlineJS(m2[1]) + '</h2>'); return; }
                    var mq = t.match(/^>\s*(.+)$/);
                    if (mq) { flushList(); flushPara(); out.push('<blockquote><p>' + formatInlineJS(mq[1]) + '</p></blockquote>'); return; }
                    var ml = t.match(/^[-*]\s+(.+)$/);
                    if (ml) { flushPara(); list.push('<li>' + formatInlineJS(ml[1]) + '</li>'); return; }
                    flushList();
                    para.push(formatInlineJS(t));
                });
                flushList(); flushPara();
                Object.keys(imgMap).forEach(function(k){
                    if (!used[k]) out.push(renderFig(imgMap[k]));
                });
                if (!out.length && !html) {
                    return '<p style="color:#9CA3AF;"><em>Belum ada isi berita untuk dipratinjau.</em></p>';
                }
                return html + out.join('');
            }

            toolbar.querySelectorAll('[data-fmt]').forEach(function(btn){
                btn.addEventListener('click', function(){
                    var f = btn.getAttribute('data-fmt');
                    if (f === 'bold') wrapSelection('**', '**', 'teks tebal');
                    else if (f === 'italic') wrapSelection('*', '*', 'teks miring');
                    else if (f === 'h2') insertAtCursor('\n\n## Subjudul Bagian\n');
                    else if (f === 'quote') insertAtCursor('\n\n> Kutipan penting dari narasumber\n');
                    else if (f === 'list') insertAtCursor('\n- Poin pertama\n- Poin kedua\n');
                    else if (f === 'add_photo') addInlineCard({}, true);
                });
            });

            toolbar.querySelectorAll('[data-ed-mode]').forEach(function(btn){
                btn.addEventListener('click', function(){
                    var mode = btn.getAttribute('data-ed-mode');
                    toolbar.querySelectorAll('[data-ed-mode]').forEach(function(b){ b.classList.toggle('is-active', b === btn); });
                    if (mode === 'preview') {
                        previewDiv.innerHTML = buildPreviewHTML();
                        ta.style.display = 'none';
                        previewDiv.style.display = 'block';
                    } else {
                        previewDiv.style.display = 'none';
                        ta.style.display = '';
                    }
                });
            });
        }

        function showMsg(text, ok){
            msgBox.style.display = 'block';
            msgBox.style.background = ok ? '#DCFCE7' : '#FEE2E2';
            msgBox.style.color = ok ? '#166534' : '#991B1B';
            msgBox.style.border = ok ? '1px solid #86EFAC' : '1px solid #FCA5A5';
            msgBox.innerHTML = text;
        }

        function exitRevMode(){
            form.querySelector('input[name="action"]').value = 'ppb_pm_submit';
            form.querySelector('input[name="tracking_code"]').value = '';
            revBanner.style.display = 'none';
            cancelRevBtn.style.display = 'none';
            submitBtn.textContent = 'Kirim Pengajuan →';
        }

        heroBtns.forEach(function(btn){
            btn.addEventListener('click', function(){
                var target = btn.getAttribute('data-open-tab') || 'form';
                if (!COLLAPSIBLE) {
                    setOpen(true);
                    setTab(target);
                    if (target === 'track' && trackInput) trackInput.focus();
                    return;
                }
                if (!isOpen) {
                    setTab(target);
                    setOpen(true);
                    if (target === 'track' && trackInput) trackInput.focus();
                } else if (currentTab !== target) {
                    setTab(target);
                    if (target === 'track' && trackInput) trackInput.focus();
                } else {
                    setOpen(false);
                }
            });
        });

        if (closeBtn) {
            closeBtn.addEventListener('click', function(){ setOpen(false); });
        }

        tabBtns.forEach(function(b){
            b.addEventListener('click', function(){ setTab(b.getAttribute('data-tab')); });
        });

        root.querySelectorAll('input[name="module_type"]').forEach(function(r){
            r.addEventListener('change', function(){
                syncModPillUI();
                exitRevMode();
                renderFields(curMod());
            });
        });

        cancelRevBtn.addEventListener('click', function(){
            exitRevMode();
            form.reset();
            syncModPillUI();
            syncPeranLabels();
            renderFields(curMod());
        });

        form.addEventListener('submit', function(e){
            e.preventDefault();
            submitBtn.disabled = true;
            var oldTxt = submitBtn.textContent;
            submitBtn.textContent = 'Mengirim...';
            var fd = new FormData(form);
            fetch(AJAX, { method:'POST', body:fd })
                .then(function(r){ return r.json(); })
                .then(function(res){
                    submitBtn.disabled = false;
                    submitBtn.textContent = oldTxt;
                    if (!res.success) { showMsg(esc((res.data && res.data.message) || 'Terjadi kesalahan.'), false); return; }
                    var d = res.data;
                    showMsg('<strong>' + esc(d.message) + '</strong><br>Kode Tracking Anda: <code style="font-size:15px;font-weight:800;background:#fff;padding:2px 8px;border-radius:6px;border:1px solid #86EFAC;">' + esc(d.tracking_code) + '</code>', true);
                    trackInput.value = d.tracking_code;
                    exitRevMode();
                    form.reset();
                    syncModPillUI();
                    syncPeranLabels();
                    renderFields(curMod());
                }).catch(function(){
                    submitBtn.disabled = false; submitBtn.textContent = oldTxt;
                    showMsg('Gagal terhubung ke server.', false);
                });
        });

        function doTrack(code){
            trackRes.innerHTML = '<div style="color:#6B7280;font-size:13px;">Mencari data...</div>';
            var fd = new FormData();
            fd.append('action', 'ppb_pm_track');
            fd.append('nonce', NONCE);
            fd.append('tracking_code', code);
            fetch(AJAX, { method:'POST', body:fd })
                .then(function(r){ return r.json(); })
                .then(function(res){
                    if (!res.success) {
                        trackRes.innerHTML = '<div style="background:#FEE2E2;color:#991B1B;padding:12px;border-radius:10px;font-size:13px;">' + esc((res.data && res.data.message) || 'Tidak ditemukan.') + '</div>';
                        return;
                    }
                    var d = res.data;
                    var out = '<div style="border:1.5px solid #D4E3D8;border-radius:14px;padding:18px;background:#FAF8F5;">';
                    out += '<div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px;margin-bottom:10px;">';
                    out += '<div><div style="font-size:11.5px;color:#6B7280;font-weight:700;">' + esc(d.module_label) + '</div><strong style="font-size:16px;color:#0D3B22;">' + esc(d.judul) + '</strong></div>';
                    out += '<span style="align-self:flex-start;background:' + esc(d.status_bg) + ';color:' + esc(d.status_fg) + ';padding:4px 12px;border-radius:999px;font-size:12px;font-weight:800;">' + esc(d.status_label) + '</span></div>';
                    out += '<div style="font-size:13px;color:#374151;line-height:1.6;">Kode: <code>' + esc(d.tracking_code) + '</code> &middot; Pengusul: ' + esc(d.pemohon_nama) + ' (' + esc(d.pemohon_nim) + ')';
                    if (d.revision_count > 0) out += ' &middot; Revisi ke-' + d.revision_count;
                    out += '</div>';
                    if (d.catatan_admin) {
                        out += '<div style="margin-top:10px;padding:10px 12px;border-radius:8px;background:#FEF3C7;color:#78350F;font-size:13px;"><strong>Catatan Admin:</strong> ' + esc(d.catatan_admin) + '</div>';
                    }
                    if (d.status === 'approved' && d.published_ref) {
                        out += '<div style="margin-top:10px;font-size:13px;color:#166534;"><strong>Terbit sebagai:</strong> ' + esc(d.published_ref);
                        if (d.published_url) out += ' — <a href="' + esc(d.published_url) + '" target="_blank" rel="noopener">Lihat Hasil ↗</a>';
                        out += '</div>';
                    }
                    if (d.status === 'revision') {
                        out += '<div style="margin-top:14px;"><button type="button" class="ppb-pm-edit-rev-btn" style="background:#EA580C;color:#fff;border:none;padding:10px 18px;border-radius:9px;font-size:13px;font-weight:800;cursor:pointer;">✏️ Perbaiki &amp; Kirim Revisi</button></div>';
                    }
                    out += '</div>';
                    trackRes.innerHTML = out;
                    var editBtn = trackRes.querySelector('.ppb-pm-edit-rev-btn');
                    if (editBtn) {
                        editBtn.addEventListener('click', function(){
                            if (!LOCKED) {
                                var radio = form.querySelector('input[name="module_type"][value="' + d.module_type + '"]');
                                if (radio) radio.checked = true;
                                syncModPillUI();
                            }
                            renderFields(d.module_type, d.payload || {});
                            form.querySelector('input[name="action"]').value = 'ppb_pm_revise';
                            form.querySelector('input[name="tracking_code"]').value = d.tracking_code;
                            form.querySelector('input[name="pemohon_nama"]').value = d.pemohon_nama || '';
                            form.querySelector('input[name="pemohon_nim"]').value = d.pemohon_nim || '';
                            var peranSelRev = form.querySelector('.ppb-pm-peran-sel');
                            if (peranSelRev) {
                                peranSelRev.value = d.pemohon_peran === 'dosen' ? 'dosen' : 'mahasiswa';
                                syncPeranLabels();
                            }
                            form.querySelector('input[name="pemohon_email"]').value = d.pemohon_email || '';
                            form.querySelector('input[name="pemohon_wa"]').value = d.pemohon_wa || '';
                            form.querySelector('select[name="unit_jenjang"]').value = d.unit_jenjang || 's1';
                            revBanner.style.display = 'block';
                            revBanner.innerHTML = '<strong>Mode Revisi (' + esc(d.tracking_code) + ')</strong><br>Catatan Admin: ' + esc(d.catatan_admin || 'Silakan perbaiki data Anda.');
                            cancelRevBtn.style.display = 'inline-flex';
                            submitBtn.textContent = 'Kirim Hasil Revisi →';
                            msgBox.style.display = 'none';
                            setOpen(true);
                            setTab('form');
                        });
                    }
                });
        }

        function syncPeranLabels(){
            var sel = form.querySelector('.ppb-pm-peran-sel');
            var lbl = form.querySelector('.ppb-pm-id-label');
            var inp = form.querySelector('.ppb-pm-id-input');
            var hint = form.querySelector('.ppb-pm-id-hint');
            if (!sel || !lbl || !inp || !hint) return;
            var isDosen = sel.value === 'dosen';
            lbl.textContent = isDosen ? 'NIP (Terdaftar di Direktori Dosen) *' : 'NIM (Terdaftar di Database) *';
            inp.placeholder = isDosen ? 'cth. 198501012010121001' : 'cth. 220404501001';
            hint.textContent = isDosen ? 'Wajib NIP yang terdaftar di direktori Dosen BK FIP UNM.' : 'Wajib NIM yang terdaftar di Master Data Mahasiswa.';
        }
        var peranSel = form.querySelector('.ppb-pm-peran-sel');
        if (peranSel) {
            peranSel.addEventListener('change', syncPeranLabels);
            syncPeranLabels();
        }

        trackForm.addEventListener('submit', function(e){
            e.preventDefault();
            doTrack(trackInput.value.trim().toUpperCase());
        });

        renderFields(curMod());
        if (trackInput.value.trim() !== '') {
            setOpen(true);
            setTab('track');
            doTrack(trackInput.value.trim().toUpperCase());
        }
    })();
    </script>
    <?php
    return ob_get_clean();
}
}
add_shortcode('ppb_pengajuan_mandiri', 'ppb_render_pengajuan_mandiri_shortcode');

/* ========================================================================== */
/* 5. ADMIN MODERATION QUEUE (APPROVE / MINTA REVISI / TOLAK / HAPUS)         */
/* ========================================================================== */

if (!function_exists('ppb_pm_register_admin_menu')) {
function ppb_pm_register_admin_menu() {
    $pending = ppb_pm_get_pending_count();
    $badge   = $pending > 0 ? ' <span class="awaiting-mod count-' . (int) $pending . '"><span class="pending-count">' . (int) $pending . '</span></span>' : '';
    add_submenu_page(
        'ppb-portal-hub',
        'Pengajuan Mandiri Mahasiswa',
        '📬 Pengajuan Mandiri' . $badge,
        'edit_posts',
        'ppb-pengajuan-mandiri',
        'ppb_pm_render_admin_page'
    );
}
}
add_action('admin_menu', 'ppb_pm_register_admin_menu', 25);

if (!function_exists('ppb_pm_render_admin_page')) {
function ppb_pm_render_admin_page() {
    if (!current_user_can('edit_posts')) {
        wp_die('Anda tidak memiliki izin mengakses halaman ini.');
    }
    ppb_pm_maybe_install_table();
    global $wpdb;
    $table  = ppb_pm_table_name();
    $mods   = ppb_pm_modules();
    $notice = '';
    $ntype  = 'success';

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ppb_pm_admin_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['ppb_pm_admin_nonce'])), 'ppb_pm_admin_action')) {
        $act     = isset($_POST['pm_action']) ? sanitize_key(wp_unslash($_POST['pm_action'])) : '';
        $id      = isset($_POST['pm_id']) ? (int) $_POST['pm_id'] : 0;
        $catatan = isset($_POST['catatan_admin']) ? sanitize_textarea_field(wp_unslash($_POST['catatan_admin'])) : '';
        $row     = $id > 0 ? $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id), ARRAY_A) : null;

        if ($row) {
            if ($act === 'approve' && in_array($row['status'], ['pending', 'revision'], true)) {
                $pub = ppb_pm_publish_entry($row);
                if (is_wp_error($pub)) {
                    $notice = 'Gagal menerbitkan: ' . $pub->get_error_message();
                    $ntype  = 'error';
                } else {
                    $wpdb->update($table, [
                        'status'        => 'approved',
                        'catatan_admin' => $catatan,
                        'published_ref' => $pub['ref'] ?? '',
                        'published_url' => $pub['url'] ?? '',
                        'processed_by'  => get_current_user_id(),
                        'updated_at'    => current_time('mysql'),
                    ], ['id' => $id]);
                    $notice = 'Pengajuan <strong>' . esc_html($row['tracking_code']) . '</strong> disetujui &amp; diterbitkan (' . esc_html($pub['ref'] ?? '') . ').';
                }
            } elseif ($act === 'revision') {
                if ($catatan === '') {
                    $notice = 'Harap tuliskan catatan revisi agar mahasiswa tahu apa yang harus diperbaiki.';
                    $ntype  = 'error';
                } else {
                    $wpdb->update($table, [
                        'status'        => 'revision',
                        'catatan_admin' => $catatan,
                        'processed_by'  => get_current_user_id(),
                        'updated_at'    => current_time('mysql'),
                    ], ['id' => $id]);
                    $notice = 'Pengajuan <strong>' . esc_html($row['tracking_code']) . '</strong> dikembalikan untuk revisi.';
                }
            } elseif ($act === 'reject') {
                $rej_pl = json_decode((string) ($row['payload_json'] ?? '{}'), true) ?: [];
                ppb_pm_delete_staging_files_from_payload($rej_pl);
                $wpdb->update($table, [
                    'status'        => 'rejected',
                    'catatan_admin' => $catatan,
                    'processed_by'  => get_current_user_id(),
                    'updated_at'    => current_time('mysql'),
                ], ['id' => $id]);
                $notice = 'Pengajuan <strong>' . esc_html($row['tracking_code']) . '</strong> ditandai ditolak.';
            } elseif ($act === 'delete') {
                $del_pl = json_decode((string) ($row['payload_json'] ?? '{}'), true) ?: [];
                ppb_pm_delete_staging_files_from_payload($del_pl);
                $wpdb->delete($table, ['id' => $id]);
                $notice = 'Pengajuan <strong>' . esc_html($row['tracking_code']) . '</strong> dihapus.';
            }
        }
    }

    $f_mod    = isset($_GET['mod']) ? sanitize_key(wp_unslash($_GET['mod'])) : '';
    $f_status = isset($_GET['st']) ? sanitize_key(wp_unslash($_GET['st'])) : '';
    $where    = ['1=1'];
    $params   = [];
    if ($f_mod !== '' && isset($mods[$f_mod])) { $where[] = 'module_type = %s'; $params[] = $f_mod; }
    if (in_array($f_status, ['pending', 'revision', 'approved', 'rejected'], true)) { $where[] = 'status = %s'; $params[] = $f_status; }
    $sql = "SELECT * FROM {$table} WHERE " . implode(' AND ', $where) . " ORDER BY FIELD(status,'pending','revision','approved','rejected'), updated_at DESC LIMIT 200";
    $rows = empty($params) ? $wpdb->get_results($sql, ARRAY_A) : $wpdb->get_results($wpdb->prepare($sql, $params), ARRAY_A);
    $nonce = wp_create_nonce('ppb_pm_admin_action');
    ?>
    <div class="wrap" style="max-width:1280px;">
        <h1 style="font-weight:800;color:#0D3B22;">📬 Pengajuan Mandiri Mahasiswa</h1>
        <p style="color:#4B5563;">Antrean terpadu untuk Jadwal Ujian, Berita/Artikel, Prestasi, Karya, E-Library, dan Layanan Lab BK. Shortcode halaman publik: <code>[ppb_pengajuan_mandiri]</code> (atau per modul: <code>[ppb_pengajuan_mandiri modul="berita"]</code>).</p>

        <?php if ($notice) : ?>
            <div class="notice notice-<?php echo esc_attr($ntype); ?> is-dismissible"><p><?php echo wp_kses_post($notice); ?></p></div>
        <?php endif; ?>

        <form method="get" style="display:flex;gap:8px;flex-wrap:wrap;margin:14px 0;">
            <input type="hidden" name="page" value="ppb-pengajuan-mandiri">
            <select name="mod">
                <option value="">Semua Modul</option>
                <?php foreach ($mods as $mk => $mm) : ?>
                    <option value="<?php echo esc_attr($mk); ?>" <?php selected($f_mod, $mk); ?>><?php echo esc_html($mm['icon'] . ' ' . $mm['short']); ?></option>
                <?php endforeach; ?>
            </select>
            <select name="st">
                <option value="">Semua Status</option>
                <option value="pending" <?php selected($f_status, 'pending'); ?>>Menunggu</option>
                <option value="revision" <?php selected($f_status, 'revision'); ?>>Perlu Revisi</option>
                <option value="approved" <?php selected($f_status, 'approved'); ?>>Disetujui</option>
                <option value="rejected" <?php selected($f_status, 'rejected'); ?>>Ditolak</option>
            </select>
            <button type="submit" class="button">Filter</button>
        </form>

        <table class="widefat striped" style="border-radius:8px;overflow:hidden;">
            <thead>
                <tr>
                    <th style="width:140px;">Kode &amp; Modul</th>
                    <th style="width:180px;">Mahasiswa</th>
                    <th>Detail Pengajuan</th>
                    <th style="width:120px;">Status</th>
                    <th style="width:280px;">Aksi Admin</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($rows)) : ?>
                <tr><td colspan="5" style="text-align:center;padding:24px;color:#6B7280;">Belum ada pengajuan yang cocok dengan filter.</td></tr>
            <?php else : foreach ($rows as $r) :
                $mm      = $mods[$r['module_type']] ?? ['icon' => '📄', 'short' => $r['module_type']];
                $badge   = ppb_pm_status_badge($r['status']);
                $payload = json_decode((string) ($r['payload_json'] ?? '{}'), true) ?: [];
            ?>
                <tr>
                    <td>
                        <code><?php echo esc_html($r['tracking_code']); ?></code><br>
                        <strong><?php echo esc_html($mm['icon'] . ' ' . $mm['short']); ?></strong>
                        <?php if ((int) $r['revision_count'] > 0) : ?>
                            <br><span style="font-size:11px;color:#9A3412;">Revisi ke-<?php echo (int) $r['revision_count']; ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php $is_dosen_row = (($payload['_meta_peran'] ?? 'mahasiswa') === 'dosen'); ?>
                        <strong><?php echo esc_html($r['pemohon_nama']); ?></strong>
                        <span style="display:inline-block;margin-left:4px;background:<?php echo $is_dosen_row ? '#EDE9FE' : '#E0F2FE'; ?>;color:<?php echo $is_dosen_row ? '#5B21B6' : '#075985'; ?>;padding:1px 6px;border-radius:999px;font-size:10px;font-weight:700;"><?php echo $is_dosen_row ? 'Dosen' : 'Mhs'; ?></span><br>
                        <?php echo $is_dosen_row ? 'NIP' : 'NIM'; ?>: <code><?php echo esc_html($r['pemohon_nim']); ?></code><br>
                        <?php
                        $nama_sys   = (string) ($payload['_meta_nama_sistem'] ?? '');
                        $nama_match = (string) ($payload['_meta_nama_match'] ?? '');
                        if ($nama_sys !== '') :
                            if ($nama_match === '1') : ?>
                                <span style="display:inline-block;margin-top:3px;background:#DCFCE7;color:#166534;padding:2px 7px;border-radius:999px;font-size:10.5px;font-weight:700;">✅ Cocok dgn Sistem</span><br>
                            <?php else : ?>
                                <span style="display:inline-block;margin-top:3px;background:#FEF3C7;color:#92400E;padding:2px 7px;border-radius:999px;font-size:10.5px;font-weight:700;">⚠️ Beda dgn Sistem</span><br>
                                <span style="font-size:11px;color:#92400E;">Sistem: <strong><?php echo esc_html($nama_sys); ?></strong></span><br>
                            <?php endif;
                        endif;
                        ?>
                        <?php if ($r['pemohon_wa']) echo esc_html($r['pemohon_wa']) . '<br>'; ?>
                        <span style="font-size:11px;color:#6B7280;"><?php echo esc_html($r['updated_at']); ?></span>
                    </td>
                    <td>
                        <strong><?php echo esc_html($r['judul']); ?></strong>
                        <details style="margin-top:6px;">
                            <summary style="cursor:pointer;color:#0D3B22;font-size:12px;">Lihat isian lengkap</summary>
                            <div style="font-size:12px;margin-top:6px;background:#F9FAFB;padding:8px;border-radius:6px;">
                                <?php foreach ($payload as $pk => $pv) :
                                    if ($pv === '' || strpos((string) $pk, '_meta_') === 0) continue;
                                    if ($pk === 'cover_image' && is_array($pv)) :
                                        if (!empty($pv['url'])) : ?>
                                            <div style="margin-bottom:6px;">
                                                <strong>Foto Sampul:</strong><br>
                                                <a href="<?php echo esc_url($pv['url']); ?>" target="_blank" rel="noopener"><img src="<?php echo esc_url($pv['url']); ?>" alt="" style="max-width:180px;max-height:110px;object-fit:cover;border-radius:6px;border:1px solid #D1D5DB;margin-top:4px;display:block;"></a>
                                                <?php if (!empty($pv['caption'])) : ?><span style="color:#6B7280;font-style:italic;"><?php echo esc_html($pv['caption']); ?></span><?php endif; ?>
                                            </div>
                                        <?php endif;
                                        continue;
                                    endif;
                                    if ($pk === 'inline_images' && is_array($pv)) :
                                        if (!empty($pv)) : ?>
                                            <div style="margin-bottom:6px;">
                                                <strong>Foto Isi:</strong>
                                                <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:4px;">
                                                    <?php foreach ($pv as $im) : if (empty($im['url'])) continue; ?>
                                                        <div style="border:1px solid #D1D5DB;border-radius:6px;padding:4px;background:#fff;max-width:130px;">
                                                            <code style="font-size:10px;">[<?php echo esc_html($im['key'] ?? 'foto'); ?>]</code><br>
                                                            <a href="<?php echo esc_url($im['url']); ?>" target="_blank" rel="noopener"><img src="<?php echo esc_url($im['url']); ?>" alt="" style="width:116px;height:74px;object-fit:cover;border-radius:4px;display:block;margin-top:2px;"></a>
                                                            <?php if (!empty($im['caption'])) : ?><span style="font-size:10px;color:#6B7280;"><?php echo esc_html($im['caption']); ?></span><?php endif; ?>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        <?php endif;
                                        continue;
                                    endif;
                                    if (is_array($pv)) continue;
                                ?>
                                    <div style="margin-bottom:4px;"><strong><?php echo esc_html($pk); ?>:</strong> <?php echo preg_match('/^https?:\/\//i', (string) $pv) ? '<a href="' . esc_url($pv) . '" target="_blank" rel="noopener">' . esc_html($pv) . '</a>' : nl2br(esc_html((string) $pv)); ?></div>
                                <?php endforeach; ?>
                            </div>
                        </details>
                        <?php if ($r['catatan_admin']) : ?>
                            <div style="font-size:12px;color:#92400E;margin-top:4px;"><strong>Catatan:</strong> <?php echo esc_html($r['catatan_admin']); ?></div>
                        <?php endif; ?>
                        <?php if ($r['published_ref']) : ?>
                            <?php $is_draft_ref = strpos((string) $r['published_ref'], 'Draft Berita #') === 0; ?>
                            <div style="font-size:12px;color:#166534;margin-top:4px;"><strong><?php echo $is_draft_ref ? 'Disimpan:' : 'Terbit:'; ?></strong> <?php echo esc_html($r['published_ref']); ?><?php if ($r['published_url']) echo ' — <a href="' . esc_url($r['published_url']) . '" target="_blank">' . ($is_draft_ref ? 'Edit &amp; Terbitkan ↗' : 'Buka ↗') . '</a>'; ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span style="display:inline-block;background:<?php echo esc_attr($badge['bg']); ?>;color:<?php echo esc_attr($badge['fg']); ?>;padding:3px 9px;border-radius:999px;font-size:11.5px;font-weight:700;">
                            <?php echo esc_html($badge['label']); ?>
                        </span>
                    </td>
                    <td>
                        <form method="post" style="display:flex;flex-direction:column;gap:6px;">
                            <input type="hidden" name="ppb_pm_admin_nonce" value="<?php echo esc_attr($nonce); ?>">
                            <input type="hidden" name="pm_id" value="<?php echo (int) $r['id']; ?>">
                            <textarea name="catatan_admin" rows="2" placeholder="Catatan untuk mahasiswa (wajib jika Minta Revisi)..." style="width:100%;font-size:12px;"><?php echo esc_textarea($r['catatan_admin'] ?? ''); ?></textarea>
                            <div style="display:flex;flex-wrap:wrap;gap:4px;">
                                <?php if (in_array($r['status'], ['pending', 'revision'], true)) : ?>
                                    <button type="submit" name="pm_action" value="approve" class="button button-primary button-small"><?php echo $r['module_type'] === 'berita' ? '✅ Simpan ke Draft &amp; Edit' : '✅ Setujui'; ?></button>
                                    <button type="submit" name="pm_action" value="revision" class="button button-small">✏️ Revisi</button>
                                    <button type="submit" name="pm_action" value="reject" class="button button-small">❌ Tolak</button>
                                <?php endif; ?>
                                <button type="submit" name="pm_action" value="delete" class="button button-link-delete button-small" onclick="return confirm('Hapus pengajuan ini?');">Hapus</button>
                            </div>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}
}

/* ========================================================================== */
/* 6. HELPER CTA COLLAPSIBLE UNTUK MASING-MASING HALAMAN MODUL                */
/* ========================================================================== */

if (!function_exists('ppb_pm_render_inline_cta')) {
function ppb_pm_render_inline_cta($modul, $args = []) {
    $mods = ppb_pm_modules();
    if (!isset($mods[$modul])) {
        return '';
    }
    return ppb_render_pengajuan_mandiri_shortcode([
        'modul'       => $modul,
        'collapsible' => '1',
        'sipadu_url'  => (is_array($args) && !empty($args['sipadu_url'])) ? (string) $args['sipadu_url'] : '',
    ]);
}
}
