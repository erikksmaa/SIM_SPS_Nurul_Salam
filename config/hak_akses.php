<?php

/*
|--------------------------------------------------------------------------
| Hak akses: matriks peran × izin
|--------------------------------------------------------------------------
|
| Setiap izin berformat `<modul>.<aksi>`. Bagian `modul` menentukan aksi apa saja
| yang berlaku untuk modul itu beserta peran bawaan yang mendapatkannya saat
| pertama kali dipasang. Pemetaan bawaan ini disusun dari aturan lama (middleware
| `role:`, Gate, dan pengecekan hasRole() di komponen) sehingga perilaku aplikasi
| identik setelah migrasi — dibuktikan oleh tests/Feature/AccessEquivalenceTest.
|
| Setelah terpasang, izin peran diatur dari halaman "Peran & Hak Akses".
| Menambah modul/aksi baru: tambahkan di sini lalu jalankan `php artisan hak-akses:sinkron`
| (izin baru dibuat dan diberikan ke peran bawaan sesuai daftar; izin lama tidak diubah).
|
*/

$staff = ['admin', 'kepsek', 'guru', 'tu', 'bendahara'];

return [

    'aksi' => [
        'lihat' => 'Lihat',
        'kelola' => 'Kelola',
        'hapus' => 'Hapus',
        'setujui' => 'Setujui',
        'ekspor' => 'Ekspor',
    ],

    /* Peran bawaan: ditandai di halaman matriks dan tidak bisa dihapus. */
    'peran_bawaan' => [
        'admin' => 'Administrator',
        'kepsek' => 'Kepala Sekolah',
        'guru' => 'Guru / Pendidik',
        'tu' => 'Staf Tata Usaha',
        'bendahara' => 'Bendahara',
        'wali' => 'Orang Tua / Wali',
    ],

    /* Peran khusus portal orang tua: tidak punya izin back office dan tidak bisa digabung dengan peran lain. */
    'peran_portal' => 'wali',

    /* Dashboard memakai satu "peran utama" (tidak digabung): peran pertama yang dimiliki menurut urutan ini. */
    'urutan_peran_utama' => ['kepsek', 'tu', 'bendahara', 'guru', 'admin'],

    /* Izin yang tidak boleh dicabut admin dari dirinya sendiri. */
    'izin_terkunci_diri_sendiri' => ['pengguna.lihat', 'pengguna.kelola', 'hak_akses.lihat', 'hak_akses.kelola'],

    'grup' => [
        'umum' => 'Umum',
        'akademik' => 'Akademik',
        'administrasi' => 'Administrasi',
        'peserta_didik' => 'Peserta Didik',
        'kepegawaian' => 'Kepegawaian',
        'keuangan' => 'Keuangan',
        'website' => 'Website',
        'sistem' => 'Sistem',
    ],

    'modul' => [
        // ---- Umum
        'pengumuman' => ['label' => 'Pengumuman', 'grup' => 'umum', 'aksi' => [
            'lihat' => $staff,
            'kelola' => ['admin', 'kepsek', 'tu', 'guru'],
            'hapus' => ['admin', 'kepsek'],
        ]],
        'persetujuan' => ['label' => 'Pusat persetujuan', 'grup' => 'umum', 'aksi' => [
            'lihat' => ['kepsek'],
        ]],

        // ---- Akademik
        'presensi_anak' => ['label' => 'Presensi anak (harian)', 'grup' => 'akademik', 'aksi' => [
            'lihat' => ['guru'], 'kelola' => ['guru'],
        ]],
        'rekap_presensi' => ['label' => 'Rekap presensi anak', 'grup' => 'akademik', 'aksi' => [
            'lihat' => ['guru', 'kepsek', 'tu'], 'ekspor' => ['guru', 'kepsek', 'tu'],
        ]],
        'izin_anak' => ['label' => 'Izin dari wali', 'grup' => 'akademik', 'aksi' => [
            'lihat' => ['guru'], 'setujui' => ['guru'],
        ]],
        'kegiatan' => ['label' => 'Kegiatan & jurnal', 'grup' => 'akademik', 'aksi' => [
            'lihat' => ['guru', 'kepsek'], 'kelola' => ['guru'],
        ]],
        'observasi' => ['label' => 'Observasi perkembangan', 'grup' => 'akademik', 'aksi' => [
            'lihat' => ['guru', 'kepsek'], 'kelola' => ['guru'],
        ]],
        'buku_penghubung' => ['label' => 'Buku penghubung', 'grup' => 'akademik', 'aksi' => [
            'lihat' => ['guru'], 'kelola' => ['guru'],
        ]],
        'laporan_perkembangan' => ['label' => 'Laporan perkembangan', 'grup' => 'akademik', 'aksi' => [
            'lihat' => ['guru', 'kepsek', 'tu'], 'kelola' => ['guru'], 'setujui' => ['kepsek'],
        ]],
        'perencanaan' => ['label' => 'Perencanaan (RPPM/RPPH)', 'grup' => 'akademik', 'aksi' => [
            'lihat' => ['guru', 'kepsek'], 'kelola' => ['guru'], 'setujui' => ['kepsek'],
        ]],
        'materi_ajar' => ['label' => 'Materi pembelajaran per kelas', 'grup' => 'akademik', 'aksi' => [
            'lihat' => ['guru', 'kepsek', 'tu'], 'kelola' => ['guru', 'kepsek', 'tu'], 'hapus' => ['guru', 'kepsek', 'tu'],
        ]],
        'pesan_wali' => ['label' => 'Pesan wali', 'grup' => 'akademik', 'aksi' => [
            'lihat' => ['guru'], 'kelola' => ['guru'],
        ]],
        'jadwal' => ['label' => 'Jadwal harian', 'grup' => 'akademik', 'aksi' => [
            'lihat' => ['tu', 'kepsek', 'guru'], 'kelola' => ['tu', 'kepsek'],
        ]],
        'agenda' => ['label' => 'Agenda & kalender', 'grup' => 'akademik', 'aksi' => [
            'lihat' => ['admin', 'kepsek', 'tu', 'guru'], 'kelola' => ['admin', 'kepsek', 'tu'],
        ]],

        // ---- Administrasi
        'surat' => ['label' => 'Surat & dokumen', 'grup' => 'administrasi', 'aksi' => [
            'lihat' => $staff, 'kelola' => ['tu'], 'setujui' => ['kepsek'],
        ]],
        'arsip' => ['label' => 'Arsip digital', 'grup' => 'administrasi', 'aksi' => [
            'lihat' => $staff, 'kelola' => ['admin', 'kepsek', 'tu'], 'hapus' => ['admin', 'kepsek'],
        ]],

        // ---- Peserta didik
        'ppdb' => ['label' => 'Pendaftar PPDB', 'grup' => 'peserta_didik', 'aksi' => [
            'lihat' => ['tu', 'kepsek'], 'kelola' => ['tu'], 'setujui' => ['kepsek'], 'ekspor' => ['tu', 'kepsek'],
        ]],
        'periode_ppdb' => ['label' => 'Periode PPDB', 'grup' => 'peserta_didik', 'aksi' => [
            'lihat' => ['tu'], 'kelola' => ['tu'],
        ]],
        'peserta_didik' => ['label' => 'Data peserta didik', 'grup' => 'peserta_didik', 'aksi' => [
            'lihat' => $staff, 'kelola' => ['tu'], 'ekspor' => ['tu', 'kepsek', 'admin'],
        ]],
        'kelompok' => ['label' => 'Kelompok belajar', 'grup' => 'peserta_didik', 'aksi' => [
            'lihat' => ['tu', 'kepsek', 'guru'], 'kelola' => ['tu'],
        ]],

        // ---- Kepegawaian
        'presensi_saya' => ['label' => 'Presensi saya', 'grup' => 'kepegawaian', 'aksi' => [
            'lihat' => ['kepsek', 'guru', 'tu', 'bendahara'],
        ]],
        'pegawai' => ['label' => 'Data pegawai', 'grup' => 'kepegawaian', 'aksi' => [
            'lihat' => ['tu', 'kepsek'], 'kelola' => ['tu'], 'ekspor' => ['tu', 'kepsek'],
        ]],
        'presensi_pegawai' => ['label' => 'Presensi pegawai', 'grup' => 'kepegawaian', 'aksi' => [
            'lihat' => ['tu', 'kepsek'], 'kelola' => ['tu', 'kepsek'], 'ekspor' => ['tu', 'kepsek'],
        ]],
        'kios' => ['label' => 'Kios presensi', 'grup' => 'kepegawaian', 'aksi' => [
            'lihat' => ['admin', 'tu'], 'kelola' => ['admin', 'tu'],
        ]],
        'jam_kerja' => ['label' => 'Jam kerja', 'grup' => 'kepegawaian', 'aksi' => [
            'lihat' => ['admin', 'tu'], 'kelola' => ['admin', 'tu'],
        ]],
        'kartu_qr' => ['label' => 'Kartu QR pegawai', 'grup' => 'kepegawaian', 'aksi' => [
            'lihat' => ['tu'], 'kelola' => ['tu'],
        ]],
        'izin_cuti' => ['label' => 'Izin & cuti pegawai', 'grup' => 'kepegawaian', 'aksi' => [
            'lihat' => $staff, 'kelola' => ['kepsek', 'tu'], 'setujui' => ['kepsek'],
        ]],

        // ---- Keuangan
        'tagihan' => ['label' => 'Tagihan', 'grup' => 'keuangan', 'aksi' => [
            'lihat' => ['bendahara', 'kepsek', 'tu'], 'kelola' => ['bendahara'], 'ekspor' => ['bendahara', 'kepsek', 'tu'],
        ]],
        'pembayaran' => ['label' => 'Verifikasi pembayaran', 'grup' => 'keuangan', 'aksi' => [
            'lihat' => ['bendahara'], 'setujui' => ['bendahara'],
        ]],
        'kas' => ['label' => 'Kas & transaksi', 'grup' => 'keuangan', 'aksi' => [
            'lihat' => ['bendahara', 'kepsek'], 'kelola' => ['bendahara'], 'ekspor' => ['bendahara', 'kepsek'],
        ]],
        'anggaran' => ['label' => 'Anggaran (RAPBS)', 'grup' => 'keuangan', 'aksi' => [
            'lihat' => ['bendahara', 'kepsek'], 'kelola' => ['bendahara'], 'setujui' => ['kepsek'],
        ]],
        'jenis_biaya' => ['label' => 'Jenis biaya', 'grup' => 'keuangan', 'aksi' => [
            'lihat' => ['admin', 'bendahara'], 'kelola' => ['admin', 'bendahara'],
        ]],

        // ---- Website
        'berita' => ['label' => 'Berita & artikel', 'grup' => 'website', 'aksi' => [
            'lihat' => ['admin', 'tu', 'kepsek'], 'kelola' => ['admin', 'tu', 'kepsek'], 'hapus' => ['admin', 'tu', 'kepsek'],
        ]],
        'galeri' => ['label' => 'Galeri', 'grup' => 'website', 'aksi' => [
            'lihat' => ['admin', 'tu'], 'kelola' => ['admin', 'tu'], 'hapus' => ['admin', 'tu'],
        ]],
        'profil_sekolah' => ['label' => 'Profil sekolah (identitas, visi misi, sejarah, struktur)', 'grup' => 'website', 'aksi' => [
            'lihat' => ['admin', 'tu', 'kepsek'], 'kelola' => ['admin', 'tu', 'kepsek'],
        ]],
        'fasilitas' => ['label' => 'Sarana & fasilitas', 'grup' => 'website', 'aksi' => [
            'lihat' => ['admin', 'tu', 'kepsek'], 'kelola' => ['admin', 'tu', 'kepsek'], 'hapus' => ['admin', 'tu', 'kepsek'],
        ]],
        'prestasi' => ['label' => 'Prestasi', 'grup' => 'website', 'aksi' => [
            'lihat' => ['admin', 'tu', 'kepsek'], 'kelola' => ['admin', 'tu', 'kepsek'], 'hapus' => ['admin', 'tu', 'kepsek'],
        ]],
        'mitra' => ['label' => 'Mitra & CSR', 'grup' => 'website', 'aksi' => [
            'lihat' => ['admin', 'tu', 'kepsek'], 'kelola' => ['admin', 'tu', 'kepsek'], 'hapus' => ['admin', 'tu', 'kepsek'],
        ]],
        'program_kegiatan' => ['label' => 'Katalog kegiatan anak', 'grup' => 'website', 'aksi' => [
            'lihat' => ['admin', 'tu', 'kepsek'], 'kelola' => ['admin', 'tu', 'kepsek'], 'hapus' => ['admin', 'tu', 'kepsek'],
        ]],
        'dokumen_publik' => ['label' => 'Dokumen sekolah (unduhan website)', 'grup' => 'website', 'aksi' => [
            'lihat' => ['admin', 'tu', 'kepsek'], 'kelola' => ['admin', 'tu', 'kepsek'], 'hapus' => ['admin', 'tu', 'kepsek'],
        ]],
        'faq_testimoni' => ['label' => 'FAQ & testimoni', 'grup' => 'website', 'aksi' => [
            'lihat' => ['admin', 'tu'], 'kelola' => ['admin', 'tu'], 'hapus' => ['admin', 'tu'],
        ]],
        'pesan_masuk' => ['label' => 'Pesan masuk website', 'grup' => 'website', 'aksi' => [
            'lihat' => ['admin', 'tu', 'kepsek'], 'kelola' => ['admin', 'tu', 'kepsek'],
        ]],
        'pengaduan' => ['label' => 'Saran & pengaduan website', 'grup' => 'website', 'aksi' => [
            'lihat' => ['admin', 'kepsek'], 'kelola' => ['admin', 'kepsek'],
        ]],

        // ---- Sistem
        'laporan_ekspor' => ['label' => 'Laporan & ekspor', 'grup' => 'sistem', 'aksi' => [
            'lihat' => $staff,
        ]],
        'tahun_ajaran' => ['label' => 'Tahun ajaran', 'grup' => 'sistem', 'aksi' => [
            'lihat' => ['admin', 'tu'], 'kelola' => ['admin', 'tu'],
        ]],
        'indikator' => ['label' => 'Indikator perkembangan', 'grup' => 'sistem', 'aksi' => [
            'lihat' => ['admin', 'kepsek'], 'kelola' => ['admin', 'kepsek'],
        ]],
        'pengguna' => ['label' => 'Pengguna', 'grup' => 'sistem', 'aksi' => [
            'lihat' => ['admin'], 'kelola' => ['admin'],
        ]],
        'hak_akses' => ['label' => 'Peran & hak akses', 'grup' => 'sistem', 'aksi' => [
            'lihat' => ['admin'], 'kelola' => ['admin'],
        ]],
        'pengaturan' => ['label' => 'Pengaturan sekolah', 'grup' => 'sistem', 'aksi' => [
            'lihat' => ['admin'], 'kelola' => ['admin'],
        ]],
        'audit' => ['label' => 'Audit aktivitas', 'grup' => 'sistem', 'aksi' => [
            'lihat' => ['admin', 'kepsek'],
        ]],
        'cadangan' => ['label' => 'Cadangan data', 'grup' => 'sistem', 'aksi' => [
            'lihat' => ['admin'], 'kelola' => ['admin'],
        ]],
    ],
];
