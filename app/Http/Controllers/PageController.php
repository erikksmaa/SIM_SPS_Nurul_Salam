<?php

namespace App\Http\Controllers;

use App\Models\Achievement;
use App\Models\Announcement;
use App\Models\ClassGroup;
use App\Models\Employee;
use App\Models\Event;
use App\Models\Facility;
use App\Models\Faq;
use App\Models\GalleryPhoto;
use App\Models\Partner;
use App\Models\Post;
use App\Models\PpdbPeriod;
use App\Models\Student;
use App\Models\Testimonial;
use App\Support\PublicCache;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Halaman website publik (konten diambil dari data operasional sekolah).
 */
class PageController extends Controller
{
    /**
     * Beranda: hero + slider, sambutan kepala sekolah, kelas per usia, program unggulan, berita | pengumuman + agenda,
     * prestasi, cerita dari kelas (galeri), testimoni, mitra, dan ajakan PPDB.
     *
     * Bagian yang berat (hitungan, sambutan, album) di-cache sebagai data biasa dan dibersihkan otomatis setiap konten
     * berubah (App\Support\PublicCache). Model Eloquent tidak di-cache karena store cache menolak unserialize objek
     * (config cache.serializable_classes = false); daftar konten diambil langsung dengan query kecil.
     */
    public function home()
    {
        $cached = PublicCache::remember('home', fn () => [
            'stats' => [
                'students' => Student::active()->count(),
                'teachers' => Employee::whereHas('user', fn ($q) => $q->role('guru')->where('is_active', true))->count(),
                'groups' => ClassGroup::where('is_active', true)->count(),
                'alumni' => (int) setting('alumni_count'),
            ],
            'slides' => $this->heroSlides(),
            'headmaster' => $this->headmaster(),
            'programs' => $this->programList(),
            'albums' => $this->latestAlbums(),
            'staff' => $this->homeStaff(),
            'activityPhotos' => $this->activityPhotos(),
        ], 10);

        return view('public.home', [
            ...$cached,
            'period' => PpdbPeriod::open(),
            'groups' => ClassGroup::where('is_active', true)->orderBy('age_min')->orderBy('name')
                ->withCount(['students' => fn ($q) => $q->active()])->take(3)->get(),
            'posts' => Post::published()->latest('published_at')->take(3)->get(),
            'announcements' => Announcement::where('is_public', true)->whereNotNull('published_at')->where('published_at', '<=', now())
                ->latest('published_at')->take(3)->get(),
            'events' => Event::with('category')->where('is_public', true)->upcoming()->take(4)->get(),
            'achievements' => Achievement::published()->orderByDesc('year')->latest('id')->take(4)->get(),
            'video' => GalleryPhoto::where('is_published', true)->whereNotNull('video_url')->latest('taken_at')->latest('id')->first(),
            'testimonials' => Testimonial::where('is_published', true)->latest()->take(6)->get(),
            'partners' => Partner::published()->orderBy('sort')->orderBy('name')->get(),
        ]);
    }

    /**
     * Slide hero: slide pertama dari judul & subjudul beranda, selanjutnya dari pengaturan "Slide tambahan" (Judul|Subjudul).
     *
     * @return list<array{title: string, subtitle: string}>
     */
    private function heroSlides(): array
    {
        $slides = [['title' => (string) setting('hero_title', setting('school_name', 'SPS Nurul Salam')), 'subtitle' => (string) setting('hero_subtitle')]];
        foreach (setting_list('hero_slides') as $line) {
            [$title, $subtitle] = array_pad(array_map('trim', explode('|', (string) $line, 2)), 2, '');
            if ($title !== '') {
                $slides[] = ['title' => $title, 'subtitle' => $subtitle];
            }
        }

        return $slides;
    }

    /**
     * Kepala sekolah untuk seksi sambutan: pegawai tingkat pimpinan pertama di website (foto publik), atau nama dari pengaturan.
     *
     * @return array{name: string, role: string, photo: ?string, message: ?string}|null
     */
    private function headmaster(): ?array
    {
        $message = setting('headmaster_message');
        $leader = $this->websiteStaff()->first(fn (Employee $employee) => $employee->orgLevel() === 'pimpinan');
        $name = $leader?->user->name ?? setting('headmaster_name');

        if (blank($message) && blank($name)) {
            return null;
        }

        return [
            'name' => (string) $name,
            'role' => $leader?->position ?: 'Kepala Sekolah',
            'photo' => $leader?->public_photo_url,
            'message' => $message,
        ];
    }

