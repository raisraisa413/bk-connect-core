<?php
/**
 * Module: PPB FIP UNM - Unified Portal Hub Dashboard & Grouped Sub-Submenu Navigation
 * Description: Pusat kendali terpadu WP Admin untuk Jurusan PPB / Prodi BK FIP UNM.
 *              Menyatukan 20+ menu ke dalam 8 Kategori Utama dengan Sub-Submenu (Flyout & Accordion),
 *              Top Unified Sub-Navigation Bar, dan Pencarian Cepat (Instant Menu Search).
 * Author: Jurusan PPB / BK FIP UNM
 * Version: 1.3.0
 */

if (!defined('ABSPATH')) exit;

/* ========================================================================== */
/* 1. DEFINISI HIRARKI 8 KATEGORI MENU & SUB-SUBMENU PORTAL PPB FIP           */
/* ========================================================================== */
if (!function_exists('ppb_get_portal_menu_hierarchy')) {
function ppb_get_portal_menu_hierarchy() {
    return array(
        'dashboard' => array(
            'title'      => '📊 Dashboard & Pencarian',
            'short'      => 'Dashboard',
            'icon'       => '📊',
            'slug'       => 'ppb-portal-hub',
            'url'        => admin_url('admin.php?page=ppb-portal-hub'),
            'match_pages'=> array('ppb-portal-hub', 'ppb-unit-registry'),
            'match_cpts' => array(),
            'children'   => array(
                array(
                    'label'    => '📊 Pusat Kendali & Pencarian',
                    'url'      => admin_url('admin.php?page=ppb-portal-hub'),
                    'slug'     => 'ppb-portal-hub',
                    'keywords' => 'dashboard beranda pusat kendali ringkasan statistik',
                ),
                array(
                    'label'    => '🏛️ Unit & Prodi Jurusan PPB',
                    'url'      => admin_url('admin.php?page=ppb-unit-registry'),
                    'slug'     => 'ppb-unit-registry',
                    'keywords' => 'jurusan ppb prodi s1 s2 s3 ppg unit kaprodi visi registry jenjang',
                ),
                array(
                    'label'    => '📥 Hub Import / Export (16 Dataset)',
                    'url'      => admin_url('admin.php?page=ppb-excel-import'),
                    'slug'     => 'ppb-excel-import',
                    'keywords' => 'import export excel csv json backup data massal',
                ),
                array(
                    'label'    => '✏️ Live Frontend Text Editor',
                    'url'      => admin_url('options-general.php?page=wfie-settings'),
                    'slug'     => 'wfie-settings',
                    'keywords' => 'live frontend inline editor edit teks langsung wysiwyg',
                ),
            ),
        ),
        'beranda' => array(
            'title'      => '🏠 Beranda & Navigasi',
            'short'      => 'Beranda & Menu',
            'icon'       => '🏠',
            'slug'       => 'ppb-spotlight-beranda',
            'url'        => admin_url('admin.php?page=ppb-spotlight-beranda'),
            'match_pages'=> array('ppb-spotlight-beranda', 'bk-pengaturan-beranda', 'ppb-mega-menu-manager', 'wfie-settings'),
            'match_cpts' => array(),
            'match_files'=> array('nav-menus.php'),
            'children'   => array(
                array(
                    'label'    => '🌟 Spotlight Video & Slide Beranda',
                    'url'      => admin_url('admin.php?page=ppb-spotlight-beranda'),
                    'slug'     => 'ppb-spotlight-beranda',
                    'keywords' => 'spotlight hero video youtube slider beranda depan banner',
                ),
                array(
                    'label'    => '⚙️ Teks & Seksi Beranda',
                    'url'      => admin_url('admin.php?page=bk-pengaturan-beranda'),
                    'slug'     => 'bk-pengaturan-beranda',
                    'keywords' => 'teks beranda pengaturan sambutan kajur visi misi',
                ),
                array(
                    'label'    => '🧭 Mega Menu Navbar (4 Pilar)',
                    'url'      => admin_url('admin.php?page=ppb-mega-menu-manager'),
                    'slug'     => 'ppb-mega-menu-manager',
                    'keywords' => 'mega menu 4 pilar navigasi header navbar dropdown',
                ),
                array(
                    'label'    => '📋 Struktur Menu WP (nav-menus)',
                    'url'      => admin_url('nav-menus.php'),
                    'slug'     => 'nav-menus.php',
                    'keywords' => 'menu wordpress nav-menus urutan link',
                ),
                array(
                    'label'    => '✏️ Live Frontend Text Editor',
                    'url'      => admin_url('options-general.php?page=wfie-settings'),
                    'slug'     => 'wfie-settings',
                    'keywords' => 'live frontend inline editor edit teks langsung',
                ),
            ),
        ),
        'dosen_matkul' => array(
            'title'      => '👨‍🏫 Dosen & Mata Kuliah',
            'short'      => 'Dosen & Matkul',
            'icon'       => '👨‍🏫',
            'slug'       => 'bk-direktori-dosen',
            'url'        => admin_url('admin.php?page=bk-direktori-dosen'),
            'match_pages'=> array('bk-direktori-dosen', 'ppb-mata-kuliah-manager'),
            'match_cpts' => array('dosen', 'ppb_dosen'),
            'children'   => array(
                array(
                    'label'    => '👨‍🏫 Direktori Dosen & Sinkron SINTA',
                    'url'      => admin_url('admin.php?page=bk-direktori-dosen'),
                    'slug'     => 'bk-direktori-dosen',
                    'keywords' => 'dosen staf pengajar nip nidn sinta google scholar foto jabatan guru besar lektor',
                ),
                array(
                    'label'    => '📚 Mata Kuliah OBE & RPS/SAP',
                    'url'      => admin_url('admin.php?page=ppb-mata-kuliah-manager'),
                    'slug'     => 'ppb-mata-kuliah-manager',
                    'keywords' => 'mata kuliah matkul kurikulum obe rps sap sks semester dosen pengampu',
                ),
                array(
                    'label'    => '📥 Import Excel Mata Kuliah / Dosen',
                    'url'      => admin_url('admin.php?page=ppb-excel-import&dataset=matkul'),
                    'slug'     => 'ppb-excel-import-matkul',
                    'keywords' => 'import excel csv mata kuliah dosen massal',
                ),
            ),
        ),
        'akademik_riset' => array(
            'title'      => '⚖️ Akademik, Riset & E-Lib',
            'short'      => 'Akademik & E-Lib',
            'icon'       => '⚖️',
            'slug'       => 'ppb-akademik-settings',
            'url'        => admin_url('admin.php?page=ppb-akademik-settings'),
            'match_pages'=> array('ppb-akademik-settings', 'ppb-elibrary-manager'),
            'match_cpts' => array('ppb_jadwal'),
            'children'   => array(
                array(
                    'label'    => '⚖️ Tautan Dokumen Akademik & MoA',
                    'url'      => admin_url('admin.php?page=ppb-akademik-settings&tab=tautan'),
                    'slug'     => 'ppb-akademik-settings',
                    'tab'      => 'tautan',
                    'keywords' => 'akademik kurikulum buku pedoman sk senat rubrik obe moa kerjasama',
                ),
                array(
                    'label'    => '🔬 Hibah Riset & PkM PNBP',
                    'url'      => admin_url('admin.php?page=ppb-akademik-settings&tab=pnbp'),
                    'slug'     => 'ppb-akademik-settings',
                    'tab'      => 'pnbp',
                    'keywords' => 'hibah riset penelitian pengabdian pkm pnbp dana',
                ),
                array(
                    'label'    => '📰 Jurnal Ilmiah Prodi BK',
                    'url'      => admin_url('admin.php?page=ppb-akademik-settings&tab=jurnal'),
                    'slug'     => 'ppb-akademik-settings',
                    'tab'      => 'jurnal',
                    'keywords' => 'jurnal ilmiah publikasi ojs sinta',
                ),
                array(
                    'label'    => '📅 Jadwal Ujian & Seminar Skripsi',
                    'url'      => admin_url('edit.php?post_type=ppb_jadwal'),
                    'slug'     => 'edit.php?post_type=ppb_jadwal',
                    'cpt'      => 'ppb_jadwal',
                    'keywords' => 'jadwal ujian seminar proposal hasil tutup skripsi mahasiswa',
                ),
                array(
                    'label'    => '📚 E-Library & Kurasi Modul BK',
                    'url'      => admin_url('admin.php?page=ppb-elibrary-manager'),
                    'slug'     => 'ppb-elibrary-manager',
                    'keywords' => 'elibrary e-library modul buku praktikum pdf repositori naskah',
                ),
            ),
        ),
        'mutu_lamdik' => array(
            'title'      => '🏅 Mutu, LAMDIK & Survei',
            'short'      => 'Mutu & LAMDIK',
            'icon'       => '🏅',
            'slug'       => 'ppb-lamdik-settings',
            'url'        => admin_url('admin.php?page=ppb-lamdik-settings'),
            'match_pages'=> array('ppb-lamdik-settings', 'ppb-survei-manager'),
            'match_cpts' => array('ppb_dokumen'),
            'children'   => array(
                array(
                    'label'    => '🏅 Akreditasi & 9 Kriteria LAMDIK',
                    'url'      => admin_url('admin.php?page=ppb-lamdik-settings'),
                    'slug'     => 'ppb-lamdik-settings',
                    'keywords' => 'akreditasi lamdik 9 kriteria led lkps sertifikat unggul s1 s2 s3',
                ),
                array(
                    'label'    => '📂 Dokumen Mutu (Google Drive)',
                    'url'      => admin_url('edit.php?post_type=ppb_dokumen'),
                    'slug'     => 'edit.php?post_type=ppb_dokumen',
                    'cpt'      => 'ppb_dokumen',
                    'keywords' => 'dokumen mutu google drive renstra renop sop ami sk regulasi',
                ),
                array(
                    'label'    => '📊 Survei Kepuasan Mahasiswa (GPM)',
                    'url'      => admin_url('admin.php?page=ppb-survei-manager'),
                    'slug'     => 'ppb-survei-manager',
                    'keywords' => 'survei kepuasan mahasiswa gpm ikm kuesioner ami',
                ),
            ),
        ),
        'kemahasiswaan' => array(
            'title'      => '🏆 Kemahasiswaan & Alumni',
            'short'      => 'Kemahasiswaan',
            'icon'       => '🏆',
            'slug'       => 'ppb-kemahasiswaan-settings',
            'url'        => admin_url('admin.php?page=ppb-kemahasiswaan-settings'),
            'match_pages'=> array('ppb-kemahasiswaan-settings', 'ppb-master-mahasiswa'),
            'match_cpts' => array('ppb_prestasi', 'ppb_karya'),
            'children'   => array(
                array(
                    'label'    => '🎓 Master Data Mahasiswa (NIM)',
                    'url'      => admin_url('admin.php?page=ppb-master-mahasiswa'),
                    'slug'     => 'ppb-master-mahasiswa',
                    'keywords' => 'master data mahasiswa nim angkatan aktif cuti lulus import excel',
                ),
                array(
                    'label'    => '📈 Statistik Maba & Tracer Study',
                    'url'      => admin_url('admin.php?page=ppb-kemahasiswaan-settings&tab=statistik'),
                    'slug'     => 'ppb-kemahasiswaan-settings',
                    'tab'      => 'statistik',
                    'keywords' => 'kemahasiswaan maba mahasiswa baru daya tampung peminat tracer study alumni',
                ),
                array(
                    'label'    => '🤝 Pameran MBKM & Kemanusiaan',
                    'url'      => admin_url('admin.php?page=ppb-kemahasiswaan-settings&tab=mbkm'),
                    'slug'     => 'ppb-kemahasiswaan-settings',
                    'tab'      => 'mbkm',
                    'keywords' => 'mbkm merdeka belajar proyek kemanusiaan kampus mengajar magang',
                ),
                array(
                    'label'    => '🏅 Daftar Prestasi Mahasiswa',
                    'url'      => admin_url('edit.php?post_type=ppb_prestasi'),
                    'slug'     => 'edit.php?post_type=ppb_prestasi',
                    'cpt'      => 'ppb_prestasi',
                    'keywords' => 'prestasi mahasiswa juara lomba kejuaraan medali',
                ),
                array(
                    'label'    => '🎨 Karya & Inovasi Mahasiswa',
                    'url'      => admin_url('edit.php?post_type=ppb_karya'),
                    'slug'     => 'edit.php?post_type=ppb_karya',
                    'cpt'      => 'ppb_karya',
                    'keywords' => 'karya inovasi mahasiswa produk aplikasi buku media bk',
                ),
            ),
        ),
        'layanan_lab' => array(
            'title'      => '🏢 Layanan, Lab & Sarpras',
            'short'      => 'Layanan & Lab',
            'icon'       => '🏢',
            'slug'       => 'ppb-layanan-settings',
            'url'        => admin_url('admin.php?page=ppb-layanan-settings'),
            'match_pages'=> array('ppb-layanan-settings', 'ppb-nomor-surat', 'ppb-lab-admin'),
            'match_cpts' => array('ppb_inventaris_lab', 'ppb_template_dok', 'ppb_alur_sop'),
            'children'   => array(
                array(
                    'label'    => '⚙️ Hotline, SIPADU & Layanan',
                    'url'      => admin_url('admin.php?page=ppb-layanan-settings&tab=umum'),
                    'slug'     => 'ppb-layanan-settings',
                    'tab'      => 'umum',
                    'keywords' => 'layanan mahasiswa hotline whatsapp sipadu akademik administrasi',
                ),
                array(
                    'label'    => '🧪 Kegiatan & Lomba Lab BK',
                    'url'      => admin_url('admin.php?page=ppb-layanan-settings&tab=lab_kegiatan'),
                    'slug'     => 'ppb-layanan-settings',
                    'tab'      => 'lab_kegiatan',
                    'keywords' => 'laboratorium lab bk kegiatan praktikum lomba konseling',
                ),
                array(
                    'label'    => '🏛️ Fasilitas & Foto Sarpras',
                    'url'      => admin_url('admin.php?page=ppb-layanan-settings&tab=sarpras'),
                    'slug'     => 'ppb-layanan-settings',
                    'tab'      => 'sarpras',
                    'keywords' => 'sarana prasarana sarpras ruangan gedung fasilitas foto lab konseling',
                ),
                array(
                    'label'    => '🔬 Inventaris Alat & Tes Lab BK',
                    'url'      => admin_url('edit.php?post_type=ppb_inventaris_lab'),
                    'slug'     => 'edit.php?post_type=ppb_inventaris_lab',
                    'cpt'      => 'ppb_inventaris_lab',
                    'keywords' => 'inventaris alat tes psikologi lab bk instrumen praktikum',
                ),
                array(
                    'label'    => '📄 Template Surat & Formulir',
                    'url'      => admin_url('edit.php?post_type=ppb_template_dok'),
                    'slug'     => 'edit.php?post_type=ppb_template_dok',
                    'cpt'      => 'ppb_template_dok',
                    'keywords' => 'template surat formulir permohonan izin penelitian skripsi',
                ),
                array(
                    'label'    => '📨 Permintaan Nomor Surat',
                    'url'      => admin_url('admin.php?page=ppb-nomor-surat'),
                    'slug'     => 'ppb-nomor-surat',
                    'keywords' => 'nomor surat persuratan registrasi surat keluar dosen mahasiswa tracking',
                ),
                array(
                    'label'    => '🔄 Alur SOP Layanan Akademik',
                    'url'      => admin_url('edit.php?post_type=ppb_alur_sop'),
                    'slug'     => 'edit.php?post_type=ppb_alur_sop',
                    'cpt'      => 'ppb_alur_sop',
                    'keywords' => 'alur sop prosedur layanan akademik pengajuan surat ujian',
                ),
            ),
        ),
        'warta_data' => array(
            'title'      => '📰 Warta & Import Data',
            'short'      => 'Warta & Import',
            'icon'       => '📰',
            'slug'       => 'edit.php',
            'url'        => admin_url('edit.php'),
            'match_pages'=> array('ppb-excel-import'),
            'match_cpts' => array('post'),
            'children'   => array(
                array(
                    'label'    => '📰 Semua Warta & Berita',
                    'url'      => admin_url('edit.php'),
                    'slug'     => 'edit.php',
                    'cpt'      => 'post',
                    'keywords' => 'warta berita artikel pengumuman informasi liputan kegiatan',
                ),
                array(
                    'label'    => '➕ Tulis Berita Baru',
                    'url'      => admin_url('post-new.php'),
                    'slug'     => 'post-new.php',
                    'keywords' => 'tambah tulis berita baru artikel pengumuman',
                ),
                array(
                    'label'    => '🏷️ Kategori Berita',
                    'url'      => admin_url('edit-tags.php?taxonomy=category'),
                    'slug'     => 'edit-tags.php?taxonomy=category',
                    'keywords' => 'kategori berita topik label',
                ),
                array(
                    'label'    => '📥 Import / Export Excel & JSON',
                    'url'      => admin_url('admin.php?page=ppb-excel-import'),
                    'slug'     => 'ppb-excel-import',
                    'keywords' => 'import export excel csv json 16 dataset unduh unggah',
                ),
            ),
        ),
    );
}
}

/* ========================================================================== */
/* 2. REGISTRASI MENU UTAMA PORTAL & SUBMENU                                  */
/* ========================================================================== */
if (!function_exists('ppb_render_portal_settings_bridge')) {
function ppb_render_portal_settings_bridge() {
    if (function_exists('bk_fip_render_settings_page')) {
        bk_fip_render_settings_page();
    } else {
        echo '<div class="wrap"><h1>Pengaturan Beranda</h1><p>Silakan aktifkan tema BK FIP untuk mengelola pengaturan beranda.</p></div>';
    }
}
}

