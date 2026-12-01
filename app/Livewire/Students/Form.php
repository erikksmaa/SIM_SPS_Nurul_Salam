<?php

namespace App\Livewire\Students;

use App\Livewire\Concerns\Toasts;
use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\StudentGroupHistory;
use App\Models\User;
use App\Services\MediaService;
use App\Support\Numbering;
use App\Support\UploadPreview;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Tambah / ubah biodata anak beserta data ayah, ibu, dan wali */
#[Layout('components.layouts.app')]
class Form extends Component
{
    use Toasts, WithFileUploads;

    public ?Student $student = null;

    public array $form = [];

    /** ['ayah' => [...], 'ibu' => [...], 'wali' => [...]] */
    public array $guardians = [];

    public string $accountFor = 'ibu';

    public bool $createAccount = true;

    public $photo;

    protected array $studentFields = [
        'nis', 'nisn', 'nik', 'name', 'nickname', 'gender', 'birth_place', 'birth_date', 'religion', 'child_order',
        'address', 'class_group_id', 'enrolled_at', 'blood_type', 'allergies', 'medical_history', 'immunizations',
        'special_needs', 'dietary_notes', 'emergency_contact_name', 'emergency_contact_phone', 'photo_consent',
    ];

    public function mount(?Student $student = null): void
    {
        $this->student = $student?->exists ? $student->load('guardians') : null;

        $this->form = array_fill_keys($this->studentFields, '');
        $this->form['religion'] = 'Islam';
        $this->form['photo_consent'] = false;
        $this->form['enrolled_at'] = today()->toDateString();

        foreach (array_keys(Guardian::RELATIONS) as $relation) {
            $this->guardians[$relation] = ['id' => null, 'name' => '', 'nik' => '', 'phone' => '', 'email' => '', 'occupation' => '', 'education' => ''];
        }

        if ($this->student) {
            foreach ($this->studentFields as $field) {
                $value = $this->student->{$field};
                $this->form[$field] = $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : ($value ?? '');
            }
            foreach ($this->student->guardians as $g) {
                $this->guardians[$g->relation] = $g->only(['id', 'name', 'nik', 'phone', 'email', 'occupation', 'education']);
            }
            $this->createAccount = false;
        }
    }

    public function save(): void
    {
        $id = $this->student?->id;

        $this->validate([
            'form.nis' => ['nullable', 'string', 'max:20', Rule::unique('students', 'nis')->ignore($id)],
            'form.nisn' => 'nullable|string|max:20',
            'form.nik' => 'nullable|digits:16',
            'form.name' => 'required|string|max:120',
            'form.nickname' => 'nullable|string|max:60',
            'form.gender' => 'required|in:L,P',
            'form.birth_place' => 'nullable|string|max:80',
            'form.birth_date' => 'required|date|before:today',
            'form.religion' => 'required|string',
            'form.child_order' => 'nullable|integer|min:1|max:15',
            'form.address' => 'nullable|string|max:500',
            'form.class_group_id' => 'nullable|exists:class_groups,id',
            'form.enrolled_at' => 'nullable|date',
            'form.blood_type' => 'nullable|in:A,B,AB,O',
            'form.emergency_contact_phone' => 'nullable|string|max:30',
            'guardians.*.name' => 'nullable|string|max:120',
            'guardians.*.nik' => 'nullable|digits:16',
            'guardians.*.email' => 'nullable|email|max:120',
            'guardians.ibu.name' => 'required_without_all:guardians.ayah.name,guardians.wali.name',
            'photo' => ['nullable', 'image', 'mimes:'.UploadPreview::BROWSER_IMAGE_MIMES, 'max:2048', MediaService::rule()],
        ], [], [
            'form.name' => 'nama lengkap', 'form.gender' => 'jenis kelamin', 'form.birth_date' => 'tanggal lahir',
            'guardians.ibu.name' => 'nama ibu/ayah/wali', 'guardians.*.email' => 'email wali', 'guardians.*.nik' => 'NIK wali',
        ]);

        if ($this->createAccount && blank($this->guardians[$this->accountFor]['email'] ?? null)) {
            $this->addError("guardians.{$this->accountFor}.email", 'Email wajib diisi untuk membuat akun portal.');

            return;
        }

        $password = null;
        $replacedPhoto = $this->photo ? $this->student?->photo : null;

        $student = DB::transaction(function () use (&$password) {
            $data = collect($this->form)->map(fn ($v) => $v === '' ? null : $v)->all();
            $data['photo_consent'] = (bool) $this->form['photo_consent'];

            if ($this->photo) {
                $data['photo'] = app(MediaService::class)->store($this->photo, 'students', 'public', 'profile', 'photo');
            }

            $isNew = ! $this->student;
            $previousGroup = $this->student?->class_group_id;

            if ($isNew) {
                $data['nis'] = $data['nis'] ?: Numbering::nis();
                $data['status'] = 'aktif';
                $student = Student::create($data);
            } else {
                $student = tap($this->student)->update($data);
            }

            // Riwayat kelompok tercatat otomatis bila kelompok berubah
            if ($student->class_group_id && $student->class_group_id != $previousGroup) {
                StudentGroupHistory::where('student_id', $student->id)->whereNull('ended_at')->update(['ended_at' => today()]);
                StudentGroupHistory::create([
                    'student_id' => $student->id, 'class_group_id' => $student->class_group_id,
                    'academic_year_id' => AcademicYear::current()?->id, 'started_at' => today(),
                ]);
            }

            $sync = [];
            foreach ($this->guardians as $relation => $g) {
                if (blank($g['name'])) {
                    continue;
                }

                $attrs = collect($g)->except('id')->map(fn ($v) => $v === '' ? null : $v)->all();
                $guardian = $g['id'] ? tap(Guardian::find($g['id']))->update($attrs) : Guardian::create($attrs + ['relation' => $relation, 'address' => $student->address]);

                if ($this->createAccount && $relation === $this->accountFor && ! $guardian->user_id) {
                    $user = User::firstWhere('email', $guardian->email);
                    if (! $user) {
                        $password = Str::password(10, symbols: false);
                        $user = User::create(['name' => $guardian->name, 'email' => $guardian->email, 'phone' => $guardian->phone, 'password' => Hash::make($password)]);
                        $user->assignRole('wali');
                    }
                    $guardian->update(['user_id' => $user->id]);
                }

                $sync[$guardian->id] = ['is_primary' => $relation === $this->accountFor];
            }
            $student->guardians()->sync($sync);

            return $student;
        });

        if ($replacedPhoto) {
            app(MediaService::class)->delete($replacedPhoto);
        }

        $this->flashToast($password
            ? "Data disimpan. Akun wali dibuat — kata sandi awal: {$password}"
            : 'Data peserta didik disimpan.');

        $this->redirectRoute('students.show', $student, navigate: true);
    }

    public function render()
    {
        return view('livewire.students.form', [
            'groups' => ClassGroup::where('is_active', true)->orderBy('age_min')->pluck('name', 'id'),
        ])->title($this->student ? 'Ubah '.$this->student->name : 'Tambah Peserta Didik');
    }
}
