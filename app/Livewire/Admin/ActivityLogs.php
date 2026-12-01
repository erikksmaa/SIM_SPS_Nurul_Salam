<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\WithDataTable;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Riwayat aktivitas, perubahan data, verifikasi, dan persetujuan */
#[Layout('components.layouts.app')]
#[Title('Audit Aktivitas')]
class ActivityLogs extends Component
{
    use WithDataTable;

    public ?int $detailId = null;

    protected function baseQuery(): Builder
    {
        return ActivityLog::with('user');
    }

    protected function filters(): array
    {
        return [
            Filter::search('cari', ['description', 'ip_address'], 'Cari keterangan / IP...'),
            Filter::select('aksi', 'Aksi', ActivityLog::ACTION_LABELS, 'action'),
            Filter::relation('pengguna', 'Pengguna', 'user_id', fn () => User::staff()->orderBy('name')->pluck('name', 'id')),
            Filter::select('modul', 'Data', fn () => ActivityLog::whereNotNull('subject_type')->distinct()->orderBy('subject_type')->pluck('subject_type')
                ->mapWithKeys(fn (string $type) => [$type => class_basename($type)]), 'subject_type'),
            Filter::dateRange('tanggal', 'Tanggal', 'created_at'),
        ];
    }

    protected function sortable(): array
    {
        return ['created_at' => 'Waktu'];
    }

    public function render()
    {
        return view('livewire.admin.activity-logs', [
            'logs' => $this->rows(),
        ]);
    }
}