    /**
     * Guru & staf untuk beranda: maksimal 4 orang dari data website (foto publik, nama, jabatan).
     *
     * @return list<array{name: string, role: string, photo: ?string, note: ?string}>
     */
    private function homeStaff(): array
    {
        $groups = ClassGroup::where('is_active', true)->get();

        return $this->websiteStaff()->take(4)->map(fn (Employee $employee) => [
            'name' => (string) $employee->user->name,
            'role' => $this->publicRole($employee, $groups),
            'photo' => $employee->public_photo_thumb_url ?? $employee->public_photo_url,
            'note' => $employee->public_bio ? Str::limit($employee->public_bio, 70) : null,
        ])->values()->all();
    }

    /**
     * Foto kegiatan terbaru untuk mosaik "Kegiatan sekolah" di beranda.
     *
     * @return list<array{title: string, album: string, src: string, thumb: string}>
     */
    private function activityPhotos(): array
    {
        return GalleryPhoto::where('is_published', true)->whereNotNull('path')->latest('taken_at')->latest('id')->take(4)->get()
            ->map(fn (GalleryPhoto $photo) => [
                'title' => (string) ($photo->title ?: $photo->album),
                'album' => (string) $photo->album,
                'src' => (string) $photo->url,
                'thumb' => (string) ($photo->thumb_url ?? $photo->url),
            ])->all();
    }

    /**
     * Album galeri terbaru untuk kolase "Cerita dari kelas": judul album, foto sampul, dan bulan kegiatan.
     *
     * @return list<array{name: string, cover: string, date: ?string}>
     */
    private function latestAlbums(): array
    {
        return GalleryPhoto::where('is_published', true)->whereNotNull('path')->latest('taken_at')->latest('id')->get()
            ->groupBy('album')->take(4)
            ->map(fn ($photos, $album) => [
                'name' => (string) $album,
                'cover' => $photos->first()->thumb_url ?? $photos->first()->url,
                'date' => $photos->first()->taken_at ? tanggal($photos->first()->taken_at, 'F Y') : null,
            ])->values()->all();
    }

    /**
     * Tab halaman Profil: slug URL => [nama rute, label tab].
     *
     * @var array<string, array{0: string, 1: string}>
     */
    public const PROFILE_TABS = [
        'sejarah' => ['profile.history', 'Sejarah & identitas'],
        'visi-misi' => ['profile.vision', 'Visi, misi & tujuan'],
        'struktur' => ['profile.structure', 'Struktur organisasi'],
        'fasilitas' => ['profile.facilities', 'Sarana & fasilitas'],
        'prestasi' => ['profile.achievements', 'Prestasi'],
        'mitra' => ['profile.partners', 'Mitra & CSR'],
    ];

    public function profile(string $tab)
    {
        abort_unless(isset(self::PROFILE_TABS[$tab]), 404);

        $data = match ($tab) {
            'struktur' => ['levels' => $this->organization()],
            'fasilitas' => ['facilities' => Facility::published()->orderBy('sort')->orderBy('name')->get()->groupBy('group')],
            'prestasi' => ['achievements' => Achievement::published()->orderByDesc('year')->latest('id')->get()],
            'mitra' => ['partners' => Partner::published()->orderBy('sort')->orderBy('name')->get()],
            default => [],
        };

        return view('public.profile', ['tab' => $tab, 'tabs' => self::PROFILE_TABS, ...$data]);
    }

    /**
     * Bagan struktur organisasi: pegawai aktif yang ditampilkan di website, per tingkat (akun admin sistem tidak termasuk).
     * Hanya nama, jabatan, dan foto publik — tanpa NIP, tanggal lahir, alamat, atau kontak.
     *
     * @return list<array{label: string, people: list<array{name: string, role: string, photo: string|null}>}>
     */
    private function organization(): array
    {
        $employees = $this->websiteStaff()->groupBy(fn (Employee $employee) => $employee->orgLevel());
        $groups = ClassGroup::where('is_active', true)->get();

        $levels = [];
        foreach (Employee::ORG_LEVELS as $level => $label) {
            $people = ($employees[$level] ?? collect())
                ->map(fn (Employee $e) => ['name' => $e->user->name, 'role' => $this->publicRole($e, $groups), 'photo' => $e->public_photo_thumb_url])
                ->values()->all();

            if ($people) {
                $levels[] = ['label' => $label, 'people' => $people];
            }
        }

        return $levels;
    }

