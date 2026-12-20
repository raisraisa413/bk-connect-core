<?php
/**
 * Module: PPB FIP UNM - E-Library Interaktif & Repositori Digital Prodi BK (v2.0)
 * Description: Sistem E-Library & Repositori Multimedia (Artikel, Modul, Pedoman, Asesmen,
 *              Video Pembelajaran, Media & Referensi) dengan Halaman Detail Khusus, Diskusi
 *              Komentar Berantai, Auto-Guard Anti-Spam/Berbahaya, Moderasi Admin (WP-Admin &
 *              Frontend), Rating, Like, Bookmark, Statistik, Kurasi 6 Tipe, dan Standar UI shadcn/ui.
 * Author: Jurusan PPB / Prodi BK FIP UNM
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!defined('PPB_ELIB_DB_VERSION')) {
    define('PPB_ELIB_DB_VERSION', '2.0.0');
}

/* ========================================================================== */
/* 1. TABLE HELPERS, KATEGORI 6 TIPE, & PENGATURAN KEAMANAN                   */
/* ========================================================================== */

if (!function_exists('ppb_elibrary_items_table')) {
function ppb_elibrary_items_table() {
    global $wpdb;
    return $wpdb->prefix . 'ppb_elibrary_items';
}
}

if (!function_exists('ppb_elibrary_comments_table')) {
function ppb_elibrary_comments_table() {
    global $wpdb;
    return $wpdb->prefix . 'ppb_elibrary_comments';
}
}

if (!function_exists('ppb_elibrary_reactions_table')) {
function ppb_elibrary_reactions_table() {
    global $wpdb;
    return $wpdb->prefix . 'ppb_elibrary_reactions';
}
}

if (!function_exists('ppb_elibrary_blocked_ips_table')) {
function ppb_elibrary_blocked_ips_table() {
    global $wpdb;
    return $wpdb->prefix . 'ppb_elibrary_blocked_ips';
}
}

if (!function_exists('ppb_get_elibrary_categories')) {
function ppb_get_elibrary_categories() {
    return array(
        'artikel' => array(
            'slug'           => 'artikel',
            'label'          => 'Artikel',
            'full_label'     => 'Artikel Ilmiah & Edukasi',
            'default_format' => 'ARTIKEL',
            'icon'           => '📰',
            'cta_label'      => 'Baca Artikel',
        ),
        'modul' => array(
            'slug'           => 'modul',
            'label'          => 'Modul',
            'full_label'     => 'Modul Praktikum & Pembelajaran',
            'default_format' => 'PDF',
            'icon'           => '📘',
            'cta_label'      => 'Buka Modul',
        ),
        'buku' => array(
            'slug'           => 'buku',
            'label'          => 'Pedoman',
            'full_label'     => 'Pedoman Akademik & Buku Ajar',
            'default_format' => 'PDF',
            'icon'           => '📕',
            'cta_label'      => 'Buka Pedoman',
        ),
        'asesmen' => array(
            'slug'           => 'asesmen',
            'label'          => 'Asesmen',
            'full_label'     => 'Instrumen Asesmen BK',
            'default_format' => 'PDF',
            'icon'           => '📋',
            'cta_label'      => 'Lihat Instrumen',
        ),
        'video' => array(
            'slug'           => 'video',
            'label'          => 'Video',
            'full_label'     => 'Video Pembelajaran',
            'default_format' => 'VIDEO',
            'icon'           => '🎬',
            'cta_label'      => 'Tonton Video',
        ),
        'media' => array(
            'slug'           => 'media',
            'label'          => 'Media & Referensi',
            'full_label'     => 'Media, Slide & Referensi',
            'default_format' => 'MEDIA',
            'icon'           => '🎧',
            'cta_label'      => 'Buka Materi',
        ),
    );
}
}

if (!function_exists('ppb_get_elibrary_default_blocked_words')) {
function ppb_get_elibrary_default_blocked_words() {
    return array(
        'slot gacor',
        'judi online',
        'judol',
        'togel',
        'maxwin',
        'zeus slot',
        'pragmatic play',
        'sbobet',
        'scatter hitam',
        'deposit pulsa',
        'bocoran rtp',
        'bokep',
        'porno',
        'pinjol ilegal',
        'anjing',
        'bangsat',
        'kontol',
        'memek',
        'ngentot',
        'goblok',
        'tolol',
        'bajingan',
    );
}
}

if (!function_exists('ppb_get_elibrary_settings')) {
function ppb_get_elibrary_settings() {
    $defaults = array(
        'moderation_mode'         => 'hybrid', // 'hybrid' | 'strict'
        'block_external_links'    => 1,
        'auto_quarantine_reports' => 3,
        'rate_limit_comments'     => 5,
        'max_comment_length'      => 1500,
        'allow_submissions'       => 1,
        'blocked_words'           => implode("\n", ppb_get_elibrary_default_blocked_words()),
    );
    $saved = get_option('ppb_elibrary_settings', array());
    if (!is_array($saved)) {
        $saved = array();
    }
    $merged = array_merge($defaults, $saved);
    $merged['moderation_mode']         = in_array($merged['moderation_mode'], array('hybrid', 'strict'), true) ? $merged['moderation_mode'] : 'hybrid';
    $merged['block_external_links']    = !empty($merged['block_external_links']) ? 1 : 0;
    $merged['auto_quarantine_reports'] = max(1, min(20, (int) $merged['auto_quarantine_reports']));
    $merged['rate_limit_comments']     = max(1, min(30, (int) $merged['rate_limit_comments']));
    $merged['max_comment_length']      = max(200, min(5000, (int) $merged['max_comment_length']));
    $merged['allow_submissions']       = !empty($merged['allow_submissions']) ? 1 : 0;
    $merged['blocked_words']           = (string) $merged['blocked_words'];
    return $merged;
}
}

/* ========================================================================== */
/* 2. DEFAULT DATA & PORTAL LINKS (KOMPATIBEL DENGAN ppb-seed-data.php)       */
/* ========================================================================== */

if (!function_exists('ppb_get_elibrary_default_portal_links')) {
function ppb_get_elibrary_default_portal_links() {
    return array(
        array(
            'badge' => 'OJS · SINTA 2',
            'title' => 'Jurnal JKBK UNM',
            'sub'   => 'Jurnal Kajian Bimbingan & Konseling · E-ISSN 2549-8517',
            'cta'   => 'Portal OJS JKBK ↗',
            'href'  => 'https://journal.unm.ac.id/index.php/JKBK',
        ),
        array(
            'badge' => 'OJS · SINTA 4',
            'title' => 'Jurnal PJEC UNM',
            'sub'   => 'Pinisi Journal of Education & Counseling · E-ISSN 2809-5480',
            'cta'   => 'Portal OJS PJEC ↗',
            'href'  => 'https://ojs.unm.ac.id/PJEC',
        ),
        array(
            'badge' => '172 BUKU',
            'title' => 'Katalog Buku & Karya Dosen',
            'sub'   => 'Monograf ber-ISBN & publikasi SINTA 25 dosen PPB',
            'cta'   => 'Buka Direktori Dosen →',
            'href'  => home_url('/profil/dosen/'),
        ),
    );
}
}

if (!function_exists('ppb_get_elibrary_portal_links')) {
function ppb_get_elibrary_portal_links() {
    $saved = get_option('ppb_elibrary_portal_links', array());
    if (!is_array($saved) || empty($saved)) {
        return ppb_get_elibrary_default_portal_links();
    }
    return array_values($saved);
}
}

if (!function_exists('ppb_get_elibrary_default_items')) {
function ppb_get_elibrary_default_items() {
    return array(
        array(
            'id'             => 1,
            'kode'           => 'ELB-01',
            'slug'           => 'elb-01-modul-praktikum-konseling-individual-cbt',
            'category'       => 'modul',
            'cat_label'      => 'Modul Praktikum',
            'authors'        => 'Tim Dosen Laboratorium BK FIP UNM',
            'year'           => '2025',
            'meta'           => '64 Hlm · PDF 3.2 MB',
            'pages'          => '64 Hlm',
            'size'           => '3.2 MB',
            'format'         => 'PDF',
            'title'          => 'Modul Praktikum Konseling Individual Berbasis Kognitif-Perilaku (CBT)',
            'desc'           => 'Panduan terstruktur praktikum microcounseling dan penerapan cognitive restructuring bagi mahasiswa sarjana.',
            'summary'        => 'Panduan terstruktur praktikum microcounseling dan penerapan cognitive restructuring bagi mahasiswa sarjana.',
            'content'        => '<p>Modul praktikum ini disusun untuk membekali mahasiswa Program Studi Bimbingan dan Konseling FIP UNM dengan keterampilan klinis dasar hingga lanjutan dalam pendekatan <strong>Cognitive-Behavioral Therapy (CBT)</strong>.</p><h3>Capaian Pembelajaran</h3><ul><li>Melakukan asesmen kognitif awal menggunakan catatan pikiran otomatis (<em>automatic thought records</em>).</li><li>Mengidentifikasi distorsi kognitif konseli secara empatik dan kolaboratif.</li><li>Menerapkan teknik restrukturisasi kognitif dan tugas rumah terstruktur (<em>behavioral activation</em>).</li></ul>',
            'file_url'       => '#',
            'video_url'      => '',
            'video_duration' => '',
            'cover_url'      => '',
            'tags'           => 'CBT, Microcounseling, Praktikum BK',
            'comments_open'  => 1,
            'status'         => 'publish',
        ),
        array(
            'id'             => 2,
            'kode'           => 'ELB-02',
            'slug'           => 'elb-02-buku-pedoman-ppl-bk-sekolah',
            'category'       => 'buku',
            'cat_label'      => 'Pedoman Akademik',
            'authors'        => 'Program Studi BK FIP UNM',
            'year'           => '2025',
            'meta'           => '88 Hlm · PDF 4.1 MB',
            'pages'          => '88 Hlm',
            'size'           => '4.1 MB',
            'format'         => 'PDF',
            'title'          => 'Buku Pedoman Praktik Pengalaman Lapangan (PPL) BK Sekolah',
            'desc'           => 'Ketentuan teknis, format laporan, instrumen penilaian, dan tata tertib pelaksanaan PPL BK di SMP/SMA/SMK mitra.',
            'summary'        => 'Ketentuan teknis, format laporan, instrumen penilaian, dan tata tertib pelaksanaan PPL BK di SMP/SMA/SMK mitra.',
            'content'        => '<p>Pedoman resmi penyelenggaraan Praktik Pengalaman Lapangan (PPL) bagi mahasiswa Bimbingan dan Konseling di sekolah mitra SMP, SMA, dan SMK. Mencakup alur pembekalan, penyusunan RPL BK, pelaksanaan layanan dasar, layanan responsif, hingga evaluasi akhir bersama guru pamong dan dosen pembimbing.</p>',
            'file_url'       => '#',
            'video_url'      => '',
            'video_duration' => '',
            'cover_url'      => '',
            'tags'           => 'PPL, Pedoman, Sekolah Mitra',
            'comments_open'  => 1,
            'status'         => 'publish',
        ),
        array(
            'id'             => 3,
            'kode'           => 'ELB-03',
            'slug'           => 'elb-03-modul-asesmen-psikologis-non-tes',
            'category'       => 'asesmen',
            'cat_label'      => 'Instrumen Asesmen',
            'authors'        => 'Laboratorium BK FIP UNM',
            'year'           => '2024',
            'meta'           => '76 Hlm · PDF 2.8 MB',
            'pages'          => '76 Hlm',
            'size'           => '2.8 MB',
            'format'         => 'PDF',
            'title'          => 'Modul Asesmen Psikologis Non-Tes: Angket, Sosiometri & AUM',
            'desc'           => 'Petunjuk administrasi, skoring, tabulasi, dan interpretasi profil kebutuhan konseli menggunakan AUM dan Sosiometri.',
            'summary'        => 'Petunjuk administrasi, skoring, tabulasi, dan interpretasi profil kebutuhan konseli menggunakan AUM dan Sosiometri.',
            'content'        => '<p>Instrumen asesmen non-tes merupakan fondasi penyusunan program BK komprehensif berbasis kebutuhan peserta didik. Modul ini menjelaskan prosedur standar administrasi Alat Ungkap Masalah (AUM), sosiogram hubungan sosial kelas, observasi terstruktur, serta etika kerahasiaan data asesmen.</p>',
            'file_url'       => '#',
            'video_url'      => '',
            'video_duration' => '',
            'cover_url'      => '',
            'tags'           => 'Asesmen, Non-Tes, AUM, Sosiometri',
            'comments_open'  => 1,
            'status'         => 'publish',
        ),
        array(
            'id'             => 4,
            'kode'           => 'ELB-04',
            'slug'           => 'elb-04-pengembangan-model-bimbingan-karir-industri-4',
            'category'       => 'artikel',
            'cat_label'      => 'Artikel Ilmiah',
            'authors'        => 'Sivitas Akademika BK FIP UNM',
            'year'           => '2024',
            'meta'           => '14 Hlm · 4 Menit Baca',
            'pages'          => '14 Hlm',
            'size'           => '850 KB',
            'format'         => 'ARTIKEL',
            'title'          => 'Pengembangan Model Bimbingan Karir Berorientasi Industri 4.0',
            'desc'           => 'Kajian empiris efektivitas model bimbingan karir kontekstual dalam meningkatkan career readiness siswa menengah.',
            'summary'        => 'Kajian empiris efektivitas model bimbingan karir kontekstual dalam meningkatkan career readiness siswa menengah.',
            'content'        => '<p>Transformasi dunia kerja pada era Industri 4.0 menuntut konselor sekolah untuk memperbarui kerangka layanan bimbingan karir agar tidak sekadar berfokus pada pemilihan jurusan kuliah, melainkan juga adaptabilitas karir digital.</p><h2>Latar Belakang Kajian</h2><p>Siswa sekolah menengah kerap mengalami keraguan keputusan karir akibat cepatnya perubahan profil kompetensi kerja. Integrasi asesmen minat berbasis proyek dan portofolio keterampilan abad ke-21 membantu siswa memetakan kekuatan pribadi secara lebih realistis.</p><blockquote>Layanan bimbingan karir yang responsif menempatkan konseli sebagai perancang aktif lintasan karirnya melalui refleksi potensi dan eksplorasi peluang dunia kerja aktual.</blockquote><h3>Temuan Kunci Penerapan di Sekolah</h3><ul><li>Peningkatan skor kesiapan karir (<em>career readiness</em>) setelah 6 sesi bimbingan klasikal dan kelompok terarah.</li><li>Keterlibatan guru BK dan mitra dunia industri memperkuat relevansi informasi karir.</li><li>Penggunaan lembar refleksi digital mempermudah pemantauan perkembangan minat siswa secara berkelanjutan.</li></ul>',
            'file_url'       => '#',
            'video_url'      => '',
            'video_duration' => '',
            'cover_url'      => '',
            'tags'           => 'Bimbingan Karir, Industri 4.0, Artikel Ilmiah',
            'comments_open'  => 1,
            'status'         => 'publish',
        ),
        array(
            'id'             => 5,
            'kode'           => 'ELB-05',
            'slug'           => 'elb-05-diktat-dinamika-konseling-kelompok',
            'category'       => 'modul',
            'cat_label'      => 'Modul Pembelajaran',
            'authors'        => 'Pengampu MK Konseling Kelompok',
            'year'           => '2024',
            'meta'           => '92 Hlm · PDF 3.6 MB',
            'pages'          => '92 Hlm',
            'size'           => '3.6 MB',
            'format'         => 'PDF',
            'title'          => 'Diktat Dinamika Konseling Kelompok & Manajemen Konflik Remaja',
            'desc'           => 'Konsep tahapan pembentukan, peralihan, kegiatan, dan pengakhiran dalam kelompok serta teknik manajemen resistensi.',
            'summary'        => 'Konsep tahapan pembentukan, peralihan, kegiatan, dan pengakhiran dalam kelompok serta teknik manajemen resistensi.',
            'content'        => '<p>Diktat perkuliahan Konseling Kelompok yang membahas dinamika proses kelompok sejak tahap pembentukan (<em>forming</em>), peralihan, tahap kegiatan terapeutik, hingga pengakhiran (<em>termination</em>), disertai studi kasus penanganan resistensi anggota remaja.</p>',
            'file_url'       => '#',
            'video_url'      => '',
            'video_duration' => '',
            'cover_url'      => '',
            'tags'           => 'Konseling Kelompok, Dinamika Kelompok, Remaja',
            'comments_open'  => 1,
            'status'         => 'publish',
        ),
        array(
            'id'             => 6,
            'kode'           => 'ELB-06',
            'slug'           => 'elb-06-panduan-penulisan-skripsi-tugas-akhir-bk',
            'category'       => 'buku',
            'cat_label'      => 'Pedoman Akademik',
            'authors'        => 'GPM Program Studi BK UNM',
            'year'           => '2025',
            'meta'           => '110 Hlm · PDF 5.2 MB',
            'pages'          => '110 Hlm',
            'size'           => '5.2 MB',
            'format'         => 'PDF',
            'title'          => 'Panduan Penulisan Skripsi & Tugas Akhir Bimbingan dan Konseling',
            'desc'           => 'Standar format proposal, laporan hasil, artikel jurnal syarat yudisium, kode etik sitasi APA 7th, dan uji Turnitin.',
            'summary'        => 'Standar format proposal, laporan hasil, artikel jurnal syarat yudisium, kode etik sitasi APA 7th, dan uji Turnitin.',
            'content'        => '<p>Dokumen acuan standar penulisan tugas akhir dan artikel luaran mahasiswa Prodi Bimbingan dan Konseling FIP UNM. Mengatur sistematika penelitian eksperimen konseling, PTK-BK, penelitian pengembangan (R&amp;D), kualitatif fenomenologis, serta ketentuan sitasi APA Edisi ke-7.</p>',
            'file_url'       => '#',
            'video_url'      => '',
            'video_duration' => '',
            'cover_url'      => '',
            'tags'           => 'Skripsi, APA 7th, Tugas Akhir, GPM',
            'comments_open'  => 1,
            'status'         => 'publish',
        ),
        array(
            'id'             => 7,
            'kode'           => 'ELB-07',
            'slug'           => 'elb-07-video-pembelajaran-keterampilan-dasar-attending-empati',
            'category'       => 'video',
            'cat_label'      => 'Video Pembelajaran',
            'authors'        => 'Tim Laboratorium Microcounseling BK FIP UNM',
            'year'           => '2025',
            'meta'           => 'Video · 12:40 Menit',
            'pages'          => '',
            'size'           => '',
            'format'         => 'VIDEO',
            'title'          => 'Demonstrasi Keterampilan Attending, Refleksi Perasaan & Empati dalam Konseling',
            'desc'           => 'Materi video pembelajaran observasi sesi konseling awal, komunikasi nonverbal terapeutik, dan teknik refleksi perasaan konseli.',
            'summary'        => 'Materi video pembelajaran observasi sesi konseling awal, komunikasi nonverbal terapeutik, dan teknik refleksi perasaan konseli.',
            'content'        => '<h3>Panduan Observasi Video</h3><p>Mahasiswa dianjurkan mengamati menit demi menit posisi tubuh konselor (SOLER), kontak mata yang wajar, keselarasan nada suara, serta perbedaan antara mengulang kalimat (<em>paraphrasing</em>) dan merefleksikan afek/perasaan konseli.</p><ul><li>Catat momen transisi dari pembinaan rapport ke eksplorasi masalah.</li><li>Tuliskan alternatif respons empatik Anda pada kolom diskusi di bawah halaman ini.</li></ul>',
            'file_url'       => '#',
            'video_url'      => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
            'video_duration' => '12:40',
            'cover_url'      => '',
            'tags'           => 'Video Pembelajaran, Microcounseling, Attending, Empati',
            'comments_open'  => 1,
            'status'         => 'publish',
        ),
        array(
            'id'             => 8,
            'kode'           => 'ELB-08',
            'slug'           => 'elb-08-artikel-strategi-konseling-responsif-era-digital',
            'category'       => 'artikel',
            'cat_label'      => 'Artikel Edukasi BK',
            'authors'        => 'Gugus Penjaminan Mutu & Dosen BK FIP UNM',
            'year'           => '2026',
            'meta'           => 'Artikel · 5 Menit Baca',
            'pages'          => '',
            'size'           => '',
            'format'         => 'ARTIKEL',
            'title'          => 'Strategi Layanan Bimbingan dan Konseling Responsif bagi Kesehatan Mental Mahasiswa',
            'desc'           => 'Artikel edukatif mengenai deteksi dini stres akademik, pertolongan pertama psikologis (PFA), dan etika layanan konseling daring.',
            'summary'        => 'Artikel edukatif mengenai deteksi dini stres akademik, pertolongan pertama psikologis (PFA), dan etika layanan konseling daring.',
            'content'        => '<p>Kesehatan mental mahasiswa pada masa transisi studi menuntut layanan Bimbingan dan Konseling yang adaptif, mudah dijangkau, dan berlandaskan etika profesi yang ketat. Pendekatan layanan responsif tidak hanya bekerja ketika krisis terjadi, tetapi juga membangun jejaring dukungan sebaya yang aman.</p><h2>1. Mengenali Sinyal Awal Stres Akademik</h2><p>Perubahan pola tidur, penarikan diri dari aktivitas kelompok, hingga penurunan motivasi menyusun tugas akhir sering menjadi indikator awal yang perlu disapa secara hangat tanpa penghakiman.</p><h2>2. Prinsip Psychological First Aid (PFA) di Lingkungan Kampus</h2><ul><li><strong>Look (Mengamati):</strong> Memastikan keamanan fisik dan emosional individu serta mengidentifikasi kebutuhan mendesak.</li><li><strong>Listen (Mendengarkan):</strong> Hadir secara utuh tanpa memaksa individu menceritakan detail traumatis.</li><li><strong>Link (Menghubungkan):</strong> Memfasilitasi akses ke layanan konselor profesional atau unit perlindungan mahasiswa.</li></ul><blockquote>Konselor yang efektif menjaga keseimbangan antara kehangatan relasi terapeutik, batas kerahasiaan (confidentiality), dan rujukan kolaboratif ketika kasus melampaui kewenangan layanan dasar.</blockquote><h2>3. Diskusi Sivitas Akademika</h2><p>Bagikan pengalaman atau pertanyaan Anda mengenai penerapan layanan responsif dan etika konseling digital melalui kolom komentar interaktif di bagian bawah artikel ini.</p>',
            'file_url'       => '#',
            'video_url'      => '',
            'video_duration' => '',
            'cover_url'      => '',
            'tags'           => 'Kesehatan Mental, PFA, Etika Konseling, Layanan Responsif',
            'comments_open'  => 1,
            'status'         => 'publish',
        ),
        array(
            'id'             => 9,
            'kode'           => 'ELB-09',
            'slug'           => 'elb-09-media-referensi-slide-etika-profesi-konselor-abkin',
            'category'       => 'media',
            'cat_label'      => 'Media & Referensi',
            'authors'        => 'Tim Pengampu MK Etika Profesi BK',
            'year'           => '2025',
            'meta'           => 'Slide & Referensi · Kode Etik ABKIN',
            'pages'          => '28 Slide',
            'size'           => '',
            'format'         => 'MEDIA',
            'title'          => 'Materi Slide & Referensi Kode Etik Profesi Konselor Indonesia (ABKIN)',
            'desc'           => 'Bahan tayang dan tautan referensi prinsip kerahasiaan, informed consent, serta batasan relasi ganda dalam praktik konseling.',
            'summary'        => 'Bahan tayang dan tautan referensi prinsip kerahasiaan, informed consent, serta batasan relasi ganda dalam praktik konseling.',
            'content'        => '<p>Kumpulan materi ajar ringkas berupa poin-poin inti Kode Etik Profesi Bimbingan dan Konseling Indonesia untuk bahan diskusi kelas maupun persiapan uji kompetensi calon konselor.</p>',
            'file_url'       => '#',
            'video_url'      => '',
            'video_duration' => '',
            'cover_url'      => '',
            'tags'           => 'Etika Profesi, ABKIN, Slide Pembelajaran, Referensi',
            'comments_open'  => 1,
            'status'         => 'publish',
        ),
    );
}
}

if (!function_exists('ppb_get_elibrary_submissions')) {
function ppb_get_elibrary_submissions() {
    $subs = get_option('ppb_elibrary_submissions', array());
    return is_array($subs) ? $subs : array();
}
}

/* ========================================================================== */
/* 3. DATABASE INSTALLER & MIGRASI OTOMATIS (dbDelta)                         */
/* ========================================================================== */

if (!function_exists('ppb_elibrary_generate_unique_slug')) {
function ppb_elibrary_generate_unique_slug($base, $exclude_id = 0) {
    global $wpdb;
    $table = ppb_elibrary_items_table();
    $slug  = sanitize_title((string) $base);
    if ($slug === '') {
        $slug = 'koleksi-elibrary';
    }
    $slug = substr($slug, 0, 160);
    $candidate = $slug;
    $suffix = 2;

    if (!isset($wpdb) || !method_exists($wpdb, 'get_var')) {
        return $candidate;
    }

    while (true) {
        $existing = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT id FROM {$table} WHERE slug = %s AND id != %d LIMIT 1",
                $candidate,
                (int) $exclude_id
            )
        );
        if ($existing <= 0) {
            return $candidate;
        }
        $candidate = substr($slug, 0, 150) . '-' . $suffix;
        $suffix++;
    }
}
}

if (!function_exists('ppb_elibrary_next_kode')) {
function ppb_elibrary_next_kode() {
    global $wpdb;
    $table = ppb_elibrary_items_table();
    if (!isset($wpdb) || !method_exists($wpdb, 'get_col')) {
        return 'ELB-01';
    }
    $codes = $wpdb->get_col("SELECT kode FROM {$table}");
    $max = 0;
    foreach ((array) $codes as $c) {
        if (preg_match('/ELB-(\d+)/i', (string) $c, $m)) {
            $num = (int) $m[1];
            if ($num > $max) {
                $max = $num;
            }
        }
    }
    return sprintf('ELB-%02d', $max + 1);
}
}

if (!function_exists('ppb_elibrary_maybe_install_tables')) {
function ppb_elibrary_maybe_install_tables() {
    if (get_option('ppb_elibrary_db_version') === PPB_ELIB_DB_VERSION) {
        return;
    }
    global $wpdb;
    if (!isset($wpdb) || !method_exists($wpdb, 'get_charset_collate')) {
        return;
    }

    $items_table    = ppb_elibrary_items_table();
    $comments_table = ppb_elibrary_comments_table();
    $react_table    = ppb_elibrary_reactions_table();
    $block_table    = ppb_elibrary_blocked_ips_table();
    $charset        = $wpdb->get_charset_collate();

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    $sql_items = "CREATE TABLE {$items_table} (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        kode VARCHAR(32) NOT NULL,
        slug VARCHAR(191) NOT NULL,
        category VARCHAR(32) NOT NULL DEFAULT 'modul',
        cat_label VARCHAR(100) NOT NULL DEFAULT 'Modul Praktikum',
        title VARCHAR(255) NOT NULL,
        authors VARCHAR(255) NOT NULL DEFAULT 'Tim Dosen BK FIP UNM',
        year VARCHAR(16) NOT NULL DEFAULT '',
        format VARCHAR(32) NOT NULL DEFAULT 'PDF',
        meta VARCHAR(191) NOT NULL DEFAULT '',
        summary TEXT NOT NULL,
        content LONGTEXT NULL,
        file_url TEXT NULL,
        video_url TEXT NULL,
        video_duration VARCHAR(32) NOT NULL DEFAULT '',
        cover_url TEXT NULL,
        tags VARCHAR(255) NOT NULL DEFAULT '',
        comments_open TINYINT(1) NOT NULL DEFAULT 1,
        status VARCHAR(20) NOT NULL DEFAULT 'publish',
        views_count INT UNSIGNED NOT NULL DEFAULT 0,
        downloads_count INT UNSIGNED NOT NULL DEFAULT 0,
        likes_count INT UNSIGNED NOT NULL DEFAULT 0,
        rating_sum INT UNSIGNED NOT NULL DEFAULT 0,
        rating_count INT UNSIGNED NOT NULL DEFAULT 0,
        comments_count INT UNSIGNED NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY uniq_kode (kode),
        UNIQUE KEY uniq_slug (slug),
        KEY idx_status_cat (status, category),
        KEY idx_created (created_at),
        KEY idx_popular (views_count, likes_count),
        KEY idx_comments (comments_count)
    ) {$charset};";

    $sql_comments = "CREATE TABLE {$comments_table} (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        item_id BIGINT UNSIGNED NOT NULL,
        parent_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
        user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
        is_admin_reply TINYINT(1) NOT NULL DEFAULT 0,
        author_name VARCHAR(120) NOT NULL,
        author_role VARCHAR(32) NOT NULL DEFAULT 'mahasiswa',
        author_email VARCHAR(191) NOT NULL DEFAULT '',
        content TEXT NOT NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'approved',
        is_pinned TINYINT(1) NOT NULL DEFAULT 0,
        likes_count INT UNSIGNED NOT NULL DEFAULT 0,
        reports_count INT UNSIGNED NOT NULL DEFAULT 0,
        flag_reason VARCHAR(255) NOT NULL DEFAULT '',
        ip_hash VARCHAR(64) NOT NULL DEFAULT '',
        ip_masked VARCHAR(64) NOT NULL DEFAULT '',
        user_agent VARCHAR(191) NOT NULL DEFAULT '',
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        PRIMARY KEY  (id),
        KEY idx_item_status (item_id, status),
        KEY idx_parent (parent_id),
        KEY idx_status_created (status, created_at),
        KEY idx_reports (reports_count),
        KEY idx_ip_hash (ip_hash)
    ) {$charset};";

    $sql_reactions = "CREATE TABLE {$react_table} (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        target_type VARCHAR(20) NOT NULL,
        target_id BIGINT UNSIGNED NOT NULL,
        voter_hash VARCHAR(64) NOT NULL,
        value SMALLINT NOT NULL DEFAULT 1,
        reason VARCHAR(191) NOT NULL DEFAULT '',
        created_at DATETIME NOT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY uniq_vote (target_type, target_id, voter_hash),
        KEY idx_target (target_type, target_id)
    ) {$charset};";

    $sql_blocked = "CREATE TABLE {$block_table} (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        ip_hash VARCHAR(64) NOT NULL,
        ip_masked VARCHAR(64) NOT NULL DEFAULT '',
        reason VARCHAR(255) NOT NULL DEFAULT '',
        blocked_by BIGINT UNSIGNED NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY uniq_ip_hash (ip_hash)
    ) {$charset};";

    dbDelta($sql_items);
    dbDelta($sql_comments);
    dbDelta($sql_reactions);
    dbDelta($sql_blocked);

    // Migrasi otomatis dari option lama `ppb_elibrary_items` atau seed default
    $existing_count = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$items_table}");
    if ($existing_count === 0) {
        $legacy = get_option('ppb_elibrary_items', array());
        $source = (is_array($legacy) && !empty($legacy)) ? array_values($legacy) : ppb_get_elibrary_default_items();
        $now    = current_time('mysql');

        foreach ($source as $idx => $it) {
            $kode  = !empty($it['kode']) ? sanitize_text_field((string) $it['kode']) : sprintf('ELB-%02d', $idx + 1);
            $title = !empty($it['title']) ? sanitize_text_field((string) $it['title']) : 'Koleksi E-Library BK';
            $cat   = !empty($it['category']) ? sanitize_key((string) $it['category']) : 'modul';
            $cats  = ppb_get_elibrary_categories();
            if (!isset($cats[$cat])) {
                $cat = 'modul';
            }
            $slug_base = !empty($it['slug']) ? (string) $it['slug'] : ($kode . ' ' . $title);
            $slug      = ppb_elibrary_generate_unique_slug($slug_base);

            $raw_file  = isset($it['file_url']) ? (string) $it['file_url'] : '';
            $file_url  = function_exists('ppb_clean_document_url') ? ppb_clean_document_url($raw_file) : (($raw_file === '#') ? '' : esc_url_raw($raw_file));
            $raw_vid   = isset($it['video_url']) ? (string) $it['video_url'] : '';
            $video_url = function_exists('ppb_clean_document_url') ? ppb_clean_document_url($raw_vid) : esc_url_raw($raw_vid);
            $raw_cov   = isset($it['cover_url']) ? (string) $it['cover_url'] : '';
            $cover_url = function_exists('ppb_clean_document_url') ? ppb_clean_document_url($raw_cov) : esc_url_raw($raw_cov);

            $summary = isset($it['summary']) ? (string) $it['summary'] : (isset($it['desc']) ? (string) $it['desc'] : '');
            $content = isset($it['content']) ? wp_kses_post((string) $it['content']) : '';

            $insert_data = array(
                'kode'           => $kode,
                'slug'           => $slug,
                'category'       => $cat,
                'cat_label'      => sanitize_text_field((string) ($it['cat_label'] ?? $cats[$cat]['full_label'])),
                'title'          => $title,
                'authors'        => sanitize_text_field((string) ($it['authors'] ?? 'Tim Dosen BK FIP UNM')),
                'year'           => sanitize_text_field((string) ($it['year'] ?? date('Y'))),
                'format'         => sanitize_text_field((string) ($it['format'] ?? $cats[$cat]['default_format'])),
                'meta'           => sanitize_text_field((string) ($it['meta'] ?? '')),
                'summary'        => sanitize_textarea_field($summary),
                'content'        => $content,
                'file_url'       => $file_url,
                'video_url'      => $video_url,
                'video_duration' => sanitize_text_field((string) ($it['video_duration'] ?? '')),
                'cover_url'      => $cover_url,
                'tags'           => sanitize_text_field((string) ($it['tags'] ?? '')),
                'comments_open'  => isset($it['comments_open']) ? (int) (bool) $it['comments_open'] : 1,
                'status'         => !empty($it['status']) ? sanitize_key((string) $it['status']) : 'publish',
                'created_at'     => $now,
                'updated_at'     => $now,
            );

            $explicit_id = isset($it['id']) ? (int) $it['id'] : 0;
            if ($explicit_id > 0) {
                $exists_id = (int) $wpdb->get_var($wpdb->prepare("SELECT id FROM {$items_table} WHERE id = %d", $explicit_id));
                if ($exists_id === 0) {
                    $insert_data['id'] = $explicit_id;
                }
            }

            $wpdb->insert($items_table, $insert_data);
        }
    }

    update_option('ppb_elibrary_db_version', PPB_ELIB_DB_VERSION, false);
}
}
add_action('init', 'ppb_elibrary_maybe_install_tables', 5);

