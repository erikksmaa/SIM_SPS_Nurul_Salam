<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\FeeType;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\PpdbRegistration;
use App\Models\Student;
use App\Models\StudentGroupHistory;
use App\Models\User;
use App\Support\Notifier;
use App\Support\Numbering;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Alur PPDB: Pendaftaran → Verifikasi TU → Keputusan Kepsek → Daftar ulang → Penempatan → Anak aktif
 */
class PpdbService
{
    public function verify(PpdbRegistration $reg, ?string $interviewAt = null): void
    {
        $reg->update([
            'status' => $interviewAt ? 'interview' : 'verified',
            'interview_at' => $interviewAt,
            'verified_by' => auth()->id(),
            'verified_at' => now(),
            'revision_note' => null,
        ]);

        ActivityLog::record('verified', $reg);

        Notifier::roles(['kepsek'], 'Pendaftar siap diputuskan',
            "{$reg->child_name} ({$reg->registration_number}) telah diverifikasi TU.",
            route('ppdb.registrations.show', $reg), 'clipboard-check');
    }

    public function requestRevision(PpdbRegistration $reg, string $note): void
    {
        $reg->update(['status' => 'revision', 'revision_note' => $note]);
    }

    /** Keputusan kepala sekolah. Jika diterima, tagihan daftar ulang diterbitkan otomatis. */
    public function decide(PpdbRegistration $reg, string $decision, ?string $note = null): void
    {
        DB::transaction(function () use ($reg, $decision, $note) {
            $reg->update([
                'status' => $decision,
                'decision_note' => $note,
                'decided_by' => auth()->id(),
                'decided_at' => now(),
            ]);

            if ($decision === 'accepted') {
                $this->issueReenrollmentInvoice($reg);
            }
        });

        ActivityLog::record($decision === 'rejected' ? 'rejected' : 'approved', $reg);

        Notifier::roles(['tu'], 'Keputusan PPDB',
            "{$reg->child_name}: {$reg->fresh()->status_label}.",
            route('ppdb.registrations.show', $reg), 'clipboard-check');
    }

    public function issueReenrollmentInvoice(PpdbRegistration $reg): ?Invoice
    {
        $amount = (int) $reg->period->reenrollment_fee;
        $feeType = FeeType::byCode('DAFTAR_ULANG');

        if ($amount <= 0 || ! $feeType || $reg->invoices()->where('fee_type_id', $feeType->id)->exists()) {
            return null;
        }

        $invoice = Invoice::create([
            'number' => Numbering::invoice(),
            'ppdb_registration_id' => $reg->id,
            'fee_type_id' => $feeType->id,
            'title' => 'Daftar Ulang '.$reg->period->academic_year,
            'amount' => $amount,
            'due_date' => now()->addDays(14),
            'created_by' => auth()->id(),
        ]);

        Notifier::roles(['bendahara'], 'Tagihan daftar ulang terbit',
            "Tagihan {$invoice->number} untuk {$reg->child_name} sebesar ".rupiah($amount).'.',
            route('finance.invoices'), 'receipt');

        return $invoice;
    }

    /**
     * Konversi pendaftar menjadi peserta didik aktif tanpa input ulang data.
     * Membuat: data anak, data ayah/ibu, akun wali (login), penempatan kelompok.
     *
     * @return array{student: Student, user: User, password: ?string}
     */
    public function convert(PpdbRegistration $reg, ?int $classGroupId = null): array
    {
        return DB::transaction(function () use ($reg, $classGroupId) {
            $student = Student::create([
                'nis' => Numbering::nis(),
                'nik' => $reg->nik,
                'name' => $reg->child_name,
                'nickname' => $reg->child_nickname,
                'gender' => $reg->gender,
                'birth_place' => $reg->birth_place,
                'birth_date' => $reg->birth_date,
                'religion' => $reg->religion,
                'child_order' => $reg->child_order,
                'address' => $reg->address,
                'medical_history' => $reg->health_notes,
                'class_group_id' => $classGroupId,
                'status' => 'aktif',
                'enrolled_at' => today(),
                'emergency_contact_name' => $reg->mother_name ?: $reg->father_name,
                'emergency_contact_phone' => $reg->contact_phone,
                'ppdb_registration_id' => $reg->id,
            ]);

            // Akun wali: gunakan akun yang sudah ada (kakak sudah sekolah di sini) bila email sama
            $password = null;
            $user = User::where('email', $reg->contact_email)->first();

            if (! $user) {
                $password = Str::password(10, symbols: false);
                $user = User::create([
                    'name' => $reg->mother_name ?: ($reg->father_name ?: 'Wali '.$reg->child_name),
                    'email' => $reg->contact_email,
                    'phone' => $reg->contact_phone,
                    'password' => Hash::make($password),
                    'is_active' => true,
                ]);
                $user->assignRole('wali');
            }

            // Kasus saudara kandung: akun wali sudah ada → pakai data ayah/ibu yang sudah tercatat
            if ($user->guardian) {
                $siblingGuardianIds = Guardian::whereHas('students', fn ($q) => $q
                    ->whereHas('guardians', fn ($g) => $g->where('guardians.id', $user->guardian->id)))
                    ->pluck('id')->push($user->guardian->id)->unique();

                foreach ($siblingGuardianIds as $gid) {
                    $student->guardians()->attach($gid, ['is_primary' => $gid === $user->guardian->id]);
                }
            }

            $parents = $user->guardian ? [] : [
                ['ayah', $reg->father_name, $reg->father_phone, $reg->father_occupation],
                ['ibu', $reg->mother_name, $reg->mother_phone, $reg->mother_occupation],
            ];

            $linkedUser = false;
            foreach ($parents as [$relation, $name, $phone, $job]) {
                if (blank($name)) {
                    continue;
                }

                // Hubungkan akun login ke data ibu (atau ayah jika ibu kosong)
                $isAccountOwner = ! $linkedUser && ($relation === 'ibu' || blank($reg->mother_name));

                $guardian = Guardian::create([
                    'user_id' => $isAccountOwner ? $user->id : null,
                    'name' => $name,
                    'relation' => $relation,
                    'phone' => $phone,
                    'email' => $isAccountOwner ? $reg->contact_email : null,
                    'occupation' => $job,
                    'address' => $reg->address,
                ]);

                $student->guardians()->attach($guardian->id, ['is_primary' => $isAccountOwner]);
                $linkedUser = $linkedUser || $isAccountOwner;
            }

            if ($classGroupId) {
                StudentGroupHistory::create([
                    'student_id' => $student->id,
                    'class_group_id' => $classGroupId,
                    'academic_year_id' => AcademicYear::current()?->id,
                    'started_at' => today(),
                    'note' => 'Penempatan awal dari PPDB',
                ]);
            }

            // Tagihan PPDB dipindahkan ke data anak agar riwayat pembayaran menyatu
            $reg->invoices()->update(['student_id' => $student->id]);

            $reg->update(['status' => 'converted', 'student_id' => $student->id]);

            return compact('student', 'user', 'password');
        });
    }
}
