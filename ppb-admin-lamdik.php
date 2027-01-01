<?php
/**
 * Module: PPB FIP UNM - Pengaturan Dokumen Akreditasi, 9 Kriteria Eviden LAMDIK IAPSK 3.0 (S1, S2, S3) & Sertifikat
 * Description: Panel terpusat di WP Admin untuk mengelola tautan & eviden Akreditasi LAMDIK IAPSK 3.0 (LED 3.0 & DKPS 3.0)
 *              secara terpisah per Jenjang/Prodi (S1, S2, S3, serta Prodi baru di Registry Jurusan PPB) dan tata kelola
 *              level Jurusan (Renstra, Renop, UPM/SPMI), dengan sinkronisasi live ke halaman publik dan tampilan Asesor.
 * Author: Jurusan PPB FIP UNM
 */

if (!defined('ABSPATH')) exit;

/* ========================================================================== */
/* 1. DEFAULTS IAPSK 3.0 (LED 3.0 & DKPS 3.0), MIGRASI & SANITIZED SAVE       */
/* ========================================================================== */

if (!function_exists('ppb_get_lamdik_status_options')) {
function ppb_get_lamdik_status_options() {
    return array(
        'Terakreditasi Unggul (5 Tahun)' => 'Terakreditasi Unggul — 5 Tahun (Skor ≥ 361 & Syarat Perlu 5 Thn)',
        'Terakreditasi Unggul (3 Tahun)' => 'Terakreditasi Unggul — 3 Tahun (Skor 321–360 & Syarat Perlu 3 Thn)',
        'Terakreditasi'                  => 'Terakreditasi (Standar IAPSK 3.0 / Permendiktisaintek 39/2025)',
        'Terakreditasi Pertama'          => 'Terakreditasi Pertama (Prodi Baru / Akreditasi Minimum)',
        'Tidak Terakreditasi'            => 'Tidak Terakreditasi',
        'UNGGUL (A)'                     => 'UNGGUL (A) — SK Aktif Transisi Sebelum Maret 2026',
        'BAIK SEKALI'                    => 'BAIK SEKALI — SK Aktif Transisi Sebelum Maret 2026',
    );
}
}