/* ========================================================================== */
/* 4. PARSER MEDIA (VIDEO EMBED, DOKUMEN PREVIEW), READING TIME & SITASI APA   */
/* ========================================================================== */

if (!function_exists('ppb_elibrary_parse_video_embed')) {
function ppb_elibrary_parse_video_embed($url) {
    $clean = function_exists('ppb_clean_document_url')
        ? ppb_clean_document_url($url)
        : esc_url_raw(trim((string) $url), array('http', 'https'));

    $empty = array(
        'provider'     => '',
        'video_id'     => '',
        'embed_url'    => '',
        'thumb_url'    => '',
        'external_url' => '',
    );

    if ($clean === '') {
        return $empty;
    }

    $parts = wp_parse_url($clean);
    $host  = isset($parts['host']) ? strtolower((string) $parts['host']) : '';
    $path  = isset($parts['path']) ? (string) $parts['path'] : '';
    $query = isset($parts['query']) ? (string) $parts['query'] : '';

    // 1. YouTube (youtube.com, youtu.be, m.youtube.com, youtube-nocookie.com)
    if (preg_match('/(^|\.)(youtube\.com|youtu\.be|youtube-nocookie\.com)$/i', $host)) {
        $yt_id = '';
        if (strpos($host, 'youtu.be') !== false) {
            if (preg_match('#^/([A-Za-z0-9_-]{11})#', $path, $m)) {
                $yt_id = $m[1];
            }
        } elseif (preg_match('#^/(?:embed|shorts|live)/([A-Za-z0-9_-]{11})#', $path, $m)) {
            $yt_id = $m[1];
        } else {
            parse_str($query, $qvars);
            if (!empty($qvars['v']) && preg_match('/^[A-Za-z0-9_-]{11}$/', (string) $qvars['v'])) {
                $yt_id = (string) $qvars['v'];
            }
        }

        if ($yt_id !== '') {
            return array(
                'provider'     => 'youtube',
                'video_id'     => $yt_id,
                'embed_url'    => 'https://www.youtube-nocookie.com/embed/' . $yt_id . '?rel=0',
                'thumb_url'    => 'https://i.ytimg.com/vi/' . $yt_id . '/hqdefault.jpg',
                'external_url' => $clean,
            );
        }
    }

    // 2. Vimeo
    if (preg_match('/(^|\.)vimeo\.com$/i', $host)) {
        if (preg_match('#/(?:video/)?(\d{5,15})#', $path, $m)) {
            $vm_id = $m[1];
            return array(
                'provider'     => 'vimeo',
                'video_id'     => $vm_id,
                'embed_url'    => 'https://player.vimeo.com/video/' . $vm_id,
                'thumb_url'    => '',
                'external_url' => $clean,
            );
        }
    }

    // 3. Google Drive Video
    if (preg_match('/(^|\.)drive\.google\.com$/i', $host)) {
        $gd_id = '';
        if (preg_match('#/file/d/([A-Za-z0-9_-]{10,})#', $path, $m)) {
            $gd_id = $m[1];
        } else {
            parse_str($query, $qvars);
            if (!empty($qvars['id']) && preg_match('/^[A-Za-z0-9_-]{10,}$/', (string) $qvars['id'])) {
                $gd_id = (string) $qvars['id'];
            }
        }
        if ($gd_id !== '') {
            return array(
                'provider'     => 'gdrive',
                'video_id'     => $gd_id,
                'embed_url'    => 'https://drive.google.com/file/d/' . $gd_id . '/preview',
                'thumb_url'    => '',
                'external_url' => $clean,
            );
        }
    }

    return array(
        'provider'     => 'external',
        'video_id'     => '',
        'embed_url'    => '',
        'thumb_url'    => '',
        'external_url' => $clean,
    );
}
}

if (!function_exists('ppb_elibrary_parse_doc_preview')) {
function ppb_elibrary_parse_doc_preview($url) {
    $clean = function_exists('ppb_clean_document_url')
        ? ppb_clean_document_url($url)
        : esc_url_raw(trim((string) $url), array('http', 'https'));

    if ($clean === '') {
        return array('type' => 'none', 'preview_url' => '', 'external_url' => '');
    }

    $parts = wp_parse_url($clean);
    $host  = isset($parts['host']) ? strtolower((string) $parts['host']) : '';
    $path  = isset($parts['path']) ? (string) $parts['path'] : '';
    $query = isset($parts['query']) ? (string) $parts['query'] : '';

    if (preg_match('/(^|\.)drive\.google\.com$/i', $host)) {
        $gd_id = '';
        if (preg_match('#/file/d/([A-Za-z0-9_-]{10,})#', $path, $m)) {
            $gd_id = $m[1];
        } else {
            parse_str($query, $qvars);
            if (!empty($qvars['id']) && preg_match('/^[A-Za-z0-9_-]{10,}$/', (string) $qvars['id'])) {
                $gd_id = (string) $qvars['id'];
            }
        }
        if ($gd_id !== '') {
            return array(
                'type'         => 'iframe',
                'preview_url'  => 'https://drive.google.com/file/d/' . $gd_id . '/preview',
                'external_url' => $clean,
            );
        }
    }

    if (preg_match('/(^|\.)docs\.google\.com$/i', $host)) {
        if (preg_match('#^/(document|presentation|spreadsheets)/d/([A-Za-z0-9_-]{10,})#', $path, $m)) {
            return array(
                'type'         => 'iframe',
                'preview_url'  => 'https://docs.google.com/' . $m[1] . '/d/' . $m[2] . '/preview',
                'external_url' => $clean,
            );
        }
    }

    $lower_path = strtolower($path);
    if (preg_match('/\.(mp3|wav|ogg|m4a)$/', $lower_path)) {
        return array('type' => 'audio', 'preview_url' => $clean, 'external_url' => $clean);
    }
    if (preg_match('/\.(jpg|jpeg|png|webp|gif)$/', $lower_path)) {
        return array('type' => 'image', 'preview_url' => $clean, 'external_url' => $clean);
    }
    if (preg_match('/\.pdf$/', $lower_path)) {
        return array('type' => 'pdf', 'preview_url' => $clean . '#view=FitH', 'external_url' => $clean);
    }

    return array('type' => 'link', 'preview_url' => '', 'external_url' => $clean);
}
}

if (!function_exists('ppb_elibrary_get_reading_time')) {
function ppb_elibrary_get_reading_time($html) {
    $words = str_word_count(wp_strip_all_tags((string) $html));
    if ($words <= 0) {
        return '';
    }
    $mins = max(1, (int) ceil($words / 200));
    return $mins . ' Menit Baca';
}
}

if (!function_exists('ppb_elibrary_format_apa_citation')) {
function ppb_elibrary_format_apa_citation($item) {
    $authors = trim((string) ($item['authors'] ?? 'Tim Dosen BK FIP UNM'));
    $year    = trim((string) ($item['year'] ?? date('Y')));
    $title   = trim((string) ($item['title'] ?? 'Koleksi E-Library'));
    $cat     = (string) ($item['category'] ?? 'modul');
    $cat_lbl = trim((string) ($item['cat_label'] ?? 'Modul Praktikum'));

    if ($cat === 'video') {
        $type_tag = '[Video Pembelajaran]';
    } elseif ($cat === 'artikel') {
        $type_tag = '[Artikel]';
    } else {
        $type_tag = '[' . $cat_lbl . ']';
    }

    $url = !empty($item['url']) ? $item['url'] : ppb_get_elibrary_item_url($item);
    return sprintf(
        '%s. (%s). %s %s. E-Library Jurusan PPB FIP Universitas Negeri Makassar. %s',
        rtrim($authors, '.'),
        $year !== '' ? $year : date('Y'),
        rtrim($title, '.'),
        $type_tag,
        $url
    );
}
}

/* ========================================================================== */
/* 5. CRUD, QUERY & NORMALISASI KOLEKSI                                       */
/* ========================================================================== */

if (!function_exists('ppb_get_elibrary_item_url')) {
function ppb_get_elibrary_item_url($item) {
    $slug = '';
    if (is_array($item)) {
        $slug = !empty($item['slug']) ? (string) $item['slug'] : (string) ($item['kode'] ?? '');
    } elseif (is_object($item)) {
        $slug = !empty($item->slug) ? (string) $item->slug : (string) ($item->kode ?? '');
    } elseif (is_string($item)) {
        $slug = $item;
    }
    $slug = trim($slug);
    if ($slug === '') {
        return home_url('/e-library/');
    }
    return home_url('/e-library/' . rawurlencode($slug) . '/');
}
}

if (!function_exists('ppb_elibrary_normalize_item_row')) {
function ppb_elibrary_normalize_item_row($row) {
    $r = is_object($row) ? get_object_vars($row) : (array) $row;
    $cats = ppb_get_elibrary_categories();

    $cat = !empty($r['category']) ? sanitize_key((string) $r['category']) : 'modul';
    if (!isset($cats[$cat])) {
        $cat = 'modul';
    }

    $id   = isset($r['id']) ? (int) $r['id'] : 0;
    $kode = !empty($r['kode']) ? (string) $r['kode'] : sprintf('ELB-%02d', max(1, $id));
    $slug = !empty($r['slug']) ? (string) $r['slug'] : sanitize_title($kode . '-' . ($r['title'] ?? ''));

    $raw_file  = isset($r['file_url']) ? (string) $r['file_url'] : '';
    $file_url  = function_exists('ppb_clean_document_url') ? ppb_clean_document_url($raw_file) : (($raw_file === '#') ? '' : trim($raw_file));
    $raw_vid   = isset($r['video_url']) ? (string) $r['video_url'] : '';
    $video_url = function_exists('ppb_clean_document_url') ? ppb_clean_document_url($raw_vid) : trim($raw_vid);
    $raw_cov   = isset($r['cover_url']) ? (string) $r['cover_url'] : '';
    $cover_url = function_exists('ppb_clean_document_url') ? ppb_clean_document_url($raw_cov) : trim($raw_cov);

    $summary = isset($r['summary']) && $r['summary'] !== ''
        ? (string) $r['summary']
        : (isset($r['desc']) ? (string) $r['desc'] : '');

    $rating_sum   = isset($r['rating_sum']) ? (int) $r['rating_sum'] : 0;
    $rating_count = isset($r['rating_count']) ? (int) $r['rating_count'] : 0;
    $rating_avg   = $rating_count > 0 ? round($rating_sum / $rating_count, 1) : 0.0;

    $thumb_url = $cover_url;
    if ($thumb_url === '' && $video_url !== '') {
        $vinfo = ppb_elibrary_parse_video_embed($video_url);
        if (!empty($vinfo['thumb_url'])) {
            $thumb_url = $vinfo['thumb_url'];
        }
    }

    $item = array(
        'id'              => $id,
        'kode'            => $kode,
        'slug'            => $slug,
        'category'        => $cat,
        'cat_label'       => !empty($r['cat_label']) ? (string) $r['cat_label'] : $cats[$cat]['full_label'],
        'title'           => !empty($r['title']) ? (string) $r['title'] : 'Koleksi E-Library BK',
        'authors'         => !empty($r['authors']) ? (string) $r['authors'] : 'Tim Dosen BK FIP UNM',
        'year'            => !empty($r['year']) ? (string) $r['year'] : date('Y'),
        'format'          => !empty($r['format']) ? (string) $r['format'] : $cats[$cat]['default_format'],
        'meta'            => isset($r['meta']) ? (string) $r['meta'] : '',
        'summary'         => $summary,
        'desc'            => $summary,
        'content'         => isset($r['content']) ? (string) $r['content'] : '',
        'file_url'        => $file_url,
        'video_url'       => $video_url,
        'video_duration'  => isset($r['video_duration']) ? (string) $r['video_duration'] : '',
        'cover_url'       => $cover_url,
        'thumb_url'       => $thumb_url,
        'tags'            => isset($r['tags']) ? (string) $r['tags'] : '',
        'comments_open'   => isset($r['comments_open']) ? (int) (bool) $r['comments_open'] : 1,
        'status'          => !empty($r['status']) ? (string) $r['status'] : 'publish',
        'views_count'     => isset($r['views_count']) ? (int) $r['views_count'] : 0,
        'downloads_count' => isset($r['downloads_count']) ? (int) $r['downloads_count'] : 0,
        'likes_count'     => isset($r['likes_count']) ? (int) $r['likes_count'] : 0,
        'rating_sum'      => $rating_sum,
        'rating_count'    => $rating_count,
        'rating_avg'      => $rating_avg,
        'comments_count'  => isset($r['comments_count']) ? (int) $r['comments_count'] : 0,
        'created_at'      => isset($r['created_at']) ? (string) $r['created_at'] : '',
        'updated_at'      => isset($r['updated_at']) ? (string) $r['updated_at'] : '',
    );

    if ($item['meta'] === '') {
        if ($cat === 'video' && $item['video_duration'] !== '') {
            $item['meta'] = 'Video · ' . $item['video_duration'];
        } elseif ($cat === 'artikel' && $item['content'] !== '') {
            $rt = ppb_elibrary_get_reading_time($item['content']);
            $item['meta'] = 'Artikel' . ($rt !== '' ? ' · ' . $rt : '');
        } else {
            $item['meta'] = $item['format'];
        }
    }

    $item['url'] = ppb_get_elibrary_item_url($item);
    return $item;
}
}

if (!function_exists('ppb_get_elibrary_items')) {
function ppb_get_elibrary_items($args = array()) {
    global $wpdb;
    $defaults = array(
        'include_draft' => false,
        'category'      => '',
        'search'        => '',
        'orderby'       => 'id_asc',
        'limit'         => 0,
    );
    $args = array_merge($defaults, is_array($args) ? $args : array());

    if (!isset($wpdb) || !method_exists($wpdb, 'get_results')) {
        $items = array();
        foreach (ppb_get_elibrary_default_items() as $def) {
            $items[] = ppb_elibrary_normalize_item_row($def);
        }
        return $items;
    }

    $table = ppb_elibrary_items_table();
    $table_exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table));
    if ($table_exists !== $table) {
        $items = array();
        foreach (ppb_get_elibrary_default_items() as $def) {
            $items[] = ppb_elibrary_normalize_item_row($def);
        }
        return $items;
    }

    $where  = array('1=1');
    $params = array();

    if (empty($args['include_draft'])) {
        $where[]  = 'status = %s';
        $params[] = 'publish';
    }
    if (!empty($args['category']) && $args['category'] !== 'all') {
        $where[]  = 'category = %s';
        $params[] = sanitize_key((string) $args['category']);
    }
    if (!empty($args['search'])) {
        $like     = '%' . $wpdb->esc_like((string) $args['search']) . '%';
        $where[]  = '(kode LIKE %s OR title LIKE %s OR authors LIKE %s OR summary LIKE %s OR tags LIKE %s)';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $order_sql = 'id ASC';
    switch ($args['orderby']) {
        case 'newest':
            $order_sql = 'created_at DESC, id DESC';
            break;
        case 'popular':
            $order_sql = '(views_count + likes_count * 3 + downloads_count * 2) DESC, id DESC';
            break;
        case 'rating':
            $order_sql = '(CASE WHEN rating_count > 0 THEN rating_sum / rating_count ELSE 0 END) DESC, rating_count DESC, id DESC';
            break;
        case 'discussed':
            $order_sql = 'comments_count DESC, views_count DESC, id DESC';
            break;
        case 'title':
            $order_sql = 'title ASC';
            break;
        case 'id_desc':
            $order_sql = 'id DESC';
            break;
    }

    $sql = 'SELECT * FROM ' . $table . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $order_sql;
    if ((int) $args['limit'] > 0) {
        $sql .= ' LIMIT ' . (int) $args['limit'];
    }

    $rows = !empty($params) ? $wpdb->get_results($wpdb->prepare($sql, $params)) : $wpdb->get_results($sql);
    $out  = array();
    foreach ((array) $rows as $r) {
        $out[] = ppb_elibrary_normalize_item_row($r);
    }
    return $out;
}
}

if (!function_exists('ppb_get_elibrary_item_by_id')) {
function ppb_get_elibrary_item_by_id($id) {
    global $wpdb;
    $id = (int) $id;
    if ($id <= 0 || !isset($wpdb) || !method_exists($wpdb, 'get_row')) {
        return null;
    }
    $table = ppb_elibrary_items_table();
    $row   = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d LIMIT 1", $id));
    return $row ? ppb_elibrary_normalize_item_row($row) : null;
}
}

if (!function_exists('ppb_get_elibrary_item_by_slug')) {
function ppb_get_elibrary_item_by_slug($slug_or_kode) {
    global $wpdb;
    $raw = trim(rawurldecode((string) $slug_or_kode));
    if ($raw === '') {
        return null;
    }
    if (!isset($wpdb) || !method_exists($wpdb, 'get_row')) {
        foreach (ppb_get_elibrary_default_items() as $def) {
            if (strcasecmp($def['slug'], $raw) === 0 || strcasecmp($def['kode'], $raw) === 0 || (string) $def['id'] === $raw) {
                return ppb_elibrary_normalize_item_row($def);
            }
        }
        return null;
    }

    $table = ppb_elibrary_items_table();
    $table_exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table));
    if ($table_exists !== $table) {
        return null;
    }

    $can_preview_draft = current_user_can('edit_posts');
    $status_clause     = $can_preview_draft ? '' : " AND status = 'publish'";

    $row = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT * FROM {$table} WHERE (slug = %s OR LOWER(kode) = LOWER(%s)) {$status_clause} LIMIT 1",
            sanitize_title($raw),
            $raw
        )
    );
    if (!$row && ctype_digit($raw)) {
        $row = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$table} WHERE id = %d {$status_clause} LIMIT 1",
                (int) $raw
            )
        );
    }

    return $row ? ppb_elibrary_normalize_item_row($row) : null;
}
}

if (!function_exists('ppb_elibrary_upsert_item')) {
function ppb_elibrary_upsert_item($data) {
    global $wpdb;
    if (!isset($wpdb) || !method_exists($wpdb, 'insert')) {
        return new WP_Error('db_unavailable', 'Database tidak tersedia.');
    }

    $table = ppb_elibrary_items_table();
    $cats  = ppb_get_elibrary_categories();

    $id    = isset($data['id']) ? (int) $data['id'] : 0;
    $kode  = strtoupper(sanitize_text_field((string) ($data['kode'] ?? '')));
    if ($id <= 0 && $kode !== '') {
        $found_id = (int) $wpdb->get_var($wpdb->prepare("SELECT id FROM {$table} WHERE UPPER(kode) = %s LIMIT 1", $kode));
        if ($found_id > 0) {
            $id = $found_id;
        }
    }

    $existing = $id > 0 ? $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d LIMIT 1", $id)) : null;

    $title = sanitize_text_field((string) ($data['title'] ?? ($existing->title ?? '')));
    if ($title === '') {
        return new WP_Error('missing_title', 'Judul koleksi tidak boleh kosong.');
    }

    if ($kode === '') {
        $kode = $existing ? (string) $existing->kode : ppb_elibrary_next_kode();
    }

    $cat = sanitize_key((string) ($data['category'] ?? ($existing->category ?? 'modul')));
    if (!isset($cats[$cat])) {
        $cat = 'modul';
    }

    $cat_label = sanitize_text_field((string) ($data['cat_label'] ?? ''));
    if ($cat_label === '') {
        $cat_label = $existing && $existing->category === $cat && !empty($existing->cat_label)
            ? (string) $existing->cat_label
            : $cats[$cat]['full_label'];
    }

    $slug_input = trim((string) ($data['slug'] ?? ''));
    if ($slug_input !== '') {
        $slug = ppb_elibrary_generate_unique_slug($slug_input, $id);
    } elseif ($existing && !empty($existing->slug)) {
        $slug = (string) $existing->slug;
    } else {
        $slug = ppb_elibrary_generate_unique_slug($kode . ' ' . $title, $id);
    }

    $raw_file  = array_key_exists('file_url', $data) ? (string) $data['file_url'] : ($existing->file_url ?? '');
    $file_url  = function_exists('ppb_clean_document_url') ? ppb_clean_document_url($raw_file) : esc_url_raw($raw_file);
    $raw_vid   = array_key_exists('video_url', $data) ? (string) $data['video_url'] : ($existing->video_url ?? '');
    $video_url = function_exists('ppb_clean_document_url') ? ppb_clean_document_url($raw_vid) : esc_url_raw($raw_vid);
    $raw_cov   = array_key_exists('cover_url', $data) ? (string) $data['cover_url'] : ($existing->cover_url ?? '');
    $cover_url = function_exists('ppb_clean_document_url') ? ppb_clean_document_url($raw_cov) : esc_url_raw($raw_cov);

    $summary = array_key_exists('summary', $data)
        ? sanitize_textarea_field((string) $data['summary'])
        : (array_key_exists('desc', $data) ? sanitize_textarea_field((string) $data['desc']) : ($existing->summary ?? ''));

    $content = array_key_exists('content', $data)
        ? wp_kses_post((string) $data['content'])
        : ($existing->content ?? '');

    $format = sanitize_text_field((string) ($data['format'] ?? ($existing->format ?? $cats[$cat]['default_format'])));
    if ($format === '') {
        $format = $cats[$cat]['default_format'];
    }

    $video_duration = array_key_exists('video_duration', $data)
        ? sanitize_text_field((string) $data['video_duration'])
        : ($existing->video_duration ?? '');

    $meta = array_key_exists('meta', $data)
        ? sanitize_text_field((string) $data['meta'])
        : ($existing->meta ?? '');

    if ($meta === '') {
        if ($cat === 'video' && $video_duration !== '') {
            $meta = 'Video · ' . $video_duration;
        } elseif ($cat === 'artikel' && $content !== '') {
            $rt = ppb_elibrary_get_reading_time($content);
            $meta = 'Artikel' . ($rt !== '' ? ' · ' . $rt : '');
        } else {
            $meta = $format;
        }
    }

    $status = sanitize_key((string) ($data['status'] ?? ($existing->status ?? 'publish')));
    if (!in_array($status, array('publish', 'draft'), true)) {
        $status = 'publish';
    }

    $comments_open = array_key_exists('comments_open', $data)
        ? ((int) (bool) $data['comments_open'])
        : ($existing ? (int) $existing->comments_open : 1);

    $now = current_time('mysql');

    $fields = array(
        'kode'           => $kode,
        'slug'           => $slug,
        'category'       => $cat,
        'cat_label'      => $cat_label,
        'title'          => $title,
        'authors'        => sanitize_text_field((string) ($data['authors'] ?? ($existing->authors ?? 'Tim Dosen BK FIP UNM'))),
        'year'           => sanitize_text_field((string) ($data['year'] ?? ($existing->year ?? date('Y')))),
        'format'         => $format,
        'meta'           => $meta,
        'summary'        => $summary,
        'content'        => $content,
        'file_url'       => $file_url,
        'video_url'      => $video_url,
        'video_duration' => $video_duration,
        'cover_url'      => $cover_url,
        'tags'           => sanitize_text_field((string) ($data['tags'] ?? ($existing->tags ?? ''))),
        'comments_open'  => $comments_open,
        'status'         => $status,
        'updated_at'     => $now,
    );

    if ($existing) {
        $res = $wpdb->update($table, $fields, array('id' => (int) $existing->id));
        if ($res === false) {
            return new WP_Error('db_update_failed', 'Gagal memperbarui koleksi E-Library.');
        }
        $saved_id = (int) $existing->id;
    } else {
        $fields['created_at'] = $now;
        $res = $wpdb->insert($table, $fields);
        if ($res === false) {
            return new WP_Error('db_insert_failed', 'Gagal menyimpan koleksi E-Library baru.');
        }
        $saved_id = (int) $wpdb->insert_id;
    }

    delete_transient('ppb_elib_admin_alerts_v2');
    do_action('ppb_elibrary_items_changed');
    return $saved_id;
}
}

if (!function_exists('ppb_elibrary_delete_item')) {
function ppb_elibrary_delete_item($id) {
    global $wpdb;
    $id = (int) $id;
    if ($id <= 0 || !isset($wpdb) || !method_exists($wpdb, 'delete')) {
        return false;
    }
    $items_table    = ppb_elibrary_items_table();
    $comments_table = ppb_elibrary_comments_table();
    $react_table    = ppb_elibrary_reactions_table();

    $comment_ids = $wpdb->get_col($wpdb->prepare("SELECT id FROM {$comments_table} WHERE item_id = %d", $id));
    if (!empty($comment_ids)) {
        $placeholders = implode(',', array_fill(0, count($comment_ids), '%d'));
        $wpdb->query($wpdb->prepare("DELETE FROM {$react_table} WHERE target_type IN ('comment_like','comment_report') AND target_id IN ({$placeholders})", $comment_ids));
    }
    $wpdb->query($wpdb->prepare("DELETE FROM {$react_table} WHERE target_type IN ('item_like','item_rate') AND target_id = %d", $id));
    $wpdb->delete($comments_table, array('item_id' => $id));
    $deleted = $wpdb->delete($items_table, array('id' => $id));

    delete_transient('ppb_elib_admin_alerts_v2');
    do_action('ppb_elibrary_items_changed');
    return $deleted !== false;
}
}

if (!function_exists('ppb_elibrary_replace_all_items')) {
function ppb_elibrary_replace_all_items($items_array) {
    global $wpdb;
    if (!isset($wpdb) || !method_exists($wpdb, 'query')) {
        return false;
    }
    $items_table    = ppb_elibrary_items_table();
    $comments_table = ppb_elibrary_comments_table();
    $react_table    = ppb_elibrary_reactions_table();

    $wpdb->query("DELETE FROM {$react_table}");
    $wpdb->query("DELETE FROM {$comments_table}");
    $wpdb->query("DELETE FROM {$items_table}");

    foreach ((array) $items_array as $it) {
        if (is_array($it) && !empty($it['title'])) {
            unset($it['id']);
            ppb_elibrary_upsert_item($it);
        }
    }
    delete_transient('ppb_elib_admin_alerts_v2');
    do_action('ppb_elibrary_items_changed');
    return true;
}
}

if (!function_exists('ppb_elibrary_recount_item_comments')) {
function ppb_elibrary_recount_item_comments($item_id) {
    global $wpdb;
    $item_id = (int) $item_id;
    if ($item_id <= 0 || !isset($wpdb) || !method_exists($wpdb, 'get_var')) {
        return 0;
    }
    $items_table    = ppb_elibrary_items_table();
    $comments_table = ppb_elibrary_comments_table();
    $count = (int) $wpdb->get_var(
        $wpdb->prepare("SELECT COUNT(*) FROM {$comments_table} WHERE item_id = %d AND status = 'approved'", $item_id)
    );
    $wpdb->update($items_table, array('comments_count' => $count), array('id' => $item_id));
    delete_transient('ppb_elib_admin_alerts_v2');
    return $count;
}
}

if (!function_exists('ppb_elibrary_get_admin_alert_counts')) {
function ppb_elibrary_get_admin_alert_counts() {
    $cached = get_transient('ppb_elib_admin_alerts_v2');
    if (is_array($cached)) {
        return $cached;
    }

    global $wpdb;
    $pending_comments  = 0;
    $reported_comments = 0;

    if (isset($wpdb) && method_exists($wpdb, 'get_var')) {
        $comments_table = ppb_elibrary_comments_table();
        $table_exists   = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $comments_table));
        if ($table_exists === $comments_table) {
            $pending_comments  = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$comments_table} WHERE status = 'pending'");
            $reported_comments = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$comments_table} WHERE status = 'approved' AND reports_count > 0");
        }
    }

    $subs = ppb_get_elibrary_submissions();
    $pending_subs = 0;
    foreach ($subs as $sub) {
        if (($sub['status'] ?? 'pending') !== 'approved') {
            $pending_subs++;
        }
    }

    $attention_comments = $pending_comments + $reported_comments;
    $result = array(
        'pending_comments'    => $pending_comments,
        'reported_comments'   => $reported_comments,
        'attention_comments'  => $attention_comments,
        'pending_submissions' => $pending_subs,
        'total_alerts'        => $attention_comments + $pending_subs,
    );
    set_transient('ppb_elib_admin_alerts_v2', $result, 60);
    return $result;
}
}

/* ========================================================================== */
/* 6. KEAMANAN KOMENTAR, AUTO-GUARD, & MODERASI                               */
/* ========================================================================== */

if (!function_exists('ppb_elibrary_get_client_ip_info')) {
function ppb_elibrary_get_client_ip_info() {
    $ip_raw = isset($_SERVER['REMOTE_ADDR']) ? trim((string) $_SERVER['REMOTE_ADDR']) : '0.0.0.0';
    $ip     = filter_var($ip_raw, FILTER_VALIDATE_IP) ? $ip_raw : '0.0.0.0';
    $salt   = function_exists('wp_salt') ? wp_salt('nonce') : 'ppb-elib-ip-salt';
    $hash   = hash('sha256', $ip . '|' . $salt . '|ppb_elib_ip');

    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        $parts  = explode('.', $ip);
        $masked = $parts[0] . '.' . $parts[1] . '.xxx.xxx';
    } elseif (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
        $parts  = explode(':', $ip);
        $masked = implode(':', array_slice($parts, 0, 2)) . ':xxxx:xxxx';
    } else {
        $masked = 'unknown';
    }

    return array(
        'ip'        => $ip,
        'ip_hash'   => $hash,
        'ip_masked' => $masked,
    );
}
}

if (!function_exists('ppb_elibrary_get_voter_hash')) {
function ppb_elibrary_get_voter_hash($client_token = '') {
    $token = sanitize_text_field((string) $client_token);
    if ($token === '' && isset($_COOKIE['ppb_elib_vid'])) {
        $token = sanitize_text_field(wp_unslash($_COOKIE['ppb_elib_vid']));
    }
    $ip_info = ppb_elibrary_get_client_ip_info();
    $salt    = function_exists('wp_salt') ? wp_salt('nonce') : 'ppb-elib-voter-salt';
    $user_id = function_exists('get_current_user_id') ? (int) get_current_user_id() : 0;
    if ($user_id > 0) {
        return hash('sha256', 'uid:' . $user_id . '|' . $salt);
    }
    $basis = $token !== '' ? ($token . '|' . $ip_info['ip_hash']) : $ip_info['ip_hash'];
    return hash('sha256', $basis . '|' . $salt);
}
}

if (!function_exists('ppb_elibrary_is_ip_blocked')) {
function ppb_elibrary_is_ip_blocked($ip_hash) {
    global $wpdb;
    if ($ip_hash === '' || !isset($wpdb) || !method_exists($wpdb, 'get_var')) {
        return false;
    }
    $table = ppb_elibrary_blocked_ips_table();
    $found = (int) $wpdb->get_var($wpdb->prepare("SELECT id FROM {$table} WHERE ip_hash = %s LIMIT 1", $ip_hash));
    return $found > 0;
}
}

if (!function_exists('ppb_elibrary_block_ip')) {
function ppb_elibrary_block_ip($ip_hash, $ip_masked = '', $reason = '') {
    global $wpdb;
    if ($ip_hash === '' || !isset($wpdb) || !method_exists($wpdb, 'get_var')) {
        return false;
    }
    $table  = ppb_elibrary_blocked_ips_table();
    $exists = (int) $wpdb->get_var($wpdb->prepare("SELECT id FROM {$table} WHERE ip_hash = %s LIMIT 1", $ip_hash));
    if ($exists > 0) {
        return true;
    }
    $res = $wpdb->insert(
        $table,
        array(
            'ip_hash'    => sanitize_text_field($ip_hash),
            'ip_masked'  => sanitize_text_field($ip_masked),
            'reason'     => sanitize_text_field($reason),
            'blocked_by' => function_exists('get_current_user_id') ? (int) get_current_user_id() : 0,
            'created_at' => current_time('mysql'),
        )
    );
    return $res !== false;
}
}