if (!function_exists('ppb_render_portal_dosen_bridge')) {
function ppb_render_portal_dosen_bridge() {
    if (function_exists('bk_fip_render_sync_dosen_page')) {
        bk_fip_render_sync_dosen_page();
    } else {
        echo '<div class="wrap"><h1>Data & Direktori Dosen</h1><p>Silakan aktifkan tema BK FIP untuk mengelola direktori dosen.</p></div>';
    }
}
}

if (!function_exists('ppb_register_portal_hub_menu')) {
function ppb_register_portal_hub_menu() {
    $elib_alerts = function_exists('ppb_elibrary_get_admin_alert_counts') ? ppb_elibrary_get_admin_alert_counts() : array('total_alerts' => 0, 'attention_comments' => 0, 'pending_submissions' => 0);
    $elib_badge_count = (int) ($elib_alerts['total_alerts'] ?? 0);
    $elib_badge_html  = $elib_badge_count > 0
        ? ' <span class="awaiting-mod count-' . $elib_badge_count . '"><span class="pending-count">' . $elib_badge_count . '</span></span>'
        : '';

    // 🏛️ SATU-SATUNYA MENU INDUK PPB FIP DI WP ADMIN
    add_menu_page(
        'Portal PPB FIP UNM',
        '🏛️ Portal PPB FIP' . $elib_badge_html,
        'edit_posts',
        'ppb-portal-hub',
        'ppb_render_portal_hub_dashboard',
        'dashicons-networking',
        20
    );

    // =========================================================================
    // 8 MENU KATEGORI UTAMA (TAMPIL DI SIDEBAR DENGAN SUB-SUBMENU FLYOUT/TAB)
    // =========================================================================

    // 1. Dashboard & Pencarian Cepat
    add_submenu_page(
        'ppb-portal-hub',
        'Pusat Kendali Portal PPB',
        '📊 Dashboard & Pencarian',
        'edit_posts',
        'ppb-portal-hub',
        'ppb_render_portal_hub_dashboard'
    );

    // 2. Beranda & Navigasi (Induk: Spotlight, Teks Beranda, Mega Menu, Navbar)
    add_submenu_page(
        'ppb-portal-hub',
        'Beranda & Navigasi Website',
        '🏠 Beranda & Navigasi',
        'manage_options',
        'ppb-spotlight-beranda',
        'ppb_render_spotlight_admin_page'
    );

    // 3. Dosen & Mata Kuliah (Induk: Direktori Dosen SINTA & Mata Kuliah OBE)
    add_submenu_page(
        'ppb-portal-hub',
        'Direktori Dosen & Mata Kuliah OBE',
        '👨‍🏫 Dosen & Mata Kuliah',
        'edit_posts',
        'bk-direktori-dosen',
        'ppb_render_portal_dosen_bridge'
    );

    // 4. Akademik, Riset & E-Lib (Induk: Dokumen Akademik, PNBP, Jurnal, Jadwal, E-Library)
    add_submenu_page(
        'ppb-portal-hub',
        'Akademik, Hibah PNBP, Jurnal, Jadwal & E-Library',
        '⚖️ Akademik, Riset & E-Lib' . $elib_badge_html,
        'edit_posts',
        'ppb-akademik-settings',
        'ppb_akademik_render_settings_page'
    );

    // 5. Mutu, LAMDIK & Survei (Induk: Akreditasi LAMDIK, Dokumen Mutu Drive, Survei GPM)
    add_submenu_page(
        'ppb-portal-hub',
        'Akreditasi LAMDIK, Dokumen Mutu & Survei GPM',
        '🏅 Mutu, LAMDIK & Survei',
        'edit_posts',
        'ppb-lamdik-settings',
        'ppb_render_lamdik_admin_page'
    );

    // 6. Kemahasiswaan & Alumni (Induk: Statistik Maba, Tracer, MBKM, Prestasi, Karya)
    add_submenu_page(
        'ppb-portal-hub',
        'Kemahasiswaan, Maba, Tracer Study, MBKM & Prestasi',
        '🏆 Kemahasiswaan & Alumni',
        'edit_posts',
        'ppb-kemahasiswaan-settings',
        'ppb_render_kemahasiswaan_settings_page'
    );

    // 7. Layanan, Lab & Sarpras (Induk: Layanan, Kegiatan Lab, Sarpras, Inventaris, Surat, SOP)
    add_submenu_page(
        'ppb-portal-hub',
        'Layanan Mahasiswa, Lab BK, Sarpras, Surat & SOP',
        '🏢 Layanan, Lab & Sarpras',
        'edit_posts',
        'ppb-layanan-settings',
        'ppb_render_layanan_settings_page'
    );

    // 8. Warta & Import Data (Induk: Berita & Import/Export Excel)
    add_submenu_page(
        'ppb-portal-hub',
        'Warta Berita & Import/Export Data',
        '📰 Warta & Import Data',
        'edit_posts',
        'edit.php'
    );

    // =========================================================================
    // SUB-HALAMAN ANAK (Tetap diregistrasikan agar izin akses WP valid 100%,
    // lalu otomatis dikelompokkan ke dalam Sub-Submenu & Tab Kategori di atas)
    // =========================================================================
    add_submenu_page(
        'ppb-portal-hub',
        'Registry Unit & Prodi Jurusan PPB',
        '🏛️ Unit & Prodi Jurusan PPB',
        'manage_options',
        'ppb-unit-registry',
        'ppb_render_unit_registry_admin_page'
    );

    add_submenu_page(
        'ppb-portal-hub',
        'Pengaturan Teks Beranda',
        '⚙️ Teks Beranda',
        'manage_options',
        'bk-pengaturan-beranda',
        'ppb_render_portal_settings_bridge'
    );

    add_submenu_page(
        'ppb-portal-hub',
        'Mata Kuliah OBE, RPS/SAP & Penugasan Dosen',
        '📚 Mata Kuliah & Dosen',
        'edit_posts',
        'ppb-mata-kuliah-manager',
        'ppb_render_mata_kuliah_admin_page'
    );

    add_submenu_page(
        'ppb-portal-hub',
        'Jadwal Ujian & Seminar',
        '📅 Jadwal Ujian & Seminar',
        'edit_posts',
        'edit.php?post_type=ppb_jadwal'
    );

    add_submenu_page(
        'ppb-portal-hub',
        'E-Library & Kurasi Modul BK',
        '📚 E-Library & Modul' . $elib_badge_html,
        'edit_posts',
        'ppb-elibrary-manager',
        'ppb_render_elibrary_admin_page'
    );

    add_submenu_page(
        'ppb-portal-hub',
        'Dokumen Mutu (Google Drive)',
        '📂 Dokumen Mutu (Drive)',
        'edit_posts',
        'edit.php?post_type=ppb_dokumen'
    );

    add_submenu_page(
        'ppb-portal-hub',
        'Rekap & Analitik Survei Kepuasan Mahasiswa (GPM)',
        '📊 Survei Kepuasan GPM',
        'edit_posts',
        'ppb-survei-manager',
        'ppb_render_survei_admin_page'
    );

    add_submenu_page(
        'ppb-portal-hub',
        'Prestasi Mahasiswa',
        '🏅 Prestasi Mahasiswa',
        'edit_posts',
        'edit.php?post_type=ppb_prestasi'
    );

    add_submenu_page(
        'ppb-portal-hub',
        'Karya & Inovasi Mahasiswa',
        '🎨 Karya Mahasiswa',
        'edit_posts',
        'edit.php?post_type=ppb_karya'
    );

    add_submenu_page(
        'ppb-portal-hub',
        'Inventaris Alat & Tes Lab BK',
        '🧪 Inventaris Alat Lab',
        'edit_posts',
        'edit.php?post_type=ppb_inventaris_lab'
    );

    add_submenu_page(
        'ppb-portal-hub',
        'Template Surat & Formulir',
        '📄 Template Surat',
        'edit_posts',
        'edit.php?post_type=ppb_template_dok'
    );

    add_submenu_page(
        'ppb-portal-hub',
        'Alur SOP Layanan Akademik',
        '🔄 Alur SOP Layanan',
        'edit_posts',
        'edit.php?post_type=ppb_alur_sop'
    );

    add_submenu_page(
        'ppb-portal-hub',
        'Master Data Mahasiswa (NIM)',
        '🎓 Master Mahasiswa',
        'edit_posts',
        'ppb-master-mahasiswa',
        'ppb_render_master_mahasiswa_admin_page'
    );

    add_submenu_page(
        'ppb-portal-hub',
        'Permintaan & Registrasi Nomor Surat',
        '📨 Permintaan Nomor Surat',
        'edit_posts',
        'ppb-nomor-surat',
        'ppb_render_nomor_surat_admin_page'
    );

    add_submenu_page(
        'ppb-portal-hub',
        'Import / Export Data Massal (Excel & JSON)',
        '📥 Import / Export Excel & JSON',
        'edit_posts',
        'ppb-excel-import',
        'ppb_render_excel_import_admin_page'
    );

    add_submenu_page(
        'ppb-portal-hub',
        'Kelola Navigasi Navbar',
        '🧭 Navigasi Menu Navbar',
        'manage_options',
        'nav-menus.php'
    );
}
}
add_action('admin_menu', 'ppb_register_portal_hub_menu', 9);

// Sidebar Cleanup Hook: Hapus semua menu ganda atau menu liar di luar Portal PPB FIP
add_action('admin_menu', function() {
    remove_menu_page('edit.php');
    remove_menu_page('bk-pengaturan-beranda');
    remove_menu_page('ppb-spotlight-beranda');
    remove_menu_page('bk-direktori-dosen');
    remove_menu_page('ppb-elibrary-manager');
    remove_menu_page('ppb-survei-manager');
    remove_menu_page('edit.php?post_type=dosen');
    remove_menu_page('edit.php?post_type=ppb_dosen');
    remove_menu_page('edit.php?post_type=ppb_dokumen');
    remove_menu_page('edit.php?post_type=ppb_jadwal');
    remove_menu_page('edit.php?post_type=ppb_prestasi');
    remove_menu_page('edit.php?post_type=ppb_karya');
    remove_menu_page('edit.php?post_type=ppb_template_dok');
    remove_menu_page('edit.php?post_type=ppb_inventaris_lab');
    remove_menu_page('edit.php?post_type=ppb_alur_sop');
}, 9999);

// Pertahankan highlight menu induk "🏛️ Portal PPB FIP" saat mengedit CPT atau sub-halaman
add_filter('parent_file', function($parent_file) {
    global $current_screen, $pagenow;
    $cpts = array('ppb_jadwal', 'ppb_dokumen', 'ppb_prestasi', 'ppb_karya', 'ppb_inventaris_lab', 'ppb_template_dok', 'ppb_alur_sop', 'ppb_dosen', 'dosen');
    if (!empty($current_screen->post_type) && in_array($current_screen->post_type, $cpts, true)) {
        return 'ppb-portal-hub';
    }
    if (in_array($pagenow, array('edit.php', 'post-new.php'), true) && (empty($current_screen->post_type) || $current_screen->post_type === 'post')) {
        return 'ppb-portal-hub';
    }
    return $parent_file;
});

/* ========================================================================== */
/* 3. DETEKSI KATEGORI AKTIF & RENDER TOP UNIFIED SUB-MENU SWITCHER           */
/* ========================================================================== */
if (!function_exists('ppb_detect_active_portal_group')) {
function ppb_detect_active_portal_group() {
    global $pagenow, $typenow;
    $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';
    $cpt  = $typenow;
    if (empty($cpt) && isset($_GET['post_type'])) {
        $cpt = sanitize_key(wp_unslash($_GET['post_type']));
    }
    if (empty($cpt) && isset($_GET['post'])) {
        $post_id = absint($_GET['post']);
        if ($post_id) {
            $cpt = get_post_type($post_id);
        }
    }

    $hierarchy = ppb_get_portal_menu_hierarchy();

    foreach ($hierarchy as $group_key => $group) {
        if (!empty($page) && in_array($page, $group['match_pages'], true)) {
            return $group_key;
        }
        if (!empty($cpt) && !empty($group['match_cpts']) && in_array($cpt, $group['match_cpts'], true)) {
            return $group_key;
        }
        if (!empty($group['match_files']) && in_array($pagenow, $group['match_files'], true)) {
            return $group_key;
        }
    }

    if (in_array($pagenow, array('edit.php', 'post-new.php', 'post.php'), true) && (empty($cpt) || $cpt === 'post')) {
        return 'warta_data';
    }

    return '';
}
}

// Tambahkan kelas body khusus & muat font Inter + IBM Plex Mono di halaman Portal PPB FIP
add_filter('admin_body_class', function($classes) {
    if (function_exists('ppb_detect_active_portal_group') && ppb_detect_active_portal_group() !== '') {
        $classes .= ' ppb-shadcn-admin';
    }
    return $classes;
});

add_action('admin_enqueue_scripts', function() {
    if (function_exists('ppb_detect_active_portal_group') && ppb_detect_active_portal_group() !== '') {
        wp_enqueue_style(
            'ppb-admin-shadcn-fonts',
            'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500;600&display=swap',
            array(),
            null
        );
    }
});

// Tampilkan Unified Sub-Menu Switcher Bar di bagian atas semua halaman Portal PPB FIP
add_action('in_admin_header', function() {
    $active_group_key = ppb_detect_active_portal_group();
    if (empty($active_group_key)) return;

    $hierarchy = ppb_get_portal_menu_hierarchy();
    if (empty($hierarchy[$active_group_key])) return;

    $active_group = $hierarchy[$active_group_key];
    $current_page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';
    $current_tab  = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : '';
    $current_dataset = isset($_GET['dataset']) ? sanitize_key(wp_unslash($_GET['dataset'])) : '';
    global $pagenow, $typenow;
    $current_cpt  = $typenow ?: (isset($_GET['post_type']) ? sanitize_key(wp_unslash($_GET['post_type'])) : '');
    if (empty($current_cpt) && isset($_GET['post'])) {
        $current_cpt = get_post_type(absint($_GET['post']));
    }
    ?>
    <div id="ppb-unified-topbar" class="ppb-unified-topbar">
        <div class="ppb-topbar-main">
            <div class="ppb-topbar-left">
                <a href="<?php echo esc_url(admin_url('admin.php?page=ppb-portal-hub')); ?>" class="ppb-topbar-brand" title="Kembali ke Dashboard Portal PPB FIP">
                    <span>🏛️ Portal PPB FIP</span>
                </a>
                <span class="ppb-topbar-sep">›</span>
                <!-- Dropdown Kategori Cepat -->
                <div class="ppb-topbar-cat-switcher">
                    <button type="button" class="ppb-topbar-cat-btn" id="ppb-topbar-cat-btn">
                        <span><?php echo esc_html($active_group['title']); ?></span>
                        <span class="ppb-caret">▾</span>
                    </button>
                    <div class="ppb-topbar-cat-menu" id="ppb-topbar-cat-menu">
                        <?php foreach ($hierarchy as $g_key => $g_info) : ?>
                            <a href="<?php echo esc_url($g_info['url']); ?>" class="ppb-topbar-cat-item <?php echo $g_key === $active_group_key ? 'is-active' : ''; ?>">
                                <span><?php echo esc_html($g_info['title']); ?></span>
                                <small><?php echo count($g_info['children']); ?> sub-menu</small>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Kolom Pencarian Cepat Lintas Menu -->
            <div class="ppb-topbar-search-wrap">
                <span class="ppb-topbar-search-icon">🔍</span>
                <input type="search" id="ppb-topbar-quick-search" class="ppb-topbar-search-input" placeholder="Cari cepat menu / fitur... (Ctrl+K)" autocomplete="off">
                <div id="ppb-topbar-search-results" class="ppb-topbar-search-results" style="display:none;"></div>
            </div>
        </div>

        <!-- Baris Sub-Submenu Tabs dalam Kategori Aktif -->
        <div class="ppb-topbar-subtabs">
            <span class="ppb-subtabs-label">Sub-Menu Kategori:</span>
            <?php foreach ($active_group['children'] as $idx => $child) :
                $is_current = false;
                if (!empty($child['cpt']) && $current_cpt === $child['cpt']) {
                    $is_current = true;
                } elseif (!empty($child['slug']) && $current_page === $child['slug']) {
                    if (!empty($child['tab'])) {
                        $is_current = ($current_tab === $child['tab']) || (empty($current_tab) && $idx === 0);
                    } elseif ($child['slug'] === 'ppb-excel-import-matkul') {
                        $is_current = ($current_page === 'ppb-excel-import' && $current_dataset === 'matkul');
                    } else {
                        $is_current = true;
                    }
                } elseif ($child['slug'] === 'nav-menus.php' && $pagenow === 'nav-menus.php') {
                    $is_current = true;
                } elseif ($child['slug'] === 'post-new.php' && $pagenow === 'post-new.php' && empty($current_cpt)) {
                    $is_current = true;
                } elseif ($child['slug'] === 'edit.php' && $pagenow === 'edit.php' && empty($current_cpt)) {
                    $is_current = true;
                }
            ?>
                <a href="<?php echo esc_url($child['url']); ?>" class="ppb-subtab-pill <?php echo $is_current ? 'is-active' : ''; ?>">
                    <?php echo esc_html($child['label']); ?>
                    <?php if (($child['slug'] ?? '') === 'ppb-elibrary-manager' && function_exists('ppb_elibrary_get_admin_alert_counts')) :
                        $elib_sub_alerts = ppb_elibrary_get_admin_alert_counts();
                        if (!empty($elib_sub_alerts['total_alerts'])) : ?>
                            <span style="display:inline-flex;align-items:center;justify-content:center;min-width:18px;height:18px;padding:0 5px;border-radius:9999px;background:#dc2626;color:#ffffff;font-size:10.5px;font-weight:700;margin-left:4px;"><?php echo (int) $elib_sub_alerts['total_alerts']; ?></span>
                        <?php endif;
                    endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
});

