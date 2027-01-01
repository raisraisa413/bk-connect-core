<?php
/**
 * Module: PPB FIP UNM - LAMDIK IAPSK 3.0 Data Engine, Snapshot Override & Audit Log
 * Description: Sumber kebenaran tunggal (Single Source of Truth) untuk 8 modul analitik akreditasi
 *              LAMDIK IAPSK 3.0 (LED 3.0 & DKPS 3.0). Menyediakan layer terpisah Snapshot Override
 *              per modul x per jenjang agar data aktual sistem tidak tertimpa, kalkulasi selisih
 *              (Live vs Snapshot), hash deterministik untuk deteksi konflik Google Sheets,
 *              serta audit log perubahan.
 * Author: Jurusan PPB FIP UNM
 */

if (!defined('ABSPATH')) exit;

/* ========================================================================== */
/* 1. KONSTANTA & REGISTRY MODUL                                              */
/* ========================================================================== */

if (!defined('PPB_LAMDIK_OPT_CONFIG')) {
    define('PPB_LAMDIK_OPT_CONFIG', 'ppb_lamdik_analytics_config');
}
if (!defined('PPB_LAMDIK_OPT_SNAPSHOTS')) {
    define('PPB_LAMDIK_OPT_SNAPSHOTS', 'ppb_lamdik_snapshot_aggregates');
}
if (!defined('PPB_LAMDIK_OPT_AUDIT')) {
    define('PPB_LAMDIK_OPT_AUDIT', 'ppb_lamdik_audit_log');
}
if (!defined('PPB_LAMDIK_OPT_SEEDED')) {
    define('PPB_LAMDIK_OPT_SEEDED', 'ppb_lamdik_analytics_seeded_v1');
}

if (!function_exists('ppb_lamdik_get_prodi_map')) {
function ppb_lamdik_get_prodi_map() {
    if (function_exists('ppb_get_prodi_units')) {
        $units = ppb_get_prodi_units(true);
        if (is_array($units) && !empty($units)) {
            return $units;
        }
    }
    return array(
        's1' => array('slug' => 's1', 'kode' => 'S1', 'nama' => 'S1 Bimbingan dan Konseling', 'tab_label' => 'S1 Sarjana'),
        's2' => array('slug' => 's2', 'kode' => 'S2', 'nama' => 'S2 Bimbingan dan Konseling', 'tab_label' => 'S2 Magister'),
        's3' => array('slug' => 's3', 'kode' => 'S3', 'nama' => 'S3 Ilmu Pendidikan (Konsentrasi BK)', 'tab_label' => 'S3 Doktoral'),
    );
}
}

if (!function_exists('ppb_lamdik_get_module_registry')) {
function ppb_lamdik_get_module_registry() {
    return array(
        'dashboard' => array(
            'key'        => 'dashboard',
            'slug'       => 'dashboard',
            'short'      => 'Dashboard DKPS',
            'title'      => 'Dashboard DKPS 3.0 & KPI Terpadu',
            'kriteria'   => 'K1–K9',
            'record_key' => '',
            'sheet_tab'  => '',
            'icon'       => '📊',
            'desc'       => 'Ringkasan eksekutif lintas 9 kriteria LAMDIK IAPSK 3.0, kesiapan eviden, dan syarat perlu Unggul.',
            'metrics'    => array(
                'skor_k1' => array('label' => 'Skor K1 Visi Keilmuan', 'type' => 'float', 'unit' => '/4.00', 'benchmark' => 'ami_skor_min'),
                'skor_k2' => array('label' => 'Skor K2 Tata Kelola', 'type' => 'float', 'unit' => '/4.00', 'benchmark' => 'ami_skor_min'),
                'skor_k3' => array('label' => 'Skor K3 Mahasiswa', 'type' => 'float', 'unit' => '/4.00', 'benchmark' => 'ami_skor_min'),
                'skor_k4' => array('label' => 'Skor K4 Dosen & Tendik', 'type' => 'float', 'unit' => '/4.00', 'benchmark' => 'ami_skor_min'),
                'skor_k5' => array('label' => 'Skor K5 Keuangan & Sarpras', 'type' => 'float', 'unit' => '/4.00', 'benchmark' => 'ami_skor_min'),
                'skor_k6' => array('label' => 'Skor K6 Pendidikan', 'type' => 'float', 'unit' => '/4.00', 'benchmark' => 'ami_skor_min'),
                'skor_k7' => array('label' => 'Skor K7 Penelitian', 'type' => 'float', 'unit' => '/4.00', 'benchmark' => 'ami_skor_min'),
                'skor_k8' => array('label' => 'Skor K8 PkM', 'type' => 'float', 'unit' => '/4.00', 'benchmark' => 'ami_skor_min'),
                'skor_k9' => array('label' => 'Skor K9 Penjaminan Mutu', 'type' => 'float', 'unit' => '/4.00', 'benchmark' => 'ami_skor_min'),
                'eviden_terisi_pct' => array('label' => 'Kelengkapan Eviden Drive', 'type' => 'pct', 'unit' => '%', 'benchmark' => 'ami_tindak_lanjut_min_pct'),
            ),
        ),
        'bkd' => array(
            'key'        => 'bkd',
            'slug'       => 'bkd',
            'short'      => 'BKD / EWMP',
            'title'      => 'Beban Kerja Dosen (BKD / EWMP) & Rasio',
            'kriteria'   => 'K4',
            'record_key' => 'bkd',
            'sheet_tab'  => 'BKD_EWMP',
            'icon'       => '👨‍🏫',
            'desc'       => 'Distribusi EWMP 4 dharma per DTPS, pemenuhan rentang 12–16 SKS, dan rasio DTPS terhadap mahasiswa.',
            'metrics'    => array(
                'jumlah_dtps'         => array('label' => 'Jumlah DTPS', 'type' => 'int', 'unit' => 'dosen', 'benchmark' => ''),
                'rata_sks_ewmp'       => array('label' => 'Rata-rata SKS EWMP', 'type' => 'float', 'unit' => 'SKS', 'benchmark' => 'bkd_min_sks'),
                'persen_memenuhi_bkd' => array('label' => 'DTPS Memenuhi 12–16 SKS', 'type' => 'pct', 'unit' => '%', 'benchmark' => ''),
                'rasio_dtps_mhs'      => array('label' => 'Rasio Mahasiswa : 1 DTPS', 'type' => 'float', 'unit' => ':1', 'benchmark' => 'rasio_dtps_mhs_max', 'invert' => true),
                'rata_bimbingan'      => array('label' => 'Rata-rata Bimbingan TA/DTPS', 'type' => 'float', 'unit' => 'mhs', 'benchmark' => ''),
                'persen_doktor_gb'    => array('label' => 'DTPS Berkualifikasi S3 / GB', 'type' => 'pct', 'unit' => '%', 'benchmark' => ''),
            ),
        ),
        'tracer_study' => array(
            'key'        => 'tracer_study',
            'slug'       => 'tracer-study',
            'short'      => 'Tracer Study',
            'title'      => 'Tracer Study & Kepuasan Pengguna Lulusan',
            'kriteria'   => 'K3',
            'record_key' => 'tracer',
            'sheet_tab'  => 'TRACER_STUDY',
            'icon'       => '🎯',
            'desc'       => 'Response rate alumni, waktu tunggu kerja, keselarasan bidang, sebaran profesi, dan kepuasan pengguna lulusan.',
            'metrics'    => array(
                'response_rate_pct'              => array('label' => 'Response Rate Tracer', 'type' => 'pct', 'unit' => '%', 'benchmark' => 'ts_response_rate_min'),
                'tunggu_lt_3bln_pct'             => array('label' => 'Waktu Tunggu < 3 Bulan', 'type' => 'pct', 'unit' => '%', 'benchmark' => 'ts_tunggu_3bln_target'),
                'tunggu_3_6bln_pct'              => array('label' => 'Waktu Tunggu 3–6 Bulan', 'type' => 'pct', 'unit' => '%', 'benchmark' => ''),
                'tunggu_gt_6bln_pct'             => array('label' => 'Waktu Tunggu > 6 Bulan', 'type' => 'pct', 'unit' => '%', 'benchmark' => ''),
                'rata_waktu_tunggu_bln'          => array('label' => 'Rata-rata Waktu Tunggu', 'type' => 'float', 'unit' => 'bln', 'benchmark' => 'ts_waktu_tunggu_max_bln', 'invert' => true),
                'keselarasan_tinggi_pct'         => array('label' => 'Keselarasan Bidang (Tinggi)', 'type' => 'pct', 'unit' => '%', 'benchmark' => 'ts_keselarasan_min'),
                'kepuasan_pengguna_sangat_baik'  => array('label' => 'Kepuasan Pengguna (Sangat Baik)', 'type' => 'pct', 'unit' => '%', 'benchmark' => 'ts_kepuasan_min'),
                'wirausaha_pct'                  => array('label' => 'Lulusan Wirausaha / Mandiri', 'type' => 'pct', 'unit' => '%', 'benchmark' => ''),
                'studi_lanjut_pct'               => array('label' => 'Lulusan Studi Lanjut', 'type' => 'pct', 'unit' => '%', 'benchmark' => ''),
            ),
        ),
        'luaran' => array(
            'key'        => 'luaran',
            'slug'       => 'luaran',
            'short'      => 'Luaran & Inovasi',
            'title'      => 'Produktivitas Luaran & Inovasi',
            'kriteria'   => 'K3 & K4',
            'record_key' => '',
            'sheet_tab'  => '',
            'icon'       => '📚',
            'desc'       => 'Publikasi Scopus/SINTA, prosiding, buku ajar, HKI, penelitian/PkM, prestasi & karya inovasi mahasiswa.',
            'metrics'    => array(
                'publikasi_scopus'     => array('label' => 'Publikasi Scopus / WoS', 'type' => 'int', 'unit' => 'artikel', 'benchmark' => ''),
                'publikasi_sinta'      => array('label' => 'Publikasi SINTA 1–6', 'type' => 'int', 'unit' => 'artikel', 'benchmark' => ''),
                'publikasi_lain'       => array('label' => 'Prosiding / Scholar / Lain', 'type' => 'int', 'unit' => 'artikel', 'benchmark' => ''),
                'scopus_per_dtps'      => array('label' => 'Rasio Scopus / DTPS', 'type' => 'float', 'unit' => '/dosen', 'benchmark' => 'scopus_per_dtps_target'),
                'sinta_per_dtps'       => array('label' => 'Rasio SINTA / DTPS', 'type' => 'float', 'unit' => '/dosen', 'benchmark' => 'sinta_per_dtps_target'),
                'jumlah_penelitian'    => array('label' => 'Judul Penelitian', 'type' => 'int', 'unit' => 'judul', 'benchmark' => ''),
                'jumlah_pkm'           => array('label' => 'Judul PkM', 'type' => 'int', 'unit' => 'judul', 'benchmark' => ''),
                'jumlah_buku'          => array('label' => 'Buku Ajar / Monograf', 'type' => 'int', 'unit' => 'judul', 'benchmark' => ''),
                'jumlah_hki'           => array('label' => 'HKI / Paten / Hak Cipta', 'type' => 'int', 'unit' => 'karya', 'benchmark' => ''),
                'prestasi_mhs'         => array('label' => 'Prestasi Mahasiswa', 'type' => 'int', 'unit' => 'prestasi', 'benchmark' => ''),
                'karya_inovasi_mhs'    => array('label' => 'Karya Inovasi Mahasiswa', 'type' => 'int', 'unit' => 'karya', 'benchmark' => 'publikasi_mhs_target'),
            ),
        ),
        'keuangan' => array(
            'key'        => 'keuangan',
            'slug'       => 'keuangan',
            'short'      => 'Keuangan Tridharma',
            'title'      => 'Keuangan & Realisasi Anggaran Tridharma',
            'kriteria'   => 'K5',
            'record_key' => 'keuangan',
            'sheet_tab'  => 'KEUANGAN',
            'icon'       => '💰',
            'desc'       => 'Pagu vs realisasi operasional pendidikan, penelitian, PkM, investasi SDM & sarpras per sumber dana.',
            'metrics'    => array(
                'total_pagu_rp'         => array('label' => 'Total Pagu Anggaran', 'type' => 'currency', 'unit' => 'Rp', 'benchmark' => ''),
                'total_realisasi_rp'    => array('label' => 'Total Realisasi', 'type' => 'currency', 'unit' => 'Rp', 'benchmark' => ''),
                'serapan_pct'           => array('label' => 'Persentase Serapan', 'type' => 'pct', 'unit' => '%', 'benchmark' => ''),
                'dana_penelitian_dtps'  => array('label' => 'Dana Penelitian / DTPS / Thn', 'type' => 'currency', 'unit' => 'Rp', 'benchmark' => 'dana_penelitian_dtps_min'),
                'dana_pkm_dtps'         => array('label' => 'Dana PkM / DTPS / Thn', 'type' => 'currency', 'unit' => 'Rp', 'benchmark' => 'dana_pkm_dtps_min'),
                'operasional_per_mhs'   => array('label' => 'Biaya Operasional / Mhs', 'type' => 'currency', 'unit' => 'Rp', 'benchmark' => ''),
            ),
        ),
        'rekognisi_mitra' => array(
            'key'        => 'rekognisi_mitra',
            'slug'       => 'rekognisi-mitra',
            'short'      => 'Rekognisi & Mitra',
            'title'      => 'Rekognisi & Keterlibatan Mitra / Praktisi',
            'kriteria'   => 'K2 & K4',
            'record_key' => 'rekognisi',
            'sheet_tab'  => 'REKOGNISI_MITRA',
            'icon'       => '🤝',
            'desc'       => 'Rekognisi dosen & mahasiswa, praktisi mengajar, visiting professor, dan kerjasama aktif MoA/IA.',
            'metrics'    => array(
                'rekognisi_dosen'      => array('label' => 'Rekognisi Dosen', 'type' => 'int', 'unit' => 'kegiatan', 'benchmark' => ''),
                'rekognisi_mhs'        => array('label' => 'Rekognisi Mahasiswa', 'type' => 'int', 'unit' => 'kegiatan', 'benchmark' => ''),
                'praktisi_mengajar'    => array('label' => 'Praktisi Mengajar / Tamu', 'type' => 'int', 'unit' => 'sesi', 'benchmark' => ''),
                'kerjasama_aktif'      => array('label' => 'Kerjasama MoA/IA Aktif', 'type' => 'int', 'unit' => 'mitra', 'benchmark' => ''),
                'mitra_internasional'  => array('label' => 'Rekognisi / Mitra Internasional', 'type' => 'int', 'unit' => 'item', 'benchmark' => ''),
                'mitra_nasional'       => array('label' => 'Rekognisi / Mitra Nasional', 'type' => 'int', 'unit' => 'item', 'benchmark' => ''),
            ),
        ),
        'ami_ppepp' => array(
            'key'        => 'ami_ppepp',
            'slug'       => 'ami-ppepp',
            'short'      => 'AMI & PPEPP',
            'title'      => 'Penjaminan Mutu, AMI & Siklus PPEPP',
            'kriteria'   => 'K9',
            'record_key' => 'ami',
            'sheet_tab'  => 'AMI_PPEPP',
            'icon'       => '🛡️',
            'desc'       => 'Skor Audit Mutu Internal per kriteria K1–K9, status temuan, tindak lanjut (RTL), serta IKM Survei GPM.',
            'metrics'    => array(
                'rata_skor_ami'        => array('label' => 'Rata-rata Skor AMI', 'type' => 'float', 'unit' => '/4.00', 'benchmark' => 'ami_skor_min'),
                'tindak_lanjut_pct'    => array('label' => 'Progres Tindak Lanjut (RTL)', 'type' => 'pct', 'unit' => '%', 'benchmark' => 'ami_tindak_lanjut_min_pct'),
                'jumlah_temuan'        => array('label' => 'Total Butir Audit', 'type' => 'int', 'unit' => 'butir', 'benchmark' => ''),
                'jumlah_kts'           => array('label' => 'Temuan KTS Terbuka', 'type' => 'int', 'unit' => 'temuan', 'benchmark' => ''),
                'ikm_skor'             => array('label' => 'Indeks Kepuasan (IKM GPM)', 'type' => 'float', 'unit' => '/4.00', 'benchmark' => 'ikm_min'),
                'ikm_pct'              => array('label' => 'Persentase Kepuasan GPM', 'type' => 'pct', 'unit' => '%', 'benchmark' => ''),
                'dokumen_mutu_aktif'   => array('label' => 'Dokumen Mutu Resmi', 'type' => 'int', 'unit' => 'dok', 'benchmark' => ''),
            ),
        ),
        'capaian_studi' => array(
            'key'        => 'capaian_studi',
            'slug'       => 'capaian-studi',
            'short'      => 'Capaian Studi & CPL',
            'title'      => 'Kelulusan Tepat Waktu, IPK, Masa Studi & CPL',
            'kriteria'   => 'K3 & K6',
            'record_key' => 'capaian_studi',
            'sheet_tab'  => 'CAPAIAN_STUDI',
            'icon'       => '🎓',
            'desc'       => 'Tren mahasiswa aktif, kelulusan tepat waktu (KTW), rata-rata masa studi, IPK lulusan, rasio DO, dan capaian CPL.',
            'metrics'    => array(
                'total_mhs_aktif'        => array('label' => 'Mahasiswa Aktif', 'type' => 'int', 'unit' => 'mhs', 'benchmark' => ''),
                'ktw_pct'                => array('label' => 'Kelulusan Tepat Waktu (KTW)', 'type' => 'pct', 'unit' => '%', 'benchmark' => 'ktw_min_pct'),
                'keberhasilan_studi_pct' => array('label' => 'Keberhasilan Studi', 'type' => 'pct', 'unit' => '%', 'benchmark' => ''),
                'rata_masa_studi_thn'    => array('label' => 'Rata-rata Masa Studi', 'type' => 'float', 'unit' => 'thn', 'benchmark' => ''),
                'ipk_rata'               => array('label' => 'IPK Rata-rata Lulusan', 'type' => 'float', 'unit' => '', 'benchmark' => 'ipk_min'),
                'rasio_do_pct'           => array('label' => 'Rasio Putus Studi (DO)', 'type' => 'pct', 'unit' => '%', 'benchmark' => ''),
                'cpl_rata_pct'           => array('label' => 'Rata-rata Ketercapaian CPL', 'type' => 'pct', 'unit' => '%', 'benchmark' => 'cpl_min_pct'),
            ),
        ),
    );
}
}