if (!function_exists('ppb_get_lamdik_kriteria_defaults_for_unit')) {
function ppb_get_lamdik_kriteria_defaults_for_unit($slug, $prodi_meta = array()) {
    $s = sanitize_key((string) $slug);
    $nama_prodi = !empty($prodi_meta['nama']) ? $prodi_meta['nama'] : strtoupper($s);
    $q_suffix = '?jenjang=' . rawurlencode($s);

    if ($s === 's1') {
        $items = array(
            0 => array(
                'kode' => 'K1',
                'judul' => 'Visi Keilmuan PS',
                'syarat_perlu' => '',
                'dok_categories' => array('renstra', 'akreditasi'),
                'deskripsi' => 'Visi Keilmuan Prodi S1 Bimbingan dan Konseling mengacu pada UNM, FIP, dan payung Jurusan PPB; peta kepakaran & strategi pencapaian berbasis budaya & teknologi; evaluasi, refleksi & tindak lanjut ketercapaian visi keilmuan.',
                'tag_ringkas' => '✓ LED 3.0 · Visi Keilmuan S1 & Bagan Kepakaran',
                'internal_links' => array(
                    array('label' => 'Visi Keilmuan', 'url' => '/profil/visi-keilmuan/'),
                    array('label' => 'Sertifikat S1', 'url' => '/akreditasi/sertifikat/'),
                ),
            ),
            1 => array(
                'kode' => 'K2',
                'judul' => 'Tata Kelola dan Manajemen UPPS',
                'syarat_perlu' => '',
                'dok_categories' => array('renstra', 'renop', 'sk_senat'),
                'deskripsi' => 'Tata pamong & manajemen UPPS (FIP UNM) bersama Jurusan PPB dan Prodi S1 BK; sistem kepemimpinan, akuntabilitas, kerja sama tridharma dengan 35+ sekolah mitra, MGBK, ABKIN, UPSI, dan PMI; evaluasi & tindak lanjut tata kelola.',
                'tag_ringkas' => '✓ Tata Kelola UPPS, MoA/IA & Kerja Sama S1',
                'internal_links' => array(
                    array('label' => 'Struktur Organisasi', 'url' => '/profil/struktur/'),
                    array('label' => 'Kerjasama Tridharma', 'url' => '/profil/kerjasama-tridharma/'),
                    array('label' => 'Dokumen Resmi', 'url' => '/profil/dokumen/'),
                ),
            ),
            2 => array(
                'kode' => 'K3',
                'judul' => 'Mahasiswa',
                'syarat_perlu' => 'Produktivitas Inovasi Mahasiswa',
                'dok_categories' => array('sk_mahasiswa_aktif', 'perlindungan_mahasiswa'),
                'deskripsi' => 'Rekrutmen & seleksi S1 (SNBP, SNBT, Mandiri, RPL), layanan kemahasiswaan, kesiapkerjaan, kewirausahaan & studi lanjut, Tracer Study S1, serta produktivitas inovasi dan prestasi mahasiswa.',
                'tag_ringkas' => '✓ Inovasi, Layanan & Tracer Study S1',
                'internal_links' => array(
                    array('label' => 'Statistik Mahasiswa S1', 'url' => '/kemahasiswaan/statistik/' . $q_suffix),
                    array('label' => 'Penerimaan Maba S1', 'url' => '/kemahasiswaan/penerimaan/' . $q_suffix),
                    array('label' => 'Prestasi & Karya', 'url' => '/kemahasiswaan/prestasi/'),
                ),
            ),
            3 => array(
                'kode' => 'K4',
                'judul' => 'Dosen dan Tendik',
                'syarat_perlu' => 'Mutu Dosen & Produktivitas Publikasi Dosen',
                'dok_categories' => array('sk_senat'),
                'deskripsi' => 'Mutu & kecukupan DTPS pengampu S1 BK (Guru Besar, Doktor, Lektor Kepala) dan tenaga kependidikan, rasio pembimbingan, produktivitas publikasi SINTA/Scopus, HKI, buku ajar, serta tindak lanjut pengembangan SDM.',
                'tag_ringkas' => '✓ Mutu & Produktivitas Publikasi DTPS S1',
                'internal_links' => array(
                    array('label' => 'Direktori Dosen S1', 'url' => '/profil/dosen/' . $q_suffix),
                    array('label' => 'Kepakaran & SINTA', 'url' => '/profil/kepakaran-dosen/'),
                    array('label' => 'Koleksi Buku Dosen', 'url' => '/profil/buku-dosen/'),
                ),
            ),
            4 => array(
                'kode' => 'K5',
                'judul' => 'Keuangan, Sarana, dan Prasarana Pendidikan',
                'syarat_perlu' => '',
                'dok_categories' => array('renop'),
                'deskripsi' => 'Kecukupan & pengelolaan keuangan, Smart Classroom S1, 4 bilik Lab Mikrokonseling One-Way Mirror Kampus Gunungsari, instrumen tes psikologi (IST, CFIT, RMIB, AUM), standar K3L, dan integrasi sistem informasi pembelajaran.',
                'tag_ringkas' => '✓ Sarpras Pembelajaran, K3L & Lab BK',
                'internal_links' => array(
                    array('label' => 'Sarana & Prasarana', 'url' => '/profil/sarana-prasarana/'),
                    array('label' => 'Inventaris Lab BK', 'url' => '/lab-bk/inventaris/'),
                    array('label' => 'E-Library Modul', 'url' => '/e-library/'),
                ),
            ),
            5 => array(
                'kode' => 'K6',
                'judul' => 'Pendidikan',
                'syarat_perlu' => 'Kurikulum & Micro-teaching / Mikrokonseling',
                'dok_categories' => array('pedoman_penilaian', 'sk_senat'),
                'deskripsi' => 'Kurikulum OBE 2025 S1 (144–146 SKS, KKNI Lv. 6), RPS 16 pertemuan, micro-teaching/mikrokonseling, PLP/PPL di sekolah mitra, pengakuan micro-credential, asesmen pembelajaran & jadwal Sempro/Semhas/Skripsi.',
                'tag_ringkas' => '✓ Kurikulum OBE & Mikrokonseling S1',
                'internal_links' => array(
                    array('label' => 'Kurikulum OBE S1', 'url' => '/akademik/kurikulum/' . $q_suffix),
                    array('label' => 'Jadwal Ujian Skripsi', 'url' => '/akademik/jadwal-ujian/' . $q_suffix),
                    array('label' => 'Pedoman Penilaian', 'url' => '/akademik/panduan/' . $q_suffix),
                ),
            ),
            6 => array(
                'kode' => 'K7',
                'judul' => 'Penelitian',
                'syarat_perlu' => '',
                'dok_categories' => array('lainnya'),
                'deskripsi' => 'Pelaksanaan penelitian dosen & pelibatan mahasiswa S1 dalam payung skripsi sesuai roadmap riset Jurusan PPB, hibah PNBP/DRTPM, luaran Jurnal BK (JBK), serta evaluasi & refleksi peta jalan penelitian.',
                'tag_ringkas' => '✓ Roadmap Riset, MIS PNBP & Jurnal BK',
                'internal_links' => array(
                    array('label' => 'MIS PNBP Riset', 'url' => '/mis-pnbp/'),
                    array('label' => 'Jurnal BK (JBK)', 'url' => '/jurnal-bk/'),
                    array('label' => 'Roadmap Riset', 'url' => '/profil/roadmap/'),
                ),
            ),
            7 => array(
                'kode' => 'K8',
                'judul' => 'Pengabdian kepada Masyarakat',
                'syarat_perlu' => '',
                'dok_categories' => array('lainnya'),
                'deskripsi' => 'Program Kemitraan Masyarakat (PKM-PNBP), pelatihan konselor sekolah mitra, desa binaan, MBKM Kemanusiaan S1, publikasi JPKN, serta evaluasi dampak & tindak lanjut pengabdian.',
                'tag_ringkas' => '✓ Hilirisasi PkM, MBKM & Mitra Sekolah',
                'internal_links' => array(
                    array('label' => 'MIS PNBP PkM', 'url' => '/mis-pnbp/#pkm'),
                    array('label' => 'MBKM Kemanusiaan', 'url' => '/kemahasiswaan/mbkm-kemanusiaan/'),
                    array('label' => 'Mitra PkM', 'url' => '/profil/kerjasama-tridharma/'),
                ),
            ),
            8 => array(
                'kode' => 'K9',
                'judul' => 'Penjaminan Mutu',
                'syarat_perlu' => 'Penerapan SPMI Siklus PPEPP',
                'dok_categories' => array('renstra', 'renop', 'akreditasi'),
                'deskripsi' => 'Implementasi SPMI dengan siklus PPEPP oleh GPM Jurusan PPB & LPM UNM, laporan Audit Mutu Internal (AMI), Survei Kepuasan Sivitas/Mitra S1, serta evaluasi, refleksi & tindak lanjut pelampauan SN Dikti.',
                'tag_ringkas' => '✓ SPMI Siklus PPEPP & Audit Mutu S1',
                'internal_links' => array(
                    array('label' => 'Renstra & UPM', 'url' => '/akreditasi/upm/'),
                    array('label' => 'Survei GPM S1', 'url' => '/survei/'),
                    array('label' => 'Portal UPM UNM', 'url' => 'https://bpm.unm.ac.id/'),
                ),
            ),
        );
    } elseif ($s === 's2') {
        $items = array(
            0 => array(
                'kode' => 'K1',
                'judul' => 'Visi Keilmuan PS',
                'syarat_perlu' => '',
                'dok_categories' => array('renstra', 'akreditasi'),
                'deskripsi' => 'Visi Keilmuan Magister Bimbingan & Konseling (rekayasa model intervensi psikososial, supervisi klinis, konseling lintas budaya); keselarasan dengan Jurusan PPB & Pascasarjana UNM; evaluasi & refleksi ketercapaian visi S2.',
                'tag_ringkas' => '✓ LED 3.0 · Visi Keilmuan Magister S2',
                'internal_links' => array(
                    array('label' => 'Visi Keilmuan', 'url' => '/profil/visi-keilmuan/'),
                    array('label' => 'Sertifikat S2', 'url' => '/akreditasi/sertifikat/'),
                ),
            ),
            1 => array(
                'kode' => 'K2',
                'judul' => 'Tata Kelola dan Manajemen UPPS',
                'syarat_perlu' => '',
                'dok_categories' => array('renstra', 'renop', 'sk_senat'),
                'deskripsi' => 'Tata kelola Program Studi S2 BK oleh UPPS bersama Jurusan PPB FIP UNM; kerja sama riset terapan, magang supervisi klinis & kolaborasi internasional; evaluasi & tindak lanjut manajemen S2.',
                'tag_ringkas' => '✓ Tata Kelola UPPS & MoA Riset S2',
                'internal_links' => array(
                    array('label' => 'Struktur S2 & Jurusan', 'url' => '/profil/struktur/'),
                    array('label' => 'Kerjasama Tridharma', 'url' => '/profil/kerjasama-tridharma/'),
                    array('label' => 'Dokumen Mutu S2', 'url' => '/profil/dokumen/'),
                ),
            ),
            2 => array(
                'kode' => 'K3',
                'judul' => 'Mahasiswa',
                'syarat_perlu' => 'Produktivitas Inovasi Mahasiswa',
                'dok_categories' => array('sk_mahasiswa_aktif', 'perlindungan_mahasiswa'),
                'deskripsi' => 'Rekrutmen Pascasarjana S2 (Reguler/Kerjasama/RPL), layanan akademik mahasiswa magister, kesiapkerjaan & karier lanjut, Tracer Study alumni S2, serta inovasi & karya mahasiswa S2.',
                'tag_ringkas' => '✓ Inovasi & Tracer Study S2',
                'internal_links' => array(
                    array('label' => 'Statistik Mahasiswa S2', 'url' => '/kemahasiswaan/statistik/' . $q_suffix),
                    array('label' => 'Penerimaan S2', 'url' => '/kemahasiswaan/penerimaan/' . $q_suffix),
                    array('label' => 'Prestasi & Karya', 'url' => '/kemahasiswaan/prestasi/'),
                ),
            ),
            3 => array(
                'kode' => 'K4',
                'judul' => 'Dosen dan Tendik',
                'syarat_perlu' => 'Mutu Dosen & Produktivitas Publikasi Dosen',
                'dok_categories' => array('sk_senat'),
                'deskripsi' => 'DTPS berkualifikasi Doktor & Guru Besar pengampu & pembimbing Tesis S2 BK, kecukupan tendik Pascasarjana, sertifikasi konselor ahli, produktivitas publikasi SINTA/Scopus & HKI.',
                'tag_ringkas' => '✓ DTPS Doktor/Guru Besar & Publikasi S2',
                'internal_links' => array(
                    array('label' => 'Dosen Pengampu S2', 'url' => '/profil/dosen/' . $q_suffix),
                    array('label' => 'Kepakaran & SINTA', 'url' => '/profil/kepakaran-dosen/'),
                    array('label' => 'Buku Ajar Dosen', 'url' => '/profil/buku-dosen/'),
                ),
            ),
            4 => array(
                'kode' => 'K5',
                'judul' => 'Keuangan, Sarana, dan Prasarana Pendidikan',
                'syarat_perlu' => '',
                'dok_categories' => array('renop'),
                'deskripsi' => 'Pengelolaan pembiayaan riset tesis, ruang seminar pascasarjana, laboratorium supervisi konseling & asesmen psikometri lanjutan (Rasch, Jamovi), akses e-journal internasional, serta aspek K3L.',
                'tag_ringkas' => '✓ Sarpras Pascasarjana, K3L & Lab Analisis Data',
                'internal_links' => array(
                    array('label' => 'Sarana & Prasarana', 'url' => '/profil/sarana-prasarana/'),
                    array('label' => 'Inventaris Lab BK', 'url' => '/lab-bk/inventaris/'),
                    array('label' => 'E-Library Lanjut', 'url' => '/e-library/'),
                ),
            ),
            5 => array(
                'kode' => 'K6',
                'judul' => 'Pendidikan',
                'syarat_perlu' => 'Kurikulum & Praktik Supervisi / Mikrokonseling',
                'dok_categories' => array('pedoman_penilaian', 'sk_senat'),
                'deskripsi' => 'Kurikulum Magister S2 (38–42 SKS, KKNI Lv. 8), mata kuliah R&D BK & supervisi klinis, RPS/SAP S2, micro-credential, serta mekanisme Sempro, Semhas & Ujian Tesis.',
                'tag_ringkas' => '✓ Kurikulum Magister & Supervisi Klinis S2',
                'internal_links' => array(
                    array('label' => 'Kurikulum S2', 'url' => '/akademik/kurikulum/' . $q_suffix),
                    array('label' => 'Jadwal Ujian Tesis', 'url' => '/akademik/jadwal-ujian/' . $q_suffix),
                    array('label' => 'Pedoman Tesis', 'url' => '/akademik/panduan/' . $q_suffix),
                ),
            ),
            6 => array(
                'kode' => 'K7',
                'judul' => 'Penelitian',
                'syarat_perlu' => '',
                'dok_categories' => array('lainnya'),
                'deskripsi' => 'Payung riset bersama dosen dan mahasiswa S2 (pengembangan modul intervensi, validasi instrumen psikometrik), luaran publikasi SINTA 2/Scopus mahasiswa magister, serta evaluasi & refleksi riset.',
                'tag_ringkas' => '✓ Riset Tesis, MIS PNBP & Publikasi SINTA 2',
                'internal_links' => array(
                    array('label' => 'MIS PNBP Riset', 'url' => '/mis-pnbp/'),
                    array('label' => 'Jurnal BK (JBK)', 'url' => '/jurnal-bk/'),
                    array('label' => 'Roadmap Riset', 'url' => '/profil/roadmap/'),
                ),
            ),
            7 => array(
                'kode' => 'K8',
                'judul' => 'Pengabdian kepada Masyarakat',
                'syarat_perlu' => '',
                'dok_categories' => array('lainnya'),
                'deskripsi' => 'Hilirisasi hasil penelitian tesis S2 berupa pelatihan supervisi guru BK, advokasi psikososial komunitas, diseminasi model konseling terapan di wilayah Sulsel, serta tindak lanjut kemitraan.',
                'tag_ringkas' => '✓ Hilirisasi Riset S2 & Kemitraan MGBK',
                'internal_links' => array(
                    array('label' => 'MIS PNBP PkM', 'url' => '/mis-pnbp/#pkm'),
                    array('label' => 'Jurnal PkM', 'url' => '/jurnal-bk/'),
                    array('label' => 'Mitra PkM', 'url' => '/profil/kerjasama-tridharma/'),
                ),
            ),
            8 => array(
                'kode' => 'K9',
                'judul' => 'Penjaminan Mutu',
                'syarat_perlu' => 'Penerapan SPMI Siklus PPEPP',
                'dok_categories' => array('renstra', 'renop', 'akreditasi'),
                'deskripsi' => 'Pelaksanaan SPMI siklus PPEPP pada jenjang S2, laporan AMI Pascasarjana, Survei Kepuasan Mahasiswa S2, serta refleksi & tindak lanjut ketepatan studi dan luaran tesis.',
                'tag_ringkas' => '✓ SPMI Siklus PPEPP & AMI S2',
                'internal_links' => array(
                    array('label' => 'Renstra & UPM', 'url' => '/akreditasi/upm/'),
                    array('label' => 'Survei GPM S2', 'url' => '/survei/'),
                    array('label' => 'Portal UPM UNM', 'url' => 'https://bpm.unm.ac.id/'),
                ),
            ),
        );
    } elseif ($s === 's3') {
        $items = array(
            0 => array(
                'kode' => 'K1',
                'judul' => 'Visi Keilmuan PS',
                'syarat_perlu' => '',
                'dok_categories' => array('renstra', 'akreditasi'),
                'deskripsi' => 'Visi Keilmuan Doktoral S3 Ilmu Pendidikan (Konsentrasi BK) berbasis kebaruan teori (novelty) konseling indigenos & kearifan budaya Nusantara; evaluasi, refleksi & tindak lanjut strategi capaian visi S3.',
                'tag_ringkas' => '✓ LED 3.0 · Visi Keilmuan Doktoral S3',
                'internal_links' => array(
                    array('label' => 'Visi Keilmuan', 'url' => '/profil/visi-keilmuan/'),
                    array('label' => 'Sertifikat S3', 'url' => '/akreditasi/sertifikat/'),
                ),
            ),
            1 => array(
                'kode' => 'K2',
                'judul' => 'Tata Kelola dan Manajemen UPPS',
                'syarat_perlu' => '',
                'dok_categories' => array('renstra', 'renop', 'sk_senat'),
                'deskripsi' => 'Tata kelola Konsentrasi BK pada S3 Ilmu Pendidikan di UPPS Pascasarjana UNM & Jurusan PPB; jejaring penguji eksternal, visiting professor, kolaborasi riset internasional, serta tindak lanjut tata kelola.',
                'tag_ringkas' => '✓ Tata Kelola UPPS & Jejaring Internasional S3',
                'internal_links' => array(
                    array('label' => 'Struktur S3 & Jurusan', 'url' => '/profil/struktur/'),
                    array('label' => 'Kerjasama Internasional', 'url' => '/profil/kerjasama-tridharma/'),
                    array('label' => 'Dokumen Regulasi S3', 'url' => '/profil/dokumen/'),
                ),
            ),
            2 => array(
                'kode' => 'K3',
                'judul' => 'Mahasiswa',
                'syarat_perlu' => 'Produktivitas Inovasi Mahasiswa',
                'dok_categories' => array('sk_mahasiswa_aktif', 'perlindungan_mahasiswa'),
                'deskripsi' => 'Seleksi masuk mahasiswa doktoral & RPL, layanan riset kandidat doktor, produktivitas inovasi/karya ilmiah mahasiswa S3, studi/karier lanjut, dan Tracer Study lulusan Doktor.',
                'tag_ringkas' => '✓ Inovasi & Tracer Study S3',
                'internal_links' => array(
                    array('label' => 'Statistik Mahasiswa S3', 'url' => '/kemahasiswaan/statistik/' . $q_suffix),
                    array('label' => 'Penerimaan S3', 'url' => '/kemahasiswaan/penerimaan/' . $q_suffix),
                    array('label' => 'Direktori Alumni', 'url' => '/kemahasiswaan/alumni/'),
                ),
            ),
            3 => array(
                'kode' => 'K4',
                'judul' => 'Dosen dan Tendik',
                'syarat_perlu' => 'Mutu Dosen & Produktivitas Publikasi Dosen',
                'dok_categories' => array('sk_senat'),
                'deskripsi' => 'Promotor & Ko-Promotor berkualifikasi Guru Besar (4 Profesor BK) dan Doktor ber-h-index Scopus serta tendik Pascasarjana; produktivitas publikasi internasional & sitasi DTPS S3.',
                'tag_ringkas' => '✓ Promotor Guru Besar & Publikasi Scopus',
                'internal_links' => array(
                    array('label' => 'Promotor & Guru Besar', 'url' => '/profil/dosen/' . $q_suffix),
                    array('label' => 'Kepakaran & SINTA', 'url' => '/profil/kepakaran-dosen/'),
                    array('label' => 'Monograf & Buku', 'url' => '/profil/buku-dosen/'),
                ),
            ),
            4 => array(
                'kode' => 'K5',
                'judul' => 'Keuangan, Sarana, dan Prasarana Pendidikan',
                'syarat_perlu' => '',
                'dok_categories' => array('renop'),
                'deskripsi' => 'Dukungan pendanaan riset disertasi doktor, ruang ujian promosi doktor, pusat studi konseling indigenos, langganan database Scopus/WoS, standar K3L & sistem informasi akademik doktoral.',
                'tag_ringkas' => '✓ Fasilitas Riset Disertasi, K3L & Ruang Promosi',
                'internal_links' => array(
                    array('label' => 'Sarana & Prasarana', 'url' => '/profil/sarana-prasarana/'),
                    array('label' => 'Lab Riset & Tes', 'url' => '/lab-bk/inventaris/'),
                    array('label' => 'E-Library Riset', 'url' => '/e-library/'),
                ),
            ),
            5 => array(
                'kode' => 'K6',
                'judul' => 'Pendidikan',
                'syarat_perlu' => 'Kurikulum & Praktik Keilmuan Lanjut',
                'dok_categories' => array('pedoman_penilaian', 'sk_senat'),
                'deskripsi' => 'Kurikulum Doktoral S3 (42–48 SKS, KKNI Lv. 9), filsafat ilmu & konstruksi model konseling, pengakuan micro-credential, serta tahapan Ujian Kualifikasi, Sempro/Semhas Disertasi, Ujian Tertutup & Terbuka.',
                'tag_ringkas' => '✓ Kurikulum Doktoral S3 & Ujian Disertasi',
                'internal_links' => array(
                    array('label' => 'Kurikulum S3', 'url' => '/akademik/kurikulum/' . $q_suffix),
                    array('label' => 'Jadwal Disertasi', 'url' => '/akademik/jadwal-ujian/' . $q_suffix),
                    array('label' => 'Pedoman Disertasi', 'url' => '/akademik/panduan/' . $q_suffix),
                ),
            ),
            6 => array(
                'kode' => 'K7',
                'judul' => 'Penelitian',
                'syarat_perlu' => '',
                'dok_categories' => array('lainnya'),
                'deskripsi' => 'Penelitian disertasi berbasis kebaruan teori (novelty) dan model intervensi lintas budaya, hibah penelitian doktor, publikasi wajib Q1–Q3 Scopus/WoS, serta evaluasi & refleksi dampak riset.',
                'tag_ringkas' => '✓ Riset Novelty Disertasi & Publikasi Scopus',
                'internal_links' => array(
                    array('label' => 'MIS PNBP Riset', 'url' => '/mis-pnbp/'),
                    array('label' => 'Jurnal Ilmiah', 'url' => '/jurnal-bk/'),
                    array('label' => 'Roadmap Riset', 'url' => '/profil/roadmap/'),
                ),
            ),
            7 => array(
                'kode' => 'K8',
                'judul' => 'Pengabdian kepada Masyarakat',
                'syarat_perlu' => '',
                'dok_categories' => array('lainnya'),
                'deskripsi' => 'Pengabdian berbasis riset kebijakan nasional pendidikan dan konseling, diseminasi model intervensi doktoral ke pemerintah daerah, asosiasi profesi & PT mitra, serta tindak lanjut berkelanjutan.',
                'tag_ringkas' => '✓ Diseminasi Model & Kebijakan Konseling S3',
                'internal_links' => array(
                    array('label' => 'MIS PNBP PkM', 'url' => '/mis-pnbp/#pkm'),
                    array('label' => 'Jurnal PkM', 'url' => '/jurnal-bk/'),
                    array('label' => 'Mitra Kebijakan', 'url' => '/profil/kerjasama-tridharma/'),
                ),
            ),
            8 => array(
                'kode' => 'K9',
                'judul' => 'Penjaminan Mutu',
                'syarat_perlu' => 'Penerapan SPMI Siklus PPEPP',
                'dok_categories' => array('renstra', 'renop', 'akreditasi'),
                'deskripsi' => 'Penerapan SPMI siklus PPEPP pada S3, AMI Pascasarjana, Survei Kepuasan Mahasiswa S3, serta evaluasi & tindak lanjut HKI/paten teori baru dan ketepatan lulusan doktor.',
                'tag_ringkas' => '✓ SPMI Siklus PPEPP & AMI S3',
                'internal_links' => array(
                    array('label' => 'Renstra & UPM', 'url' => '/akreditasi/upm/'),
                    array('label' => 'Survei GPM S3', 'url' => '/survei/'),
                    array('label' => 'Portal UPM UNM', 'url' => 'https://bpm.unm.ac.id/'),
                ),
            ),
        );
    } else {
        $items = array(
            0 => array('kode' => 'K1', 'judul' => 'Visi Keilmuan PS', 'syarat_perlu' => '', 'dok_categories' => array('renstra', 'akreditasi'), 'deskripsi' => 'Visi keilmuan, strategi pencapaian, evaluasi & refleksi ' . $nama_prodi . ' mengacu pada payung Jurusan PPB FIP UNM.', 'tag_ringkas' => '✓ LED 3.0 · Visi Keilmuan ' . strtoupper($s), 'internal_links' => array(array('label' => 'Visi Keilmuan', 'url' => '/profil/visi-keilmuan/'))),
            1 => array('kode' => 'K2', 'judul' => 'Tata Kelola dan Manajemen UPPS', 'syarat_perlu' => '', 'dok_categories' => array('renstra', 'renop', 'sk_senat'), 'deskripsi' => 'Struktur tata pamong UPPS/Jurusan, manajemen operasional & kerja sama tridharma pada ' . $nama_prodi . '.', 'tag_ringkas' => '✓ Tata Kelola UPPS & MoA', 'internal_links' => array(array('label' => 'Struktur Organisasi', 'url' => '/profil/struktur/'))),
            2 => array('kode' => 'K3', 'judul' => 'Mahasiswa', 'syarat_perlu' => 'Produktivitas Inovasi Mahasiswa', 'dok_categories' => array('sk_mahasiswa_aktif', 'perlindungan_mahasiswa'), 'deskripsi' => 'Rekrutmen/RPL, layanan mahasiswa, kesiapkerjaan/kewirausahaan, inovasi mahasiswa & tracer alumni ' . $nama_prodi . '.', 'tag_ringkas' => '✓ Mahasiswa, Layanan & Inovasi', 'internal_links' => array(array('label' => 'Statistik Mahasiswa', 'url' => '/kemahasiswaan/statistik/' . $q_suffix))),
            3 => array('kode' => 'K4', 'judul' => 'Dosen dan Tendik', 'syarat_perlu' => 'Mutu Dosen & Produktivitas Publikasi Dosen', 'dok_categories' => array('sk_senat'), 'deskripsi' => 'Mutu DTPS & tendik pengampu ' . $nama_prodi . ', kualifikasi, kepakaran, SINTA & produktivitas publikasi dosen.', 'tag_ringkas' => '✓ Dosen, Tendik & Publikasi', 'internal_links' => array(array('label' => 'Direktori Dosen', 'url' => '/profil/dosen/' . $q_suffix))),
            4 => array('kode' => 'K5', 'judul' => 'Keuangan, Sarana, dan Prasarana Pendidikan', 'syarat_perlu' => '', 'dok_categories' => array('renop'), 'deskripsi' => 'Kecukupan keuangan, ruang pembelajaran, laboratorium BK, K3L & sistem informasi untuk ' . $nama_prodi . '.', 'tag_ringkas' => '✓ Sarpras, K3L & Lab BK', 'internal_links' => array(array('label' => 'Sarana & Prasarana', 'url' => '/profil/sarana-prasarana/'))),
            5 => array('kode' => 'K6', 'judul' => 'Pendidikan', 'syarat_perlu' => 'Kurikulum & Micro-teaching / Mikrokonseling', 'dok_categories' => array('pedoman_penilaian', 'sk_senat'), 'deskripsi' => 'Kurikulum OBE, RPS/SAP, micro-teaching/mikrokonseling, PPL/micro-credential, asesmen & tugas akhir ' . $nama_prodi . '.', 'tag_ringkas' => '✓ Kurikulum OBE & Praktik Pembelajaran', 'internal_links' => array(array('label' => 'Kurikulum OBE', 'url' => '/akademik/kurikulum/' . $q_suffix))),
            6 => array('kode' => 'K7', 'judul' => 'Penelitian', 'syarat_perlu' => '', 'dok_categories' => array('lainnya'), 'deskripsi' => 'Pelaksanaan penelitian dosen bersama mahasiswa ' . $nama_prodi . ', luaran riset, evaluasi & refleksi roadmap.', 'tag_ringkas' => '✓ Riset & Publikasi', 'internal_links' => array(array('label' => 'MIS PNBP Riset', 'url' => '/mis-pnbp/'))),
            7 => array('kode' => 'K8', 'judul' => 'Pengabdian kepada Masyarakat', 'syarat_perlu' => '', 'dok_categories' => array('lainnya'), 'deskripsi' => 'Program pengabdian kepada masyarakat oleh sivitas ' . $nama_prodi . ' bersama mitra & tindak lanjutnya.', 'tag_ringkas' => '✓ Luaran PkM & Dampak', 'internal_links' => array(array('label' => 'MIS PNBP PkM', 'url' => '/mis-pnbp/#pkm'))),
            8 => array('kode' => 'K9', 'judul' => 'Penjaminan Mutu', 'syarat_perlu' => 'Penerapan SPMI Siklus PPEPP', 'dok_categories' => array('renstra', 'renop', 'akreditasi'), 'deskripsi' => 'Penerapan SPMI siklus PPEPP, Audit Mutu Internal (AMI), evaluasi, refleksi & tindak lanjut berkelanjutan.', 'tag_ringkas' => '✓ SPMI Siklus PPEPP & Audit Mutu', 'internal_links' => array(array('label' => 'Renstra & UPM', 'url' => '/akreditasi/upm/'))),
        );
    }

    foreach ($items as $idx => &$it) {
        $knum = $idx + 1;
        $it['label_tombol'] = 'Eviden Drive K' . $knum . ' (' . strtoupper($s) . ')';
        $it['drive_url']    = '';
        $it['hide_drive']   = false;
        $it['eviden_links'] = array(
            array('label' => $it['label_tombol'], 'url' => ''),
        );
    }
    unset($it);

    return $items;
}
}

