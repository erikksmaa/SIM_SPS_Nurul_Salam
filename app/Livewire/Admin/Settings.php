<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\Toasts;
use App\Models\Setting;
use App\Services\MediaService;
use App\Support\UploadPreview;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Identitas sekolah, konten profil website, kontak, pembayaran, dan format penomoran */
#[Layout('components.layouts.app')]
#[Title('Pengaturan Sekolah')]
class Settings extends Component
{
    use Toasts, WithFileUploads;

    public string $tab = 'identitas';

    public array $s = [];

    public $logo;

    public const GROUPS = [
        'identitas' => [
            'school_name' => ['Nama singkat', 'input'], 'school_full_name' => ['Nama lengkap', 'input'], 'npsn' => ['NPSN', 'input'],
            'level' => ['Jenjang / bentuk', 'input'], 'status' => ['Jalur / status', 'input'], 'founded_year' => ['Tahun berdiri', 'input'],
            'address' => ['Alamat', 'textarea'], 'regency' => ['Kota/kabupaten (untuk tanda tangan)', 'input'],
            'headmaster_name' => ['Nama kepala sekolah', 'input'], 'headmaster_nip' => ['NIP kepala sekolah', 'input'],
        ],
        'website' => [
            // Visi, misi, sejarah, sambutan & fasilitas dikelola di Website › Profil sekolah / Sarana & fasilitas
            'hero_title' => ['Judul utama beranda', 'input'], 'hero_subtitle' => ['Subjudul beranda', 'textarea'],
            'hero_slides' => ['Slide tambahan beranda (format: Judul|Subjudul, satu per baris; slide pertama memakai judul & subjudul di atas)', 'textarea'],
            'programs' => ['Program unggulan (format: Nama|Deskripsi|ikon opsional, satu per baris)', 'textarea'],
            'alumni_count' => ['Jumlah alumni (angka di beranda, mis. 350)', 'input'],
        ],
        'kontak' => [
            'phone' => ['Telepon', 'input'], 'whatsapp' => ['WhatsApp (format 628…)', 'input'], 'email' => ['Email', 'input'],
            'opening_hours' => ['Jam layanan', 'input'], 'instagram' => ['URL Instagram', 'input'], 'facebook' => ['URL Facebook', 'input'],
            'youtube' => ['URL YouTube', 'input'], 'tiktok' => ['URL TikTok', 'input'], 'maps_embed' => ['URL embed Google Maps', 'textarea'],
            'directions' => ['Petunjuk arah ke sekolah (satu langkah per baris, tampil di halaman Lokasi)', 'textarea'],
        ],
        'keuangan' => [
            'bank_name' => ['Nama bank', 'input'], 'bank_account' => ['Nomor rekening', 'input'], 'bank_holder' => ['Atas nama', 'input'],
            'spp_due_day' => ['Tanggal jatuh tempo SPP (1–28)', 'input'], 'late_after' => ['Batas jam terlambat (HH:MM)', 'input'],
        ],
        'penomoran' => [
            'nis_prefix' => ['Awalan NIS', 'input'], 'invoice_prefix' => ['Awalan nomor tagihan', 'input'], 'receipt_prefix' => ['Awalan nomor kuitansi', 'input'],
            'letter_code' => ['Kode instansi pada nomor surat (mis. SPS-NS)', 'input'], 'backup_keep' => ['Jumlah cadangan otomatis yang disimpan', 'input'],
        ],
        'presensi_pegawai' => [
            'staff_qr_required' => ['Wajib presensi lewat QR (tombol presensi di dashboard dinonaktifkan)', 'toggle'],
            'staff_morning_recap' => ['Kirim rekap presensi pegawai pukul 09.00 ke kepala sekolah', 'toggle'],
            'staff_qr_ttl' => ['QR kios berganti setiap … detik (15–120)', 'input'],
            'staff_checkout_gap' => ['Jeda minimal presensi pulang setelah datang (menit)', 'input'],
            'staff_geofence' => ['Batas lokasi (geofence) saat memindai QR kios', 'select', ['off' => 'Nonaktif', 'log' => 'Catat lokasi saja', 'reject' => 'Tolak jika di luar radius']],
            'staff_geofence_radius' => ['Radius area sekolah (meter)', 'input'],
            'school_lat' => ['Koordinat sekolah: lintang (latitude)', 'input'],
            'school_lng' => ['Koordinat sekolah: bujur (longitude)', 'input'],
        ],
    ];

    /** Nilai bawaan bila pengaturan belum pernah disimpan */
    public const DEFAULTS = [
        'staff_qr_required' => '1', 'staff_morning_recap' => '1', 'staff_qr_ttl' => '30',
        'staff_checkout_gap' => '15', 'staff_geofence' => 'off', 'staff_geofence_radius' => '150',
    ];

    public function mount(): void
    {
        foreach (self::GROUPS as $fields) {
            foreach (array_keys($fields) as $key) {
                $this->s[$key] = (string) setting($key, self::DEFAULTS[$key] ?? '');
                if ($fields[$key][1] === 'toggle') {
                    $this->s[$key] = $this->s[$key] === '1';
                }
            }
        }
    }

    public function save(): void
    {
        $this->validate([
            's.school_name' => 'required|max:80', 's.email' => 'nullable|email', 's.spp_due_day' => 'nullable|integer|between:1,28',
            's.late_after' => 'nullable|date_format:H:i', 'logo' => ['nullable', 'image', 'mimes:'.UploadPreview::BROWSER_IMAGE_MIMES, 'max:1024', MediaService::rule()],
            's.staff_qr_ttl' => 'required|integer|between:15,120', 's.staff_checkout_gap' => 'required|integer|between:0,240',
            's.staff_geofence' => 'required|in:off,log,reject', 's.staff_geofence_radius' => 'required|integer|between:10,5000',
            's.school_lat' => 'nullable|required_unless:s.staff_geofence,off|numeric|between:-90,90',
            's.school_lng' => 'nullable|required_unless:s.staff_geofence,off|numeric|between:-180,180',
        ], [], [
            's.school_name' => 'nama sekolah', 's.spp_due_day' => 'tanggal jatuh tempo', 's.staff_qr_ttl' => 'durasi QR',
            's.staff_checkout_gap' => 'jeda presensi pulang', 's.staff_geofence_radius' => 'radius', 's.school_lat' => 'lintang sekolah', 's.school_lng' => 'bujur sekolah',
        ]);

        $values = $this->s;
        foreach (self::GROUPS as $fields) {
            foreach ($fields as $key => $field) {
                if ($field[1] === 'toggle') {
                    $values[$key] = filter_var($values[$key] ?? false, FILTER_VALIDATE_BOOLEAN) ? '1' : '0';
                }
            }
        }
        if ($this->logo) {
            $previousLogo = setting('logo');
            $values['logo'] = app(MediaService::class)->store($this->logo, 'branding', 'public', 'logo', 'logo');
            $this->logo = null;
        }

        Setting::put($values);
        if (isset($previousLogo) && $previousLogo !== $values['logo']) {
            app(MediaService::class)->delete($previousLogo);
        }
        Cache::forget('public.stats');
        $this->toast('Pengaturan disimpan.');
    }

    public function render()
    {
        return view('livewire.admin.settings');
    }
}