if (!function_exists('ppb_lamdik_get_record_schemas')) {
function ppb_lamdik_get_record_schemas() {
    return array(
        'bkd' => array(
            'key'       => 'bkd',
            'option'    => 'ppb_lamdik_records_bkd',
            'sheet_tab' => 'BKD_EWMP',
            'label'     => 'Beban Kerja Dosen (BKD / EWMP)',
            'columns'   => array(
                'id'                   => array('label' => 'ID', 'type' => 'id'),
                'unit'                 => array('label' => 'Jenjang (s1/s2/s3)', 'type' => 'unit'),
                'periode'              => array('label' => 'Periode (TS-2/TS-1/TS)', 'type' => 'periode'),
                'nama_dosen'           => array('label' => 'Nama Dosen', 'type' => 'text'),
                'nip'                  => array('label' => 'NIP', 'type' => 'text'),
                'nidn'                 => array('label' => 'NIDN', 'type' => 'text'),
                'jabatan_fungsional'   => array('label' => 'Jabatan Fungsional', 'type' => 'text'),
                'pendidikan_terakhir'  => array('label' => 'Pendidikan (S2/S3)', 'type' => 'text'),
                'status_dtps'          => array('label' => 'Status DTPS (ya/tidak)', 'type' => 'text'),
                'sks_pengajaran'       => array('label' => 'SKS Pengajaran', 'type' => 'float'),
                'sks_pembimbingan'     => array('label' => 'SKS Pembimbingan', 'type' => 'float'),
                'sks_penelitian'       => array('label' => 'SKS Penelitian', 'type' => 'float'),
                'sks_pkm'              => array('label' => 'SKS PkM', 'type' => 'float'),
                'sks_penunjang'        => array('label' => 'SKS Penunjang', 'type' => 'float'),
                'total_sks'            => array('label' => 'Total SKS', 'type' => 'float'),
                'jumlah_mhs_bimbingan' => array('label' => 'Jml Mhs Bimbingan', 'type' => 'int'),
                'simpulan_bkd'         => array('label' => 'Simpulan (M/TM/Lebih)', 'type' => 'text'),
                'catatan'              => array('label' => 'Catatan', 'type' => 'text'),
            ),
        ),
        'tracer' => array(
            'key'       => 'tracer',
            'option'    => 'ppb_lamdik_records_tracer',
            'sheet_tab' => 'TRACER_STUDY',
            'label'     => 'Tracer Study & Kepuasan Pengguna',
            'columns'   => array(
                'id'                              => array('label' => 'ID', 'type' => 'id'),
                'unit'                            => array('label' => 'Jenjang (s1/s2/s3)', 'type' => 'unit'),
                'periode'                         => array('label' => 'Periode (TS-2/TS-1/TS)', 'type' => 'periode'),
                'tahun_lulus'                     => array('label' => 'Tahun Lulus', 'type' => 'int'),
                'jumlah_lulusan'                  => array('label' => 'Jumlah Lulusan', 'type' => 'int'),
                'jumlah_responden'                => array('label' => 'Jumlah Responden', 'type' => 'int'),
                'response_rate_pct'               => array('label' => 'Response Rate (%)', 'type' => 'float'),
                'tunggu_lt_3bln_pct'              => array('label' => 'Tunggu <3 Bln (%)', 'type' => 'float'),
                'tunggu_3_6bln_pct'               => array('label' => 'Tunggu 3-6 Bln (%)', 'type' => 'float'),
                'tunggu_gt_6bln_pct'              => array('label' => 'Tunggu >6 Bln (%)', 'type' => 'float'),
                'rata_waktu_tunggu_bln'           => array('label' => 'Rata Waktu Tunggu (Bln)', 'type' => 'float'),
                'keselarasan_tinggi_pct'          => array('label' => 'Keselarasan Tinggi (%)', 'type' => 'float'),
                'keselarasan_sedang_pct'          => array('label' => 'Keselarasan Sedang (%)', 'type' => 'float'),
                'keselarasan_rendah_pct'          => array('label' => 'Keselarasan Rendah (%)', 'type' => 'float'),
                'gaji_rata_juta'                  => array('label' => 'Gaji Rata-rata (Juta Rp)', 'type' => 'float'),
                'wirausaha_pct'                   => array('label' => 'Wirausaha (%)', 'type' => 'float'),
                'studi_lanjut_pct'                => array('label' => 'Studi Lanjut (%)', 'type' => 'float'),
                'kepuasan_pengguna_sangat_baik_pct' => array('label' => 'Kepuasan Sangat Baik (%)', 'type' => 'float'),
                'kepuasan_etika_pct'              => array('label' => 'Kepuasan Etika (%)', 'type' => 'float'),
                'kepuasan_keahlian_pct'           => array('label' => 'Kepuasan Keahlian (%)', 'type' => 'float'),
                'kepuasan_it_pct'                 => array('label' => 'Kepuasan TI (%)', 'type' => 'float'),
                'kepuasan_komunikasi_pct'         => array('label' => 'Kepuasan Komunikasi (%)', 'type' => 'float'),
                'kepuasan_bahasa_asing_pct'       => array('label' => 'Kepuasan Bahasa Asing (%)', 'type' => 'float'),
                'sebaran_profesi_json'            => array('label' => 'Sebaran Profesi (JSON)', 'type' => 'json'),
                'laporan_url'                     => array('label' => 'URL Laporan', 'type' => 'url'),
                'catatan'                         => array('label' => 'Catatan Analisis', 'type' => 'text'),
            ),
        ),
        'keuangan' => array(
            'key'       => 'keuangan',
            'option'    => 'ppb_lamdik_records_keuangan',
            'sheet_tab' => 'KEUANGAN',
            'label'     => 'Keuangan & Realisasi Anggaran Tridharma',
            'columns'   => array(
                'id'           => array('label' => 'ID', 'type' => 'id'),
                'unit'         => array('label' => 'Jenjang (s1/s2/s3/all)', 'type' => 'unit'),
                'periode'      => array('label' => 'Periode (TS-2/TS-1/TS)', 'type' => 'periode'),
                'kategori'     => array('label' => 'Kategori', 'type' => 'enum', 'allowed' => array('operasional_pendidikan', 'penelitian', 'pkm', 'investasi_sdm', 'investasi_sarpras', 'kemahasiswaan')),
                'sumber_dana'  => array('label' => 'Sumber Dana', 'type' => 'enum', 'allowed' => array('pnbp', 'drtpm', 'apbn', 'kerjasama', 'mandiri', 'lainnya')),
                'pagu_rp'      => array('label' => 'Pagu (Rp)', 'type' => 'float'),
                'realisasi_rp' => array('label' => 'Realisasi (Rp)', 'type' => 'float'),
                'keterangan'   => array('label' => 'Keterangan', 'type' => 'text'),
                'dokumen_url'  => array('label' => 'URL Dokumen', 'type' => 'url'),
            ),
        ),
        'rekognisi' => array(
            'key'       => 'rekognisi',
            'option'    => 'ppb_lamdik_records_rekognisi',
            'sheet_tab' => 'REKOGNISI_MITRA',
            'label'     => 'Rekognisi & Keterlibatan Mitra / Praktisi',
            'columns'   => array(
                'id'               => array('label' => 'ID', 'type' => 'id'),
                'unit'             => array('label' => 'Jenjang (s1/s2/s3/all)', 'type' => 'unit'),
                'periode'          => array('label' => 'Periode (TS-2/TS-1/TS)', 'type' => 'periode'),
                'tipe'             => array('label' => 'Tipe', 'type' => 'enum', 'allowed' => array('rekognisi_dosen', 'rekognisi_mhs', 'praktisi_mengajar', 'kerjasama_moa', 'kerjasama_ia', 'visiting_professor')),
                'tingkat'          => array('label' => 'Tingkat', 'type' => 'enum', 'allowed' => array('lokal', 'nasional', 'internasional')),
                'nama_subjek'      => array('label' => 'Nama Subjek / Dosen / Mhs', 'type' => 'text'),
                'judul_kegiatan'   => array('label' => 'Judul Kegiatan / Rekognisi', 'type' => 'text'),
                'mitra_lembaga'    => array('label' => 'Mitra / Lembaga', 'type' => 'text'),
                'tahun'            => array('label' => 'Tahun', 'type' => 'int'),
                'status'           => array('label' => 'Status', 'type' => 'enum', 'allowed' => array('aktif', 'selesai', 'perpanjangan')),
                'tanggal_berakhir' => array('label' => 'Tanggal Berakhir', 'type' => 'text'),
                'dokumen_url'      => array('label' => 'URL Dokumen', 'type' => 'url'),
            ),
        ),
        'ami' => array(
            'key'       => 'ami',
            'option'    => 'ppb_lamdik_records_ami',
            'sheet_tab' => 'AMI_PPEPP',
            'label'     => 'AMI & Siklus PPEPP',
            'columns'   => array(
                'id'                    => array('label' => 'ID', 'type' => 'id'),
                'unit'                  => array('label' => 'Jenjang (s1/s2/s3/all)', 'type' => 'unit'),
                'periode'               => array('label' => 'Periode (TS-2/TS-1/TS)', 'type' => 'periode'),
                'kode_kriteria'         => array('label' => 'Kode Kriteria (K1..K9)', 'type' => 'text'),
                'tahap_ppepp'           => array('label' => 'Tahap PPEPP (P/P2/E/P3/P4)', 'type' => 'text'),
                'aspek_standar'         => array('label' => 'Aspek Standar', 'type' => 'text'),
                'skor_ami'              => array('label' => 'Skor AMI (0-4)', 'type' => 'float'),
                'target_skor'           => array('label' => 'Target Skor (0-4)', 'type' => 'float'),
                'status_temuan'         => array('label' => 'Status Temuan', 'type' => 'enum', 'allowed' => array('sesuai', 'ob', 'kts_minor', 'kts_mayor', 'selesai_rtl')),
                'deskripsi_temuan'      => array('label' => 'Deskripsi Temuan', 'type' => 'text'),
                'rencana_tindak_lanjut' => array('label' => 'Rencana Tindak Lanjut', 'type' => 'text'),
                'pic'                   => array('label' => 'PIC', 'type' => 'text'),
                'batas_waktu'           => array('label' => 'Batas Waktu', 'type' => 'text'),
                'progres_rtl_pct'       => array('label' => 'Progres RTL (%)', 'type' => 'float'),
                'eviden_url'            => array('label' => 'URL Eviden', 'type' => 'url'),
            ),
        ),
        'capaian_studi' => array(
            'key'       => 'capaian_studi',
            'option'    => 'ppb_lamdik_records_capaian_studi',
            'sheet_tab' => 'CAPAIAN_STUDI',
            'label'     => 'Capaian Studi, KTW, IPK & CPL',
            'columns'   => array(
                'id'                      => array('label' => 'ID', 'type' => 'id'),
                'unit'                    => array('label' => 'Jenjang (s1/s2/s3)', 'type' => 'unit'),
                'periode'                 => array('label' => 'Periode (TS-2/TS-1/TS)', 'type' => 'periode'),
                'angkatan'                => array('label' => 'Angkatan', 'type' => 'text'),
                'jumlah_mhs_masuk'        => array('label' => 'Mhs Masuk', 'type' => 'int'),
                'jumlah_mhs_aktif'        => array('label' => 'Mhs Aktif', 'type' => 'int'),
                'jumlah_lulus_total'      => array('label' => 'Total Lulus', 'type' => 'int'),
                'jumlah_lulus_tepat_waktu'=> array('label' => 'Lulus Tepat Waktu', 'type' => 'int'),
                'ktw_pct'                 => array('label' => 'KTW (%)', 'type' => 'float'),
                'rata_masa_studi_thn'     => array('label' => 'Masa Studi (Thn)', 'type' => 'float'),
                'ipk_min'                 => array('label' => 'IPK Min', 'type' => 'float'),
                'ipk_rata'                => array('label' => 'IPK Rata', 'type' => 'float'),
                'ipk_max'                 => array('label' => 'IPK Maks', 'type' => 'float'),
                'rasio_do_pct'            => array('label' => 'Rasio DO (%)', 'type' => 'float'),
                'keberhasilan_studi_pct'  => array('label' => 'Keberhasilan Studi (%)', 'type' => 'float'),
                'cpl_sikap_pct'           => array('label' => 'CPL Sikap (%)', 'type' => 'float'),
                'cpl_pengetahuan_pct'     => array('label' => 'CPL Pengetahuan (%)', 'type' => 'float'),
                'cpl_ket_umum_pct'        => array('label' => 'CPL Ket. Umum (%)', 'type' => 'float'),
                'cpl_ket_khusus_pct'      => array('label' => 'CPL Ket. Khusus (%)', 'type' => 'float'),
                'catatan'                 => array('label' => 'Catatan', 'type' => 'text'),
            ),
        ),
    );
}
}

/* ========================================================================== */
/* 2. HELPER SANITASI, FORMAT, PERIODE & HASH                                 */
/* ========================================================================== */

if (!function_exists('ppb_lamdik_csv_safe_cell')) {
function ppb_lamdik_csv_safe_cell($value) {
    if (is_int($value) || is_float($value)) {
        return $value;
    }
    $s = (string) $value;
    if ($s !== '' && preg_match('/^[=+\-@\t\r]/', $s)) {
        return "'" . $s;
    }
    return $s;
}
}

if (!function_exists('ppb_lamdik_normalize_periode')) {
function ppb_lamdik_normalize_periode($raw) {
    $p = strtoupper(trim((string) $raw));
    if ($p === 'TS-2' || $p === 'TS2' || $p === 'TS - 2') return 'TS-2';
    if ($p === 'TS-1' || $p === 'TS1' || $p === 'TS - 1') return 'TS-1';
    if ($p === 'TS' || $p === 'TS0' || $p === '') return 'TS';
    return 'TS';
}
}

if (!function_exists('ppb_lamdik_normalize_unit')) {
function ppb_lamdik_normalize_unit($raw, $allow_all = true) {
    $u = strtolower(trim((string) $raw));
    if ($allow_all && in_array($u, array('all', 'semua', 'jurusan', ''), true)) {
        return 'all';
    }
    $prodi = ppb_lamdik_get_prodi_map();
    if (isset($prodi[$u])) return $u;
    if (function_exists('ppb_normalize_unit_slug')) {
        $n = ppb_normalize_unit_slug($u, 's1');
        if ($n !== 'jurusan') return $n;
    }
    return $allow_all ? 'all' : 's1';
}
}

if (!function_exists('ppb_lamdik_parse_number')) {
function ppb_lamdik_parse_number($raw, $is_int = false) {
    if (is_int($raw) || is_float($raw)) {
        return $is_int ? (int) round($raw) : (float) $raw;
    }
    $s = trim((string) $raw);
    if ($s === '' || $s === '-') return 0;
    // Buang simbol mata uang, persen, spasi
    $s = str_replace(array('Rp', 'rp', '%', ' '), '', $s);
    // Deteksi format ribuan Indonesia vs US
    if (strpos($s, ',') !== false && strpos($s, '.') !== false) {
        if (strrpos($s, ',') > strrpos($s, '.')) {
            $s = str_replace('.', '', $s);
            $s = str_replace(',', '.', $s);
        } else {
            $s = str_replace(',', '', $s);
        }
    } elseif (strpos($s, ',') !== false) {
        if (preg_match('/,\d{1,2}$/', $s)) {
            $s = str_replace(',', '.', $s);
        } else {
            $s = str_replace(',', '', $s);
        }
    }
    $val = is_numeric($s) ? (float) $s : 0.0;
    return $is_int ? (int) round($val) : round($val, 4);
}
}