    /**
     * Halaman Guru & staf: kepala sekolah, guru (dengan kelompok yang diwalikan), dan tenaga kependidikan.
     * Hanya profil publik — NIP, tanggal lahir, alamat, email, HP, dan status kepegawaian tidak pernah dikirim ke tampilan.
     */
    public function teachers()
    {
        $staff = $this->websiteStaff()->groupBy(fn (Employee $employee) => $employee->orgLevel());
        $groups = ClassGroup::where('is_active', true)->orderBy('age_min')->get();

        $card = function (Employee $employee) use ($groups) {
            $homeroom = $groups->first(fn (ClassGroup $group) => $group->homeroom_teacher_id === $employee->user_id);
            $assisting = $groups->first(fn (ClassGroup $group) => $group->assistant_teacher_id === $employee->user_id);
            $group = $homeroom ?? $assisting;

            return [
                'name' => $employee->user->name,
                'role' => $this->publicRole($employee, $groups),
                'photo' => $employee->public_photo_url,
                'bio' => $employee->public_bio,
                'education' => array_values(array_filter((array) $employee->public_education)),
                'certifications' => array_values(array_filter((array) $employee->public_certifications)),
                'group' => $group ? $group->name.($group->age_range ? ' ('.$group->age_range.')' : '') : null,
                'latest_education' => $employee->education,
            ];
        };

        return view('public.teachers', [
            'leaders' => ($staff['pimpinan'] ?? collect())->map($card)->values(),
            'teachers' => ($staff['pendidik'] ?? collect())->map($card)->values(),
            'supportStaff' => ($staff['tenaga_kependidikan'] ?? collect())->map($card)->values(),
        ]);
    }

    /**
     * Pegawai yang tampil di website, urut tingkat struktur lalu urutan & nama.
     *
     * @return Collection<int, Employee>
     */
    private function websiteStaff()
    {
        return Employee::with('user.roles')->onWebsite()->get()
            ->sortBy(fn (Employee $e) => sprintf('%05d|%s', $e->org_order, $e->user->name))
            ->values();
    }

    /** Jabatan untuk website: "Wali Kelas …" otomatis bagi guru yang mewalikan kelompok, selain itu jabatan di data pegawai. */
    private function publicRole(Employee $employee, $groups = null): string
    {
        $groups ??= ClassGroup::where('is_active', true)->get();
        $homeroom = $groups->first(fn (ClassGroup $group) => $group->homeroom_teacher_id === $employee->user_id);

        return $homeroom && $employee->orgLevel() === 'pendidik'
            ? 'Wali Kelas '.$homeroom->name
            : ($employee->position ?: $employee->user->role_label);
    }

    public function newsShow(Post $post)
    {
        abort_unless($post->is_published && $post->published_at <= now(), 404);

        return view('public.news-show', [
            'post' => $post,
            'related' => Post::published()->whereKeyNot($post->id)->latest('published_at')->take(3)->get(),
        ]);
    }

    public function gallery()
    {
        $photos = GalleryPhoto::where('is_published', true)->latest('taken_at')->latest()->get();

        return view('public.gallery', [
            'albums' => $photos->groupBy('album'),
        ]);
    }

    /** Pertanyaan umum dikelompokkan per topik (urutan topik mengikuti FAQ pertama di topik itu). */
    public function faq()
    {
        return view('public.faq', ['topics' => Faq::orderBy('sort')->get()->groupBy('topic')]);
    }

    public function contact()
    {
        return view('public.contact');
    }

    /** Lokasi: peta besar, alamat, petunjuk arah, dan tautan Google Maps (dari koordinat sekolah bila ada, selain itu alamat). */
    public function location()
    {
        $lat = setting('school_lat');
        $lng = setting('school_lng');
        $destination = is_numeric($lat) && is_numeric($lng) ? $lat.','.$lng : (string) setting('address');

        return view('public.location', [
            'mapsUrl' => 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($destination),
            'directionsUrl' => 'https://www.google.com/maps/dir/?api=1&destination='.rawurlencode($destination),
            'directions' => setting_list('directions'),
        ]);
    }

    public function ppdb()
    {
        return view('public.ppdb', [
            'period' => PpdbPeriod::open() ?? PpdbPeriod::where('is_active', true)->latest('start_date')->first(),
            'faqs' => Faq::orderBy('sort')->take(4)->get(),
        ]);
    }

    /**
     * Program unggulan dari pengaturan: satu baris per program, format "Nama|Deskripsi|ikon" (ikon opsional).
     *
     * @return list<array{name: string, description: string, icon: ?string}>
     */
    private function programList(): array
    {
        return collect(explode("\n", (string) setting('programs')))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->map(fn ($line) => array_pad(array_map('trim', explode('|', $line, 3)), 3, ''))
            ->map(fn ($p) => ['name' => $p[0], 'description' => $p[1], 'icon' => $p[2] !== '' ? $p[2] : null])
            ->values()
            ->all();
    }
}
