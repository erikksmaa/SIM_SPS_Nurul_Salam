<?php

namespace App\Support;

use App\Models\User;

/**
 * Navigasi sidebar. Tiap item: [label, nama route, ikon, izin yang dibutuhkan, pola route aktif].
 * Izin `null` = semua pegawai. Item tampil otomatis sesuai matriks peran × izin (izin `.lihat`);
 * menambah menu cukup di sini.
 */
class Menu
{
    /**
     * @return array<string, list<array{0: string, 1: string, 2: string, 3: ?string, 4: string}>>
     */
    public static function for(User $user): array
    {
        $sections = [
            null => [
                ['Dashboard', 'dashboard', 'layout-dashboard', null, 'dashboard'],
                ['Pusat Persetujuan', 'approvals', 'stamp', 'persetujuan.lihat', 'approvals'],
                ['Pengumuman', 'announcements', 'megaphone', 'pengumuman.lihat', 'announcements'],
            ],
            'Akademik' => [
                ['Presensi Anak', 'attendance.daily', 'calendar-check', 'presensi_anak.lihat', 'attendance.daily'],
                ['Rekap Presensi', 'attendance.recap', 'chart-column', 'rekap_presensi.lihat', 'attendance.recap'],
                ['Izin dari Wali', 'attendance.leaves', 'mail-question', 'izin_anak.lihat', 'attendance.leaves'],
                ['Kegiatan & Jurnal', 'learning.activities', 'palette', 'kegiatan.lihat', 'learning.activities'],
                ['Observasi', 'learning.observations', 'sparkles', 'observasi.lihat', 'learning.observations'],
                ['Buku Penghubung', 'learning.notes', 'notebook-pen', 'buku_penghubung.lihat', 'learning.notes'],
                ['Laporan Perkembangan', 'reports.index', 'file-text', 'laporan_perkembangan.lihat', 'reports.*'],
                ['Perencanaan (RPPM/RPPH)', 'learning.plans', 'pencil-ruler', 'perencanaan.lihat', 'learning.plans'],
                ['Materi Pembelajaran', 'learning.materials', 'book-open', 'materi_ajar.lihat', 'learning.materials'],
                ['Pesan Wali', 'messages.index', 'message-circle', 'pesan_wali.lihat', 'messages.index'],
                ['Jadwal Harian', 'schedules.index', 'calendar-clock', 'jadwal.lihat', 'schedules.index'],
                ['Agenda & Kalender', 'cms.events', 'calendar-days', 'agenda.lihat', 'cms.events'],
            ],
            'Administrasi' => [
                ['Surat & Dokumen', 'letters.index', 'mail', 'surat.lihat', 'letters.index'],
                ['Arsip Digital', 'archives.index', 'folder-heart', 'arsip.lihat', 'archives.index'],
            ],
            'Peserta Didik' => [
                ['PPDB', 'ppdb.registrations', 'clipboard-list', 'ppdb.lihat', 'ppdb.registrations*'],
                ['Periode PPDB', 'ppdb.periods', 'calendar-range', 'periode_ppdb.lihat', 'ppdb.periods'],
                ['Data Peserta Didik', 'students.index', 'baby', 'peserta_didik.lihat', 'students.*'],
                ['Kelompok Belajar', 'groups.index', 'users-round', 'kelompok.lihat', 'groups.*'],
            ],
            'Kepegawaian' => [
                ['Presensi Saya', 'staff.my-attendance', 'scan-line', 'presensi_saya.lihat', 'staff.my-attendance'],
                ['Data Pegawai', 'staff.index', 'id-card', 'pegawai.lihat', 'staff.index'],
                ['Presensi Pegawai', 'staff.attendance', 'fingerprint', 'presensi_pegawai.lihat', 'staff.attendance'],
                ['Kios Presensi', 'staff.kiosks', 'monitor-smartphone', 'kios.lihat', 'staff.kiosks'],
                ['Jam Kerja', 'staff.schedules', 'clock', 'jam_kerja.lihat', 'staff.schedules'],
                ['Kartu QR Pegawai', 'staff.cards', 'qr-code', 'kartu_qr.lihat', 'staff.cards'],
                ['Izin & Cuti', 'staff.leaves', 'plane', 'izin_cuti.lihat', 'staff.leaves'],
            ],
            'Keuangan' => [
                ['Tagihan', 'finance.invoices', 'receipt', 'tagihan.lihat', 'finance.invoices'],
                ['Verifikasi Pembayaran', 'finance.payments', 'badge-check', 'pembayaran.lihat', 'finance.payments'],
                ['Kas & Transaksi', 'finance.cash', 'wallet', 'kas.lihat', 'finance.cash'],
                ['Anggaran (RAPBS)', 'finance.budgets', 'scale', 'anggaran.lihat', 'finance.budgets'],
            ],
            'Website' => [
                ['Profil Sekolah', 'cms.profile', 'school', 'profil_sekolah.lihat', 'cms.profile'],
                ['Sarana & Fasilitas', 'cms.facilities', 'building-2', 'fasilitas.lihat', 'cms.facilities'],
                ['Prestasi', 'cms.achievements', 'trophy', 'prestasi.lihat', 'cms.achievements'],
                ['Mitra & CSR', 'cms.partners', 'heart-handshake', 'mitra.lihat', 'cms.partners'],
                ['Guru & Staf (Web)', 'cms.staff', 'users-round', 'profil_sekolah.lihat', 'cms.staff'],
                ['Katalog Kegiatan', 'cms.programs', 'palette', 'program_kegiatan.lihat', 'cms.programs'],
                ['Dokumen Sekolah', 'cms.documents', 'file-text', 'dokumen_publik.lihat', 'cms.documents'],
                ['Berita & Artikel', 'cms.posts', 'newspaper', 'berita.lihat', 'cms.posts'],
                ['Galeri', 'cms.gallery', 'images', 'galeri.lihat', 'cms.gallery'],
                ['FAQ & Testimoni', 'cms.pages', 'messages-square', 'faq_testimoni.lihat', 'cms.pages'],
                ['Pesan Masuk', 'cms.inquiries', 'inbox', 'pesan_masuk.lihat', 'cms.inquiries'],
                ['Saran & Pengaduan', 'cms.feedback', 'lightbulb', 'pengaduan.lihat', 'cms.feedback'],
            ],
            'Sistem' => [
                ['Laporan & Ekspor', 'exports.index', 'file-down', 'laporan_ekspor.lihat', 'exports.index'],
                ['Tahun Ajaran', 'master.years', 'calendar-cog', 'tahun_ajaran.lihat', 'master.years'],
                ['Jenis Biaya', 'master.fees', 'tags', 'jenis_biaya.lihat', 'master.fees'],
                ['Indikator Perkembangan', 'master.indicators', 'list-checks', 'indikator.lihat', 'master.indicators'],
                ['Pengguna', 'admin.users', 'shield-check', 'pengguna.lihat', 'admin.users'],
                ['Peran & Hak Akses', 'admin.roles', 'key-round', 'hak_akses.lihat', 'admin.roles'],
                ['Pengaturan Sekolah', 'admin.settings', 'settings', 'pengaturan.lihat', 'admin.settings'],
                ['Audit Aktivitas', 'admin.logs', 'history', 'audit.lihat', 'admin.logs'],
                ['Cadangan Data', 'admin.backups', 'database', 'cadangan.lihat', 'admin.backups'],
            ],
        ];

        // Portal orang tua: menu tetap, tidak diatur dari matriks hak akses.
        if ($user->isParent()) {
            return [
                null => [
                    ['Beranda', 'parent.home', 'house', null, 'parent.home'],
                    ['Kehadiran & Izin', 'parent.attendance', 'calendar-check', null, 'parent.attendance'],
                    ['Kegiatan & Buku Penghubung', 'parent.activities', 'palette', null, 'parent.activities'],
                    ['Perkembangan Anak', 'parent.development', 'sprout', null, 'parent.development'],
                    ['Tagihan & Pembayaran', 'parent.bills', 'wallet', null, 'parent.bills'],
                    ['Pesan ke Guru', 'parent.messages', 'message-circle', null, 'parent.messages'],
                    ['Pengajuan Surat', 'parent.letters', 'mail', null, 'parent.letters'],
                    ['Pengumuman', 'announcements', 'megaphone', null, 'announcements'],
                ],
            ];
        }

        return collect($sections)
            ->map(fn ($items) => array_values(array_filter($items, fn ($item) => $item[3] === null || $user->can($item[3]))))
            ->filter()
            ->all();
    }
}