if (!function_exists('ppb_lamdik_sanitize_record_row')) {
function ppb_lamdik_sanitize_record_row($record_key, $raw_row, $idx = 0) {
    $schemas = ppb_lamdik_get_record_schemas();
    if (!isset($schemas[$record_key]) || !is_array($raw_row)) {
        return null;
    }
    $schema = $schemas[$record_key];
    $clean = array();
    $has_content = false;

    foreach ($schema['columns'] as $col => $meta) {
        $type = $meta['type'] ?? 'text';
        $val  = $raw_row[$col] ?? '';
        switch ($type) {
            case 'id':
                $s = sanitize_key((string) $val);
                $clean[$col] = $s !== '' ? $s : ($record_key . '_' . ($idx + 1) . '_' . substr(md5(wp_json_encode($raw_row)), 0, 6));
                break;
            case 'unit':
                $allow_all = in_array($record_key, array('keuangan', 'rekognisi', 'ami'), true);
                $clean[$col] = ppb_lamdik_normalize_unit($val, $allow_all);
                break;
            case 'periode':
                $clean[$col] = ppb_lamdik_normalize_periode($val);
                break;
            case 'int':
                $clean[$col] = ppb_lamdik_parse_number($val, true);
                if ($clean[$col] != 0) $has_content = true;
                break;
            case 'float':
                $clean[$col] = ppb_lamdik_parse_number($val, false);
                if ($clean[$col] != 0) $has_content = true;
                break;
            case 'enum':
                $v = strtolower(trim((string) $val));
                $allowed = $meta['allowed'] ?? array();
                $clean[$col] = in_array($v, $allowed, true) ? $v : ($allowed[0] ?? $v);
                $has_content = true;
                break;
            case 'url':
                $u = trim((string) $val);
                if ($u === '' || $u === '-') {
                    $clean[$col] = '';
                } else {
                    $clean[$col] = function_exists('ppb_clean_document_url') ? ppb_clean_document_url($u) : esc_url_raw($u);
                }
                break;
            case 'json':
                if (is_array($val)) {
                    $clean[$col] = wp_json_encode($val, JSON_UNESCAPED_UNICODE);
                    $has_content = true;
                } else {
                    $s = trim((string) $val);
                    if ($s !== '') {
                        $decoded = json_decode($s, true);
                        $clean[$col] = is_array($decoded) ? wp_json_encode($decoded, JSON_UNESCAPED_UNICODE) : '';
                        if ($clean[$col] !== '') $has_content = true;
                    } else {
                        $clean[$col] = '';
                    }
                }
                break;
            default:
                $s = sanitize_text_field((string) $val);
                $clean[$col] = $s;
                if ($s !== '') $has_content = true;
                break;
        }
    }

    if (!$has_content) {
        return null;
    }

    // Auto-hitung nilai turunan aman untuk BKD & Capaian Studi
    if ($record_key === 'bkd') {
        $sum = (float) $clean['sks_pengajaran'] + (float) $clean['sks_pembimbingan']
             + (float) $clean['sks_penelitian'] + (float) $clean['sks_pkm'] + (float) $clean['sks_penunjang'];
        if ($clean['total_sks'] <= 0 && $sum > 0) {
            $clean['total_sks'] = round($sum, 2);
        }
        if ($clean['simpulan_bkd'] === '') {
            $t = (float) $clean['total_sks'];
            $clean['simpulan_bkd'] = ($t < 12) ? 'TM' : (($t > 16) ? 'Lebih' : 'M');
        }
    }
    if ($record_key === 'tracer') {
        if ($clean['response_rate_pct'] <= 0 && $clean['jumlah_lulusan'] > 0 && $clean['jumlah_responden'] > 0) {
            $clean['response_rate_pct'] = round(($clean['jumlah_responden'] / $clean['jumlah_lulusan']) * 100, 2);
        }
    }
    if ($record_key === 'capaian_studi') {
        if ($clean['ktw_pct'] <= 0 && $clean['jumlah_mhs_masuk'] > 0 && $clean['jumlah_lulus_tepat_waktu'] > 0) {
            $clean['ktw_pct'] = round(($clean['jumlah_lulus_tepat_waktu'] / $clean['jumlah_mhs_masuk']) * 100, 2);
        }
    }

    $clean['is_seed_draft'] = !empty($raw_row['is_seed_draft']);
    return $clean;
}
}

if (!function_exists('ppb_lamdik_canonicalize_for_hash')) {
function ppb_lamdik_canonicalize_for_hash($data) {
    if (is_array($data)) {
        $is_assoc = array_keys($data) !== range(0, count($data) - 1);
        if ($is_assoc) {
            ksort($data);
        }
        foreach ($data as $k => $v) {
            $data[$k] = ppb_lamdik_canonicalize_for_hash($v);
        }
        return $data;
    }
    if (is_float($data)) {
        return round($data, 4);
    }
    return $data;
}
}