if (!function_exists('ppb_elibrary_unblock_ip')) {
function ppb_elibrary_unblock_ip($block_id) {
    global $wpdb;
    $block_id = (int) $block_id;
    if ($block_id <= 0 || !isset($wpdb) || !method_exists($wpdb, 'delete')) {
        return false;
    }
    return $wpdb->delete(ppb_elibrary_blocked_ips_table(), array('id' => $block_id)) !== false;
}
}

if (!function_exists('ppb_elibrary_evaluate_comment_safety')) {
function ppb_elibrary_evaluate_comment_safety($content, $author_name = '', $is_admin = false) {
    if ($is_admin) {
        return array('status' => 'approved', 'reason' => '');
    }

    $settings = ppb_get_elibrary_settings();
    $haystack = strtolower(trim((string) $content . ' ' . (string) $author_name));

    // 1. Cek blacklist kata/frasa terlarang
    $raw_words = preg_split('/[\r\n,]+/', (string) $settings['blocked_words']);
    foreach ((array) $raw_words as $w) {
        $word = strtolower(trim((string) $w));
        if ($word === '') {
            continue;
        }
        $matched = false;
        if (strlen($word) <= 4 && strpos($word, ' ') === false) {
            $matched = (bool) preg_match('/\b' . preg_quote($word, '/') . '\b/i', $haystack);
        } else {
            $matched = (strpos($haystack, $word) !== false);
        }
        if ($matched) {
            return array(
                'status' => 'pending',
                'reason' => 'auto:kata_terlarang (' . $word . ')',
            );
        }
    }

    // 2. Deteksi tautan eksternal dari non-Admin
    if (!empty($settings['block_external_links'])) {
        if (preg_match('/(https?:\/\/|www\.|\b[a-z0-9-]+\.(com|net|org|id|xyz|site|online|vip|win|bet|cc|io|me|ly|top|click|info)\b)/i', (string) $content)) {
            return array(
                'status' => 'pending',
                'reason' => 'auto:tautan_eksternal',
            );
        }
    }

    // 3. Mode Pre-Moderation Ketat
    if (($settings['moderation_mode'] ?? 'hybrid') === 'strict') {
        return array(
            'status' => 'pending',
            'reason' => 'moderasi_ketat',
        );
    }

    return array('status' => 'approved', 'reason' => '');
}
}

if (!function_exists('ppb_elibrary_get_role_label')) {
function ppb_elibrary_get_role_label($role) {
    $map = array(
        'admin'     => 'Admin / Pengelola Prodi',
        'dosen'     => 'Dosen',
        'mahasiswa' => 'Mahasiswa',
        'alumni'    => 'Alumni',
        'umum'      => 'Pengunjung / Praktisi',
    );
    $key = sanitize_key((string) $role);
    return $map[$key] ?? 'Pengunjung';
}
}

if (!function_exists('ppb_elibrary_format_public_comment')) {
function ppb_elibrary_format_public_comment($row, $voter_liked_ids = array(), $is_admin_viewer = false) {
    $r   = is_object($row) ? get_object_vars($row) : (array) $row;
    $id  = (int) ($r['id'] ?? 0);
    $ts  = !empty($r['created_at']) ? strtotime((string) $r['created_at']) : time();
    $now = current_time('timestamp');
    $diff_human = function_exists('human_time_diff') ? human_time_diff($ts, $now) . ' lalu' : date('d M Y H:i', $ts);

    $out = array(
        'id'                => $id,
        'item_id'           => (int) ($r['item_id'] ?? 0),
        'parent_id'         => (int) ($r['parent_id'] ?? 0),
        'is_admin_reply'    => !empty($r['is_admin_reply']),
        'author_name'       => (string) ($r['author_name'] ?? 'Pengunjung'),
        'author_role'       => (string) ($r['author_role'] ?? 'umum'),
        'author_role_label' => ppb_elibrary_get_role_label($r['author_role'] ?? 'umum'),
        'content'           => (string) ($r['content'] ?? ''),
        'status'            => (string) ($r['status'] ?? 'approved'),
        'is_pinned'         => !empty($r['is_pinned']),
        'likes_count'       => (int) ($r['likes_count'] ?? 0),
        'liked_by_me'       => in_array($id, (array) $voter_liked_ids, true),
        'time_ago'          => $diff_human,
        'created_at'        => (string) ($r['created_at'] ?? ''),
        'replies'           => array(),
    );

    if ($is_admin_viewer) {
        $out['reports_count'] = (int) ($r['reports_count'] ?? 0);
        $out['flag_reason']   = (string) ($r['flag_reason'] ?? '');
        $out['ip_masked']     = (string) ($r['ip_masked'] ?? '');
        $out['can_block_ip']  = empty($r['is_admin_reply']) && !empty($r['ip_hash']);
    }

    return $out;
}
}

if (!function_exists('ppb_elibrary_get_comments_for_item')) {
function ppb_elibrary_get_comments_for_item($item_id, $sort = 'newest', $voter_hash = '', $is_admin_viewer = false) {
    global $wpdb;
    $item_id = (int) $item_id;
    $empty   = array(
        'comments'         => array(),
        'total_approved'   => 0,
        'pending_count'    => 0,
        'pending_comments' => array(),
    );

    if ($item_id <= 0 || !isset($wpdb) || !method_exists($wpdb, 'get_results')) {
        return $empty;
    }

    $comments_table = ppb_elibrary_comments_table();
    $react_table    = ppb_elibrary_reactions_table();

    $rows = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT * FROM {$comments_table} WHERE item_id = %d AND status = 'approved' ORDER BY is_pinned DESC, created_at ASC",
            $item_id
        )
    );

    $liked_ids = array();
    if ($voter_hash !== '' && !empty($rows)) {
        $ids = array();
        foreach ($rows as $r) {
            $ids[] = (int) $r->id;
        }
        $placeholders = implode(',', array_fill(0, count($ids), '%d'));
        $params = array_merge(array($voter_hash), $ids);
        $liked_rows = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT target_id FROM {$react_table} WHERE target_type = 'comment_like' AND voter_hash = %s AND target_id IN ({$placeholders})",
                $params
            )
        );
        $liked_ids = array_map('intval', (array) $liked_rows);
    }

    $top_level = array();
    $replies   = array();
    foreach ((array) $rows as $row) {
        $formatted = ppb_elibrary_format_public_comment($row, $liked_ids, $is_admin_viewer);
        if ((int) $row->parent_id === 0) {
            $top_level[$formatted['id']] = $formatted;
        } else {
            $replies[] = $formatted;
        }
    }

    foreach ($replies as $rep) {
        $pid = (int) $rep['parent_id'];
        if (isset($top_level[$pid])) {
            $top_level[$pid]['replies'][] = $rep;
        }
    }

    $list = array_values($top_level);
    usort($list, function($a, $b) use ($sort) {
        if ($a['is_pinned'] !== $b['is_pinned']) {
            return $a['is_pinned'] ? -1 : 1;
        }
        if ($sort === 'popular') {
            if ($a['likes_count'] !== $b['likes_count']) {
                return $b['likes_count'] <=> $a['likes_count'];
            }
        }
        return strcmp($b['created_at'], $a['created_at']);
    });

    $pending_comments = array();
    if ($is_admin_viewer) {
        $pend_rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$comments_table} WHERE item_id = %d AND (status = 'pending' OR (status = 'approved' AND reports_count > 0)) ORDER BY created_at DESC LIMIT 30",
                $item_id
            )
        );
        foreach ((array) $pend_rows as $pr) {
            $pending_comments[] = ppb_elibrary_format_public_comment($pr, $liked_ids, true);
        }
    }

    return array(
        'comments'         => $list,
        'total_approved'   => count((array) $rows),
        'pending_count'    => count($pending_comments),
        'pending_comments' => $pending_comments,
    );
}
}

/* ========================================================================== */
/* 7. AJAX ENDPOINTS (PUBLIK & ADMIN-ONLY)                                    */
/* ========================================================================== */

if (!function_exists('ppb_ajax_elibrary_load_comments')) {
function ppb_ajax_elibrary_load_comments() {
    check_ajax_referer('ppb_elibrary_public_nonce', 'nonce');

    $item_id       = isset($_REQUEST['item_id']) ? (int) $_REQUEST['item_id'] : 0;
    $sort          = isset($_REQUEST['sort']) ? sanitize_key((string) wp_unslash($_REQUEST['sort'])) : 'newest';
    $visitor_token = isset($_REQUEST['visitor_token']) ? sanitize_text_field(wp_unslash($_REQUEST['visitor_token'])) : '';
    $voter_hash    = ppb_elibrary_get_voter_hash($visitor_token);
    $is_admin      = current_user_can('edit_posts');

    $data = ppb_elibrary_get_comments_for_item($item_id, $sort, $voter_hash, $is_admin);
    wp_send_json_success($data);
}
}
add_action('wp_ajax_ppb_elibrary_load_comments', 'ppb_ajax_elibrary_load_comments');
add_action('wp_ajax_nopriv_ppb_elibrary_load_comments', 'ppb_ajax_elibrary_load_comments');

if (!function_exists('ppb_ajax_elibrary_submit_comment')) {
function ppb_ajax_elibrary_submit_comment() {
    check_ajax_referer('ppb_elibrary_public_nonce', 'nonce');

    if (!empty($_POST['website_url'])) {
        wp_send_json_error(array('message' => 'Permintaan tidak valid.'), 400);
    }

    $item_id       = isset($_POST['item_id']) ? (int) $_POST['item_id'] : 0;
    $parent_id     = isset($_POST['parent_id']) ? (int) $_POST['parent_id'] : 0;
    $visitor_token = isset($_POST['visitor_token']) ? sanitize_text_field(wp_unslash($_POST['visitor_token'])) : '';
    $content       = isset($_POST['content']) ? trim(sanitize_textarea_field(wp_unslash($_POST['content']))) : '';

    $item = ppb_get_elibrary_item_by_id($item_id);
    if (!$item || ($item['status'] !== 'publish' && !current_user_can('edit_posts'))) {
        wp_send_json_error(array('message' => 'Koleksi tidak ditemukan.'), 404);
    }

    $is_admin = current_user_can('edit_posts');
    if (empty($item['comments_open']) && !$is_admin) {
        wp_send_json_error(array('message' => 'Kolom diskusi pada koleksi ini sedang ditutup oleh Admin.'), 403);
    }

    $ip_info = ppb_elibrary_get_client_ip_info();
    if (!$is_admin && ppb_elibrary_is_ip_blocked($ip_info['ip_hash'])) {
        wp_send_json_error(array('message' => 'Akses komentar dari perangkat Anda telah dibatasi oleh Admin.'), 403);
    }

    $settings = ppb_get_elibrary_settings();
    if (!$is_admin && function_exists('ppb_check_public_rate_limit')) {
        if (!ppb_check_public_rate_limit('elibrary_comment', $settings['rate_limit_comments'], 600)) {
            wp_send_json_error(array('message' => 'Anda mengirim komentar terlalu cepat. Silakan tunggu beberapa menit sebelum berkomentar kembali.'), 429);
        }
    }

    $len = function_exists('mb_strlen') ? mb_strlen($content, 'UTF-8') : strlen($content);
    if ($len < 3) {
        wp_send_json_error(array('message' => 'Komentar terlalu singkat (minimal 3 karakter).'), 400);
    }
    if ($len > (int) $settings['max_comment_length']) {
        wp_send_json_error(array('message' => 'Komentar melebihi batas maksimal ' . (int) $settings['max_comment_length'] . ' karakter.'), 400);
    }

    if ($is_admin) {
        $u            = wp_get_current_user();
        $user_id      = (int) $u->ID;
        $author_name  = !empty($u->display_name) ? $u->display_name : 'Admin Prodi BK';
        $author_role  = 'admin';
        $author_email = (string) $u->user_email;
    } else {
        $user_id      = 0;
        $author_name  = isset($_POST['author_name']) ? trim(sanitize_text_field(wp_unslash($_POST['author_name']))) : '';
        $author_role  = isset($_POST['author_role']) ? sanitize_key(wp_unslash($_POST['author_role'])) : 'mahasiswa';
        $author_email = isset($_POST['author_email']) ? sanitize_email(wp_unslash($_POST['author_email'])) : '';

        if (!in_array($author_role, array('mahasiswa', 'dosen', 'alumni', 'umum'), true)) {
            $author_role = 'mahasiswa';
        }
        $name_len = function_exists('mb_strlen') ? mb_strlen($author_name, 'UTF-8') : strlen($author_name);
        if ($name_len < 2 || $name_len > 80) {
            wp_send_json_error(array('message' => 'Mohon isi nama lengkap/panggilan (2–80 karakter).'), 400);
        }
    }

    global $wpdb;
    $comments_table = ppb_elibrary_comments_table();

    // Pastikan threading maksimal 2 tingkat (root + balasan)
    if ($parent_id > 0) {
        $parent_row = $wpdb->get_row(
            $wpdb->prepare("SELECT id, item_id, parent_id FROM {$comments_table} WHERE id = %d AND item_id = %d LIMIT 1", $parent_id, $item_id)
        );
        if (!$parent_row) {
            $parent_id = 0;
        } elseif ((int) $parent_row->parent_id > 0) {
            $parent_id = (int) $parent_row->parent_id;
        }
    }

    $safety = ppb_elibrary_evaluate_comment_safety($content, $author_name, $is_admin);
    $now    = current_time('mysql');
    $ua     = isset($_SERVER['HTTP_USER_AGENT']) ? substr(sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])), 0, 190) : '';

    $inserted = $wpdb->insert(
        $comments_table,
        array(
            'item_id'        => $item_id,
            'parent_id'      => $parent_id,
            'user_id'        => $user_id,
            'is_admin_reply' => $is_admin ? 1 : 0,
            'author_name'    => $author_name,
            'author_role'    => $author_role,
            'author_email'   => $author_email,
            'content'        => $content,
            'status'         => $safety['status'],
            'is_pinned'      => 0,
            'likes_count'    => 0,
            'reports_count'  => 0,
            'flag_reason'    => $safety['reason'],
            'ip_hash'        => $ip_info['ip_hash'],
            'ip_masked'      => $ip_info['ip_masked'],
            'user_agent'     => $ua,
            'created_at'     => $now,
            'updated_at'     => $now,
        )
    );

    if ($inserted === false) {
        wp_send_json_error(array('message' => 'Gagal menyimpan komentar. Silakan coba kembali.'), 500);
    }

    $new_id         = (int) $wpdb->insert_id;
    $comments_count = ppb_elibrary_recount_item_comments($item_id);
    $new_row        = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$comments_table} WHERE id = %d LIMIT 1", $new_id));
    $voter_hash     = ppb_elibrary_get_voter_hash($visitor_token);

    if ($safety['status'] === 'pending') {
        wp_send_json_success(array(
            'status'         => 'pending',
            'comments_count' => $comments_count,
            'message'        => 'Komentar Anda telah diterima dan sedang menunggu peninjauan moderator sebelum ditampilkan.',
        ));
    }

    wp_send_json_success(array(
        'status'         => 'approved',
        'comment'        => ppb_elibrary_format_public_comment($new_row, array(), $is_admin),
        'comments_count' => $comments_count,
        'message'        => 'Komentar berhasil dipublikasikan.',
    ));
}
}
add_action('wp_ajax_ppb_elibrary_submit_comment', 'ppb_ajax_elibrary_submit_comment');
add_action('wp_ajax_nopriv_ppb_elibrary_submit_comment', 'ppb_ajax_elibrary_submit_comment');

if (!function_exists('ppb_ajax_elibrary_react')) {
function ppb_ajax_elibrary_react() {
    check_ajax_referer('ppb_elibrary_public_nonce', 'nonce');

    if (function_exists('ppb_check_public_rate_limit') && !ppb_check_public_rate_limit('elibrary_react', 60, 600)) {
        wp_send_json_error(array('message' => 'Terlalu banyak interaksi dalam waktu singkat. Coba sesaat lagi.'), 429);
    }

    global $wpdb;
    $type          = isset($_POST['type']) ? sanitize_key(wp_unslash($_POST['type'])) : '';
    $target_id     = isset($_POST['target_id']) ? (int) $_POST['target_id'] : 0;
    $value         = isset($_POST['value']) ? (int) $_POST['value'] : 1;
    $reason        = isset($_POST['reason']) ? sanitize_text_field(wp_unslash($_POST['reason'])) : '';
    $visitor_token = isset($_POST['visitor_token']) ? sanitize_text_field(wp_unslash($_POST['visitor_token'])) : '';
    $voter_hash    = ppb_elibrary_get_voter_hash($visitor_token);

    if (!in_array($type, array('item_like', 'item_rate', 'comment_like', 'comment_report'), true) || $target_id <= 0) {
        wp_send_json_error(array('message' => 'Parameter reaksi tidak valid.'), 400);
    }

    $items_table    = ppb_elibrary_items_table();
    $comments_table = ppb_elibrary_comments_table();
    $react_table    = ppb_elibrary_reactions_table();
    $now            = current_time('mysql');

    if ($type === 'item_like') {
        $existing = (int) $wpdb->get_var(
            $wpdb->prepare("SELECT id FROM {$react_table} WHERE target_type = 'item_like' AND target_id = %d AND voter_hash = %s LIMIT 1", $target_id, $voter_hash)
        );
        if ($existing > 0) {
            $wpdb->delete($react_table, array('id' => $existing));
            $active = false;
        } else {
            $wpdb->insert($react_table, array(
                'target_type' => 'item_like',
                'target_id'   => $target_id,
                'voter_hash'  => $voter_hash,
                'value'       => 1,
                'reason'      => '',
                'created_at'  => $now,
            ));
            $active = true;
        }
        $likes_count = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$react_table} WHERE target_type = 'item_like' AND target_id = %d", $target_id));
        $wpdb->update($items_table, array('likes_count' => $likes_count), array('id' => $target_id));
        wp_send_json_success(array('active' => $active, 'likes_count' => $likes_count));
    }

    if ($type === 'item_rate') {
        if ($value < 1 || $value > 5) {
            wp_send_json_error(array('message' => 'Nilai rating harus antara 1 sampai 5 bintang.'), 400);
        }
        $existing = (int) $wpdb->get_var(
            $wpdb->prepare("SELECT id FROM {$react_table} WHERE target_type = 'item_rate' AND target_id = %d AND voter_hash = %s LIMIT 1", $target_id, $voter_hash)
        );
        if ($existing > 0) {
            $wpdb->update($react_table, array('value' => $value, 'created_at' => $now), array('id' => $existing));
        } else {
            $wpdb->insert($react_table, array(
                'target_type' => 'item_rate',
                'target_id'   => $target_id,
                'voter_hash'  => $voter_hash,
                'value'       => $value,
                'reason'      => '',
                'created_at'  => $now,
            ));
        }
        $agg = $wpdb->get_row($wpdb->prepare("SELECT COALESCE(SUM(value),0) AS rsum, COUNT(*) AS rcnt FROM {$react_table} WHERE target_type = 'item_rate' AND target_id = %d", $target_id));
        $rsum = $agg ? (int) $agg->rsum : 0;
        $rcnt = $agg ? (int) $agg->rcnt : 0;
        $wpdb->update($items_table, array('rating_sum' => $rsum, 'rating_count' => $rcnt), array('id' => $target_id));
        $ravg = $rcnt > 0 ? round($rsum / $rcnt, 1) : 0.0;
        wp_send_json_success(array(
            'my_rating'    => $value,
            'rating_avg'   => $ravg,
            'rating_count' => $rcnt,
        ));
    }

    if ($type === 'comment_like') {
        $existing = (int) $wpdb->get_var(
            $wpdb->prepare("SELECT id FROM {$react_table} WHERE target_type = 'comment_like' AND target_id = %d AND voter_hash = %s LIMIT 1", $target_id, $voter_hash)
        );
        if ($existing > 0) {
            $wpdb->delete($react_table, array('id' => $existing));
            $active = false;
        } else {
            $wpdb->insert($react_table, array(
                'target_type' => 'comment_like',
                'target_id'   => $target_id,
                'voter_hash'  => $voter_hash,
                'value'       => 1,
                'reason'      => '',
                'created_at'  => $now,
            ));
            $active = true;
        }
        $likes_count = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$react_table} WHERE target_type = 'comment_like' AND target_id = %d", $target_id));
        $wpdb->update($comments_table, array('likes_count' => $likes_count), array('id' => $target_id));
        wp_send_json_success(array('active' => $active, 'likes_count' => $likes_count));
    }

    if ($type === 'comment_report') {
        $comment_row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$comments_table} WHERE id = %d LIMIT 1", $target_id));
        if (!$comment_row) {
            wp_send_json_error(array('message' => 'Komentar tidak ditemukan.'), 404);
        }
        $already = (int) $wpdb->get_var(
            $wpdb->prepare("SELECT id FROM {$react_table} WHERE target_type = 'comment_report' AND target_id = %d AND voter_hash = %s LIMIT 1", $target_id, $voter_hash)
        );
        if ($already > 0) {
            wp_send_json_error(array('message' => 'Anda sudah melaporkan komentar ini sebelumnya.'), 409);
        }

        if ($reason === '') {
            $reason = 'Konten Tidak Pantas';
        }

        $wpdb->insert($react_table, array(
            'target_type' => 'comment_report',
            'target_id'   => $target_id,
            'voter_hash'  => $voter_hash,
            'value'       => 1,
            'reason'      => $reason,
            'created_at'  => $now,
        ));

        $reports_count = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$react_table} WHERE target_type = 'comment_report' AND target_id = %d", $target_id));
        $settings      = ppb_get_elibrary_settings();
        $threshold     = (int) $settings['auto_quarantine_reports'];

        $new_status  = (string) $comment_row->status;
        $flag_reason = trim((string) $comment_row->flag_reason);
        $flag_note   = 'report:' . $reason;
        if ($flag_reason === '') {
            $flag_reason = $flag_note;
        } elseif (strpos($flag_reason, $flag_note) === false) {
            $flag_reason = substr($flag_reason . '; ' . $flag_note, 0, 250);
        }

        $quarantined = false;
        if ($reports_count >= $threshold && empty($comment_row->is_admin_reply) && $new_status === 'approved') {
            $new_status  = 'pending';
            $quarantined = true;
        }

        $wpdb->update(
            $comments_table,
            array(
                'reports_count' => $reports_count,
                'flag_reason'   => $flag_reason,
                'status'        => $new_status,
                'updated_at'    => $now,
            ),
            array('id' => $target_id)
        );

        $comments_count = ppb_elibrary_recount_item_comments((int) $comment_row->item_id);

        wp_send_json_success(array(
            'quarantined'    => $quarantined,
            'reports_count'  => $reports_count,
            'comments_count' => $comments_count,
            'message'        => $quarantined
                ? 'Laporan diterima. Komentar otomatis dikarantina untuk ditinjau Admin.'
                : 'Laporan Anda telah dicatat untuk ditinjau Admin.',
        ));
    }
}
}
add_action('wp_ajax_ppb_elibrary_react', 'ppb_ajax_elibrary_react');
add_action('wp_ajax_nopriv_ppb_elibrary_react', 'ppb_ajax_elibrary_react');

if (!function_exists('ppb_ajax_elibrary_track_metric')) {
function ppb_ajax_elibrary_track_metric() {
    check_ajax_referer('ppb_elibrary_public_nonce', 'nonce');

    $item_id       = isset($_POST['item_id']) ? (int) $_POST['item_id'] : 0;
    $metric        = isset($_POST['metric']) ? sanitize_key(wp_unslash($_POST['metric'])) : '';
    $visitor_token = isset($_POST['visitor_token']) ? sanitize_text_field(wp_unslash($_POST['visitor_token'])) : '';
    $voter_hash    = ppb_elibrary_get_voter_hash($visitor_token);

    if ($item_id <= 0 || !in_array($metric, array('view', 'download'), true)) {
        wp_send_json_error(array('message' => 'Parameter metrik tidak valid.'), 400);
    }

    global $wpdb;
    $items_table = ppb_elibrary_items_table();

    if ($metric === 'view') {
        $tkey = 'ppb_elib_v_' . $item_id . '_' . substr($voter_hash, 0, 16);
        if (false === get_transient($tkey)) {
            $wpdb->query($wpdb->prepare("UPDATE {$items_table} SET views_count = views_count + 1 WHERE id = %d", $item_id));
            set_transient($tkey, 1, 30 * MINUTE_IN_SECONDS);
        }
    } elseif ($metric === 'download') {
        $tkey = 'ppb_elib_d_' . $item_id . '_' . substr($voter_hash, 0, 16);
        if (false === get_transient($tkey)) {
            $wpdb->query($wpdb->prepare("UPDATE {$items_table} SET downloads_count = downloads_count + 1 WHERE id = %d", $item_id));
            set_transient($tkey, 1, 5 * MINUTE_IN_SECONDS);
        }
    }

    $counts = $wpdb->get_row($wpdb->prepare("SELECT views_count, downloads_count FROM {$items_table} WHERE id = %d LIMIT 1", $item_id));
    wp_send_json_success(array(
        'views_count'     => $counts ? (int) $counts->views_count : 0,
        'downloads_count' => $counts ? (int) $counts->downloads_count : 0,
    ));
}
}
add_action('wp_ajax_ppb_elibrary_track_metric', 'ppb_ajax_elibrary_track_metric');
add_action('wp_ajax_nopriv_ppb_elibrary_track_metric', 'ppb_ajax_elibrary_track_metric');

if (!function_exists('ppb_ajax_elibrary_admin_moderate_comment')) {
function ppb_ajax_elibrary_admin_moderate_comment() {
    if (!current_user_can('edit_posts')) {
        wp_send_json_error(array('message' => 'Akses ditolak. Hanya Admin/Editor yang dapat memoderasi.'), 403);
    }
    check_ajax_referer('ppb_elibrary_admin_nonce', 'nonce');

    global $wpdb;
    $mod_action     = isset($_POST['mod_action']) ? sanitize_key(wp_unslash($_POST['mod_action'])) : '';
    $comment_id     = isset($_POST['comment_id']) ? (int) $_POST['comment_id'] : 0;
    $item_id        = isset($_POST['item_id']) ? (int) $_POST['item_id'] : 0;
    $comments_table = ppb_elibrary_comments_table();
    $items_table    = ppb_elibrary_items_table();
    $react_table    = ppb_elibrary_reactions_table();
    $now            = current_time('mysql');

    if ($mod_action === 'toggle_comments_open') {
        $item = ppb_get_elibrary_item_by_id($item_id);
        if (!$item) {
            wp_send_json_error(array('message' => 'Koleksi tidak ditemukan.'), 404);
        }
        $new_open = empty($item['comments_open']) ? 1 : 0;
        $wpdb->update($items_table, array('comments_open' => $new_open, 'updated_at' => $now), array('id' => $item_id));
        wp_send_json_success(array(
            'comments_open' => $new_open,
            'message'       => $new_open ? 'Kolom diskusi dibuka kembali.' : 'Kolom diskusi ditutup untuk pengunjung.',
        ));
    }

    if ($comment_id <= 0) {
        wp_send_json_error(array('message' => 'ID komentar tidak valid.'), 400);
    }

    $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$comments_table} WHERE id = %d LIMIT 1", $comment_id));
    if (!$row) {
        wp_send_json_error(array('message' => 'Komentar tidak ditemukan.'), 404);
    }
    $target_item_id = (int) $row->item_id;
    $msg = 'Aksi moderasi berhasil diterapkan.';

    switch ($mod_action) {
        case 'approve':
            $wpdb->update($comments_table, array('status' => 'approved', 'reports_count' => 0, 'flag_reason' => '', 'updated_at' => $now), array('id' => $comment_id));
            $msg = 'Komentar disetujui dan ditampilkan ke publik.';
            break;
        case 'hide':
            $wpdb->update($comments_table, array('status' => 'hidden', 'updated_at' => $now), array('id' => $comment_id));
            $msg = 'Komentar disembunyikan dari halaman publik.';
            break;
        case 'spam':
            $wpdb->update($comments_table, array('status' => 'spam', 'updated_at' => $now), array('id' => $comment_id));
            $msg = 'Komentar ditandai sebagai Spam.';
            break;
        case 'delete':
            $child_ids = $wpdb->get_col($wpdb->prepare("SELECT id FROM {$comments_table} WHERE parent_id = %d", $comment_id));
            $del_ids   = array_merge(array($comment_id), array_map('intval', (array) $child_ids));
            $ph        = implode(',', array_fill(0, count($del_ids), '%d'));
            $wpdb->query($wpdb->prepare("DELETE FROM {$react_table} WHERE target_type IN ('comment_like','comment_report') AND target_id IN ({$ph})", $del_ids));
            $wpdb->query($wpdb->prepare("DELETE FROM {$comments_table} WHERE id IN ({$ph})", $del_ids));
            $msg = 'Komentar (beserta balasannya) berhasil dihapus permanen.';
            break;
        case 'pin':
            $wpdb->update($comments_table, array('is_pinned' => 1, 'updated_at' => $now), array('id' => $comment_id));
            $msg = 'Komentar disematkan di urutan teratas.';
            break;
        case 'unpin':
            $wpdb->update($comments_table, array('is_pinned' => 0, 'updated_at' => $now), array('id' => $comment_id));
            $msg = 'Sematan komentar dilepas.';
            break;
        case 'block_ip':
            if (!empty($row->is_admin_reply) || empty($row->ip_hash)) {
                wp_send_json_error(array('message' => 'IP komentar ini tidak dapat diblokir.'), 400);
            }
            ppb_elibrary_block_ip((string) $row->ip_hash, (string) $row->ip_masked, 'Diblokir dari moderasi komentar #' . $comment_id);
            $wpdb->update($comments_table, array('status' => 'spam', 'updated_at' => $now), array('id' => $comment_id));
            $msg = 'IP ' . esc_html((string) $row->ip_masked) . ' diblokir & komentar dipindah ke Spam.';
            break;
        case 'admin_reply':
            $reply_text = isset($_POST['content']) ? trim(sanitize_textarea_field(wp_unslash($_POST['content']))) : '';
            if (strlen($reply_text) < 2) {
                wp_send_json_error(array('message' => 'Isi balasan tidak boleh kosong.'), 400);
            }
            $parent_id = ((int) $row->parent_id > 0) ? (int) $row->parent_id : $comment_id;
            $u         = wp_get_current_user();
            $ip_info   = ppb_elibrary_get_client_ip_info();
            $wpdb->insert($comments_table, array(
                'item_id'        => $target_item_id,
                'parent_id'      => $parent_id,
                'user_id'        => (int) $u->ID,
                'is_admin_reply' => 1,
                'author_name'    => !empty($u->display_name) ? $u->display_name : 'Admin Prodi BK',
                'author_role'    => 'admin',
                'author_email'   => (string) $u->user_email,
                'content'        => $reply_text,
                'status'         => 'approved',
                'is_pinned'      => 0,
                'likes_count'    => 0,
                'reports_count'  => 0,
                'flag_reason'    => '',
                'ip_hash'        => $ip_info['ip_hash'],
                'ip_masked'      => $ip_info['ip_masked'],
                'user_agent'     => 'WP-Admin-Reply',
                'created_at'     => $now,
                'updated_at'     => $now,
            ));
            $msg = 'Balasan resmi Admin berhasil diterbitkan.';
            break;
        default:
            wp_send_json_error(array('message' => 'Aksi moderasi tidak dikenal.'), 400);
    }

    $comments_count = ppb_elibrary_recount_item_comments($target_item_id);
    wp_send_json_success(array(
        'message'        => $msg,
        'comments_count' => $comments_count,
    ));
}
}
add_action('wp_ajax_ppb_elibrary_admin_moderate_comment', 'ppb_ajax_elibrary_admin_moderate_comment');

