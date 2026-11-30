<?php

namespace App\Support;

use App\Models\User;

/**
 * Navigasi sidebar per role. Tiap item: [label, nama route, ikon, role yang boleh, pola route aktif].
 * Menambah menu cukup di sini — sidebar otomatis menyesuaikan.
 */
class Menu
{
    public static function for(User $user): array
    {
        $staff = User::STAFF_ROLES;

        $sections = [
            null => [
                ['Dashboard', 'dashboard', 'layout-dashboard', $staff, 'dashboard'],
                ['Pusat Persetujuan', 'approvals', 'stamp', ['kepsek'], 'approvals'],
                ['Pengumuman', 'announcements', 'megaphone', $staff, 'announcements'],
            ],
            'Akademik' => [
                ['Presensi Anak', 'attendance.daily', 'calendar-check', ['guru'], 'attendance.daily'],
                ['Rekap Presensi', 'attendance.recap', 'chart-column', ['guru', 'kepsek', 'tu'], 'attendance.recap'],
                ['Izin dari Wali', 'attendance.leaves', 'mail-question', ['guru'], 'attendance.leaves'],
                ['Kegiatan & Jurnal', 'learning.activities', 'palette', ['guru', 'kepsek'], 'learning.activities'],
                ['Observasi', 'learning.observations', 'sparkles', ['guru', 'kepsek'], 'learning.observations'],
                ['Buku Penghubung', 'learning.notes', 'notebook-pen', ['guru'], 'learning.notes'],
                ['Laporan Perkembangan', 'reports.index', 'file-text', ['guru', 'kepsek', 'tu'], 'reports.*'],
                ['Perencanaan (RPPM/RPPH)', 'learning.plans', 'pencil-ruler', ['guru', 'kepsek'], 'learning.plans'],
                ['Pesan Wali', 'messages.index', 'message-circle', ['guru'], 'messages.index'],
                ['Jadwal Harian', 'schedules.index', 'calendar-clock', ['tu', 'kepsek', 'guru'], 'schedules.index'],
                ['Agenda & Kalender', 'cms.events', 'calendar-days', ['admin', 'kepsek', 'tu', 'guru'], 'cms.events'],
            ],
            'Administrasi' => [
                ['Surat & Dokumen', 'letters.index', 'mail', $staff, 'letters.index'],
                ['Arsip Digital', 'archives.index', 'folder-heart', $staff, 'archives.index'],
            ],
            'Peserta Didik' => [
                ['PPDB', 'ppdb.registrations', 'clipboard-list', ['tu', 'kepsek'], 'ppdb.registrations*'],
                ['Periode PPDB', 'ppdb.periods', 'calendar-range', ['tu'], 'ppdb.periods'],
                ['Data Peserta Didik', 'students.index', 'baby', ['tu', 'kepsek', 'guru', 'bendahara', 'admin'], 'students.*'],
                ['Kelompok Belajar', 'groups.index', 'users-round', ['tu', 'kepsek', 'guru'], 'groups.*'],
            ],
            'Kepegawaian' => [
                ['Presensi Saya', 'staff.my-attendance', 'scan-line', ['kepsek', 'guru', 'tu', 'bendahara'], 'staff.my-attendance'],
                ['Data Pegawai', 'staff.index', 'id-card', ['tu', 'kepsek'], 'staff.index'],
                ['Presensi Pegawai', 'staff.attendance', 'fingerprint', ['tu', 'kepsek'], 'staff.attendance'],
                ['Kios Presensi', 'staff.kiosks', 'monitor-smartphone', ['admin', 'tu'], 'staff.kiosks'],
                ['Jam Kerja', 'staff.schedules', 'clock', ['admin', 'tu'], 'staff.schedules'],
                ['Kartu QR Pegawai', 'staff.cards', 'qr-code', ['tu'], 'staff.cards'],
                ['Izin & Cuti', 'staff.leaves', 'plane', $staff, 'staff.leaves'],
            ],
            'Keuangan' => [
                ['Tagihan', 'finance.invoices', 'receipt', ['bendahara', 'kepsek', 'tu'], 'finance.invoices'],
                ['Verifikasi Pembayaran', 'finance.payments', 'badge-check', ['bendahara'], 'finance.payments'],
                ['Kas & Transaksi', 'finance.cash', 'wallet', ['bendahara', 'kepsek'], 'finance.cash'],
                ['Anggaran (RAPBS)', 'finance.budgets', 'scale', ['bendahara', 'kepsek'], 'finance.budgets'],
            ],
            'Website' => [
                ['Berita & Artikel', 'cms.posts', 'newspaper', ['admin', 'tu', 'kepsek'], 'cms.posts'],
                ['Galeri', 'cms.gallery', 'images', ['admin', 'tu'], 'cms.gallery'],
                ['FAQ & Testimoni', 'cms.pages', 'messages-square', ['admin', 'tu'], 'cms.pages'],
                ['Pesan Masuk', 'cms.inquiries', 'inbox', ['admin', 'tu', 'kepsek'], 'cms.inquiries'],
            ],
            'Sistem' => [
                ['Laporan & Ekspor', 'exports.index', 'file-down', $staff, 'exports.index'],
                ['Tahun Ajaran', 'master.years', 'calendar-cog', ['admin', 'tu'], 'master.years'],
                ['Jenis Biaya', 'master.fees', 'tags', ['admin', 'bendahara'], 'master.fees'],
                ['Indikator Perkembangan', 'master.indicators', 'list-checks', ['admin', 'kepsek'], 'master.indicators'],
                ['Pengguna & Hak Akses', 'admin.users', 'shield-check', ['admin'], 'admin.users'],
                ['Pengaturan Sekolah', 'admin.settings', 'settings', ['admin'], 'admin.settings'],
                ['Audit Aktivitas', 'admin.logs', 'history', ['admin', 'kepsek'], 'admin.logs'],
                ['Cadangan Data', 'admin.backups', 'database', ['admin'], 'admin.backups'],
            ],
        ];

        if ($user->isParent()) {
            $sections = [
                null => [
                    ['Beranda', 'parent.home', 'house', ['wali'], 'parent.home'],
                    ['Kehadiran & Izin', 'parent.attendance', 'calendar-check', ['wali'], 'parent.attendance'],
                    ['Kegiatan & Buku Penghubung', 'parent.activities', 'palette', ['wali'], 'parent.activities'],
                    ['Perkembangan Anak', 'parent.development', 'sprout', ['wali'], 'parent.development'],
                    ['Tagihan & Pembayaran', 'parent.bills', 'wallet', ['wali'], 'parent.bills'],
                    ['Pesan ke Guru', 'parent.messages', 'message-circle', ['wali'], 'parent.messages'],
                    ['Pengajuan Surat', 'parent.letters', 'mail', ['wali'], 'parent.letters'],
                    ['Pengumuman', 'announcements', 'megaphone', ['wali'], 'announcements'],
                ],
            ];
        }

        return collect($sections)
            ->map(fn ($items) => array_values(array_filter($items, fn ($i) => in_array($user->role, $i[3], true))))
            ->filter()
            ->all();
    }
}