if (!function_exists('ppb_get_lamdik_prodi_defaults')) {
function ppb_get_lamdik_prodi_defaults($slug, $prodi_meta = array()) {
    $s = sanitize_key((string) $slug);
    $cert_defs = array(
        's1' => array(
            'peringkat'       => 'UNGGUL (A)',
            'lembaga'         => 'LAMDIK',
            'no_sk'           => '492/SK/LAMDIK/Ak/S/V/2023',
            'masa_berlaku'    => '2023 s.d. 2028',
            'kurikulum_label' => 'OBE 2025 · 144 SKS (KKNI Lv. 6)',
            'cert_url'        => '',
            'sk_url'          => '',
            'riwayat_sk'      => array(),
        ),
        's2' => array(
            'peringkat'       => 'UNGGUL (A)',
            'lembaga'         => 'LAMDIK',
            'no_sk'           => '315/SK/LAMDIK/Ak/M/2022',
            'masa_berlaku'    => '2022 s.d. 2027',
            'kurikulum_label' => 'Riset Terapan · 38–42 SKS (KKNI Lv. 8)',
            'cert_url'        => '',
            'sk_url'          => '',
            'riwayat_sk'      => array(),
        ),
        's3' => array(
            'peringkat'       => 'BAIK SEKALI',
            'lembaga'         => 'LAMDIK',
            'no_sk'           => '588/SK/LAMDIK/Ak/D/2023',
            'masa_berlaku'    => '2023 s.d. 2028',
            'kurikulum_label' => 'Disertasi & Novelty · 42–48 SKS (KKNI Lv. 9)',
            'cert_url'        => '',
            'sk_url'          => '',
            'riwayat_sk'      => array(),
        ),
    );

    $cd = $cert_defs[$s] ?? array(
        'peringkat'       => 'Terakreditasi Pertama',
        'lembaga'         => 'LAMDIK (IAPSK 3.0)',
        'no_sk'           => '-',
        'masa_berlaku'    => '-',
        'kurikulum_label' => ($prodi_meta['kkni'] ?? 'Standar IAPSK 3.0'),
        'cert_url'        => '',
        'sk_url'          => '',
    );

    return array(
        'general' => array(
            'show_drive_links' => true,
            'folder_utama_url' => '',
            'led_url'          => '',
            'lkps_url'         => '',
            'matriks_url'      => '',
            'kurikulum_label'  => $cd['kurikulum_label'],
        ),
        'kriteria' => ppb_get_lamdik_kriteria_defaults_for_unit($s, $prodi_meta),
        'sertifikat' => array(
            'peringkat'    => $cd['peringkat'],
            'lembaga'      => $cd['lembaga'],
            'no_sk'        => $cd['no_sk'],
            'masa_berlaku' => $cd['masa_berlaku'],
            'cert_url'     => $cd['cert_url'],
            'sk_url'       => $cd['sk_url'],
        ),
    );
}
}

if (!function_exists('ppb_get_lamdik_defaults')) {
function ppb_get_lamdik_defaults() {
    $prodi_units = function_exists('ppb_get_prodi_units') ? ppb_get_prodi_units(false) : array(
        's1' => array('slug' => 's1', 'kode' => 'S1', 'nama' => 'S1 Bimbingan dan Konseling'),
        's2' => array('slug' => 's2', 'kode' => 'S2', 'nama' => 'S2 Bimbingan dan Konseling'),
        's3' => array('slug' => 's3', 'kode' => 'S3', 'nama' => 'S3 Ilmu Pendidikan (Konsentrasi BK)'),
    );

    $prodi_out = array();
    foreach ($prodi_units as $slug => $meta) {
        $prodi_out[$slug] = ppb_get_lamdik_prodi_defaults($slug, $meta);
    }

    return array(
        'schema_version' => 3,
        'jurusan' => array(
            'renstra_url'    => '',
            'renop_url'      => '',
            'upm_portal_url' => 'https://bpm.unm.ac.id/',
        ),
        'prodi' => $prodi_out,
    );
}
}

if (!function_exists('ppb_lamdik_normalize_eviden_links')) {
function ppb_lamdik_normalize_eviden_links($kr, $def_kr) {
    $clean_url = function($val) {
        return function_exists('ppb_clean_document_url') ? ppb_clean_document_url($val) : esc_url_raw((string) $val);
    };

    $links = array();
    if (!empty($kr['eviden_links']) && is_array($kr['eviden_links'])) {
        foreach ($kr['eviden_links'] as $ev) {
            if (!is_array($ev)) continue;
            $u = $clean_url($ev['url'] ?? '');
            $l = sanitize_text_field($ev['label'] ?? '');
            if ($u !== '' || $l !== '') {
                $links[] = array(
                    'label' => $l !== '' ? $l : ($def_kr['label_tombol'] ?? 'Eviden Drive'),
                    'url'   => $u,
                );
            }
        }
    }

    $legacy_url = $clean_url($kr['drive_url'] ?? '');
    $legacy_lbl = sanitize_text_field($kr['label_tombol'] ?? ($def_kr['label_tombol'] ?? 'Eviden Drive'));
    if (empty($links)) {
        $links[] = array(
            'label' => $legacy_lbl,
            'url'   => $legacy_url,
        );
    } elseif ($legacy_url !== '') {
        $found = false;
        foreach ($links as $ev) {
            if ($ev['url'] === $legacy_url) { $found = true; break; }
        }
        if (!$found && empty($links[0]['url'])) {
            $links[0]['url'] = $legacy_url;
        }
    }

    $primary_url = '';
    $primary_lbl = $legacy_lbl;
    foreach ($links as $ev) {
        if (!empty($ev['url'])) {
            $primary_url = $ev['url'];
            $primary_lbl = $ev['label'];
            break;
        }
    }

    return array(
        'eviden_links' => $links,
        'drive_url'    => $primary_url,
        'label_tombol' => $primary_lbl,
    );
}
}

if (!function_exists('ppb_get_lamdik_settings')) {
function ppb_get_lamdik_settings() {
    $defaults = ppb_get_lamdik_defaults();
    $saved    = get_option('ppb_lamdik_settings', array());
    if (!is_array($saved) || empty($saved)) {
        return $defaults;
    }

    // Auto-migrasi v1 (flat general/kriteria/sertifikat) -> struktur terpisah Jurusan + Prodi
    if (empty($saved['schema_version']) || (empty($saved['prodi']) && (isset($saved['kriteria']) || isset($saved['general']) || isset($saved['sertifikat'])))) {
        $migrated = $defaults;
        $v1_gen   = isset($saved['general']) && is_array($saved['general']) ? $saved['general'] : array();
        $v1_krit  = isset($saved['kriteria']) && is_array($saved['kriteria']) ? $saved['kriteria'] : array();
        $v1_sert  = isset($saved['sertifikat']) && is_array($saved['sertifikat']) ? $saved['sertifikat'] : array();

        foreach (array('renstra_url', 'renop_url', 'upm_portal_url') as $jk) {
            if (!empty($v1_gen[$jk])) {
                $migrated['jurusan'][$jk] = (string) $v1_gen[$jk];
            }
        }
        foreach (array('folder_utama_url', 'led_url', 'lkps_url', 'matriks_url') as $pk) {
            if (!empty($v1_gen[$pk])) {
                $migrated['prodi']['s1']['general'][$pk] = (string) $v1_gen[$pk];
            }
        }
        foreach ($migrated['prodi']['s1']['kriteria'] as $idx => $def_k) {
            if (isset($v1_krit[$idx]) && is_array($v1_krit[$idx])) {
                $norm_ev = ppb_lamdik_normalize_eviden_links($v1_krit[$idx], $def_k);
                $migrated['prodi']['s1']['kriteria'][$idx]['label_tombol'] = $norm_ev['label_tombol'];
                $migrated['prodi']['s1']['kriteria'][$idx]['drive_url']    = $norm_ev['drive_url'];
                $migrated['prodi']['s1']['kriteria'][$idx]['eviden_links'] = $norm_ev['eviden_links'];
            }
        }
        foreach (array('s1', 's2', 's3') as $deg) {
            if (isset($v1_sert[$deg]) && is_array($v1_sert[$deg]) && isset($migrated['prodi'][$deg])) {
                $migrated['prodi'][$deg]['sertifikat'] = wp_parse_args($v1_sert[$deg], $migrated['prodi'][$deg]['sertifikat']);
            }
        }
        update_option('ppb_lamdik_settings_v1_backup', $saved, false);
        update_option('ppb_lamdik_settings', $migrated, false);
        return $migrated;
    }

    // Legacy IAPSK 1.0 titles -> auto-sync non-destruktif ke nomenklatur IAPSK 3.0 saat schema_version < 3
    $legacy_v1_titles = array(
        'Visi, Misi, Tujuan, dan Strategi',
        'Tata Pamong, Tata Kelola, dan Kerjasama',
        'Kemahasiswaan & Lulusan',
        'Sumber Daya Manusia (Dosen)',
        'Keuangan, Sarana, dan Prasarana',
        'Pendidikan & Kurikulum OBE',
        'Penelitian Dosen & Mahasiswa',
        'Pengabdian kepada Masyarakat (PkM)',
        'Luaran, Capaian & Penjaminan Mutu',
    );
    $needs_v3_upgrade = ((int) ($saved['schema_version'] ?? 0) < 3);

    $merged = $defaults;
    if (!empty($saved['jurusan']) && is_array($saved['jurusan'])) {
        $merged['jurusan'] = wp_parse_args($saved['jurusan'], $defaults['jurusan']);
    }

    foreach ($defaults['prodi'] as $slug => $def_p) {
        $sp = isset($saved['prodi'][$slug]) && is_array($saved['prodi'][$slug]) ? $saved['prodi'][$slug] : array();
        if (!empty($sp['general']) && is_array($sp['general'])) {
            $merged['prodi'][$slug]['general'] = wp_parse_args($sp['general'], $def_p['general']);
            $merged['prodi'][$slug]['general']['show_drive_links'] = array_key_exists('show_drive_links', $sp['general'])
                ? !empty($sp['general']['show_drive_links'])
                : true;
        }
        if (!empty($sp['sertifikat']) && is_array($sp['sertifikat'])) {
            $merged['prodi'][$slug]['sertifikat'] = wp_parse_args($sp['sertifikat'], $def_p['sertifikat']);
        }
        if (!empty($sp['kriteria']) && is_array($sp['kriteria'])) {
            foreach ($def_p['kriteria'] as $idx => $def_k) {
                $sk = isset($sp['kriteria'][$idx]) && is_array($sp['kriteria'][$idx]) ? $sp['kriteria'][$idx] : array();
                $row = wp_parse_args($sk, $def_k);
                // Selalu lengkapi metadata IAPSK 3.0 terbaru
                $row['syarat_perlu']   = $def_k['syarat_perlu'] ?? '';
                $row['dok_categories'] = $def_k['dok_categories'] ?? array();
                $row['internal_links'] = $def_k['internal_links'] ?? array();
                $row['hide_drive']     = !empty($sk['hide_drive']);
                if ($needs_v3_upgrade && (empty($sk['judul']) || in_array(trim((string) $sk['judul']), $legacy_v1_titles, true))) {
                    $row['judul']       = $def_k['judul'];
                    $row['tag_ringkas'] = $def_k['tag_ringkas'];
                }
                if (strpos((string) ($row['tag_ringkas'] ?? ''), '★') !== false || stripos((string) ($row['tag_ringkas'] ?? ''), 'Syarat Perlu Unggul') !== false) {
                    $row['tag_ringkas'] = $def_k['tag_ringkas'];
                }
                if (strpos((string) ($row['deskripsi'] ?? ''), '★') !== false || stripos((string) ($row['deskripsi'] ?? ''), '(Syarat Perlu Unggul)') !== false) {
                    $row['deskripsi'] = str_replace(array(' (Syarat Perlu Unggul)', '★ '), array('', ''), (string) $row['deskripsi']);
                }
                $norm_ev = ppb_lamdik_normalize_eviden_links($sk, $def_k);
                $row['label_tombol'] = $norm_ev['label_tombol'];
                $row['drive_url']    = $norm_ev['drive_url'];
                $row['eviden_links'] = $norm_ev['eviden_links'];
                $merged['prodi'][$slug]['kriteria'][$idx] = $row;
            }
        }
    }

    if ($needs_v3_upgrade) {
        $merged['schema_version'] = 3;
        update_option('ppb_lamdik_settings', $merged, false);
    }

    return $merged;
}
}

if (!function_exists('ppb_save_lamdik_settings')) {
function ppb_save_lamdik_settings($raw) {
    $defaults = ppb_get_lamdik_defaults();
    $clean_url = function($val) {
        return function_exists('ppb_clean_document_url') ? ppb_clean_document_url($val) : esc_url_raw((string) $val);
    };

    $out = $defaults;
    $out['schema_version'] = 3;

    $raw_jur = isset($raw['jurusan']) && is_array($raw['jurusan']) ? wp_unslash($raw['jurusan']) : array();
    $out['jurusan']['renstra_url']    = $clean_url($raw_jur['renstra_url'] ?? '');
    $out['jurusan']['renop_url']      = $clean_url($raw_jur['renop_url'] ?? '');
    $upm_clean                        = $clean_url($raw_jur['upm_portal_url'] ?? '');
    $out['jurusan']['upm_portal_url'] = $upm_clean !== '' ? $upm_clean : $defaults['jurusan']['upm_portal_url'];

    $raw_prodi = isset($raw['prodi']) && is_array($raw['prodi']) ? wp_unslash($raw['prodi']) : array();
    foreach ($defaults['prodi'] as $slug => $def_p) {
        $rp = isset($raw_prodi[$slug]) && is_array($raw_prodi[$slug]) ? $raw_prodi[$slug] : array();

        $rg = isset($rp['general']) && is_array($rp['general']) ? $rp['general'] : array();
        $out['prodi'][$slug]['general'] = array(
            'show_drive_links' => !empty($rg['show_drive_links']),
            'folder_utama_url' => $clean_url($rg['folder_utama_url'] ?? ''),
            'led_url'          => $clean_url($rg['led_url'] ?? ''),
            'lkps_url'         => $clean_url($rg['lkps_url'] ?? ''),
            'matriks_url'      => $clean_url($rg['matriks_url'] ?? ''),
            'kurikulum_label'  => sanitize_text_field($rg['kurikulum_label'] ?? $def_p['general']['kurikulum_label']) ?: $def_p['general']['kurikulum_label'],
        );

        $rk_list = isset($rp['kriteria']) && is_array($rp['kriteria']) ? $rp['kriteria'] : array();
        foreach ($def_p['kriteria'] as $idx => $def_k) {
            $rk = isset($rk_list[$idx]) && is_array($rk_list[$idx]) ? $rk_list[$idx] : array();
            $norm_ev = ppb_lamdik_normalize_eviden_links($rk, $def_k);
            $out['prodi'][$slug]['kriteria'][$idx] = array(
                'kode'           => $def_k['kode'],
                'judul'          => sanitize_text_field($rk['judul'] ?? $def_k['judul']) ?: $def_k['judul'],
                'syarat_perlu'   => $def_k['syarat_perlu'] ?? '',
                'dok_categories' => $def_k['dok_categories'] ?? array(),
                'deskripsi'      => sanitize_textarea_field($rk['deskripsi'] ?? $def_k['deskripsi']) ?: $def_k['deskripsi'],
                'tag_ringkas'    => sanitize_text_field($rk['tag_ringkas'] ?? $def_k['tag_ringkas']) ?: $def_k['tag_ringkas'],
                'internal_links' => $def_k['internal_links'],
                'hide_drive'     => !empty($rk['hide_drive']),
                'label_tombol'   => $norm_ev['label_tombol'],
                'drive_url'      => $norm_ev['drive_url'],
                'eviden_links'   => $norm_ev['eviden_links'],
            );
        }

        $rs = isset($rp['sertifikat']) && is_array($rp['sertifikat']) ? $rp['sertifikat'] : array();
        $def_s = $def_p['sertifikat'];
        $peringkat_in = sanitize_text_field($rs['peringkat'] ?? '');
        if ($peringkat_in === '' && !empty($rs['peringkat_preset']) && $rs['peringkat_preset'] !== '__custom__') {
            $peringkat_in = sanitize_text_field($rs['peringkat_preset']);
        }
        $riwayat_out = array();
        if (!empty($rs['riwayat_sk']) && is_array($rs['riwayat_sk'])) {
            foreach ($rs['riwayat_sk'] as $rr) {
                if (!is_array($rr)) {
                    continue;
                }
                $r_periode = sanitize_text_field($rr['periode'] ?? '');
                $r_no_sk   = sanitize_text_field($rr['no_sk'] ?? '');
                $r_cert    = $clean_url($rr['cert_url'] ?? '');
                $r_sk      = $clean_url($rr['sk_url'] ?? '');
                if ($r_periode === '' && $r_no_sk === '' && $r_cert === '' && $r_sk === '') {
                    continue;
                }
                $riwayat_out[] = array(
                    'periode'   => $r_periode,
                    'peringkat' => sanitize_text_field($rr['peringkat'] ?? ''),
                    'lembaga'   => sanitize_text_field($rr['lembaga'] ?? 'BAN-PT'),
                    'no_sk'     => $r_no_sk,
                    'cert_url'  => $r_cert,
                    'sk_url'    => $r_sk,
                    'catatan'   => sanitize_text_field($rr['catatan'] ?? ''),
                );
            }
        }
        $out['prodi'][$slug]['sertifikat'] = array(
            'peringkat'    => $peringkat_in !== '' ? $peringkat_in : $def_s['peringkat'],
            'lembaga'      => sanitize_text_field($rs['lembaga'] ?? $def_s['lembaga']) ?: $def_s['lembaga'],
            'no_sk'        => sanitize_text_field($rs['no_sk'] ?? $def_s['no_sk']) ?: $def_s['no_sk'],
            'masa_berlaku' => sanitize_text_field($rs['masa_berlaku'] ?? $def_s['masa_berlaku']) ?: $def_s['masa_berlaku'],
            'cert_url'     => $clean_url($rs['cert_url'] ?? ''),
            'sk_url'       => $clean_url($rs['sk_url'] ?? ''),
            'riwayat_sk'   => $riwayat_out,
        );
    }

    update_option('ppb_lamdik_settings', $out, false);
    return $out;
}
}

