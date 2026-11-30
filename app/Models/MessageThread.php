<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/** Percakapan pribadi guru kelompok ↔ wali, satu utas per anak. */
class MessageThread extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['last_message_at' => 'datetime'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderBy('created_at')->orderBy('id');
    }

    public function reads(): HasMany
    {
        return $this->hasMany(MessageRead::class);
    }

    /** Peserta: guru utama & pendamping kelompok anak, serta akun wali anak */
    public static function participantsFor(Student $student): Collection
    {
        $student->loadMissing(['classGroup.homeroomTeacher', 'classGroup.assistantTeacher', 'guardians.user']);

        return collect([$student->classGroup?->homeroomTeacher, $student->classGroup?->assistantTeacher])
            ->merge($student->guardians->pluck('user'))
            ->filter(fn ($u) => $u && $u->is_active)
            ->unique('id')
            ->values();
    }

    /** Hanya guru kelompok anak dan wali anak tersebut yang boleh membuka percakapan */
    public static function canAccess(User $user, Student $student): bool
    {
        return match (true) {
            $user->hasRole('guru') => (bool) $student->classGroup?->isTaughtBy($user),
            $user->isParent() => $student->guardians()->where('user_id', $user->id)->exists(),
            default => false,
        };
    }

    public function unreadCountFor(User $user): int
    {
        $lastRead = $this->reads->firstWhere('user_id', $user->id)?->last_read_at;

        return $this->messages()
            ->where('sender_id', '!=', $user->id)
            ->when($lastRead, fn ($q) => $q->where('created_at', '>', $lastRead))
            ->count();
    }

    public function markReadBy(User $user): void
    {
        MessageRead::updateOrCreate(
            ['message_thread_id' => $this->id, 'user_id' => $user->id],
            ['last_read_at' => now()],
        );
    }
}