if (!function_exists('ppb_lamdik_compute_dataset_hash')) {
function ppb_lamdik_compute_dataset_hash($dataset_key) {
    $payload = array();
    $schemas = ppb_lamdik_get_record_schemas();
    if (isset($schemas[$dataset_key])) {
        $rows = ppb_lamdik_get_records($dataset_key);
        $stripped = array();
        foreach ($rows as $r) {
            $row_copy = $r;
            unset($row_copy['is_seed_draft']);
            $stripped[] = $row_copy;
        }
        usort($stripped, function($a, $b) {
            return strcmp((string) ($a['id'] ?? ''), (string) ($b['id'] ?? ''));
        });
        $payload = $stripped;
    } elseif ($dataset_key === 'snapshot_override') {
        $cfg = ppb_lamdik_get_analytics_config();
        $payload = array(
            'mode_matrix'   => $cfg['mode_matrix'] ?? array(),
            'snapshot_meta' => $cfg['snapshot_meta'] ?? array(),
            'snapshots'     => ppb_lamdik_get_snapshots_raw(),
        );
    } elseif ($dataset_key === 'benchmark') {
        $cfg = ppb_lamdik_get_analytics_config();
        $payload = array(
            'ts_label'    => $cfg['ts_label'] ?? '2025/2026',
            'ts_year_end' => (int) ($cfg['ts_year_end'] ?? 2026),
            'benchmarks'  => $cfg['benchmarks'] ?? array(),
        );
    }
    $canon = ppb_lamdik_canonicalize_for_hash($payload);
    return hash('sha256', wp_json_encode($canon, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}
}

/* ========================================================================== */
/* 3. KONFIGURASI, BENCHMARK, PRESET STATUS & PERIODE TS                      */
/* ========================================================================== */

if (!function_exists('ppb_lamdik_get_status_presets')) {
function ppb_lamdik_get_status_presets() {
    return array(
        'live_system' => array(
            'label'   => 'Aktual Sistem',
            'variant' => 'success',
            'desc'    => 'Dihitung langsung dari database & data operasional sistem.',
        ),
        'snapshot_curated' => array(
            'label'   => 'Snapshot Terkurasi · Perlu Sinkronisasi',
            'variant' => 'warning',
            'desc'    => 'Data khusus akreditasi yang dikurasi manual sambil menunggu pembaruan data sistem.',
        ),
        'projection_target' => array(
            'label'   => 'Proyeksi / Target Akreditasi',
            'variant' => 'info',
            'desc'    => 'Angka proyeksi atau target capaian untuk perencanaan akreditasi.',
        ),
        'draft_seed' => array(
            'label'   => 'Draft / Contoh — Harap Verifikasi',
            'variant' => 'muted',
            'desc'    => 'Data awal contoh otomatis; mohon periksa dan ganti dengan data resmi.',
        ),
        'verified_manual' => array(
            'label'   => 'Terverifikasi Manual (Borang)',
            'variant' => 'primary',
            'desc'    => 'Telah diverifikasi oleh Tim Borang / Gugus Penjaminan Mutu.',
        ),
    );
}
}

if (!function_exists('ppb_lamdik_get_benchmark_definitions')) {
function ppb_lamdik_get_benchmark_definitions() {
    return array(
        'bkd_min_sks'               => array('label' => 'BKD Minimum per DTPS', 'default' => 12, 'unit' => 'SKS', 'desc' => 'Batas bawah beban kerja EWMP per semester (UU Guru & Dosen).'),
        'bkd_max_sks'               => array('label' => 'BKD Maksimum per DTPS', 'default' => 16, 'unit' => 'SKS', 'desc' => 'Batas atas ideal beban kerja EWMP per semester.'),
        'rasio_dtps_mhs_max'        => array('label' => 'Rasio Maks. Mahasiswa : DTPS', 'default' => 30, 'unit' => ':1', 'desc' => 'Batas rasio ideal rumpun sosial/kependidikan.'),
        'ts_response_rate_min'      => array('label' => 'Response Rate Tracer Min.', 'default' => 50, 'unit' => '%', 'desc' => 'Persentase responden lulusan minimal standar akreditasi.'),
        'ts_waktu_tunggu_max_bln'   => array('label' => 'Rata-rata Waktu Tunggu Maks.', 'default' => 6, 'unit' => 'bln', 'desc' => 'Target rata-rata masa tunggu memperoleh pekerjaan pertama.'),
        'ts_tunggu_3bln_target'     => array('label' => 'Target Serapan < 3 Bulan', 'default' => 60, 'unit' => '%', 'desc' => 'Target persentase lulusan bekerja dalam waktu < 3 bulan.'),
        'ts_keselarasan_min'        => array('label' => 'Keselarasan Bidang Kerja Min.', 'default' => 80, 'unit' => '%', 'desc' => 'Target persentase keselarasan tinggi dengan CPL prodi.'),
        'ts_kepuasan_min'           => array('label' => 'Kepuasan Pengguna Lulusan Min.', 'default' => 80, 'unit' => '%', 'desc' => 'Persentase kategori Sangat Baik dari pengguna lulusan.'),
        'ktw_min_pct'               => array('label' => 'Kelulusan Tepat Waktu (KTW) Min.', 'default' => 50, 'unit' => '%', 'desc' => 'Persentase mahasiswa lulus tepat waktu.'),
        'ipk_min'                   => array('label' => 'IPK Rata-rata Target Min.', 'default' => 3.25, 'unit' => '', 'desc' => 'Target rata-rata IPK lulusan.'),
        'ikm_min'                   => array('label' => 'Skor IKM Survei GPM Min.', 'default' => 3.25, 'unit' => '/4.00', 'desc' => 'Target indeks kepuasan layanan (skala 1–4).'),
        'ami_skor_min'              => array('label' => 'Skor AMI / Kriteria Target', 'default' => 3.50, 'unit' => '/4.00', 'desc' => 'Target skor unggul pada audit mutu internal K1–K9.'),
        'ami_tindak_lanjut_min_pct' => array('label' => 'Progres RTL AMI Min.', 'default' => 85, 'unit' => '%', 'desc' => 'Target penyelesaian rencana tindak lanjut hasil AMI.'),
        'scopus_per_dtps_target'    => array('label' => 'Target Publikasi Scopus / DTPS', 'default' => 0.50, 'unit' => '/dosen', 'desc' => 'Target artikel bereputasi internasional per DTPS.'),
        'sinta_per_dtps_target'     => array('label' => 'Target Publikasi SINTA / DTPS', 'default' => 1.50, 'unit' => '/dosen', 'desc' => 'Target artikel terakreditasi nasional per DTPS.'),
        'publikasi_mhs_target'      => array('label' => 'Target Karya / Inovasi Mhs', 'default' => 15, 'unit' => 'karya', 'desc' => 'Target karya inovasi & produk terpublikasi mahasiswa.'),
        'dana_penelitian_dtps_min'  => array('label' => 'Dana Penelitian / DTPS / Thn Min.', 'default' => 10000000, 'unit' => 'Rp', 'desc' => 'Standar kecukupan pendanaan penelitian per DTPS per tahun.'),
        'dana_pkm_dtps_min'         => array('label' => 'Dana PkM / DTPS / Thn Min.', 'default' => 5000000, 'unit' => 'Rp', 'desc' => 'Standar kecukupan pendanaan pengabdian per DTPS per tahun.'),
        'cpl_min_pct'               => array('label' => 'Ketercapaian CPL Minimum', 'default' => 75, 'unit' => '%', 'desc' => 'Target rata-rata ketercapaian CPL prodi.'),
    );
}
}

if (!function_exists('ppb_lamdik_get_default_analytics_config')) {
function ppb_lamdik_get_default_analytics_config() {
    $bench_defs = ppb_lamdik_get_benchmark_definitions();
    $benchmarks = array();
    foreach ($bench_defs as $bk => $bm) {
        $benchmarks[$bk] = $bm['default'];
    }

    $modules = ppb_lamdik_get_module_registry();
    $prodi   = ppb_lamdik_get_prodi_map();
    $mode_matrix   = array();
    $snapshot_meta = array();

    foreach ($modules as $mkey => $mmeta) {
        $mode_matrix[$mkey]   = array();
        $snapshot_meta[$mkey] = array();
        foreach ($prodi as $slug => $pmeta) {
            $mode_matrix[$mkey][$slug] = 'live';
            $snapshot_meta[$mkey][$slug] = array(
                'status_preset' => 'snapshot_curated',
                'custom_label'  => '',
                'note_public'   => '',
                'note_internal' => '',
                'updated_at'    => '',
                'updated_by'    => '',
            );
        }
    }

    return array(
        'ts_label'      => '2025/2026',
        'ts_year_end'   => 2026,
        'mode_matrix'   => $mode_matrix,
        'snapshot_meta' => $snapshot_meta,
        'benchmarks'    => $benchmarks,
    );
}
}

if (!function_exists('ppb_lamdik_get_analytics_config')) {
function ppb_lamdik_get_analytics_config() {
    $def   = ppb_lamdik_get_default_analytics_config();
    $saved = get_option(PPB_LAMDIK_OPT_CONFIG, array());
    if (!is_array($saved) || empty($saved)) {
        return $def;
    }

    $out = $def;
    if (!empty($saved['ts_label'])) {
        $out['ts_label'] = sanitize_text_field((string) $saved['ts_label']);
    }
    if (!empty($saved['ts_year_end'])) {
        $y = (int) $saved['ts_year_end'];
        if ($y >= 2020 && $y <= 2040) {
            $out['ts_year_end'] = $y;
        }
    }
    if (!empty($saved['benchmarks']) && is_array($saved['benchmarks'])) {
        foreach ($def['benchmarks'] as $bk => $bval) {
            if (isset($saved['benchmarks'][$bk]) && is_numeric($saved['benchmarks'][$bk])) {
                $out['benchmarks'][$bk] = (float) $saved['benchmarks'][$bk];
            }
        }
    }
    if (!empty($saved['mode_matrix']) && is_array($saved['mode_matrix'])) {
        foreach ($out['mode_matrix'] as $mkey => $units) {
            if (!isset($saved['mode_matrix'][$mkey]) || !is_array($saved['mode_matrix'][$mkey])) continue;
            foreach ($units as $slug => $dmode) {
                $v = $saved['mode_matrix'][$mkey][$slug] ?? $dmode;
                $out['mode_matrix'][$mkey][$slug] = ($v === 'snapshot') ? 'snapshot' : 'live';
            }
        }
    }
    if (!empty($saved['snapshot_meta']) && is_array($saved['snapshot_meta'])) {
        foreach ($out['snapshot_meta'] as $mkey => $units) {
            if (!isset($saved['snapshot_meta'][$mkey]) || !is_array($saved['snapshot_meta'][$mkey])) continue;
            foreach ($units as $slug => $dmeta) {
                if (isset($saved['snapshot_meta'][$mkey][$slug]) && is_array($saved['snapshot_meta'][$mkey][$slug])) {
                    $out['snapshot_meta'][$mkey][$slug] = wp_parse_args($saved['snapshot_meta'][$mkey][$slug], $dmeta);
                }
            }
        }
    }
    return $out;
}
}

if (!function_exists('ppb_lamdik_save_analytics_config')) {
function ppb_lamdik_save_analytics_config($config) {
    update_option(PPB_LAMDIK_OPT_CONFIG, $config, false);
    return $config;
}
}

if (!function_exists('ppb_lamdik_get_all_periods')) {
function ppb_lamdik_get_all_periods() {
    $cfg = ppb_lamdik_get_analytics_config();
    $y   = (int) ($cfg['ts_year_end'] ?? 2026);
    return array(
        'TS-2' => array('key' => 'TS-2', 'year_label' => ($y - 3) . '/' . ($y - 2), 'year_end' => $y - 2, 'full' => 'TS-2 (' . ($y - 3) . '/' . ($y - 2) . ')'),
        'TS-1' => array('key' => 'TS-1', 'year_label' => ($y - 2) . '/' . ($y - 1), 'year_end' => $y - 1, 'full' => 'TS-1 (' . ($y - 2) . '/' . ($y - 1) . ')'),
        'TS'   => array('key' => 'TS',   'year_label' => ($y - 1) . '/' . $y,       'year_end' => $y,     'full' => 'TS (' . ($y - 1) . '/' . $y . ')'),
    );
}
}

/* ========================================================================== */
/* 4. AUDIT LOG PERUBAHAN (MAX 250 ENTRI)                                     */
/* ========================================================================== */

if (!function_exists('ppb_lamdik_log_audit')) {
function ppb_lamdik_log_audit($action, $module, $unit, $summary, $reason = '', $source = 'wp_admin', $diff_count = 0) {
    $log = get_option(PPB_LAMDIK_OPT_AUDIT, array());
    if (!is_array($log)) $log = array();

    $uid   = function_exists('get_current_user_id') ? (int) get_current_user_id() : 0;
    $login = 'system';
    if ($uid > 0 && function_exists('wp_get_current_user')) {
        $u = wp_get_current_user();
        if ($u && !empty($u->user_login)) {
            $login = (string) $u->user_login;
        }
    } elseif ($source === 'gsheet_cron') {
        $login = 'wp-cron';
    }

    $entry = array(
        'timestamp'  => function_exists('current_time') ? current_time('mysql') : gmdate('Y-m-d H:i:s'),
        'user_id'    => $uid,
        'user_login' => sanitize_text_field($login),
        'source'     => sanitize_key((string) $source),
        'module'     => sanitize_key((string) $module),
        'unit'       => sanitize_key((string) $unit),
        'action'     => sanitize_key((string) $action),
        'summary'    => sanitize_text_field((string) $summary),
        'reason'     => sanitize_text_field((string) $reason),
        'diff_count' => (int) $diff_count,
    );

    array_unshift($log, $entry);
    if (count($log) > 250) {
        $log = array_slice($log, 0, 250);
    }
    update_option(PPB_LAMDIK_OPT_AUDIT, $log, false);
    return $entry;
}
}

if (!function_exists('ppb_lamdik_get_audit_log')) {
function ppb_lamdik_get_audit_log($module_filter = '', $source_filter = '', $limit = 100) {
    $log = get_option(PPB_LAMDIK_OPT_AUDIT, array());
    if (!is_array($log)) return array();

    $out = array();
    foreach ($log as $row) {
        if (!is_array($row)) continue;
        if ($module_filter !== '' && ($row['module'] ?? '') !== $module_filter) continue;
        if ($source_filter !== '' && ($row['source'] ?? '') !== $source_filter) continue;
        $out[] = $row;
        if (count($out) >= $limit) break;
    }
    return $out;
}
}

/* ========================================================================== */
/* 5. CRUD TABEL ENTRI BARU & SNAPSHOT RAW                                    */
/* ========================================================================== */

if (!function_exists('ppb_lamdik_get_records')) {
function ppb_lamdik_get_records($record_key, $unit_filter = 'all', $periode_filter = 'all') {
    ppb_lamdik_ensure_seed_data();
    $schemas = ppb_lamdik_get_record_schemas();
    if (!isset($schemas[$record_key])) return array();

    $rows = get_option($schemas[$record_key]['option'], array());
    if (!is_array($rows)) return array();

    $out = array();
    foreach ($rows as $r) {
        if (!is_array($r)) continue;
        $ru = strtolower((string) ($r['unit'] ?? 'all'));
        $rp = strtoupper((string) ($r['periode'] ?? 'TS'));
        if ($unit_filter !== 'all' && $ru !== 'all' && $ru !== strtolower($unit_filter)) continue;
        if ($periode_filter !== 'all' && $rp !== strtoupper($periode_filter)) continue;
        $out[] = $r;
    }
    return $out;
}
}

if (!function_exists('ppb_lamdik_save_records')) {
function ppb_lamdik_save_records($record_key, $rows, $mark_verified = false, $source = 'wp_admin', $reason = '') {
    $schemas = ppb_lamdik_get_record_schemas();
    if (!isset($schemas[$record_key])) return array();

    $clean_rows = array();
    foreach ((array) $rows as $i => $row) {
        if (!is_array($row)) continue;
        if ($mark_verified) {
            $row['is_seed_draft'] = false;
        }
        $c = ppb_lamdik_sanitize_record_row($record_key, $row, $i);
        if ($c !== null) {
            $clean_rows[] = $c;
        }
    }

    update_option($schemas[$record_key]['option'], $clean_rows, false);
    ppb_lamdik_log_audit(
        'record_save',
        $record_key,
        'all',
        'Menyimpan ' . count($clean_rows) . ' baris ' . $schemas[$record_key]['label'],
        $reason,
        $source,
        count($clean_rows)
    );
    return $clean_rows;
}
}

if (!function_exists('ppb_lamdik_has_draft_seed')) {
function ppb_lamdik_has_draft_seed($record_key, $unit_filter = 'all') {
    $schemas = ppb_lamdik_get_record_schemas();
    if (!isset($schemas[$record_key])) return false;
    $rows = get_option($schemas[$record_key]['option'], array());
    if (!is_array($rows) || empty($rows)) return false;
    foreach ($rows as $r) {
        if (!is_array($r) || empty($r['is_seed_draft'])) continue;
        $ru = strtolower((string) ($r['unit'] ?? 'all'));
        if ($unit_filter === 'all' || $ru === 'all' || $ru === strtolower($unit_filter)) {
            return true;
        }
    }
    return false;
}
}

if (!function_exists('ppb_lamdik_get_snapshots_raw')) {
function ppb_lamdik_get_snapshots_raw() {
    $saved = get_option(PPB_LAMDIK_OPT_SNAPSHOTS, array());
    return is_array($saved) ? $saved : array();
}
}

if (!function_exists('ppb_lamdik_save_snapshot_override')) {
function ppb_lamdik_save_snapshot_override($module, $unit_slug, $metrics, $meta = array(), $reason = '', $source = 'wp_admin') {
    $modules = ppb_lamdik_get_module_registry();
    if (!isset($modules[$module])) return false;
    $unit_slug = ppb_lamdik_normalize_unit($unit_slug, false);

    $all_snap = ppb_lamdik_get_snapshots_raw();
    if (!isset($all_snap[$module])) $all_snap[$module] = array();

    $clean_metrics = array();
    foreach ($modules[$module]['metrics'] as $mk => $mm) {
        if (isset($metrics[$mk]) && $metrics[$mk] !== '') {
            $is_int = ($mm['type'] === 'int');
            $clean_metrics[$mk] = ppb_lamdik_parse_number($metrics[$mk], $is_int);
        }
    }

    $live = ppb_lamdik_collect_live_data($module, $unit_slug);
    $diffs = 0;
    foreach ($clean_metrics as $mk => $sv) {
        $lv = (float) ($live['metrics'][$mk] ?? 0);
        if (abs((float) $sv - $lv) > 0.001) $diffs++;
    }

    $all_snap[$module][$unit_slug] = $clean_metrics;
    update_option(PPB_LAMDIK_OPT_SNAPSHOTS, $all_snap, false);

    if (!empty($meta)) {
        $cfg = ppb_lamdik_get_analytics_config();
        $cur = $cfg['snapshot_meta'][$module][$unit_slug] ?? array();
        $presets = ppb_lamdik_get_status_presets();
        $preset = sanitize_key((string) ($meta['status_preset'] ?? ($cur['status_preset'] ?? 'snapshot_curated')));
        if (!isset($presets[$preset])) $preset = 'snapshot_curated';

        $login = 'system';
        if (function_exists('wp_get_current_user')) {
            $u = wp_get_current_user();
            if ($u && !empty($u->user_login)) $login = $u->user_login;
        }
        $cfg['snapshot_meta'][$module][$unit_slug] = array(
            'status_preset' => $preset,
            'custom_label'  => sanitize_text_field((string) ($meta['custom_label'] ?? ($cur['custom_label'] ?? ''))),
            'note_public'   => sanitize_textarea_field((string) ($meta['note_public'] ?? ($cur['note_public'] ?? ''))),
            'note_internal' => sanitize_textarea_field((string) ($meta['note_internal'] ?? ($cur['note_internal'] ?? ''))),
            'updated_at'    => function_exists('current_time') ? current_time('mysql') : gmdate('Y-m-d H:i:s'),
            'updated_by'    => sanitize_text_field($login),
        );
        if (isset($meta['mode']) && in_array($meta['mode'], array('live', 'snapshot'), true)) {
            $cfg['mode_matrix'][$module][$unit_slug] = $meta['mode'];
        }
        ppb_lamdik_save_analytics_config($cfg);
    }

    ppb_lamdik_log_audit(
        'snapshot_save',
        $module,
        $unit_slug,
        'Memperbarui snapshot ' . $modules[$module]['short'] . ' (' . strtoupper($unit_slug) . ') — ' . $diffs . ' indikator berbeda dari aktual',
        $reason,
        $source,
        $diffs
    );
    return true;
}
}

/* ========================================================================== */
/* 6. SEED DATA AWAL (OTOMATIS BERTANDA DRAFT / PERLU VERIFIKASI)             */
/* ========================================================================== */

if (!function_exists('ppb_lamdik_ensure_seed_data')) {
function ppb_lamdik_ensure_seed_data($force = false) {
    if (!$force && get_option(PPB_LAMDIK_OPT_SEEDED, '') === '1') {
        return false;
    }

    $schemas = ppb_lamdik_get_record_schemas();
    $seeds = ppb_lamdik_get_default_seed_rows();

    foreach ($seeds as $rkey => $rows) {
        if (!isset($schemas[$rkey])) continue;
        $existing = get_option($schemas[$rkey]['option'], null);
        if ($force || !is_array($existing) || empty($existing)) {
            $clean = array();
            foreach ($rows as $i => $row) {
                $row['is_seed_draft'] = true;
                $c = ppb_lamdik_sanitize_record_row($rkey, $row, $i);
                if ($c !== null) $clean[] = $c;
            }
            update_option($schemas[$rkey]['option'], $clean, false);
        }
    }

    if (!get_option(PPB_LAMDIK_OPT_CONFIG, false)) {
        update_option(PPB_LAMDIK_OPT_CONFIG, ppb_lamdik_get_default_analytics_config(), false);
    }
    update_option(PPB_LAMDIK_OPT_SEEDED, '1', false);
    return true;
}
}

if (!function_exists('ppb_lamdik_get_default_seed_rows')) {
function ppb_lamdik_get_default_seed_rows() {
    return array(
        'bkd' => array(
            array('id' => 'bkd_s1_1', 'unit' => 's1', 'periode' => 'TS', 'nama_dosen' => 'Prof. Dr. Contoh Guru Besar, M.Pd.', 'nip' => '197001012000031001', 'nidn' => '0001017001', 'jabatan_fungsional' => 'Guru Besar', 'pendidikan_terakhir' => 'S3', 'status_dtps' => 'ya', 'sks_pengajaran' => 6.0, 'sks_pembimbingan' => 2.5, 'sks_penelitian' => 3.5, 'sks_pkm' => 1.5, 'sks_penunjang' => 1.5, 'total_sks' => 15.0, 'jumlah_mhs_bimbingan' => 10, 'simpulan_bkd' => 'M', 'catatan' => 'Contoh data awal — harap sesuaikan'),
            array('id' => 'bkd_s1_2', 'unit' => 's1', 'periode' => 'TS', 'nama_dosen' => 'Dr. Contoh Lektor Kepala, S.Pd., M.Pd.', 'nip' => '197805122005012002', 'nidn' => '0012057802', 'jabatan_fungsional' => 'Lektor Kepala', 'pendidikan_terakhir' => 'S3', 'status_dtps' => 'ya', 'sks_pengajaran' => 7.5, 'sks_pembimbingan' => 2.0, 'sks_penelitian' => 2.5, 'sks_pkm' => 1.5, 'sks_penunjang' => 1.0, 'total_sks' => 14.5, 'jumlah_mhs_bimbingan' => 12, 'simpulan_bkd' => 'M', 'catatan' => 'Contoh data awal — harap sesuaikan'),
            array('id' => 'bkd_s1_3', 'unit' => 's1', 'periode' => 'TS', 'nama_dosen' => 'Contoh Lektor BK, S.Pd., M.Pd.', 'nip' => '198604102014041003', 'nidn' => '0010048603', 'jabatan_fungsional' => 'Lektor', 'pendidikan_terakhir' => 'S2', 'status_dtps' => 'ya', 'sks_pengajaran' => 8.0, 'sks_pembimbingan' => 1.5, 'sks_penelitian' => 2.0, 'sks_pkm' => 1.5, 'sks_penunjang' => 1.0, 'total_sks' => 14.0, 'jumlah_mhs_bimbingan' => 11, 'simpulan_bkd' => 'M', 'catatan' => 'Contoh data awal — harap sesuaikan'),
            array('id' => 'bkd_s1_4', 'unit' => 's1', 'periode' => 'TS', 'nama_dosen' => 'Contoh Asisten Ahli, S.Pd., M.Pd.', 'nip' => '199108202019032004', 'nidn' => '0020089104', 'jabatan_fungsional' => 'Asisten Ahli', 'pendidikan_terakhir' => 'S2', 'status_dtps' => 'ya', 'sks_pengajaran' => 8.5, 'sks_pembimbingan' => 1.0, 'sks_penelitian' => 2.0, 'sks_pkm' => 1.0, 'sks_penunjang' => 0.75, 'total_sks' => 13.25, 'jumlah_mhs_bimbingan' => 8, 'simpulan_bkd' => 'M', 'catatan' => 'Contoh data awal — harap sesuaikan'),
            array('id' => 'bkd_s2_1', 'unit' => 's2', 'periode' => 'TS', 'nama_dosen' => 'Prof. Dr. Contoh Pengampu S2, M.Pd.', 'nip' => '196809111994031005', 'nidn' => '0011096805', 'jabatan_fungsional' => 'Guru Besar', 'pendidikan_terakhir' => 'S3', 'status_dtps' => 'ya', 'sks_pengajaran' => 5.0, 'sks_pembimbingan' => 3.0, 'sks_penelitian' => 4.0, 'sks_pkm' => 1.5, 'sks_penunjang' => 1.25, 'total_sks' => 14.75, 'jumlah_mhs_bimbingan' => 6, 'simpulan_bkd' => 'M', 'catatan' => 'Contoh data awal — harap sesuaikan'),
            array('id' => 'bkd_s2_2', 'unit' => 's2', 'periode' => 'TS', 'nama_dosen' => 'Dr. Contoh Dosen S2, M.Pd.', 'nip' => '197903152006042006', 'nidn' => '0015037906', 'jabatan_fungsional' => 'Lektor Kepala', 'pendidikan_terakhir' => 'S3', 'status_dtps' => 'ya', 'sks_pengajaran' => 6.0, 'sks_pembimbingan' => 2.5, 'sks_penelitian' => 3.0, 'sks_pkm' => 1.5, 'sks_penunjang' => 1.0, 'total_sks' => 14.0, 'jumlah_mhs_bimbingan' => 5, 'simpulan_bkd' => 'M', 'catatan' => 'Contoh data awal — harap sesuaikan'),
            array('id' => 'bkd_s3_1', 'unit' => 's3', 'periode' => 'TS', 'nama_dosen' => 'Prof. Dr. Contoh Promotor S3, M.Si.', 'nip' => '196511021991031007', 'nidn' => '0002116507', 'jabatan_fungsional' => 'Guru Besar', 'pendidikan_terakhir' => 'S3', 'status_dtps' => 'ya', 'sks_pengajaran' => 4.5, 'sks_pembimbingan' => 3.5, 'sks_penelitian' => 4.5, 'sks_pkm' => 1.5, 'sks_penunjang' => 1.5, 'total_sks' => 15.5, 'jumlah_mhs_bimbingan' => 4, 'simpulan_bkd' => 'M', 'catatan' => 'Contoh data awal — harap sesuaikan'),
            array('id' => 'bkd_s1_ts1', 'unit' => 's1', 'periode' => 'TS-1', 'nama_dosen' => 'Dr. Contoh Lektor Kepala, S.Pd., M.Pd.', 'nip' => '197805122005012002', 'nidn' => '0012057802', 'jabatan_fungsional' => 'Lektor Kepala', 'pendidikan_terakhir' => 'S3', 'status_dtps' => 'ya', 'sks_pengajaran' => 7.0, 'sks_pembimbingan' => 2.0, 'sks_penelitian' => 2.25, 'sks_pkm' => 1.25, 'sks_penunjang' => 1.0, 'total_sks' => 13.5, 'jumlah_mhs_bimbingan' => 11, 'simpulan_bkd' => 'M', 'catatan' => 'Contoh data awal — harap sesuaikan'),
        ),
        'tracer' => array(
            array(
                'id' => 'ts_s1_ts2', 'unit' => 's1', 'periode' => 'TS-2', 'tahun_lulus' => 2022, 'jumlah_lulusan' => 98, 'jumlah_responden' => 72,
                'response_rate_pct' => 73.47, 'tunggu_lt_3bln_pct' => 56.9, 'tunggu_3_6bln_pct' => 30.6, 'tunggu_gt_6bln_pct' => 12.5, 'rata_waktu_tunggu_bln' => 3.1,
                'keselarasan_tinggi_pct' => 74.2, 'keselarasan_sedang_pct' => 19.8, 'keselarasan_rendah_pct' => 6.0, 'gaji_rata_juta' => 4.2, 'wirausaha_pct' => 5.5, 'studi_lanjut_pct' => 7.0,
                'kepuasan_pengguna_sangat_baik_pct' => 79.5, 'kepuasan_etika_pct' => 86, 'kepuasan_keahlian_pct' => 82, 'kepuasan_it_pct' => 78, 'kepuasan_komunikasi_pct' => 84, 'kepuasan_bahasa_asing_pct' => 68,
                'sebaran_profesi_json' => wp_json_encode(array(array('label' => 'Guru BK / Konselor Sekolah', 'pct' => 52), array('label' => 'HRD & Industri', 'pct' => 19), array('label' => 'Konselor Mandiri / Klinik', 'pct' => 14), array('label' => 'Studi Lanjut S2', 'pct' => 8), array('label' => 'Wirausaha & Lainnya', 'pct' => 7))),
                'laporan_url' => '', 'catatan' => 'Contoh data TS-2 S1 — harap verifikasi dengan laporan resmi Tracer Study.',
            ),
            array(
                'id' => 'ts_s1_ts1', 'unit' => 's1', 'periode' => 'TS-1', 'tahun_lulus' => 2023, 'jumlah_lulusan' => 104, 'jumlah_responden' => 82,
                'response_rate_pct' => 78.85, 'tunggu_lt_3bln_pct' => 61.0, 'tunggu_3_6bln_pct' => 28.0, 'tunggu_gt_6bln_pct' => 11.0, 'rata_waktu_tunggu_bln' => 2.7,
                'keselarasan_tinggi_pct' => 76.5, 'keselarasan_sedang_pct' => 18.5, 'keselarasan_rendah_pct' => 5.0, 'gaji_rata_juta' => 4.6, 'wirausaha_pct' => 6.1, 'studi_lanjut_pct' => 8.2,
                'kepuasan_pengguna_sangat_baik_pct' => 82.0, 'kepuasan_etika_pct' => 88, 'kepuasan_keahlian_pct' => 85, 'kepuasan_it_pct' => 81, 'kepuasan_komunikasi_pct' => 86, 'kepuasan_bahasa_asing_pct' => 72,
                'sebaran_profesi_json' => wp_json_encode(array(array('label' => 'Guru BK / Konselor Sekolah', 'pct' => 54), array('label' => 'HRD & Industri', 'pct' => 18), array('label' => 'Konselor Mandiri / Klinik', 'pct' => 14), array('label' => 'Studi Lanjut S2', 'pct' => 8), array('label' => 'Wirausaha & Lainnya', 'pct' => 6))),
                'laporan_url' => '', 'catatan' => 'Contoh data TS-1 S1 — harap verifikasi.',
            ),
            array(
                'id' => 'ts_s1_ts', 'unit' => 's1', 'periode' => 'TS', 'tahun_lulus' => 2024, 'jumlah_lulusan' => 112, 'jumlah_responden' => 92,
                'response_rate_pct' => 82.14, 'tunggu_lt_3bln_pct' => 65.2, 'tunggu_3_6bln_pct' => 25.8, 'tunggu_gt_6bln_pct' => 9.0, 'rata_waktu_tunggu_bln' => 2.4,
                'keselarasan_tinggi_pct' => 80.4, 'keselarasan_sedang_pct' => 15.6, 'keselarasan_rendah_pct' => 4.0, 'gaji_rata_juta' => 5.0, 'wirausaha_pct' => 6.8, 'studi_lanjut_pct' => 8.7,
                'kepuasan_pengguna_sangat_baik_pct' => 85.2, 'kepuasan_etika_pct' => 90, 'kepuasan_keahlian_pct' => 87, 'kepuasan_it_pct' => 84, 'kepuasan_komunikasi_pct' => 88, 'kepuasan_bahasa_asing_pct' => 75,
                'sebaran_profesi_json' => wp_json_encode(array(array('label' => 'Guru BK / Konselor Sekolah', 'pct' => 54.1), array('label' => 'HRD & Industri', 'pct' => 18.0), array('label' => 'Konselor Mandiri / Klinik', 'pct' => 14.8), array('label' => 'Studi Lanjut S2', 'pct' => 8.2), array('label' => 'Wirausaha & Lainnya', 'pct' => 4.9))),
                'laporan_url' => '', 'catatan' => 'Contoh data TS S1 — harap verifikasi.',
            ),
            array(
                'id' => 'ts_s2_ts', 'unit' => 's2', 'periode' => 'TS', 'tahun_lulus' => 2024, 'jumlah_lulusan' => 28, 'jumlah_responden' => 24,
                'response_rate_pct' => 85.71, 'tunggu_lt_3bln_pct' => 75.0, 'tunggu_3_6bln_pct' => 20.8, 'tunggu_gt_6bln_pct' => 4.2, 'rata_waktu_tunggu_bln' => 1.8,
                'keselarasan_tinggi_pct' => 88.0, 'keselarasan_sedang_pct' => 10.0, 'keselarasan_rendah_pct' => 2.0, 'gaji_rata_juta' => 7.2, 'wirausaha_pct' => 8.0, 'studi_lanjut_pct' => 9.0,
                'kepuasan_pengguna_sangat_baik_pct' => 89.0, 'kepuasan_etika_pct' => 92, 'kepuasan_keahlian_pct' => 90, 'kepuasan_it_pct' => 86, 'kepuasan_komunikasi_pct' => 91, 'kepuasan_bahasa_asing_pct' => 79,
                'sebaran_profesi_json' => wp_json_encode(array(array('label' => 'Guru BK Senior / Pengawas', 'pct' => 46.5), array('label' => 'Dosen / Peneliti PT', 'pct' => 28.0), array('label' => 'Konselor Profesional', 'pct' => 16.5), array('label' => 'Studi Lanjut S3', 'pct' => 9.0))),
                'laporan_url' => '', 'catatan' => 'Contoh data TS S2 — harap verifikasi.',
            ),
            array(
                'id' => 'ts_s3_ts', 'unit' => 's3', 'periode' => 'TS', 'tahun_lulus' => 2024, 'jumlah_lulusan' => 12, 'jumlah_responden' => 11,
                'response_rate_pct' => 91.67, 'tunggu_lt_3bln_pct' => 90.9, 'tunggu_3_6bln_pct' => 9.1, 'tunggu_gt_6bln_pct' => 0.0, 'rata_waktu_tunggu_bln' => 1.0,
                'keselarasan_tinggi_pct' => 94.0, 'keselarasan_sedang_pct' => 6.0, 'keselarasan_rendah_pct' => 0.0, 'gaji_rata_juta' => 11.5, 'wirausaha_pct' => 5.0, 'studi_lanjut_pct' => 0.0,
                'kepuasan_pengguna_sangat_baik_pct' => 93.0, 'kepuasan_etika_pct' => 95, 'kepuasan_keahlian_pct' => 94, 'kepuasan_it_pct' => 88, 'kepuasan_komunikasi_pct' => 93, 'kepuasan_bahasa_asing_pct' => 84,
                'sebaran_profesi_json' => wp_json_encode(array(array('label' => 'Dosen Tetap PTN/PTS', 'pct' => 68.0), array('label' => 'Peneliti / Pengembang Asesmen', 'pct' => 18.5), array('label' => 'Pimpinan / Konsultan Kebijakan', 'pct' => 13.5))),
                'laporan_url' => '', 'catatan' => 'Contoh data TS S3 — harap verifikasi.',
            ),
        ),
        'keuangan' => array(
            array('id' => 'keu_1', 'unit' => 'all', 'periode' => 'TS-2', 'kategori' => 'operasional_pendidikan', 'sumber_dana' => 'pnbp', 'pagu_rp' => 1850000000, 'realisasi_rp' => 1765000000, 'keterangan' => 'Contoh operasional pendidikan TS-2', 'dokumen_url' => ''),
            array('id' => 'keu_2', 'unit' => 'all', 'periode' => 'TS-2', 'kategori' => 'penelitian', 'sumber_dana' => 'pnbp', 'pagu_rp' => 280000000, 'realisasi_rp' => 265000000, 'keterangan' => 'Contoh hibah penelitian PNBP TS-2', 'dokumen_url' => ''),
            array('id' => 'keu_3', 'unit' => 'all', 'periode' => 'TS-2', 'kategori' => 'pkm', 'sumber_dana' => 'pnbp', 'pagu_rp' => 145000000, 'realisasi_rp' => 140000000, 'keterangan' => 'Contoh hibah PkM PNBP TS-2', 'dokumen_url' => ''),
            array('id' => 'keu_4', 'unit' => 'all', 'periode' => 'TS-1', 'kategori' => 'operasional_pendidikan', 'sumber_dana' => 'pnbp', 'pagu_rp' => 2050000000, 'realisasi_rp' => 1980000000, 'keterangan' => 'Contoh operasional pendidikan TS-1', 'dokumen_url' => ''),
            array('id' => 'keu_5', 'unit' => 'all', 'periode' => 'TS-1', 'kategori' => 'penelitian', 'sumber_dana' => 'drtpm', 'pagu_rp' => 360000000, 'realisasi_rp' => 348000000, 'keterangan' => 'Contoh hibah DRTPM & PNBP TS-1', 'dokumen_url' => ''),
            array('id' => 'keu_6', 'unit' => 'all', 'periode' => 'TS-1', 'kategori' => 'pkm', 'sumber_dana' => 'pnbp', 'pagu_rp' => 175000000, 'realisasi_rp' => 169000000, 'keterangan' => 'Contoh pengabdian masyarakat TS-1', 'dokumen_url' => ''),
            array('id' => 'keu_7', 'unit' => 'all', 'periode' => 'TS', 'kategori' => 'operasional_pendidikan', 'sumber_dana' => 'pnbp', 'pagu_rp' => 2250000000, 'realisasi_rp' => 2140000000, 'keterangan' => 'Contoh operasional pendidikan TS', 'dokumen_url' => ''),
            array('id' => 'keu_8', 'unit' => 'all', 'periode' => 'TS', 'kategori' => 'penelitian', 'sumber_dana' => 'drtpm', 'pagu_rp' => 420000000, 'realisasi_rp' => 395000000, 'keterangan' => 'Contoh hibah penelitian TS', 'dokumen_url' => ''),
            array('id' => 'keu_9', 'unit' => 'all', 'periode' => 'TS', 'kategori' => 'pkm', 'sumber_dana' => 'kerjasama', 'pagu_rp' => 210000000, 'realisasi_rp' => 198000000, 'keterangan' => 'Contoh dana PkM & kerjasama TS', 'dokumen_url' => ''),
            array('id' => 'keu_10', 'unit' => 'all', 'periode' => 'TS', 'kategori' => 'investasi_sdm', 'sumber_dana' => 'apbn', 'pagu_rp' => 320000000, 'realisasi_rp' => 305000000, 'keterangan' => 'Contoh pengembangan SDM & sertifikasi', 'dokumen_url' => ''),
            array('id' => 'keu_11', 'unit' => 'all', 'periode' => 'TS', 'kategori' => 'investasi_sarpras', 'sumber_dana' => 'pnbp', 'pagu_rp' => 480000000, 'realisasi_rp' => 455000000, 'keterangan' => 'Contoh modernisasi Lab Mikrokonseling', 'dokumen_url' => ''),
            array('id' => 'keu_12', 'unit' => 'all', 'periode' => 'TS', 'kategori' => 'kemahasiswaan', 'sumber_dana' => 'pnbp', 'pagu_rp' => 165000000, 'realisasi_rp' => 158000000, 'keterangan' => 'Contoh pembinaan prestasi & MBKM', 'dokumen_url' => ''),
        ),
        'rekognisi' => array(
            array('id' => 'rek_1', 'unit' => 'all', 'periode' => 'TS', 'tipe' => 'kerjasama_moa', 'tingkat' => 'internasional', 'nama_subjek' => 'Jurusan PPB', 'judul_kegiatan' => 'Joint Research & Mobility Program BK', 'mitra_lembaga' => 'UPSI Malaysia (Contoh)', 'tahun' => 2025, 'status' => 'aktif', 'tanggal_berakhir' => '2028-12-31', 'dokumen_url' => ''),
            array('id' => 'rek_2', 'unit' => 'all', 'periode' => 'TS', 'tipe' => 'kerjasama_moa', 'tingkat' => 'nasional', 'nama_subjek' => 'Prodi S1 & S2 BK', 'judul_kegiatan' => 'Pengembangan Standar Profesi & PLP', 'mitra_lembaga' => 'ABKIN & MGBK Sulsel (Contoh)', 'tahun' => 2025, 'status' => 'aktif', 'tanggal_berakhir' => '2027-12-31', 'dokumen_url' => ''),
            array('id' => 'rek_3', 'unit' => 's1', 'periode' => 'TS', 'tipe' => 'praktisi_mengajar', 'tingkat' => 'nasional', 'nama_subjek' => 'Praktisi HRD & Konselor', 'judul_kegiatan' => 'Kuliah Praktisi Asesmen Karier Digital', 'mitra_lembaga' => 'Lembaga Psikologi Mitra (Contoh)', 'tahun' => 2025, 'status' => 'selesai', 'tanggal_berakhir' => '2025-12-20', 'dokumen_url' => ''),
            array('id' => 'rek_4', 'unit' => 's2', 'periode' => 'TS', 'tipe' => 'visiting_professor', 'tingkat' => 'internasional', 'nama_subjek' => 'Visiting Scholar BK', 'judul_kegiatan' => 'Guest Lecture Cross-Cultural Supervision', 'mitra_lembaga' => 'Universitas Mitra ASEAN (Contoh)', 'tahun' => 2025, 'status' => 'selesai', 'tanggal_berakhir' => '2025-11-15', 'dokumen_url' => ''),
            array('id' => 'rek_5', 'unit' => 's1', 'periode' => 'TS-1', 'tipe' => 'rekognisi_dosen', 'tingkat' => 'nasional', 'nama_subjek' => 'DTPS BK FIP UNM', 'judul_kegiatan' => 'Reviewer Jurnal SINTA 2 & Narasumber Nasional', 'mitra_lembaga' => 'Kemdiktisaintek / Asosiasi (Contoh)', 'tahun' => 2024, 'status' => 'aktif', 'tanggal_berakhir' => '2027-06-30', 'dokumen_url' => ''),
            array('id' => 'rek_6', 'unit' => 's1', 'periode' => 'TS', 'tipe' => 'rekognisi_mhs', 'tingkat' => 'nasional', 'nama_subjek' => 'Tim Mahasiswa BK', 'judul_kegiatan' => 'Finalis Inovasi Media Konseling Nasional', 'mitra_lembaga' => 'Forum Mahasiswa BK Indonesia (Contoh)', 'tahun' => 2025, 'status' => 'selesai', 'tanggal_berakhir' => '2025-10-10', 'dokumen_url' => ''),
            array('id' => 'rek_7', 'unit' => 's3', 'periode' => 'TS', 'tipe' => 'rekognisi_dosen', 'tingkat' => 'internasional', 'nama_subjek' => 'Promotor S3 BK', 'judul_kegiatan' => 'Keynote Speaker International Counseling Conf.', 'mitra_lembaga' => 'Konsorsium PT Internasional (Contoh)', 'tahun' => 2025, 'status' => 'selesai', 'tanggal_berakhir' => '2025-09-20', 'dokumen_url' => ''),
        ),
        'ami' => array(
            array('id' => 'ami_k1', 'unit' => 'all', 'periode' => 'TS', 'kode_kriteria' => 'K1', 'tahap_ppepp' => 'P3', 'aspek_standar' => 'Visi Keilmuan & Peta Kepakaran', 'skor_ami' => 3.75, 'target_skor' => 3.75, 'status_temuan' => 'sesuai', 'deskripsi_temuan' => 'Selaras dengan Renstra FIP UNM (Contoh).', 'rencana_tindak_lanjut' => 'Pertahankan evaluasi berkala tahunan.', 'pic' => 'Kajur & GPM', 'batas_waktu' => '2026-06-30', 'progres_rtl_pct' => 100, 'eviden_url' => ''),
            array('id' => 'ami_k2', 'unit' => 'all', 'periode' => 'TS', 'kode_kriteria' => 'K2', 'tahap_ppepp' => 'P3', 'aspek_standar' => 'Tata Kelola UPPS & MoA Aktif', 'skor_ami' => 3.60, 'target_skor' => 3.75, 'status_temuan' => 'ob', 'deskripsi_temuan' => 'Monitoring implementasi IA perlu diperkuat (Contoh).', 'rencana_tindak_lanjut' => 'Digitalisasi laporan realisasi IA per semester.', 'pic' => 'Sekjur & Koord. Kerjasama', 'batas_waktu' => '2026-05-30', 'progres_rtl_pct' => 80, 'eviden_url' => ''),
            array('id' => 'ami_k3', 'unit' => 'all', 'periode' => 'TS', 'kode_kriteria' => 'K3', 'tahap_ppepp' => 'E', 'aspek_standar' => 'Mahasiswa, Tracer & Inovasi', 'skor_ami' => 3.65, 'target_skor' => 3.75, 'status_temuan' => 'ob', 'deskripsi_temuan' => 'Integrasi tracer study S2/S3 perlu dipercepat (Contoh).', 'rencana_tindak_lanjut' => 'Sinkronisasi Google Sheet Tracer tiap yudisium.', 'pic' => 'Kaprodi & Tim Alumni', 'batas_waktu' => '2026-04-30', 'progres_rtl_pct' => 85, 'eviden_url' => ''),
            array('id' => 'ami_k4', 'unit' => 'all', 'periode' => 'TS', 'kode_kriteria' => 'K4', 'tahap_ppepp' => 'P3', 'aspek_standar' => 'Mutu DTPS, BKD & Publikasi', 'skor_ami' => 3.70, 'target_skor' => 3.75, 'status_temuan' => 'selesai_rtl', 'deskripsi_temuan' => 'Pembaruan rekap BKD semester berjalan (Contoh).', 'rencana_tindak_lanjut' => 'Klinik publikasi Scopus & rekap EWMP terpusat.', 'pic' => 'Tim SDM & GPM', 'batas_waktu' => '2026-03-31', 'progres_rtl_pct' => 100, 'eviden_url' => ''),
            array('id' => 'ami_k5', 'unit' => 'all', 'periode' => 'TS', 'kode_kriteria' => 'K5', 'tahap_ppepp' => 'E', 'aspek_standar' => 'Keuangan, Lab BK & K3L', 'skor_ami' => 3.50, 'target_skor' => 3.75, 'status_temuan' => 'kts_minor', 'deskripsi_temuan' => 'Log kalibrasi instrumen tes psikologi perlu diperbarui (Contoh).', 'rencana_tindak_lanjut' => 'Jadwal inspeksi & kalibrasi berkala Lab BK.', 'pic' => 'Kepala Lab BK', 'batas_waktu' => '2026-05-15', 'progres_rtl_pct' => 70, 'eviden_url' => ''),
            array('id' => 'ami_k6', 'unit' => 'all', 'periode' => 'TS', 'kode_kriteria' => 'K6', 'tahap_ppepp' => 'P4', 'aspek_standar' => 'Kurikulum OBE, RPS & Mikrokonseling', 'skor_ami' => 3.80, 'target_skor' => 3.75, 'status_temuan' => 'sesuai', 'deskripsi_temuan' => 'Kurikulum OBE 2025 telah diterapkan (Contoh).', 'rencana_tindak_lanjut' => 'Review RPS berbasis SDGs & asesmen CPL.', 'pic' => 'Kaprodi S1/S2/S3', 'batas_waktu' => '2026-08-30', 'progres_rtl_pct' => 95, 'eviden_url' => ''),
            array('id' => 'ami_k7', 'unit' => 'all', 'periode' => 'TS', 'kode_kriteria' => 'K7', 'tahap_ppepp' => 'P3', 'aspek_standar' => 'Penelitian Sesuai Roadmap', 'skor_ami' => 3.60, 'target_skor' => 3.75, 'status_temuan' => 'ob', 'deskripsi_temuan' => 'Pelibatan mahasiswa S1 dalam payung riset ditingkatkan (Contoh).', 'rencana_tindak_lanjut' => 'Skema skripsi kolaborasi hibah PNBP.', 'pic' => 'Ketua Kelompok Riset', 'batas_waktu' => '2026-07-15', 'progres_rtl_pct' => 85, 'eviden_url' => ''),
            array('id' => 'ami_k8', 'unit' => 'all', 'periode' => 'TS', 'kode_kriteria' => 'K8', 'tahap_ppepp' => 'P3', 'aspek_standar' => 'Pengabdian kepada Masyarakat', 'skor_ami' => 3.55, 'target_skor' => 3.75, 'status_temuan' => 'selesai_rtl', 'deskripsi_temuan' => 'Dokumentasi dampak PkM sekolah mitra (Contoh).', 'rencana_tindak_lanjut' => 'Template survei dampak mitra PkM.', 'pic' => 'Koord. PkM Jurusan', 'batas_waktu' => '2026-04-15', 'progres_rtl_pct' => 90, 'eviden_url' => ''),
            array('id' => 'ami_k9', 'unit' => 'all', 'periode' => 'TS', 'kode_kriteria' => 'K9', 'tahap_ppepp' => 'P4', 'aspek_standar' => 'SPMI Siklus PPEPP & RTM', 'skor_ami' => 3.70, 'target_skor' => 3.75, 'status_temuan' => 'sesuai', 'deskripsi_temuan' => 'Siklus PPEPP dan RTM berjalan rutin (Contoh).', 'rencana_tindak_lanjut' => 'Penguatan dashboard pemantauan tindak lanjut.', 'pic' => 'Ketua GPM', 'batas_waktu' => '2026-09-30', 'progres_rtl_pct' => 95, 'eviden_url' => ''),
        ),
        'capaian_studi' => array(
            array('id' => 'cs_s1_ts2', 'unit' => 's1', 'periode' => 'TS-2', 'angkatan' => '2020', 'jumlah_mhs_masuk' => 118, 'jumlah_mhs_aktif' => 452, 'jumlah_lulus_total' => 106, 'jumlah_lulus_tepat_waktu' => 82, 'ktw_pct' => 69.5, 'rata_masa_studi_thn' => 4.12, 'ipk_min' => 3.18, 'ipk_rata' => 3.64, 'ipk_max' => 3.97, 'rasio_do_pct' => 1.7, 'keberhasilan_studi_pct' => 89.8, 'cpl_sikap_pct' => 86, 'cpl_pengetahuan_pct' => 81, 'cpl_ket_umum_pct' => 83, 'cpl_ket_khusus_pct' => 84, 'catatan' => 'Contoh data TS-2 S1'),
            array('id' => 'cs_s1_ts1', 'unit' => 's1', 'periode' => 'TS-1', 'angkatan' => '2021', 'jumlah_mhs_masuk' => 122, 'jumlah_mhs_aktif' => 460, 'jumlah_lulus_total' => 112, 'jumlah_lulus_tepat_waktu' => 90, 'ktw_pct' => 73.8, 'rata_masa_studi_thn' => 4.02, 'ipk_min' => 3.22, 'ipk_rata' => 3.68, 'ipk_max' => 3.98, 'rasio_do_pct' => 1.6, 'keberhasilan_studi_pct' => 91.8, 'cpl_sikap_pct' => 88, 'cpl_pengetahuan_pct' => 84, 'cpl_ket_umum_pct' => 85, 'cpl_ket_khusus_pct' => 87, 'catatan' => 'Contoh data TS-1 S1'),
            array('id' => 'cs_s1_ts',  'unit' => 's1', 'periode' => 'TS',   'angkatan' => '2022', 'jumlah_mhs_masuk' => 125, 'jumlah_mhs_aktif' => 468, 'jumlah_lulus_total' => 115, 'jumlah_lulus_tepat_waktu' => 96, 'ktw_pct' => 76.8, 'rata_masa_studi_thn' => 3.95, 'ipk_min' => 3.28, 'ipk_rata' => 3.72, 'ipk_max' => 3.99, 'rasio_do_pct' => 1.2, 'keberhasilan_studi_pct' => 92.0, 'cpl_sikap_pct' => 90, 'cpl_pengetahuan_pct' => 86, 'cpl_ket_umum_pct' => 87, 'cpl_ket_khusus_pct' => 89, 'catatan' => 'Contoh data TS S1'),
            array('id' => 'cs_s2_ts',  'unit' => 's2', 'periode' => 'TS',   'angkatan' => '2024', 'jumlah_mhs_masuk' => 32,  'jumlah_mhs_aktif' => 64,  'jumlah_lulus_total' => 28,  'jumlah_lulus_tepat_waktu' => 24, 'ktw_pct' => 75.0, 'rata_masa_studi_thn' => 2.08, 'ipk_min' => 3.45, 'ipk_rata' => 3.81, 'ipk_max' => 4.00, 'rasio_do_pct' => 0.0, 'keberhasilan_studi_pct' => 87.5, 'cpl_sikap_pct' => 92, 'cpl_pengetahuan_pct' => 89, 'cpl_ket_umum_pct' => 88, 'cpl_ket_khusus_pct' => 90, 'catatan' => 'Contoh data TS S2'),
            array('id' => 'cs_s3_ts',  'unit' => 's3', 'periode' => 'TS',   'angkatan' => '2023', 'jumlah_mhs_masuk' => 14,  'jumlah_mhs_aktif' => 38,  'jumlah_lulus_total' => 12,  'jumlah_lulus_tepat_waktu' => 10, 'ktw_pct' => 71.4, 'rata_masa_studi_thn' => 3.15, 'ipk_min' => 3.60, 'ipk_rata' => 3.86, 'ipk_max' => 4.00, 'rasio_do_pct' => 0.0, 'keberhasilan_studi_pct' => 85.7, 'cpl_sikap_pct' => 94, 'cpl_pengetahuan_pct' => 91, 'cpl_ket_umum_pct' => 90, 'cpl_ket_khusus_pct' => 92, 'catatan' => 'Contoh data TS S3'),
        ),
    );
}
}

/* ========================================================================== */
/* 7. LIVE COLLECTOR (READ-ONLY DARI SISTEM EKSISTING)                        */
/* ========================================================================== */

if (!function_exists('ppb_lamdik_get_dosen_json_cached')) {
function ppb_lamdik_get_dosen_json_cached() {
    $list = get_option('bk_dosen_data_cache', array());
    if (is_array($list) && !empty($list)) {
        return $list;
    }
    if (function_exists('get_template_directory')) {
        $f = get_template_directory() . '/dosen-data.json';
        if (file_exists($f)) {
            $parsed = json_decode((string) file_get_contents($f), true);
            if (is_array($parsed)) return $parsed;
        }
    }
    return array();
}
}

if (!function_exists('ppb_lamdik_collect_live_data')) {
function ppb_lamdik_collect_live_data($module, $unit_slug = 'all') {
    ppb_lamdik_ensure_seed_data();
    $cfg       = ppb_lamdik_get_analytics_config();
    $periods   = ppb_lamdik_get_all_periods();
    $bench     = $cfg['benchmarks'];
    $prodi_map = ppb_lamdik_get_prodi_map();
    $unit      = ppb_lamdik_normalize_unit($unit_slug, true);

    $metrics      = array();
    $series       = array();
    $breakdown    = array();
    $records      = array();
    $source_refs  = array();
    $is_draft     = false;

    if ($module === 'bkd') {
        $records  = ppb_lamdik_get_records('bkd', $unit, 'all');
        $is_draft = ppb_lamdik_has_draft_seed('bkd', $unit);
        $ts_rows  = array_values(array_filter($records, function($r) { return ($r['periode'] ?? 'TS') === 'TS'; }));
        if (empty($ts_rows)) $ts_rows = $records;

        $count_rec = count($ts_rows);
        $sum_sks = 0; $sum_bimb = 0; $memenuhi = 0; $s3_gb = 0;
        $dharma = array('pengajaran' => 0, 'pembimbingan' => 0, 'penelitian' => 0, 'pkm' => 0, 'penunjang' => 0);
        foreach ($ts_rows as $r) {
            $t = (float) ($r['total_sks'] ?? 0);
            $sum_sks += $t;
            $sum_bimb += (float) ($r['jumlah_mhs_bimbingan'] ?? 0);
            if ($t >= (float) $bench['bkd_min_sks'] && $t <= (float) $bench['bkd_max_sks']) $memenuhi++;
            if (stripos((string) ($r['pendidikan_terakhir'] ?? ''), 'S3') !== false || stripos((string) ($r['jabatan_fungsional'] ?? ''), 'Guru Besar') !== false) $s3_gb++;
            $dharma['pengajaran']   += (float) ($r['sks_pengajaran'] ?? 0);
            $dharma['pembimbingan'] += (float) ($r['sks_pembimbingan'] ?? 0);
            $dharma['penelitian']   += (float) ($r['sks_penelitian'] ?? 0);
            $dharma['pkm']          += (float) ($r['sks_pkm'] ?? 0);
            $dharma['penunjang']    += (float) ($r['sks_penunjang'] ?? 0);
        }

        // Ambil total dosen & mahasiswa aktif dari sistem jika ada
        $dosen_json = ppb_lamdik_get_dosen_json_cached();
        $km_stats   = function_exists('ppb_get_km_stats_by_unit') ? ppb_get_km_stats_by_unit() : array();
        $total_mhs  = 0;
        if ($unit === 'all') {
            foreach ($prodi_map as $ps => $pm) {
                $total_mhs += (int) ppb_lamdik_parse_number($km_stats[$ps]['total_aktif'] ?? 0, true);
            }
        } else {
            $total_mhs = (int) ppb_lamdik_parse_number($km_stats[$unit]['total_aktif'] ?? 0, true);
        }
        $jml_dtps = $count_rec > 0 ? $count_rec : count($dosen_json);
        $dtps_for_ratio = max(1, ($unit === 'all' && count($dosen_json) > 0) ? count($dosen_json) : $jml_dtps);
        $rasio = $total_mhs > 0 ? round($total_mhs / $dtps_for_ratio, 1) : 22.0;

        $metrics = array(
            'jumlah_dtps'         => $count_rec,
            'rata_sks_ewmp'       => $count_rec > 0 ? round($sum_sks / $count_rec, 2) : 0,
            'persen_memenuhi_bkd' => $count_rec > 0 ? round(($memenuhi / $count_rec) * 100, 1) : 0,
            'rasio_dtps_mhs'      => $rasio,
            'rata_bimbingan'      => $count_rec > 0 ? round($sum_bimb / $count_rec, 1) : 0,
            'persen_doktor_gb'    => $count_rec > 0 ? round(($s3_gb / $count_rec) * 100, 1) : 0,
        );
        $breakdown = array('dharma_totals' => $dharma, 'total_mhs_ref' => $total_mhs, 'total_dosen_dir' => count($dosen_json));
        $source_refs = array('Entri BKD/EWMP (ppb_lamdik_records_bkd)', 'Direktori Dosen', 'Statistik Mahasiswa Aktif');

    } elseif ($module === 'tracer_study') {
        $records  = ppb_lamdik_get_records('tracer', $unit, 'all');
        $is_draft = ppb_lamdik_has_draft_seed('tracer', $unit);
        $km_stats = function_exists('ppb_get_km_stats_by_unit') ? ppb_get_km_stats_by_unit() : array();

        $ts_rows = array_values(array_filter($records, function($r) { return ($r['periode'] ?? 'TS') === 'TS'; }));
        if (empty($ts_rows)) $ts_rows = $records;

        $avg = function($rows, $key) {
            if (empty($rows)) return 0;
            $s = 0; $n = 0;
            foreach ($rows as $r) {
                if (isset($r[$key]) && is_numeric($r[$key])) { $s += (float) $r[$key]; $n++; }
            }
            return $n > 0 ? round($s / $n, 2) : 0;
        };

        $resp  = $avg($ts_rows, 'response_rate_pct');
        $t3    = $avg($ts_rows, 'tunggu_lt_3bln_pct');
        $t36   = $avg($ts_rows, 'tunggu_3_6bln_pct');
        $tgt6  = $avg($ts_rows, 'tunggu_gt_6bln_pct');
        $tavg  = $avg($ts_rows, 'rata_waktu_tunggu_bln');
        $sel   = $avg($ts_rows, 'keselarasan_tinggi_pct');
        $puas  = $avg($ts_rows, 'kepuasan_pengguna_sangat_baik_pct');
        $wira  = $avg($ts_rows, 'wirausaha_pct');
        $lanjut= $avg($ts_rows, 'studi_lanjut_pct');

        // Sinkronisasi dari ppb_km_stats_by_unit bila unit spesifik punya data resmi
        $laporan_url = '';
        $catatan = '';
        if ($unit !== 'all' && isset($km_stats[$unit])) {
            $ks = $km_stats[$unit];
            if (!empty($ks['ts_response_rate'])) $resp = ppb_lamdik_parse_number($ks['ts_response_rate']);
            if (!empty($ks['ts_waktu_tunggu_3bln'])) $t3 = ppb_lamdik_parse_number($ks['ts_waktu_tunggu_3bln']);
            if (!empty($ks['ts_keselarasan_tinggi'])) $sel = ppb_lamdik_parse_number($ks['ts_keselarasan_tinggi']);
            if (!empty($ks['ts_kepuasan_sangat_baik'])) $puas = ppb_lamdik_parse_number($ks['ts_kepuasan_sangat_baik']);
            $laporan_url = (string) ($ks['ts_drive_laporan_link'] ?? '');
            $catatan     = (string) ($ks['ts_catatan_analisis'] ?? '');
        } elseif (!empty($ts_rows[0])) {
            $laporan_url = (string) ($ts_rows[0]['laporan_url'] ?? '');
            $catatan     = (string) ($ts_rows[0]['catatan'] ?? '');
        }

        // Fallback sebaran profesi
        $profesi = array();
        if (!empty($ts_rows[0]['sebaran_profesi_json'])) {
            $decoded = json_decode((string) $ts_rows[0]['sebaran_profesi_json'], true);
            if (is_array($decoded)) $profesi = $decoded;
        }
        if (empty($profesi)) {
            $profesi = array(
                array('label' => 'Guru BK / Konselor Sekolah', 'pct' => 54.1),
                array('label' => 'HRD & Industri', 'pct' => 18.0),
                array('label' => 'Konselor Mandiri / Klinik', 'pct' => 14.8),
                array('label' => 'Studi Lanjut', 'pct' => 8.2),
                array('label' => 'Wirausaha & Lainnya', 'pct' => 4.9),
            );
        }

        $tren_labels = array(); $tren_resp = array(); $tren_t3 = array(); $tren_sel = array(); $tren_puas = array();
        foreach (array('TS-2', 'TS-1', 'TS') as $pk) {
            $pr = array_values(array_filter($records, function($r) use ($pk) { return ($r['periode'] ?? '') === $pk; }));
            $tren_labels[] = $periods[$pk]['full'] ?? $pk;
            $tren_resp[]   = !empty($pr) ? $avg($pr, 'response_rate_pct') : $resp;
            $tren_t3[]     = !empty($pr) ? $avg($pr, 'tunggu_lt_3bln_pct') : $t3;
            $tren_sel[]    = !empty($pr) ? $avg($pr, 'keselarasan_tinggi_pct') : $sel;
            $tren_puas[]   = !empty($pr) ? $avg($pr, 'kepuasan_pengguna_sangat_baik_pct') : $puas;
        }

        $metrics = array(
            'response_rate_pct'             => $resp,
            'tunggu_lt_3bln_pct'            => $t3,
            'tunggu_3_6bln_pct'             => $t36,
            'tunggu_gt_6bln_pct'            => $tgt6,
            'rata_waktu_tunggu_bln'         => $tavg,
            'keselarasan_tinggi_pct'        => $sel,
            'kepuasan_pengguna_sangat_baik' => $puas,
            'wirausaha_pct'                 => $wira,
            'studi_lanjut_pct'              => $lanjut,
        );
        $series = array(
            'labels'       => $tren_labels,
            'response'     => $tren_resp,
            'tunggu_3bln'  => $tren_t3,
            'keselarasan'  => $tren_sel,
            'kepuasan'     => $tren_puas,
        );
        $breakdown = array(
            'profesi'      => $profesi,
            'aspek_kepuasan' => array(
                'Etika'        => $avg($ts_rows, 'kepuasan_etika_pct') ?: 88,
                'Keahlian BK'  => $avg($ts_rows, 'kepuasan_keahlian_pct') ?: 86,
                'Literasi TI'  => $avg($ts_rows, 'kepuasan_it_pct') ?: 82,
                'Komunikasi'   => $avg($ts_rows, 'kepuasan_komunikasi_pct') ?: 87,
                'Bahasa Asing' => $avg($ts_rows, 'kepuasan_bahasa_asing_pct') ?: 74,
            ),
            'laporan_url'  => $laporan_url,
            'catatan'      => $catatan,
        );
        $source_refs = array('Statistik Kemahasiswaan (ppb_km_stats_by_unit)', 'Detail Tracer Study (ppb_lamdik_records_tracer)');

    } elseif ($module === 'luaran') {
        $dosen_list = ppb_lamdik_get_dosen_json_cached();
        $pnbp       = function_exists('ppb_get_mis_pnbp_data') ? ppb_get_mis_pnbp_data() : array('riset' => array(), 'pkm' => array());
        $scopus = 0; $sinta = 0; $lain = 0; $pen = 0; $pkm = 0; $buku = 0; $hki = 0;
        $by_year = array();

        foreach ($dosen_list as $d) {
            if (!empty($d['publikasi']) && is_array($d['publikasi'])) {
                foreach ($d['publikasi'] as $pub) {
                    $ak = strtoupper((string) ($pub['akreditasi'] ?? ($pub['indeks'] ?? '')));
                    $yr = (string) ($pub['tahun'] ?? '');
                    if ($yr === '') $yr = (string) ($cfg['ts_year_end'] ?? 2026);
                    if (!isset($by_year[$yr])) $by_year[$yr] = array('scopus' => 0, 'sinta' => 0, 'lain' => 0);

                    if (strpos($ak, 'SCOPUS') !== false || preg_match('/\bQ[1-4]\b/', $ak) || strpos($ak, 'WOS') !== false) {
                        $scopus++; $by_year[$yr]['scopus']++;
                    } elseif (strpos($ak, 'SINTA') !== false) {
                        $sinta++; $by_year[$yr]['sinta']++;
                    } else {
                        $lain++; $by_year[$yr]['lain']++;
                    }
                    if (stripos((string) ($pub['judul'] ?? ''), 'HKI') !== false || stripos($ak, 'HKI') !== false) $hki++;
                }
            }
            $pen  += (int) ($d['stat']['penelitian'] ?? (is_array($d['penelitian'] ?? null) ? count($d['penelitian']) : 0));
            $pkm  += (int) ($d['stat']['pengabdian'] ?? (is_array($d['pengabdian'] ?? null) ? count($d['pengabdian']) : 0));
            $buku += (int) ($d['stat']['buku'] ?? (is_array($d['buku'] ?? null) ? count($d['buku']) : 0));
        }
        $pen += count($pnbp['riset'] ?? array());
        $pkm += count($pnbp['pkm'] ?? array());

        $prestasi_cnt = 0; $karya_cnt = 0;
        $prestasi_tingkat = array('Internasional' => 0, 'Nasional' => 0, 'Regional / Lokal' => 0);
        if (function_exists('get_posts')) {
            $pr_posts = get_posts(array('post_type' => 'ppb_prestasi', 'post_status' => 'publish', 'posts_per_page' => -1));
            foreach ((array) $pr_posts as $pp) {
                $pj = strtolower((string) get_post_meta($pp->ID, '_ppb_jenjang', true));
                if ($unit !== 'all' && $pj !== '' && $pj !== $unit) continue;
                $prestasi_cnt++;
                $tk = strtolower((string) get_post_meta($pp->ID, '_ppb_tingkat', true));
                if (strpos($tk, 'inter') !== false) $prestasi_tingkat['Internasional']++;
                elseif (strpos($tk, 'nas') !== false) $prestasi_tingkat['Nasional']++;
                else $prestasi_tingkat['Regional / Lokal']++;
            }
            $kr_posts = get_posts(array('post_type' => 'ppb_karya', 'post_status' => 'publish', 'posts_per_page' => -1));
            foreach ((array) $kr_posts as $kp) {
                $kj = strtolower((string) get_post_meta($kp->ID, '_ppb_jenjang', true));
                if ($unit !== 'all' && $kj !== '' && $kj !== $unit) continue;
                $karya_cnt++;
            }
        }

        $dtps_cnt = max(1, count($dosen_list));
        // Ambil 3 tahun terakhir dari $by_year
        krsort($by_year);
        $top_years = array_slice($by_year, 0, 3, true);
        ksort($top_years);
        $s_labels = array(); $s_scopus = array(); $s_sinta = array(); $s_lain = array();
        foreach ($top_years as $yk => $yv) {
            $s_labels[] = (string) $yk;
            $s_scopus[] = $yv['scopus'];
            $s_sinta[]  = $yv['sinta'];
            $s_lain[]   = $yv['lain'];
        }
        if (empty($s_labels)) {
            $s_labels = array($periods['TS-2']['year_label'], $periods['TS-1']['year_label'], $periods['TS']['year_label']);
            $s_scopus = array(0, 0, 0); $s_sinta = array(0, 0, 0); $s_lain = array(0, 0, 0);
        }

        $metrics = array(
            'publikasi_scopus'  => $scopus,
            'publikasi_sinta'   => $sinta,
            'publikasi_lain'    => $lain,
            'scopus_per_dtps'   => round($scopus / $dtps_cnt, 2),
            'sinta_per_dtps'    => round($sinta / $dtps_cnt, 2),
            'jumlah_penelitian' => $pen,
            'jumlah_pkm'        => $pkm,
            'jumlah_buku'       => $buku,
            'jumlah_hki'        => $hki,
            'prestasi_mhs'      => $prestasi_cnt,
            'karya_inovasi_mhs' => $karya_cnt,
        );
        $series = array('labels' => $s_labels, 'scopus' => $s_scopus, 'sinta' => $s_sinta, 'lain' => $s_lain);
        $breakdown = array('prestasi_tingkat' => $prestasi_tingkat, 'total_dosen' => count($dosen_list));
        $source_refs = array('Direktori Dosen & SINTA (dosen-data.json)', 'MIS PNBP (ppb_mis_pnbp_data)', 'CPT Prestasi & Karya Mahasiswa');

    } elseif ($module === 'keuangan') {
        $records  = ppb_lamdik_get_records('keuangan', $unit, 'all');
        $is_draft = ppb_lamdik_has_draft_seed('keuangan', $unit);
        $ts_rows  = array_values(array_filter($records, function($r) { return ($r['periode'] ?? 'TS') === 'TS'; }));
        if (empty($ts_rows)) $ts_rows = $records;

        $pagu = 0; $real = 0; $dana_pen = 0; $dana_pkm = 0; $dana_ops = 0;
        $by_kat = array(); $by_sumber = array();
        foreach ($ts_rows as $r) {
            $pg = (float) ($r['pagu_rp'] ?? 0);
            $rl = (float) ($r['realisasi_rp'] ?? 0);
            $pagu += $pg; $real += $rl;
            $kat = (string) ($r['kategori'] ?? 'operasional_pendidikan');
            $smb = (string) ($r['sumber_dana'] ?? 'pnbp');
            if (!isset($by_kat[$kat])) $by_kat[$kat] = array('pagu' => 0, 'realisasi' => 0);
            $by_kat[$kat]['pagu'] += $pg; $by_kat[$kat]['realisasi'] += $rl;
            $by_sumber[$smb] = ($by_sumber[$smb] ?? 0) + $rl;
            if ($kat === 'penelitian') $dana_pen += $rl;
            if ($kat === 'pkm') $dana_pkm += $rl;
            if ($kat === 'operasional_pendidikan') $dana_ops += $rl;
        }
        $dtps_cnt = max(1, count(ppb_lamdik_get_dosen_json_cached()));
        $km_stats = function_exists('ppb_get_km_stats_by_unit') ? ppb_get_km_stats_by_unit() : array();
        $mhs_tot = 0;
        foreach ($prodi_map as $ps => $pm) {
            if ($unit !== 'all' && $unit !== $ps) continue;
            $mhs_tot += (int) ppb_lamdik_parse_number($km_stats[$ps]['total_aktif'] ?? 0, true);
        }
        $mhs_tot = max(1, $mhs_tot);

        $metrics = array(
            'total_pagu_rp'        => round($pagu),
            'total_realisasi_rp'   => round($real),
            'serapan_pct'          => $pagu > 0 ? round(($real / $pagu) * 100, 1) : 0,
            'dana_penelitian_dtps' => round($dana_pen / $dtps_cnt),
            'dana_pkm_dtps'        => round($dana_pkm / $dtps_cnt),
            'operasional_per_mhs'  => round($dana_ops / $mhs_tot),
        );
        $breakdown = array('by_kategori' => $by_kat, 'by_sumber' => $by_sumber, 'dtps_ref' => $dtps_cnt, 'mhs_ref' => $mhs_tot);
        $source_refs = array('Entri Keuangan Tridharma (ppb_lamdik_records_keuangan)', 'MIS PNBP');

    } elseif ($module === 'rekognisi_mitra') {
        $records  = ppb_lamdik_get_records('rekognisi', $unit, 'all');
        $is_draft = ppb_lamdik_has_draft_seed('rekognisi', $unit);
        $cnt = array('rekognisi_dosen' => 0, 'rekognisi_mhs' => 0, 'praktisi_mengajar' => 0, 'kerjasama_aktif' => 0, 'mitra_internasional' => 0, 'mitra_nasional' => 0);
        $by_tingkat = array('internasional' => 0, 'nasional' => 0, 'lokal' => 0);
        $by_periode = array();
        foreach (array('TS-2', 'TS-1', 'TS') as $pk) $by_periode[$pk] = array('rekognisi' => 0, 'kerjasama' => 0, 'praktisi' => 0);

        foreach ($records as $r) {
            $t = (string) ($r['tipe'] ?? '');
            $tk = (string) ($r['tingkat'] ?? 'nasional');
            $pk = ppb_lamdik_normalize_periode($r['periode'] ?? 'TS');
            if ($t === 'rekognisi_dosen' || $t === 'visiting_professor') { $cnt['rekognisi_dosen']++; $by_periode[$pk]['rekognisi']++; }
            if ($t === 'rekognisi_mhs') { $cnt['rekognisi_mhs']++; $by_periode[$pk]['rekognisi']++; }
            if ($t === 'praktisi_mengajar') { $cnt['praktisi_mengajar']++; $by_periode[$pk]['praktisi']++; }
            if (in_array($t, array('kerjasama_moa', 'kerjasama_ia'), true) && ($r['status'] ?? 'aktif') === 'aktif') {
                $cnt['kerjasama_aktif']++; $by_periode[$pk]['kerjasama']++;
            }
            if ($tk === 'internasional') $cnt['mitra_internasional']++;
            if ($tk === 'nasional') $cnt['mitra_nasional']++;
            $by_tingkat[$tk] = ($by_tingkat[$tk] ?? 0) + 1;
        }
        $metrics = $cnt;
        $series = array(
            'labels'    => array($periods['TS-2']['full'], $periods['TS-1']['full'], $periods['TS']['full']),
            'rekognisi' => array($by_periode['TS-2']['rekognisi'], $by_periode['TS-1']['rekognisi'], $by_periode['TS']['rekognisi']),
            'kerjasama' => array($by_periode['TS-2']['kerjasama'], $by_periode['TS-1']['kerjasama'], $by_periode['TS']['kerjasama']),
            'praktisi'  => array($by_periode['TS-2']['praktisi'],  $by_periode['TS-1']['praktisi'],  $by_periode['TS']['praktisi']),
        );
        $breakdown = array('by_tingkat' => $by_tingkat);
        $source_refs = array('Entri Rekognisi & Mitra (ppb_lamdik_records_rekognisi)');

    } elseif ($module === 'ami_ppepp') {
        $records  = ppb_lamdik_get_records('ami', $unit, 'all');
        $is_draft = ppb_lamdik_has_draft_seed('ami', $unit);
        $skor_sum = 0; $skor_n = 0; $rtl_sum = 0; $kts_open = 0;
        $skor_by_k = array(); $status_cnt = array('sesuai' => 0, 'ob' => 0, 'kts_minor' => 0, 'kts_mayor' => 0, 'selesai_rtl' => 0);

        foreach ($records as $r) {
            $sk = (float) ($r['skor_ami'] ?? 0);
            $kk = strtoupper((string) ($r['kode_kriteria'] ?? 'K1'));
            $st = (string) ($r['status_temuan'] ?? 'sesuai');
            $skor_sum += $sk; $skor_n++;
            $rtl_sum  += (float) ($r['progres_rtl_pct'] ?? 0);
            $skor_by_k[$kk] = $sk;
            if (isset($status_cnt[$st])) $status_cnt[$st]++;
            if (in_array($st, array('kts_minor', 'kts_mayor'), true)) $kts_open++;
        }

        // Integrasi Survei Kepuasan GPM
        $ikm_avg = 0; $ikm_pct = 0; $survei_cnt = 0; $survei_sections = array();
        if (function_exists('ppb_calculate_survei_summary')) {
            $subs = get_option('ppb_survei_submissions', array());
            if (is_array($subs)) {
                $pf = ($unit === 'all') ? '' : $unit;
                $ss = ppb_calculate_survei_summary($subs, '', $pf);
                $ikm_avg = (float) ($ss['avg_total'] ?? 0);
                $ikm_pct = (float) ($ss['ikm_pct'] ?? 0);
                $survei_cnt = (int) ($ss['count'] ?? 0);
                $survei_sections = $ss['sections'] ?? array();
            }
        }
        $dok_cnt = 0;
        if (function_exists('wp_count_posts')) {
            $wc = wp_count_posts('ppb_dokumen');
            $dok_cnt = (int) ($wc->publish ?? 0);
        }

        $metrics = array(
            'rata_skor_ami'      => $skor_n > 0 ? round($skor_sum / $skor_n, 2) : 0,
            'tindak_lanjut_pct'  => $skor_n > 0 ? round($rtl_sum / $skor_n, 1) : 0,
            'jumlah_temuan'      => $skor_n,
            'jumlah_kts'         => $kts_open,
            'ikm_skor'           => round($ikm_avg, 2),
            'ikm_pct'            => round($ikm_pct, 1),
            'dokumen_mutu_aktif' => $dok_cnt,
        );
        $breakdown = array('skor_by_k' => $skor_by_k, 'status_temuan' => $status_cnt, 'survei_count' => $survei_cnt, 'survei_sections' => $survei_sections);
        $source_refs = array('Entri AMI & PPEPP (ppb_lamdik_records_ami)', 'Survei Kepuasan GPM (ppb_survei_submissions)', 'CPT Dokumen Mutu');

    } elseif ($module === 'capaian_studi') {
        $records  = ppb_lamdik_get_records('capaian_studi', $unit, 'all');
        $is_draft = ppb_lamdik_has_draft_seed('capaian_studi', $unit);
        $ts_rows  = array_values(array_filter($records, function($r) { return ($r['periode'] ?? 'TS') === 'TS'; }));
        if (empty($ts_rows)) $ts_rows = $records;

        $km_stats = function_exists('ppb_get_km_stats_by_unit') ? ppb_get_km_stats_by_unit() : array();
        $total_mhs_km = 0;
        foreach ($prodi_map as $ps => $pm) {
            if ($unit !== 'all' && $unit !== $ps) continue;
            $total_mhs_km += (int) ppb_lamdik_parse_number($km_stats[$ps]['total_aktif'] ?? 0, true);
        }

        $avg = function($rows, $k) {
            if (empty($rows)) return 0;
            $s = 0; $n = 0;
            foreach ($rows as $r) { if (isset($r[$k]) && is_numeric($r[$k])) { $s += (float) $r[$k]; $n++; } }
            return $n > 0 ? round($s / $n, 2) : 0;
        };

        $sum_aktif = 0;
        foreach ($ts_rows as $r) $sum_aktif += (int) ($r['jumlah_mhs_aktif'] ?? 0);
        if ($total_mhs_km > 0) $sum_aktif = $total_mhs_km;

        $ktw = $avg($ts_rows, 'ktw_pct');
        $ipk = $avg($ts_rows, 'ipk_rata');
        if ($unit !== 'all' && isset($km_stats[$unit])) {
            if (!empty($km_stats[$unit]['lulus_tepat_waktu'])) $ktw = ppb_lamdik_parse_number($km_stats[$unit]['lulus_tepat_waktu']);
            if (!empty($km_stats[$unit]['ipk_rata'])) $ipk = ppb_lamdik_parse_number($km_stats[$unit]['ipk_rata']);
        }

        $cpl_sikap = $avg($ts_rows, 'cpl_sikap_pct');
        $cpl_peng  = $avg($ts_rows, 'cpl_pengetahuan_pct');
        $cpl_ku    = $avg($ts_rows, 'cpl_ket_umum_pct');
        $cpl_kk    = $avg($ts_rows, 'cpl_ket_khusus_pct');
        $cpl_rata  = round(($cpl_sikap + $cpl_peng + $cpl_ku + $cpl_kk) / 4, 1);

        $t_labels = array(); $t_ktw = array(); $t_keberhasilan = array(); $t_ipk = array();
        foreach (array('TS-2', 'TS-1', 'TS') as $pk) {
            $pr = array_values(array_filter($records, function($r) use ($pk) { return ($r['periode'] ?? '') === $pk; }));
            $t_labels[]       = $periods[$pk]['full'];
            $t_ktw[]          = !empty($pr) ? $avg($pr, 'ktw_pct') : $ktw;
            $t_keberhasilan[] = !empty($pr) ? $avg($pr, 'keberhasilan_studi_pct') : $avg($ts_rows, 'keberhasilan_studi_pct');
            $t_ipk[]          = !empty($pr) ? $avg($pr, 'ipk_rata') : $ipk;
        }

        $metrics = array(
            'total_mhs_aktif'        => $sum_aktif,
            'ktw_pct'                => $ktw,
            'keberhasilan_studi_pct' => $avg($ts_rows, 'keberhasilan_studi_pct'),
            'rata_masa_studi_thn'    => $avg($ts_rows, 'rata_masa_studi_thn'),
            'ipk_rata'               => $ipk,
            'rasio_do_pct'           => $avg($ts_rows, 'rasio_do_pct'),
            'cpl_rata_pct'           => $cpl_rata,
        );
        $series = array('labels' => $t_labels, 'ktw' => $t_ktw, 'keberhasilan' => $t_keberhasilan, 'ipk' => $t_ipk);
        $breakdown = array(
            'cpl' => array(
                'Sikap'                => $cpl_sikap,
                'Pengetahuan'          => $cpl_peng,
                'Keterampilan Umum'    => $cpl_ku,
                'Keterampilan Khusus'  => $cpl_kk,
            ),
            'ipk_range' => array(
                'min'  => $avg($ts_rows, 'ipk_min'),
                'rata' => $ipk,
                'max'  => $avg($ts_rows, 'ipk_max'),
            ),
        );
        $source_refs = array('Statistik Kemahasiswaan (ppb_km_stats_by_unit)', 'Detail Capaian Studi & CPL (ppb_lamdik_records_capaian_studi)');

    } elseif ($module === 'dashboard') {
        $ami_eff = ppb_lamdik_get_effective_module_data('ami_ppepp', $unit);
        $skor_k  = $ami_eff['breakdown']['skor_by_k'] ?? array();
        $ev_filled = 0; $ev_total = 0;
        if (function_exists('ppb_get_lamdik_settings')) {
            $ls = ppb_get_lamdik_settings();
            foreach ($prodi_map as $ps => $pm) {
                if ($unit !== 'all' && $unit !== $ps) continue;
                $kr_list = $ls['prodi'][$ps]['kriteria'] ?? array();
                foreach ($kr_list as $kr) {
                    $ev_total++;
                    $has_url = !empty($kr['drive_url']);
                    if (!$has_url && !empty($kr['eviden_links']) && is_array($kr['eviden_links'])) {
                        foreach ($kr['eviden_links'] as $ev) { if (!empty($ev['url'])) { $has_url = true; break; } }
                    }
                    if ($has_url) $ev_filled++;
                }
            }
        }
        $metrics = array(
            'skor_k1' => (float) ($skor_k['K1'] ?? 3.60),
            'skor_k2' => (float) ($skor_k['K2'] ?? 3.60),
            'skor_k3' => (float) ($skor_k['K3'] ?? 3.60),
            'skor_k4' => (float) ($skor_k['K4'] ?? 3.60),
            'skor_k5' => (float) ($skor_k['K5'] ?? 3.50),
            'skor_k6' => (float) ($skor_k['K6'] ?? 3.70),
            'skor_k7' => (float) ($skor_k['K7'] ?? 3.60),
            'skor_k8' => (float) ($skor_k['K8'] ?? 3.55),
            'skor_k9' => (float) ($skor_k['K9'] ?? 3.70),
            'eviden_terisi_pct' => $ev_total > 0 ? round(($ev_filled / $ev_total) * 100, 1) : 0,
        );
        $breakdown = array('eviden_filled' => $ev_filled, 'eviden_total' => $ev_total);
        $is_draft = !empty($ami_eff['is_draft_seed']);
        $source_refs = array('Agregasi Lintas 8 Modul LAMDIK IAPSK 3.0', 'Pengaturan Eviden Drive K1–K9');
    }

    return array(
        'module'      => $module,
        'unit'        => $unit,
        'metrics'     => $metrics,
        'series'      => $series,
        'breakdown'   => $breakdown,
        'records'     => $records,
        'source_refs' => $source_refs,
        'is_draft'    => $is_draft,
    );
}
}

/* ========================================================================== */
/* 8. RESOLVER DATA EFEKTIF, DIFF & COPY LIVE -> SNAPSHOT                     */
/* ========================================================================== */

if (!function_exists('ppb_lamdik_get_effective_module_data')) {
function ppb_lamdik_get_effective_module_data($module, $unit_slug = 'all') {
    $cfg       = ppb_lamdik_get_analytics_config();
    $presets   = ppb_lamdik_get_status_presets();
    $periods   = ppb_lamdik_get_all_periods();
    $unit      = ppb_lamdik_normalize_unit($unit_slug, true);
    $live      = ppb_lamdik_collect_live_data($module, $unit);
    $all_snap  = ppb_lamdik_get_snapshots_raw();
    $prodi_map = ppb_lamdik_get_prodi_map();

    $is_snapshot = false;
    $snap_meta   = array('status_preset' => 'live_system', 'custom_label' => '', 'note_public' => '', 'note_internal' => '', 'updated_at' => '', 'updated_by' => '');
    $metrics     = $live['metrics'];

    if ($unit !== 'all') {
        $mode = $cfg['mode_matrix'][$module][$unit] ?? 'live';
        if ($mode === 'snapshot' && isset($all_snap[$module][$unit]) && is_array($all_snap[$module][$unit])) {
            $is_snapshot = true;
            foreach ($all_snap[$module][$unit] as $mk => $mv) {
                $metrics[$mk] = $mv;
            }
            $snap_meta = $cfg['snapshot_meta'][$module][$unit] ?? $snap_meta;
        }
    } else {
        // Mode 'all': gabungkan nilai efektif per prodi (snapshot jika aktif, live jika tidak)
        // sehingga snapshot parsial (mis. hanya S1) tetap tercermin konsisten di agregat Jurusan.
        $snap_units = array();
        foreach ($prodi_map as $ps => $pm) {
            if (($cfg['mode_matrix'][$module][$ps] ?? 'live') === 'snapshot' && !empty($all_snap[$module][$ps])) {
                $snap_units[] = strtoupper($ps);
            }
        }
        if (!empty($snap_units)) {
            $is_snapshot = true;
            $first_u = strtolower($snap_units[0]);
            $snap_meta = $cfg['snapshot_meta'][$module][$first_u] ?? array('status_preset' => 'snapshot_curated');
            if (count($snap_units) < count($prodi_map)) {
                $snap_meta['custom_label'] = ($snap_meta['custom_label'] ?? '') ?: ('Sebagian Snapshot (' . implode(', ', $snap_units) . ')');
            }

            $sum_keys = array(
                'total_mhs_aktif', 'jumlah_dtps',
                'publikasi_scopus', 'publikasi_sinta', 'publikasi_lain',
                'jumlah_penelitian', 'jumlah_pkm', 'jumlah_buku', 'jumlah_hki',
                'prestasi_mhs', 'karya_inovasi_mhs',
                'total_pagu_rp', 'total_realisasi_rp',
                'rekognisi_dosen', 'rekognisi_mhs', 'praktisi_mengajar', 'kerjasama_aktif',
                'mitra_internasional', 'mitra_nasional',
                'jumlah_temuan', 'jumlah_kts', 'dokumen_mutu_aktif',
            );

            // Kumpulkan nilai efektif per prodi
            $per_prodi_eff = array();
            foreach ($prodi_map as $ps => $pm) {
                $p_live = ppb_lamdik_collect_live_data($module, $ps);
                $p_mode = $cfg['mode_matrix'][$module][$ps] ?? 'live';
                $p_metrics = $p_live['metrics'];
                if ($p_mode === 'snapshot' && !empty($all_snap[$module][$ps]) && is_array($all_snap[$module][$ps])) {
                    foreach ($all_snap[$module][$ps] as $mk_p => $mv_p) {
                        $p_metrics[$mk_p] = $mv_p;
                    }
                }
                $per_prodi_eff[$ps] = $p_metrics;
            }

            foreach ($metrics as $mk => $lv) {
                $vals = array();
                foreach ($per_prodi_eff as $ps => $pm_vals) {
                    if (isset($pm_vals[$mk]) && is_numeric($pm_vals[$mk])) {
                        $vals[] = (float) $pm_vals[$mk];
                    }
                }
                if (!empty($vals)) {
                    $is_sum = in_array($mk, $sum_keys, true);
                    $metrics[$mk] = $is_sum ? round(array_sum($vals), 2) : round(array_sum($vals) / count($vals), 2);
                }
            }
        }
    }

    // Tentukan badge transparan
    $is_draft_seed = (!$is_snapshot && !empty($live['is_draft']));
    if ($is_snapshot) {
        $pkey   = $snap_meta['status_preset'] ?? 'snapshot_curated';
        $pinfo  = $presets[$pkey] ?? $presets['snapshot_curated'];
        $badge_label   = !empty($snap_meta['custom_label']) ? $snap_meta['custom_label'] : $pinfo['label'];
        $badge_variant = $pinfo['variant'];
    } elseif ($is_draft_seed) {
        $badge_label   = $presets['draft_seed']['label'];
        $badge_variant = $presets['draft_seed']['variant'];
    } else {
        $badge_label   = $presets['live_system']['label'];
        $badge_variant = $presets['live_system']['variant'];
    }

    return array(
        'module'        => $module,
        'unit'          => $unit,
        'mode'          => $is_snapshot ? 'snapshot' : 'live',
        'is_snapshot'   => $is_snapshot,
        'is_draft_seed' => $is_draft_seed,
        'badge_label'   => $badge_label,
        'badge_variant' => $badge_variant,
        'updated_at'    => (string) ($snap_meta['updated_at'] ?? ''),
        'note_public'   => (string) ($snap_meta['note_public'] ?? ''),
        'metrics'       => $metrics,
        'live_metrics'  => $live['metrics'],
        'series'        => $live['series'],
        'breakdown'     => $live['breakdown'],
        'records'       => $live['records'],
        'source_refs'   => $live['source_refs'],
        'benchmarks'    => $cfg['benchmarks'],
        'period_labels' => $periods,
    );
}
}

if (!function_exists('ppb_lamdik_compute_module_diff')) {
function ppb_lamdik_compute_module_diff($module, $unit_slug) {
    $modules = ppb_lamdik_get_module_registry();
    if (!isset($modules[$module])) return array();
    $unit = ppb_lamdik_normalize_unit($unit_slug, false);

    $live     = ppb_lamdik_collect_live_data($module, $unit);
    $all_snap = ppb_lamdik_get_snapshots_raw();
    $snap     = $all_snap[$module][$unit] ?? array();
    $cfg      = ppb_lamdik_get_analytics_config();
    $bench    = $cfg['benchmarks'];

    $rows = array();
    foreach ($modules[$module]['metrics'] as $mk => $mm) {
        $lv = (float) ($live['metrics'][$mk] ?? 0);
        $has_snap = array_key_exists($mk, $snap);
        $sv = $has_snap ? (float) $snap[$mk] : null;
        $delta = ($sv !== null) ? round($sv - $lv, 4) : 0;
        $pct = null;
        if ($sv !== null && abs($lv) > 0.0001) {
            $pct = round((($sv - $lv) / abs($lv)) * 100, 1);
        } elseif ($sv !== null && abs($sv) > 0.0001) {
            $pct = 100.0;
        }
        $bm_key = $mm['benchmark'] ?? '';
        $bm_val = ($bm_key !== '' && isset($bench[$bm_key])) ? (float) $bench[$bm_key] : null;

        $rows[$mk] = array(
            'key'       => $mk,
            'label'     => $mm['label'],
            'type'      => $mm['type'],
            'unit'      => $mm['unit'],
            'live'      => $lv,
            'snapshot'  => $sv,
            'has_snap'  => $has_snap,
            'delta'     => $delta,
            'delta_pct' => $pct,
            'synced'    => (!$has_snap || abs($delta) < 0.001),
            'benchmark' => $bm_val,
        );
    }
    return $rows;
}
}

if (!function_exists('ppb_lamdik_copy_live_to_snapshot')) {
function ppb_lamdik_copy_live_to_snapshot($module, $unit_slug, $reason = 'Salin awal dari data aktual sistem') {
    $unit = ppb_lamdik_normalize_unit($unit_slug, false);
    $live = ppb_lamdik_collect_live_data($module, $unit);
    return ppb_lamdik_save_snapshot_override(
        $module,
        $unit,
        $live['metrics'],
        array(
            'status_preset' => $live['is_draft'] ? 'draft_seed' : 'snapshot_curated',
            'note_public'   => 'Disalin dari data sistem pada ' . (function_exists('current_time') ? current_time('Y-m-d') : gmdate('Y-m-d')) . '.',
        ),
        $reason,
        'wp_admin'
    );
}
}

/* ========================================================================== */
/* 9. HELPER BADGE / BANNER INDIKATOR DI MODUL ADMIN EKSISTING                */
/* ========================================================================== */

if (!function_exists('ppb_lamdik_render_admin_override_notice')) {
function ppb_lamdik_render_admin_override_notice($module_keys) {
    if (!is_array($module_keys)) $module_keys = array($module_keys);
    $cfg     = ppb_lamdik_get_analytics_config();
    $modules = ppb_lamdik_get_module_registry();
    $prodi   = ppb_lamdik_get_prodi_map();

    $active_overrides = array();
    foreach ($module_keys as $mk) {
        if (!isset($modules[$mk])) continue;
        $units = array();
        foreach ($prodi as $ps => $pm) {
            if (($cfg['mode_matrix'][$mk][$ps] ?? 'live') === 'snapshot') {
                $units[] = strtoupper($ps);
            }
        }
        if (!empty($units)) {
            $active_overrides[] = $modules[$mk]['short'] . ' (' . implode(', ', $units) . ')';
        }
    }

    if (empty($active_overrides)) {
        return '';
    }

    $url = admin_url('admin.php?page=ppb-lamdik-data-center');
    return '<div class="ppb-sc-alert ppb-sc-callout ppb-sc-callout-warning" style="margin:12px 0;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;">'
        . '<div><strong>📌 Mode Data Khusus Akreditasi (Snapshot Override) Aktif:</strong> '
        . esc_html(implode(' · ', $active_overrides))
        . '<br><span style="font-size:12px;opacity:.85;">Data yang Anda simpan di halaman ini tetap tersimpan sebagai <em>Data Aktual Sistem</em>, namun grafik publik akreditasi sedang menampilkan angka Snapshot.</span></div>'
        . '<a href="' . esc_url($url) . '" class="ppb-sc-btn ppb-sc-btn-outline ppb-sc-btn-sm">⚙️ Kelola di Pusat Data Akreditasi</a>'
        . '</div>';
}
}