/* ========================================================================== */
/* 4. SIDEBAR SUB-SUBMENU (FLYOUT + ACCORDION) & PENCARIAN SIDEBAR WP-ADMIN   */
/* ========================================================================== */
add_action('admin_head', function() {
    ?>
    <style id="ppb-admin-shadcn-tokens-css">
        :root {
            --shadcn-bg: #ffffff;
            --shadcn-surface: #fafafa;
            --shadcn-fg: #09090b;
            --shadcn-foreground: #09090b;
            --shadcn-card: #ffffff;
            --shadcn-card-fg: #09090b;
            --shadcn-muted: #f4f4f5;
            --shadcn-muted-fg: #71717a;
            --shadcn-muted-foreground: #71717a;
            --shadcn-secondary: #f4f4f5;
            --shadcn-secondary-foreground: #18181b;
            --shadcn-border: #e4e4e7;
            --shadcn-input: #e4e4e7;
            --shadcn-primary: #0D3B22;
            --shadcn-primary-fg: #ffffff;
            --shadcn-accent: #f4f4f5;
            --shadcn-accent-fg: #18181b;
            --shadcn-gold: #F5B82E;
            --shadcn-destructive: #dc2626;
            --shadcn-destructive-fg: #ffffff;
            --shadcn-success: #15803d;
            --shadcn-warning: #d97706;
            --shadcn-info: #0284c7;
            --shadcn-ring: #0D3B22;
            --shadcn-radius: 0.5rem;
            --shadcn-radius-sm: 0.375rem;
            --shadcn-radius-md: 0.5rem;
            --shadcn-container-max: 100%;
            --shadcn-shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
        }

        /* Global Scoped shadcn/ui Skin on Portal Admin Screens */
        body.ppb-shadcn-admin #wpcontent,
        body.ppb-shadcn-admin #wpbody {
            background-color: var(--shadcn-surface);
            font-family: 'Inter', 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        body.ppb-shadcn-admin:not(.block-editor-page) #wpbody-content {
            padding-right: 20px !important;
            box-sizing: border-box !important;
            overflow-x: clip;
        }
        @media screen and (max-width: 782px) {
            body.ppb-shadcn-admin:not(.block-editor-page) #wpbody-content {
                padding-right: 10px !important;
            }
        }
        body.ppb-shadcn-admin:not(.block-editor-page) #screen-meta-links {
            margin-right: 0;
        }
        body.ppb-shadcn-admin:not(.block-editor-page) #wpbody-content > .wrap {
            width: auto;
            max-width: var(--shadcn-container-max, 100%);
            margin: 14px 0 28px;
            box-sizing: border-box;
        }
        body.ppb-shadcn-admin:not(.block-editor-page) #wpbody-content > .notice,
        body.ppb-shadcn-admin:not(.block-editor-page) #wpbody-content > .updated,
        body.ppb-shadcn-admin:not(.block-editor-page) #wpbody-content > .error,
        body.ppb-shadcn-admin:not(.block-editor-page) #wpbody-content > .ppb-cpt-excel-banner {
            width: auto;
            max-width: var(--shadcn-container-max, 100%);
            margin-left: 0;
            margin-right: 0;
            box-sizing: border-box;
        }
        body.ppb-shadcn-admin:not(.block-editor-page) #wpbody-content .wrap > .notice,
        body.ppb-shadcn-admin:not(.block-editor-page) #wpbody-content .wrap > .updated,
        body.ppb-shadcn-admin:not(.block-editor-page) #wpbody-content .wrap > .error {
            margin-left: 0;
            margin-right: 0;
            box-sizing: border-box;
        }
        body.ppb-shadcn-admin #wpbody-content .wrap {
            color: var(--shadcn-fg);
            font-family: 'Inter', 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        }
        body.ppb-shadcn-admin #wpbody-content .wrap h1,
        body.ppb-shadcn-admin #wpbody-content .wrap h2,
        body.ppb-shadcn-admin #wpbody-content .wrap h3 {
            color: var(--shadcn-fg);
            letter-spacing: -0.015em;
        }
        body.ppb-shadcn-admin #wpbody-content .wrap input[type="text"]:not(.wp-editor-area),
        body.ppb-shadcn-admin #wpbody-content .wrap input[type="url"]:not(.wp-editor-area),
        body.ppb-shadcn-admin #wpbody-content .wrap input[type="number"]:not(.wp-editor-area),
        body.ppb-shadcn-admin #wpbody-content .wrap input[type="search"]:not(.wp-editor-area),
        body.ppb-shadcn-admin #wpbody-content .wrap input[type="email"]:not(.wp-editor-area),
        body.ppb-shadcn-admin #wpbody-content .wrap select,
        body.ppb-shadcn-admin #wpbody-content .wrap textarea:not(.wp-editor-area) {
            border: 1px solid var(--shadcn-input);
            border-radius: calc(var(--shadcn-radius) - 2px);
            background-color: var(--shadcn-bg);
            color: var(--shadcn-fg);
            font-size: 13px;
            box-shadow: var(--shadcn-shadow-sm);
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        body.ppb-shadcn-admin #wpbody-content .wrap input[type="text"]:not(.wp-editor-area),
        body.ppb-shadcn-admin #wpbody-content .wrap input[type="url"]:not(.wp-editor-area),
        body.ppb-shadcn-admin #wpbody-content .wrap input[type="number"]:not(.wp-editor-area),
        body.ppb-shadcn-admin #wpbody-content .wrap input[type="search"]:not(.wp-editor-area),
        body.ppb-shadcn-admin #wpbody-content .wrap input[type="email"]:not(.wp-editor-area),
        body.ppb-shadcn-admin #wpbody-content .wrap select {
            min-height: 36px;
        }
        body.ppb-shadcn-admin #wpbody-content .wrap input[type="text"]:not(.wp-editor-area):focus,
        body.ppb-shadcn-admin #wpbody-content .wrap input[type="url"]:not(.wp-editor-area):focus,
        body.ppb-shadcn-admin #wpbody-content .wrap input[type="number"]:not(.wp-editor-area):focus,
        body.ppb-shadcn-admin #wpbody-content .wrap input[type="search"]:not(.wp-editor-area):focus,
        body.ppb-shadcn-admin #wpbody-content .wrap input[type="email"]:not(.wp-editor-area):focus,
        body.ppb-shadcn-admin #wpbody-content .wrap select:focus,
        body.ppb-shadcn-admin #wpbody-content .wrap textarea:not(.wp-editor-area):focus {
            outline: none;
            border-color: var(--shadcn-ring);
            box-shadow: 0 0 0 2px #ffffff, 0 0 0 4px rgba(13, 59, 34, 0.22);
        }
        body.ppb-shadcn-admin #wpbody-content .wrap .button {
            border-radius: calc(var(--shadcn-radius) - 2px);
            font-weight: 500;
            font-size: 13px;
            min-height: 34px;
            line-height: 32px;
            padding: 0 12px;
            border-color: var(--shadcn-border);
            color: var(--shadcn-fg);
            background: var(--shadcn-bg);
            box-shadow: var(--shadcn-shadow-sm);
            transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        }
        body.ppb-shadcn-admin #wpbody-content .wrap .button:hover {
            background: var(--shadcn-accent);
            border-color: #d4d4d8;
            color: var(--shadcn-accent-fg);
        }
        body.ppb-shadcn-admin #wpbody-content .wrap .button-primary {
            background: var(--shadcn-primary);
            border-color: var(--shadcn-primary);
            color: var(--shadcn-primary-fg);
            font-weight: 600;
        }
        body.ppb-shadcn-admin #wpbody-content .wrap .button-primary:hover {
            background: #14532d;
            border-color: #14532d;
            color: var(--shadcn-primary-fg);
        }
        body.ppb-shadcn-admin #wpbody-content .wrap .button-small {
            min-height: 28px;
            line-height: 26px;
            padding: 0 10px;
            font-size: 12px;
        }
        body.ppb-shadcn-admin #wpbody-content .wrap table.wp-list-table,
        body.ppb-shadcn-admin #wpbody-content .wrap table.widefat {
            border: 1px solid var(--shadcn-border);
            border-radius: var(--shadcn-radius);
            overflow: hidden;
            box-shadow: var(--shadcn-shadow-sm);
            background: var(--shadcn-card);
        }
        body.ppb-shadcn-admin #wpbody-content .wrap table.wp-list-table thead th,
        body.ppb-shadcn-admin #wpbody-content .wrap table.wp-list-table tfoot th,
        body.ppb-shadcn-admin #wpbody-content .wrap table.widefat thead th {
            background: var(--shadcn-surface);
            border-bottom: 1px solid var(--shadcn-border);
            color: var(--shadcn-muted-fg);
            font-size: 12px;
            font-weight: 600;
        }
        body.ppb-shadcn-admin #wpbody-content .wrap table.striped > tbody > :nth-child(odd) {
            background-color: var(--shadcn-card);
        }
        body.ppb-shadcn-admin #wpbody-content .wrap table.wp-list-table tbody tr:hover,
        body.ppb-shadcn-admin #wpbody-content .wrap table.widefat tbody tr:hover {
            background-color: var(--shadcn-muted);
        }
        body.ppb-shadcn-admin #wpbody-content .wrap .postbox {
            border: 1px solid var(--shadcn-border);
            border-radius: var(--shadcn-radius);
            box-shadow: var(--shadcn-shadow-sm);
            background: var(--shadcn-card);
        }
        body.ppb-shadcn-admin #wpbody-content .wrap .postbox .postbox-header {
            border-bottom: 1px solid var(--shadcn-border);
        }
        body.ppb-shadcn-admin #wpbody-content .wrap .notice {
            border-radius: var(--shadcn-radius);
            border-top: 1px solid var(--shadcn-border);
            border-right: 1px solid var(--shadcn-border);
            border-bottom: 1px solid var(--shadcn-border);
            box-shadow: var(--shadcn-shadow-sm);
            background: var(--shadcn-card);
        }
        body.ppb-shadcn-admin #wpbody-content .wrap .nav-tab-wrapper {
            display: inline-flex;
            flex-wrap: wrap;
            gap: 4px;
            background: var(--shadcn-muted);
            border: 1px solid var(--shadcn-border);
            padding: 4px;
            border-radius: var(--shadcn-radius);
            margin-bottom: 18px;
        }
        body.ppb-shadcn-admin #wpbody-content .wrap .nav-tab-wrapper .nav-tab {
            float: none;
            margin: 0;
            border: none;
            border-radius: calc(var(--shadcn-radius) - 2px);
            background: transparent;
            color: var(--shadcn-muted-fg);
            font-size: 13px;
            font-weight: 500;
            padding: 6px 12px;
            line-height: 1.3;
            transition: background-color 0.15s ease, color 0.15s ease, box-shadow 0.15s ease;
        }
        body.ppb-shadcn-admin #wpbody-content .wrap .nav-tab-wrapper .nav-tab:hover {
            color: var(--shadcn-fg);
            background: transparent;
        }
        body.ppb-shadcn-admin #wpbody-content .wrap .nav-tab-wrapper .nav-tab-active,
        body.ppb-shadcn-admin #wpbody-content .wrap .nav-tab-wrapper .nav-tab-active:hover {
            background: var(--shadcn-bg) !important;
            color: var(--shadcn-fg) !important;
            font-weight: 600;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08);
        }
        body.ppb-shadcn-admin #wpbody-content .wrap .form-table tr {
            border-bottom: 1px solid var(--shadcn-border);
        }
        body.ppb-shadcn-admin #wpbody-content .wrap .form-table tr:last-child {
            border-bottom: none;
        }
        body.ppb-shadcn-admin #wpbody-content .wrap .form-table th {
            font-size: 13px;
            font-weight: 600;
            color: var(--shadcn-fg);
            padding: 14px 16px 14px 0;
        }
        body.ppb-shadcn-admin .postbox .inside input[type="text"]:not(.wp-editor-area),
        body.ppb-shadcn-admin .postbox .inside input[type="url"]:not(.wp-editor-area),
        body.ppb-shadcn-admin .postbox .inside input[type="number"]:not(.wp-editor-area),
        body.ppb-shadcn-admin .postbox .inside input[type="date"]:not(.wp-editor-area),
        body.ppb-shadcn-admin .postbox .inside input[type="time"]:not(.wp-editor-area),
        body.ppb-shadcn-admin .postbox .inside input[type="email"]:not(.wp-editor-area),
        body.ppb-shadcn-admin .postbox .inside select,
        body.ppb-shadcn-admin .postbox .inside textarea:not(.wp-editor-area) {
            border: 1px solid var(--shadcn-input);
            border-radius: calc(var(--shadcn-radius) - 2px);
            background-color: var(--shadcn-bg);
            color: var(--shadcn-fg);
            font-size: 13px;
            box-shadow: var(--shadcn-shadow-sm);
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        body.ppb-shadcn-admin .postbox .inside input[type="text"]:not(.wp-editor-area),
        body.ppb-shadcn-admin .postbox .inside input[type="url"]:not(.wp-editor-area),
        body.ppb-shadcn-admin .postbox .inside input[type="number"]:not(.wp-editor-area),
        body.ppb-shadcn-admin .postbox .inside input[type="date"]:not(.wp-editor-area),
        body.ppb-shadcn-admin .postbox .inside input[type="time"]:not(.wp-editor-area),
        body.ppb-shadcn-admin .postbox .inside input[type="email"]:not(.wp-editor-area),
        body.ppb-shadcn-admin .postbox .inside select {
            min-height: 36px;
        }
        body.ppb-shadcn-admin .postbox .inside input:focus,
        body.ppb-shadcn-admin .postbox .inside select:focus,
        body.ppb-shadcn-admin .postbox .inside textarea:not(.wp-editor-area):focus {
            outline: none;
            border-color: var(--shadcn-ring);
            box-shadow: 0 0 0 2px #ffffff, 0 0 0 4px rgba(13, 59, 34, 0.22);
        }
        body.ppb-shadcn-admin .postbox .inside .ppb-form-row label,
        body.ppb-shadcn-admin .postbox .inside .ppb-form-group label,
        body.ppb-shadcn-admin .postbox .inside .ppb-jadwal-field label {
            font-size: 12.5px;
            font-weight: 600;
            color: var(--shadcn-fg);
        }

        /* Scoped shadcn/ui Admin Primitives */
        .wrap.ppb-sc-wrap,
        .ppb-sc-wrap {
            width: auto;
            max-width: var(--shadcn-container-max, 100%);
            margin: 16px 0 28px;
            box-sizing: border-box;
            color: var(--shadcn-fg);
            font-family: 'Inter', 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        .ppb-sc-card {
            background: var(--shadcn-card);
            color: var(--shadcn-card-fg);
            border: 1px solid var(--shadcn-border);
            border-radius: var(--shadcn-radius);
            box-shadow: var(--shadcn-shadow-sm);
        }
        .ppb-sc-card-header {
            padding: 18px 22px 14px;
            border-bottom: 1px solid var(--shadcn-border);
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }
        .ppb-sc-card-title {
            margin: 0;
            font-size: 16px;
            font-weight: 600;
            line-height: 1.3;
            letter-spacing: -0.01em;
            color: var(--shadcn-fg);
        }
        .ppb-sc-card-desc {
            margin: 4px 0 0;
            font-size: 13px;
            line-height: 1.5;
            color: var(--shadcn-muted-fg);
        }
        .ppb-sc-card-body {
            padding: 18px 22px;
        }
        .ppb-sc-card-footer {
            padding: 14px 22px;
            border-top: 1px solid var(--shadcn-border);
            background: var(--shadcn-surface);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }
        .ppb-sc-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .ppb-sc-label,
        .ppb-sc-field-label {
            font-size: 12.5px;
            font-weight: 600;
            line-height: 1.3;
            color: var(--shadcn-fg);
        }
        .ppb-sc-hint,
        .ppb-sc-field-desc {
            font-size: 12px;
            line-height: 1.45;
            color: var(--shadcn-muted-fg);
            margin: 0;
        }
        .ppb-sc-muted {
            color: var(--shadcn-muted-fg);
        }
        .ppb-sc-divider {
            height: 1px;
            background: var(--shadcn-border);
            margin: 4px 0;
            border: 0;
        }
        .ppb-sc-subcard {
            background: var(--shadcn-surface);
            border: 1px solid var(--shadcn-border);
            border-radius: calc(var(--shadcn-radius) - 2px);
            padding: 14px 16px;
        }
        .ppb-sc-chip-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .ppb-sc-chip {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 7px 12px;
            border: 1px solid var(--shadcn-border);
            border-radius: calc(var(--shadcn-radius) - 2px);
            background: var(--shadcn-surface);
            color: var(--shadcn-fg);
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
        }
        .ppb-sc-chip input:checked + span {
            color: var(--shadcn-primary);
            font-weight: 700;
        }
        .ppb-sc-input,
        .ppb-sc-select,
        .ppb-sc-textarea {
            width: 100%;
            border: 1px solid var(--shadcn-input) !important;
            border-radius: calc(var(--shadcn-radius) - 2px) !important;
            background: var(--shadcn-bg) !important;
            color: var(--shadcn-fg) !important;
            font-size: 13px !important;
            line-height: 1.4 !important;
            padding: 7px 11px !important;
            box-shadow: var(--shadcn-shadow-sm) !important;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
            box-sizing: border-box;
        }
        .ppb-sc-input,
        .ppb-sc-select {
            min-height: 36px !important;
        }
        .ppb-sc-input:focus,
        .ppb-sc-select:focus,
        .ppb-sc-textarea:focus {
            outline: none !important;
            border-color: var(--shadcn-ring) !important;
            box-shadow: 0 0 0 2px #ffffff, 0 0 0 4px rgba(13, 59, 34, 0.25) !important;
        }
        .ppb-sc-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            min-height: 36px;
            padding: 7px 14px;
            border-radius: calc(var(--shadcn-radius) - 2px);
            font-size: 13px;
            font-weight: 500;
            line-height: 1.2;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
            transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
        }
        .ppb-sc-btn-sm {
            min-height: 30px;
            padding: 5px 11px;
            font-size: 12px;
        }
        .ppb-sc-btn-icon {
            width: 28px;
            height: 28px;
            min-height: 28px;
            padding: 0;
            font-size: 13px;
            line-height: 1;
        }
        .ppb-sc-btn-primary {
            background: var(--shadcn-primary);
            color: var(--shadcn-primary-fg) !important;
            border-color: var(--shadcn-primary);
            font-weight: 600;
        }
        .ppb-sc-btn-primary:hover {
            background: #14532d;
            color: var(--shadcn-primary-fg) !important;
        }
        .ppb-sc-btn-gold {
            background: var(--shadcn-gold);
            color: var(--shadcn-primary) !important;
            border-color: var(--shadcn-gold);
            font-weight: 600;
        }
        .ppb-sc-btn-gold:hover {
            background: #eab308;
            color: var(--shadcn-primary) !important;
        }
        .ppb-sc-btn-outline {
            background: var(--shadcn-bg);
            color: var(--shadcn-fg) !important;
            border-color: var(--shadcn-border);
            box-shadow: var(--shadcn-shadow-sm);
        }
        .ppb-sc-btn-outline:hover {
            background: var(--shadcn-accent);
            color: var(--shadcn-accent-fg) !important;
        }
        .ppb-sc-btn-ghost {
            background: transparent;
            color: var(--shadcn-muted-fg) !important;
            border-color: transparent;
        }
        .ppb-sc-btn-ghost:hover {
            background: var(--shadcn-accent);
            color: var(--shadcn-fg) !important;
        }
        .ppb-sc-btn-secondary {
            background: var(--shadcn-secondary);
            color: var(--shadcn-secondary-foreground) !important;
            border-color: var(--shadcn-border);
        }
        .ppb-sc-btn-secondary:hover {
            background: var(--shadcn-muted);
            color: var(--shadcn-fg) !important;
        }
        .ppb-sc-btn-destructive,
        .ppb-sc-btn-danger {
            background: #fef2f2;
            color: var(--shadcn-destructive) !important;
            border-color: #fecaca;
        }
        .ppb-sc-btn-destructive:hover,
        .ppb-sc-btn-danger:hover {
            background: var(--shadcn-destructive);
            color: var(--shadcn-destructive-fg) !important;
        }
        .ppb-sc-badge,
        .ppb-sc-badge-default,
        .ppb-sc-badge-secondary,
        .ppb-sc-badge-outline,
        .ppb-sc-badge-success,
        .ppb-sc-badge-warning,
        .ppb-sc-badge-destructive,
        .ppb-sc-badge-danger,
        .ppb-sc-badge-info,
        .ppb-sc-badge-purple {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 2px 8px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 600;
            line-height: 1.4;
            border: 1px solid transparent;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }
        .ppb-sc-badge-default {
            background: var(--shadcn-primary);
            color: var(--shadcn-primary-fg);
        }
        .ppb-sc-badge-secondary {
            background: var(--shadcn-muted);
            color: var(--shadcn-fg);
            border-color: var(--shadcn-border);
        }
        .ppb-sc-badge-outline {
            background: transparent;
            color: var(--shadcn-fg);
            border-color: var(--shadcn-border);
        }
        .ppb-sc-badge-success {
            background: #dcfce7;
            color: #166534;
            border-color: #bbf7d0;
        }
        .ppb-sc-badge-warning {
            background: #fef3c7;
            color: #92400e;
            border-color: #fde68a;
        }
        .ppb-sc-badge-destructive,
        .ppb-sc-badge-danger {
            background: #fee2e2;
            color: #991b1b;
            border-color: #fecaca;
        }
        .ppb-sc-badge-info {
            background: #e0f2fe;
            color: #075985;
            border-color: #bae6fd;
        }
        .ppb-sc-badge-purple {
            background: #ede9fe;
            color: #5b21b6;
            border-color: #ddd6fe;
        }
        .ppb-sc-mono {
            font-family: 'IBM Plex Mono', ui-monospace, SFMono-Regular, Menlo, monospace !important;
        }
        /* Page Header & KPI Cards */
        .ppb-sc-page-header {
            background: var(--shadcn-card);
            border: 1px solid var(--shadcn-border);
            border-radius: var(--shadcn-radius);
            padding: 20px 24px;
            margin-bottom: 18px;
            box-shadow: var(--shadcn-shadow-sm);
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }
        .ppb-sc-page-kicker {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: var(--shadcn-muted);
            border: 1px solid var(--shadcn-border);
            color: var(--shadcn-primary);
            padding: 2px 10px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 600;
            margin-bottom: 8px;
        }
        .ppb-sc-page-title {
            margin: 0 0 6px !important;
            font-size: 22px !important;
            font-weight: 700 !important;
            line-height: 1.25 !important;
            letter-spacing: -0.02em !important;
            color: var(--shadcn-fg) !important;
        }
        .ppb-sc-page-desc {
            margin: 0;
            font-size: 13px;
            line-height: 1.55;
            color: var(--shadcn-muted-fg);
            max-width: 760px;
        }
        .ppb-sc-page-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .ppb-sc-kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 12px;
            margin-bottom: 18px;
        }
        .ppb-sc-kpi-card {
            background: var(--shadcn-card);
            border: 1px solid var(--shadcn-border);
            border-radius: var(--shadcn-radius);
            padding: 16px 18px;
            box-shadow: var(--shadcn-shadow-sm);
        }
        .ppb-sc-kpi-card.is-primary {
            background: var(--shadcn-primary);
            border-color: var(--shadcn-primary);
            color: #ffffff;
        }
        .ppb-sc-kpi-label {
            display: block;
            font-size: 11.5px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--shadcn-muted-fg);
        }
        .ppb-sc-kpi-card.is-primary .ppb-sc-kpi-label {
            color: var(--shadcn-gold);
        }
        .ppb-sc-kpi-value {
            display: block;
            font-size: 26px;
            font-weight: 700;
            line-height: 1.2;
            color: var(--shadcn-fg);
            margin-top: 4px;
            font-variant-numeric: tabular-nums;
            letter-spacing: -0.02em;
        }
        .ppb-sc-kpi-card.is-primary .ppb-sc-kpi-value {
            color: #ffffff;
        }
        .ppb-sc-kpi-sub {
            display: block;
            font-size: 12px;
            color: var(--shadcn-muted-fg);
            margin-top: 4px;
        }
        .ppb-sc-kpi-card.is-primary .ppb-sc-kpi-sub {
            color: rgba(255, 255, 255, 0.85);
        }
        /* Layouts, Toolbars, Tables, Callouts */
        .ppb-sc-grid-2 {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 14px;
        }
        .ppb-sc-grid-3 {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 14px;
        }
        .ppb-sc-grid-4 {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
            gap: 12px;
        }
        .ppb-sc-stack {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }
        .ppb-sc-toolbar {
            background: var(--shadcn-card);
            border: 1px solid var(--shadcn-border);
            border-radius: var(--shadcn-radius);
            padding: 12px 16px;
            margin-bottom: 14px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            box-shadow: var(--shadcn-shadow-sm);
        }
        .ppb-sc-table-wrap {
            background: var(--shadcn-card);
            border: 1px solid var(--shadcn-border);
            border-radius: var(--shadcn-radius);
            overflow-x: auto;
            box-shadow: var(--shadcn-shadow-sm);
        }
        .ppb-sc-empty-state {
            background: var(--shadcn-surface);
            border: 1px dashed var(--shadcn-border);
            border-radius: var(--shadcn-radius);
            padding: 28px 20px;
            text-align: center;
            font-size: 13px;
            color: var(--shadcn-muted-fg);
        }
        .ppb-sc-callout {
            background: var(--shadcn-surface);
            border: 1px solid var(--shadcn-border);
            border-left: 3px solid var(--shadcn-primary);
            border-radius: var(--shadcn-radius);
            padding: 12px 16px;
            font-size: 13px;
            line-height: 1.5;
            color: var(--shadcn-fg);
        }
        .ppb-sc-callout-warning {
            background: #fffbeb;
            border-color: #fde68a;
            border-left-color: #d97706;
            color: #92400e;
        }
        .ppb-sc-callout-destructive {
            background: #fef2f2;
            border-color: #fecaca;
            border-left-color: var(--shadcn-destructive);
            color: #991b1b;
        }
        .ppb-sc-add-box {
            background: var(--shadcn-surface);
            border: 1px dashed var(--shadcn-border);
            border-radius: var(--shadcn-radius);
            padding: 16px;
        }
        .ppb-sc-delete-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 9999px;
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: var(--shadcn-destructive);
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
        }
        /* Tabs */
        .ppb-sc-tabs-list {
            display: inline-flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 4px;
            background: var(--shadcn-muted);
            border: 1px solid var(--shadcn-border);
            padding: 4px;
            border-radius: var(--shadcn-radius);
            margin-bottom: 16px;
        }
        .ppb-sc-tab-trigger {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: calc(var(--shadcn-radius) - 2px);
            font-size: 13px;
            font-weight: 500;
            color: var(--shadcn-muted-fg) !important;
            background: transparent;
            border: none;
            cursor: pointer;
            line-height: 1.3;
            text-decoration: none !important;
            transition: background-color 0.15s ease, color 0.15s ease, box-shadow 0.15s ease;
        }
        .ppb-sc-tab-trigger:hover {
            color: var(--shadcn-fg) !important;
        }
        .ppb-sc-tab-trigger.is-active {
            background: var(--shadcn-bg);
            color: var(--shadcn-fg) !important;
            font-weight: 600;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08);
        }
        .ppb-sc-tab-panel {
            display: none;
        }
        .ppb-sc-tab-panel.is-active {
            display: block;
        }
        /* Accordion & Collapsible Cards */
        .ppb-sc-accordion-item {
            background: var(--shadcn-card);
            border: 1px solid var(--shadcn-border);
            border-radius: var(--shadcn-radius);
            box-shadow: var(--shadcn-shadow-sm);
            overflow: hidden;
        }
        .ppb-sc-accordion-header {
            padding: 12px 16px;
            background: var(--shadcn-bg);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }
        .ppb-sc-accordion-header:hover {
            background: var(--shadcn-surface);
        }
        .ppb-sc-accordion-body {
            padding: 18px 20px;
            border-top: 1px solid var(--shadcn-border);
            background: var(--shadcn-bg);
        }
        details.ppb-sc-accordion-card {
            background: var(--shadcn-card);
            border: 1px solid var(--shadcn-border);
            border-radius: var(--shadcn-radius);
            box-shadow: var(--shadcn-shadow-sm);
            overflow: hidden;
        }
        details.ppb-sc-accordion-card > summary {
            list-style: none;
            padding: 12px 16px;
            background: var(--shadcn-bg);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            cursor: pointer;
            user-select: none;
            transition: background-color 0.15s ease;
        }
        details.ppb-sc-accordion-card > summary::-webkit-details-marker {
            display: none;
        }
        details.ppb-sc-accordion-card > summary:hover {
            background: var(--shadcn-surface);
        }
        .ppb-sc-accordion-card-left {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            min-width: 0;
        }
        .ppb-sc-accordion-card-right {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }
        details.ppb-sc-accordion-card > summary::after {
            content: '▸';
            font-size: 12px;
            color: var(--shadcn-muted-fg);
            transition: transform 0.15s ease;
            margin-left: 4px;
            flex-shrink: 0;
        }
        details.ppb-sc-accordion-card[open] > summary {
            background: var(--shadcn-surface);
            border-bottom: 1px solid var(--shadcn-border);
        }
        details.ppb-sc-accordion-card[open] > summary::after {
            transform: rotate(90deg);
        }
        .ppb-sc-accordion-card-body {
            padding: 16px 18px;
            background: var(--shadcn-bg);
        }
        details.ppb-sc-sub-accordion {
            border: 1px solid var(--shadcn-border);
            border-radius: calc(var(--shadcn-radius) - 2px);
            background: var(--shadcn-surface);
            overflow: hidden;
        }
        details.ppb-sc-sub-accordion > summary {
            list-style: none;
            padding: 10px 14px;
            font-size: 13px;
            font-weight: 600;
            color: var(--shadcn-fg);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            user-select: none;
        }
        details.ppb-sc-sub-accordion > summary::-webkit-details-marker {
            display: none;
        }
        details.ppb-sc-sub-accordion > summary::after {
            content: '▸';
            font-size: 12px;
            color: var(--shadcn-muted-fg);
            transition: transform 0.15s ease;
        }
        details.ppb-sc-sub-accordion[open] > summary {
            border-bottom: 1px solid var(--shadcn-border);
            background: var(--shadcn-bg);
        }
        details.ppb-sc-sub-accordion[open] > summary::after {
            transform: rotate(90deg);
        }
        .ppb-sc-sub-accordion-body {
            padding: 14px 16px;
            background: var(--shadcn-bg);
        }
        /* Dialogs / Modals */
        .ppb-sc-dialog-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(9, 9, 11, 0.58);
            backdrop-filter: blur(4px);
            z-index: 99999;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .ppb-sc-dialog {
            background: var(--shadcn-card);
            color: var(--shadcn-fg);
            border: 1px solid var(--shadcn-border);
            border-radius: 12px;
            width: 100%;
            max-width: 860px;
            max-height: 92vh;
            overflow-y: auto;
            box-shadow: 0 24px 48px -12px rgba(9, 9, 11, 0.28);
            position: relative;
        }
        .ppb-sc-dialog-header {
            padding: 16px 22px;
            border-bottom: 1px solid var(--shadcn-border);
            background: var(--shadcn-surface);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            position: sticky;
            top: 0;
            z-index: 10;
        }
        .ppb-sc-dialog-title {
            margin: 0;
            font-size: 16px;
            font-weight: 700;
            line-height: 1.3;
            color: var(--shadcn-fg);
        }
        .ppb-sc-dialog-desc {
            margin: 4px 0 0;
            font-size: 12.5px;
            line-height: 1.45;
            color: var(--shadcn-muted-fg);
        }
        .ppb-sc-dialog-body {
            padding: 20px 22px;
        }
        .ppb-sc-dialog-footer {
            padding: 14px 22px;
            border-top: 1px solid var(--shadcn-border);
            background: var(--shadcn-surface);
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 10px;
            position: sticky;
            bottom: 0;
            z-index: 10;
        }
        .ppb-sc-dialog-close {
            width: 32px;
            height: 32px;
            border-radius: calc(var(--shadcn-radius) - 2px);
            border: 1px solid var(--shadcn-border);
            background: var(--shadcn-bg);
            color: var(--shadcn-muted-fg);
            font-size: 18px;
            line-height: 1;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .ppb-sc-dialog-close:hover {
            background: var(--shadcn-muted);
            color: var(--shadcn-fg);
        }
        /* Toggle Switch */
        .ppb-sc-switch {
            position: relative;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            user-select: none;
            font-size: 12px;
            font-weight: 500;
            color: var(--shadcn-fg);
        }
        .ppb-sc-switch input {
            position: absolute;
            opacity: 0;
            width: 0;
            height: 0;
            margin: 0;
        }
        .ppb-sc-switch-track {
            position: relative;
            display: inline-block;
            width: 36px;
            height: 20px;
            background: #e4e4e7;
            border-radius: 9999px;
            transition: background-color 0.15s ease;
            flex-shrink: 0;
        }
        .ppb-sc-switch-track::after {
            content: '';
            position: absolute;
            top: 2px;
            left: 2px;
            width: 16px;
            height: 16px;
            border-radius: 9999px;
            background: #ffffff;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
            transition: transform 0.15s ease;
        }
        .ppb-sc-switch input:checked + .ppb-sc-switch-track {
            background: var(--shadcn-primary);
        }
        .ppb-sc-switch input:checked + .ppb-sc-switch-track::after {
            transform: translateX(16px);
        }
        .ppb-sc-switch input:focus-visible + .ppb-sc-switch-track {
            box-shadow: 0 0 0 2px #ffffff, 0 0 0 4px var(--shadcn-ring);
        }
        .ppb-sc-switch-row {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 12px 14px;
            background: var(--shadcn-surface);
            border: 1px solid var(--shadcn-border);
            border-radius: calc(var(--shadcn-radius) - 2px);
            cursor: pointer;
        }
        .ppb-sc-switch-label {
            font-size: 13px;
            font-weight: 600;
            color: var(--shadcn-fg);
            line-height: 1.4;
        }
        /* Sortable helpers */
        .ppb-sc-sortable-placeholder {
            border: 2px dashed #a1a1aa;
            background: var(--shadcn-muted);
            border-radius: var(--shadcn-radius);
            min-height: 56px;
        }
        .ui-sortable-helper {
            box-shadow: 0 12px 28px rgba(9, 9, 11, 0.14) !important;
        }
        .ppb-sc-sticky-bar {
            position: sticky;
            bottom: 16px;
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(8px);
            color: var(--shadcn-fg);
            border: 1px solid var(--shadcn-border);
            border-radius: var(--shadcn-radius);
            padding: 12px 18px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
            box-shadow: 0 8px 24px -4px rgba(9, 9, 11, 0.12);
            z-index: 99;
        }
    </style>
    <style id="ppb-portal-menu-organizer-css">
        /* Sembunyikan item anak datar di sidebar agar hanya 8 Kategori Induk yang tampil */
        #toplevel_page_ppb-portal-hub .wp-submenu > li > a[href*="page=ppb-unit-registry"],
        #toplevel_page_ppb-portal-hub .wp-submenu > li > a[href*="page=bk-pengaturan-beranda"],
        #toplevel_page_ppb-portal-hub .wp-submenu > li > a[href*="page=ppb-mata-kuliah-manager"],
        #toplevel_page_ppb-portal-hub .wp-submenu > li > a[href*="post_type=ppb_jadwal"],
        #toplevel_page_ppb-portal-hub .wp-submenu > li > a[href*="page=ppb-elibrary-manager"],
        #toplevel_page_ppb-portal-hub .wp-submenu > li > a[href*="post_type=ppb_dokumen"],
        #toplevel_page_ppb-portal-hub .wp-submenu > li > a[href*="page=ppb-survei-manager"],
        #toplevel_page_ppb-portal-hub .wp-submenu > li > a[href*="page=ppb-master-mahasiswa"],
        #toplevel_page_ppb-portal-hub .wp-submenu > li > a[href*="post_type=ppb_prestasi"],
        #toplevel_page_ppb-portal-hub .wp-submenu > li > a[href*="post_type=ppb_karya"],
        #toplevel_page_ppb-portal-hub .wp-submenu > li > a[href*="post_type=ppb_inventaris_lab"],
        #toplevel_page_ppb-portal-hub .wp-submenu > li > a[href*="post_type=ppb_template_dok"],
        #toplevel_page_ppb-portal-hub .wp-submenu > li > a[href*="post_type=ppb_alur_sop"],
        #toplevel_page_ppb-portal-hub .wp-submenu > li > a[href*="page=ppb-excel-import"],
        #toplevel_page_ppb-portal-hub .wp-submenu > li > a[href="nav-menus.php"],
        #toplevel_page_ppb-portal-hub .wp-submenu > li > a[href*="page=ppb-mega-menu-manager"],
        #toplevel_page_ppb-portal-hub .wp-submenu > li > a[href*="page=wfie-settings"] {
            display: none !important;
        }

        /* Kotak pencarian cepat di dalam sidebar Portal PPB FIP */
        .ppb-sidebar-search-li {
            padding: 6px 10px 8px !important;
            margin: 0 !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            list-style: none;
        }
        .ppb-sidebar-search-input {
            width: 100% !important;
            background: rgba(255, 255, 255, 0.1) !important;
            border: 1px solid rgba(245, 184, 46, 0.45) !important;
            border-radius: 6px !important;
            color: #ffffff !important;
            font-size: 11.5px !important;
            padding: 5px 8px !important;
            line-height: 1.4 !important;
            box-sizing: border-box !important;
        }
        .ppb-sidebar-search-input::placeholder {
            color: rgba(255, 255, 255, 0.65) !important;
        }
        .ppb-sidebar-search-input:focus {
            background: rgba(13, 59, 34, 0.95) !important;
            border-color: #F5B82E !important;
            outline: none !important;
            box-shadow: 0 0 0 1px #F5B82E !important;
        }

        /* Item Induk Kategori di Sidebar */
        #toplevel_page_ppb-portal-hub .wp-submenu > li.ppb-cat-parent {
            position: relative !important;
        }
        #toplevel_page_ppb-portal-hub .wp-submenu > li.ppb-cat-parent > a {
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            gap: 4px !important;
            padding-right: 8px !important;
            font-weight: 500 !important;
        }
        #toplevel_page_ppb-portal-hub .wp-submenu > li.ppb-cat-parent.ppb-cat-active > a {
            color: #F5B82E !important;
            font-weight: 700 !important;
            background: rgba(245, 184, 46, 0.12) !important;
        }
        .ppb-sub-toggle-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 20px;
            height: 20px;
            border-radius: 4px;
            font-size: 10px;
            color: rgba(255, 255, 255, 0.7);
            background: rgba(255, 255, 255, 0.08);
            cursor: pointer;
            flex-shrink: 0;
            transition: all 0.15s ease;
        }
        .ppb-sub-toggle-btn:hover {
            background: #F5B82E;
            color: #0D3B22;
        }
        li.ppb-cat-open > a .ppb-sub-toggle-btn {
            transform: rotate(90deg);
            background: rgba(245, 184, 46, 0.25);
            color: #F5B82E;
        }

        /* Sub-Submenu Accordion (di dalam sidebar) & Flyout (saat hover di desktop) */
        ul.ppb-sub-submenu {
            display: none;
            margin: 2px 0 6px 0 !important;
            padding: 4px 0 4px 12px !important;
            background: rgba(0, 0, 0, 0.24) !important;
            border-left: 2px solid #F5B82E !important;
            list-style: none !important;
        }
        li.ppb-cat-open > ul.ppb-sub-submenu {
            display: block !important;
        }
        /* Flyout Sub-Submenu saat kursor diarahkan (jika belum sedang terbuka inline) */
        @media screen and (min-width: 783px) {
            #toplevel_page_ppb-portal-hub .wp-submenu > li.ppb-cat-parent:not(.ppb-cat-open):hover > ul.ppb-sub-submenu {
                display: block !important;
                position: absolute !important;
                left: 100% !important;
                top: -4px !important;
                min-width: 245px !important;
                background: #0D3B22 !important;
                border: 1px solid rgba(245, 184, 46, 0.45) !important;
                border-left: 3px solid #F5B82E !important;
                border-radius: 0 10px 10px 0 !important;
                padding: 8px 0 !important;
                margin: 0 !important;
                box-shadow: 0 12px 28px rgba(0, 0, 0, 0.4) !important;
                z-index: 99999 !important;
            }
        }
        ul.ppb-sub-submenu > li {
            margin: 0 !important;
            padding: 0 !important;
        }
        ul.ppb-sub-submenu > li > a {
            display: block !important;
            padding: 5px 10px !important;
            font-size: 12px !important;
            line-height: 1.35 !important;
            color: rgba(255, 255, 255, 0.82) !important;
            text-decoration: none !important;
            transition: all 0.12s ease !important;
        }
        ul.ppb-sub-submenu > li > a:hover,
        ul.ppb-sub-submenu > li > a.is-current-sub {
            color: #F5B82E !important;
            background: rgba(255, 255, 255, 0.08) !important;
            font-weight: 600 !important;
        }
        .ppb-sub-flyout-header {
            display: none;
            padding: 4px 10px 6px;
            font-size: 10.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #F5B82E;
            border-bottom: 1px solid rgba(255, 255, 255, 0.12);
            margin-bottom: 4px;
        }
        @media screen and (min-width: 783px) {
            #toplevel_page_ppb-portal-hub .wp-submenu > li.ppb-cat-parent:not(.ppb-cat-open):hover .ppb-sub-flyout-header {
                display: block;
            }
        }

        /* Top Unified Sub-Navigation Bar di atas halaman admin (shadcn/ui surface) */
        .ppb-unified-topbar {
            background: var(--shadcn-card, #ffffff);
            border: 1px solid var(--shadcn-border, #e4e4e7);
            border-radius: var(--shadcn-radius, 0.5rem);
            width: auto;
            max-width: var(--shadcn-container-max, 100%);
            margin: 16px 20px 14px 0;
            padding: 12px 16px;
            box-sizing: border-box;
            box-shadow: var(--shadcn-shadow-sm, 0 1px 2px 0 rgba(0, 0, 0, 0.05));
            font-family: 'Inter', 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        @media screen and (max-width: 782px) {
            .ppb-unified-topbar {
                margin: 12px 10px 10px 0;
            }
        }
        .ppb-topbar-main {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--shadcn-border, #e4e4e7);
        }
        .ppb-topbar-left {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .ppb-topbar-brand {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            font-weight: 600;
            color: var(--shadcn-fg, #09090b) !important;
            text-decoration: none !important;
            background: var(--shadcn-muted, #f4f4f5);
            border: 1px solid var(--shadcn-border, #e4e4e7);
            padding: 5px 11px;
            border-radius: calc(var(--shadcn-radius, 0.5rem) - 2px);
            transition: background-color 0.15s ease;
        }
        .ppb-topbar-brand:hover {
            background: #e4e4e7;
        }
        .ppb-topbar-sep {
            color: var(--shadcn-muted-fg, #71717a);
            font-weight: 500;
        }
        .ppb-topbar-cat-switcher {
            position: relative;
        }
        .ppb-topbar-cat-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--shadcn-bg, #ffffff);
            color: var(--shadcn-fg, #09090b);
            border: 1px solid var(--shadcn-border, #e4e4e7);
            padding: 5px 12px;
            border-radius: calc(var(--shadcn-radius, 0.5rem) - 2px);
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            box-shadow: var(--shadcn-shadow-sm, 0 1px 2px rgba(0,0,0,0.05));
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }
        .ppb-topbar-cat-btn:hover {
            background: var(--shadcn-accent, #f4f4f5);
        }
        .ppb-topbar-cat-btn .ppb-caret {
            color: var(--shadcn-muted-fg, #71717a);
            font-size: 11px;
        }
        .ppb-topbar-cat-menu {
            display: none;
            position: absolute;
            top: calc(100% + 6px);
            left: 0;
            min-width: 270px;
            background: var(--shadcn-card, #ffffff);
            border: 1px solid var(--shadcn-border, #e4e4e7);
            border-radius: var(--shadcn-radius, 0.5rem);
            box-shadow: 0 10px 25px -5px rgba(9, 9, 11, 0.12), 0 4px 10px -2px rgba(9, 9, 11, 0.06);
            padding: 5px;
            z-index: 99999;
        }
        .ppb-topbar-cat-menu.is-open {
            display: block;
        }
        .ppb-topbar-cat-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 7px 10px;
            border-radius: calc(var(--shadcn-radius, 0.5rem) - 2px);
            text-decoration: none !important;
            color: var(--shadcn-fg, #09090b) !important;
            font-size: 12.5px;
            font-weight: 500;
        }
        .ppb-topbar-cat-item small {
            color: var(--shadcn-muted-fg, #71717a);
            font-weight: 500;
            font-size: 11px;
            font-variant-numeric: tabular-nums;
        }
        .ppb-topbar-cat-item:hover {
            background: var(--shadcn-accent, #f4f4f5);
        }
        .ppb-topbar-cat-item.is-active {
            background: var(--shadcn-muted, #f4f4f5);
            color: var(--shadcn-primary, #0D3B22) !important;
            font-weight: 600;
        }

        /* Quick Search di Topbar (shadcn Command input look) */
        .ppb-topbar-search-wrap {
            position: relative;
            min-width: 260px;
            flex: 0 1 320px;
        }
        .ppb-topbar-search-icon {
            position: absolute;
            left: 10px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 12px;
            opacity: 0.65;
            pointer-events: none;
        }
        .ppb-topbar-search-input {
            width: 100%;
            padding: 6px 12px 6px 30px !important;
            border: 1px solid var(--shadcn-input, #e4e4e7) !important;
            border-radius: calc(var(--shadcn-radius, 0.5rem) - 2px) !important;
            font-size: 12.5px !important;
            color: var(--shadcn-fg, #09090b) !important;
            background: var(--shadcn-surface, #fafafa) !important;
            box-shadow: var(--shadcn-shadow-sm, 0 1px 2px rgba(0,0,0,0.04)) !important;
        }
        .ppb-topbar-search-input:focus {
            background: var(--shadcn-bg, #ffffff) !important;
            border-color: var(--shadcn-ring, #0D3B22) !important;
            box-shadow: 0 0 0 2px #ffffff, 0 0 0 4px rgba(13, 59, 34, 0.22) !important;
            outline: none !important;
        }
        .ppb-topbar-search-results {
            position: absolute;
            top: calc(100% + 5px);
            right: 0;
            left: 0;
            background: var(--shadcn-card, #ffffff);
            border: 1px solid var(--shadcn-border, #e4e4e7);
            border-radius: var(--shadcn-radius, 0.5rem);
            box-shadow: 0 10px 25px -5px rgba(9, 9, 11, 0.14);
            max-height: 320px;
            overflow-y: auto;
            z-index: 100000;
            padding: 5px;
        }
        .ppb-search-res-item {
            display: flex;
            flex-direction: column;
            padding: 7px 10px;
            border-radius: calc(var(--shadcn-radius, 0.5rem) - 2px);
            text-decoration: none !important;
            color: var(--shadcn-fg, #09090b) !important;
            font-size: 12.5px;
            font-weight: 500;
        }
        .ppb-search-res-item small {
            font-size: 11px;
            color: var(--shadcn-muted-fg, #71717a);
            font-weight: 400;
        }
        .ppb-search-res-item:hover {
            background: var(--shadcn-accent, #f4f4f5);
            color: var(--shadcn-primary, #0D3B22) !important;
        }

        /* Sub-Submenu Pill Tabs (shadcn Tabs look) */
        .ppb-topbar-subtabs {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
            padding-top: 10px;
        }
        .ppb-subtabs-label {
            font-size: 11px;
            font-weight: 600;
            color: var(--shadcn-muted-fg, #71717a);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-right: 4px;
        }
        .ppb-subtab-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 11px;
            border-radius: calc(var(--shadcn-radius, 0.5rem) - 2px);
            font-size: 12.5px;
            font-weight: 500;
            text-decoration: none !important;
            color: var(--shadcn-muted-fg, #71717a) !important;
            background: transparent;
            border: 1px solid transparent;
            transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
        }
        .ppb-subtab-pill:hover {
            background: var(--shadcn-muted, #f4f4f5);
            color: var(--shadcn-fg, #09090b) !important;
        }
        .ppb-subtab-pill.is-active {
            background: var(--shadcn-primary, #0D3B22);
            color: var(--shadcn-primary-fg, #ffffff) !important;
            border-color: var(--shadcn-primary, #0D3B22);
            font-weight: 600;
            box-shadow: var(--shadcn-shadow-sm, 0 1px 2px rgba(0, 0, 0, 0.06));
        }
    </style>
    <?php
});

add_action('admin_footer', function() {
    $hierarchy        = ppb_get_portal_menu_hierarchy();
    $active_group_key = ppb_detect_active_portal_group();
    ?>
    <script id="ppb-portal-menu-organizer-js">
    (function() {
        var hierarchy = <?php echo wp_json_encode($hierarchy); ?>;
        var activeGroupKey = <?php echo wp_json_encode($active_group_key); ?>;
        var currentUrl = window.location.href;

        // 1. Susun Sub-Submenu (Flyout + Accordion) & Pencarian Cepat di Sidebar WP-Admin
        var topLi = document.getElementById('toplevel_page_ppb-portal-hub');
        if (topLi) {
            var submenuUl = topLi.querySelector('ul.wp-submenu');
            if (submenuUl) {
                // Sisipkan input pencarian di atas daftar menu Portal PPB FIP
                var searchLi = document.createElement('li');
                searchLi.className = 'ppb-sidebar-search-li';
                searchLi.innerHTML = '<input type="search" class="ppb-sidebar-search-input" placeholder="🔍 Cari menu / sub-menu..." aria-label="Cari menu Portal PPB FIP">';
                var headLi = submenuUl.querySelector('.wp-submenu-head');
                if (headLi && headLi.nextSibling) {
                    submenuUl.insertBefore(searchLi, headLi.nextSibling);
                } else {
                    submenuUl.insertBefore(searchLi, submenuUl.firstChild);
                }

                var sidebarSearchInput = searchLi.querySelector('input');

                // Pasangkan Sub-Submenu ke masing-masing dari 8 Kategori Induk
                Object.keys(hierarchy).forEach(function(gKey) {
                    var group = hierarchy[gKey];
                    var parentLink = null;
                    var links = submenuUl.querySelectorAll(':scope > li > a');
                    for (var i = 0; i < links.length; i++) {
                        var href = links[i].getAttribute('href') || '';
                        if (
                            (group.slug === 'edit.php' && href === 'edit.php') ||
                            (group.slug !== 'edit.php' && href.indexOf('page=' + group.slug) !== -1)
                        ) {
                            parentLink = links[i];
                            break;
                        }
                    }
                    if (!parentLink) return;

                    var parentLi = parentLink.parentElement;
                    parentLi.classList.add('ppb-cat-parent');
                    parentLi.setAttribute('data-ppb-group', gKey);

                    // Tambahkan tombol panah untuk buka/tutup sub-submenu
                    if (group.children && group.children.length > 0) {
                        var toggleBtn = document.createElement('span');
                        toggleBtn.className = 'ppb-sub-toggle-btn';
                        toggleBtn.title = 'Klik untuk membuka/menutup sub-submenu (' + group.children.length + ' item)';
                        toggleBtn.textContent = '▸';
                        toggleBtn.addEventListener('click', function(e) {
                            e.preventDefault();
                            e.stopPropagation();
                            parentLi.classList.toggle('ppb-cat-open');
                        });
                        parentLink.appendChild(toggleBtn);

                        // Buat elemen <ul class="ppb-sub-submenu">
                        var subUl = document.createElement('ul');
                        subUl.className = 'ppb-sub-submenu';

                        var headerLi = document.createElement('li');
                        headerLi.className = 'ppb-sub-flyout-header';
                        headerLi.textContent = group.title;
                        subUl.appendChild(headerLi);

                        group.children.forEach(function(child) {
                            var cLi = document.createElement('li');
                            cLi.setAttribute('data-keywords', (child.label + ' ' + (child.keywords || '')).toLowerCase());
                            var cA = document.createElement('a');
                            cA.href = child.url;
                            cA.textContent = child.label;
                            if (currentUrl.indexOf(child.url) !== -1) {
                                cA.classList.add('is-current-sub');
                            }
                            cLi.appendChild(cA);
                            subUl.appendChild(cLi);
                        });

                        parentLi.appendChild(subUl);
                    }

                    // Jika grup ini sedang aktif, tandai & buka otomatis sub-submenunya
                    if (activeGroupKey && activeGroupKey === gKey) {
                        parentLi.classList.add('ppb-cat-active', 'ppb-cat-open', 'current');
                        parentLink.classList.add('current');
                        topLi.classList.remove('wp-not-current-submenu');
                        topLi.classList.add('wp-has-current-submenu', 'wp-menu-open');
                    }
                });

                // Filter real-time saat mengetik di kotak pencarian sidebar
                if (sidebarSearchInput) {
                    sidebarSearchInput.addEventListener('input', function() {
                        var q = this.value.trim().toLowerCase();
                        var catItems = submenuUl.querySelectorAll(':scope > li.ppb-cat-parent');
                        catItems.forEach(function(catLi) {
                            var gKey = catLi.getAttribute('data-ppb-group');
                            var group = hierarchy[gKey];
                            var subItems = catLi.querySelectorAll('ul.ppb-sub-submenu > li[data-keywords]');
                            if (!q) {
                                catLi.style.display = '';
                                catLi.classList.toggle('ppb-cat-open', activeGroupKey === gKey);
                                subItems.forEach(function(si) { si.style.display = ''; });
                                return;
                            }
                            var groupMatches = group.title.toLowerCase().indexOf(q) !== -1;
                            var anyChildMatch = false;
                            subItems.forEach(function(si) {
                                var kw = si.getAttribute('data-keywords') || '';
                                if (groupMatches || kw.indexOf(q) !== -1) {
                                    si.style.display = '';
                                    anyChildMatch = true;
                                } else {
                                    si.style.display = 'none';
                                }
                            });
                            if (groupMatches || anyChildMatch) {
                                catLi.style.display = '';
                                catLi.classList.add('ppb-cat-open');
                            } else {
                                catLi.style.display = 'none';
                                catLi.classList.remove('ppb-cat-open');
                            }
                        });
                    });

                    sidebarSearchInput.addEventListener('keydown', function(e) {
                        if (e.key === 'Enter') {
                            var firstVisible = submenuUl.querySelector('li.ppb-cat-parent:not([style*="display: none"]) ul.ppb-sub-submenu > li[data-keywords]:not([style*="display: none"]) > a');
                            if (firstVisible) {
                                e.preventDefault();
                                window.location.href = firstVisible.href;
                            }
                        }
                    });
                }
            }
        }

        // 2. Interaksi Top Unified Sub-Menu Bar (Dropdown Kategori & Quick Search Ctrl+K)
        var catBtn = document.getElementById('ppb-topbar-cat-btn');
        var catMenu = document.getElementById('ppb-topbar-cat-menu');
        if (catBtn && catMenu) {
            catBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                catMenu.classList.toggle('is-open');
            });
            document.addEventListener('click', function() {
                catMenu.classList.remove('is-open');
            });
        }

        var topSearchInput = document.getElementById('ppb-topbar-quick-search');
        var topSearchResults = document.getElementById('ppb-topbar-search-results');
        if (topSearchInput && topSearchResults) {
            var allItems = [];
            Object.keys(hierarchy).forEach(function(gKey) {
                var g = hierarchy[gKey];
                (g.children || []).forEach(function(ch) {
                    allItems.push({
                        label: ch.label,
                        url: ch.url,
                        group: g.title,
                        search: (ch.label + ' ' + g.title + ' ' + (ch.keywords || '')).toLowerCase()
                    });
                });
            });

            topSearchInput.addEventListener('input', function() {
                var q = this.value.trim().toLowerCase();
                if (!q) {
                    topSearchResults.style.display = 'none';
                    return;
                }
                var matches = allItems.filter(function(it) {
                    return it.search.indexOf(q) !== -1;
                });
                if (matches.length === 0) {
                    topSearchResults.innerHTML = '<div style="padding:10px;font-size:12px;color:#64748b;">Tidak ada menu yang cocok dengan "' + q.replace(/[<>&"]/g, '') + '".</div>';
                } else {
                    topSearchResults.innerHTML = matches.map(function(m) {
                        return '<a href="' + m.url + '" class="ppb-search-res-item"><span>' + m.label + '</span><small>' + m.group + '</small></a>';
                    }).join('');
                }
                topSearchResults.style.display = 'block';
            });

            topSearchInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    var firstLink = topSearchResults.querySelector('a.ppb-search-res-item');
                    if (firstLink) {
                        e.preventDefault();
                        window.location.href = firstLink.href;
                    }
                }
            });

            document.addEventListener('click', function(e) {
                if (!e.target.closest('.ppb-topbar-search-wrap')) {
                    topSearchResults.style.display = 'none';
                }
            });

            // Shortcut Ctrl+K / Cmd+K untuk fokus ke kolom pencarian menu
            document.addEventListener('keydown', function(e) {
                if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                    e.preventDefault();
                    topSearchInput.focus();
                    topSearchInput.select();
                }
            });
        }
    })();
    </script>
    <script id="ppb-shadcn-ui-controls-js">
    (function() {
        function activateTab(tabsRoot, key, persist) {
            if (!tabsRoot || !key) return;
            var triggers = tabsRoot.querySelectorAll('[data-sc-tab-trigger]');
            triggers.forEach(function(tr) {
                if (tr.closest('[data-sc-tabs]') !== tabsRoot) return;
                var active = (tr.getAttribute('data-sc-tab-trigger') === key);
                tr.classList.toggle('is-active', active);
                tr.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            var panels = tabsRoot.querySelectorAll('[data-sc-tab-panel]');
            panels.forEach(function(pn) {
                if (pn.closest('[data-sc-tabs]') !== tabsRoot) return;
                var active = (pn.getAttribute('data-sc-tab-panel') === key);
                pn.classList.toggle('is-active', active);
            });
            if (persist) {
                var sk = tabsRoot.getAttribute('data-sc-persist');
                if (sk) {
                    try { sessionStorage.setItem(sk, key); } catch (err) {}
                }
            }
        }
        window.ppbScActivateTab = activateTab;

        document.addEventListener('click', function(e) {
            var tr = e.target.closest ? e.target.closest('[data-sc-tab-trigger]') : null;
            if (tr) {
                var root = tr.closest('[data-sc-tabs]');
                if (root) {
                    e.preventDefault();
                    activateTab(root, tr.getAttribute('data-sc-tab-trigger'), true);
                    return;
                }
            }

            var detBtn = e.target.closest ? e.target.closest('[data-sc-details-action]') : null;
            if (detBtn) {
                var act = detBtn.getAttribute('data-sc-details-action');
                var targetSel = detBtn.getAttribute('data-sc-details-target');
                var container = targetSel ? document.querySelector(targetSel) : detBtn.closest('[data-sc-tab-panel], .ppb-sc-card, .ppb-sc-wrap');
                if (container) {
                    container.querySelectorAll('details.ppb-sc-accordion-card').forEach(function(d) {
                        d.open = (act === 'open');
                    });
                }
            }
        });

        document.addEventListener('input', function(e) {
            var inp = e.target && e.target.matches && e.target.matches('[data-sc-filter-input]') ? e.target : null;
            if (!inp) return;
            var targetSel = inp.getAttribute('data-sc-filter-target');
            var container = targetSel ? document.querySelector(targetSel) : document;
            if (!container) return;
            var q = (inp.value || '').trim().toLowerCase();
            container.querySelectorAll('[data-sc-filter-item]').forEach(function(item) {
                var hay = (item.getAttribute('data-sc-filter-text') || item.textContent || '').toLowerCase();
                item.style.display = (!q || hay.indexOf(q) !== -1) ? '' : 'none';
            });
        });

        function restorePersistedTabs() {
            document.querySelectorAll('[data-sc-tabs][data-sc-persist]').forEach(function(root) {
                var forced = root.getAttribute('data-sc-force-tab');
                var key = forced || '';
                if (!key) {
                    var sk = root.getAttribute('data-sc-persist');
                    try { key = sk ? (sessionStorage.getItem(sk) || '') : ''; } catch (err) {}
                }
                if (key) {
                    var match = null;
                    root.querySelectorAll('[data-sc-tab-trigger]').forEach(function(tr) {
                        if (tr.closest('[data-sc-tabs]') === root && tr.getAttribute('data-sc-tab-trigger') === key) {
                            match = tr;
                        }
                    });
                    if (match) {
                        activateTab(root, key, !!forced);
                    }
                }
            });
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', restorePersistedTabs);
        } else {
            restorePersistedTabs();
        }
    })();
    </script>
    <?php
}, 99);


/* ========================================================================== */
/* 5. RENDER DASHBOARD PUSAT KENDALI (DENGAN PENCARIAN & FILTER KATEGORI)     */
/* ========================================================================== */
if (!function_exists('ppb_render_portal_hub_dashboard')) {
function ppb_render_portal_hub_dashboard() {
    $count_dosen   = wp_count_posts('ppb_dosen')->publish ?: (wp_count_posts('dosen')->publish ?: 25);
    $count_dokumen = wp_count_posts('ppb_dokumen')->publish ?: 8;
    $count_jadwal  = wp_count_posts('ppb_jadwal')->publish ?: 5;
    $count_berita  = wp_count_posts('post')->publish ?: 2;
    $mk_list       = function_exists('ppb_get_mata_kuliah_list') ? ppb_get_mata_kuliah_list(true) : array();
    $count_matkul  = is_array($mk_list) ? count($mk_list) : 0;
    $lamdik_cfg    = function_exists('ppb_get_lamdik_settings') ? ppb_get_lamdik_settings() : array();
    $lamdik_filled = 0;
    if (!empty($lamdik_cfg['prodi']) && is_array($lamdik_cfg['prodi'])) {
        $total_slots = 0;
        foreach ($lamdik_cfg['prodi'] as $p_cfg) {
            if (!empty($p_cfg['kriteria']) && is_array($p_cfg['kriteria'])) {
                foreach ($p_cfg['kriteria'] as $kr) {
                    $total_slots++;
                    $has_link = !empty($kr['drive_url']);
                    if (!$has_link && !empty($kr['eviden_links']) && is_array($kr['eviden_links'])) {
                        foreach ($kr['eviden_links'] as $ev) {
                            if (!empty($ev['url'])) { $has_link = true; break; }
                        }
                    }
                    if ($has_link) $lamdik_filled++;
                }
            }
        }
        $lamdik_total_slots = $total_slots > 0 ? $total_slots : 27;
    } else {
        $lamdik_total_slots = 9;
        if (!empty($lamdik_cfg['kriteria']) && is_array($lamdik_cfg['kriteria'])) {
            foreach ($lamdik_cfg['kriteria'] as $kr) {
                if (!empty($kr['drive_url'])) $lamdik_filled++;
            }
        }
    }
    $elib_items    = function_exists('ppb_get_elibrary_items') ? ppb_get_elibrary_items(array('include_draft' => true)) : array();
    $count_elib    = is_array($elib_items) && !empty($elib_items) ? count($elib_items) : 9;
    $elib_alerts   = function_exists('ppb_elibrary_get_admin_alert_counts') ? ppb_elibrary_get_admin_alert_counts() : array('total_alerts' => 0, 'attention_comments' => 0, 'pending_submissions' => 0);
    $pending_elib  = (int) ($elib_alerts['pending_submissions'] ?? 0);
    $count_inventaris = wp_count_posts('ppb_inventaris_lab')->publish ?: 7;
    $survei_subs      = function_exists('ppb_get_survei_submissions') ? ppb_get_survei_submissions() : array();
    $count_survei     = is_array($survei_subs) ? count($survei_subs) : 0;
    $survei_summary   = function_exists('ppb_calculate_survei_summary') ? ppb_calculate_survei_summary($survei_subs) : array('ikm_pct' => 0);
    ?>
    <div class="wrap ppb-sc-wrap ppb-hub-wrap">
        <style>
            .ppb-hub-wrap { font-family: 'Inter', 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; color: var(--shadcn-fg, #09090b); }
            .ppb-header-card {
                background: var(--shadcn-card, #ffffff);
                border: 1px solid var(--shadcn-border, #e4e4e7);
                border-radius: var(--shadcn-radius, 0.5rem);
                padding: 20px 24px;
                margin-bottom: 18px;
                box-shadow: var(--shadcn-shadow-sm, 0 1px 2px rgba(0,0,0,0.05));
                display: flex;
                justify-content: space-between;
                align-items: flex-start;
                gap: 18px;
                flex-wrap: wrap;
            }
            .ppb-header-badge {
                display: inline-flex; align-items: center; gap: 6px;
                background: var(--shadcn-muted, #f4f4f5); border: 1px solid var(--shadcn-border, #e4e4e7);
                color: var(--shadcn-primary, #0D3B22); padding: 2px 10px; border-radius: 9999px;
                font-size: 11px; font-weight: 600; letter-spacing: 0.02em; margin-bottom: 8px;
            }
            .ppb-header-title { font-size: 22px; font-weight: 700; margin: 0 0 6px 0; color: var(--shadcn-fg, #09090b); line-height: 1.25; letter-spacing: -0.02em; }
            .ppb-header-subtitle { font-size: 13px; color: var(--shadcn-muted-fg, #71717a); margin: 0; max-width: 700px; line-height: 1.55; }
            .ppb-header-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }

            /* Metrik Ringkas (shadcn KPI Cards) */
            .ppb-metrics-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; margin-bottom: 18px; }
            .ppb-metric-card {
                background: var(--shadcn-card, #ffffff); border: 1px solid var(--shadcn-border, #e4e4e7);
                border-radius: var(--shadcn-radius, 0.5rem); padding: 14px 16px;
                display: flex; align-items: center; justify-content: space-between; gap: 10px;
                box-shadow: var(--shadcn-shadow-sm, 0 1px 2px rgba(0,0,0,0.04));
                transition: border-color 0.15s ease;
            }
            .ppb-metric-card:hover { border-color: #d4d4d8; }
            .ppb-metric-info span { display: block; font-size: 11.5px; color: var(--shadcn-muted-fg, #71717a); font-weight: 500; }
            .ppb-metric-info strong { display: block; font-size: 22px; font-weight: 700; color: var(--shadcn-fg, #09090b); margin-top: 2px; font-variant-numeric: tabular-nums; letter-spacing: -0.02em; }
            .ppb-metric-icon {
                width: 36px; height: 36px; border-radius: calc(var(--shadcn-radius, 0.5rem) - 2px);
                background: var(--shadcn-muted, #f4f4f5); border: 1px solid var(--shadcn-border, #e4e4e7);
                color: var(--shadcn-fg, #09090b); display: flex; align-items: center; justify-content: center; font-size: 16px; flex-shrink: 0;
            }

            /* Bar Pencarian Cepat & Segmented Category Tabs */
            .ppb-filter-bar {
                background: var(--shadcn-card, #ffffff); border: 1px solid var(--shadcn-border, #e4e4e7);
                border-radius: var(--shadcn-radius, 0.5rem); padding: 14px 16px; margin-bottom: 18px;
                box-shadow: var(--shadcn-shadow-sm, 0 1px 2px rgba(0,0,0,0.04)); display: flex; flex-direction: column; gap: 12px;
            }
            .ppb-search-box-wrap { position: relative; width: 100%; }
            .ppb-search-box-icon { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); font-size: 13px; opacity: 0.6; pointer-events: none; }
            .ppb-hub-search-input {
                width: 100%; padding: 8px 14px 8px 36px !important; font-size: 13px !important;
                border: 1px solid var(--shadcn-input, #e4e4e7) !important;
                border-radius: calc(var(--shadcn-radius, 0.5rem) - 2px) !important;
                background: var(--shadcn-surface, #fafafa) !important; color: var(--shadcn-fg, #09090b) !important;
                min-height: 38px !important;
            }
            .ppb-hub-search-input:focus {
                background: var(--shadcn-bg, #ffffff) !important; border-color: var(--shadcn-ring, #0D3B22) !important;
                box-shadow: 0 0 0 2px #ffffff, 0 0 0 4px rgba(13, 59, 34, 0.22) !important; outline: none !important;
            }
            .ppb-cat-pills {
                display: flex; align-items: center; gap: 4px; flex-wrap: wrap;
                background: var(--shadcn-muted, #f4f4f5); border: 1px solid var(--shadcn-border, #e4e4e7);
                padding: 4px; border-radius: calc(var(--shadcn-radius, 0.5rem) - 1px);
            }
            .ppb-cat-pill {
                display: inline-flex; align-items: center; gap: 5px; padding: 5px 10px;
                border-radius: calc(var(--shadcn-radius, 0.5rem) - 3px); font-size: 12px; font-weight: 500;
                background: transparent; color: var(--shadcn-muted-fg, #71717a); border: none; cursor: pointer;
                transition: background-color 0.15s ease, color 0.15s ease, box-shadow 0.15s ease;
            }
            .ppb-cat-pill:hover { color: var(--shadcn-fg, #09090b); }
            .ppb-cat-pill.is-active {
                background: var(--shadcn-bg, #ffffff); color: var(--shadcn-fg, #09090b);
                font-weight: 600; box-shadow: 0 1px 2px rgba(0,0,0,0.08);
            }

            /* Grid Kartu Aksi */
            .ppb-actions-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 14px; margin-bottom: 20px; }
            .ppb-action-card {
                background: var(--shadcn-card, #ffffff); border: 1px solid var(--shadcn-border, #e4e4e7);
                border-radius: var(--shadcn-radius, 0.5rem); padding: 18px 20px;
                box-shadow: var(--shadcn-shadow-sm, 0 1px 2px rgba(0,0,0,0.04));
                display: flex; flex-direction: column; justify-content: space-between;
                transition: border-color 0.15s ease, box-shadow 0.15s ease; position: relative;
            }
            .ppb-action-card:hover { border-color: #d4d4d8; box-shadow: 0 4px 12px rgba(9, 9, 11, 0.05); }
            .ppb-card-cat-badge {
                display: inline-block; font-size: 11px; font-weight: 500;
                color: var(--shadcn-muted-fg, #71717a); background: var(--shadcn-muted, #f4f4f5);
                border: 1px solid var(--shadcn-border, #e4e4e7); padding: 2px 8px; border-radius: 9999px; margin-bottom: 10px;
            }
            .ppb-card-top { display: flex; align-items: flex-start; gap: 12px; margin-bottom: 12px; }
            .ppb-card-icon {
                width: 38px; height: 38px; border-radius: calc(var(--shadcn-radius, 0.5rem) - 2px);
                display: flex; align-items: center; justify-content: center; font-size: 18px; flex-shrink: 0;
                background: var(--shadcn-muted, #f4f4f5); border: 1px solid var(--shadcn-border, #e4e4e7); color: var(--shadcn-fg, #09090b);
            }
            .ppb-card-icon.dark { background: var(--shadcn-primary, #0D3B22); border-color: var(--shadcn-primary, #0D3B22); color: #ffffff; }
            .ppb-card-text h3 { font-size: 15px; font-weight: 600; margin: 0 0 4px 0; color: var(--shadcn-fg, #09090b); letter-spacing: -0.01em; }
            .ppb-card-text p { font-size: 12.5px; color: var(--shadcn-muted-fg, #71717a); margin: 0; line-height: 1.5; }
            .ppb-card-btns { display: flex; gap: 6px; margin-top: 14px; border-top: 1px solid var(--shadcn-border, #e4e4e7); padding-top: 12px; flex-wrap: wrap; }

            .ppb-btn {
                display: inline-flex; align-items: center; justify-content: center; gap: 5px;
                min-height: 30px; padding: 5px 11px; border-radius: calc(var(--shadcn-radius, 0.5rem) - 2px);
                font-size: 12px; font-weight: 500; text-decoration: none; transition: all 0.15s ease; cursor: pointer;
                border: 1px solid transparent;
            }
            .ppb-btn-primary { background: var(--shadcn-primary, #0D3B22); color: #ffffff !important; border-color: var(--shadcn-primary, #0D3B22); font-weight: 600; }
            .ppb-btn-primary:hover { background: #14532d; }
            .ppb-btn-gold { background: var(--shadcn-primary, #0D3B22); color: var(--shadcn-gold, #F5B82E) !important; border-color: var(--shadcn-primary, #0D3B22); font-weight: 600; }
            .ppb-btn-gold:hover { background: #14532d; }
            .ppb-btn-secondary { background: var(--shadcn-bg, #ffffff); color: var(--shadcn-fg, #09090b) !important; border-color: var(--shadcn-border, #e4e4e7); box-shadow: var(--shadcn-shadow-sm, 0 1px 2px rgba(0,0,0,0.04)); }
            .ppb-btn-secondary:hover { background: var(--shadcn-accent, #f4f4f5); }

            .ppb-guide-list { margin: 0; padding: 14px 20px 14px 36px; background: var(--shadcn-bg, #ffffff); }
            .ppb-guide-list li { margin-bottom: 8px; font-size: 13px; line-height: 1.55; color: var(--shadcn-muted-fg, #71717a); }
            .ppb-guide-list li:last-child { margin-bottom: 0; }
            .ppb-guide-list li strong { color: var(--shadcn-fg, #09090b); }
        </style>

        <!-- Header Page (shadcn/ui Page Header) -->
        <div class="ppb-header-card">
            <div>
                <span class="ppb-header-badge">Jurusan PPB &middot; 8 Kategori Terpadu</span>
                <h1 class="ppb-header-title">Pusat Kendali Portal Web PPB</h1>
                <p class="ppb-header-subtitle">
                    Akses cepat seluruh pengelolaan beranda, direktori dosen, kurikulum OBE, akreditasi LAMDIK, layanan laboratorium, dan warta berita dalam satu antarmuka terpadu.
                </p>
            </div>
            <div class="ppb-header-actions">
                <a href="<?php echo esc_url(admin_url('admin.php?page=ppb-spotlight-beranda')); ?>" class="ppb-sc-btn ppb-sc-btn-primary ppb-sc-btn-sm">
                    🌟 Spotlight Beranda
                </a>
                <a href="<?php echo esc_url(home_url('/')); ?>" target="_blank" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm">
                    Lihat Situs &nearr;
                </a>
            </div>
        </div>

        <!-- Metrik Ringkas -->
        <div class="ppb-metrics-grid">
            <div class="ppb-metric-card">
                <div class="ppb-metric-info">
                    <span>Total Dosen</span>
                    <strong><?php echo esc_html($count_dosen); ?></strong>
                </div>
                <div class="ppb-metric-icon">👥</div>
            </div>
            <div class="ppb-metric-card">
                <div class="ppb-metric-info">
                    <span>Mata Kuliah OBE</span>
                    <strong><?php echo esc_html($count_matkul); ?></strong>
                </div>
                <div class="ppb-metric-icon">📖</div>
            </div>
            <div class="ppb-metric-card">
                <div class="ppb-metric-info">
                    <span>Eviden LAMDIK</span>
                    <strong><?php echo esc_html($lamdik_filled); ?>/<?php echo esc_html($lamdik_total_slots ?? 27); ?></strong>
                </div>
                <div class="ppb-metric-icon">🏅</div>
            </div>
            <div class="ppb-metric-card">
                <div class="ppb-metric-info">
                    <span>Responden Survei</span>
                    <strong><?php echo esc_html($count_survei); ?></strong>
                </div>
                <div class="ppb-metric-icon">📊</div>
            </div>
            <div class="ppb-metric-card">
                <div class="ppb-metric-info">
                    <span>Inventaris Lab</span>
                    <strong><?php echo esc_html($count_inventaris); ?></strong>
                </div>
                <div class="ppb-metric-icon">🧪</div>
            </div>
            <div class="ppb-metric-card">
                <div class="ppb-metric-info">
                    <span>Koleksi E-Library</span>
                    <strong><?php echo esc_html($count_elib); ?><?php if (!empty($elib_alerts['total_alerts'])) : ?><small style="display:inline-block;margin-left:6px;padding:1px 7px;border-radius:9999px;background:#fee2e2;color:#b91c1c;font-size:11px;vertical-align:middle;"><?php echo (int) $elib_alerts['total_alerts']; ?> perlu tinjauan</small><?php endif; ?></strong>
                </div>
                <div class="ppb-metric-icon">📚</div>
            </div>
            <div class="ppb-metric-card">
                <div class="ppb-metric-info">
                    <span>Dokumen Mutu</span>
                    <strong><?php echo esc_html($count_dokumen); ?></strong>
                </div>
                <div class="ppb-metric-icon">📂</div>
            </div>
            <div class="ppb-metric-card">
                <div class="ppb-metric-info">
                    <span>Jadwal &amp; Berita</span>
                    <strong><?php echo esc_html($count_jadwal + $count_berita); ?></strong>
                </div>
                <div class="ppb-metric-icon">📅</div>
            </div>
        </div>

        <!-- Bar Pencarian Instan & Filter Kategori -->
        <div class="ppb-filter-bar">
            <div class="ppb-search-box-wrap">
                <span class="ppb-search-box-icon">🔍</span>
                <input type="search" id="ppb-dashboard-search" class="ppb-hub-search-input" placeholder="Ketik menu atau fitur yang dicari... (contoh: RPS, SINTA, LAMDIK, Lab, Surat, SOP, MBKM, Jurnal, Mega Menu, Frontend Editor)">
            </div>
            <div class="ppb-cat-pills" id="ppb-dashboard-cat-pills">
                <button type="button" class="ppb-cat-pill is-active" data-cat="all">Semua (14)</button>
                <button type="button" class="ppb-cat-pill" data-cat="beranda">🏠 Beranda &amp; Navigasi</button>
                <button type="button" class="ppb-cat-pill" data-cat="dosen_matkul">👨‍🏫 Dosen &amp; Mata Kuliah</button>
                <button type="button" class="ppb-cat-pill" data-cat="akademik_riset">⚖️ Akademik, Riset &amp; E-Lib</button>
                <button type="button" class="ppb-cat-pill" data-cat="mutu_lamdik">🏅 Mutu, LAMDIK &amp; Survei</button>
                <button type="button" class="ppb-cat-pill" data-cat="kemahasiswaan">🏆 Kemahasiswaan &amp; Alumni</button>
                <button type="button" class="ppb-cat-pill" data-cat="layanan_lab">🏢 Layanan, Lab &amp; Sarpras</button>
                <button type="button" class="ppb-cat-pill" data-cat="warta_data">📰 Warta &amp; Import Data</button>
            </div>
        </div>

        <!-- Kartu Aksi Cepat Terpadu -->
        <div class="ppb-actions-grid" id="ppb-dashboard-cards-grid">

            <!-- 00. Registry Unit & Prodi Jurusan PPB -->
            <div class="ppb-action-card" data-cat="beranda" data-keywords="jurusan ppb prodi s1 s2 s3 ppg unit kaprodi visi registry jenjang">
                <div>
                    <span class="ppb-card-cat-badge">🏛️ Fondasi Jurusan PPB</span>
                    <div class="ppb-card-top">
                        <div class="ppb-card-icon dark">🏛️</div>
                        <div class="ppb-card-text">
                            <h3>Unit &amp; Program Studi Jurusan PPB</h3>
                            <p>Atur pimpinan &amp; visi payung Jurusan PPB serta daftar Prodi (S1, S2, S3, dan penambahan prodi baru seperti PPG BK).</p>
                        </div>
                    </div>
                </div>
                <div class="ppb-card-btns">
                    <a href="<?php echo admin_url('admin.php?page=ppb-unit-registry'); ?>" class="ppb-btn ppb-btn-primary">🏛️ Kelola Unit &amp; Prodi</a>
                    <a href="<?php echo esc_url(home_url('/profil/struktur/')); ?>" target="_blank" class="ppb-btn ppb-btn-secondary">↗ Struktur Publik</a>
                </div>
            </div>
            
            <!-- 0. Spotlight & Media Beranda -->
            <div class="ppb-action-card" data-cat="beranda" data-keywords="beranda spotlight video youtube slider teks sambutan kajur visi misi">
                <div>
                    <span class="ppb-card-cat-badge">🏠 Beranda &amp; Navigasi</span>
                    <div class="ppb-card-top">
                        <div class="ppb-card-icon dark">🌟</div>
                        <div class="ppb-card-text">
                            <h3>Spotlight &amp; Teks Beranda</h3>
                            <p>Atur video profil YouTube/Drive, kartu akreditasi LAMDIK, foto kegiatan, dan teks seksi pada halaman depan beranda.</p>
                        </div>
                    </div>
                </div>
                <div class="ppb-card-btns">
                    <a href="<?php echo admin_url('admin.php?page=ppb-spotlight-beranda'); ?>" class="ppb-btn ppb-btn-primary">🎬 Kelola Slide Spotlight</a>
                    <a href="<?php echo admin_url('admin.php?page=bk-pengaturan-beranda'); ?>" class="ppb-btn ppb-btn-secondary">⚙️ Teks &amp; Seksi Beranda</a>
                </div>
            </div>

            <!-- 0b. Navigasi Navbar & Live Frontend Editor -->
            <div class="ppb-action-card" data-cat="beranda" data-keywords="beranda navigasi mega menu 4 pilar navbar live frontend inline editor edit teks langsung wysiwyg">
                <div>
                    <span class="ppb-card-cat-badge">🏠 Beranda &amp; Navigasi</span>
                    <div class="ppb-card-top">
                        <div class="ppb-card-icon dark">🧭</div>
                        <div class="ppb-card-text">
                            <h3>Mega Menu Navbar &amp; Live Frontend Editor</h3>
                            <p>Atur susunan 4 Pilar Mega Menu (Beranda, Profil &amp; Mutu, Akademik, Layanan &amp; Warta) serta pengaturan Live Frontend Text Editor.</p>
                        </div>
                    </div>
                </div>
                <div class="ppb-card-btns">
                    <a href="<?php echo admin_url('admin.php?page=ppb-mega-menu-manager'); ?>" class="ppb-btn ppb-btn-primary">✨ Mega Menu (4 Pilar)</a>
                    <a href="<?php echo admin_url('nav-menus.php'); ?>" class="ppb-btn ppb-btn-secondary">📋 Menu WP</a>
                    <a href="<?php echo admin_url('options-general.php?page=wfie-settings'); ?>" class="ppb-btn ppb-btn-secondary">✏️ Frontend Editor</a>
                </div>
            </div>

            <!-- 1. Dosen -->
            <div class="ppb-action-card" data-cat="dosen_matkul" data-keywords="dosen staf pengajar nip nidn sinta google scholar foto jabatan guru besar lektor">
                <div>
                    <span class="ppb-card-cat-badge">👨‍🏫 Dosen &amp; Mata Kuliah</span>
                    <div class="ppb-card-top">
                        <div class="ppb-card-icon green">👥</div>
                        <div class="ppb-card-text">
                            <h3>Data Dosen &amp; Sinkron SINTA</h3>
                            <p>Kelola profil dosen, gelar, NIP, pangkat akademik, foto potret 4:5, profil SINTA, serta pilihan mata kuliah yang diampu.</p>
                        </div>
                    </div>
                </div>
                <div class="ppb-card-btns">
                    <a href="<?php echo admin_url('admin.php?page=bk-direktori-dosen'); ?>" class="ppb-btn ppb-btn-primary">👨‍🏫 Direktori Dosen (<?php echo esc_html($count_dosen); ?>)</a>
                    <a href="<?php echo esc_url(home_url('/profil/dosen/')); ?>" target="_blank" class="ppb-btn ppb-btn-secondary">↗ Lihat Halaman</a>
                </div>
            </div>

            <!-- 1b. Mata Kuliah & Auto-Sync Dosen -->
            <div class="ppb-action-card" data-cat="dosen_matkul" data-keywords="mata kuliah matkul kurikulum obe rps sap sks semester dosen pengampu">
                <div>
                    <span class="ppb-card-cat-badge">👨‍🏫 Dosen &amp; Mata Kuliah</span>
                    <div class="ppb-card-top">
                        <div class="ppb-card-icon gold">📖</div>
                        <div class="ppb-card-text">
                            <h3>Mata Kuliah OBE &amp; RPS/SAP</h3>
                            <p>Kelola daftar mata kuliah S1/S2/S3, upload file RPS &amp; SAP, serta kaitkan ke dosen agar otomatis tersinkron ke profil dosen.</p>
                        </div>
                    </div>
                </div>
                <div class="ppb-card-btns">
                    <a href="<?php echo admin_url('admin.php?page=ppb-mata-kuliah-manager'); ?>" class="ppb-btn ppb-btn-primary">📚 Kelola Mata Kuliah (<?php echo esc_html($count_matkul); ?>)</a>
                    <a href="<?php echo esc_url(home_url('/akademik/kurikulum/')); ?>" target="_blank" class="ppb-btn ppb-btn-secondary">↗ Kurikulum Publik</a>
                </div>
            </div>

            <!-- 1c. Akreditasi & LAMDIK -->
            <div class="ppb-action-card" data-cat="mutu_lamdik" data-keywords="akreditasi lamdik 9 kriteria led lkps sertifikat unggul s1 s2 s3 mutu">
                <div>
                    <span class="ppb-card-cat-badge">🏅 Mutu, LAMDIK &amp; Survei</span>
                    <div class="ppb-card-top">
                        <div class="ppb-card-icon dark">🏅</div>
                        <div class="ppb-card-text">
                            <h3>Akreditasi &amp; 9 Kriteria LAMDIK (S1, S2, S3)</h3>
                            <p>Atur tautan Google Drive Folder Utama, LED, LKPS, 9 Kriteria Eviden terpisah untuk S1, S2, S3, Renstra/Renop Jurusan, dan Sertifikat resmi.</p>
                        </div>
                    </div>
                </div>
                <div class="ppb-card-btns">
                    <a href="<?php echo admin_url('admin.php?page=ppb-lamdik-settings'); ?>" class="ppb-btn ppb-btn-primary">🏅 Link Drive LAMDIK (<?php echo esc_html($lamdik_filled); ?>/<?php echo esc_html($lamdik_total_slots ?? 27); ?>)</a>
                    <a href="<?php echo esc_url(home_url('/akreditasi/')); ?>" target="_blank" class="ppb-btn ppb-btn-secondary">↗ Hub Akreditasi</a>
                </div>
            </div>

            <!-- 1d. Dokumen Mutu & Survei GPM -->
            <div class="ppb-action-card" data-cat="mutu_lamdik" data-keywords="dokumen mutu google drive renstra sk regulasi survei kepuasan mahasiswa gpm ikm ami">
                <div>
                    <span class="ppb-card-cat-badge">🏅 Mutu, LAMDIK &amp; Survei</span>
                    <div class="ppb-card-top">
                        <div class="ppb-card-icon green">📊</div>
                        <div class="ppb-card-text">
                            <h3>Dokumen Mutu &amp; Survei Kepuasan GPM</h3>
                            <p>Kelola link Google Drive Dokumen Mutu (<?php echo esc_html($count_dokumen); ?> berkas) serta pantau IKM Survei Kepuasan GPM (<?php echo esc_html(number_format((float) ($survei_summary['ikm_pct'] ?? 0), 1)); ?>%).</p>
                        </div>
                    </div>
                </div>
                <div class="ppb-card-btns">
                    <a href="<?php echo admin_url('edit.php?post_type=ppb_dokumen'); ?>" class="ppb-btn ppb-btn-primary">📂 Dokumen Mutu (<?php echo esc_html($count_dokumen); ?>)</a>
                    <a href="<?php echo admin_url('admin.php?page=ppb-survei-manager'); ?>" class="ppb-btn ppb-btn-secondary">📊 Survei GPM (<?php echo esc_html($count_survei); ?>)</a>
                </div>
            </div>

            <!-- 2. Dokumen Akademik, Hibah PNBP & Jurnal -->
            <div class="ppb-action-card" data-cat="akademik_riset" data-keywords="akademik kurikulum sk senat rubrik obe moa kerjasama hibah pnbp riset penelitian pengabdian jurnal ilmiah">
                <div>
                    <span class="ppb-card-cat-badge">⚖️ Akademik, Riset &amp; E-Lib</span>
                    <div class="ppb-card-top">
                        <div class="ppb-card-icon blue">⚖️</div>
                        <div class="ppb-card-text">
                            <h3>Akademik, Hibah PNBP &amp; Jurnal</h3>
                            <p>Kelola tautan Buku Kurikulum, SK Senat, Rubrik OBE, MoA, Roadmap Riset, serta data Hibah PNBP &amp; Jurnal Prodi BK.</p>
                        </div>
                    </div>
                </div>
                <div class="ppb-card-btns">
                    <a href="<?php echo admin_url('admin.php?page=ppb-akademik-settings&tab=tautan'); ?>" class="ppb-btn ppb-btn-primary">⚖️ Tautan &amp; MoA</a>
                    <a href="<?php echo admin_url('admin.php?page=ppb-akademik-settings&tab=pnbp'); ?>" class="ppb-btn ppb-btn-secondary">🔬 Hibah PNBP</a>
                    <a href="<?php echo admin_url('admin.php?page=ppb-akademik-settings&tab=jurnal'); ?>" class="ppb-btn ppb-btn-secondary">📰 Jurnal BK</a>
                </div>
            </div>

            <!-- 2b. Jadwal Ujian & E-Library -->
            <div class="ppb-action-card" data-cat="akademik_riset" data-keywords="jadwal ujian seminar proposal hasil tutup skripsi elibrary e-library artikel modul video pembelajaran buku praktikum pdf kurasi komentar moderasi">
                <div>
                    <span class="ppb-card-cat-badge">⚖️ Akademik, Riset &amp; E-Lib</span>
                    <div class="ppb-card-top">
                        <div class="ppb-card-icon gold">📚</div>
                        <div class="ppb-card-text">
                            <h3>Jadwal Seminar/Ujian &amp; E-Library</h3>
                            <p>Publikasikan jadwal ujian skripsi (<?php echo esc_html($count_jadwal); ?> jadwal) serta kelola katalog multimedia E-Library (<?php echo esc_html($count_elib); ?> koleksi: artikel, modul, video) dan diskusi pengunjung.</p>
                        </div>
                    </div>
                </div>
                <div class="ppb-card-btns">
                    <a href="<?php echo admin_url('edit.php?post_type=ppb_jadwal'); ?>" class="ppb-btn ppb-btn-primary">📅 Jadwal Ujian (<?php echo esc_html($count_jadwal); ?>)</a>
                    <a href="<?php echo admin_url('admin.php?page=ppb-elibrary-manager'); ?>" class="ppb-btn ppb-btn-secondary">
                        📚 E-Library (<?php echo esc_html($count_elib); ?>)
                        <?php if (!empty($elib_alerts['total_alerts'])) : ?>
                            <span style="display:inline-flex;align-items:center;justify-content:center;min-width:18px;height:18px;padding:0 5px;border-radius:9999px;background:#dc2626;color:#ffffff;font-size:10.5px;font-weight:700;margin-left:4px;"><?php echo (int) $elib_alerts['total_alerts']; ?></span>
                        <?php endif; ?>
                    </a>
                    <?php if (!empty($elib_alerts['attention_comments'])) : ?>
                        <a href="<?php echo admin_url('admin.php?page=ppb-elibrary-manager&tab=komentar'); ?>" class="ppb-btn ppb-btn-secondary" style="background:#fef2f2;color:#b91c1c;border-color:#fecaca;">💬 Moderasi Komentar (<?php echo (int) $elib_alerts['attention_comments']; ?>)</a>
                    <?php elseif ($pending_elib > 0) : ?>
                        <a href="<?php echo admin_url('admin.php?page=ppb-elibrary-manager&tab=antrean'); ?>" class="ppb-btn ppb-btn-secondary" style="background:#fffbeb;color:#92400e;border-color:#fde68a;">📥 Antrean Karya (<?php echo (int) $pending_elib; ?>)</a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 5. Kemahasiswaan, Maba & MBKM -->
            <div class="ppb-action-card" data-cat="kemahasiswaan" data-keywords="kemahasiswaan maba mahasiswa baru tracer study alumni mbkm kemanusiaan prestasi juara karya inovasi">
                <div>
                    <span class="ppb-card-cat-badge">🏆 Kemahasiswaan &amp; Alumni</span>
                    <div class="ppb-card-top">
                        <div class="ppb-card-icon purple">🏆</div>
                        <div class="ppb-card-text">
                            <h3>Kemahasiswaan, Maba, Tracer &amp; MBKM</h3>
                            <p>Kelola prestasi, karya inovasi, statistik mahasiswa, Tracer Study, tren daya tampung Maba, dan Pameran MBKM / Kemanusiaan.</p>
                        </div>
                    </div>
                </div>
                <div class="ppb-card-btns">
                    <a href="<?php echo admin_url('admin.php?page=ppb-master-mahasiswa'); ?>" class="ppb-btn ppb-btn-primary">🎓 Master Mahasiswa</a>
                    <a href="<?php echo admin_url('admin.php?page=ppb-kemahasiswaan-settings&tab=statistik'); ?>" class="ppb-btn ppb-btn-secondary">📈 Maba &amp; Tracer</a>
                    <a href="<?php echo admin_url('admin.php?page=ppb-kemahasiswaan-settings&tab=mbkm'); ?>" class="ppb-btn ppb-btn-secondary">🤝 MBKM</a>
                    <a href="<?php echo admin_url('edit.php?post_type=ppb_prestasi'); ?>" class="ppb-btn ppb-btn-secondary">🏅 Prestasi</a>
                    <a href="<?php echo admin_url('edit.php?post_type=ppb_karya'); ?>" class="ppb-btn ppb-btn-secondary">🎨 Karya</a>
                </div>
            </div>

            <!-- 6. Layanan, Lab BK & Sarpras -->
            <div class="ppb-action-card" data-cat="layanan_lab" data-keywords="layanan hotline whatsapp sipadu lab bk kegiatan lomba sarpras fasilitas ruangan inventaris alat tes surat sop">
                <div>
                    <span class="ppb-card-cat-badge">🏢 Layanan, Lab &amp; Sarpras</span>
                    <div class="ppb-card-top">
                        <div class="ppb-card-icon orange">🏢</div>
                        <div class="ppb-card-text">
                            <h3>Layanan, Lab BK, Sarpras, Surat &amp; SOP</h3>
                            <p>Kelola hotline &amp; SIPADU, kegiatan &amp; lomba Lab BK, foto Sarpras, inventaris alat tes, template surat, dan alur SOP.</p>
                        </div>
                    </div>
                </div>
                <div class="ppb-card-btns">
                    <a href="<?php echo admin_url('admin.php?page=ppb-layanan-settings&tab=umum'); ?>" class="ppb-btn ppb-btn-primary">⚙️ Layanan</a>
                    <a href="<?php echo admin_url('admin.php?page=ppb-layanan-settings&tab=lab_kegiatan'); ?>" class="ppb-btn ppb-btn-secondary">🧪 Kegiatan Lab</a>
                    <a href="<?php echo admin_url('admin.php?page=ppb-layanan-settings&tab=sarpras'); ?>" class="ppb-btn ppb-btn-secondary">🏛️ Sarpras</a>
                    <a href="<?php echo admin_url('edit.php?post_type=ppb_inventaris_lab'); ?>" class="ppb-btn ppb-btn-secondary">🔬 Alat Lab</a>
                    <a href="<?php echo admin_url('edit.php?post_type=ppb_template_dok'); ?>" class="ppb-btn ppb-btn-secondary">📄 Surat</a>
                    <a href="<?php echo admin_url('admin.php?page=ppb-nomor-surat'); ?>" class="ppb-btn ppb-btn-secondary">📨 Nomor Surat</a>
                    <a href="<?php echo admin_url('edit.php?post_type=ppb_alur_sop'); ?>" class="ppb-btn ppb-btn-secondary">🔄 SOP</a>
                </div>
            </div>

            <!-- 8. Warta & Import / Export Massal Excel & JSON -->
            <div class="ppb-action-card" data-cat="warta_data" data-keywords="warta berita pengumuman artikel import export excel csv json 16 dataset backup">
                <div>
                    <span class="ppb-card-cat-badge">📰 Warta &amp; Import Data</span>
                    <div class="ppb-card-top">
                        <div class="ppb-card-icon green">📥</div>
                        <div class="ppb-card-text">
                            <h3>Warta Berita &amp; Import/Export Excel</h3>
                            <p>Kelola berita kegiatan jurusan (<?php echo esc_html($count_berita); ?> artikel) serta unggah/unduh massal 16 dataset Portal via <code>.xlsx</code>, <code>.csv</code>, atau <code>.json</code>.</p>
                        </div>
                    </div>
                </div>
                <div class="ppb-card-btns">
                    <a href="<?php echo admin_url('edit.php'); ?>" class="ppb-btn ppb-btn-primary">📰 Semua Berita (<?php echo esc_html($count_berita); ?>)</a>
                    <a href="<?php echo admin_url('post-new.php'); ?>" class="ppb-btn ppb-btn-secondary">➕ Tulis Berita</a>
                    <a href="<?php echo admin_url('admin.php?page=ppb-excel-import'); ?>" class="ppb-btn ppb-btn-secondary">📥 Import / Export (16 Dataset)</a>
                </div>
            </div>

        </div>

        <!-- Panduan Singkat Admin (Accordion) -->
        <details class="ppb-sc-sub-accordion">
            <summary>💡 Panduan Navigasi Baru &amp; Live Frontend Editor (Klik untuk buka)</summary>
            <ol class="ppb-guide-list">
                <li>
                    <strong>Membuka Sub-Submenu di Sidebar:</strong>
                    Di menu kiri <strong>🏛️ Portal PPB FIP</strong>, kini hanya ada <strong>8 Kategori Utama</strong>. Arahkan kursor (hover) ke salah satu kategori untuk memunculkan <em>Flyout Sub-Submenu</em>, atau klik ikon panah <code>▸</code> di sebelah kanan nama menu untuk membuka daftar sub-submenu secara permanen.
                </li>
                <li>
                    <strong>Pencarian Cepat Menu (<code>Ctrl + K</code>):</strong>
                    Gunakan kotak <strong>🔍 Cari menu / sub-menu...</strong> di bagian atas sidebar <em>Portal PPB FIP</em> atau bar atas halaman untuk langsung menemukan fitur seperti <em>RPS</em>, <em>LAMDIK</em>, <em>Inventaris Lab</em>, <em>Template Surat</em>, hingga <em>SINTA</em>.
                </li>
                <li>
                    <strong>Mengedit Teks Langsung di Tampilan Depan (Live Frontend Inline Editor):</strong>
                    Saat membuka halaman atau berita di tampilan depan website, klik tombol <strong>✏️ Mode Edit</strong> di pojok kanan bawah (atau <strong>Mode Edit Frontend</strong> di Admin Bar atas). Klik teks mana saja untuk mengedit, blok teks untuk memformat (Bold/Italic/Heading/Link), lalu tekan <kbd>Ctrl + S</kbd> atau klik <strong>💾 Simpan</strong>!
                </li>
            </ol>
        </details>

        <script>
        (function() {
            var searchInput = document.getElementById('ppb-dashboard-search');
            var pills = document.querySelectorAll('#ppb-dashboard-cat-pills .ppb-cat-pill');
            var cards = document.querySelectorAll('#ppb-dashboard-cards-grid .ppb-action-card');
            var activeCat = 'all';

            function filterDashboardCards() {
                var q = (searchInput ? searchInput.value : '').trim().toLowerCase();
                cards.forEach(function(card) {
                    var cardCat = card.getAttribute('data-cat') || '';
                    var kw = (card.textContent + ' ' + (card.getAttribute('data-keywords') || '')).toLowerCase();
                    var matchCat = (activeCat === 'all' || cardCat === activeCat);
                    var matchQ = (!q || kw.indexOf(q) !== -1);
                    card.style.display = (matchCat && matchQ) ? '' : 'none';
                });
            }

            if (searchInput) {
                searchInput.addEventListener('input', filterDashboardCards);
            }
            pills.forEach(function(pill) {
                pill.addEventListener('click', function() {
                    pills.forEach(function(p) { p.classList.remove('is-active'); });
                    pill.classList.add('is-active');
                    activeCat = pill.getAttribute('data-cat') || 'all';
                    filterDashboardCards();
                });
            });
        })();
        </script>
    </div>
    <?php
}
}

/* ========================================================================== */
/* 6. AUTO-SEEDING DUMMY & DEFAULT RECORDS (SELF-HEALING WP-ADMIN)            */
/* ========================================================================== */
require_once plugin_dir_path(__FILE__) . 'ppb-seed-data.php';

add_action('admin_init', 'ppb_auto_seed_portal_data');
if (!function_exists('ppb_auto_seed_portal_data')) {
function ppb_auto_seed_portal_data() {
    if (!current_user_can('manage_options')) return;
    if (get_option('ppb_portal_dummy_seeded_v4') === 'yes') return;

    if (function_exists('ppb_run_complete_dummy_seeder')) {
        ppb_run_complete_dummy_seeder();
    }
    update_option('ppb_portal_dummy_seeded_v4', 'yes');
}
}

/* ========================================================================== */
/* 7. PENANDA BLOK DINAMIS YANG DIKELOLA VIA WP ADMIN (UNTUK FRONTEND EDITOR) */
/* ========================================================================== */
if (!function_exists('ppb_get_admin_managed_shortcode_map')) {
function ppb_get_admin_managed_shortcode_map() {
    return array(
        'ppb_dosen_roster'       => array('label' => 'Direktori Dosen & SINTA',       'url' => admin_url('admin.php?page=bk-direktori-dosen')),
        'ppb_lamdik_hub'         => array('label' => 'Akreditasi & 9 Kriteria LAMDIK', 'url' => admin_url('admin.php?page=ppb-lamdik-settings')),
        'ppb_kurikulum_rps_sap'  => array('label' => 'Mata Kuliah OBE & RPS/SAP',     'url' => admin_url('admin.php?page=ppb-mata-kuliah-manager')),
        'ppb_jadwal_ujian_list'  => array('label' => 'Jadwal Ujian & Seminar',        'url' => admin_url('edit.php?post_type=ppb_jadwal')),
        'ppb_mis_pnbp'           => array('label' => 'Hibah Riset & PkM PNBP',        'url' => admin_url('admin.php?page=ppb-akademik-settings&tab=pnbp')),
        'ppb_jurnal_bk'          => array('label' => 'Jurnal Ilmiah Prodi BK',        'url' => admin_url('admin.php?page=ppb-akademik-settings&tab=jurnal')),
        'ppb_dokumen_grid'       => array('label' => 'Dokumen Mutu (Google Drive)',   'url' => admin_url('edit.php?post_type=ppb_dokumen')),
        'ppb_prestasi_list'      => array('label' => 'Prestasi Mahasiswa',            'url' => admin_url('edit.php?post_type=ppb_prestasi')),
        'ppb_karya_list'         => array('label' => 'Karya & Inovasi Mahasiswa',     'url' => admin_url('edit.php?post_type=ppb_karya')),
        'ppb_tracer_study_view'  => array('label' => 'Tracer Study & Alumni',         'url' => admin_url('admin.php?page=ppb-kemahasiswaan-settings&tab=statistik')),
        'ppb_maba_statistik'     => array('label' => 'Statistik Maba & Daya Tampung', 'url' => admin_url('admin.php?page=ppb-kemahasiswaan-settings&tab=statistik')),
        'ppb_mbkm_kemanusiaan'   => array('label' => 'Pameran MBKM & Kemanusiaan',    'url' => admin_url('admin.php?page=ppb-kemahasiswaan-settings&tab=mbkm')),
        'ppb_inventaris_lab'     => array('label' => 'Inventaris Alat & Tes Lab BK',  'url' => admin_url('edit.php?post_type=ppb_inventaris_lab')),
        'ppb_layanan_persuratan' => array('label' => 'Template Surat & Alur SOP',     'url' => admin_url('edit.php?post_type=ppb_template_dok')),
        'ppb_lab_portals'        => array('label' => 'Layanan & Portal Lab BK',       'url' => admin_url('admin.php?page=ppb-layanan-settings&tab=umum')),
        'ppb_lab_bidang'         => array('label' => '5 Bidang Lab BK',               'url' => admin_url('admin.php?page=ppb-layanan-settings&tab=lab_bidang')),
        'ppb_lab_kegiatan'       => array('label' => 'Kegiatan Lab BK',               'url' => admin_url('admin.php?page=ppb-layanan-settings&tab=lab_kegiatan')),
        'ppb_lab_lomba'          => array('label' => 'Lomba & Event Lab BK',          'url' => admin_url('admin.php?page=ppb-layanan-settings&tab=lab_kegiatan')),
        'ppb_elibrary'           => array('label' => 'E-Library & Modul Praktikum',   'url' => admin_url('admin.php?page=ppb-elibrary-manager')),
        'ppb_sarana_prasarana'   => array('label' => 'Fasilitas & Foto Sarpras',      'url' => admin_url('admin.php?page=ppb-layanan-settings&tab=sarpras')),
        'ppb_survei_form'        => array('label' => 'Survei Kepuasan GPM',           'url' => admin_url('admin.php?page=ppb-survei-manager')),
        'ppb_berita_grid'        => array('label' => 'Warta & Berita Jurusan',        'url' => admin_url('edit.php')),
        'ppb_home_news'          => array('label' => 'Warta & Berita Beranda',        'url' => admin_url('edit.php')),
    );
}
}

add_filter('do_shortcode_tag', function($output, $tag, $attr, $m) {
    if (is_admin() || !is_user_logged_in() || !current_user_can('edit_posts')) {
        return $output;
    }
    $map = ppb_get_admin_managed_shortcode_map();
    if (!isset($map[$tag])) {
        return $output;
    }
    $info = $map[$tag];
    $raw_shortcode = isset($m[0]) ? $m[0] : '[' . $tag . ']';
    return sprintf(
        '<div class="ppb-admin-managed-zone" data-ppb-admin-label="%s" data-ppb-admin-url="%s" data-ppb-shortcode="%s">%s</div>',
        esc_attr($info['label']),
        esc_url($info['url']),
        esc_attr($raw_shortcode),
        $output
    );
}, 20, 4);