/* ========================================================================== */
/* 2. HALAMAN ADMIN: PENGATURAN AKREDITASI & LAMDIK PER PRODI + JURUSAN       */
/* ========================================================================== */

if (!function_exists('ppb_render_lamdik_admin_page')) {
function ppb_render_lamdik_admin_page() {
    if (!current_user_can('edit_posts')) {
        wp_die('Anda tidak memiliki izin mengakses halaman ini.');
    }

    if (function_exists('ppb_admin_enqueue_media_assets')) {
        ppb_admin_enqueue_media_assets();
    }

    $notice = '';
    if (isset($_POST['ppb_save_lamdik_submit']) && check_admin_referer('ppb_lamdik_save_action', 'ppb_lamdik_nonce')) {
        $settings = ppb_save_lamdik_settings($_POST);
        $notice = '<div class="notice notice-success is-dismissible"><p><strong>✅ Pengaturan Akreditasi &amp; 9 Kriteria LAMDIK IAPSK 3.0 (Level Jurusan + Seluruh Prodi) berhasil disimpan!</strong> Perubahan langsung aktif di <code>/akreditasi/</code>, <code>/akreditasi/s1/</code>, <code>/akreditasi/s2/</code>, <code>/akreditasi/s3/</code>, <code>/akreditasi/sertifikat/</code>, dan <code>/akreditasi/upm/</code>.</p></div>';
    } else {
        $settings = ppb_get_lamdik_settings();
    }

    $prodi_units = function_exists('ppb_get_prodi_units') ? ppb_get_prodi_units(false) : array();
    $status_opts = ppb_get_lamdik_status_options();
    $jur         = $settings['jurusan'];
    $active_tab  = isset($_GET['unit']) ? sanitize_key(wp_unslash($_GET['unit'])) : 's1';
    if ($active_tab !== 'jurusan' && !isset($prodi_units[$active_tab])) {
        $active_tab = 's1';
    }

    $count_filled_prodi = function($p_cfg) {
        $cnt = 0;
        foreach ($p_cfg['kriteria'] ?? array() as $kr) {
            foreach ($kr['eviden_links'] ?? array() as $ev) {
                if (!empty($ev['url'])) { $cnt++; break; }
            }
        }
        return $cnt;
    };
    $force_lam_sub = isset($_POST['ppb_save_lamdik_submit']) ? '' : '';
    ?>
    <div class="wrap ppb-sc-wrap">
        <style>
            .ppb-eviden-row { display: grid; grid-template-columns: 230px 1fr auto; gap: 10px; align-items: center; background: var(--shadcn-surface, #fafafa); border: 1px solid var(--shadcn-border, #e4e4e7); border-radius: calc(var(--shadcn-radius, 0.5rem) - 2px); padding: 8px 10px; margin-bottom: 8px; }
            @media (max-width: 860px) { .ppb-eviden-row { grid-template-columns: 1fr; } }
        </style>

        <div class="ppb-sc-page-header">
            <div>
                <span class="ppb-sc-page-kicker">LAMDIK IAPSK 3.0 &middot; LED 3.0 &amp; DKPS 3.0 (Permendiktisaintek 39/2025)</span>
                <h1 class="ppb-sc-page-title">🏅 Pengaturan Akreditasi &amp; 9 Kriteria LAMDIK (IAPSK 3.0)</h1>
                <p class="ppb-sc-page-desc">
                    Kelola <strong>Dokumen Induk</strong>, <strong>9 Kriteria Eviden Drive Asesor</strong>, serta <strong>Status Akreditasi IAPSK 3.0</strong> secara terpisah untuk Level Jurusan, S1, S2, S3 &amp; Prodi baru.
                </p>
            </div>
            <div class="ppb-sc-page-actions">
                <a href="<?php echo esc_url(admin_url('admin.php?page=ppb-lamdik-data-center&tab=matriks')); ?>" class="ppb-sc-btn ppb-sc-btn-primary ppb-sc-btn-sm">⚡ Bulk Snapshot, Sheet &amp; Grafik</a>
                <a href="<?php echo esc_url(home_url('/akreditasi/')); ?>" target="_blank" class="ppb-sc-btn ppb-sc-btn-gold ppb-sc-btn-sm">↗ Lihat /akreditasi/</a>
                <a href="<?php echo esc_url(admin_url('admin.php?page=ppb-unit-registry')); ?>" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm">🏛️ Kelola Prodi Jurusan</a>
            </div>
        </div>

        <?php echo $notice; ?>
        <?php if (function_exists('ppb_lamdik_render_admin_override_notice')) echo ppb_lamdik_render_admin_override_notice(array('dashboard', 'bkd', 'tracer_study', 'luaran', 'keuangan', 'rekognisi_mitra', 'ami_ppepp', 'capaian_studi')); ?>

        <div class="ppb-sc-tabs-list" id="ppb-lamdik-admin-tabs" role="tablist">
            <button type="button" class="ppb-sc-tab-trigger ppb-lam-tab-btn <?php echo $active_tab === 'jurusan' ? 'is-active' : ''; ?>" data-lam-tab="jurusan">
                🏛️ Level Jurusan PPB
            </button>
            <?php foreach ($prodi_units as $slug => $pmeta) :
                $pcfg     = $settings['prodi'][$slug] ?? ppb_get_lamdik_prodi_defaults($slug, $pmeta);
                $k_cnt    = $count_filled_prodi($pcfg);
                $is_pub_d = !array_key_exists('show_drive_links', $pcfg['general'] ?? array()) || !empty($pcfg['general']['show_drive_links']);
            ?>
                <button type="button" class="ppb-sc-tab-trigger ppb-lam-tab-btn <?php echo $active_tab === $slug ? 'is-active' : ''; ?>" data-lam-tab="<?php echo esc_attr($slug); ?>">
                    🎓 <?php echo esc_html($pmeta['tab_label'] ?: $pmeta['kode']); ?>
                    <span class="ppb-sc-badge ppb-sc-badge-secondary"><?php echo (int) $k_cnt; ?>/9</span>
                    <?php if (!$is_pub_d) : ?>
                        <span class="ppb-sc-badge ppb-sc-badge-destructive">🔒 Privat</span>
                    <?php endif; ?>
                </button>
            <?php endforeach; ?>
        </div>

        <form method="post" action="">
            <?php wp_nonce_field('ppb_lamdik_save_action', 'ppb_lamdik_nonce'); ?>

            <!-- PANEL LEVEL JURUSAN PPB -->
            <div class="ppb-lam-pane" data-lam-pane="jurusan" style="display:<?php echo $active_tab === 'jurusan' ? 'block' : 'none'; ?>;">
                <div class="ppb-sc-card" style="margin-bottom:18px;">
                    <div class="ppb-sc-card-header">
                        <div>
                            <h2 class="ppb-sc-card-title">🏛️ Dokumen Payung Mutu Tingkat Jurusan PPB FIP UNM</h2>
                            <p class="ppb-sc-card-desc">Renstra Jurusan, Renop Tahunan, dan Portal SPMI/UPM berlaku sebagai payung tata kelola Jurusan PPB (SPMI PPEPP) dan terhubung otomatis ke <code>/akreditasi/upm/</code>.</p>
                        </div>
                    </div>
                    <div class="ppb-sc-card-body">
                        <div class="ppb-sc-grid-2">
                            <div class="ppb-sc-field">
                                <label class="ppb-sc-label">🧭 Dokumen Renstra Jurusan PPB (2024–2028) &rarr; /akreditasi/upm/</label>
                                <?php ppb_render_media_url_control(array('id' => 'lam_jur_renstra', 'name' => 'jurusan[renstra_url]', 'value' => $jur['renstra_url'], 'placeholder' => 'https://drive.google.com/file/d/... atau upload PDF')); ?>
                            </div>
                            <div class="ppb-sc-field">
                                <label class="ppb-sc-label">📋 Dokumen Renop Tahunan Jurusan PPB &rarr; /akreditasi/upm/</label>
                                <?php ppb_render_media_url_control(array('id' => 'lam_jur_renop', 'name' => 'jurusan[renop_url]', 'value' => $jur['renop_url'], 'placeholder' => 'https://drive.google.com/file/d/... atau upload PDF')); ?>
                            </div>
                            <div class="ppb-sc-field" style="grid-column:1 / -1;">
                                <label class="ppb-sc-label">🏛️ URL Portal Sistem Penjaminan Mutu Internal (UPM / LPM UNM)</label>
                                <?php ppb_render_media_url_control(array('id' => 'lam_jur_upm', 'name' => 'jurusan[upm_portal_url]', 'value' => $jur['upm_portal_url'], 'placeholder' => 'https://bpm.unm.ac.id/')); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- PANEL PER PRODI (S1, S2, S3, ...) -->
            <?php foreach ($prodi_units as $slug => $pmeta) :
                $pcfg        = $settings['prodi'][$slug] ?? ppb_get_lamdik_prodi_defaults($slug, $pmeta);
                $gen         = $pcfg['general'];
                $krit        = $pcfg['kriteria'];
                $sd          = $pcfg['sertifikat'];
                $is_preset   = isset($status_opts[$sd['peringkat']]);
                $show_drives = !array_key_exists('show_drive_links', $gen) || !empty($gen['show_drive_links']);
                $k_filled    = $count_filled_prodi($pcfg);
            ?>
            <div class="ppb-lam-pane" data-lam-pane="<?php echo esc_attr($slug); ?>" style="display:<?php echo $active_tab === $slug ? 'block' : 'none'; ?>;">
                <div data-sc-tabs data-sc-persist="ppb_lam_sub_<?php echo esc_attr($slug); ?>">
                    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px;margin-bottom:14px;">
                        <div class="ppb-sc-tabs-list" role="tablist" style="margin-bottom:0;">
                            <button type="button" class="ppb-sc-tab-trigger is-active" data-sc-tab-trigger="induk">📁 Dokumen Induk &amp; Akses</button>
                            <button type="button" class="ppb-sc-tab-trigger" data-sc-tab-trigger="kriteria">📑 9 Kriteria Eviden (<?php echo (int) $k_filled; ?>/9)</button>
                            <button type="button" class="ppb-sc-tab-trigger" data-sc-tab-trigger="sertifikat">🎓 Sertifikat &amp; Status</button>
                        </div>
                        <a href="<?php echo esc_url(home_url('/akreditasi/' . $slug . '/')); ?>" target="_blank" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm">
                            ↗ Pratinjau /akreditasi/<?php echo esc_html($slug); ?>/
                        </a>
                    </div>

                    <!-- SUB-TAB 1: DOKUMEN INDUK PRODI -->
                    <div class="ppb-sc-tab-panel is-active" data-sc-tab-panel="induk">
                        <div class="ppb-sc-card" style="margin-bottom:18px;">
                            <div class="ppb-sc-card-header">
                                <div>
                                    <h2 class="ppb-sc-card-title">📁 Dokumen Induk Akreditasi IAPSK 3.0 — <?php echo esc_html($pmeta['nama']); ?></h2>
                                    <p class="ppb-sc-card-desc">Tautan Folder Utama Bukti Fisik, <strong>LED 3.0</strong>, <strong>DKPS 3.0</strong>, dan Matriks Penilaian jenjang <strong><?php echo esc_html($pmeta['kode']); ?></strong>.</p>
                                </div>
                                <span class="ppb-sc-badge <?php echo $show_drives ? 'ppb-sc-badge-success' : 'ppb-sc-badge-destructive'; ?>">
                                    <?php echo $show_drives ? '🟢 Tampil di Publik' : '🔒 Disembunyikan dari Publik'; ?>
                                </span>
                            </div>
                            <div class="ppb-sc-card-body">
                                <label class="ppb-sc-switch-row" style="margin-bottom:16px;">
                                    <span class="ppb-sc-switch">
                                        <input type="checkbox" name="prodi[<?php echo esc_attr($slug); ?>][general][show_drive_links]" value="1" <?php checked($show_drives, true); ?> />
                                        <span class="ppb-sc-switch-track"></span>
                                    </span>
                                    <span>
                                        <strong style="display:block;font-size:13px;color:var(--shadcn-fg,#09090b);">Tampilkan Tautan Google Drive ke Publik &amp; Asesor (Mode Masa Akreditasi)</strong>
                                        <span class="ppb-sc-hint">Nonaktifkan jika prodi sedang tidak masa akreditasi agar seluruh URL Drive dan Eviden K1–K9 disembunyikan dari HTML publik (data tersimpan aman).</span>
                                    </span>
                                </label>

                                <div class="ppb-sc-grid-2">
                                    <div class="ppb-sc-field">
                                        <label class="ppb-sc-label">🗂️ Folder Utama Bukti Fisik IAPSK 3.0 <?php echo esc_html($pmeta['kode']); ?></label>
                                        <?php ppb_render_media_url_control(array('id' => 'lam_' . $slug . '_folder', 'name' => 'prodi[' . $slug . '][general][folder_utama_url]', 'value' => $gen['folder_utama_url'], 'placeholder' => 'https://drive.google.com/drive/folders/...')); ?>
                                    </div>
                                    <div class="ppb-sc-field">
                                        <label class="ppb-sc-label">📘 Laporan Evaluasi Diri (LED 3.0) <?php echo esc_html($pmeta['kode']); ?></label>
                                        <?php ppb_render_media_url_control(array('id' => 'lam_' . $slug . '_led', 'name' => 'prodi[' . $slug . '][general][led_url]', 'value' => $gen['led_url'], 'placeholder' => 'https://drive.google.com/file/d/...')); ?>
                                    </div>
                                    <div class="ppb-sc-field">
                                        <label class="ppb-sc-label">📊 Data Kinerja Program Studi (DKPS 3.0) <?php echo esc_html($pmeta['kode']); ?></label>
                                        <?php ppb_render_media_url_control(array('id' => 'lam_' . $slug . '_lkps', 'name' => 'prodi[' . $slug . '][general][lkps_url]', 'value' => $gen['lkps_url'], 'placeholder' => 'https://drive.google.com/file/d/... (Excel/PDF DKPS 3.0)')); ?>
                                    </div>
                                    <div class="ppb-sc-field">
                                        <label class="ppb-sc-label">⚖️ Matriks Penilaian 3.0 <?php echo esc_html($pmeta['kode']); ?></label>
                                        <?php ppb_render_media_url_control(array('id' => 'lam_' . $slug . '_matriks', 'name' => 'prodi[' . $slug . '][general][matriks_url]', 'value' => $gen['matriks_url'], 'placeholder' => 'https://drive.google.com/file/d/...')); ?>
                                    </div>
                                    <div class="ppb-sc-field" style="grid-column:1 / -1;">
                                        <label class="ppb-sc-label">🎓 Label Ringkas Kurikulum &amp; KKNI (tampil di kartu ringkasan publik)</label>
                                        <input type="text" class="ppb-sc-input" name="prodi[<?php echo esc_attr($slug); ?>][general][kurikulum_label]" value="<?php echo esc_attr($gen['kurikulum_label'] ?? ''); ?>" />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- SUB-TAB 2: 9 KRITERIA LAMDIK PRODI (ACCORDION CARDS) -->
                    <div class="ppb-sc-tab-panel" data-sc-tab-panel="kriteria">
                        <div class="ppb-sc-toolbar">
                            <div>
                                <strong style="font-size:14px;color:var(--shadcn-fg,#09090b);">📑 Eviden 9 Kriteria LAMDIK IAPSK 3.0 — <?php echo esc_html($pmeta['nama']); ?></strong>
                                <p class="ppb-sc-hint" style="margin-top:2px;">Klik kriteria untuk mengelola ringkasan LED 3.0 dan daftar tautan Google Drive Asesor.</p>
                            </div>
                            <div style="display:flex;gap:6px;">
                                <button type="button" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm" data-sc-details-action="open" data-sc-details-target="#ppb-lam-krit-acc-<?php echo esc_attr($slug); ?>">Buka Semua</button>
                                <button type="button" class="ppb-sc-btn ppb-sc-btn-ghost ppb-sc-btn-sm" data-sc-details-action="close" data-sc-details-target="#ppb-lam-krit-acc-<?php echo esc_attr($slug); ?>">Tutup Semua</button>
                            </div>
                        </div>

                        <div id="ppb-lam-krit-acc-<?php echo esc_attr($slug); ?>" class="ppb-sc-stack" style="margin-bottom:18px;">
                            <?php foreach ($krit as $idx => $kr) :
                                $ev_links = !empty($kr['eviden_links']) && is_array($kr['eviden_links'])
                                    ? $kr['eviden_links']
                                    : array(array('label' => $kr['label_tombol'] ?? ('Eviden Drive K' . ($idx + 1)), 'url' => $kr['drive_url'] ?? ''));
                                $is_k_hidden = !empty($kr['hide_drive']);
                                $filled_ev_n = 0;
                                foreach ($ev_links as $ev_chk) {
                                    if (!empty(trim((string) ($ev_chk['url'] ?? '')))) {
                                        $filled_ev_n++;
                                    }
                                }
                            ?>
                                <details class="ppb-sc-accordion-card ppb-lam-krit-card" data-krit-wrap="<?php echo esc_attr($slug . '_' . $idx); ?>">
                                    <summary>
                                        <span class="ppb-sc-accordion-card-left">
                                            <span class="ppb-sc-badge ppb-sc-badge-default ppb-sc-mono">K<?php echo (int) ($idx + 1); ?></span>
                                            <strong style="font-size:13.5px;color:var(--shadcn-fg,#09090b);"><?php echo esc_html($kr['judul']); ?></strong>
                                        </span>
                                        <span class="ppb-sc-accordion-card-right">
                                            <span class="ppb-sc-badge <?php echo $filled_ev_n > 0 ? 'ppb-sc-badge-success' : 'ppb-sc-badge-outline'; ?>">
                                                <?php echo (int) $filled_ev_n; ?> tautan
                                            </span>
                                            <?php if ($is_k_hidden) : ?>
                                                <span class="ppb-sc-badge ppb-sc-badge-destructive">🔒 Privat</span>
                                            <?php endif; ?>
                                        </span>
                                    </summary>
                                    <div class="ppb-sc-accordion-card-body">
                                        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;padding-bottom:10px;border-bottom:1px solid var(--shadcn-border,#e4e4e7);">
                                            <span class="ppb-sc-hint">Atur ringkasan eviden dan visibilitas tautan Google Drive kriteria K<?php echo (int) ($idx + 1); ?>.</span>
                                            <label class="ppb-sc-switch">
                                                <input type="checkbox" name="prodi[<?php echo esc_attr($slug); ?>][kriteria][<?php echo (int) $idx; ?>][hide_drive]" value="1" <?php checked($is_k_hidden, true); ?> />
                                                <span class="ppb-sc-switch-track"></span>
                                                <span>🔒 Sembunyikan Drive K<?php echo (int) ($idx + 1); ?></span>
                                            </label>
                                        </div>

                                        <div style="display:grid;grid-template-columns:2fr 1fr;gap:12px;margin-bottom:14px;">
                                            <div class="ppb-sc-field">
                                                <label class="ppb-sc-label">Ringkasan Evaluasi, Refleksi &amp; Butir Eviden <?php echo esc_html($pmeta['kode']); ?> (LED 3.0)</label>
                                                <textarea class="ppb-sc-textarea" name="prodi[<?php echo esc_attr($slug); ?>][kriteria][<?php echo (int) $idx; ?>][deskripsi]" rows="2"><?php echo esc_textarea($kr['deskripsi'] ?? ''); ?></textarea>
                                            </div>
                                            <div class="ppb-sc-field">
                                                <label class="ppb-sc-label">Tag Sorotan Hijau</label>
                                                <input type="text" class="ppb-sc-input" name="prodi[<?php echo esc_attr($slug); ?>][kriteria][<?php echo (int) $idx; ?>][tag_ringkas]" value="<?php echo esc_attr($kr['tag_ringkas'] ?? ''); ?>" />
                                            </div>
                                        </div>

                                        <div class="ppb-eviden-list" data-prodi="<?php echo esc_attr($slug); ?>" data-kidx="<?php echo (int) $idx; ?>">
                                            <label class="ppb-sc-label" style="display:block;margin-bottom:6px;">📂 Tautan Eviden Google Drive / PDF untuk Asesor:</label>
                                            <?php foreach ($ev_links as $eidx => $ev) :
                                                $input_id = 'lam_ev_' . $slug . '_' . $idx . '_' . $eidx;
                                            ?>
                                                <div class="ppb-eviden-row">
                                                    <input type="text"
                                                           class="ppb-sc-input"
                                                           name="prodi[<?php echo esc_attr($slug); ?>][kriteria][<?php echo (int) $idx; ?>][eviden_links][<?php echo (int) $eidx; ?>][label]"
                                                           value="<?php echo esc_attr($ev['label'] ?? ''); ?>"
                                                           placeholder="Label Tombol Eviden (mis. Folder K<?php echo (int) ($idx + 1); ?> / DKPS)" />
                                                    <div>
                                                        <?php ppb_render_media_url_control(array(
                                                            'id'          => $input_id,
                                                            'name'        => 'prodi[' . $slug . '][kriteria][' . $idx . '][eviden_links][' . $eidx . '][url]',
                                                            'value'       => $ev['url'] ?? '',
                                                            'placeholder' => 'https://drive.google.com/drive/folders/... atau upload berkas',
                                                        )); ?>
                                                    </div>
                                                    <button type="button" class="ppb-sc-btn ppb-sc-btn-destructive ppb-sc-btn-icon ppb-remove-eviden-btn" title="Hapus tautan eviden">✕</button>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <button type="button" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm ppb-add-eviden-btn" data-prodi="<?php echo esc_attr($slug); ?>" data-kidx="<?php echo (int) $idx; ?>" style="margin-top:4px;">+ Tambah Tautan Eviden Drive K<?php echo (int) ($idx + 1); ?></button>
                                    </div>
                                </details>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- SUB-TAB 3: SERTIFIKAT & SK PRODI (STATUS IAPSK 3.0) -->
                    <div class="ppb-sc-tab-panel" data-sc-tab-panel="sertifikat">
                        <div class="ppb-sc-card" style="margin-bottom:18px;">
                            <div class="ppb-sc-card-header">
                                <div>
                                    <h2 class="ppb-sc-card-title">🎓 Sertifikat &amp; Status Akreditasi Resmi (IAPSK 3.0) — <?php echo esc_html($pmeta['nama']); ?></h2>
                                    <p class="ppb-sc-card-desc">Standar IAPSK 3.0 (Permendiktisaintek 39/2025): Terhubung otomatis ke <code>/akreditasi/sertifikat/</code>, Beranda, dan <code>/profil/visi-keilmuan/</code>.</p>
                                </div>
                            </div>
                            <div class="ppb-sc-card-body">
                                <div class="ppb-sc-grid-2" style="margin-bottom:14px;">
                                    <div class="ppb-sc-field">
                                        <label class="ppb-sc-label">Status / Peringkat Akreditasi (IAPSK 3.0)</label>
                                        <select class="ppb-sc-select ppb-lam-status-preset" data-target="lam_peringkat_<?php echo esc_attr($slug); ?>" name="prodi[<?php echo esc_attr($slug); ?>][sertifikat][peringkat_preset]">
                                            <?php foreach ($status_opts as $opt_val => $opt_lbl) : ?>
                                                <option value="<?php echo esc_attr($opt_val); ?>" <?php selected($sd['peringkat'], $opt_val); ?>><?php echo esc_html($opt_lbl); ?></option>
                                            <?php endforeach; ?>
                                            <option value="__custom__" <?php selected(!$is_preset); ?>>✏️ Teks Kustom (ubah di kotak bawah)...</option>
                                        </select>
                                        <input type="text" id="lam_peringkat_<?php echo esc_attr($slug); ?>" name="prodi[<?php echo esc_attr($slug); ?>][sertifikat][peringkat]" value="<?php echo esc_attr($sd['peringkat']); ?>" placeholder="Tulis atau pilih status di atas" class="ppb-sc-input" style="font-weight:600;" />
                                    </div>
                                    <div class="ppb-sc-field">
                                        <label class="ppb-sc-label">Lembaga Akreditasi</label>
                                        <input type="text" class="ppb-sc-input" name="prodi[<?php echo esc_attr($slug); ?>][sertifikat][lembaga]" value="<?php echo esc_attr($sd['lembaga']); ?>" />
                                    </div>
                                    <div class="ppb-sc-field">
                                        <label class="ppb-sc-label">Nomor SK Resmi</label>
                                        <input type="text" class="ppb-sc-input ppb-sc-mono" name="prodi[<?php echo esc_attr($slug); ?>][sertifikat][no_sk]" value="<?php echo esc_attr($sd['no_sk']); ?>" />
                                    </div>
                                    <div class="ppb-sc-field">
                                        <label class="ppb-sc-label">Masa Berlaku (Mis. 3 Tahun / 5 Tahun &middot; 2026 s.d. 2031)</label>
                                        <input type="text" class="ppb-sc-input" name="prodi[<?php echo esc_attr($slug); ?>][sertifikat][masa_berlaku]" value="<?php echo esc_attr($sd['masa_berlaku']); ?>" />
                                    </div>
                                </div>
                                <div class="ppb-sc-grid-2">
                                    <div class="ppb-sc-field">
                                        <label class="ppb-sc-label">📄 Tautan / File PDF Sertifikat <?php echo esc_html($pmeta['kode']); ?></label>
                                        <?php ppb_render_media_url_control(array('id' => 'lam_' . $slug . '_cert', 'name' => 'prodi[' . $slug . '][sertifikat][cert_url]', 'value' => $sd['cert_url'], 'placeholder' => 'https://drive.google.com/... atau upload PDF')); ?>
                                    </div>
                                    <div class="ppb-sc-field">
                                        <label class="ppb-sc-label">🏛️ Tautan / File SK Resmi <?php echo esc_html($pmeta['kode']); ?></label>
                                        <?php ppb_render_media_url_control(array('id' => 'lam_' . $slug . '_sk', 'name' => 'prodi[' . $slug . '][sertifikat][sk_url]', 'value' => $sd['sk_url'], 'placeholder' => 'https://drive.google.com/... atau upload PDF')); ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <?php $riwayat_list = isset($sd['riwayat_sk']) && is_array($sd['riwayat_sk']) ? $sd['riwayat_sk'] : array(); ?>
                        <div class="ppb-sc-card" style="margin-bottom:18px;">
                            <div class="ppb-sc-card-header">
                                <div>
                                    <h3 class="ppb-sc-card-title">🗄️ Arsip / Riwayat SK Akreditasi Lama (CPNS / PPPK &amp; Alumni) — <?php echo esc_html($pmeta['kode']); ?></h3>
                                    <p class="ppb-sc-card-desc">Simpan SK &amp; sertifikat periode sebelumnya (termasuk SK BAN-PT lama) agar alumni mudah mengunduhnya saat pendaftaran CPNS/PPPK atau verifikasi ijazah. Tampil otomatis di <code>/akreditasi/sertifikat/#arsip-sk</code>.</p>
                                </div>
                            </div>
                            <div class="ppb-sc-card-body">
                                <div class="ppb-riwayat-sk-list" data-prodi="<?php echo esc_attr($slug); ?>" style="display:flex;flex-direction:column;gap:12px;">
                                    <?php foreach ($riwayat_list as $ridx => $rr) : ?>
                                        <div class="ppb-riwayat-sk-row" style="border:1px solid var(--shadcn-border,#e4e4e7);border-radius:10px;padding:14px;background:var(--shadcn-muted,#fafafa);">
                                            <div class="ppb-sc-grid-2" style="margin-bottom:10px;">
                                                <div class="ppb-sc-field">
                                                    <label class="ppb-sc-label">Periode Berlaku</label>
                                                    <input type="text" class="ppb-sc-input" name="prodi[<?php echo esc_attr($slug); ?>][sertifikat][riwayat_sk][<?php echo (int) $ridx; ?>][periode]" value="<?php echo esc_attr($rr['periode'] ?? ''); ?>" placeholder="Contoh: 2018 s.d. 2023" />
                                                </div>
                                                <div class="ppb-sc-field">
                                                    <label class="ppb-sc-label">Peringkat / Status</label>
                                                    <input type="text" class="ppb-sc-input" name="prodi[<?php echo esc_attr($slug); ?>][sertifikat][riwayat_sk][<?php echo (int) $ridx; ?>][peringkat]" value="<?php echo esc_attr($rr['peringkat'] ?? ''); ?>" placeholder="Contoh: A / Unggul / B" />
                                                </div>
                                                <div class="ppb-sc-field">
                                                    <label class="ppb-sc-label">Lembaga</label>
                                                    <input type="text" class="ppb-sc-input" name="prodi[<?php echo esc_attr($slug); ?>][sertifikat][riwayat_sk][<?php echo (int) $ridx; ?>][lembaga]" value="<?php echo esc_attr($rr['lembaga'] ?? 'BAN-PT'); ?>" placeholder="BAN-PT atau LAMDIK" />
                                                </div>
                                                <div class="ppb-sc-field">
                                                    <label class="ppb-sc-label">Nomor SK Lama</label>
                                                    <input type="text" class="ppb-sc-input ppb-sc-mono" name="prodi[<?php echo esc_attr($slug); ?>][sertifikat][riwayat_sk][<?php echo (int) $ridx; ?>][no_sk]" value="<?php echo esc_attr($rr['no_sk'] ?? ''); ?>" placeholder="No. SK resmi" />
                                                </div>
                                            </div>
                                            <div class="ppb-sc-grid-2" style="margin-bottom:10px;">
                                                <div class="ppb-sc-field">
                                                    <label class="ppb-sc-label">Link / File PDF Sertifikat Lama</label>
                                                    <?php ppb_render_media_url_control(array('id' => 'lam_' . $slug . '_r_cert_' . (int) $ridx, 'name' => 'prodi[' . $slug . '][sertifikat][riwayat_sk][' . (int) $ridx . '][cert_url]', 'value' => $rr['cert_url'] ?? '', 'placeholder' => 'https://drive.google.com/... atau upload PDF')); ?>
                                                </div>
                                                <div class="ppb-sc-field">
                                                    <label class="ppb-sc-label">Link / File PDF SK Resmi Lama</label>
                                                    <?php ppb_render_media_url_control(array('id' => 'lam_' . $slug . '_r_sk_' . (int) $ridx, 'name' => 'prodi[' . $slug . '][sertifikat][riwayat_sk][' . (int) $ridx . '][sk_url]', 'value' => $rr['sk_url'] ?? '', 'placeholder' => 'https://drive.google.com/... atau upload PDF')); ?>
                                                </div>
                                            </div>
                                            <div style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap;">
                                                <div class="ppb-sc-field" style="flex:1;min-width:220px;">
                                                    <label class="ppb-sc-label">Catatan (opsional)</label>
                                                    <input type="text" class="ppb-sc-input" name="prodi[<?php echo esc_attr($slug); ?>][sertifikat][riwayat_sk][<?php echo (int) $ridx; ?>][catatan]" value="<?php echo esc_attr($rr['catatan'] ?? ''); ?>" placeholder="Mis. Untuk lulusan tahun 2018–2023" />
                                                </div>
                                                <button type="button" class="ppb-sc-btn ppb-sc-btn-destructive ppb-sc-btn-sm ppb-remove-riwayat-sk-btn">🗑️ Hapus Arsip</button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <button type="button" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm ppb-add-riwayat-sk-btn" data-prodi="<?php echo esc_attr($slug); ?>" style="margin-top:12px;">+ Tambah Arsip SK Lama</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>

            <div class="ppb-sc-sticky-bar">
                <span class="ppb-sc-hint">Seluruh perubahan pada Level Jurusan dan semua Prodi (S1, S2, S3) disimpan sekaligus.</span>
                <button type="submit" name="ppb_save_lamdik_submit" class="ppb-sc-btn ppb-sc-btn-primary">
                    💾 Simpan Pengaturan LAMDIK
                </button>
            </div>
        </form>

        <script>
        (function() {
            var tabBtns = document.querySelectorAll('#ppb-lamdik-admin-tabs .ppb-lam-tab-btn');
            var panes   = document.querySelectorAll('.ppb-lam-pane');
            tabBtns.forEach(function(btn) {
                btn.addEventListener('click', function() {
                    var target = btn.getAttribute('data-lam-tab');
                    tabBtns.forEach(function(b) { b.classList.remove('is-active'); });
                    btn.classList.add('is-active');
                    panes.forEach(function(p) {
                        p.style.display = (p.getAttribute('data-lam-pane') === target) ? 'block' : 'none';
                    });
                });
            });
            document.querySelectorAll('.ppb-lam-status-preset').forEach(function(sel) {
                sel.addEventListener('change', function() {
                    var tid = sel.getAttribute('data-target');
                    var inp = tid ? document.getElementById(tid) : null;
                    if (!inp) return;
                    if (sel.value !== '__custom__') {
                        inp.value = sel.value;
                    } else {
                        inp.focus();
                    }
                });
            });

            var rowCounter = 1000;
            document.addEventListener('click', function(e) {
                var addBtn = e.target.closest ? e.target.closest('.ppb-add-eviden-btn') : null;
                if (addBtn) {
                    var prodi = addBtn.getAttribute('data-prodi');
                    var kidx  = addBtn.getAttribute('data-kidx');
                    var wrap  = addBtn.previousElementSibling;
                    if (!wrap) return;
                    rowCounter++;
                    var idx = rowCounter;
                    var inputId = 'lam_ev_dyn_' + prodi + '_' + kidx + '_' + idx;
                    var row = document.createElement('div');
                    row.className = 'ppb-eviden-row';
                    row.innerHTML =
                        '<input type="text" class="ppb-sc-input" name="prodi[' + prodi + '][kriteria][' + kidx + '][eviden_links][' + idx + '][label]" value="Eviden Tambahan K' + (parseInt(kidx, 10) + 1) + '" placeholder="Label Tombol Eviden" />' +
                        '<div class="ppb-media-input-wrap" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;width:100%;">' +
                            '<input type="url" id="' + inputId + '" name="prodi[' + prodi + '][kriteria][' + kidx + '][eviden_links][' + idx + '][url]" value="" placeholder="https://drive.google.com/... atau upload berkas" class="regular-text ppb-sc-input ppb-media-url-input" style="flex:1;min-width:220px;" />' +
                            '<button type="button" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm ppb-media-pick-btn" data-target="' + inputId + '" data-title="Pilih atau Upload Berkas Eviden" data-button-text="Gunakan Berkas Ini" style="min-height:36px;white-space:nowrap;">📁 Upload / Pilih File</button>' +
                            '<a href="#" target="_blank" rel="noopener noreferrer" class="ppb-sc-btn ppb-sc-btn-ghost ppb-sc-btn-sm ppb-media-open-link" style="display:none;min-height:36px;text-decoration:none;white-space:nowrap;">↗ Buka</a>' +
                        '</div>' +
                        '<button type="button" class="ppb-sc-btn ppb-sc-btn-destructive ppb-sc-btn-icon ppb-remove-eviden-btn" title="Hapus tautan eviden">✕</button>';
                    wrap.appendChild(row);
                    return;
                }

                var remBtn = e.target.closest ? e.target.closest('.ppb-remove-eviden-btn') : null;
                if (remBtn) {
                    var list = remBtn.closest('.ppb-eviden-list');
                    var rows = list ? list.querySelectorAll('.ppb-eviden-row') : [];
                    var rowEl = remBtn.closest('.ppb-eviden-row');
                    if (rows.length <= 1 && rowEl) {
                        var inp = rowEl.querySelector('.ppb-media-url-input');
                        if (inp) inp.value = '';
                    } else if (rowEl) {
                        rowEl.remove();
                    }
                    return;
                }

                var addSkBtn = e.target.closest ? e.target.closest('.ppb-add-riwayat-sk-btn') : null;
                if (addSkBtn) {
                    var skProdi = addSkBtn.getAttribute('data-prodi');
                    var skWrap = addSkBtn.previousElementSibling;
                    if (!skWrap) return;
                    rowCounter++;
                    var rIdx = rowCounter;
                    var certId = 'lam_' + skProdi + '_r_cert_dyn_' + rIdx;
                    var skId   = 'lam_' + skProdi + '_r_sk_dyn_' + rIdx;
                    var skRow  = document.createElement('div');
                    skRow.className = 'ppb-riwayat-sk-row';
                    skRow.style.cssText = 'border:1px solid var(--shadcn-border,#e4e4e7);border-radius:10px;padding:14px;background:var(--shadcn-muted,#fafafa);';
                    skRow.innerHTML =
                        '<div class="ppb-sc-grid-2" style="margin-bottom:10px;">' +
                            '<div class="ppb-sc-field"><label class="ppb-sc-label">Periode Berlaku</label><input type="text" class="ppb-sc-input" name="prodi[' + skProdi + '][sertifikat][riwayat_sk][' + rIdx + '][periode]" value="" placeholder="Contoh: 2018 s.d. 2023" /></div>' +
                            '<div class="ppb-sc-field"><label class="ppb-sc-label">Peringkat / Status</label><input type="text" class="ppb-sc-input" name="prodi[' + skProdi + '][sertifikat][riwayat_sk][' + rIdx + '][peringkat]" value="" placeholder="Contoh: A / Unggul / B" /></div>' +
                            '<div class="ppb-sc-field"><label class="ppb-sc-label">Lembaga</label><input type="text" class="ppb-sc-input" name="prodi[' + skProdi + '][sertifikat][riwayat_sk][' + rIdx + '][lembaga]" value="BAN-PT" placeholder="BAN-PT atau LAMDIK" /></div>' +
                            '<div class="ppb-sc-field"><label class="ppb-sc-label">Nomor SK Lama</label><input type="text" class="ppb-sc-input ppb-sc-mono" name="prodi[' + skProdi + '][sertifikat][riwayat_sk][' + rIdx + '][no_sk]" value="" placeholder="No. SK resmi" /></div>' +
                        '</div>' +
                        '<div class="ppb-sc-grid-2" style="margin-bottom:10px;">' +
                            '<div class="ppb-sc-field"><label class="ppb-sc-label">Link / File PDF Sertifikat Lama</label><div class="ppb-media-input-wrap" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;width:100%;"><input type="url" id="' + certId + '" name="prodi[' + skProdi + '][sertifikat][riwayat_sk][' + rIdx + '][cert_url]" value="" placeholder="https://drive.google.com/... atau upload PDF" class="regular-text ppb-sc-input ppb-media-url-input" style="flex:1;min-width:200px;" /><button type="button" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm ppb-media-pick-btn" data-target="' + certId + '" data-title="Pilih PDF Sertifikat Lama" data-button-text="Gunakan PDF" style="min-height:36px;white-space:nowrap;">📁 Upload / Pilih</button></div></div>' +
                            '<div class="ppb-sc-field"><label class="ppb-sc-label">Link / File PDF SK Resmi Lama</label><div class="ppb-media-input-wrap" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;width:100%;"><input type="url" id="' + skId + '" name="prodi[' + skProdi + '][sertifikat][riwayat_sk][' + rIdx + '][sk_url]" value="" placeholder="https://drive.google.com/... atau upload PDF" class="regular-text ppb-sc-input ppb-media-url-input" style="flex:1;min-width:200px;" /><button type="button" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm ppb-media-pick-btn" data-target="' + skId + '" data-title="Pilih PDF SK Lama" data-button-text="Gunakan PDF" style="min-height:36px;white-space:nowrap;">📁 Upload / Pilih</button></div></div>' +
                        '</div>' +
                        '<div style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap;">' +
                            '<div class="ppb-sc-field" style="flex:1;min-width:220px;"><label class="ppb-sc-label">Catatan (opsional)</label><input type="text" class="ppb-sc-input" name="prodi[' + skProdi + '][sertifikat][riwayat_sk][' + rIdx + '][catatan]" value="" placeholder="Mis. Untuk lulusan tahun 2018–2023" /></div>' +
                            '<button type="button" class="ppb-sc-btn ppb-sc-btn-destructive ppb-sc-btn-sm ppb-remove-riwayat-sk-btn">🗑️ Hapus Arsip</button>' +
                        '</div>';
                    skWrap.appendChild(skRow);
                    return;
                }

                var remSkBtn = e.target.closest ? e.target.closest('.ppb-remove-riwayat-sk-btn') : null;
                if (remSkBtn) {
                    var skRowEl = remSkBtn.closest('.ppb-riwayat-sk-row');
                    if (skRowEl) skRowEl.remove();
                }
            });
        })();
        </script>
    </div>
    <?php
}
}

/* ========================================================================== */
/* 3. FRONTEND RENDERER: SHORTCODE [ppb_lamdik_hub] & FILTER /akreditasi/     */
/* ========================================================================== */

if (!function_exists('ppb_lamdik_get_related_dokumen_by_unit')) {
function ppb_lamdik_get_related_dokumen_by_unit($unit_slug) {
    if (!function_exists('get_posts')) return array();
    $posts = get_posts(array(
        'post_type'      => 'ppb_dokumen',
        'posts_per_page' => 80,
        'post_status'    => 'publish',
        'orderby'        => 'menu_order date',
        'order'          => 'ASC',
    ));
    if (empty($posts) || !is_array($posts)) return array();

    $by_cat = array();
    foreach ($posts as $dp) {
        $d_unit = sanitize_key((string) get_post_meta($dp->ID, '_ppb_dokumen_unit', true));
        if ($d_unit !== '' && $d_unit !== $unit_slug && $d_unit !== 'jurusan' && $d_unit !== 'semua') {
            continue;
        }
        $raw_link = (string) get_post_meta($dp->ID, '_ppb_dokumen_link', true);
        $d_link   = function_exists('ppb_clean_document_url') ? ppb_clean_document_url($raw_link) : esc_url_raw($raw_link);
        if ($d_link === '' || $d_link === '#') continue;

        $d_cat = sanitize_key((string) get_post_meta($dp->ID, '_ppb_dokumen_kategori', true)) ?: 'lainnya';
        $by_cat[$d_cat][] = array(
            'label' => (string) ($dp->post_title ?? 'Dokumen Drive'),
            'url'   => $d_link,
            'unit'  => $d_unit ?: 'jurusan',
        );
    }
    return $by_cat;
}
}

if (!function_exists('ppb_render_lamdik_hub_html')) {
function ppb_render_lamdik_hub_html($atts = array()) {
    $prodi_units = function_exists('ppb_get_prodi_units') ? ppb_get_prodi_units(true) : array();
    if (empty($prodi_units)) return '';

    $settings   = ppb_get_lamdik_settings();
    $jur        = $settings['jurusan'] ?? array();
    $jur_info   = function_exists('ppb_get_jurusan_info') ? ppb_get_jurusan_info() : array();
    $allowed    = array_keys($prodi_units);
    $active_deg = !empty($atts['jenjang'])
        ? sanitize_key($atts['jenjang'])
        : (function_exists('ppb_resolve_active_unit_slug') ? ppb_resolve_active_unit_slug($allowed, 's1') : 's1');
    if (!in_array($active_deg, $allowed, true)) {
        $active_deg = $allowed[0];
    }

    $base_akreditasi_url = home_url('/akreditasi/');
    $can_edit_admin      = function_exists('current_user_can') && current_user_can('edit_posts');

    ob_start();
    ?>
    <div id="ppb-lamdik-hub-root" data-base-url="<?php echo esc_attr(trailingslashit($base_akreditasi_url)); ?>">
        <?php
        if (function_exists('ppb_lamdik_render_subnav')) {
            echo '<div style="margin:0 0 18px;border:1px solid #E2E8F0;border-radius:14px;overflow:hidden;">' . ppb_lamdik_render_subnav('') . '</div>';
        }
        if (function_exists('ppb_lamdik_render_hub_summary_card')) {
            echo ppb_lamdik_render_hub_summary_card();
        }
        ?>
        <!-- Switcher Jenjang S1 / S2 / S3 (+ Prodi Baru) -->
        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:14px;background:#ffffff;border:1px solid #D4E3D8;border-radius:16px;padding:14px 18px;margin-bottom:22px;box-shadow:0 4px 16px rgba(13,59,34,0.04);">
            <div>
                <div style="font-family:'IBM Plex Mono',monospace;font-size:10.5px;font-weight:700;color:#059669;text-transform:uppercase;letter-spacing:0.08em;">
                    🏛️ <?php echo esc_html($jur_info['singkatan'] ?? 'Jurusan PPB FIP UNM'); ?> · Standar LAMDIK IAPSK 3.0 (LED 3.0 &amp; DKPS 3.0)
                </div>
                <div style="font-size:13px;color:#4B5563;margin-top:2px;">
                    Pilih Program Studi untuk melihat <strong>Dokumen Induk</strong>, <strong>Peta Tautan Google Drive Asesor</strong>, dan <strong>9 Kriteria IAPSK 3.0</strong>.
                </div>
            </div>
            <div class="bk-seg-control" id="ppb-lamdik-degree-tabs" role="tablist" aria-label="Pilih Jenjang Akreditasi LAMDIK" style="display:inline-flex;flex-wrap:wrap;gap:4px;">
                <?php foreach ($prodi_units as $slug => $pmeta) :
                    $is_act = ($slug === $active_deg);
                    $tab_href = trailingslashit($base_akreditasi_url) . rawurlencode($slug) . '/';
                ?>
                    <a href="<?php echo esc_url($tab_href); ?>"
                       class="bk-seg-btn ppb-lam-deg-btn <?php echo $is_act ? 'is-active' : ''; ?>"
                       data-lam-deg="<?php echo esc_attr($slug); ?>"
                       role="tab"
                       aria-selected="<?php echo $is_act ? 'true' : 'false'; ?>">
                        <?php echo esc_html($pmeta['tab_label'] ?: $pmeta['kode']); ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Panel per Jenjang -->
        <?php foreach ($prodi_units as $slug => $pmeta) :
            $is_act = ($slug === $active_deg);
            $pcfg   = $settings['prodi'][$slug] ?? ppb_get_lamdik_prodi_defaults($slug, $pmeta);
            $gen    = $pcfg['general'];
            $krit   = $pcfg['kriteria'];
            $sert   = $pcfg['sertifikat'];
            $drive_visible_prodi = !array_key_exists('show_drive_links', $gen) || !empty($gen['show_drive_links']);

            $krit_drive_map = array();
            $filled_krit    = 0;
            $quick_links    = array();

            if ($drive_visible_prodi) {
                $dok_by_cat = ppb_lamdik_get_related_dokumen_by_unit($slug);
                foreach ($krit as $kidx => $kr_chk) {
                    if (!empty($kr_chk['hide_drive'])) {
                        $krit_drive_map[$kidx] = array();
                        continue;
                    }
                    $seen_urls = array();
                    $k_drives  = array();
                    foreach ($kr_chk['eviden_links'] ?? array() as $ev_chk) {
                        $u = trim((string) ($ev_chk['url'] ?? ''));
                        if ($u !== '' && !isset($seen_urls[$u])) {
                            $seen_urls[$u] = true;
                            $k_drives[] = array('label' => $ev_chk['label'] ?: ('Eviden Drive K' . ($kidx + 1)), 'url' => $u, 'source' => 'lamdik');
                        }
                    }
                    foreach ((array) ($kr_chk['dok_categories'] ?? array()) as $dcat) {
                        foreach ((array) ($dok_by_cat[$dcat] ?? array()) as $d_row) {
                            $du = $d_row['url'];
                            if ($du !== '' && !isset($seen_urls[$du])) {
                                $seen_urls[$du] = true;
                                $k_drives[] = array('label' => $d_row['label'], 'url' => $du, 'source' => 'dokumen');
                            }
                        }
                    }
                    $krit_drive_map[$kidx] = $k_drives;
                    if (!empty($k_drives)) {
                        $filled_krit++;
                    }
                }

                if (!empty($gen['folder_utama_url'])) {
                    $quick_links[] = array('label' => '🗂️ Folder Induk Drive ' . $pmeta['kode'], 'url' => $gen['folder_utama_url'], 'primary' => true);
                }
                if (!empty($gen['led_url'])) {
                    $quick_links[] = array('label' => '📘 Dokumen LED 3.0 ' . $pmeta['kode'], 'url' => $gen['led_url'], 'primary' => false);
                }
                if (!empty($gen['lkps_url'])) {
                    $quick_links[] = array('label' => '📊 Data Kinerja (DKPS 3.0) ' . $pmeta['kode'], 'url' => $gen['lkps_url'], 'primary' => false);
                }
                if (!empty($gen['matriks_url'])) {
                    $quick_links[] = array('label' => '⚖️ Matriks Penilaian 3.0 ' . $pmeta['kode'], 'url' => $gen['matriks_url'], 'primary' => false);
                }
            }
            $acc_id         = 'bk-lamdik-accordion-' . $slug;
            $admin_edit_url = admin_url('admin.php?page=ppb-lamdik-settings&unit=' . rawurlencode($slug));
        ?>
        <div class="ppb-lam-deg-panel" data-lam-deg-panel="<?php echo esc_attr($slug); ?>" style="display:<?php echo $is_act ? 'block' : 'none'; ?>;">
            <!-- Stat Cards Khusus Jenjang -->
            <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(min(100%, 220px), 1fr));gap:18px;margin-bottom:24px;">
                <div style="background:#ffffff;border:1px solid #D4E3D8;border-radius:16px;padding:18px 20px;box-shadow:0 4px 15px rgba(0,0,0,0.03);">
                    <div style="font-size:11px;font-weight:700;color:#6B7280;text-transform:uppercase;">Status Akreditasi <?php echo esc_html($pmeta['kode']); ?></div>
                    <div style="font-family:'Fraunces',Georgia,serif;font-size:21px;font-weight:700;color:#0D3B22;margin:6px 0 4px;line-height:1.25;"><?php echo esc_html($sert['peringkat'] ?: 'Terakreditasi'); ?></div>
                    <div style="font-size:12px;color:#059669;font-weight:600;"><?php echo esc_html($sert['lembaga'] . ' · ' . $sert['masa_berlaku']); ?></div>
                </div>
                <div style="background:#ffffff;border:1px solid #D4E3D8;border-radius:16px;padding:18px 20px;box-shadow:0 4px 15px rgba(0,0,0,0.03);">
                    <div style="font-size:11px;font-weight:700;color:#6B7280;text-transform:uppercase;">Nomor SK Resmi</div>
                    <div style="font-family:'IBM Plex Mono',monospace;font-size:13.5px;font-weight:700;color:#0D3B22;margin:8px 0 6px;word-break:break-word;"><?php echo esc_html($sert['no_sk'] ?: '-'); ?></div>
                    <div style="font-size:12px;color:#4B5563;"><?php echo esc_html($pmeta['fakultas_unit'] ?: 'Jurusan PPB FIP UNM'); ?></div>
                </div>
                <div style="background:#ffffff;border:1px solid #D4E3D8;border-radius:16px;padding:18px 20px;box-shadow:0 4px 15px rgba(0,0,0,0.03);">
                    <div style="font-size:11px;font-weight:700;color:#6B7280;text-transform:uppercase;">Kurikulum &amp; Standar</div>
                    <div style="font-family:'Fraunces',Georgia,serif;font-size:17.5px;font-weight:700;color:#0D3B22;margin:6px 0 4px;line-height:1.25;"><?php echo esc_html($gen['kurikulum_label'] ?: ($pmeta['kkni'] ?: 'Kurikulum OBE')); ?></div>
                    <div style="font-size:12px;color:#059669;font-weight:600;"><?php echo esc_html($pmeta['beban'] ?: $pmeta['nama']); ?></div>
                </div>
                <div style="background:#ffffff;border:1px solid #D4E3D8;border-radius:16px;padding:18px 20px;box-shadow:0 4px 15px rgba(0,0,0,0.03);">
                    <?php if ($drive_visible_prodi) : ?>
                        <div style="font-size:11px;font-weight:700;color:#6B7280;text-transform:uppercase;">Kesiapan Tautan Drive Asesor</div>
                        <div style="font-family:'Fraunces',Georgia,serif;font-size:24px;font-weight:700;color:#D97706;margin:4px 0;"><?php echo (int) $filled_krit; ?> / 9</div>
                        <div style="font-size:12px;color:#4B5563;">Kriteria punya bukti Drive / PDF</div>
                    <?php else : ?>
                        <div style="font-size:11px;font-weight:700;color:#6B7280;text-transform:uppercase;">Akses Berkas Eviden</div>
                        <div style="font-family:'Fraunces',Georgia,serif;font-size:20px;font-weight:700;color:#0D3B22;margin:6px 0 4px;">Mode Tertutup</div>
                        <div style="font-size:12px;color:#64748B;">Berkas Drive non-akreditasi disembunyikan</div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Access Drive Bar per Jenjang + Tautan Payung Jurusan -->
            <div style="background:#0D3B22;color:#fff;border-radius:16px;padding:18px 22px;margin:0 0 26px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:14px;box-shadow:0 6px 20px rgba(13,59,34,0.14);">
                <div>
                    <div style="font-size:10.5px;font-weight:800;color:#F5B82E;text-transform:uppercase;letter-spacing:.06em;margin-bottom:3px;">
                        <?php echo $drive_visible_prodi ? 'Portal Eviden Asesor IAPSK 3.0' : 'Arsip Dokumen Akreditasi IAPSK 3.0'; ?> · <?php echo esc_html($pmeta['nama']); ?>
                    </div>
                    <strong style="font-size:15px;color:#fff;">
                        <?php echo $drive_visible_prodi
                            ? 'Dokumen Induk (LED 3.0, DKPS 3.0 &amp; Folder Drive) + Payung Mutu Jurusan'
                            : 'Sertifikat Resmi &amp; Payung Mutu Jurusan (Berkas Drive Dikelola Internal)'; ?>
                    </strong>
                </div>
                <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                    <?php if ($drive_visible_prodi) : ?>
                        <?php foreach ($quick_links as $ql) :
                            $st = $ql['primary']
                                ? 'background:#F5B82E;color:#0D3B22;border:none;font-weight:800;'
                                : 'background:rgba(255,255,255,0.14);color:#fff;border:1px solid rgba(255,255,255,0.28);font-weight:600;';
                        ?>
                            <a href="<?php echo esc_url($ql['url']); ?>" target="_blank" rel="noopener noreferrer" style="display:inline-flex;align-items:center;gap:6px;padding:8px 14px;border-radius:9px;font-size:12.5px;text-decoration:none;<?php echo $st; ?>"><?php echo esc_html($ql['label']); ?> &#8599;</a>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <span style="display:inline-flex;align-items:center;gap:5px;padding:8px 13px;border-radius:9px;font-size:12px;background:rgba(255,255,255,0.12);color:#FDE68A;border:1px solid rgba(253,230,138,0.35);font-weight:600;">🔒 Tautan Drive Eviden Disembunyikan</span>
                    <?php endif; ?>
                    <?php if (!empty($sert['cert_url'])) : ?>
                        <a href="<?php echo esc_url($sert['cert_url']); ?>" target="_blank" rel="noopener noreferrer" style="display:inline-flex;align-items:center;gap:6px;padding:8px 14px;border-radius:9px;font-size:12.5px;text-decoration:none;background:rgba(255,255,255,0.14);color:#fff;border:1px solid rgba(255,255,255,0.28);font-weight:600;">📄 Sertifikat <?php echo esc_html($pmeta['kode']); ?> &#8599;</a>
                    <?php endif; ?>
                    <a href="<?php echo esc_url(home_url('/akreditasi/upm/')); ?>" style="display:inline-flex;align-items:center;gap:6px;padding:8px 14px;border-radius:9px;font-size:12.5px;text-decoration:none;background:rgba(245,184,46,0.16);color:#F5B82E;border:1px solid rgba(245,184,46,0.4);font-weight:700;">🏛️ Renstra &amp; UPM Jurusan &rarr;</a>
                    <?php if ($can_edit_admin) : ?>
                        <a href="<?php echo esc_url($admin_edit_url); ?>" style="display:inline-flex;align-items:center;gap:5px;padding:8px 12px;border-radius:9px;font-size:12px;text-decoration:none;background:#ffffff;color:#0D3B22;font-weight:700;">
                            <?php echo $drive_visible_prodi ? '✏️ Isi / Sembunyikan Drive (Admin)' : '⚙️ Aktifkan Drive (Admin)'; ?>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Accordion Heading -->
            <div style="display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:14px;margin-bottom:18px;">
                <div>
                    <div style="font-family:'IBM Plex Mono',monospace;font-size:11px;font-weight:600;color:#059669;text-transform:uppercase;letter-spacing:0.08em;margin-bottom:6px;">
                        Instrumen 9 Kriteria LAMDIK IAPSK 3.0 &middot; <?php echo esc_html($pmeta['jenjang_label'] ?: $pmeta['nama']); ?>
                    </div>
                    <h2 style="font-family:'Fraunces',Georgia,serif;font-size:clamp(22px, 2.6vw, 28px);color:#0D3B22;margin:0;">
                        Rincian LED 3.0 &amp; Eviden 9 Kriteria <?php echo esc_html($pmeta['kode']); ?>
                    </h2>
                </div>
                <button type="button" class="ppb-lam-toggle-all" data-target-acc="<?php echo esc_attr($acc_id); ?>" style="appearance:none;background:#ffffff;border:1px solid #D4E3D8;color:#0D3B22;font-family:'Plus Jakarta Sans',sans-serif;font-size:12.5px;font-weight:600;padding:8px 14px;border-radius:8px;cursor:pointer;">Buka Semua (9 Kriteria)</button>
            </div>

            <!-- Accordion 9 Kriteria -->
            <div class="bk-accordion" id="<?php echo esc_attr($acc_id); ?>">
                <?php foreach ($krit as $idx => $kr) :
                    $is_open            = ($idx === 0);
                    $internal           = !empty($kr['internal_links']) && is_array($kr['internal_links']) ? $kr['internal_links'] : array();
                    $krit_drive_visible = $drive_visible_prodi && empty($kr['hide_drive']);
                    $k_drives           = $krit_drive_visible ? ($krit_drive_map[$idx] ?? array()) : array();
                    $total_tautan       = count($internal) + ($krit_drive_visible ? count($k_drives) : 0);
                ?>
                <div class="bk-acc-item <?php echo $is_open ? 'is-open' : ''; ?>">
                    <button type="button" class="bk-acc-trigger" data-lamdik-idx="<?php echo (int) $idx; ?>" aria-expanded="<?php echo $is_open ? 'true' : 'false'; ?>">
                        <span class="bk-acc-title-wrap">
                            <span class="bk-acc-num"><?php echo sprintf('%02d', $idx + 1); ?></span>
                            <span class="bk-acc-title"><?php echo esc_html($kr['judul']); ?></span>
                        </span>
                        <span style="display:inline-flex;align-items:center;gap:6px;flex-shrink:0;">
                            <?php if ($krit_drive_visible) : ?>
                                <?php if (!empty($k_drives)) : ?>
                                    <span style="font-family:'IBM Plex Mono',monospace;font-size:11px;font-weight:700;color:#0D3B22;background:#FEF3C7;border:1px solid #F5B82E;padding:3px 9px;border-radius:9999px;white-space:nowrap;">📂 <?php echo count($k_drives); ?> Drive</span>
                                <?php else : ?>
                                    <span style="font-family:'IBM Plex Mono',monospace;font-size:11px;font-weight:600;color:#64748B;background:#F1F5F9;border:1px solid #E2E8F0;padding:3px 9px;border-radius:9999px;white-space:nowrap;">0 Drive</span>
                                <?php endif; ?>
                            <?php elseif ($can_edit_admin) : ?>
                                <span style="font-family:'IBM Plex Mono',monospace;font-size:11px;font-weight:600;color:#991B1B;background:#FEE2E2;border:1px solid #FCA5A5;padding:3px 9px;border-radius:9999px;white-space:nowrap;">🔒 Privat</span>
                            <?php endif; ?>
                            <span style="font-family:'IBM Plex Mono',monospace;font-size:11px;font-weight:600;color:#475569;background:#F1F5F2;border:1px solid #D4E3D8;padding:3px 9px;border-radius:9999px;white-space:nowrap;"><?php echo (int) $total_tautan; ?> Tautan</span>
                            <svg class="bk-acc-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>
                        </span>
                    </button>
                    <div class="bk-acc-panel" style="<?php echo $is_open ? 'display:block;' : 'display:none;'; ?>">
                        <p style="margin:0 0 12px;"><?php echo esc_html($kr['deskripsi'] ?? ''); ?></p>

                        <?php if ($krit_drive_visible) : ?>
                            <!-- Kotak Eviden Google Drive Asesor -->
                            <div style="background:#FAF8F5;border:1px solid #D4E3D8;border-radius:12px;padding:12px 14px;margin-bottom:14px;">
                                <div style="font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.05em;color:#0D3B22;margin-bottom:8px;">
                                    📂 Dokumen Eviden Google Drive &amp; Berkas Asesor (K<?php echo (int) ($idx + 1); ?>)
                                </div>
                                <?php if (!empty($k_drives)) : ?>
                                    <div style="display:flex;flex-wrap:wrap;gap:8px;">
                                        <?php foreach ($k_drives as $kd) : ?>
                                            <a href="<?php echo esc_url($kd['url']); ?>" target="_blank" rel="noopener noreferrer" style="display:inline-flex;align-items:center;justify-content:center;gap:5px;background:#F5B82E;color:#0D3B22;font-size:12.5px;font-weight:800;padding:8px 14px;border-radius:8px;text-decoration:none;box-shadow:0 2px 6px rgba(13,59,34,0.08);">📂 <?php echo esc_html($kd['label']); ?> &#8599;</a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else : ?>
                                    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:10px;font-size:12px;color:#475569;">
                                        <span>Belum ada tautan Drive/PDF khusus untuk Kriteria <?php echo (int) ($idx + 1); ?>.</span>
                                        <?php if (!empty($gen['folder_utama_url'])) : ?>
                                            <a href="<?php echo esc_url($gen['folder_utama_url']); ?>" target="_blank" rel="noopener noreferrer" style="display:inline-flex;align-items:center;gap:4px;background:#0D3B22;color:#F5B82E;font-size:12px;font-weight:700;padding:6px 12px;border-radius:7px;text-decoration:none;">🗂️ Buka Folder Induk Drive <?php echo esc_html($pmeta['kode']); ?> &#8599;</a>
                                        <?php endif; ?>
                                        <?php if ($can_edit_admin) : ?>
                                            <a href="<?php echo esc_url($admin_edit_url); ?>" style="font-weight:700;color:#0D3B22;text-decoration:underline;">+ Isi Link Drive K<?php echo (int) ($idx + 1); ?> di WP-Admin</a>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php elseif ($can_edit_admin) : ?>
                            <div style="background:#FEF2F2;border:1px solid #FECACA;border-radius:10px;padding:9px 12px;margin-bottom:14px;font-size:12px;color:#991B1B;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;">
                                <span>🔒 Tautan Google Drive Kriteria <?php echo (int) ($idx + 1); ?> sedang disembunyikan dari pengunjung publik.</span>
                                <a href="<?php echo esc_url($admin_edit_url); ?>" style="font-weight:700;color:#991B1B;text-decoration:underline;">Atur di WP-Admin</a>
                            </div>
                        <?php endif; ?>

                        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;">
                            <span class="bk-tag bk-tag-sage"><?php echo esc_html($kr['tag_ringkas'] ?? '✓ Eviden IAPSK 3.0'); ?></span>
                            <div style="display:flex;flex-wrap:wrap;gap:8px;">
                                <?php foreach ($internal as $iidx => $il) :
                                    $il_url = $il['url'] ?? '/';
                                    $is_ext = (strpos($il_url, 'http') === 0 && strpos($il_url, home_url()) === false);
                                    $href   = $is_ext ? $il_url : home_url($il_url);
                                    $btn_css = ($iidx === 0)
                                        ? 'background:#0D3B22;color:#ffffff;border:none;'
                                        : 'background:#FAF8F5;color:#0D3B22;border:1px solid #D4E3D8;';
                                ?>
                                    <a href="<?php echo esc_url($href); ?>" <?php echo $is_ext ? 'target="_blank" rel="noopener noreferrer"' : ''; ?> style="display:inline-flex;align-items:center;justify-content:center;font-size:12px;font-weight:600;padding:8px 14px;border-radius:8px;text-decoration:none;<?php echo $btn_css; ?>"><?php echo esc_html($il['label'] ?? 'Lihat'); ?> <?php echo $is_ext ? '&#8599;' : '&rarr;'; ?></a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>

        <script>
        (function() {
            var root = document.getElementById('ppb-lamdik-hub-root');
            if (!root || root.getAttribute('data-wired') === '1') return;
            root.setAttribute('data-wired', '1');

            var degBtns   = root.querySelectorAll('.ppb-lam-deg-btn');
            var degPanels = root.querySelectorAll('.ppb-lam-deg-panel');
            var baseUrl   = root.getAttribute('data-base-url') || '';

            function activateDegree(deg, pushUrl) {
                degBtns.forEach(function(b) {
                    var active = (b.getAttribute('data-lam-deg') === deg);
                    b.classList.toggle('is-active', active);
                    b.setAttribute('aria-selected', active ? 'true' : 'false');
                });
                degPanels.forEach(function(p) {
                    p.style.display = (p.getAttribute('data-lam-deg-panel') === deg) ? 'block' : 'none';
                });
                if (pushUrl && window.history && window.history.replaceState && baseUrl) {
                    window.history.replaceState(null, '', baseUrl + deg + '/');
                }
            }

            degBtns.forEach(function(btn) {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    activateDegree(btn.getAttribute('data-lam-deg'), true);
                });
            });

            // Wire accordions inside each degree panel cleanly
            root.querySelectorAll('.bk-accordion').forEach(function(acc) {
                var triggers = acc.querySelectorAll('.bk-acc-trigger');
                triggers.forEach(function(tr) {
                    tr.addEventListener('click', function(e) {
                        e.stopImmediatePropagation();
                        var item  = tr.closest('.bk-acc-item');
                        var panel = item ? item.querySelector('.bk-acc-panel') : null;
                        if (!item || !panel) return;
                        var willOpen = !item.classList.contains('is-open');
                        item.classList.toggle('is-open', willOpen);
                        tr.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
                        panel.style.display = willOpen ? 'block' : 'none';
                    }, true);
                });
            });

            root.querySelectorAll('.ppb-lam-toggle-all').forEach(function(tBtn) {
                tBtn.addEventListener('click', function() {
                    var acc = document.getElementById(tBtn.getAttribute('data-target-acc'));
                    if (!acc) return;
                    var items = acc.querySelectorAll('.bk-acc-item');
                    var openCount = acc.querySelectorAll('.bk-acc-item.is-open').length;
                    var shouldOpen = (openCount < items.length);
                    items.forEach(function(it) {
                        var tr = it.querySelector('.bk-acc-trigger');
                        var pn = it.querySelector('.bk-acc-panel');
                        it.classList.toggle('is-open', shouldOpen);
                        if (tr) tr.setAttribute('aria-expanded', shouldOpen ? 'true' : 'false');
                        if (pn) pn.style.display = shouldOpen ? 'block' : 'none';
                    });
                    tBtn.textContent = shouldOpen ? 'Tutup Semua' : 'Buka Semua (9 Kriteria)';
                });
            });
        })();
        </script>
    </div>
    <?php
    return ob_get_clean();
}
}
add_shortcode('ppb_lamdik_hub', 'ppb_render_lamdik_hub_html');

