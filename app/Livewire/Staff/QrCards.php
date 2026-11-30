<?php

namespace App\Livewire\Staff;

use App\Livewire\Concerns\Toasts;
use App\Models\ActivityLog;
use App\Models\StaffQrCard;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Kartu QR pribadi pegawai (mode cadangan bagi pegawai tanpa smartphone): terbitkan, cabut, cetak */
#[Layout('components.layouts.app')]
#[Title('Kartu QR Pegawai')]
class QrCards extends Component
{
    use Toasts;

    /** @var array<int, string> */
    public array $selected = [];

    public function boot(): void
    {
        Gate::authorize('kelola-kartu-qr');
    }

    public function issue(int $userId): void
    {
        $user = User::attendanceRequired()->findOrFail($userId);
        $hadCard = $user->activeQrCard()->exists();

        $card = StaffQrCard::issueFor($user);
        ActivityLog::record('issued', $user, ['card_id' => $card->id],
            ($hadCard ? 'Menerbitkan ulang' : 'Menerbitkan').' kartu QR presensi '.$user->name);

        $this->toast($hadCard ? 'Kartu baru diterbitkan. Kartu lama tidak berlaku lagi — cetak ulang kartunya.' : 'Kartu QR diterbitkan.');
    }

    public function issueMissing(): void
    {
        $users = User::attendanceRequired()->whereDoesntHave('qrCards', fn ($q) => $q->whereNull('revoked_at'))->get();

        foreach ($users as $user) {
            $card = StaffQrCard::issueFor($user);
            ActivityLog::record('issued', $user, ['card_id' => $card->id], 'Menerbitkan kartu QR presensi '.$user->name);
        }

        $this->toast($users->count().' kartu QR diterbitkan.');
    }

    public function revoke(int $userId): void
    {
        $user = User::findOrFail($userId);
        $card = $user->activeQrCard;
        abort_unless($card !== null, 404);

        $card->revoke();
        ActivityLog::record('revoked', $user, ['card_id' => $card->id], 'Mencabut kartu QR presensi '.$user->name);

        $this->toast('Kartu QR '.$user->name.' dicabut.');
    }

    public function render()
    {
        return view('livewire.staff.qr-cards', [
            'staff' => User::attendanceRequired()->with(['employee', 'activeQrCard'])->orderBy('name')->get(),
        ]);
    }
}