if (!function_exists('ppb_ajax_submit_elibrary')) {
function ppb_ajax_submit_elibrary() {
    check_ajax_referer('ppb_elibrary_submit_nonce', 'nonce');

    $settings = ppb_get_elibrary_settings();
    if (empty($settings['allow_submissions'])) {
        wp_send_json_error(array('message' => 'Formulir pengajuan karya publik sedang dinonaktifkan oleh Admin.'), 403);
    }

    if (!empty($_POST['website_url'])) {
        wp_send_json_error(array('message' => 'Permintaan tidak valid.'), 400);
    }

    if (function_exists('ppb_check_public_rate_limit') && !ppb_check_public_rate_limit('elibrary_submit', 5, 900)) {
        wp_send_json_error(array('message' => 'Batas pengajuan sementara tercapai. Silakan coba beberapa menit lagi.'), 429);
    }

    $cats      = ppb_get_elibrary_categories();
    $title     = isset($_POST['title']) ? sanitize_text_field(wp_unslash($_POST['title'])) : '';
    $cat_slug  = isset($_POST['category_slug']) ? sanitize_key(wp_unslash($_POST['category_slug'])) : '';
    $category  = isset($_POST['category']) ? sanitize_text_field(wp_unslash($_POST['category'])) : '';
    $author    = isset($_POST['author']) ? sanitize_text_field(wp_unslash($_POST['author'])) : '';
    $raw_url   = isset($_POST['file_url']) ? wp_unslash($_POST['file_url']) : '';
    $file_url  = function_exists('ppb_clean_document_url') ? ppb_clean_document_url($raw_url) : esc_url_raw($raw_url, array('http', 'https'));
    $raw_vid   = isset($_POST['video_url']) ? wp_unslash($_POST['video_url']) : '';
    $video_url = function_exists('ppb_clean_document_url') ? ppb_clean_document_url($raw_vid) : esc_url_raw($raw_vid, array('http', 'https'));
    $vid_dur   = isset($_POST['video_duration']) ? sanitize_text_field(wp_unslash($_POST['video_duration'])) : '';
    $art_draft = isset($_POST['article_draft']) ? wp_kses_post(wp_unslash($_POST['article_draft'])) : '';
    $notes     = isset($_POST['notes']) ? sanitize_textarea_field(wp_unslash($_POST['notes'])) : '';

    if ($cat_slug === '' || !isset($cats[$cat_slug])) {
        $lower_cat = strtolower($category);
        if (strpos($lower_cat, 'video') !== false) {
            $cat_slug = 'video';
        } elseif (strpos($lower_cat, 'artikel') !== false) {
            $cat_slug = 'artikel';
        } elseif (strpos($lower_cat, 'pedoman') !== false || strpos($lower_cat, 'buku') !== false) {
            $cat_slug = 'buku';
        } elseif (strpos($lower_cat, 'asesmen') !== false) {
            $cat_slug = 'asesmen';
        } elseif (strpos($lower_cat, 'media') !== false || strpos($lower_cat, 'slide') !== false || strpos($lower_cat, 'referensi') !== false) {
            $cat_slug = 'media';
        } else {
            $cat_slug = 'modul';
        }
    }
    if ($category === '') {
        $category = $cats[$cat_slug]['full_label'];
    }

    $peran     = isset($_POST['peran']) ? sanitize_key(wp_unslash($_POST['peran'])) : 'mahasiswa';
    if (!in_array($peran, array('mahasiswa', 'dosen'), true)) {
        $peran = 'mahasiswa';
    }
    $identitas = isset($_POST['identitas']) ? sanitize_text_field(wp_unslash($_POST['identitas'])) : '';

    if (empty($title) || empty($author) || empty($identitas)) {
        wp_send_json_error(array('message' => 'Mohon lengkapi judul karya, nama pengusul, dan NIM/NIP.'));
    }

    $nama_sys = '';
    $verified_id = $identitas;
    if ($peran === 'dosen') {
        if (!function_exists('ppb_surat_lookup_dosen_by_nip')) {
            wp_send_json_error(array('message' => 'Layanan verifikasi NIP Dosen belum tersedia. Hubungi Admin.'));
        }
        $chk = ppb_surat_lookup_dosen_by_nip($identitas);
        if (empty($chk['found'])) {
            wp_send_json_error(array('message' => 'NIP tidak ditemukan pada direktori Dosen BK FIP UNM.'));
        }
        $verified_id = (string) ($chk['nip'] ?: $identitas);
        $nama_sys    = (string) ($chk['name'] ?? '');
    } else {
        if (!function_exists('ppb_surat_lookup_mahasiswa_by_nim')) {
            wp_send_json_error(array('message' => 'Layanan verifikasi Master Data Mahasiswa belum tersedia. Hubungi Admin.'));
        }
        $chk = ppb_surat_lookup_mahasiswa_by_nim($identitas);
        if (empty($chk['found'])) {
            wp_send_json_error(array('message' => 'NIM tidak terdaftar pada Master Data Mahasiswa Jurusan PPB/BK.'));
        }
        $settings = function_exists('ppb_surat_get_settings') ? ppb_surat_get_settings() : array();
        if (!empty($settings['require_active_student']) && strtolower((string) ($chk['status'] ?? 'aktif')) !== 'aktif') {
            wp_send_json_error(array('message' => sprintf('Pengajuan ditolak karena status mahasiswa tercatat "%s" (hanya mahasiswa Aktif yang dapat mengajukan).', strtoupper((string) $chk['status']))));
        }
        $verified_id = (string) ($chk['nim'] ?: $identitas);
        $nama_sys    = (string) ($chk['nama'] ?? '');
    }

    $norm_author = strtolower(trim(preg_replace('/\s+/', ' ', $author)));
    $norm_sys    = strtolower(trim(preg_replace('/\s+/', ' ', $nama_sys)));
    $nama_match  = ($nama_sys !== '' && $norm_author === $norm_sys) ? '1' : '0';

    if ($cat_slug === 'video' && empty($video_url)) {
        wp_send_json_error(array('message' => 'Mohon masukkan tautan video pembelajaran (YouTube / Vimeo / Google Drive) yang valid.'));
    } elseif ($cat_slug === 'artikel' && empty($file_url) && strlen(wp_strip_all_tags($art_draft)) < 40) {
        wp_send_json_error(array('message' => 'Untuk Artikel, mohon isi draf teks artikel (min. 40 karakter) atau tautan PDF/OJS yang valid.'));
    } elseif (!in_array($cat_slug, array('video', 'artikel'), true) && empty($file_url)) {
        wp_send_json_error(array('message' => 'Mohon masukkan tautan berkas/materi (http/https) yang valid.'));
    }

    $ticket = 'ELB-' . substr((string) round(microtime(true) * 1000), -4);
    $subs   = ppb_get_elibrary_submissions();

    $entry = array(
        'ticket'         => $ticket,
        'title'          => $title,
        'category_slug'  => $cat_slug,
        'category'       => $category,
        'author'         => $author,
        'peran'          => $peran,
        'identitas'      => $verified_id,
        'nama_sistem'    => $nama_sys,
        'nama_match'     => $nama_match,
        'file_url'       => $file_url,
        'video_url'      => $video_url,
        'video_duration' => $vid_dur,
        'article_draft'  => $art_draft,
        'notes'          => $notes,
        'status'         => 'pending',
        'submitted_at'   => current_time('mysql'),
    );

    array_unshift($subs, $entry);
    update_option('ppb_elibrary_submissions', array_slice($subs, 0, 150), false);
    delete_transient('ppb_elib_admin_alerts_v2');

    $public_entry = $entry;
    unset($public_entry['nama_sistem'], $public_entry['nama_match']);

    wp_send_json_success(array(
        'ticket'  => $ticket,
        'entry'   => $public_entry,
        'message' => 'Pengajuan karya ' . $ticket . ' tercatat untuk kurasi repositori.',
    ));
}
}
add_action('wp_ajax_ppb_submit_elibrary', 'ppb_ajax_submit_elibrary');
add_action('wp_ajax_nopriv_ppb_submit_elibrary', 'ppb_ajax_submit_elibrary');

/* ========================================================================== */
/* 8. FRONTEND RENDERERS (KATALOG UTAMA & HALAMAN DETAIL KHUSUS)              */
/* ========================================================================== */

