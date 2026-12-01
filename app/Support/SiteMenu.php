<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;

/**
 * Navigasi website publik (navbar, drawer HP, dan footer) dalam satu tempat.
 *
 * Item yang rutenya belum terdaftar disembunyikan otomatis, sehingga halaman yang
 * dibangun di tahap berikutnya langsung muncul di menu begitu rutenya ada — tanpa
 * pernah menautkan ke halaman 404. Item sementara memakai `until`: disembunyikan
 * begitu rute penggantinya tersedia.
 *
 * Nama rute yang direncanakan: profile.history, profile.vision, profile.structure,
 * profile.facilities, profile.achievements, profile.partners, teachers,
 * site.activities, site.learning, site.documents, site.announcements,
 * site.transparency, site.feedback, site.feedback.check, site.location, site.search.
 */
class SiteMenu
{
    /**
     * Menu utama navbar.
     *
     * @return list<array{label: string, url: ?string, active: bool, children: list<array{label: string, url: string, icon: string, active: bool}>}>
     */
    public static function main(): array
    {
        $tree = [
            ['label' => 'Beranda', 'route' => 'home'],
            ['label' => 'Profil', 'children' => [
                ['label' => 'Profil sekolah', 'route' => 'about', 'icon' => 'school', 'until' => 'profile.history'],
                ['label' => 'Sejarah & identitas', 'route' => 'profile.history', 'icon' => 'history'],
                ['label' => 'Visi misi & tujuan', 'route' => 'profile.vision', 'icon' => 'target'],
                ['label' => 'Struktur organisasi', 'route' => 'profile.structure', 'icon' => 'network'],
                ['label' => 'Sarana & fasilitas', 'route' => 'profile.facilities', 'icon' => 'building-2'],
                ['label' => 'Prestasi sekolah', 'route' => 'profile.achievements', 'icon' => 'trophy'],
                ['label' => 'Mitra & CSR', 'route' => 'profile.partners', 'icon' => 'heart-handshake'],
            ]],
            ['label' => 'Guru & staf', 'route' => 'teachers'],
            ['label' => 'Akademik', 'children' => [
                ['label' => 'Kegiatan anak', 'route' => 'site.activities', 'icon' => 'palette'],
                ['label' => 'Program pendidikan', 'route' => 'programs', 'icon' => 'blocks', 'until' => 'site.learning'],
                ['label' => 'Pembelajaran per kelas', 'route' => 'site.learning', 'icon' => 'book-open', 'match' => 'site.learning*'],
                ['label' => 'Agenda & kalender', 'route' => 'agenda', 'icon' => 'calendar-days'],
                ['label' => 'Dokumen sekolah', 'route' => 'site.documents', 'icon' => 'file-text'],
            ]],
            ['label' => 'Informasi', 'children' => [
                ['label' => 'Berita & artikel', 'route' => 'news.index', 'icon' => 'newspaper', 'match' => 'news.*'],
                ['label' => 'Pengumuman', 'route' => 'site.announcements', 'icon' => 'megaphone', 'match' => 'site.announcements*'],
                ['label' => 'Galeri foto & video', 'route' => 'gallery', 'icon' => 'images', 'match' => 'gallery*'],
                ['label' => 'Transparansi keuangan', 'route' => 'site.transparency', 'icon' => 'chart-column'],
            ]],
            ['label' => 'Kontak', 'children' => [
                ['label' => 'Hubungi kami', 'route' => 'contact', 'icon' => 'phone'],
                ['label' => 'Saran & pengaduan', 'route' => 'site.feedback', 'icon' => 'messages-square', 'match' => 'site.feedback*'],
                ['label' => 'Lokasi', 'route' => 'site.location', 'icon' => 'map-pin'],
                ['label' => 'Pertanyaan umum', 'route' => 'faq', 'icon' => 'circle-help'],
            ]],
        ];

        return array_values(array_filter(array_map(self::resolveItem(...), $tree)));
    }

    /**
     * Kolom tautan di footer.
     *
     * @return array{jelajahi: list<array{label: string, url: string}>, layanan: list<array{label: string, url: string}>}
     */
    public static function footer(): array
    {
        $columns = [
            'jelajahi' => [
                ['label' => 'Profil sekolah', 'route' => 'profile.history'],
                ['label' => 'Profil sekolah', 'route' => 'about', 'until' => 'profile.history'],
                ['label' => 'Kegiatan anak', 'route' => 'site.activities'],
                ['label' => 'Program pendidikan', 'route' => 'programs', 'until' => 'site.activities'],
                ['label' => 'Berita & artikel', 'route' => 'news.index'],
                ['label' => 'Galeri', 'route' => 'gallery'],
                ['label' => 'Agenda sekolah', 'route' => 'agenda'],
                ['label' => 'Transparansi keuangan', 'route' => 'site.transparency'],
            ],
            'layanan' => [
                ['label' => 'Pendaftaran PPDB online', 'route' => 'ppdb.info'],
                ['label' => 'Cek status pendaftaran', 'route' => 'ppdb.status'],
                ['label' => 'Portal orang tua', 'route' => 'login'],
                ['label' => 'Saran & pengaduan', 'route' => 'site.feedback'],
                ['label' => 'Unduh dokumen', 'route' => 'site.documents'],
                ['label' => 'Pertanyaan umum', 'route' => 'faq'],
            ],
        ];

        return array_map(
            fn (array $links) => array_values(array_map(
                fn (array $link) => ['label' => $link['label'], 'url' => route($link['route'])],
                array_filter($links, self::isVisible(...)),
            )),
            $columns,
        );
    }

    /**
     * Item menu terlihat jika rutenya ada dan (untuk item sementara) rute penggantinya belum ada.
     *
     * @param  array{route: string, until?: string}  $item
     */
    public static function isVisible(array $item): bool
    {
        return Route::has($item['route']) && ! (isset($item['until']) && Route::has($item['until']));
    }

    /**
     * @param  array{label: string, route?: string, match?: string, children?: list<array<string, string>>}  $item
     * @return array{label: string, url: ?string, active: bool, children: list<array{label: string, url: string, icon: string, active: bool}>}|null
     */
    private static function resolveItem(array $item): ?array
    {
        if (isset($item['children'])) {
            $children = array_values(array_map(fn (array $child) => [
                'label' => $child['label'],
                'url' => route($child['route']),
                'icon' => $child['icon'],
                'active' => request()->routeIs($child['match'] ?? $child['route']),
            ], array_filter($item['children'], self::isVisible(...))));

            if ($children === []) {
                return null;
            }

            return [
                'label' => $item['label'],
                'url' => null,
                'active' => in_array(true, array_column($children, 'active'), true),
                'children' => $children,
            ];
        }

        if (! self::isVisible($item)) {
            return null;
        }

        return [
            'label' => $item['label'],
            'url' => route($item['route']),
            'active' => request()->routeIs($item['match'] ?? $item['route']),
            'children' => [],
        ];
    }
}