add_filter('the_content', function($content) {
    if (is_admin() || !is_string($content)) return $content;

    $slug_path   = function_exists('ppb_get_current_page_slug_path') ? ppb_get_current_page_slug_path() : '';
    $settings    = ppb_get_lamdik_settings();
    $jur         = $settings['jurusan'] ?? array();
    $prodi_map   = $settings['prodi'] ?? array();
    $prodi_units = function_exists('ppb_get_prodi_units') ? ppb_get_prodi_units(true) : array();

    // 3a. /akreditasi/ atau /akreditasi/{jenjang}/ -> Replace stat grid + accordion dengan Hub S1/S2/S3 dinamis
    $is_akred_hub = ($slug_path === 'akreditasi' || (strpos($slug_path, 'akreditasi/') === 0 && !in_array($slug_path, array('akreditasi/sertifikat', 'akreditasi/upm'), true)));
    if (($is_akred_hub || strpos($content, 'id="bk-lamdik-accordion"') !== false) && strpos($content, 'id="ppb-lamdik-hub-root"') === false) {
        if (strpos($content, 'id="bk-lamdik-accordion"') !== false) {
            $hub_html = ppb_render_lamdik_hub_html();
            // Hapus 4 kartu stat statis sebelum accordion jika ada agar tidak ganda
            $tmp_stat = preg_replace(
                '/<div\s+style=["\']display:grid;grid-template-columns:repeat\(auto-fit,\s*minmax\([^)]*\)[^>]*>\s*<div[^>]*>\s*<div[^>]*>Akreditasi Program Studi.*?<\/div>\s*<\/div>\s*<\/div>\s*(?=<!--\s*Accordion|<div[^>]*justify-content:space-between)/is',
                '',
                $content,
                1
            );
            if (is_string($tmp_stat)) {
                $content = $tmp_stat;
            }
            // Hapus heading + tombol toggle lama tepat sebelum #bk-lamdik-accordion
            $tmp_head = preg_replace(
                '/(?:<!--[^>]*-->\s*)?<div\s+style=["\']display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between[^>]*>.*?Direktori Eviden 9 Kriteria LAMDIK.*?<\/button>\s*<\/div>\s*/is',
                '',
                $content,
                1
            );
            if (is_string($tmp_head)) {
                $content = $tmp_head;
            }
            if (function_exists('ppb_replace_div_by_id')) {
                $content = ppb_replace_div_by_id($content, 'bk-lamdik-accordion', $hub_html, true);
            }
        }
    }

    // 3b. /akreditasi/sertifikat/ -> Render kartu sertifikat dinamis untuk seluruh Prodi aktif
    if ($slug_path === 'akreditasi/sertifikat' || $slug_path === 'sertifikat' || (strpos($content, 'Unduh Sertifikat S1') !== false && strpos($content, 'Unduh SK Resmi') !== false)) {
        $cards_html = '<div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(min(100%, 300px), 1fr));gap:24px;margin-bottom:40px;">';
        foreach ($prodi_units as $deg => $pmeta) {
            $sd = $prodi_map[$deg]['sertifikat'] ?? array('peringkat' => '-', 'lembaga' => 'LAMDIK', 'no_sk' => '-', 'masa_berlaku' => '-', 'cert_url' => '', 'sk_url' => '');
            $cert_label = '📄 Unduh Sertifikat ' . strtoupper($pmeta['kode'] ?? $deg);
            $cert_btn = !empty($sd['cert_url'])
                ? '<a href="' . esc_url($sd['cert_url']) . '" target="_blank" rel="noopener noreferrer" style="flex:1;text-align:center;background:#0D3B22;color:#ffffff;font-size:12.5px;font-weight:700;padding:10px 14px;border-radius:8px;text-decoration:none;">' . esc_html($cert_label) . ' &#8599;</a>'
                : '<span style="flex:1;text-align:center;background:#E2E8F0;color:#475569;font-size:12px;font-weight:600;padding:10px 14px;border-radius:8px;">Sertifikat Belum Diunggah</span>';
            $sk_btn = !empty($sd['sk_url'])
                ? '<a href="' . esc_url($sd['sk_url']) . '" target="_blank" rel="noopener noreferrer" style="background:#FAF8F5;color:#0D3B22;border:1px solid #D4E3D8;font-size:12px;font-weight:600;padding:10px 14px;border-radius:8px;text-decoration:none;">Unduh SK Resmi &#8599;</a>'
                : '<span style="background:#F8FAFC;color:#64748B;border:1px solid #E2E8F0;font-size:12px;font-weight:600;padding:10px 14px;border-radius:8px;">SK Belum Diunggah</span>';

            $cards_html .= '<div style="background:#ffffff;border:1.5px solid #D4E3D8;border-radius:18px;padding:28px;box-shadow:0 4px 15px rgba(0,0,0,0.03);display:flex;flex-direction:column;justify-content:space-between;">'
                . '<div>'
                . '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;gap:8px;flex-wrap:wrap;">'
                . '<span style="font-size:11px;font-weight:700;color:#6B7280;text-transform:uppercase;">' . esc_html($pmeta['jenjang_label'] ?: $pmeta['kode']) . '</span>'
                . '<span style="background:#DCFCE7;color:#166534;font-size:11px;font-weight:700;padding:3px 10px;border-radius:6px;">' . esc_html($sd['peringkat'] ?: '-') . '</span>'
                . '</div>'
                . '<h3 style="font-family:\'Fraunces\',Georgia,serif;font-size:22px;color:#0D3B22;margin:0 0 10px;">' . esc_html($pmeta['nama']) . '</h3>'
                . '<p style="font-size:13px;color:#4B5563;line-height:1.6;margin:0 0 16px;">' . esc_html($pmeta['visi_keilmuan'] ?? '') . '</p>'
                . '<div style="background:#FAF8F5;border:1px solid #E5E7EB;border-radius:10px;padding:12px;font-size:12.5px;color:#374151;margin-bottom:16px;line-height:1.6;">'
                . '<div><strong>Lembaga:</strong> ' . esc_html($sd['lembaga'] ?? '-') . '</div>'
                . '<div><strong>No. SK:</strong> ' . esc_html($sd['no_sk'] ?? '-') . '</div>'
                . '<div><strong>Masa Berlaku:</strong> ' . esc_html($sd['masa_berlaku'] ?? '-') . '</div>'
                . '</div>'
                . '</div>'
                . '<div>'
                . '<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:10px;">' . $cert_btn . $sk_btn . '</div>'
                . '<a href="' . esc_url(home_url('/akreditasi/' . $deg . '/')) . '" style="display:block;text-align:center;font-size:12px;font-weight:700;color:#0D3B22;text-decoration:none;padding:7px 10px;background:#F1F5F2;border-radius:8px;">Buka 9 Kriteria LAMDIK ' . esc_html($pmeta['kode']) . ' &rarr;</a>'
                . '</div>'
                . '</div>';
        }
        $cards_html .= '</div>';

        // Arsip / Riwayat SK Akreditasi Lama (Kebutuhan CPNS / PPPK & Verifikasi Ijazah Alumni)
        $arsip_rows = array();
        foreach ($prodi_units as $deg => $pmeta) {
            $riwayat = $prodi_map[$deg]['sertifikat']['riwayat_sk'] ?? array();
            if (!is_array($riwayat)) {
                continue;
            }
            foreach ($riwayat as $rr) {
                if (!is_array($rr) || (empty($rr['periode']) && empty($rr['no_sk']) && empty($rr['cert_url']) && empty($rr['sk_url']))) {
                    continue;
                }
                $arsip_rows[] = array(
                    'deg'       => strtolower($deg),
                    'kode'      => strtoupper($pmeta['kode'] ?? $deg),
                    'periode'   => $rr['periode'] ?? '-',
                    'peringkat' => $rr['peringkat'] ?? '-',
                    'lembaga'   => $rr['lembaga'] ?? 'BAN-PT',
                    'no_sk'     => $rr['no_sk'] ?? '-',
                    'cert_url'  => $rr['cert_url'] ?? '',
                    'sk_url'    => $rr['sk_url'] ?? '',
                    'catatan'   => $rr['catatan'] ?? '',
                );
            }
        }

        $arsip_html = '<div id="arsip-sk" style="background:#ffffff;border:1.5px solid #D4E3D8;border-radius:18px;padding:28px;margin-bottom:40px;box-shadow:0 4px 15px rgba(0,0,0,0.03);">'
            . '<div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-end;gap:14px;margin-bottom:18px;">'
            . '<div>'
            . '<span style="display:inline-block;background:#FEF3C7;color:#92400E;font-size:11px;font-weight:700;padding:3px 10px;border-radius:999px;margin-bottom:6px;">Kebutuhan CPNS / PPPK &amp; Verifikasi Alumni</span>'
            . '<h3 style="font-family:\'Fraunces\',Georgia,serif;font-size:22px;color:#0D3B22;margin:0 0 4px;">Arsip &amp; Riwayat SK Akreditasi Lama</h3>'
            . '<p style="font-size:13px;color:#4B5563;margin:0;">Daftar SK dan sertifikat periode sebelumnya (termasuk BAN-PT) sesuai tahun kelulusan alumni.</p>'
            . '</div>'
            . '<div id="ppb-arsip-filter" style="display:flex;gap:6px;flex-wrap:wrap;">'
            . '<button type="button" data-filter="all" style="background:#0D3B22;color:#ffffff;border:1px solid #0D3B22;border-radius:8px;padding:6px 12px;font-size:12px;font-weight:700;cursor:pointer;">Semua</button>'
            . '<button type="button" data-filter="s1" style="background:#FAF8F5;color:#0D3B22;border:1px solid #D4E3D8;border-radius:8px;padding:6px 12px;font-size:12px;font-weight:600;cursor:pointer;">S1</button>'
            . '<button type="button" data-filter="s2" style="background:#FAF8F5;color:#0D3B22;border:1px solid #D4E3D8;border-radius:8px;padding:6px 12px;font-size:12px;font-weight:600;cursor:pointer;">S2</button>'
            . '<button type="button" data-filter="s3" style="background:#FAF8F5;color:#0D3B22;border:1px solid #D4E3D8;border-radius:8px;padding:6px 12px;font-size:12px;font-weight:600;cursor:pointer;">S3</button>'
            . '</div>'
            . '</div>';

        if (!empty($arsip_rows)) {
            $arsip_html .= '<div style="overflow-x:auto;"><table style="width:100%;border-collapse:collapse;font-size:13px;min-width:640px;">'
                . '<thead><tr style="background:#FAF8F5;border-bottom:1.5px solid #D4E3D8;text-align:left;color:#0D3B22;">'
                . '<th style="padding:10px 12px;">Jenjang</th>'
                . '<th style="padding:10px 12px;">Periode</th>'
                . '<th style="padding:10px 12px;">Peringkat</th>'
                . '<th style="padding:10px 12px;">Lembaga</th>'
                . '<th style="padding:10px 12px;">Nomor SK</th>'
                . '<th style="padding:10px 12px;">Dokumen</th>'
                . '</tr></thead><tbody>';
            foreach ($arsip_rows as $ar) {
                $links = array();
                if (!empty($ar['cert_url'])) {
                    $links[] = '<a href="' . esc_url($ar['cert_url']) . '" target="_blank" rel="noopener noreferrer" style="color:#0D3B22;font-weight:700;text-decoration:none;background:#DCFCE7;padding:4px 9px;border-radius:6px;font-size:11.5px;white-space:nowrap;">Sertifikat &#8599;</a>';
                }
                if (!empty($ar['sk_url'])) {
                    $links[] = '<a href="' . esc_url($ar['sk_url']) . '" target="_blank" rel="noopener noreferrer" style="color:#0D3B22;font-weight:600;text-decoration:none;background:#F1F5F2;border:1px solid #D4E3D8;padding:4px 9px;border-radius:6px;font-size:11.5px;white-space:nowrap;">SK Resmi &#8599;</a>';
                }
                $note_html = !empty($ar['catatan']) ? '<div style="font-size:11.5px;color:#6B7280;margin-top:2px;">' . esc_html($ar['catatan']) . '</div>' : '';
                $arsip_html .= '<tr class="ppb-arsip-row" data-deg="' . esc_attr($ar['deg']) . '" style="border-bottom:1px solid #E5E7EB;">'
                    . '<td style="padding:11px 12px;font-weight:700;color:#0D3B22;">' . esc_html($ar['kode']) . '</td>'
                    . '<td style="padding:11px 12px;color:#111827;">' . esc_html($ar['periode']) . $note_html . '</td>'
                    . '<td style="padding:11px 12px;"><span style="background:#F1F5F2;color:#0D3B22;font-weight:700;font-size:11.5px;padding:3px 8px;border-radius:6px;">' . esc_html($ar['peringkat']) . '</span></td>'
                    . '<td style="padding:11px 12px;color:#374151;">' . esc_html($ar['lembaga']) . '</td>'
                    . '<td style="padding:11px 12px;font-family:monospace;font-size:12px;color:#374151;">' . esc_html($ar['no_sk']) . '</td>'
                    . '<td style="padding:11px 12px;"><div style="display:flex;gap:6px;flex-wrap:wrap;">' . (!empty($links) ? implode('', $links) : '<span style="color:#9CA3AF;font-size:12px;">Belum diunggah</span>') . '</div></td>'
                    . '</tr>';
            }
            $arsip_html .= '</tbody></table></div>'
                . '<script>(function(){var btns=document.querySelectorAll("#ppb-arsip-filter button");var rows=document.querySelectorAll(".ppb-arsip-row");btns.forEach(function(b){b.addEventListener("click",function(){var f=b.getAttribute("data-filter");btns.forEach(function(x){var act=x===b;x.style.background=act?"#0D3B22":"#FAF8F5";x.style.color=act?"#ffffff":"#0D3B22";x.style.borderColor=act?"#0D3B22":"#D4E3D8";});rows.forEach(function(r){r.style.display=(f==="all"||r.getAttribute("data-deg")===f)?"":"none";});});});})();</script>';
        } else {
            $arsip_html .= '<p style="font-size:13px;color:#6B7280;background:#FAF8F5;border:1px dashed #D4E3D8;border-radius:10px;padding:14px 16px;margin:0;">Arsip SK akreditasi periode sebelumnya dapat ditambahkan melalui <strong>WP Admin &rarr; BK Connect &rarr; Akreditasi LAMDIK &rarr; Sertifikat &amp; SK Prodi &rarr; Arsip / Riwayat SK Akreditasi Lama</strong>.</p>';
        }
        $arsip_html .= '</div>';

        $cards_html .= $arsip_html;

        $replaced_cert = preg_replace(
            '/<div\s+style=["\']display:grid;grid-template-columns:repeat\(auto-fit,\s*minmax\([^)]*\)[^>]*>\s*<!--\s*S1\s*-->.*?<\/div>\s*(?=<\/div>\s*<\/section>)/is',
            $cards_html,
            $content,
            1
        );
        if (is_string($replaced_cert) && $replaced_cert !== '' && $replaced_cert !== $content) {
            $content = $replaced_cert;
        }
    }

    // 3c. /akreditasi/upm/ -> Level Jurusan PPB (Renstra, Renop, Portal UPM)
    if ($slug_path === 'akreditasi/upm' || $slug_path === 'upm' || strpos($content, 'Unduh Dokumen Renstra PDF') !== false) {
        if (!empty($jur['renstra_url'])) {
            $tmp = preg_replace(
                '/<a\s+href=["\']#["\']([^>]*)>(\s*📄\s*Unduh Dokumen Renstra PDF\s*)<\/a>/is',
                '<a href="' . esc_url($jur['renstra_url']) . '" target="_blank" rel="noopener noreferrer"$1>$2 &#8599;</a>',
                $content
            );
        } else {
            $tmp = preg_replace(
                '/<a\s+href=["\']#["\']([^>]*)>\s*📄\s*Unduh Dokumen Renstra PDF\s*<\/a>/is',
                '<span style="display:inline-block;background:#E2E8F0;color:#475569;font-size:12px;font-weight:600;padding:8px 14px;border-radius:8px;">Dokumen Renstra Belum Diunggah</span>',
                $content
            );
        }
        if (is_string($tmp)) {
            $content = $tmp;
        }

        if (!empty($jur['renop_url'])) {
            $tmp = preg_replace(
                '/<a\s+href=["\']#["\']([^>]*)>(\s*📄\s*Unduh Dokumen Renop PDF\s*)<\/a>/is',
                '<a href="' . esc_url($jur['renop_url']) . '" target="_blank" rel="noopener noreferrer"$1>$2 &#8599;</a>',
                $content
            );
        } else {
            $tmp = preg_replace(
                '/<a\s+href=["\']#["\']([^>]*)>\s*📄\s*Unduh Dokumen Renop PDF\s*<\/a>/is',
                '<span style="display:inline-block;background:#E2E8F0;color:#475569;font-size:12px;font-weight:600;padding:8px 14px;border-radius:8px;">Dokumen Renop Belum Diunggah</span>',
                $content
            );
        }
        if (is_string($tmp)) {
            $content = $tmp;
        }

        if (!empty($jur['upm_portal_url'])) {
            $content = str_replace('href="https://bpm.unm.ac.id/"', 'href="' . esc_url($jur['upm_portal_url']) . '"', $content);
        }
        if (function_exists('ppb_lamdik_render_upm_ami_block') && strpos($content, 'id="la_upm_radar"') === false) {
            $content .= ppb_lamdik_render_upm_ami_block();
        }
    }

    // 3d. /profil/visi-misi/ -> Perbaiki link sertifikat lama S1/S2/S3
    if (strpos($content, 'sertifikat-akreditasi-s1.pdf') !== false || strpos($content, 'sertifikat-akreditasi-s2.pdf') !== false || strpos($content, 'sertifikat-akreditasi-s3.pdf') !== false) {
        foreach (array('s1', 's2', 's3') as $deg) {
            $sd  = $prodi_map[$deg]['sertifikat'] ?? array();
            $gen = $prodi_map[$deg]['general'] ?? array();
            $drv_ok = !array_key_exists('show_drive_links', $gen) || !empty($gen['show_drive_links']);
            $fallback_page = ($drv_ok && !empty($gen['folder_utama_url']))
                ? $gen['folder_utama_url']
                : home_url('/akreditasi/' . $deg . '/');
            $target_url = !empty($sd['cert_url'])
                ? $sd['cert_url']
                : (!empty($sd['sk_url']) ? $sd['sk_url'] : $fallback_page);
            $content = str_replace(
                'https://bk-fip.unm.ac.id/wp-content/uploads/sertifikat-akreditasi-' . $deg . '.pdf',
                esc_url($target_url),
                $content
            );
        }
    }

    return $content;
}, 9);