if (!function_exists('ppb_render_elibrary_workspace_html')) {
function ppb_render_elibrary_workspace_html($include_tabs = true) {
    $elibrary_items = ppb_get_elibrary_items(array('include_draft' => false, 'orderby' => 'id_asc'));
    $portal_links   = ppb_get_elibrary_portal_links();
    $cats           = ppb_get_elibrary_categories();
    $settings       = ppb_get_elibrary_settings();
    $ajax_url       = admin_url('admin-ajax.php');
    $submit_nonce   = function_exists('wp_create_nonce') ? wp_create_nonce('ppb_elibrary_submit_nonce') : '';
    $public_nonce   = function_exists('wp_create_nonce') ? wp_create_nonce('ppb_elibrary_public_nonce') : '';
    $sipadu_raw     = (string) get_option('ppb_layanan_sipadu_url', 'https://bk-connect-fipunm.vercel.app/sipadu');
    $sipadu_url     = function_exists('ppb_clean_document_url') ? (ppb_clean_document_url($sipadu_raw) ?: 'https://bk-connect-fipunm.vercel.app/sipadu') : $sipadu_raw;

    $cat_counts = array_fill_keys(array_keys($cats), 0);
    foreach ($elibrary_items as $it) {
        $c = $it['category'] ?? 'modul';
        if (isset($cat_counts[$c])) {
            $cat_counts[$c]++;
        }
    }

    ob_start();
    ?>
    <div class="ppb-elibrary-workspace" data-ppb-elib-root="1">
        <?php if ($include_tabs) : ?>
            <nav class="bk-tabs" aria-label="Sub-menu Layanan &amp; Laboratorium BK" style="margin-bottom:24px;">
                <a href="<?php echo esc_url(home_url('/layanan/persuratan/')); ?>" class="bk-tab-btn">Persuratan &amp; SOP</a>
                <a href="<?php echo esc_url(home_url('/lab-bk/inventaris/')); ?>" class="bk-tab-btn">Lab BK &amp; Alat Tes</a>
                <a href="<?php echo esc_url(home_url('/e-library/')); ?>" class="bk-tab-btn is-active" aria-current="page">E-Library &amp; Modul</a>
                <a href="<?php echo esc_url(home_url('/layanan/perlindungan-mahasiswa/')); ?>" class="bk-tab-btn">Perlindungan &amp; Survei</a>
            </nav>
        <?php endif; ?>

        <div class="bk-elib-links" aria-label="Tautan Repositori &amp; Jurnal Resmi">
            <?php foreach ($portal_links as $lk) :
                $href_raw = isset($lk['href']) ? (string) $lk['href'] : '';
                $href     = function_exists('ppb_clean_document_url') ? ppb_clean_document_url($href_raw) : (($href_raw === '#') ? '' : trim($href_raw));
                $is_ext   = $href !== '' && preg_match('/^https?:\/\//i', $href) && strpos($href, home_url()) === false;
            ?>
                <a href="<?php echo esc_url($href !== '' ? $href : home_url('/e-library/')); ?>"<?php echo $is_ext ? ' target="_blank" rel="noopener noreferrer"' : ''; ?> class="bk-elib-link-card">
                    <div>
                        <span class="bk-tag bk-tag-sage" style="margin-bottom:8px;"><?php echo esc_html($lk['badge'] ?? 'REPOSITORI'); ?></span>
                        <strong class="bk-fd" style="display:block;font-size:15px;color:var(--ink, #142219);margin-bottom:4px;"><?php echo esc_html($lk['title'] ?? ''); ?></strong>
                        <div style="font-size:12.5px;color:var(--muted, #64748b);line-height:1.45;"><?php echo esc_html($lk['sub'] ?? ''); ?></div>
                    </div>
                    <span class="bk-elib-cta bk-elib-link-cta"><?php echo esc_html($lk['cta'] ?? 'Buka ↗'); ?></span>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Toolbar Interaktif: Pencarian, Sort, Toggle Grid/List, Filter 6 Tipe + Bookmark -->
        <div class="bk-elib-toolbar-v2">
            <div class="bk-elib-toolbar-top">
                <input type="search" class="bk-inp bk-elib-search-inp" id="bk-elib-search" placeholder="Cari judul, kode, penulis, topik, atau materi…" aria-label="Cari koleksi E-Library">
                <div class="bk-elib-toolbar-controls">
                    <select id="bk-elib-sort" class="bk-inp bk-elib-sort-select" aria-label="Urutkan koleksi">
                        <option value="default">Urutan Katalog</option>
                        <option value="newest">Terbaru</option>
                        <option value="popular">Terpopuler (Dilihat &amp; Disukai)</option>
                        <option value="rating">Rating Tertinggi</option>
                        <option value="discussed">Ramai Didiskusikan</option>
                        <option value="title">Judul A–Z</option>
                    </select>
                    <div class="bk-elib-view-toggle" role="group" aria-label="Mode Tampilan">
                        <button type="button" class="bk-elib-view-btn is-active" data-view="grid" title="Tampilan Kartu Grid">⊞ Grid</button>
                        <button type="button" class="bk-elib-view-btn" data-view="list" title="Tampilan Daftar Ringkas">☰ Daftar</button>
                    </div>
                </div>
            </div>

            <div class="bk-filter-pills" id="bk-elib-pills" role="tablist" aria-label="Filter Kategori Koleksi">
                <button type="button" class="bk-pill is-active" data-ek="all">Semua (<?php echo count($elibrary_items); ?>)</button>
                <?php foreach ($cats as $ck => $cmeta) : ?>
                    <button type="button" class="bk-pill" data-ek="<?php echo esc_attr($ck); ?>">
                        <?php echo esc_html($cmeta['icon'] . ' ' . $cmeta['label']); ?> (<?php echo (int) ($cat_counts[$ck] ?? 0); ?>)
                    </button>
                <?php endforeach; ?>
                <button type="button" class="bk-pill bk-pill-saved" data-ek="saved" id="bk-elib-saved-pill">🔖 Tersimpan Saya (<span id="bk-elib-saved-count">0</span>)</button>
            </div>
        </div>

        <!-- Katalog Grid / List -->
        <div class="bk-elib-grid" id="bk-elib-list">
            <?php foreach ($elibrary_items as $idx => $item) :
                $item_id   = (int) $item['id'];
                $kode      = (string) $item['kode'];
                $cat       = (string) $item['category'];
                $cmeta     = $cats[$cat] ?? $cats['modul'];
                $cat_label = (string) $item['cat_label'];
                $authors   = (string) $item['authors'];
                $year      = (string) $item['year'];
                $meta      = (string) $item['meta'];
                $format    = (string) $item['format'];
                $title     = (string) $item['title'];
                $summary   = (string) $item['summary'];
                $file_url  = (string) $item['file_url'];
                $thumb_url = (string) $item['thumb_url'];
                $item_url  = (string) $item['url'];
                $pop_score = ((int) $item['views_count']) + ((int) $item['likes_count'] * 3) + ((int) $item['downloads_count'] * 2);
                $search_blob = strtolower($kode . ' ' . $title . ' ' . $authors . ' ' . $cat_label . ' ' . $summary . ' ' . ($item['tags'] ?? ''));
            ?>
                <article class="bk-elib-card bk-elib-row"
                         data-id="<?php echo esc_attr($item_id); ?>"
                         data-idx="<?php echo esc_attr($idx); ?>"
                         data-cat="<?php echo esc_attr($cat); ?>"
                         data-title="<?php echo esc_attr(strtolower($title)); ?>"
                         data-pop="<?php echo esc_attr($pop_score); ?>"
                         data-rating="<?php echo esc_attr($item['rating_avg']); ?>"
                         data-comments="<?php echo esc_attr((int) $item['comments_count']); ?>"
                         data-search="<?php echo esc_attr($search_blob); ?>">

                    <a href="<?php echo esc_url($item_url); ?>" class="bk-elib-card-thumb bk-elib-cat-<?php echo esc_attr($cat); ?>" aria-label="<?php echo esc_attr($title); ?>">
                        <?php if ($thumb_url !== '') : ?>
                            <img src="<?php echo esc_url($thumb_url); ?>" alt="<?php echo esc_attr($title); ?>" loading="lazy">
                        <?php else : ?>
                            <div class="bk-elib-thumb-placeholder">
                                <span class="bk-elib-thumb-icon" aria-hidden="true"><?php echo esc_html($cmeta['icon']); ?></span>
                                <span class="bk-elib-thumb-kode"><?php echo esc_html($kode); ?></span>
                            </div>
                        <?php endif; ?>
                        <span class="bk-elib-thumb-fmt"><?php echo esc_html($format); ?></span>
                        <?php if ($cat === 'video') : ?>
                            <span class="bk-elib-play-pill">▶ <?php echo esc_html(!empty($item['video_duration']) ? $item['video_duration'] : 'Video'); ?></span>
                        <?php endif; ?>
                    </a>

                    <div class="bk-elib-card-body">
                        <div class="bk-elib-card-badges">
                            <span class="bk-tag"><?php echo esc_html($kode); ?></span>
                            <span class="bk-tag bk-tag-sage"><?php echo esc_html($cmeta['icon'] . ' ' . $cat_label); ?></span>
                            <span class="bk-fm bk-elib-meta-text"><?php echo esc_html($year . ($meta !== '' ? ' · ' . $meta : '')); ?></span>
                        </div>

                        <h3 class="bk-elib-card-title">
                            <a href="<?php echo esc_url($item_url); ?>"><?php echo esc_html($title); ?></a>
                        </h3>

                        <div class="bk-elib-card-author">Oleh: <?php echo esc_html($authors); ?></div>
                        <p class="bk-elib-card-desc"><?php echo esc_html($summary); ?></p>

                        <div class="bk-elib-card-stats">
                            <?php if ((int) $item['rating_count'] > 0) : ?>
                                <span title="Rating pengunjung">⭐ <?php echo esc_html(number_format((float) $item['rating_avg'], 1)); ?> (<?php echo (int) $item['rating_count']; ?>)</span>
                            <?php else : ?>
                                <span title="Belum ada rating">☆ Baru</span>
                            <?php endif; ?>
                            <span title="Jumlah dilihat">👁 <?php echo (int) $item['views_count']; ?></span>
                            <span title="Disukai">❤️ <?php echo (int) $item['likes_count']; ?></span>
                            <span title="Komentar &amp; diskusi">💬 <?php echo (int) $item['comments_count']; ?></span>
                        </div>
                    </div>

                    <div class="bk-elib-card-footer">
                        <a href="<?php echo esc_url($item_url); ?>" class="bk-btn bk-btn-primary bk-btn-sm">
                            <?php echo esc_html($cmeta['cta_label']); ?> →
                        </a>
                        <?php if ($file_url !== '') : ?>
                            <a href="<?php echo esc_url($file_url); ?>" target="_blank" rel="noopener noreferrer" class="bk-btn bk-btn-secondary bk-btn-sm" data-track-dl="<?php echo esc_attr($item_id); ?>">Unduh ↗</a>
                        <?php endif; ?>
                        <button type="button" class="bk-btn bk-btn-secondary bk-btn-sm bk-elib-bm-btn" data-bookmark-id="<?php echo esc_attr($item_id); ?>" aria-pressed="false" title="Simpan ke Daftar Bacaan">🔖</button>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="bk-empty" id="bk-elib-empty" style="display:none;">
            <p style="margin:0 0 12px;" id="bk-elib-empty-msg">Tidak ada koleksi yang cocok dengan pencarian atau filter Anda.</p>
            <button type="button" class="bk-btn bk-btn-secondary bk-btn-sm" id="bk-elib-reset">Reset Pencarian &amp; Filter</button>
        </div>

        <?php if (!empty($settings['allow_submissions'])) : ?>
            <aside class="bk-elib-submit-banner" aria-label="Ajukan Karya E-Library">
                <div>
                    <span class="bk-badge-hero gold" style="margin-bottom:8px;">Kontribusi Sivitas &amp; Dosen</span>
                    <h3>Ajukan Karya: Modul, Artikel, atau Link Video Pembelajaran</h3>
                    <p>Dosen, peneliti, dan mahasiswa BK FIP UNM dapat mengusulkan artikel edukasi, modul praktikum, pedoman, instrumen asesmen, tautan video pembelajaran, maupun media referensi untuk ditinjau Admin sebelum terbit.</p>
                </div>
                <button type="button" class="bk-btn bk-btn-gold" id="bk-elib-open-submit">Ajukan Karya ke E-Library →</button>
            </aside>
            <?php if (function_exists('ppb_pm_render_inline_cta')) echo ppb_pm_render_inline_cta('elibrary'); ?>
        <?php endif; ?>

        <!-- Slide-over Drawer Pengajuan Karya 6 Tipe -->
        <div class="bk-backdrop" id="bk-elib-backdrop"></div>
        <aside class="bk-drawer" id="bk-elib-drawer" aria-label="Panel Pengajuan Karya E-Library" aria-hidden="true">
            <div class="bk-drawer-head">
                <div>
                    <div class="bk-kicker" id="bk-drw-kicker">KONTRIBUSI E-LIBRARY BK</div>
                    <h2 class="bk-fd" style="font-size:21px;margin:4px 0 0;line-height:1.25;" id="bk-drw-title">Ajukan Karya Baru</h2>
                </div>
                <button type="button" class="bk-icon-close" id="bk-drw-close" aria-label="Tutup Panel">✕</button>
            </div>
            <div class="bk-drawer-body" id="bk-drw-body"></div>
        </aside>

        <div class="bk-toast" id="bk-elib-toast" role="status" aria-live="polite"></div>
    </div>

    <script>
    (function(){
        var root = document.querySelector('.ppb-elibrary-workspace[data-ppb-elib-root="1"]');
        if (!root || root.getAttribute('data-wired') === '1') return;
        root.setAttribute('data-wired', '1');

        var AJAX_URL = <?php echo wp_json_encode($ajax_url); ?>;
        var SUBMIT_NONCE = <?php echo wp_json_encode($submit_nonce); ?>;
        var PUBLIC_NONCE = <?php echo wp_json_encode($public_nonce); ?>;
        var SIPADU_URL = <?php echo wp_json_encode($sipadu_url); ?>;

        var searchIn = document.getElementById('bk-elib-search');
        var sortSel = document.getElementById('bk-elib-sort');
        var pillsWrap = document.getElementById('bk-elib-pills');
        var listWrap = document.getElementById('bk-elib-list');
        var emptyBox = document.getElementById('bk-elib-empty');
        var emptyMsg = document.getElementById('bk-elib-empty-msg');
        var resetBtn = document.getElementById('bk-elib-reset');
        var openSubBtn = document.getElementById('bk-elib-open-submit');
        var savedCountEl = document.getElementById('bk-elib-saved-count');
        var viewBtns = root.querySelectorAll('.bk-elib-view-btn');

        var bdp = document.getElementById('bk-elib-backdrop');
        var drw = document.getElementById('bk-elib-drawer');
        var drwK = document.getElementById('bk-drw-kicker');
        var drwT = document.getElementById('bk-drw-title');
        var drwB = document.getElementById('bk-drw-body');
        var drwX = document.getElementById('bk-drw-close');
        var toastEl = document.getElementById('bk-elib-toast');
        var toastT = null;
        var activeCat = 'all';

        var BM_KEY = 'bk_elib_bookmarks_v1';
        var VIEW_KEY = 'bk_elib_view_mode_v1';
        var VID_KEY = 'bk_elib_visitor_token_v1';

        function getVisitorToken() {
            try {
                var t = localStorage.getItem(VID_KEY);
                if (!t) {
                    t = 'v_' + Math.random().toString(36).slice(2) + Date.now().toString(36);
                    localStorage.setItem(VID_KEY, t);
                }
                document.cookie = 'ppb_elib_vid=' + encodeURIComponent(t) + '; path=/; max-age=31536000; SameSite=Lax';
                return t;
            } catch (e) { return 'anon'; }
        }

        function getBookmarks() {
            try {
                var raw = localStorage.getItem(BM_KEY);
                var arr = raw ? JSON.parse(raw) : [];
                return Array.isArray(arr) ? arr.map(Number) : [];
            } catch (e) { return []; }
        }

        function saveBookmarks(arr) {
            try { localStorage.setItem(BM_KEY, JSON.stringify(arr)); } catch (e) {}
            syncBookmarkButtons();
        }

        function syncBookmarkButtons() {
            var bms = getBookmarks();
            if (savedCountEl) savedCountEl.textContent = String(bms.length);
            var btns = root.querySelectorAll('[data-bookmark-id]');
            for (var i = 0; i < btns.length; i++) {
                var id = Number(btns[i].getAttribute('data-bookmark-id'));
                var saved = bms.indexOf(id) !== -1;
                btns[i].classList.toggle('is-saved', saved);
                btns[i].setAttribute('aria-pressed', saved ? 'true' : 'false');
                btns[i].textContent = saved ? '🔖 Tersimpan' : '🔖';
            }
        }

        function esc(s) {
            return String(s == null ? '' : s)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function showToast(msg) {
            if (!toastEl) return;
            toastEl.textContent = msg;
            toastEl.classList.add('is-shown');
            clearTimeout(toastT);
            toastT = setTimeout(function(){ toastEl.classList.remove('is-shown'); }, 2800);
        }

        function applyViewMode(mode) {
            if (!listWrap) return;
            var isList = (mode === 'list');
            listWrap.classList.toggle('is-list-mode', isList);
            for (var i = 0; i < viewBtns.length; i++) {
                viewBtns[i].classList.toggle('is-active', viewBtns[i].getAttribute('data-view') === (isList ? 'list' : 'grid'));
            }
            try { localStorage.setItem(VIEW_KEY, isList ? 'list' : 'grid'); } catch (e) {}
        }

        function applySortAndFilters() {
            if (!listWrap) return;
            var q = searchIn ? searchIn.value.toLowerCase().trim() : '';
            var sortVal = sortSel ? sortSel.value : 'default';
            var bms = getBookmarks();
            var rows = Array.prototype.slice.call(listWrap.querySelectorAll('.bk-elib-row'));

            rows.sort(function(a, b) {
                if (sortVal === 'newest') {
                    return Number(b.getAttribute('data-id')) - Number(a.getAttribute('data-id'));
                } else if (sortVal === 'popular') {
                    return Number(b.getAttribute('data-pop')) - Number(a.getAttribute('data-pop'));
                } else if (sortVal === 'rating') {
                    return parseFloat(b.getAttribute('data-rating') || '0') - parseFloat(a.getAttribute('data-rating') || '0');
                } else if (sortVal === 'discussed') {
                    return Number(b.getAttribute('data-comments')) - Number(a.getAttribute('data-comments'));
                } else if (sortVal === 'title') {
                    return (a.getAttribute('data-title') || '').localeCompare(b.getAttribute('data-title') || '');
                }
                return Number(a.getAttribute('data-idx')) - Number(b.getAttribute('data-idx'));
            });

            var visible = 0;
            for (var i = 0; i < rows.length; i++) {
                var r = rows[i];
                listWrap.appendChild(r);
                var rId = Number(r.getAttribute('data-id'));
                var rCat = r.getAttribute('data-cat') || '';
                var rSearch = r.getAttribute('data-search') || '';
                var okCat = true;
                if (activeCat === 'saved') {
                    okCat = (bms.indexOf(rId) !== -1);
                } else if (activeCat !== 'all') {
                    okCat = (rCat === activeCat);
                }
                var okQ = (!q || rSearch.indexOf(q) !== -1);
                if (okCat && okQ) {
                    r.style.display = '';
                    visible++;
                } else {
                    r.style.display = 'none';
                }
            }

            listWrap.style.display = visible > 0 ? '' : 'none';
            if (emptyBox) {
                emptyBox.style.display = visible === 0 ? 'block' : 'none';
                if (emptyMsg) {
                    emptyMsg.textContent = (activeCat === 'saved' && bms.length === 0)
                        ? 'Belum ada koleksi yang disimpan di Daftar Bacaan Anda. Klik tombol 🔖 pada kartu koleksi untuk menyimpannya.'
                        : 'Tidak ada koleksi yang cocok dengan pencarian atau filter Anda.';
                }
            }
        }

        function openDrawer(kicker, title, html) {
            if (!drw || !bdp) return;
            drwK.textContent = kicker;
            drwT.textContent = title;
            drwB.innerHTML = html;
            drwB.scrollTop = 0;
            bdp.classList.add('is-open');
            drw.classList.add('is-open');
            drw.setAttribute('aria-hidden', 'false');
        }

        function closeDrawer() {
            if (!drw || !bdp) return;
            bdp.classList.remove('is-open');
            drw.classList.remove('is-open');
            drw.setAttribute('aria-hidden', 'true');
        }

        function syncSubmitFormFields() {
            var sel = document.getElementById('sub-kat');
            if (!sel) return;
            var val = sel.value;
            var vidGrp = document.getElementById('sub-grp-video');
            var durGrp = document.getElementById('sub-grp-duration');
            var artGrp = document.getElementById('sub-grp-article');
            var fileGrp = document.getElementById('sub-grp-file');
            var vidIn = document.getElementById('sub-vid');
            var fileIn = document.getElementById('sub-lnk');
            var fileLbl = document.getElementById('sub-file-label');

            if (vidGrp) vidGrp.style.display = (val === 'video') ? '' : 'none';
            if (durGrp) durGrp.style.display = (val === 'video') ? '' : 'none';
            if (artGrp) artGrp.style.display = (val === 'artikel') ? '' : 'none';
            if (fileGrp) fileGrp.style.display = '';

            if (vidIn) vidIn.required = (val === 'video');
            if (fileIn) fileIn.required = (val !== 'video' && val !== 'artikel');
            if (fileLbl) {
                if (val === 'video') fileLbl.textContent = 'Tautan Materi Pendukung / Slide PDF (Opsional)';
                else if (val === 'artikel') fileLbl.textContent = 'Tautan Naskah PDF / Jurnal OJS (Opsional jika Draf Diisi)';
                else if (val === 'media') fileLbl.textContent = 'Tautan Slide / Infografis / Audio / Referensi *';
                else fileLbl.textContent = 'Tautan Berkas PDF / Dokumen (Drive / OSF / Repositori) *';
            }
        }

        function openSubmitDrawer() {
            openDrawer('KONTRIBUSI REPOSITORI E-LIBRARY', 'Ajukan Karya ke E-Library Prodi BK',
                '<p style="font-size:13.5px;color:var(--ink-2, #374151);line-height:1.65;margin:0 0 18px;">Dosen, peneliti, maupun mahasiswa Prodi BK FIP UNM dapat mengusulkan artikel, modul praktikum, pedoman, instrumen asesmen, atau tautan video pembelajaran untuk ditinjau Admin sebelum tayang.</p>' +
                '<form id="bk-elib-submit-form" class="bk-form-stack">' +
                    '<div style="position:absolute;left:-9999px;" aria-hidden="true"><input type="text" name="website_url" id="sub-hp" tabindex="-1" autocomplete="off"></div>' +
                    '<div class="bk-form-group"><label class="bk-form-label" for="sub-kat">Jenis Koleksi *</label><select id="sub-kat" class="bk-inp">' +
                        '<option value="modul">📘 Modul Praktikum &amp; Pembelajaran</option>' +
                        '<option value="artikel">📰 Artikel Ilmiah / Edukasi BK</option>' +
                        '<option value="video">🎬 Link Video Pembelajaran (YouTube / Drive / Vimeo)</option>' +
                        '<option value="buku">📕 Pedoman Akademik &amp; Buku Ajar</option>' +
                        '<option value="asesmen">📋 Instrumen &amp; Asesmen BK</option>' +
                        '<option value="media">🎧 Media, Slide &amp; Referensi Belajar</option>' +
                    '</select></div>' +
                    '<div class="bk-form-group"><label class="bk-form-label" for="sub-jdl">Judul Karya / Materi *</label><input type="text" id="sub-jdl" class="bk-inp" required placeholder="Contoh: Video Praktik Teknik Kursi Kosong Gestalt"></div>' +
                    '<div class="bk-form-group"><label class="bk-form-label" for="sub-peran">Peran Pengusul *</label><select id="sub-peran" class="bk-inp">' +
                        '<option value="mahasiswa">🎓 Mahasiswa (Verifikasi NIM)</option>' +
                        '<option value="dosen">👨‍🏫 Dosen (Verifikasi NIP)</option>' +
                    '</select></div>' +
                    '<div class="bk-form-group"><label class="bk-form-label" for="sub-id">NIM / NIP (Terdaftar di Database) *</label><input type="text" id="sub-id" class="bk-inp" required placeholder="Masukkan NIM mahasiswa atau NIP dosen"><span style="display:block;font-size:11px;color:#64748b;margin-top:3px;">Wajib terdaftar di Master Data Mahasiswa / Direktori Dosen.</span></div>' +
                    '<div class="bk-form-group"><label class="bk-form-label" for="sub-usr">Nama Pengusul / Penyusun *</label><input type="text" id="sub-usr" class="bk-inp" required placeholder="Contoh: Dr. Suciani Latif, M.Pd."></div>' +
                    '<div class="bk-form-group" id="sub-grp-video" style="display:none;"><label class="bk-form-label" for="sub-vid">Tautan Video Pembelajaran (YouTube / Vimeo / Drive) *</label><input type="url" id="sub-vid" class="bk-inp" placeholder="https://www.youtube.com/watch?v=..."></div>' +
                    '<div class="bk-form-group" id="sub-grp-duration" style="display:none;"><label class="bk-form-label" for="sub-dur">Durasi Video (Opsional)</label><input type="text" id="sub-dur" class="bk-inp" placeholder="Contoh: 14:25"></div>' +
                    '<div class="bk-form-group" id="sub-grp-article" style="display:none;"><label class="bk-form-label" for="sub-art">Isi Draf Artikel (Opsional jika melampirkan tautan PDF)</label><textarea id="sub-art" class="bk-inp" style="min-height:130px;padding:10px 14px;resize:vertical;" placeholder="Tuliskan isi lengkap atau ringkasan naskah artikel edukasi BK Anda di sini…"></textarea></div>' +
                    '<div class="bk-form-group" id="sub-grp-file"><label class="bk-form-label" id="sub-file-label" for="sub-lnk">Tautan Berkas PDF / Dokumen (Drive / OSF / Repositori) *</label><input type="url" id="sub-lnk" class="bk-inp" placeholder="https://drive.google.com/..."></div>' +
                    '<div class="bk-form-group"><label class="bk-form-label" for="sub-cat">Ringkasan Singkat &amp; Mata Kuliah Terkait (Opsional)</label><textarea id="sub-cat" class="bk-inp" style="min-height:80px;padding:10px 14px;resize:vertical;" placeholder="Cantumkan abstrak singkat, sasaran mahasiswa, atau catatan lisensi…"></textarea></div>' +
                    '<div style="display:flex;gap:10px;flex-wrap:wrap;padding-top:6px;">' +
                        '<button type="submit" class="bk-btn bk-btn-primary bk-btn-sm" id="bk-sub-submit-btn">Kirim ke Antrean Kurasi →</button>' +
                        '<a href="' + esc(SIPADU_URL) + '" target="_blank" rel="noopener noreferrer" class="bk-btn bk-btn-secondary bk-btn-sm">Ajukan via SIPADU ↗</a>' +
                    '</div>' +
                '</form>'
            );
            var sel = document.getElementById('sub-kat');
            if (sel) {
                sel.addEventListener('change', syncSubmitFormFields);
                syncSubmitFormFields();
            }
        }

        function renderTicketConfirmation(tik, jdl, katLabel, usr, notes) {
            drwB.innerHTML =
                '<div style="background:var(--sage-soft, #E8F0EA);border:1px solid var(--border-sage, #D4E3D8);border-radius:var(--r-lg, 14px);padding:18px;margin-bottom:20px;">' +
                    '<span class="bk-tag bk-tag-sage" style="margin-bottom:8px;">✓ Pengajuan Terdaftar · Tiket ' + esc(tik) + '</span>' +
                    '<h3 class="bk-fd" style="font-size:19px;margin:0 0 6px;color:var(--forest, #0D3B22);">Usulan Karya Berhasil Dikirim</h3>' +
                    '<p style="margin:0;font-size:13.5px;color:var(--ink-2, #374151);line-height:1.6;">Tim Admin E-Library &amp; GPM akan meninjau karya Anda di WP-Admin sebelum dipublikasikan ke katalog resmi.</p>' +
                '</div>' +
                '<ul class="bk-spec-list" style="margin-bottom:22px;">' +
                    '<li><span style="color:var(--muted, #64748b);">Kode Tiket</span><strong class="bk-fm" style="color:var(--forest, #0D3B22);">' + esc(tik) + '</strong></li>' +
                    '<li><span style="color:var(--muted, #64748b);">Judul Karya</span><span style="text-align:right;font-weight:600;">' + esc(jdl) + '</span></li>' +
                    '<li><span style="color:var(--muted, #64748b);">Kategori</span><span style="text-align:right;">' + esc(katLabel) + '</span></li>' +
                    '<li><span style="color:var(--muted, #64748b);">Pengusul</span><span style="text-align:right;">' + esc(usr) + '</span></li>' +
                    (notes ? '<li><span style="color:var(--muted, #64748b);">Ringkasan</span><span style="text-align:right;">' + esc(notes) + '</span></li>' : '') +
                    '<li><span style="color:var(--muted, #64748b);">Status</span><strong style="color:var(--forest, #0D3B22);">Menunggu Kurasi Admin</strong></li>' +
                '</ul>' +
                '<div style="display:flex;gap:10px;flex-wrap:wrap;">' +
                    '<button type="button" class="bk-btn bk-btn-secondary bk-btn-sm" id="bk-elib-another">Ajukan Karya Lain</button>' +
                    '<button type="button" class="bk-btn bk-btn-primary bk-btn-sm" id="bk-elib-done-x">Selesai &amp; Tutup</button>' +
                '</div>';
            showToast('Pengajuan karya ' + tik + ' tercatat untuk kurasi repositori.');
        }

        try {
            var savedView = localStorage.getItem(VIEW_KEY);
            if (savedView === 'list') applyViewMode('list');
        } catch (e) {}

        syncBookmarkButtons();

        if (searchIn) searchIn.addEventListener('input', applySortAndFilters);
        if (sortSel) sortSel.addEventListener('change', applySortAndFilters);

        for (var vi = 0; vi < viewBtns.length; vi++) {
            viewBtns[vi].addEventListener('click', function(){
                applyViewMode(this.getAttribute('data-view'));
            });
        }

        if (pillsWrap) {
            pillsWrap.addEventListener('click', function(e){
                var btn = e.target.closest('[data-ek]');
                if (!btn) return;
                activeCat = btn.getAttribute('data-ek') || 'all';
                var allBtns = pillsWrap.querySelectorAll('.bk-pill');
                for (var i = 0; i < allBtns.length; i++) {
                    allBtns[i].classList.toggle('is-active', allBtns[i] === btn);
                }
                applySortAndFilters();
            });
        }

        if (resetBtn) {
            resetBtn.addEventListener('click', function(){
                if (searchIn) searchIn.value = '';
                if (sortSel) sortSel.value = 'default';
                activeCat = 'all';
                if (pillsWrap) {
                    var allBtns = pillsWrap.querySelectorAll('.bk-pill');
                    for (var i = 0; i < allBtns.length; i++) {
                        allBtns[i].classList.toggle('is-active', allBtns[i].getAttribute('data-ek') === 'all');
                    }
                }
                applySortAndFilters();
            });
        }

        if (listWrap) {
            listWrap.addEventListener('click', function(e){
                var bmBtn = e.target.closest('[data-bookmark-id]');
                if (bmBtn) {
                    var id = Number(bmBtn.getAttribute('data-bookmark-id'));
                    var bms = getBookmarks();
                    var pos = bms.indexOf(id);
                    if (pos !== -1) {
                        bms.splice(pos, 1);
                        showToast('Dihapus dari Daftar Bacaan.');
                    } else {
                        bms.push(id);
                        showToast('Disimpan ke Daftar Bacaan.');
                    }
                    saveBookmarks(bms);
                    if (activeCat === 'saved') applySortAndFilters();
                    return;
                }
                var dlBtn = e.target.closest('[data-track-dl]');
                if (dlBtn && AJAX_URL && window.fetch) {
                    var dlId = dlBtn.getAttribute('data-track-dl');
                    var fd = new FormData();
                    fd.append('action', 'ppb_elibrary_track_metric');
                    fd.append('nonce', PUBLIC_NONCE);
                    fd.append('item_id', dlId);
                    fd.append('metric', 'download');
                    fd.append('visitor_token', getVisitorToken());
                    fetch(AJAX_URL, { method: 'POST', body: fd, credentials: 'same-origin' }).catch(function(){});
                }
            });
        }

        if (openSubBtn) openSubBtn.addEventListener('click', openSubmitDrawer);
        if (drwX) drwX.addEventListener('click', closeDrawer);
        if (bdp) bdp.addEventListener('click', closeDrawer);

        if (drwB) {
            drwB.addEventListener('click', function(e){
                var b = e.target.closest('button');
                if (!b) return;
                if (b.id === 'bk-elib-another') {
                    openSubmitDrawer();
                } else if (b.id === 'bk-elib-done-x') {
                    closeDrawer();
                }
            });

            drwB.addEventListener('submit', function(e){
                var f = e.target.closest('#bk-elib-submit-form');
                if (!f) return;
                e.preventDefault();
                var sel = document.getElementById('sub-kat');
                var catSlug = sel ? sel.value : 'modul';
                var katLabel = (sel && sel.options && sel.selectedIndex >= 0) ? sel.options[sel.selectedIndex].text : 'Modul Praktikum';
                var jdl = (document.getElementById('sub-jdl') ? document.getElementById('sub-jdl').value : '').trim();
                var usr = (document.getElementById('sub-usr') ? document.getElementById('sub-usr').value : '').trim();
                var lnk = (document.getElementById('sub-lnk') ? document.getElementById('sub-lnk').value : '').trim();
                var vid = (document.getElementById('sub-vid') ? document.getElementById('sub-vid').value : '').trim();
                var dur = (document.getElementById('sub-dur') ? document.getElementById('sub-dur').value : '').trim();
                var art = (document.getElementById('sub-art') ? document.getElementById('sub-art').value : '').trim();
                var cat = (document.getElementById('sub-cat') ? document.getElementById('sub-cat').value : '').trim();
                var hp  = (document.getElementById('sub-hp') ? document.getElementById('sub-hp').value : '');

                if (!jdl || !usr) {
                    showToast('Mohon lengkapi judul karya dan nama pengusul.');
                    return;
                }
                if (catSlug === 'video' && !vid) {
                    showToast('Mohon masukkan URL video pembelajaran.');
                    return;
                }
                if (catSlug === 'artikel' && !lnk && art.length < 40) {
                    showToast('Isi draf artikel (min. 40 karakter) atau tautan PDF artikel.');
                    return;
                }
                if (catSlug !== 'video' && catSlug !== 'artikel' && !lnk) {
                    showToast('Mohon lengkapi tautan berkas/materi.');
                    return;
                }

                var subBtn = document.getElementById('bk-sub-submit-btn');
                if (subBtn) { subBtn.disabled = true; subBtn.textContent = 'Mengirim ke Kurasi…'; }

                var fd = new FormData();
                fd.append('action', 'ppb_submit_elibrary');
                fd.append('nonce', SUBMIT_NONCE);
                fd.append('title', jdl);
                fd.append('category_slug', catSlug);
                fd.append('category', katLabel);
                fd.append('peran', (document.getElementById('sub-peran') || {}).value || 'mahasiswa');
                fd.append('identitas', ((document.getElementById('sub-id') || {}).value || '').trim());
                fd.append('author', usr);
                fd.append('file_url', lnk);
                fd.append('video_url', vid);
                fd.append('video_duration', dur);
                fd.append('article_draft', art);
                fd.append('notes', cat);
                fd.append('website_url', hp);

                fetch(AJAX_URL, { method: 'POST', body: fd, credentials: 'same-origin' })
                    .then(function(r){ return r.json(); })
                    .then(function(res){
                        if (res && res.success) {
                            var tik = (res.data && res.data.ticket) ? res.data.ticket : 'ELB-OK';
                            renderTicketConfirmation(tik, jdl, katLabel, usr, cat);
                        } else {
                            if (subBtn) { subBtn.disabled = false; subBtn.textContent = 'Kirim ke Antrean Kurasi →'; }
                            showToast((res && res.data && res.data.message) ? res.data.message : 'Gagal mengirim pengajuan.');
                        }
                    })
                    .catch(function(){
                        if (subBtn) { subBtn.disabled = false; subBtn.textContent = 'Kirim ke Antrean Kurasi →'; }
                        showToast('Gagal terhubung ke server.');
                    });
            });
        }

        document.addEventListener('keydown', function(e){
            if (e.key === 'Escape' && drw && drw.classList.contains('is-open')) {
                closeDrawer();
            }
        });
    })();
    </script>
    <?php
    return ob_get_clean();
}
}

if (!function_exists('ppb_shortcode_elibrary')) {
function ppb_shortcode_elibrary($atts = array()) {
    return ppb_render_elibrary_workspace_html(true);
}
}
add_shortcode('ppb_elibrary', 'ppb_shortcode_elibrary');

if (!function_exists('ppb_render_elibrary_single_html')) {
function ppb_render_elibrary_single_html($item) {
    if (empty($item) || !is_array($item)) {
        return '';
    }

    global $wpdb;
    $cats        = ppb_get_elibrary_categories();
    $item_id     = (int) $item['id'];
    $cat         = (string) $item['category'];
    $cmeta       = $cats[$cat] ?? $cats['modul'];
    $settings    = ppb_get_elibrary_settings();
    $is_admin    = current_user_can('edit_posts');
    $ajax_url    = admin_url('admin-ajax.php');
    $pub_nonce   = wp_create_nonce('ppb_elibrary_public_nonce');
    $adm_nonce   = $is_admin ? wp_create_nonce('ppb_elibrary_admin_nonce') : '';
    $apa_cit     = ppb_elibrary_format_apa_citation($item);
    $item_url    = (string) $item['url'];
    $share_wa    = 'https://wa.me/?text=' . rawurlencode($item['title'] . "\n\nPelajari & diskusikan di E-Library BK FIP UNM: " . $item_url);
    $video_info  = !empty($item['video_url']) ? ppb_elibrary_parse_video_embed($item['video_url']) : array('provider' => '');
    $doc_preview = !empty($item['file_url']) ? ppb_elibrary_parse_doc_preview($item['file_url']) : array('type' => 'none', 'preview_url' => '', 'external_url' => '');
    $voter_hash  = ppb_elibrary_get_voter_hash('');

    $my_liked = false;
    $my_rating = 0;
    if (isset($wpdb) && method_exists($wpdb, 'get_var')) {
        $react_table = ppb_elibrary_reactions_table();
        $my_liked    = ((int) $wpdb->get_var($wpdb->prepare("SELECT id FROM {$react_table} WHERE target_type = 'item_like' AND target_id = %d AND voter_hash = %s LIMIT 1", $item_id, $voter_hash))) > 0;
        $my_rating   = (int) $wpdb->get_var($wpdb->prepare("SELECT value FROM {$react_table} WHERE target_type = 'item_rate' AND target_id = %d AND voter_hash = %s LIMIT 1", $item_id, $voter_hash));
    }

    $related_items = array();
    foreach (ppb_get_elibrary_items(array('include_draft' => false, 'orderby' => 'popular')) as $cand) {
        if ((int) $cand['id'] === $item_id) {
            continue;
        }
        if ($cand['category'] === $cat) {
            $related_items[] = $cand;
        }
        if (count($related_items) >= 3) {
            break;
        }
    }
    if (count($related_items) < 3) {
        foreach (ppb_get_elibrary_items(array('include_draft' => false, 'orderby' => 'newest')) as $cand) {
            if ((int) $cand['id'] === $item_id) {
                continue;
            }
            $already = false;
            foreach ($related_items as $ri) {
                if ((int) $ri['id'] === (int) $cand['id']) {
                    $already = true;
                    break;
                }
            }
            if (!$already) {
                $related_items[] = $cand;
            }
            if (count($related_items) >= 3) {
                break;
            }
        }
    }

    $initial_comments = ppb_elibrary_get_comments_for_item($item_id, 'newest', $voter_hash, $is_admin);
    $tags_arr = array_filter(array_map('trim', explode(',', (string) $item['tags'])));

    ob_start();
    ?>
    <div class="bk-page-wrapper bk-elib-single-wrap" data-ppb-elib-single="1">
        <!-- 1. HERO EDITORIAL (SCHOLARO DEEP FOREST GREEN) -->
        <section class="bk-elib-single-hero">
            <div class="bk-elib-hero-glow-1" aria-hidden="true"></div>
            <div class="bk-elib-hero-glow-2" aria-hidden="true"></div>
            <div class="bk-container" style="position:relative;">
                <div class="bk-elib-single-topbar">
                    <div class="bk-crumb" style="margin-bottom:0;">
                        <a href="<?php echo esc_url(home_url('/')); ?>">Beranda</a>
                        <span>/</span>
                        <a href="<?php echo esc_url(home_url('/e-library/')); ?>">E-Library BK</a>
                        <span>/</span>
                        <span><?php echo esc_html($cmeta['label']); ?></span>
                        <span>/</span>
                        <span><?php echo esc_html($item['kode']); ?></span>
                    </div>

                    <?php if ($is_admin) : ?>
                        <div class="bk-elib-hero-admin-links">
                            <a href="<?php echo esc_url(admin_url('admin.php?page=ppb-elibrary-manager&action=edit&item_id=' . $item_id)); ?>" class="bk-elib-admin-pill">✏️ Edit Koleksi di WP Admin</a>
                            <a href="<?php echo esc_url(admin_url('admin.php?page=ppb-elibrary-manager&tab=komentar')); ?>" class="bk-elib-admin-pill is-outline">🛡️ Moderasi Komentar</a>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="bk-elib-single-badges">
                    <span class="bk-elib-hero-badge is-gold"><?php echo esc_html($cmeta['icon'] . ' ' . $item['cat_label']); ?></span>
                    <span class="bk-elib-hero-badge"><?php echo esc_html($item['kode']); ?></span>
                    <span class="bk-elib-hero-badge"><?php echo esc_html($item['format']); ?></span>
                    <?php if (!empty($item['video_duration'])) : ?>
                        <span class="bk-elib-hero-badge">⏱ <?php echo esc_html($item['video_duration']); ?></span>
                    <?php endif; ?>
                    <?php if ($item['status'] === 'draft') : ?>
                        <span class="bk-elib-hero-badge is-warn">DRAFT (Hanya Admin)</span>
                    <?php endif; ?>
                </div>

                <h1 class="bk-elib-single-title"><?php echo esc_html($item['title']); ?></h1>

                <?php if (!empty($item['summary'])) : ?>
                    <p class="bk-elib-single-lead"><?php echo esc_html($item['summary']); ?></p>
                <?php endif; ?>

                <div class="bk-elib-single-byline">
                    <div class="bk-elib-author-chip">
                        <div class="bk-elib-author-avatar" aria-hidden="true">
                            <?php echo esc_html(strtoupper(substr($item['authors'], 0, 1))); ?>
                        </div>
                        <div>
                            <strong><?php echo esc_html($item['authors']); ?></strong>
                            <span>Tahun Terbit <?php echo esc_html($item['year']); ?> · <?php echo esc_html($item['meta']); ?></span>
                        </div>
                    </div>

                    <div class="bk-elib-hero-stats">
                        <span title="Dilihat">👁 <strong id="bk-stat-views"><?php echo (int) $item['views_count']; ?></strong> dilihat</span>
                        <span title="Diunduh / dibuka">⬇ <strong id="bk-stat-downloads"><?php echo (int) $item['downloads_count']; ?></strong> unduhan</span>
                        <span title="Rating rata-rata">⭐ <strong id="bk-stat-rating"><?php echo (int) $item['rating_count'] > 0 ? esc_html(number_format((float) $item['rating_avg'], 1)) : '—'; ?></strong> (<span id="bk-stat-rating-cnt"><?php echo (int) $item['rating_count']; ?></span>)</span>
                        <span title="Diskusi"><a href="#bk-elib-discussion" style="color:inherit;text-decoration:none;">💬 <strong id="bk-stat-comments"><?php echo (int) $item['comments_count']; ?></strong> komentar</a></span>
                    </div>
                </div>
            </div>
        </section>

        <!-- 2. MAIN WORKSPACE: KONTEN + SIDEBAR + DISKUSI -->
        <main class="bk-container bk-elib-single-main">
            <div class="bk-elib-single-grid">
                <!-- KOLOM KIRI: MEDIA, ARTIKEL, DOKUMEN, INTERAKSI -->
                <div class="bk-elib-single-primary">
                    <article class="bk-elib-detail-card">
                        <?php if (!empty($video_info['embed_url'])) : ?>
                            <div class="bk-elib-video-frame" id="bk-elib-video-player">
                                <iframe src="<?php echo esc_url($video_info['embed_url']); ?>" title="<?php echo esc_attr($item['title']); ?>" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen loading="lazy"></iframe>
                            </div>
                        <?php elseif (!empty($video_info['external_url'])) : ?>
                            <div class="bk-elib-ext-video-box">
                                <div>
                                    <span class="bk-tag bk-tag-sage" style="margin-bottom:6px;">🎬 Video Pembelajaran Eksternal</span>
                                    <h3 class="bk-fd" style="margin:0 0 6px;font-size:18px;">Putar Video di Platform Sumber</h3>
                                    <p style="margin:0;font-size:13.5px;color:var(--ink-2);">Tautan video berasal dari platform eksternal. Klik tombol di samping untuk menonton materi video pembelajaran.</p>
                                </div>
                                <a href="<?php echo esc_url($video_info['external_url']); ?>" target="_blank" rel="noopener noreferrer" class="bk-btn bk-btn-primary" id="bk-elib-ext-vid-btn">▶ Tonton Video ↗</a>
                            </div>
                        <?php elseif (!empty($item['cover_url'])) : ?>
                            <div class="bk-elib-cover-wrap">
                                <img src="<?php echo esc_url($item['cover_url']); ?>" alt="<?php echo esc_attr($item['title']); ?>">
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($item['content'])) : ?>
                            <div class="ppb-article-body bk-elib-article-content">
                                <?php echo wp_kses_post($item['content']); ?>
                            </div>
                        <?php elseif (!empty($item['summary'])) : ?>
                            <div class="ppb-article-body bk-elib-article-content">
                                <h2>Ringkasan &amp; Deskripsi Koleksi</h2>
                                <p><?php echo nl2br(esc_html($item['summary'])); ?></p>
                            </div>
                        <?php endif; ?>

                        <!-- Pratinjau & Unduh Dokumen / Media -->
                        <?php if (!empty($item['file_url'])) : ?>
                            <div class="bk-elib-doc-box">
                                <div class="bk-elib-doc-box-head">
                                    <div>
                                        <span class="bk-kicker" style="display:block;margin-bottom:4px;">Berkas &amp; Lampiran Materi</span>
                                        <strong style="font-size:15px;color:var(--ink);"><?php echo esc_html($item['format']); ?> · <?php echo esc_html($item['meta']); ?></strong>
                                    </div>
                                    <div class="bk-elib-doc-box-actions">
                                        <?php if (in_array($doc_preview['type'], array('iframe', 'pdf', 'audio', 'image'), true)) : ?>
                                            <button type="button" class="bk-btn bk-btn-secondary bk-btn-sm" id="bk-elib-toggle-preview" data-preview-type="<?php echo esc_attr($doc_preview['type']); ?>" data-preview-url="<?php echo esc_url($doc_preview['preview_url']); ?>">👁 Pratinjau Inline</button>
                                        <?php endif; ?>
                                        <a href="<?php echo esc_url($item['file_url']); ?>" target="_blank" rel="noopener noreferrer" class="bk-btn bk-btn-primary bk-btn-sm" id="bk-elib-download-btn">⬇ Unduh / Buka Berkas ↗</a>
                                    </div>
                                </div>
                                <div id="bk-elib-preview-slot" class="bk-elib-doc-preview-slot" style="display:none;"></div>
                            </div>
                        <?php elseif ($cat !== 'artikel' && $cat !== 'video') : ?>
                            <div class="bk-elib-doc-box is-pending">
                                <div>
                                    <span class="bk-kicker" style="display:block;margin-bottom:4px;">Status Berkas</span>
                                    <span style="font-size:13.5px;color:var(--ink-2);">Berkas PDF untuk koleksi ini sedang disiapkan atau dalam proses pengunggahan oleh Admin/GPM.</span>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Bilah Interaksi Pengunjung: Like, Rating 1-5, Bookmark, Share WA, Salin Link -->
                        <div class="bk-elib-engage-bar">
                            <div class="bk-elib-engage-left">
                                <button type="button" class="bk-btn bk-btn-sm <?php echo $my_liked ? 'bk-btn-primary' : 'bk-btn-secondary'; ?>" id="bk-elib-like-btn" aria-pressed="<?php echo $my_liked ? 'true' : 'false'; ?>">
                                    ❤️ Bermanfaat (<span id="bk-elib-like-cnt"><?php echo (int) $item['likes_count']; ?></span>)
                                </button>

                                <div class="bk-elib-rating-box" aria-label="Beri Rating Bintang">
                                    <span class="bk-elib-rating-lbl">Rating:</span>
                                    <div class="bk-elib-stars" id="bk-elib-stars" data-my-rating="<?php echo (int) $my_rating; ?>">
                                        <?php for ($s = 1; $s <= 5; $s++) : ?>
                                            <button type="button" class="bk-elib-star-btn<?php echo $s <= $my_rating ? ' is-filled' : ''; ?>" data-star="<?php echo $s; ?>" aria-label="Beri <?php echo $s; ?> bintang" title="<?php echo $s; ?> Bintang">★</button>
                                        <?php endfor; ?>
                                    </div>
                                    <span class="bk-elib-rating-summary" id="bk-elib-rating-summary">
                                        <?php echo (int) $item['rating_count'] > 0 ? esc_html(number_format((float) $item['rating_avg'], 1) . ' / 5 (' . (int) $item['rating_count'] . ')') : 'Belum dirating'; ?>
                                    </span>
                                </div>
                            </div>

                            <div class="bk-elib-engage-right">
                                <button type="button" class="bk-btn bk-btn-secondary bk-btn-sm" id="bk-elib-bm-single" data-bookmark-id="<?php echo esc_attr($item_id); ?>">🔖 Simpan</button>
                                <button type="button" class="bk-btn bk-btn-secondary bk-btn-sm" id="bk-elib-copy-link">🔗 Salin Tautan</button>
                                <a href="<?php echo esc_url($share_wa); ?>" target="_blank" rel="noopener noreferrer" class="bk-btn bk-btn-gold bk-btn-sm">WhatsApp ↗</a>
                            </div>
                        </div>

                        <!-- Kotak Sitasi Akademik APA 7th -->
                        <div class="bk-elib-citation-box">
                            <div class="bk-elib-citation-head">
                                <span class="bk-kicker" style="margin:0;">Sitasi Akademik (APA 7th Edition)</span>
                                <button type="button" class="bk-btn bk-btn-secondary bk-btn-sm" id="bk-elib-copy-cit">Salin Sitasi</button>
                            </div>
                            <p id="bk-elib-cit-text"><?php echo esc_html($apa_cit); ?></p>
                        </div>
                    </article>

                    <!-- =================================================================== -->
                    <!-- 3. RUANG DISKUSI & KOMENTAR INTERAKTIF (DENGAN AUTO-GUARD & MODERASI) -->
                    <!-- =================================================================== -->
                    <section class="bk-elib-discussion" id="bk-elib-discussion" aria-label="Diskusi dan Komentar Pengunjung">
                        <div class="bk-elib-disc-head">
                            <div>
                                <span class="bk-kicker">Ruang Diskusi Sivitas &amp; Pengunjung</span>
                                <h2 class="bk-fd" style="margin:4px 0 0;font-size:22px;color:var(--ink);">
                                    Diskusi &amp; Komentar (<span id="bk-disc-count"><?php echo (int) $initial_comments['total_approved']; ?></span>)
                                </h2>
                            </div>
                            <div class="bk-elib-disc-controls">
                                <select id="bk-disc-sort" class="bk-inp" style="min-width:165px;height:36px;" aria-label="Urutkan Komentar">
                                    <option value="newest">Terbaru</option>
                                    <option value="popular">Paling Bermanfaat</option>
                                </select>
                                <?php if ($is_admin) : ?>
                                    <button type="button" class="bk-btn bk-btn-secondary bk-btn-sm" id="bk-admin-toggle-comments" data-open="<?php echo !empty($item['comments_open']) ? '1' : '0'; ?>">
                                        <?php echo !empty($item['comments_open']) ? '🔒 Tutup Komentar' : '🔓 Buka Komentar'; ?>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if ($is_admin) : ?>
                            <div id="bk-admin-pending-panel" class="bk-elib-pending-banner"<?php echo empty($initial_comments['pending_comments']) ? ' style="display:none;"' : ''; ?>>
                                <div class="bk-elib-pending-head">
                                    <strong>🛡️ Antrean Moderasi Komentar Item Ini (<span id="bk-pending-cnt"><?php echo count($initial_comments['pending_comments']); ?></span>)</strong>
                                    <a href="<?php echo esc_url(admin_url('admin.php?page=ppb-elibrary-manager&tab=komentar')); ?>" class="bk-elib-link-cta">Buka Semua di WP Admin ↗</a>
                                </div>
                                <div id="bk-admin-pending-list" class="bk-elib-pending-list"></div>
                            </div>
                        <?php endif; ?>

                        <!-- Form Tulis Komentar Baru -->
                        <div id="bk-comment-form-wrap" class="bk-elib-comment-form-card">
                            <?php if (empty($item['comments_open']) && !$is_admin) : ?>
                                <div class="bk-elib-closed-notice">
                                    🔒 Kolom komentar pada koleksi ini sedang ditutup oleh Pengelola Prodi.
                                </div>
                            <?php else : ?>
                                <?php if (empty($item['comments_open']) && $is_admin) : ?>
                                    <div class="bk-elib-closed-notice" style="margin-bottom:14px;">
                                        🔒 Status diskusi saat ini <strong>Ditutup</strong> untuk publik, namun Anda (Admin) tetap dapat menambahkan catatan resmi.
                                    </div>
                                <?php endif; ?>

                                <form id="bk-elib-comment-form" class="bk-form-stack">
                                    <input type="hidden" id="bk-cmt-parent-id" value="0">
                                    <div style="position:absolute;left:-9999px;" aria-hidden="true">
                                        <input type="text" id="bk-cmt-hp" name="website_url" tabindex="-1" autocomplete="off">
                                    </div>

                                    <?php if ($is_admin) :
                                        $cur_u = wp_get_current_user();
                                    ?>
                                        <div class="bk-elib-admin-composer-badge">
                                            <span class="bk-elib-admin-badge">✓ Admin / Pengelola Prodi</span>
                                            <span>Menulis sebagai <strong><?php echo esc_html($cur_u->display_name ?: 'Admin Prodi BK'); ?></strong></span>
                                        </div>
                                    <?php else : ?>
                                        <div class="bk-elib-form-row-3">
                                            <div class="bk-form-group">
                                                <label class="bk-form-label" for="bk-cmt-name">Nama Anda *</label>
                                                <input type="text" id="bk-cmt-name" class="bk-inp" required maxlength="80" placeholder="Nama lengkap atau panggilan">
                                            </div>
                                            <div class="bk-form-group">
                                                <label class="bk-form-label" for="bk-cmt-role">Peran *</label>
                                                <select id="bk-cmt-role" class="bk-inp">
                                                    <option value="mahasiswa">Mahasiswa</option>
                                                    <option value="dosen">Dosen</option>
                                                    <option value="alumni">Alumni</option>
                                                    <option value="umum">Umum / Praktisi</option>
                                                </select>
                                            </div>
                                            <div class="bk-form-group">
                                                <label class="bk-form-label" for="bk-cmt-email">Email (Opsional)</label>
                                                <input type="email" id="bk-cmt-email" class="bk-inp" maxlength="120" placeholder="Disembunyikan dari publik">
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <div class="bk-form-group">
                                        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                                            <label class="bk-form-label" for="bk-cmt-text">Komentar, Pertanyaan, atau Tanggapan Akademik *</label>
                                            <span id="bk-cmt-char-count" style="font-size:11.5px;color:var(--muted);">0 / <?php echo (int) $settings['max_comment_length']; ?></span>
                                        </div>
                                        <textarea id="bk-cmt-text" class="bk-inp bk-elib-textarea" required maxlength="<?php echo (int) $settings['max_comment_length']; ?>" placeholder="Tulis tanggapan atau pertanyaan yang konstruktif seputar materi ini…"></textarea>
                                    </div>

                                    <div class="bk-elib-form-footer">
                                        <span class="bk-elib-etiquette">
                                            🛡️ Dilindungi Auto-Guard: komentar mengandung kata kasar, spam, atau tautan mencurigakan otomatis ditahan untuk moderasi.
                                        </span>
                                        <button type="submit" class="bk-btn bk-btn-primary bk-btn-sm" id="bk-cmt-submit-btn">Kirim Komentar →</button>
                                    </div>
                                </form>
                            <?php endif; ?>
                        </div>

                        <!-- Daftar Thread Komentar -->
                        <div id="bk-elib-comments-list" class="bk-elib-comments-list"></div>
                    </section>
                </div>

                <!-- KOLOM KANAN: SIDEBAR METADATA & KOLEKSI TERKAIT -->
                <aside class="bk-elib-single-sidebar">
                    <div class="bk-elib-side-card">
                        <h3 class="bk-fd" style="margin:0 0 12px;font-size:17px;color:var(--ink);">Informasi Koleksi</h3>
                        <ul class="bk-spec-list">
                            <li><span>Kode</span><strong class="bk-fm"><?php echo esc_html($item['kode']); ?></strong></li>
                            <li><span>Kategori</span><strong><?php echo esc_html($item['cat_label']); ?></strong></li>
                            <li><span>Penyusun</span><strong><?php echo esc_html($item['authors']); ?></strong></li>
                            <li><span>Tahun</span><span class="bk-fm"><?php echo esc_html($item['year']); ?></span></li>
                            <li><span>Format</span><span class="bk-tag bk-tag-gold"><?php echo esc_html($item['format']); ?></span></li>
                            <li><span>Spesifikasi</span><span><?php echo esc_html($item['meta']); ?></span></li>
                        </ul>

                        <?php if (!empty($tags_arr)) : ?>
                            <div style="margin-top:16px;padding-top:14px;border-top:1px solid var(--border);">
                                <span class="bk-kicker" style="display:block;margin-bottom:8px;">Topik Terkait</span>
                                <div style="display:flex;flex-wrap:wrap;gap:6px;">
                                    <?php foreach ($tags_arr as $tg) : ?>
                                        <span class="bk-tag">#<?php echo esc_html($tg); ?></span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div style="margin-top:18px;">
                            <a href="<?php echo esc_url(home_url('/e-library/')); ?>" class="bk-btn bk-btn-secondary bk-btn-sm" style="width:100%;justify-content:center;">← Kembali ke Katalog E-Library</a>
                        </div>
                    </div>

                    <?php if (!empty($related_items)) : ?>
                        <div class="bk-elib-side-card">
                            <span class="bk-kicker" style="display:block;margin-bottom:4px;">Rekomendasi Materi</span>
                            <h3 class="bk-fd" style="margin:0 0 12px;font-size:17px;color:var(--ink);">Koleksi Terkait</h3>
                            <div class="bk-elib-related-list">
                                <?php foreach ($related_items as $rel) :
                                    $rmeta = $cats[$rel['category']] ?? $cats['modul'];
                                ?>
                                    <a href="<?php echo esc_url($rel['url']); ?>" class="bk-elib-related-item">
                                        <span class="bk-elib-related-cat"><?php echo esc_html($rmeta['icon'] . ' ' . $rel['kode'] . ' · ' . $rel['cat_label']); ?></span>
                                        <strong><?php echo esc_html($rel['title']); ?></strong>
                                        <span class="bk-elib-related-meta"><?php echo esc_html($rel['authors']); ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </aside>
            </div>
        </main>

        <div class="bk-toast" id="bk-elib-single-toast" role="status" aria-live="polite"></div>
    </div>

    <script>
    (function(){
        var root = document.querySelector('.bk-elib-single-wrap[data-ppb-elib-single="1"]');
        if (!root || root.getAttribute('data-wired') === '1') return;
        root.setAttribute('data-wired', '1');

        var ITEM_ID = <?php echo (int) $item_id; ?>;
        var ITEM_URL = <?php echo wp_json_encode($item_url); ?>;
        var AJAX_URL = <?php echo wp_json_encode($ajax_url); ?>;
        var PUB_NONCE = <?php echo wp_json_encode($pub_nonce); ?>;
        var ADM_NONCE = <?php echo wp_json_encode($adm_nonce); ?>;
        var IS_ADMIN = <?php echo $is_admin ? 'true' : 'false'; ?>;
        var MAX_CMT_LEN = <?php echo (int) $settings['max_comment_length']; ?>;
        var COMMENTS_DATA = <?php echo wp_json_encode($initial_comments); ?>;

        var BM_KEY = 'bk_elib_bookmarks_v1';
        var VID_KEY = 'bk_elib_visitor_token_v1';
        var toastEl = document.getElementById('bk-elib-single-toast');
        var toastT = null;

        function getVisitorToken() {
            try {
                var t = localStorage.getItem(VID_KEY);
                if (!t) {
                    t = 'v_' + Math.random().toString(36).slice(2) + Date.now().toString(36);
                    localStorage.setItem(VID_KEY, t);
                }
                document.cookie = 'ppb_elib_vid=' + encodeURIComponent(t) + '; path=/; max-age=31536000; SameSite=Lax';
                return t;
            } catch (e) { return 'anon'; }
        }

        function esc(s) {
            return String(s == null ? '' : s)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function formatBody(s) {
            return esc(s).replace(/\r?\n/g, '<br>');
        }

        function showToast(msg) {
            if (!toastEl) return;
            toastEl.textContent = msg;
            toastEl.classList.add('is-shown');
            clearTimeout(toastT);
            toastT = setTimeout(function(){ toastEl.classList.remove('is-shown'); }, 3000);
        }

        function postAjax(action, fields, useAdminNonce) {
            var fd = new FormData();
            fd.append('action', action);
            fd.append('nonce', useAdminNonce ? ADM_NONCE : PUB_NONCE);
            fd.append('visitor_token', getVisitorToken());
            for (var k in fields) {
                if (Object.prototype.hasOwnProperty.call(fields, k)) {
                    fd.append(k, fields[k]);
                }
            }
            return fetch(AJAX_URL, { method: 'POST', body: fd, credentials: 'same-origin' })
                .then(function(r){ return r.json(); });
        }

        // 1. Track View (once per 30m server-side)
        postAjax('ppb_elibrary_track_metric', { item_id: ITEM_ID, metric: 'view' })
            .then(function(res){
                if (res && res.success && res.data) {
                    var vEl = document.getElementById('bk-stat-views');
                    if (vEl) vEl.textContent = String(res.data.views_count);
                }
            }).catch(function(){});

        // 2. Track Download / External Video Click
        function bindMetricClick(elId) {
            var el = document.getElementById(elId);
            if (!el) return;
            el.addEventListener('click', function(){
                postAjax('ppb_elibrary_track_metric', { item_id: ITEM_ID, metric: 'download' })
                    .then(function(res){
                        if (res && res.success && res.data) {
                            var dEl = document.getElementById('bk-stat-downloads');
                            if (dEl) dEl.textContent = String(res.data.downloads_count);
                        }
                    }).catch(function(){});
            });
        }
        bindMetricClick('bk-elib-download-btn');
        bindMetricClick('bk-elib-ext-vid-btn');

        // 3. Inline Document Preview Toggle
        var prevBtn = document.getElementById('bk-elib-toggle-preview');
        var prevSlot = document.getElementById('bk-elib-preview-slot');
        if (prevBtn && prevSlot) {
            prevBtn.addEventListener('click', function(){
                if (prevSlot.style.display !== 'none') {
                    prevSlot.style.display = 'none';
                    prevBtn.textContent = '👁 Pratinjau Inline';
                    return;
                }
                var pType = prevBtn.getAttribute('data-preview-type');
                var pUrl = prevBtn.getAttribute('data-preview-url');
                if (!prevSlot.getAttribute('data-loaded')) {
                    if (pType === 'audio') {
                        prevSlot.innerHTML = '<audio controls preload="metadata" style="width:100%;"><source src="' + esc(pUrl) + '">Browser Anda tidak mendukung pemutar audio.</audio>';
                    } else if (pType === 'image') {
                        prevSlot.innerHTML = '<img src="' + esc(pUrl) + '" alt="Pratinjau Media" style="max-width:100%;border-radius:10px;display:block;margin:0 auto;">';
                    } else {
                        prevSlot.innerHTML = '<div class="bk-elib-doc-preview-frame"><iframe src="' + esc(pUrl) + '" title="Pratinjau Dokumen" loading="lazy"></iframe></div>';
                    }
                    prevSlot.setAttribute('data-loaded', '1');
                }
                prevSlot.style.display = 'block';
                prevBtn.textContent = '✕ Tutup Pratinjau';
            });
        }

        // 4. Like Koleksi
        var likeBtn = document.getElementById('bk-elib-like-btn');
        if (likeBtn) {
            likeBtn.addEventListener('click', function(){
                postAjax('ppb_elibrary_react', { type: 'item_like', target_id: ITEM_ID }).then(function(res){
                    if (res && res.success && res.data) {
                        var cnt = document.getElementById('bk-elib-like-cnt');
                        if (cnt) cnt.textContent = String(res.data.likes_count);
                        likeBtn.classList.toggle('bk-btn-primary', !!res.data.active);
                        likeBtn.classList.toggle('bk-btn-secondary', !res.data.active);
                        likeBtn.setAttribute('aria-pressed', res.data.active ? 'true' : 'false');
                        showToast(res.data.active ? 'Terima kasih atas apresiasi Anda!' : 'Apresiasi dibatalkan.');
                    }
                }).catch(function(){ showToast('Gagal memproses reaksi.'); });
            });
        }

        // 5. Rating Bintang 1-5
        var starsWrap = document.getElementById('bk-elib-stars');
        if (starsWrap) {
            var starBtns = starsWrap.querySelectorAll('.bk-elib-star-btn');
            function paintStars(val) {
                for (var i = 0; i < starBtns.length; i++) {
                    var s = Number(starBtns[i].getAttribute('data-star'));
                    starBtns[i].classList.toggle('is-filled', s <= val);
                }
            }
            starsWrap.addEventListener('mouseover', function(e){
                var b = e.target.closest('.bk-elib-star-btn');
                if (b) paintStars(Number(b.getAttribute('data-star')));
            });
            starsWrap.addEventListener('mouseleave', function(){
                paintStars(Number(starsWrap.getAttribute('data-my-rating') || '0'));
            });
            starsWrap.addEventListener('click', function(e){
                var b = e.target.closest('.bk-elib-star-btn');
                if (!b) return;
                var val = Number(b.getAttribute('data-star'));
                postAjax('ppb_elibrary_react', { type: 'item_rate', target_id: ITEM_ID, value: val })
                    .then(function(res){
                        if (res && res.success && res.data) {
                            starsWrap.setAttribute('data-my-rating', String(res.data.my_rating));
                            paintStars(res.data.my_rating);
                            var rSum = document.getElementById('bk-elib-rating-summary');
                            var hR = document.getElementById('bk-stat-rating');
                            var hRc = document.getElementById('bk-stat-rating-cnt');
                            if (rSum) rSum.textContent = Number(res.data.rating_avg).toFixed(1) + ' / 5 (' + res.data.rating_count + ')';
                            if (hR) hR.textContent = Number(res.data.rating_avg).toFixed(1);
                            if (hRc) hRc.textContent = String(res.data.rating_count);
                            showToast('Rating ' + val + ' bintang disimpan.');
                        } else {
                            showToast((res && res.data && res.data.message) ? res.data.message : 'Gagal menyimpan rating.');
                        }
                    }).catch(function(){ showToast('Gagal terhubung ke server.'); });
            });
        }

        // 6. Bookmark + Copy Link + Copy Citation
        var bmSingle = document.getElementById('bk-elib-bm-single');
        function syncSingleBookmark() {
            if (!bmSingle) return;
            try {
                var arr = JSON.parse(localStorage.getItem(BM_KEY) || '[]').map(Number);
                var saved = arr.indexOf(ITEM_ID) !== -1;
                bmSingle.textContent = saved ? '🔖 Tersimpan' : '🔖 Simpan';
                bmSingle.classList.toggle('is-saved', saved);
            } catch (e) {}
        }
        syncSingleBookmark();
        if (bmSingle) {
            bmSingle.addEventListener('click', function(){
                try {
                    var arr = JSON.parse(localStorage.getItem(BM_KEY) || '[]').map(Number);
                    var pos = arr.indexOf(ITEM_ID);
                    if (pos !== -1) { arr.splice(pos, 1); showToast('Dihapus dari Daftar Bacaan.'); }
                    else { arr.push(ITEM_ID); showToast('Disimpan ke Daftar Bacaan.'); }
                    localStorage.setItem(BM_KEY, JSON.stringify(arr));
                    syncSingleBookmark();
                } catch (e) {}
            });
        }

        var copyLinkBtn = document.getElementById('bk-elib-copy-link');
        if (copyLinkBtn) {
            copyLinkBtn.addEventListener('click', function(){
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(ITEM_URL).catch(function(){});
                }
                showToast('Tautan koleksi disalin ke papan klip.');
            });
        }

        var copyCitBtn = document.getElementById('bk-elib-copy-cit');
        if (copyCitBtn) {
            copyCitBtn.addEventListener('click', function(){
                var txt = document.getElementById('bk-elib-cit-text') ? document.getElementById('bk-elib-cit-text').textContent : '';
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(txt).catch(function(){});
                }
                showToast('Format sitasi APA 7th disalin.');
            });
        }

        // 7. Diskusi & Moderasi Komentar
        var listEl = document.getElementById('bk-elib-comments-list');
        var sortSel = document.getElementById('bk-disc-sort');
        var discCntEl = document.getElementById('bk-disc-count');
        var heroCmtEl = document.getElementById('bk-stat-comments');
        var cmtForm = document.getElementById('bk-elib-comment-form');
        var cmtText = document.getElementById('bk-cmt-text');
        var cmtChar = document.getElementById('bk-cmt-char-count');
        var pendingPanel = document.getElementById('bk-admin-pending-panel');
        var pendingList = document.getElementById('bk-admin-pending-list');
        var pendingCnt = document.getElementById('bk-pending-cnt');

        if (cmtText && cmtChar) {
            cmtText.addEventListener('input', function(){
                cmtChar.textContent = cmtText.value.length + ' / ' + MAX_CMT_LEN;
            });
        }

        function updateCounts(totalApproved) {
            if (discCntEl) discCntEl.textContent = String(totalApproved);
            if (heroCmtEl) heroCmtEl.textContent = String(totalApproved);
        }

        function renderAdminBar(c) {
            if (!IS_ADMIN) return '';
            var pinLbl = c.is_pinned ? '📌 Lepas Pin' : '📌 Sematkan';
            var pinAct = c.is_pinned ? 'unpin' : 'pin';
            var html = '<div class="bk-elib-mod-bar">' +
                '<span class="bk-elib-mod-lbl">Moderasi Admin:</span>' +
                '<button type="button" class="bk-elib-mod-btn" data-mod-act="' + pinAct + '" data-cid="' + c.id + '">' + pinLbl + '</button>' +
                '<button type="button" class="bk-elib-mod-btn" data-mod-act="hide" data-cid="' + c.id + '">👁️‍🗨️ Sembunyikan</button>' +
                '<button type="button" class="bk-elib-mod-btn is-warn" data-mod-act="spam" data-cid="' + c.id + '">🚫 Spam</button>' +
                '<button type="button" class="bk-elib-mod-btn is-danger" data-mod-act="delete" data-cid="' + c.id + '">🗑️ Hapus</button>';
            if (c.can_block_ip) {
                html += '<button type="button" class="bk-elib-mod-btn is-danger" data-mod-act="block_ip" data-cid="' + c.id + '" title="IP: ' + esc(c.ip_masked || '') + '">⛔ Blokir IP (' + esc(c.ip_masked || '') + ')</button>';
            }
            html += '</div>';
            return html;
        }

        function renderCommentCard(c, isReply) {
            var avatarChar = (c.author_name || 'P').charAt(0).toUpperCase();
            var roleCls = c.is_admin_reply ? 'is-admin' : ('is-' + esc(c.author_role || 'umum'));
            var html = '<div class="bk-elib-comment-card' + (c.is_pinned ? ' is-pinned' : '') + (isReply ? ' is-reply' : '') + (c.is_admin_reply ? ' is-admin-card' : '') + '" data-comment-id="' + c.id + '">' +
                '<div class="bk-elib-cmt-head">' +
                    '<div class="bk-elib-cmt-author">' +
                        '<div class="bk-elib-cmt-avatar ' + roleCls + '">' + esc(avatarChar) + '</div>' +
                        '<div>' +
                            '<div class="bk-elib-cmt-name-row">' +
                                '<strong>' + esc(c.author_name) + '</strong>' +
                                (c.is_admin_reply
                                    ? '<span class="bk-elib-admin-badge">✓ ' + esc(c.author_role_label) + '</span>'
                                    : '<span class="bk-elib-role-badge">' + esc(c.author_role_label) + '</span>') +
                                (c.is_pinned ? '<span class="bk-elib-pin-badge">📌 Disematkan</span>' : '') +
                            '</div>' +
                            '<span class="bk-elib-cmt-time">' + esc(c.time_ago) + '</span>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
                '<div class="bk-elib-cmt-body">' + formatBody(c.content) + '</div>' +
                '<div class="bk-elib-cmt-actions">' +
                    '<button type="button" class="bk-elib-cmt-act-btn' + (c.liked_by_me ? ' is-active' : '') + '" data-cmt-like="' + c.id + '">👍 Bermanfaat (<span data-like-num="' + c.id + '">' + (c.likes_count || 0) + '</span>)</button>' +
                    (!isReply ? '<button type="button" class="bk-elib-cmt-act-btn" data-cmt-reply="' + c.id + '">↩ Balas</button>' : '') +
                    (!c.is_admin_reply ? '<button type="button" class="bk-elib-cmt-act-btn" data-cmt-report-toggle="' + c.id + '">⚑ Laporkan</button>' : '') +
                '</div>' +
                '<div class="bk-elib-report-box" id="bk-rep-box-' + c.id + '" style="display:none;">' +
                    '<span style="font-size:12px;font-weight:600;color:var(--ink);">Alasan laporan:</span>' +
                    '<select id="bk-rep-reason-' + c.id + '" class="bk-inp" style="height:32px;min-width:180px;">' +
                        '<option value="Spam / Judi Online">Spam / Promosi / Judi Online</option>' +
                        '<option value="Kata Kasar / SARA">Kata Kasar / Pelecehan / SARA</option>' +
                        '<option value="Tautan Berbahaya">Tautan Mencurigakan / Phishing</option>' +
                        '<option value="Informasi Menyesatkan">Informasi Menyesatkan</option>' +
                    '</select>' +
                    '<button type="button" class="bk-btn bk-btn-primary bk-btn-sm" data-cmt-report-send="' + c.id + '">Kirim Laporan</button>' +
                '</div>' +
                '<div class="bk-elib-inline-reply-slot" id="bk-reply-slot-' + c.id + '"></div>' +
                renderAdminBar(c);

            if (!isReply && c.replies && c.replies.length > 0) {
                html += '<div class="bk-elib-replies">';
                for (var r = 0; r < c.replies.length; r++) {
                    html += renderCommentCard(c.replies[r], true);
                }
                html += '</div>';
            }
            html += '</div>';
            return html;
        }

        function renderPendingBanner(data) {
            if (!IS_ADMIN || !pendingPanel || !pendingList || !pendingCnt) return;
            var list = (data && data.pending_comments) ? data.pending_comments : [];
            pendingCnt.textContent = String(list.length);
            if (!list.length) {
                pendingPanel.style.display = 'none';
                pendingList.innerHTML = '';
                return;
            }
            pendingPanel.style.display = 'block';
            var html = '';
            for (var i = 0; i < list.length; i++) {
                var p = list[i];
                html += '<div class="bk-elib-pending-item">' +
                    '<div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:6px;">' +
                        '<div><strong>' + esc(p.author_name) + '</strong> · <span class="bk-elib-role-badge">' + esc(p.author_role_label) + '</span> ' +
                        (p.flag_reason ? '<span class="bk-elib-flag-pill">⚠️ ' + esc(p.flag_reason) + '</span>' : '') +
                        (p.reports_count > 0 ? '<span class="bk-elib-flag-pill">⚑ ' + p.reports_count + ' laporan</span>' : '') +
                        '</div>' +
                        '<span style="font-size:11.5px;color:var(--muted);">IP: ' + esc(p.ip_masked || '-') + ' · ' + esc(p.time_ago) + '</span>' +
                    '</div>' +
                    '<p style="margin:0 0 8px;font-size:13.5px;color:var(--ink-2);">' + formatBody(p.content) + '</p>' +
                    '<div style="display:flex;gap:6px;flex-wrap:wrap;">' +
                        '<button type="button" class="bk-elib-mod-btn is-approve" data-mod-act="approve" data-cid="' + p.id + '">✓ Setujui &amp; Tayangkan</button>' +
                        '<button type="button" class="bk-elib-mod-btn is-warn" data-mod-act="spam" data-cid="' + p.id + '">🚫 Tandai Spam</button>' +
                        '<button type="button" class="bk-elib-mod-btn is-danger" data-mod-act="delete" data-cid="' + p.id + '">🗑️ Hapus</button>' +
                        (p.can_block_ip ? '<button type="button" class="bk-elib-mod-btn is-danger" data-mod-act="block_ip" data-cid="' + p.id + '">⛔ Blokir IP</button>' : '') +
                    '</div>' +
                '</div>';
            }
            pendingList.innerHTML = html;
        }

        function renderAllComments(data) {
            if (!listEl) return;
            var comments = (data && data.comments) ? data.comments : [];
            updateCounts(data && typeof data.total_approved !== 'undefined' ? data.total_approved : comments.length);
            renderPendingBanner(data);
            if (!comments.length) {
                listEl.innerHTML = '<div class="bk-empty" style="padding:28px 20px;"><p style="margin:0;">Belum ada komentar pada koleksi ini. Jadilah yang pertama memulai diskusi akademik!</p></div>';
                return;
            }
            var html = '';
            for (var i = 0; i < comments.length; i++) {
                html += renderCommentCard(comments[i], false);
            }
            listEl.innerHTML = html;
        }

        function reloadComments() {
            var sort = sortSel ? sortSel.value : 'newest';
            postAjax('ppb_elibrary_load_comments', { item_id: ITEM_ID, sort: sort })
                .then(function(res){
                    if (res && res.success && res.data) {
                        COMMENTS_DATA = res.data;
                        renderAllComments(COMMENTS_DATA);
                    }
                }).catch(function(){});
        }

        renderAllComments(COMMENTS_DATA);

        if (sortSel) sortSel.addEventListener('change', reloadComments);

        if (cmtForm) {
            cmtForm.addEventListener('submit', function(e){
                e.preventDefault();
                var btn = document.getElementById('bk-cmt-submit-btn');
                var text = cmtText ? cmtText.value.trim() : '';
                var nameIn = document.getElementById('bk-cmt-name');
                var roleIn = document.getElementById('bk-cmt-role');
                var emailIn = document.getElementById('bk-cmt-email');
                var hpIn = document.getElementById('bk-cmt-hp');

                if (!text || text.length < 3) {
                    showToast('Komentar minimal 3 karakter.');
                    return;
                }
                if (!IS_ADMIN && (!nameIn || nameIn.value.trim().length < 2)) {
                    showToast('Mohon isi nama Anda.');
                    return;
                }

                if (btn) { btn.disabled = true; btn.textContent = 'Mengirim…'; }

                postAjax('ppb_elibrary_submit_comment', {
                    item_id: ITEM_ID,
                    parent_id: 0,
                    author_name: nameIn ? nameIn.value.trim() : '',
                    author_role: roleIn ? roleIn.value : 'mahasiswa',
                    author_email: emailIn ? emailIn.value.trim() : '',
                    content: text,
                    website_url: hpIn ? hpIn.value : ''
                }).then(function(res){
                    if (btn) { btn.disabled = false; btn.textContent = 'Kirim Komentar →'; }
                    if (res && res.success && res.data) {
                        if (cmtText) cmtText.value = '';
                        if (cmtChar) cmtChar.textContent = '0 / ' + MAX_CMT_LEN;
                        showToast(res.data.message || 'Komentar terkirim.');
                        reloadComments();
                    } else {
                        showToast((res && res.data && res.data.message) ? res.data.message : 'Gagal mengirim komentar.');
                    }
                }).catch(function(){
                    if (btn) { btn.disabled = false; btn.textContent = 'Kirim Komentar →'; }
                    showToast('Gagal terhubung ke server.');
                });
            });
        }

        // Delegation untuk Like Komentar, Balas Inline, Laporkan, dan Moderasi Admin Frontend
        var discSection = document.getElementById('bk-elib-discussion');
        if (discSection) {
            discSection.addEventListener('click', function(e){
                var likeCmtBtn = e.target.closest('[data-cmt-like]');
                if (likeCmtBtn) {
                    var cid = likeCmtBtn.getAttribute('data-cmt-like');
                    postAjax('ppb_elibrary_react', { type: 'comment_like', target_id: cid }).then(function(res){
                        if (res && res.success && res.data) {
                            likeCmtBtn.classList.toggle('is-active', !!res.data.active);
                            var numEl = likeCmtBtn.querySelector('[data-like-num]');
                            if (numEl) numEl.textContent = String(res.data.likes_count);
                        }
                    });
                    return;
                }

                var repToggle = e.target.closest('[data-cmt-report-toggle]');
                if (repToggle) {
                    var rCid = repToggle.getAttribute('data-cmt-report-toggle');
                    var rBox = document.getElementById('bk-rep-box-' + rCid);
                    if (rBox) rBox.style.display = (rBox.style.display === 'none') ? 'flex' : 'none';
                    return;
                }

                var repSend = e.target.closest('[data-cmt-report-send]');
                if (repSend) {
                    var sCid = repSend.getAttribute('data-cmt-report-send');
                    var rSel = document.getElementById('bk-rep-reason-' + sCid);
                    var rsn = rSel ? rSel.value : 'Spam / Judi Online';
                    repSend.disabled = true;
                    postAjax('ppb_elibrary_react', { type: 'comment_report', target_id: sCid, reason: rsn }).then(function(res){
                        if (res && res.success && res.data) {
                            showToast(res.data.message);
                            var box = document.getElementById('bk-rep-box-' + sCid);
                            if (box) box.style.display = 'none';
                            if (res.data.quarantined) reloadComments();
                        } else {
                            showToast((res && res.data && res.data.message) ? res.data.message : 'Laporan tidak dapat dikirim.');
                        }
                    }).finally(function(){ repSend.disabled = false; });
                    return;
                }

                var replyBtn = e.target.closest('[data-cmt-reply]');
                if (replyBtn) {
                    var pCid = replyBtn.getAttribute('data-cmt-reply');
                    var slot = document.getElementById('bk-reply-slot-' + pCid);
                    if (!slot) return;
                    if (slot.innerHTML !== '') {
                        slot.innerHTML = '';
                        return;
                    }
                    slot.innerHTML =
                        '<form class="bk-elib-inline-reply-form" data-reply-parent="' + esc(pCid) + '">' +
                            '<div style="position:absolute;left:-9999px;" aria-hidden="true"><input type="text" class="bk-rep-hp" tabindex="-1" autocomplete="off"></div>' +
                            (IS_ADMIN
                                ? '<div style="font-size:12px;font-weight:600;color:var(--forest);margin-bottom:6px;">Membalas resmi sebagai Admin / Pengelola Prodi</div>'
                                : '<div class="bk-elib-reply-inputs"><input type="text" class="bk-inp bk-rep-name" required placeholder="Nama Anda *"><select class="bk-inp bk-rep-role"><option value="mahasiswa">Mahasiswa</option><option value="dosen">Dosen</option><option value="alumni">Alumni</option><option value="umum">Umum</option></select></div>') +
                            '<textarea class="bk-inp bk-rep-text" style="min-height:74px;padding:10px 12px;width:100%;margin-bottom:8px;" required placeholder="Tulis balasan Anda…"></textarea>' +
                            '<div style="display:flex;gap:8px;justify-content:flex-end;">' +
                                '<button type="button" class="bk-btn bk-btn-secondary bk-btn-sm" data-cancel-reply="' + esc(pCid) + '">Batal</button>' +
                                '<button type="submit" class="bk-btn bk-btn-primary bk-btn-sm">Kirim Balasan</button>' +
                            '</div>' +
                        '</form>';
                    return;
                }

                var cancelRep = e.target.closest('[data-cancel-reply]');
                if (cancelRep) {
                    var cSlot = document.getElementById('bk-reply-slot-' + cancelRep.getAttribute('data-cancel-reply'));
                    if (cSlot) cSlot.innerHTML = '';
                    return;
                }

                var modBtn = e.target.closest('[data-mod-act]');
                if (modBtn && IS_ADMIN) {
                    var act = modBtn.getAttribute('data-mod-act');
                    var mCid = modBtn.getAttribute('data-cid');
                    if ((act === 'delete' || act === 'block_ip') && !confirm('Yakin menjalankan tindakan "' + act + '" pada komentar ini?')) {
                        return;
                    }
                    modBtn.disabled = true;
                    postAjax('ppb_elibrary_admin_moderate_comment', { mod_action: act, comment_id: mCid, item_id: ITEM_ID }, true)
                        .then(function(res){
                            if (res && res.success && res.data) {
                                showToast(res.data.message);
                                reloadComments();
                            } else {
                                showToast((res && res.data && res.data.message) ? res.data.message : 'Gagal memoderasi.');
                            }
                        }).finally(function(){ modBtn.disabled = false; });
                    return;
                }
            });

            discSection.addEventListener('submit', function(e){
                var rf = e.target.closest('.bk-elib-inline-reply-form');
                if (!rf) return;
                e.preventDefault();
                var pId = rf.getAttribute('data-reply-parent');
                var rName = rf.querySelector('.bk-rep-name');
                var rRole = rf.querySelector('.bk-rep-role');
                var rText = rf.querySelector('.bk-rep-text');
                var rHp = rf.querySelector('.bk-rep-hp');
                var sBtn = rf.querySelector('button[type="submit"]');

                var bodyVal = rText ? rText.value.trim() : '';
                if (!bodyVal || bodyVal.length < 3) {
                    showToast('Balasan minimal 3 karakter.');
                    return;
                }
                if (sBtn) { sBtn.disabled = true; sBtn.textContent = 'Mengirim…'; }

                postAjax('ppb_elibrary_submit_comment', {
                    item_id: ITEM_ID,
                    parent_id: pId,
                    author_name: rName ? rName.value.trim() : '',
                    author_role: rRole ? rRole.value : 'mahasiswa',
                    author_email: '',
                    content: bodyVal,
                    website_url: rHp ? rHp.value : ''
                }).then(function(res){
                    if (res && res.success && res.data) {
                        showToast(res.data.message || 'Balasan terkirim.');
                        reloadComments();
                    } else {
                        if (sBtn) { sBtn.disabled = false; sBtn.textContent = 'Kirim Balasan'; }
                        showToast((res && res.data && res.data.message) ? res.data.message : 'Gagal mengirim balasan.');
                    }
                }).catch(function(){
                    if (sBtn) { sBtn.disabled = false; sBtn.textContent = 'Kirim Balasan'; }
                    showToast('Gagal terhubung ke server.');
                });
            });
        }

        var toggleOpenBtn = document.getElementById('bk-admin-toggle-comments');
        if (toggleOpenBtn && IS_ADMIN) {
            toggleOpenBtn.addEventListener('click', function(){
                toggleOpenBtn.disabled = true;
                postAjax('ppb_elibrary_admin_moderate_comment', { mod_action: 'toggle_comments_open', item_id: ITEM_ID }, true)
                    .then(function(res){
                        if (res && res.success && res.data) {
                            showToast(res.data.message);
                            toggleOpenBtn.textContent = res.data.comments_open ? '🔒 Tutup Komentar' : '🔓 Buka Komentar';
                        }
                    }).finally(function(){ toggleOpenBtn.disabled = false; });
            });
        }
    })();
    </script>
    <?php
    return ob_get_clean();
}
}

