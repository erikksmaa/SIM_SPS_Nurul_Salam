<?php

namespace App\Livewire\Ppdb;

use App\Models\ClassGroup;
use App\Models\FeeType;
use App\Models\Invoice;
use App\Models\PpdbPeriod;
use App\Models\PpdbRegistration;
use App\Models\Student;
use App\Services\MediaService;
use App\Support\Notifier;
use App\Support\Numbering;
use App\Support\UploadPreview;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Formulir PPDB online bertahap (wizard) dengan penyimpanan draf otomatis.
 */
#[Layout('components.layouts.public')]
#[Title('Formulir Pendaftaran')]
class Register extends Component
{
    use WithFileUploads;

    public const DRAFT_KEY = 'ppdb_draft';

    public ?PpdbPeriod $period = null;

    public int $step = 1;

    /** Data formulir (disimpan sebagai draf di sesi browser) */
    public array $form = [
        'child_name' => '', 'child_nickname' => '', 'gender' => '', 'birth_place' => '', 'birth_date' => '',
        'religion' => 'Islam', 'nik' => '', 'child_order' => '', 'address' => '', 'health_notes' => '',
        'preferred_group' => '',
        'father_name' => '', 'father_phone' => '', 'father_occupation' => '',
        'mother_name' => '', 'mother_phone' => '', 'mother_occupation' => '',
        'contact_email' => '', 'contact_phone' => '',
    ];

    public array $files = ['akta' => null, 'kk' => null, 'foto' => null, 'ktp_ortu' => null, 'kia' => null];

    public bool $agree = false;

    public ?array $result = null;

    public function mount(): void
    {
        $this->period = PpdbPeriod::open();

        if ($draft = session(self::DRAFT_KEY)) {
            $this->form = array_merge($this->form, $draft['form'] ?? []);
            $this->step = min((int) ($draft['step'] ?? 1), 3);
        }
    }

    protected function rulesFor(int $step): array
    {
        return match ($step) {
            1 => [
                'form.child_name' => 'required|string|max:120',
                'form.child_nickname' => 'nullable|string|max:40',
                'form.gender' => 'required|in:L,P',
                'form.birth_place' => 'required|string|max:80',
                'form.birth_date' => 'required|date|before:today',
                'form.religion' => 'required|in:'.implode(',', Student::RELIGIONS),
                'form.nik' => 'nullable|digits:16',
                'form.child_order' => 'nullable|integer|min:1|max:15',
                'form.address' => 'required|string|max:500',
                'form.health_notes' => 'nullable|string|max:1000',
                'form.preferred_group' => 'nullable|string|max:60',
            ],
            2 => [
                'form.father_name' => 'required_without:form.mother_name|nullable|string|max:120',
                'form.father_phone' => 'nullable|string|max:30',
                'form.father_occupation' => 'nullable|string|max:80',
                'form.mother_name' => 'required_without:form.father_name|nullable|string|max:120',
                'form.mother_phone' => 'nullable|string|max:30',
                'form.mother_occupation' => 'nullable|string|max:80',
                'form.contact_email' => 'required|email|max:120',
                'form.contact_phone' => 'required|string|min:9|max:30',
            ],
            3 => [
                'files.akta' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048', MediaService::rule()],
                'files.kk' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048', MediaService::rule()],
                'files.foto' => ['required', 'image', 'mimes:'.UploadPreview::BROWSER_IMAGE_MIMES, 'max:2048', MediaService::rule()],
                'files.ktp_ortu' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048', MediaService::rule()],
                'files.kia' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048', MediaService::rule()],
            ],
            default => ['agree' => 'accepted'],
        };
    }

    protected function validationAttributes(): array
    {
        return [
            'form.child_name' => 'nama lengkap anak', 'form.gender' => 'jenis kelamin', 'form.birth_place' => 'tempat lahir',
            'form.birth_date' => 'tanggal lahir', 'form.address' => 'alamat', 'form.nik' => 'NIK anak',
            'form.father_name' => 'nama ayah', 'form.mother_name' => 'nama ibu', 'form.contact_email' => 'email',
            'form.contact_phone' => 'nomor WhatsApp', 'files.akta' => 'akta kelahiran', 'files.kk' => 'kartu keluarga',
            'files.foto' => 'pas foto', 'agree' => 'pernyataan',
        ];
    }

    public function proceed(): void
    {
        $this->step < 4 ? $this->next() : $this->submit();
    }

    public function next(): void
    {
        $this->validate($this->rulesFor($this->step));

        if ($this->step === 1 && ($error = $this->ageError())) {
            $this->addError('form.birth_date', $error);

            return;
        }

        $this->step++;
        session([self::DRAFT_KEY => ['form' => $this->form, 'step' => $this->step]]);
    }

    public function back(): void
    {
        $this->step = max(1, $this->step - 1);
    }

    protected function ageError(): ?string
    {
        if (! $this->period || blank($this->form['birth_date'])) {
            return null;
        }

        // Usia dihitung pada awal tahun ajaran (1 Juli)
        $start = Carbon::create((int) Str::before($this->period->academic_year, '/'), 7, 1);
        $months = (int) Carbon::parse($this->form['birth_date'])->diffInMonths($start);

        if ($months < $this->period->min_age_months || $months > $this->period->max_age_months) {
            return sprintf('Usia anak pada %s adalah %d bulan. Batas usia pendaftaran %d–%d bulan.',
                tanggal($start), $months, $this->period->min_age_months, $this->period->max_age_months);
        }

        return null;
    }

    public function submit(): void
    {
        abort_unless($this->period?->is_open, 403, 'Periode pendaftaran sudah ditutup.');

        foreach ([1, 2, 3, 4] as $step) {
            $this->validate($this->rulesFor($step));
        }

        $registration = DB::transaction(function () {
            $registration = PpdbRegistration::create([
                ...collect($this->form)->map(fn ($v) => $v === '' ? null : $v)->all(),
                'registration_number' => Numbering::registration(),
                'access_code' => Str::upper(Str::random(6)),
                'ppdb_period_id' => $this->period->id,
                'status' => 'submitted',
            ]);

            foreach ($this->files as $type => $file) {
                if ($file) {
                    $registration->documents()->create([
                        'type' => $type,
                        'path' => app(MediaService::class)->store($file, "ppdb/{$registration->id}", 'local', 'document', "files.{$type}"),
                        'original_name' => $file->getClientOriginalName(),
                    ]);
                }
            }

            if ($this->period->registration_fee > 0 && ($fee = FeeType::byCode('PENDAFTARAN'))) {
                Invoice::create([
                    'number' => Numbering::invoice(),
                    'ppdb_registration_id' => $registration->id,
                    'fee_type_id' => $fee->id,
                    'title' => 'Biaya Pendaftaran '.$this->period->name,
                    'amount' => $this->period->registration_fee,
                    'due_date' => now()->addDays(7),
                ]);
            }

            return $registration;
        });

        Notifier::roles(['tu'], 'Pendaftar baru', "{$registration->child_name} mendaftar ({$registration->registration_number}).",
            route('ppdb.registrations.show', $registration), 'user-plus');

        session()->forget(self::DRAFT_KEY);

        $this->result = [
            'number' => $registration->registration_number,
            'code' => $registration->access_code,
            'name' => $registration->child_name,
            'fee' => $this->period->registration_fee,
        ];
    }

    public function render()
    {
        return view('livewire.ppdb.register', [
            'groups' => ClassGroup::where('is_active', true)->orderBy('age_min')->pluck('name', 'name'),
        ]);
    }
}
