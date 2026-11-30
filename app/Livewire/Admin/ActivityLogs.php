<?php

namespace App\Livewire\Admin;

use App\Models\ActivityLog;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Riwayat aktivitas, perubahan data, verifikasi, dan persetujuan */
#[Layout('components.layouts.app')]
#[Title('Audit Aktivitas')]
class ActivityLogs extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $action = '';

    #[Url(as: 'pengguna', except: '')]
    public string $userId = '';

    #[Url(as: 'tanggal', except: '')]
    public string $date = '';

    public ?int $detailId = null;

    public function updated($prop): void
    {
        if ($prop !== 'detailId') {
            $this->resetPage();
        }
    }

    public function render()
    {
        return view('livewire.admin.activity-logs', [
            'logs' => ActivityLog::with('user')
                ->when($this->action, fn ($q) => $q->where('action', $this->action))
                ->when($this->userId, fn ($q) => $q->where('user_id', $this->userId))
                ->when($this->date, fn ($q) => $q->whereDate('created_at', $this->date))
                ->latest()->paginate(30),
            'users' => User::staff()->orderBy('name')->pluck('name', 'id'),
        ]);
    }
}