/* ========================================================================== */
/* 9. DASHBOARD WP ADMIN (shadcn/ui · 5 TAB & EDITOR LENGKAP)                 */
/* ========================================================================== */

if (!function_exists('ppb_render_elibrary_admin_page')) {
function ppb_render_elibrary_admin_page() {
    if (!current_user_can('edit_posts')) {
        wp_die('Anda tidak memiliki izin mengakses halaman ini.');
    }

    if (function_exists('ppb_admin_enqueue_media_assets')) {
        ppb_admin_enqueue_media_assets();
    } elseif (function_exists('wp_enqueue_media')) {
        wp_enqueue_media();
    }

    global $wpdb;
    $cats           = ppb_get_elibrary_categories();
    $items_table    = ppb_elibrary_items_table();
    $comments_table = ppb_elibrary_comments_table();
    $react_table    = ppb_elibrary_reactions_table();
    $block_table    = ppb_elibrary_blocked_ips_table();

    $notice      = '';
    $notice_type = 'success';
    $xl_notice   = function_exists('ppb_excel_handle_inline_upload') ? ppb_excel_handle_inline_upload('elibrary') : '';
    $force_tab   = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : '';

    // ----------------------------------------------------------------------
    // A. PROSES AKSI POST ADMIN
    // ----------------------------------------------------------------------
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && check_admin_referer('ppb_elibrary_admin_nonce', 'ppb_elibrary_nonce')) {
        $now = current_time('mysql');

        // 1. Simpan Item Tunggal (Baru / Edit)
        if (isset($_POST['ppb_save_elib_item']) && isset($_POST['item']) && is_array($_POST['item'])) {
            $raw = wp_unslash($_POST['item']);
            $raw['comments_open'] = !empty($raw['comments_open']) ? 1 : 0;
            $saved = ppb_elibrary_upsert_item($raw);
            if (is_wp_error($saved)) {
                $notice      = $saved->get_error_message();
                $notice_type = 'error';
            } else {
                $notice    = 'Koleksi E-Library berhasil disimpan ke database!';
                $force_tab = 'katalog';
            }
        }

        // 2. Hapus Item dari Katalog
        if (isset($_POST['ppb_delete_elib_item']) && !empty($_POST['delete_item_id'])) {
            $del_id = (int) $_POST['delete_item_id'];
            if (ppb_elibrary_delete_item($del_id)) {
                $notice = 'Koleksi #' . $del_id . ' beserta komentarnya telah dihapus.';
            } else {
                $notice      = 'Gagal menghapus koleksi.';
                $notice_type = 'error';
            }
            $force_tab = 'katalog';
        }

        // 3. Reset Katalog & Tautan ke Default
        if (isset($_POST['ppb_reset_elib_defaults'])) {
            ppb_elibrary_replace_all_items(ppb_get_elibrary_default_items());
            delete_option('ppb_elibrary_portal_links');
            $notice    = 'Katalog E-Library dan kartu tautan portal telah dikembalikan ke 9 koleksi awal (ELB-01 s.d. ELB-09).';
            $force_tab = 'katalog';
        }

        // 4. Moderasi Komentar (Tunggal)
        if (isset($_POST['ppb_elib_comment_action']) && !empty($_POST['comment_id'])) {
            $cact = sanitize_key(wp_unslash($_POST['ppb_elib_comment_action']));
            $cid  = (int) $_POST['comment_id'];
            $crow = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$comments_table} WHERE id = %d LIMIT 1", $cid));
            if ($crow) {
                $c_item = (int) $crow->item_id;
                if ($cact === 'approve') {
                    $wpdb->update($comments_table, array('status' => 'approved', 'reports_count' => 0, 'flag_reason' => '', 'updated_at' => $now), array('id' => $cid));
                    $notice = 'Komentar #' . $cid . ' disetujui dan tampil di publik.';
                } elseif ($cact === 'hide') {
                    $wpdb->update($comments_table, array('status' => 'hidden', 'updated_at' => $now), array('id' => $cid));
                    $notice = 'Komentar #' . $cid . ' disembunyikan.';
                } elseif ($cact === 'spam') {
                    $wpdb->update($comments_table, array('status' => 'spam', 'updated_at' => $now), array('id' => $cid));
                    $notice = 'Komentar #' . $cid . ' ditandai sebagai Spam.';
                } elseif ($cact === 'pin') {
                    $wpdb->update($comments_table, array('is_pinned' => 1, 'updated_at' => $now), array('id' => $cid));
                    $notice = 'Komentar #' . $cid . ' disematkan.';
                } elseif ($cact === 'unpin') {
                    $wpdb->update($comments_table, array('is_pinned' => 0, 'updated_at' => $now), array('id' => $cid));
                    $notice = 'Sematan komentar #' . $cid . ' dilepas.';
                } elseif ($cact === 'block_ip' && empty($crow->is_admin_reply) && !empty($crow->ip_hash)) {
                    ppb_elibrary_block_ip((string) $crow->ip_hash, (string) $crow->ip_masked, 'Diblokir dari komentar #' . $cid);
                    $wpdb->update($comments_table, array('status' => 'spam', 'updated_at' => $now), array('id' => $cid));
                    $notice = 'IP ' . esc_html((string) $crow->ip_masked) . ' diblokir & komentar dipindahkan ke Spam.';
                } elseif ($cact === 'delete') {
                    $child_ids = $wpdb->get_col($wpdb->prepare("SELECT id FROM {$comments_table} WHERE parent_id = %d", $cid));
                    $del_ids   = array_merge(array($cid), array_map('intval', (array) $child_ids));
                    $ph        = implode(',', array_fill(0, count($del_ids), '%d'));
                    $wpdb->query($wpdb->prepare("DELETE FROM {$react_table} WHERE target_type IN ('comment_like','comment_report') AND target_id IN ({$ph})", $del_ids));
                    $wpdb->query($wpdb->prepare("DELETE FROM {$comments_table} WHERE id IN ({$ph})", $del_ids));
                    $notice = 'Komentar #' . $cid . ' dihapus permanen.';
                }
                ppb_elibrary_recount_item_comments($c_item);
            }
            $force_tab = 'komentar';
        }

        // 5. Balas Komentar sebagai Admin dari WP Admin
        if (isset($_POST['ppb_elib_comment_admin_reply']) && !empty($_POST['reply_comment_id'])) {
            $rcid  = (int) $_POST['reply_comment_id'];
            $rtext = isset($_POST['reply_content']) ? trim(sanitize_textarea_field(wp_unslash($_POST['reply_content']))) : '';
            $crow  = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$comments_table} WHERE id = %d LIMIT 1", $rcid));
            if ($crow && $rtext !== '') {
                $u       = wp_get_current_user();
                $ip_info = ppb_elibrary_get_client_ip_info();
                $pid     = ((int) $crow->parent_id > 0) ? (int) $crow->parent_id : $rcid;
                $wpdb->insert($comments_table, array(
                    'item_id'        => (int) $crow->item_id,
                    'parent_id'      => $pid,
                    'user_id'        => (int) $u->ID,
                    'is_admin_reply' => 1,
                    'author_name'    => !empty($u->display_name) ? $u->display_name : 'Admin Prodi BK',
                    'author_role'    => 'admin',
                    'author_email'   => (string) $u->user_email,
                    'content'        => $rtext,
                    'status'         => 'approved',
                    'is_pinned'      => 0,
                    'likes_count'    => 0,
                    'reports_count'  => 0,
                    'flag_reason'    => '',
                    'ip_hash'        => $ip_info['ip_hash'],
                    'ip_masked'      => $ip_info['ip_masked'],
                    'user_agent'     => 'WP-Admin-Reply',
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ));
                ppb_elibrary_recount_item_comments((int) $crow->item_id);
                $notice = 'Balasan resmi Admin berhasil diterbitkan.';
            }
            $force_tab = 'komentar';
        }

        // 6. Bulk Action Komentar
        if (isset($_POST['ppb_elib_comment_bulk_apply']) && !empty($_POST['bulk_comment_ids']) && is_array($_POST['bulk_comment_ids'])) {
            $bact = isset($_POST['bulk_comment_action']) ? sanitize_key(wp_unslash($_POST['bulk_comment_action'])) : '';
            $bids = array_filter(array_map('intval', wp_unslash($_POST['bulk_comment_ids'])));
            if (!empty($bids) && in_array($bact, array('approve', 'hide', 'spam', 'delete'), true)) {
                $ph = implode(',', array_fill(0, count($bids), '%d'));
                $touched_items = $wpdb->get_col($wpdb->prepare("SELECT DISTINCT item_id FROM {$comments_table} WHERE id IN ({$ph})", $bids));
                if ($bact === 'delete') {
                    $wpdb->query($wpdb->prepare("DELETE FROM {$react_table} WHERE target_type IN ('comment_like','comment_report') AND target_id IN ({$ph})", $bids));
                    $wpdb->query($wpdb->prepare("DELETE FROM {$comments_table} WHERE parent_id IN ({$ph}) OR id IN ({$ph})", array_merge($bids, $bids)));
                } else {
                    $status_map = array('approve' => 'approved', 'hide' => 'hidden', 'spam' => 'spam');
                    $st_val     = $status_map[$bact];
                    $wpdb->query($wpdb->prepare("UPDATE {$comments_table} SET status = %s, updated_at = %s WHERE id IN ({$ph})", array_merge(array($st_val, $now), $bids)));
                }
                foreach ((array) $touched_items as $tid) {
                    ppb_elibrary_recount_item_comments((int) $tid);
                }
                $notice = count($bids) . ' komentar berhasil diproses (' . $bact . ').';
            }
            $force_tab = 'komentar';
        }

        // 7. Kurasi Usulan Karya Publik (6 Tipe)
        if (isset($_POST['ppb_elib_mod_action'])) {
            $act    = sanitize_key(wp_unslash($_POST['ppb_elib_mod_action']));
            $ticket = isset($_POST['sub_ticket']) ? sanitize_text_field(wp_unslash($_POST['sub_ticket'])) : '';
            $subs   = ppb_get_elibrary_submissions();

            foreach ($subs as $k => $sub) {
                if (isset($sub['ticket']) && $sub['ticket'] === $ticket) {
                    if ($act === 'approve') {
                        $cslug = !empty($sub['category_slug']) && isset($cats[$sub['category_slug']]) ? $sub['category_slug'] : 'modul';
                        $kode  = ppb_elibrary_next_kode();
                        $new_id = ppb_elibrary_upsert_item(array(
                            'kode'           => $kode,
                            'category'       => $cslug,
                            'cat_label'      => $sub['category'] ?: $cats[$cslug]['full_label'],
                            'title'          => $sub['title'],
                            'authors'        => $sub['author'],
                            'year'           => date('Y'),
                            'format'         => $cats[$cslug]['default_format'],
                            'summary'        => !empty($sub['notes']) ? $sub['notes'] : 'Karya terkurasi melalui pengajuan repositori E-Library Prodi BK FIP UNM.',
                            'content'        => !empty($sub['article_draft']) ? $sub['article_draft'] : '',
                            'file_url'       => $sub['file_url'] ?? '',
                            'video_url'      => $sub['video_url'] ?? '',
                            'video_duration' => $sub['video_duration'] ?? '',
                            'status'         => 'publish',
                            'comments_open'  => 1,
                        ));
                        if (!is_wp_error($new_id)) {
                            $subs[$k]['status']         = 'approved';
                            $subs[$k]['published_kode'] = $kode;
                            $subs[$k]['published_id']   = (int) $new_id;
                            update_option('ppb_elibrary_submissions', array_values($subs), false);
                            delete_transient('ppb_elib_admin_alerts_v2');
                            $notice = 'Usulan <strong>' . esc_html($ticket) . '</strong> disetujui &amp; diterbitkan sebagai <strong>' . esc_html($kode) . '</strong>.';
                        }
                    } elseif ($act === 'delete') {
                        unset($subs[$k]);
                        update_option('ppb_elibrary_submissions', array_values($subs), false);
                        delete_transient('ppb_elib_admin_alerts_v2');
                        $notice = 'Usulan <strong>' . esc_html($ticket) . '</strong> dihapus dari antrean.';
                    }
                    break;
                }
            }
            $force_tab = 'antrean';
        }

        // 8. Simpan 3 Kartu Tautan Portal
        if (isset($_POST['ppb_save_elib_links'])) {
            $raw_links   = isset($_POST['elib_links']) && is_array($_POST['elib_links']) ? wp_unslash($_POST['elib_links']) : array();
            $clean_links = array();
            foreach ($raw_links as $lk) {
                if (empty($lk['title'])) {
                    continue;
                }
                $clean_href = function_exists('ppb_clean_document_url')
                    ? (ppb_clean_document_url($lk['href'] ?? '') ?: '#')
                    : esc_url_raw($lk['href'] ?? '#');
                $clean_links[] = array(
                    'badge' => sanitize_text_field($lk['badge'] ?? 'REPOSITORI'),
                    'title' => sanitize_text_field($lk['title'] ?? ''),
                    'sub'   => sanitize_text_field($lk['sub'] ?? ''),
                    'cta'   => sanitize_text_field($lk['cta'] ?? 'Buka Tautan ↗'),
                    'href'  => $clean_href,
                );
            }
            if (!empty($clean_links)) {
                update_option('ppb_elibrary_portal_links', $clean_links, false);
                $notice = 'Kartu tautan portal &amp; jurnal E-Library berhasil diperbarui.';
            }
            $force_tab = 'tautan';
        }

        // 9. Simpan Pengaturan Keamanan & Moderasi
        if (isset($_POST['ppb_save_elib_settings']) && isset($_POST['elib_settings']) && is_array($_POST['elib_settings'])) {
            $raw_set = wp_unslash($_POST['elib_settings']);
            $new_set = array(
                'moderation_mode'         => sanitize_key($raw_set['moderation_mode'] ?? 'hybrid'),
                'block_external_links'    => !empty($raw_set['block_external_links']) ? 1 : 0,
                'auto_quarantine_reports' => max(1, min(20, (int) ($raw_set['auto_quarantine_reports'] ?? 3))),
                'rate_limit_comments'     => max(1, min(30, (int) ($raw_set['rate_limit_comments'] ?? 5))),
                'max_comment_length'      => max(200, min(5000, (int) ($raw_set['max_comment_length'] ?? 1500))),
                'allow_submissions'       => !empty($raw_set['allow_submissions']) ? 1 : 0,
                'blocked_words'           => sanitize_textarea_field((string) ($raw_set['blocked_words'] ?? '')),
            );
            update_option('ppb_elibrary_settings', $new_set, false);
            $notice    = 'Pengaturan keamanan &amp; moderasi E-Library berhasil disimpan.';
            $force_tab = 'keamanan';
        }

        // 10. Buka Blokir IP
        if (isset($_POST['ppb_elib_unblock_ip']) && !empty($_POST['block_id'])) {
            ppb_elibrary_unblock_ip((int) $_POST['block_id']);
            $notice    = 'Pemblokiran IP telah dibuka.';
            $force_tab = 'keamanan';
        }
    }

    // ----------------------------------------------------------------------
    // B. CEK MODE ADD / EDIT KOLEKSI KHUSUS (DEDICATED FORM VIEW)
    // ----------------------------------------------------------------------
    $view_action = isset($_GET['action']) ? sanitize_key(wp_unslash($_GET['action'])) : '';
    if (in_array($view_action, array('new', 'edit'), true)) {
        $edit_id = isset($_GET['item_id']) ? (int) $_GET['item_id'] : 0;
        $editing = ($view_action === 'edit' && $edit_id > 0) ? ppb_get_elibrary_item_by_id($edit_id) : null;
        if ($view_action === 'edit' && !$editing) {
            echo '<div class="wrap ppb-sc-wrap"><div class="notice notice-error"><p>Koleksi tidak ditemukan.</p></div><p><a href="' . esc_url(admin_url('admin.php?page=ppb-elibrary-manager')) . '" class="ppb-sc-btn ppb-sc-btn-outline">← Kembali</a></p></div>';
            return;
        }
        $form_item = $editing ?: array(
            'id'             => 0,
            'kode'           => ppb_elibrary_next_kode(),
            'slug'           => '',
            'category'       => 'artikel',
            'cat_label'      => 'Artikel Ilmiah & Edukasi',
            'title'          => '',
            'authors'        => 'Tim Dosen BK FIP UNM',
            'year'           => date('Y'),
            'format'         => 'ARTIKEL',
            'meta'           => '',
            'summary'        => '',
            'content'        => '',
            'file_url'       => '',
            'video_url'      => '',
            'video_duration' => '',
            'cover_url'      => '',
            'tags'           => '',
            'comments_open'  => 1,
            'status'         => 'publish',
        );
        ?>
        <div class="wrap ppb-sc-wrap">
            <div class="ppb-sc-page-header">
                <div style="max-width:740px;">
                    <span class="ppb-sc-page-kicker"><?php echo $editing ? 'Edit Koleksi #' . (int) $form_item['id'] : 'Tambah Koleksi Baru'; ?></span>
                    <h1 class="ppb-sc-page-title">
                        <?php echo $editing ? '✏️ Edit: ' . esc_html($form_item['title']) : '➕ Tambah Artikel, Modul, atau Video Pembelajaran'; ?>
                    </h1>
                    <p class="ppb-sc-page-desc">Lengkapi detail metadata, tautan dokumen/video, serta isi artikel lengkap untuk ditayangkan di halaman khusus E-Library.</p>
                </div>
                <div class="ppb-sc-page-actions">
                    <a href="<?php echo esc_url(admin_url('admin.php?page=ppb-elibrary-manager')); ?>" class="ppb-sc-btn ppb-sc-btn-outline">← Kembali ke Katalog</a>
                    <?php if ($editing) : ?>
                        <a href="<?php echo esc_url($form_item['url']); ?>" target="_blank" class="ppb-sc-btn ppb-sc-btn-gold">↗ Lihat Halaman Detail</a>
                    <?php endif; ?>
                </div>
            </div>

            <form method="post" action="<?php echo esc_url(admin_url('admin.php?page=ppb-elibrary-manager')); ?>" class="ppb-sc-card">
                <?php wp_nonce_field('ppb_elibrary_admin_nonce', 'ppb_elibrary_nonce'); ?>
                <input type="hidden" name="item[id]" value="<?php echo (int) $form_item['id']; ?>">

                <div class="ppb-sc-card-body ppb-sc-stack">
                    <div class="ppb-sc-grid-4">
                        <div class="ppb-sc-field">
                            <label class="ppb-sc-field-label">Kode Koleksi *</label>
                            <input type="text" name="item[kode]" value="<?php echo esc_attr($form_item['kode']); ?>" class="ppb-sc-input ppb-sc-mono" required>
                        </div>
                        <div class="ppb-sc-field">
                            <label class="ppb-sc-field-label">Kategori Koleksi (6 Tipe) *</label>
                            <select name="item[category]" id="ppb-edit-cat" class="ppb-sc-select">
                                <?php foreach ($cats as $ck => $cm) : ?>
                                    <option value="<?php echo esc_attr($ck); ?>" <?php selected($form_item['category'], $ck); ?>><?php echo esc_html($cm['icon'] . ' ' . $cm['full_label']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="ppb-sc-field">
                            <label class="ppb-sc-field-label">Label Badge Kustom</label>
                            <input type="text" name="item[cat_label]" value="<?php echo esc_attr($form_item['cat_label']); ?>" class="ppb-sc-input" placeholder="Mis: Artikel Edukasi BK">
                        </div>
                        <div class="ppb-sc-field">
                            <label class="ppb-sc-field-label">Status Publikasi</label>
                            <select name="item[status]" class="ppb-sc-select">
                                <option value="publish" <?php selected($form_item['status'], 'publish'); ?>>Terbit (Publik)</option>
                                <option value="draft" <?php selected($form_item['status'], 'draft'); ?>>Draft (Tersembunyi)</option>
                            </select>
                        </div>
                    </div>

                    <div class="ppb-sc-grid-2">
                        <div class="ppb-sc-field">
                            <label class="ppb-sc-field-label">Judul Koleksi / Artikel / Video *</label>
                            <input type="text" name="item[title]" value="<?php echo esc_attr($form_item['title']); ?>" class="ppb-sc-input" style="font-weight:600;" required placeholder="Judul lengkap koleksi...">
                        </div>
                        <div class="ppb-sc-field">
                            <label class="ppb-sc-field-label">Slug URL Permanen (Opsional — otomatis jika kosong)</label>
                            <input type="text" name="item[slug]" value="<?php echo esc_attr($form_item['slug']); ?>" class="ppb-sc-input ppb-sc-mono" placeholder="elb-10-judul-koleksi">
                        </div>
                    </div>

                    <div class="ppb-sc-grid-4">
                        <div class="ppb-sc-field">
                            <label class="ppb-sc-field-label">Penyusun / Penulis (Sitasi APA)</label>
                            <input type="text" name="item[authors]" value="<?php echo esc_attr($form_item['authors']); ?>" class="ppb-sc-input">
                        </div>
                        <div class="ppb-sc-field">
                            <label class="ppb-sc-field-label">Tahun Terbit</label>
                            <input type="text" name="item[year]" value="<?php echo esc_attr($form_item['year']); ?>" class="ppb-sc-input">
                        </div>
                        <div class="ppb-sc-field">
                            <label class="ppb-sc-field-label">Format (PDF / ARTIKEL / VIDEO / PPT)</label>
                            <input type="text" name="item[format]" value="<?php echo esc_attr($form_item['format']); ?>" class="ppb-sc-input">
                        </div>
                        <div class="ppb-sc-field">
                            <label class="ppb-sc-field-label">Spesifikasi Ringkas</label>
                            <input type="text" name="item[meta]" value="<?php echo esc_attr($form_item['meta']); ?>" class="ppb-sc-input" placeholder="64 Hlm · PDF 3.2 MB / 12:40 Menit">
                        </div>
                    </div>

                    <div class="ppb-sc-subcard ppb-sc-stack">
                        <strong style="font-size:13.5px;color:var(--shadcn-primary);">🎬 Media Video Pembelajaran &amp; Lampiran Dokumen</strong>
                        <div class="ppb-sc-grid-3">
                            <div class="ppb-sc-field" style="grid-column: span 2;">
                                <label class="ppb-sc-field-label">URL Video Pembelajaran (YouTube / Vimeo / Google Drive)</label>
                                <input type="url" name="item[video_url]" value="<?php echo esc_attr($form_item['video_url']); ?>" class="ppb-sc-input" placeholder="https://www.youtube.com/watch?v=... atau https://drive.google.com/file/d/...">
                                <p class="ppb-sc-hint">Video YouTube otomatis memunculkan thumbnail &amp; player 16:9 aman (youtube-nocookie).</p>
                            </div>
                            <div class="ppb-sc-field">
                                <label class="ppb-sc-field-label">Durasi Video</label>
                                <input type="text" name="item[video_duration]" value="<?php echo esc_attr($form_item['video_duration']); ?>" class="ppb-sc-input" placeholder="Contoh: 14:20">
                            </div>
                        </div>

                        <div class="ppb-sc-grid-2">
                            <div class="ppb-sc-field">
                                <label class="ppb-sc-field-label" for="elib_edit_file_url">URL / Upload Berkas Dokumen (PDF / Slide / Audio / OJS)</label>
                                <?php if (function_exists('ppb_render_media_url_control')) : ?>
                                    <?php ppb_render_media_url_control(array(
                                        'id'             => 'elib_edit_file_url',
                                        'name'           => 'item[file_url]',
                                        'value'          => $form_item['file_url'],
                                        'allow_relative' => true,
                                        'placeholder'    => 'https://drive.google.com/... atau upload berkas',
                                        'title'          => 'Pilih / Upload Berkas E-Library',
                                        'btn_label'      => '📁 Upload / Pilih File',
                                    )); ?>
                                <?php else : ?>
                                    <input type="text" id="elib_edit_file_url" name="item[file_url]" value="<?php echo esc_attr($form_item['file_url']); ?>" class="ppb-sc-input">
                                <?php endif; ?>
                            </div>
                            <div class="ppb-sc-field">
                                <label class="ppb-sc-field-label" for="elib_edit_cover_url">URL / Upload Gambar Cover (Opsional)</label>
                                <?php if (function_exists('ppb_render_media_url_control')) : ?>
                                    <?php ppb_render_media_url_control(array(
                                        'id'             => 'elib_edit_cover_url',
                                        'name'           => 'item[cover_url]',
                                        'value'          => $form_item['cover_url'],
                                        'allow_relative' => true,
                                        'library'        => 'image',
                                        'placeholder'    => 'https://... atau pilih gambar cover',
                                        'title'          => 'Pilih / Upload Gambar Cover Koleksi',
                                        'btn_label'      => '🖼️ Pilih Gambar',
                                    )); ?>
                                <?php else : ?>
                                    <input type="text" id="elib_edit_cover_url" name="item[cover_url]" value="<?php echo esc_attr($form_item['cover_url']); ?>" class="ppb-sc-input">
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="ppb-sc-grid-2">
                        <div class="ppb-sc-field">
                            <label class="ppb-sc-field-label">Tag Topik (pisahkan dengan koma)</label>
                            <input type="text" name="item[tags]" value="<?php echo esc_attr($form_item['tags']); ?>" class="ppb-sc-input" placeholder="CBT, Konseling Karir, Kesehatan Mental">
                        </div>
                        <div class="ppb-sc-field">
                            <label class="ppb-sc-field-label">Interaktivitas Diskusi</label>
                            <label class="ppb-sc-switch-row">
                                <span class="ppb-sc-switch">
                                    <input type="checkbox" name="item[comments_open]" value="1" <?php checked(!empty($form_item['comments_open'])); ?>>
                                    <span class="ppb-sc-switch-track"></span>
                                </span>
                                <span>
                                    <span class="ppb-sc-switch-label" style="display:block;">Buka Kolom Komentar Pengunjung</span>
                                    <span class="ppb-sc-hint">Jika dimatikan, pengunjung hanya bisa membaca &amp; melihat diskusi lama tanpa menambah komentar baru.</span>
                                </span>
                            </label>
                        </div>
                    </div>

                    <div class="ppb-sc-field">
                        <label class="ppb-sc-field-label">Ringkasan / Abstrak Singkat (tampil di kartu katalog &amp; hero)</label>
                        <textarea name="item[summary]" rows="3" class="ppb-sc-textarea" placeholder="Ringkasan padat materi untuk pratinjau katalog &amp; meta deskripsi WhatsApp..."><?php echo esc_textarea($form_item['summary']); ?></textarea>
                    </div>

                    <div class="ppb-sc-field">
                        <label class="ppb-sc-field-label">Isi Artikel Lengkap / Catatan Pembelajaran / Panduan Praktikum</label>
                        <p class="ppb-sc-hint" style="margin-bottom:6px;">Wajib diisi untuk tipe <strong>Artikel</strong>, dan sangat disarankan untuk panduan observasi pada tipe <strong>Video</strong> maupun pengantar <strong>Modul</strong>.</p>
                        <?php
                        wp_editor((string) $form_item['content'], 'ppb_elib_content_editor', array(
                            'textarea_name' => 'item[content]',
                            'media_buttons' => true,
                            'textarea_rows' => 13,
                            'teeny'         => false,
                        ));
                        ?>
                    </div>
                </div>

                <div class="ppb-sc-sticky-bar">
                    <a href="<?php echo esc_url(admin_url('admin.php?page=ppb-elibrary-manager')); ?>" class="ppb-sc-btn ppb-sc-btn-outline">Batal</a>
                    <button type="submit" name="ppb_save_elib_item" class="ppb-sc-btn ppb-sc-btn-primary">💾 Simpan Koleksi E-Library</button>
                </div>
            </form>
        </div>
        <?php
        return;
    }

    // ----------------------------------------------------------------------
    // C. DATA UNTUK 5 TAB UTAMA DASHBOARD ADMIN
    // ----------------------------------------------------------------------
    $items      = ppb_get_elibrary_items(array('include_draft' => true, 'orderby' => 'id_asc'));
    $links      = ppb_get_elibrary_portal_links();
    $subs       = ppb_get_elibrary_submissions();
    $settings   = ppb_get_elibrary_settings();
    $alerts     = ppb_elibrary_get_admin_alert_counts();

    $total_views = 0;
    $total_likes = 0;
    $r_sum_all   = 0;
    $r_cnt_all   = 0;
    $item_titles = array();
    foreach ($items as $it) {
        $total_views += (int) $it['views_count'];
        $total_likes += (int) $it['likes_count'];
        $r_sum_all   += (int) $it['rating_sum'];
        $r_cnt_all   += (int) $it['rating_count'];
        $item_titles[(int) $it['id']] = $it['kode'] . ' — ' . $it['title'];
    }
    $avg_rating_global = $r_cnt_all > 0 ? number_format($r_sum_all / $r_cnt_all, 1) : '—';

    // Filter Tab Komentar
    $cmt_status_filter = isset($_GET['cmt_status']) ? sanitize_key(wp_unslash($_GET['cmt_status'])) : 'attention';
    $cmt_item_filter   = isset($_GET['cmt_item']) ? (int) $_GET['cmt_item'] : 0;
    $cmt_search        = isset($_GET['cmt_q']) ? sanitize_text_field(wp_unslash($_GET['cmt_q'])) : '';

    $cmt_where  = array('1=1');
    $cmt_params = array();
    if ($cmt_status_filter === 'attention') {
        $cmt_where[] = "(status = 'pending' OR (status = 'approved' AND reports_count > 0))";
    } elseif (in_array($cmt_status_filter, array('approved', 'pending', 'hidden', 'spam'), true)) {
        $cmt_where[]  = 'status = %s';
        $cmt_params[] = $cmt_status_filter;
    }
    if ($cmt_item_filter > 0) {
        $cmt_where[]  = 'item_id = %d';
        $cmt_params[] = $cmt_item_filter;
    }
    if ($cmt_search !== '') {
        $like         = '%' . $wpdb->esc_like($cmt_search) . '%';
        $cmt_where[]  = '(author_name LIKE %s OR content LIKE %s OR flag_reason LIKE %s OR ip_masked LIKE %s)';
        $cmt_params[] = $like;
        $cmt_params[] = $like;
        $cmt_params[] = $like;
        $cmt_params[] = $like;
    }

    $cmt_sql = 'SELECT * FROM ' . $comments_table . ' WHERE ' . implode(' AND ', $cmt_where) . ' ORDER BY created_at DESC LIMIT 120';
    $admin_comments = !empty($cmt_params) ? $wpdb->get_results($wpdb->prepare($cmt_sql, $cmt_params)) : $wpdb->get_results($cmt_sql);

    $cmt_counts_by_status = array(
        'attention' => (int) $alerts['attention_comments'],
        'pending'   => (int) $alerts['pending_comments'],
        'approved'  => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$comments_table} WHERE status = 'approved'"),
        'hidden'    => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$comments_table} WHERE status = 'hidden'"),
        'spam'      => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$comments_table} WHERE status = 'spam'"),
        'all'       => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$comments_table}"),
    );

    $blocked_ips = $wpdb->get_results("SELECT * FROM {$block_table} ORDER BY created_at DESC");

    if ($force_tab === '' && !empty($_GET['cmt_status'])) {
        $force_tab = 'komentar';
    }
    $active_tab = $force_tab !== '' ? $force_tab : 'katalog';
    ?>
    <div class="wrap ppb-sc-wrap">
        <div class="ppb-sc-page-header">
            <div style="max-width:760px;">
                <span class="ppb-sc-page-kicker">Repositori Digital &amp; Ruang Diskusi Prodi BK</span>
                <h1 class="ppb-sc-page-title">📚 Pengelolaan E-Library, Multimedia &amp; Moderasi Komentar</h1>
                <p class="ppb-sc-page-desc">Kelola katalog 6 tipe koleksi (Artikel, Modul, Pedoman, Asesmen, Video Pembelajaran, Media), moderasi diskusi pengunjung dari bahaya spam/tautan, serta kurasi usulan karya sivitas.</p>
            </div>
            <div class="ppb-sc-page-actions">
                <a href="<?php echo esc_url(admin_url('admin.php?page=ppb-elibrary-manager&action=new')); ?>" class="ppb-sc-btn ppb-sc-btn-primary">➕ Tambah Koleksi Baru</a>
                <a href="<?php echo esc_url(home_url('/e-library/')); ?>" target="_blank" class="ppb-sc-btn ppb-sc-btn-gold">↗ Lihat Halaman E-Library</a>
                <a href="<?php echo esc_url(admin_url('admin.php?page=ppb-portal-hub')); ?>" class="ppb-sc-btn ppb-sc-btn-ghost">← Pusat Kendali</a>
            </div>
        </div>

        <?php echo $xl_notice; ?>
        <?php if ($notice) : ?>
            <div class="notice notice-<?php echo esc_attr($notice_type); ?> is-dismissible"><p><?php echo wp_kses_post($notice); ?></p></div>
        <?php endif; ?>

        <!-- 4 KPI CARDS -->
        <div class="ppb-sc-kpi-grid">
            <div class="ppb-sc-kpi-card is-primary">
                <div class="ppb-sc-kpi-label">Total Koleksi E-Library</div>
                <div class="ppb-sc-kpi-value"><?php echo count($items); ?></div>
                <div class="ppb-sc-kpi-sub">6 tipe: Artikel, Modul, Video, Pedoman, Asesmen, Media</div>
            </div>
            <div class="ppb-sc-kpi-card">
                <div class="ppb-sc-kpi-label">Interaksi &amp; Apresiasi</div>
                <div class="ppb-sc-kpi-value"><?php echo number_format_i18n($total_views); ?></div>
                <div class="ppb-sc-kpi-sub"><?php echo (int) $total_likes; ?> Suka · Rating <?php echo esc_html($avg_rating_global); ?>/5 (<?php echo (int) $r_cnt_all; ?> ulasan)</div>
            </div>
            <div class="ppb-sc-kpi-card">
                <div class="ppb-sc-kpi-label">Moderasi Komentar</div>
                <div class="ppb-sc-kpi-value" style="color:<?php echo $alerts['attention_comments'] > 0 ? 'var(--shadcn-destructive)' : 'var(--shadcn-fg)'; ?>;"><?php echo (int) $alerts['attention_comments']; ?></div>
                <div class="ppb-sc-kpi-sub"><?php echo (int) $alerts['pending_comments']; ?> karantina · <?php echo (int) $alerts['reported_comments']; ?> dilaporkan</div>
            </div>
            <div class="ppb-sc-kpi-card">
                <div class="ppb-sc-kpi-label">Antrean Kurasi Karya</div>
                <div class="ppb-sc-kpi-value" style="color:<?php echo $alerts['pending_submissions'] > 0 ? '#d97706' : 'var(--shadcn-fg)'; ?>;"><?php echo (int) $alerts['pending_submissions']; ?></div>
                <div class="ppb-sc-kpi-sub">Total usulan masuk: <?php echo count($subs); ?></div>
            </div>
        </div>

        <!-- 5 TABS -->
        <div data-sc-tabs data-sc-persist="ppb_elib_admin_tab_v2" data-sc-force-tab="<?php echo esc_attr($force_tab); ?>">
            <div class="ppb-sc-tabs-list" role="tablist">
                <button type="button" class="ppb-sc-tab-trigger<?php echo $active_tab === 'katalog' ? ' is-active' : ''; ?>" data-sc-tab-trigger="katalog">
                    📖 Katalog Koleksi (<?php echo count($items); ?>)
                </button>
                <button type="button" class="ppb-sc-tab-trigger<?php echo $active_tab === 'komentar' ? ' is-active' : ''; ?>" data-sc-tab-trigger="komentar">
                    💬 Moderasi Komentar
                    <?php if ($alerts['attention_comments'] > 0) : ?>
                        <span class="ppb-sc-badge-destructive"><?php echo (int) $alerts['attention_comments']; ?></span>
                    <?php else : ?>
                        <span>(<?php echo (int) $cmt_counts_by_status['all']; ?>)</span>
                    <?php endif; ?>
                </button>
                <button type="button" class="ppb-sc-tab-trigger<?php echo $active_tab === 'antrean' ? ' is-active' : ''; ?>" data-sc-tab-trigger="antrean">
                    📥 Antrean Kurasi Karya
                    <?php if ($alerts['pending_submissions'] > 0) : ?>
                        <span class="ppb-sc-badge-warning"><?php echo (int) $alerts['pending_submissions']; ?></span>
                    <?php else : ?>
                        <span>(<?php echo count($subs); ?>)</span>
                    <?php endif; ?>
                </button>
                <button type="button" class="ppb-sc-tab-trigger<?php echo $active_tab === 'tautan' ? ' is-active' : ''; ?>" data-sc-tab-trigger="tautan">
                    🔗 Kartu Tautan Jurnal (<?php echo count($links); ?>)
                </button>
                <button type="button" class="ppb-sc-tab-trigger<?php echo $active_tab === 'keamanan' ? ' is-active' : ''; ?>" data-sc-tab-trigger="keamanan">
                    🛡️ Keamanan &amp; Moderasi
                </button>
            </div>

            <!-- TAB 1: KATALOG KOLEKSI -->
            <div class="ppb-sc-tab-panel<?php echo $active_tab === 'katalog' ? ' is-active' : ''; ?>" data-sc-tab-panel="katalog">
                <?php if (function_exists('ppb_excel_render_inline_widget')) { ppb_excel_render_inline_widget('elibrary'); } ?>

                <div class="ppb-sc-card">
                    <div class="ppb-sc-card-header">
                        <div>
                            <h2 class="ppb-sc-card-title">📖 Daftar Katalog Koleksi E-Library (<?php echo count($items); ?>)</h2>
                            <p class="ppb-sc-card-desc">Klik <strong>Edit</strong> untuk mengubah artikel lengkap, tautan video pembelajaran, dokumen PDF, atau pengaturan diskusi per item.</p>
                        </div>
                        <div style="display:flex;gap:8px;flex-wrap:wrap;">
                            <a href="<?php echo esc_url(admin_url('admin.php?page=ppb-elibrary-manager&action=new')); ?>" class="ppb-sc-btn ppb-sc-btn-primary ppb-sc-btn-sm">➕ Tambah Koleksi Baru</a>
                            <form method="post" style="display:inline;">
                                <?php wp_nonce_field('ppb_elibrary_admin_nonce', 'ppb_elibrary_nonce'); ?>
                                <button type="submit" name="ppb_reset_elib_defaults" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm" onclick="return confirm('Reset katalog E-Library ke 9 koleksi awal (ELB-01..ELB-09)? Semua komentar & reaksi akan ikut di-reset.');">↺ Reset Default</button>
                            </form>
                        </div>
                    </div>

                    <div class="ppb-sc-card-body ppb-sc-stack">
                        <div class="ppb-sc-toolbar" style="margin-bottom:0;">
                            <input type="search" class="ppb-sc-input" style="max-width:340px;" placeholder="Cari kode ELB, judul, penyusun, atau kategori..." data-sc-filter-input data-sc-filter-target="#ppb-elib-admin-table [data-sc-filter-item]" />
                            <span class="ppb-sc-muted">Menampilkan seluruh 6 tipe koleksi (Artikel, Modul, Pedoman, Asesmen, Video, Media).</span>
                        </div>

                        <div class="ppb-sc-table-wrap">
                            <table class="widefat striped" id="ppb-elib-admin-table" style="border:none;">
                                <thead>
                                    <tr>
                                        <th style="width:95px;">Kode</th>
                                        <th>Judul &amp; Penyusun</th>
                                        <th style="width:165px;">Kategori &amp; Format</th>
                                        <th style="width:170px;">Statistik Publik</th>
                                        <th style="width:125px;">Status</th>
                                        <th style="width:190px;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($items as $it) :
                                        $cmeta      = $cats[$it['category']] ?? $cats['modul'];
                                        $search_hay = strtolower($it['kode'] . ' ' . $it['title'] . ' ' . $it['authors'] . ' ' . $it['cat_label']);
                                        $has_media  = ($it['file_url'] !== '' || $it['video_url'] !== '' || trim(wp_strip_all_tags($it['content'])) !== '');
                                    ?>
                                        <tr data-sc-filter-item data-sc-filter-text="<?php echo esc_attr($search_hay); ?>">
                                            <td><code class="ppb-sc-mono" style="font-weight:700;color:var(--shadcn-primary);"><?php echo esc_html($it['kode']); ?></code></td>
                                            <td>
                                                <strong style="font-size:13.5px;display:block;margin-bottom:2px;"><?php echo esc_html($it['title']); ?></strong>
                                                <span class="ppb-sc-muted" style="font-size:12px;"><?php echo esc_html($it['authors']); ?> · <?php echo esc_html($it['year']); ?></span>
                                            </td>
                                            <td>
                                                <span class="ppb-sc-badge-info"><?php echo esc_html($cmeta['icon'] . ' ' . $cmeta['label']); ?></span>
                                                <span class="ppb-sc-badge-secondary"><?php echo esc_html($it['format']); ?></span>
                                            </td>
                                            <td style="font-size:12px;font-variant-numeric:tabular-nums;">
                                                👁 <?php echo (int) $it['views_count']; ?> · ❤️ <?php echo (int) $it['likes_count']; ?> · 💬 <?php echo (int) $it['comments_count']; ?><br>
                                                <span class="ppb-sc-muted">⭐ <?php echo (int) $it['rating_count'] > 0 ? esc_html(number_format((float) $it['rating_avg'], 1) . ' (' . $it['rating_count'] . ')') : 'Belum dirating'; ?></span>
                                            </td>
                                            <td>
                                                <?php if ($it['status'] === 'publish') : ?>
                                                    <span class="ppb-sc-badge-success">✓ Terbit</span>
                                                <?php else : ?>
                                                    <span class="ppb-sc-badge-warning">Draft</span>
                                                <?php endif; ?>
                                                <?php if (!$has_media) : ?>
                                                    <div style="margin-top:4px;"><span class="ppb-sc-badge-warning">⚠️ Belum ada isi/file</span></div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                                                    <a href="<?php echo esc_url(admin_url('admin.php?page=ppb-elibrary-manager&action=edit&item_id=' . (int) $it['id'])); ?>" class="ppb-sc-btn ppb-sc-btn-sm ppb-sc-btn-primary">✏️ Edit</a>
                                                    <a href="<?php echo esc_url($it['url']); ?>" target="_blank" class="ppb-sc-btn ppb-sc-btn-sm ppb-sc-btn-outline" title="Buka Halaman Detail">↗</a>
                                                    <form method="post" style="display:inline;" onsubmit="return confirm('Hapus koleksi <?php echo esc_attr($it['kode']); ?> beserta semua komentarnya?');">
                                                        <?php wp_nonce_field('ppb_elibrary_admin_nonce', 'ppb_elibrary_nonce'); ?>
                                                        <input type="hidden" name="delete_item_id" value="<?php echo (int) $it['id']; ?>">
                                                        <button type="submit" name="ppb_delete_elib_item" value="1" class="ppb-sc-btn ppb-sc-btn-sm ppb-sc-btn-danger">🗑️</button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 2: MODERASI KOMENTAR -->
            <div class="ppb-sc-tab-panel<?php echo $active_tab === 'komentar' ? ' is-active' : ''; ?>" data-sc-tab-panel="komentar">
                <div class="ppb-sc-card">
                    <div class="ppb-sc-card-header">
                        <div>
                            <h2 class="ppb-sc-card-title">💬 Moderasi Komentar &amp; Diskusi Pengunjung</h2>
                            <p class="ppb-sc-card-desc">Tinjau komentar yang terkarantina otomatis oleh Auto-Guard (kata terlarang/tautan), dilaporkan pengunjung, atau balas diskusi dengan lencana resmi Admin.</p>
                        </div>
                    </div>

                    <div class="ppb-sc-card-body ppb-sc-stack">
                        <!-- Filter Status Komentar (GET form) -->
                        <div class="ppb-sc-toolbar" style="margin-bottom:0;">
                            <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                <?php
                                $status_pills = array(
                                    'attention' => '🚨 Perlu Tinjauan (' . $cmt_counts_by_status['attention'] . ')',
                                    'pending'   => '⏳ Karantina (' . $cmt_counts_by_status['pending'] . ')',
                                    'approved'  => '✓ Tayang (' . $cmt_counts_by_status['approved'] . ')',
                                    'hidden'    => '👁️‍🗨️ Disembunyikan (' . $cmt_counts_by_status['hidden'] . ')',
                                    'spam'      => '🚫 Spam (' . $cmt_counts_by_status['spam'] . ')',
                                    'all'       => 'Semua (' . $cmt_counts_by_status['all'] . ')',
                                );
                                foreach ($status_pills as $sk => $slbl) :
                                    $u_args = array('page' => 'ppb-elibrary-manager', 'tab' => 'komentar', 'cmt_status' => $sk);
                                    if ($cmt_item_filter > 0) $u_args['cmt_item'] = $cmt_item_filter;
                                    if ($cmt_search !== '') $u_args['cmt_q'] = $cmt_search;
                                    $is_cur = ($cmt_status_filter === $sk);
                                ?>
                                    <a href="<?php echo esc_url(add_query_arg($u_args, admin_url('admin.php'))); ?>" class="ppb-sc-btn ppb-sc-btn-sm <?php echo $is_cur ? 'ppb-sc-btn-primary' : 'ppb-sc-btn-outline'; ?>">
                                        <?php echo esc_html($slbl); ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>

                            <form method="get" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                                <input type="hidden" name="page" value="ppb-elibrary-manager">
                                <input type="hidden" name="tab" value="komentar">
                                <input type="hidden" name="cmt_status" value="<?php echo esc_attr($cmt_status_filter); ?>">
                                <select name="cmt_item" class="ppb-sc-select" style="width:220px;">
                                    <option value="0">Semua Koleksi</option>
                                    <?php foreach ($item_titles as $iid => $ititle) : ?>
                                        <option value="<?php echo (int) $iid; ?>" <?php selected($cmt_item_filter, $iid); ?>><?php echo esc_html(wp_trim_words($ititle, 8)); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="search" name="cmt_q" value="<?php echo esc_attr($cmt_search); ?>" class="ppb-sc-input" style="width:200px;" placeholder="Cari isi/nama/IP...">
                                <button type="submit" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm">Filter</button>
                            </form>
                        </div>

                        <?php if (empty($admin_comments)) : ?>
                            <div class="ppb-sc-empty-state">Tidak ada komentar pada filter status ini. 🎉</div>
                        <?php else : ?>
                            <form method="post" id="ppb-elib-cmt-bulk-form" style="display:flex;gap:8px;align-items:center;margin-bottom:4px;flex-wrap:wrap;">
                                <?php wp_nonce_field('ppb_elibrary_admin_nonce', 'ppb_elibrary_nonce'); ?>
                                <label style="display:inline-flex;align-items:center;gap:6px;font-size:12.5px;font-weight:600;margin-right:6px;cursor:pointer;">
                                    <input type="checkbox" id="ppb-elib-cmt-select-all"> Pilih Semua
                                </label>
                                <select name="bulk_comment_action" class="ppb-sc-select" style="width:210px;">
                                    <option value="">— Aksi Massal —</option>
                                    <option value="approve">✓ Setujui &amp; Tayangkan</option>
                                    <option value="hide">👁️‍🗨️ Sembunyikan</option>
                                    <option value="spam">🚫 Tandai Spam</option>
                                    <option value="delete">🗑️ Hapus Permanen</option>
                                </select>
                                <button type="submit" name="ppb_elib_comment_bulk_apply" value="1" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm" onclick="return confirm('Terapkan aksi massal pada komentar terpilih?');">Terapkan ke Terpilih</button>
                            </form>

                            <div class="ppb-sc-stack">
                                <?php foreach ($admin_comments as $cm) :
                                    $cid          = (int) $cm->id;
                                    $target_title = $item_titles[(int) $cm->item_id] ?? ('Koleksi #' . (int) $cm->item_id);
                                    $st_badge     = 'ppb-sc-badge-success';
                                    $st_lbl       = 'Tayang';
                                    if ($cm->status === 'pending') { $st_badge = 'ppb-sc-badge-warning'; $st_lbl = 'Karantina (Pending)'; }
                                    elseif ($cm->status === 'hidden') { $st_badge = 'ppb-sc-badge-secondary'; $st_lbl = 'Disembunyikan'; }
                                    elseif ($cm->status === 'spam') { $st_badge = 'ppb-sc-badge-destructive'; $st_lbl = 'Spam'; }
                                ?>
                                    <div class="ppb-sc-subcard ppb-sc-stack" style="gap:10px;">
                                        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;">
                                            <div style="display:flex;align-items:flex-start;gap:10px;flex-wrap:wrap;">
                                                <input type="checkbox" class="ppb-elib-cmt-bulk-cb" form="ppb-elib-cmt-bulk-form" name="bulk_comment_ids[]" value="<?php echo $cid; ?>" style="margin-top:4px;">
                                                <div>
                                                    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                                        <strong><?php echo esc_html($cm->author_name); ?></strong>
                                                        <span class="ppb-sc-badge-info"><?php echo esc_html(ppb_elibrary_get_role_label($cm->author_role)); ?></span>
                                                        <span class="<?php echo esc_attr($st_badge); ?>"><?php echo esc_html($st_lbl); ?></span>
                                                        <?php if (!empty($cm->is_pinned)) : ?>
                                                            <span class="ppb-sc-badge-purple">📌 Disematkan</span>
                                                        <?php endif; ?>
                                                        <?php if (!empty($cm->flag_reason)) : ?>
                                                            <span class="ppb-sc-badge-destructive">⚠️ <?php echo esc_html($cm->flag_reason); ?></span>
                                                        <?php endif; ?>
                                                        <?php if ((int) $cm->reports_count > 0) : ?>
                                                            <span class="ppb-sc-badge-warning">⚑ <?php echo (int) $cm->reports_count; ?> Laporan</span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="ppb-sc-muted" style="font-size:12px;margin-top:3px;">
                                                        Koleksi: <strong><?php echo esc_html($target_title); ?></strong>
                                                        <?php if ((int) $cm->parent_id > 0) : ?> · <em>Balasan komentar #<?php echo (int) $cm->parent_id; ?></em><?php endif; ?>
                                                        <?php if (!empty($cm->author_email)) : ?> · Email: <code><?php echo esc_html($cm->author_email); ?></code><?php endif; ?>
                                                        · IP: <code class="ppb-sc-mono"><?php echo esc_html($cm->ip_masked ?: '-'); ?></code>
                                                        · <?php echo esc_html($cm->created_at); ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div style="background:#ffffff;border:1px solid var(--shadcn-border);border-radius:6px;padding:10px 14px;font-size:13.5px;line-height:1.55;">
                                            <?php echo nl2br(esc_html($cm->content)); ?>
                                        </div>

                                        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
                                            <form method="post" style="display:inline-flex;gap:6px;flex-wrap:wrap;">
                                                <?php wp_nonce_field('ppb_elibrary_admin_nonce', 'ppb_elibrary_nonce'); ?>
                                                <input type="hidden" name="comment_id" value="<?php echo $cid; ?>">
                                                <?php if ($cm->status !== 'approved' || (int) $cm->reports_count > 0) : ?>
                                                    <button type="submit" name="ppb_elib_comment_action" value="approve" class="ppb-sc-btn ppb-sc-btn-sm ppb-sc-btn-primary">✓ Setujui &amp; Tayangkan</button>
                                                <?php endif; ?>
                                                <?php if (empty($cm->is_pinned)) : ?>
                                                    <button type="submit" name="ppb_elib_comment_action" value="pin" class="ppb-sc-btn ppb-sc-btn-sm ppb-sc-btn-outline">📌 Sematkan</button>
                                                <?php else : ?>
                                                    <button type="submit" name="ppb_elib_comment_action" value="unpin" class="ppb-sc-btn ppb-sc-btn-sm ppb-sc-btn-outline">📌 Lepas Pin</button>
                                                <?php endif; ?>
                                                <?php if ($cm->status !== 'hidden') : ?>
                                                    <button type="submit" name="ppb_elib_comment_action" value="hide" class="ppb-sc-btn ppb-sc-btn-sm ppb-sc-btn-outline">👁️‍🗨️ Sembunyikan</button>
                                                <?php endif; ?>
                                                <?php if ($cm->status !== 'spam') : ?>
                                                    <button type="submit" name="ppb_elib_comment_action" value="spam" class="ppb-sc-btn ppb-sc-btn-sm ppb-sc-btn-outline">🚫 Spam</button>
                                                <?php endif; ?>
                                                <?php if (empty($cm->is_admin_reply) && !empty($cm->ip_hash)) : ?>
                                                    <button type="submit" name="ppb_elib_comment_action" value="block_ip" class="ppb-sc-btn ppb-sc-btn-sm ppb-sc-btn-danger" onclick="return confirm('Blokir IP <?php echo esc_attr($cm->ip_masked); ?> dan pindahkan komentar ke Spam?');">⛔ Blokir IP</button>
                                                <?php endif; ?>
                                                <button type="submit" name="ppb_elib_comment_action" value="delete" class="ppb-sc-btn ppb-sc-btn-sm ppb-sc-btn-danger" onclick="return confirm('Hapus komentar ini secara permanen?');">🗑️ Hapus</button>
                                            </form>

                                            <details style="width:100%;margin-top:4px;">
                                                <summary style="cursor:pointer;font-size:12.5px;font-weight:600;color:var(--shadcn-primary);">↩ Balas Cepat sebagai Admin Prodi BK</summary>
                                                <form method="post" style="display:flex;gap:8px;margin-top:8px;flex-wrap:wrap;">
                                                    <?php wp_nonce_field('ppb_elibrary_admin_nonce', 'ppb_elibrary_nonce'); ?>
                                                    <input type="hidden" name="reply_comment_id" value="<?php echo $cid; ?>">
                                                    <input type="text" name="reply_content" class="ppb-sc-input" style="flex:1;min-width:240px;" required placeholder="Tulis balasan resmi Admin untuk komentar ini...">
                                                    <button type="submit" name="ppb_elib_comment_admin_reply" value="1" class="ppb-sc-btn ppb-sc-btn-primary ppb-sc-btn-sm">Kirim Balasan Admin</button>
                                                </form>
                                            </details>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <script>
                            (function(){
                                var sa = document.getElementById('ppb-elib-cmt-select-all');
                                if (!sa) return;
                                sa.addEventListener('change', function(){
                                    var cbs = document.querySelectorAll('.ppb-elib-cmt-bulk-cb');
                                    for (var i = 0; i < cbs.length; i++) cbs[i].checked = sa.checked;
                                });
                            })();
                            </script>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- TAB 3: ANTREAN KURASI KARYA (6 TIPE) -->
            <div class="ppb-sc-tab-panel<?php echo $active_tab === 'antrean' ? ' is-active' : ''; ?>" data-sc-tab-panel="antrean">
                <div class="ppb-sc-card">
                    <div class="ppb-sc-card-header">
                        <div>
                            <h2 class="ppb-sc-card-title">📥 Antrean Kurasi Usulan Karya (<?php echo count($subs); ?>)</h2>
                            <p class="ppb-sc-card-desc">Usulan modul, artikel, buku pedoman, asesmen, link video pembelajaran, atau media referensi dari sivitas masuk ke sini sebelum terbit ke katalog.</p>
                        </div>
                    </div>
                    <div class="ppb-sc-card-body">
                        <?php if (empty($subs)) : ?>
                            <div class="ppb-sc-empty-state">Belum ada usulan karya baru dari formulir frontend.</div>
                        <?php else : ?>
                            <div class="ppb-sc-table-wrap">
                                <table class="widefat striped" style="border:none;">
                                    <thead>
                                        <tr>
                                            <th>Tiket &amp; Waktu</th>
                                            <th>Judul, Ringkasan &amp; Draf</th>
                                            <th>Kategori</th>
                                            <th>Pengusul</th>
                                            <th>Tautan Media / File</th>
                                            <th>Status / Aksi Kurasi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($subs as $sub) :
                                            $st = $sub['status'] ?? 'pending';
                                        ?>
                                            <tr>
                                                <td>
                                                    <code class="ppb-sc-mono" style="font-weight:700;color:var(--shadcn-primary);"><?php echo esc_html($sub['ticket'] ?? '-'); ?></code><br>
                                                    <span class="ppb-sc-muted" style="font-size:11.5px;"><?php echo esc_html($sub['submitted_at'] ?? ''); ?></span>
                                                </td>
                                                <td>
                                                    <strong><?php echo esc_html($sub['title'] ?? ''); ?></strong>
                                                    <?php if (!empty($sub['notes'])) : ?>
                                                        <div class="ppb-sc-muted" style="margin-top:4px;font-size:12px;"><?php echo esc_html($sub['notes']); ?></div>
                                                    <?php endif; ?>
                                                    <?php if (!empty($sub['article_draft'])) : ?>
                                                        <div class="ppb-sc-muted" style="margin-top:4px;font-size:11.5px;background:var(--shadcn-surface);padding:6px 8px;border-radius:4px;">
                                                            <em>Draf Artikel:</em> <?php echo esc_html(wp_trim_words(wp_strip_all_tags($sub['article_draft']), 25)); ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </td>
                                                <td><span class="ppb-sc-badge-info"><?php echo esc_html($sub['category'] ?? ''); ?></span></td>
                                                <td><?php echo esc_html($sub['author'] ?? ''); ?></td>
                                                <td>
                                                    <div style="display:flex;flex-direction:column;gap:4px;">
                                                        <?php if (!empty($sub['video_url'])) : ?>
                                                            <a href="<?php echo esc_url($sub['video_url']); ?>" target="_blank" rel="noopener" class="ppb-sc-btn ppb-sc-btn-sm ppb-sc-btn-outline">🎬 Buka Video <?php echo !empty($sub['video_duration']) ? '(' . esc_html($sub['video_duration']) . ')' : ''; ?> ↗</a>
                                                        <?php endif; ?>
                                                        <?php if (!empty($sub['file_url'])) : ?>
                                                            <a href="<?php echo esc_url($sub['file_url']); ?>" target="_blank" rel="noopener" class="ppb-sc-btn ppb-sc-btn-sm ppb-sc-btn-outline">📄 Buka Berkas ↗</a>
                                                        <?php endif; ?>
                                                        <?php if (empty($sub['video_url']) && empty($sub['file_url'])) : ?>
                                                            <span class="ppb-sc-muted">-</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <form method="post" style="display:inline-flex;gap:6px;align-items:center;flex-wrap:wrap;">
                                                        <?php wp_nonce_field('ppb_elibrary_admin_nonce', 'ppb_elibrary_nonce'); ?>
                                                        <input type="hidden" name="sub_ticket" value="<?php echo esc_attr($sub['ticket'] ?? ''); ?>">
                                                        <?php if ($st === 'approved') : ?>
                                                            <span class="ppb-sc-badge-success">✓ Terbit (<?php echo esc_html($sub['published_kode'] ?? 'ELB'); ?>)</span>
                                                        <?php else : ?>
                                                            <button type="submit" name="ppb_elib_mod_action" value="approve" class="ppb-sc-btn ppb-sc-btn-sm ppb-sc-btn-primary">✓ Setujui &amp; Terbitkan</button>
                                                        <?php endif; ?>
                                                        <button type="submit" name="ppb_elib_mod_action" value="delete" class="ppb-sc-btn ppb-sc-btn-sm ppb-sc-btn-danger" onclick="return confirm('Hapus usulan karya ini?');">Hapus</button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- TAB 4: KARTU TAUTAN JURNAL -->
            <div class="ppb-sc-tab-panel<?php echo $active_tab === 'tautan' ? ' is-active' : ''; ?>" data-sc-tab-panel="tautan">
                <form method="post" class="ppb-sc-card">
                    <?php wp_nonce_field('ppb_elibrary_admin_nonce', 'ppb_elibrary_nonce'); ?>
                    <div class="ppb-sc-card-header">
                        <div>
                            <h2 class="ppb-sc-card-title">🔗 Kartu Tautan Jurnal &amp; Repositori (Bagian Atas E-Library)</h2>
                            <p class="ppb-sc-card-desc">Tiga kartu pintasan di bagian atas halaman E-Library (Jurnal JKBK SINTA 2, Jurnal PJEC SINTA 4, dan Katalog Buku Dosen).</p>
                        </div>
                    </div>
                    <div class="ppb-sc-card-body">
                        <div class="ppb-sc-grid-3">
                            <?php foreach ($links as $i => $lk) : ?>
                                <div class="ppb-sc-subcard ppb-sc-stack">
                                    <div style="display:flex;justify-content:space-between;align-items:center;">
                                        <strong style="color:var(--shadcn-primary);font-size:13.5px;">Kartu Pintasan #<?php echo ($i + 1); ?></strong>
                                        <span class="ppb-sc-badge"><?php echo esc_html($lk['badge'] ?? 'LINK'); ?></span>
                                    </div>
                                    <div class="ppb-sc-field">
                                        <label class="ppb-sc-field-label">Badge Label</label>
                                        <input type="text" name="elib_links[<?php echo $i; ?>][badge]" value="<?php echo esc_attr($lk['badge']); ?>" class="ppb-sc-input">
                                    </div>
                                    <div class="ppb-sc-field">
                                        <label class="ppb-sc-field-label">Judul Kartu</label>
                                        <input type="text" name="elib_links[<?php echo $i; ?>][title]" value="<?php echo esc_attr($lk['title']); ?>" class="ppb-sc-input">
                                    </div>
                                    <div class="ppb-sc-field">
                                        <label class="ppb-sc-field-label">Subjudul / ISSN</label>
                                        <input type="text" name="elib_links[<?php echo $i; ?>][sub]" value="<?php echo esc_attr($lk['sub']); ?>" class="ppb-sc-input">
                                    </div>
                                    <div class="ppb-sc-grid-2">
                                        <div class="ppb-sc-field">
                                            <label class="ppb-sc-field-label">Teks CTA</label>
                                            <input type="text" name="elib_links[<?php echo $i; ?>][cta]" value="<?php echo esc_attr($lk['cta']); ?>" class="ppb-sc-input">
                                        </div>
                                        <div class="ppb-sc-field">
                                            <label class="ppb-sc-field-label">URL Tautan</label>
                                            <input type="text" name="elib_links[<?php echo $i; ?>][href]" value="<?php echo esc_attr($lk['href']); ?>" class="ppb-sc-input">
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="ppb-sc-card-footer">
                        <span class="ppb-sc-muted">Tampil langsung pada baris kartu teratas halaman <code>/e-library/</code>.</span>
                        <button type="submit" name="ppb_save_elib_links" class="ppb-sc-btn ppb-sc-btn-primary">💾 Simpan Kartu Tautan Jurnal</button>
                    </div>
                </form>
            </div>

            <!-- TAB 5: KEAMANAN & MODERASI -->
            <div class="ppb-sc-tab-panel<?php echo $active_tab === 'keamanan' ? ' is-active' : ''; ?>" data-sc-tab-panel="keamanan">
                <div class="ppb-sc-stack">
                    <form method="post" class="ppb-sc-card">
                        <?php wp_nonce_field('ppb_elibrary_admin_nonce', 'ppb_elibrary_nonce'); ?>
                        <div class="ppb-sc-card-header">
                            <div>
                                <h2 class="ppb-sc-card-title">🛡️ Pengaturan Auto-Guard &amp; Kebijakan Moderasi Komentar</h2>
                                <p class="ppb-sc-card-desc">Lindungi ruang diskusi E-Library dari komentar spam, judi online, kata kasar, dan tautan berbahaya.</p>
                            </div>
                        </div>

                        <div class="ppb-sc-card-body ppb-sc-stack">
                            <div class="ppb-sc-grid-2">
                                <div class="ppb-sc-field">
                                    <label class="ppb-sc-field-label">Mode Moderasi Komentar</label>
                                    <select name="elib_settings[moderation_mode]" class="ppb-sc-select">
                                        <option value="hybrid" <?php selected($settings['moderation_mode'], 'hybrid'); ?>>Mode Hybrid Cerdas — Komentar normal langsung tayang; kata/link terlarang otomatis dikarantina</option>
                                        <option value="strict" <?php selected($settings['moderation_mode'], 'strict'); ?>>Wajib Persetujuan Admin (Pre-Moderation) — Semua komentar pengunjung baru ditahan sebelum tayang</option>
                                    </select>
                                    <p class="ppb-sc-hint">Anda dapat beralih kapan saja bila terjadi lonjakan spam.</p>
                                </div>

                                <div class="ppb-sc-field">
                                    <label class="ppb-sc-field-label">Formulir Kontribusi Sivitas ("Ajukan Karya")</label>
                                    <label class="ppb-sc-switch-row">
                                        <span class="ppb-sc-switch">
                                            <input type="checkbox" name="elib_settings[allow_submissions]" value="1" <?php checked(!empty($settings['allow_submissions'])); ?>>
                                            <span class="ppb-sc-switch-track"></span>
                                        </span>
                                        <span>
                                            <span class="ppb-sc-switch-label" style="display:block;">Aktifkan Pengajuan Karya Publik (6 Tipe)</span>
                                            <span class="ppb-sc-hint">Menampilkan tombol "Ajukan Karya ke E-Library" di halaman katalog.</span>
                                        </span>
                                    </label>
                                </div>
                            </div>

                            <div class="ppb-sc-field">
                                <label class="ppb-sc-switch-row">
                                    <span class="ppb-sc-switch">
                                        <input type="checkbox" name="elib_settings[block_external_links]" value="1" <?php checked(!empty($settings['block_external_links'])); ?>>
                                        <span class="ppb-sc-switch-track"></span>
                                    </span>
                                    <span>
                                        <span class="ppb-sc-switch-label" style="display:block;">Karantina Otomatis Komentar yang Mengandung Tautan / URL (Non-Admin)</span>
                                        <span class="ppb-sc-hint">Komentar pengunjung biasa yang menyisipkan http://, www., atau domain mencurigakan langsung masuk antrean Karantina. Admin tetap bebas menyertakan tautan referensi.</span>
                                    </span>
                                </label>
                            </div>

                            <div class="ppb-sc-grid-3">
                                <div class="ppb-sc-field">
                                    <label class="ppb-sc-field-label">Ambang Auto-Karantina Laporan Pengunjung</label>
                                    <input type="number" min="1" max="20" name="elib_settings[auto_quarantine_reports]" value="<?php echo (int) $settings['auto_quarantine_reports']; ?>" class="ppb-sc-input">
                                    <p class="ppb-sc-hint">Jumlah laporan pengunjung yang memicu komentar disembunyikan ke Karantina otomatis.</p>
                                </div>
                                <div class="ppb-sc-field">
                                    <label class="ppb-sc-field-label">Batas Komentar per 10 Menit / IP</label>
                                    <input type="number" min="1" max="30" name="elib_settings[rate_limit_comments]" value="<?php echo (int) $settings['rate_limit_comments']; ?>" class="ppb-sc-input">
                                    <p class="ppb-sc-hint">Mencegah flood komentar otomatis dari satu perangkat.</p>
                                </div>
                                <div class="ppb-sc-field">
                                    <label class="ppb-sc-field-label">Panjang Maksimal Komentar (Karakter)</label>
                                    <input type="number" min="200" max="5000" name="elib_settings[max_comment_length]" value="<?php echo (int) $settings['max_comment_length']; ?>" class="ppb-sc-input">
                                </div>
                            </div>

                            <div class="ppb-sc-field">
                                <label class="ppb-sc-field-label">Daftar Kata / Frasa Terlarang (Auto-Karantina)</label>
                                <textarea name="elib_settings[blocked_words]" rows="6" class="ppb-sc-textarea ppb-sc-mono" placeholder="Satu kata atau frasa per baris..."><?php echo esc_textarea($settings['blocked_words']); ?></textarea>
                                <p class="ppb-sc-hint">Pisahkan dengan baris baru atau koma. Tidak peka huruf besar/kecil. Setiap komentar yang memuat kata di daftar ini otomatis dikarantina (tidak tayang ke publik).</p>
                            </div>
                        </div>

                        <div class="ppb-sc-card-footer">
                            <span class="ppb-sc-muted">Perubahan berlaku instan untuk seluruh kolom diskusi E-Library.</span>
                            <button type="submit" name="ppb_save_elib_settings" class="ppb-sc-btn ppb-sc-btn-primary">💾 Simpan Pengaturan Keamanan</button>
                        </div>
                    </form>

                    <!-- Daftar IP Terblokir -->
                    <div class="ppb-sc-card">
                        <div class="ppb-sc-card-header">
                            <div>
                                <h2 class="ppb-sc-card-title">⛔ Daftar Perangkat / IP Terblokir (<?php echo count((array) $blocked_ips); ?>)</h2>
                                <p class="ppb-sc-card-desc">Perangkat dalam daftar ini tidak dapat mengirimkan komentar baru di halaman E-Library.</p>
                            </div>
                        </div>
                        <div class="ppb-sc-card-body">
                            <?php if (empty($blocked_ips)) : ?>
                                <div class="ppb-sc-empty-state">Belum ada IP yang diblokir.</div>
                            <?php else : ?>
                                <div class="ppb-sc-table-wrap">
                                    <table class="widefat striped" style="border:none;">
                                        <thead>
                                            <tr>
                                                <th>IP Tersamarkan</th>
                                                <th>Alasan Pemblokiran</th>
                                                <th>Waktu Diblokir</th>
                                                <th>Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($blocked_ips as $bip) : ?>
                                                <tr>
                                                    <td><code class="ppb-sc-mono"><?php echo esc_html($bip->ip_masked ?: '-'); ?></code></td>
                                                    <td><?php echo esc_html($bip->reason ?: '-'); ?></td>
                                                    <td><?php echo esc_html($bip->created_at); ?></td>
                                                    <td>
                                                        <form method="post" style="display:inline;">
                                                            <?php wp_nonce_field('ppb_elibrary_admin_nonce', 'ppb_elibrary_nonce'); ?>
                                                            <input type="hidden" name="block_id" value="<?php echo (int) $bip->id; ?>">
                                                            <button type="submit" name="ppb_elib_unblock_ip" value="1" class="ppb-sc-btn ppb-sc-btn-sm ppb-sc-btn-outline">🔓 Buka Blokir</button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php
}
}
