<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\Toasts;
use App\Models\Setting;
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
            'hero_title' => ['Judul utama beranda', 'input'], 'hero_subtitle' => ['Subjudul beranda', 'textarea'],
            'vision' => ['Visi', 'textarea'], 'mission' => ['Misi (satu per baris)', 'textarea'], 'history' => ['Sejarah singkat', 'textarea'],
            'headmaster_message' => ['Sambutan kepala sekolah', 'textarea'], 'programs' => ['Program (format: Nama|Deskripsi, satu per baris)', 'textarea'],
            'facilities' => ['Fasilitas (satu per baris)', 'textarea'],
        ],
        'kontak' => [
            'phone' => ['Telepon', 'input'], 'whatsapp' => ['WhatsApp (format 628…)', 'input'], 'email' => ['Email', 'input'],
            'opening_hours' => ['Jam layanan', 'input'], 'instagram' => ['URL Instagram', 'input'], 'facebook' => ['URL Facebook', 'input'],
            'youtube' => ['URL YouTube', 'input'], 'maps_embed' => ['URL embed Google Maps', 'textarea'],
        ],
        'keuangan' => [
            'bank_name' => ['Nama bank', 'input'], 'bank_account' => ['Nomor rekening', 'input'], 'bank_holder' => ['Atas nama', 'input'],
            'spp_due_day' => ['Tanggal jatuh tempo SPP (1–28)', 'input'], 'late_after' => ['Batas jam terlambat (HH:MM)', 'input'],
        ],
        'penomoran' => [
            'nis_prefix' => ['Awalan NIS', 'input'], 'invoice_prefix' => ['Awalan nomor tagihan', 'input'], 'receipt_prefix' => ['Awalan nomor kuitansi', 'input'],
            'letter_code' => ['Kode instansi pada nomor surat (mis. SPS-NS)', 'input'], 'backup_keep' => ['Jumlah cadangan otomatis yang disimpan', 'input'],
        ],
    ];

    public function mount(): void
    {
        foreach (self::GROUPS as $fields) {
            foreach (array_keys($fields) as $key) {
                $this->s[$key] = (string) setting($key, '');
            }
        }
    }

    public function save(): void
    {
        $this->validate([
            's.school_name' => 'required|max:80', 's.email' => 'nullable|email', 's.spp_due_day' => 'nullable|integer|between:1,28',
            's.late_after' => 'nullable|date_format:H:i', 'logo' => 'nullable|image|max:1024',
        ], [], ['s.school_name' => 'nama sekolah', 's.spp_due_day' => 'tanggal jatuh tempo']);

        $values = $this->s;
        if ($this->logo) {
            $values['logo'] = $this->logo->store('branding', 'public');
            $this->logo = null;
        }

        Setting::put($values);
        Cache::forget('public.stats');
        $this->toast('Pengaturan disimpan.');
    }

    public function render()
    {
        return view('livewire.admin.settings');
    }
}
