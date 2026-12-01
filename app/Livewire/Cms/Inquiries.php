<?php

namespace App\Livewire\Cms;

use App\Livewire\Concerns\Toasts;
use App\Livewire\Concerns\WithDataTable;
use App\Models\Inquiry;
use App\Support\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Pertanyaan dari calon orang tua / pengunjung website */
#[Layout('components.layouts.app')]
#[Title('Pesan Masuk')]
class Inquiries extends Component
{
    use Toasts, WithDataTable;

    public array $replies = [];

    public function markReplied(int $id): void
    {
        Inquiry::findOrFail($id)->update(['status' => 'dibalas', 'reply' => $this->replies[$id] ?? null]);
        $this->toast('Ditandai sudah dibalas.');
    }

    protected function baseQuery(): Builder
    {
        return Inquiry::query();
    }

    protected function filters(): array
    {
        return [
            Filter::search('cari', ['name', 'subject', 'message', 'phone', 'email'], 'Cari nama / isi pesan...'),
            Filter::select('status', 'Status', ['baru' => 'Baru', 'dibaca' => 'Dibaca', 'dibalas' => 'Dibalas']),
            Filter::dateRange('tanggal', 'Tanggal masuk', 'created_at'),
        ];
    }

    protected function sortable(): array
    {
        return ['prioritas' => 'Belum dibalas dulu', 'created_at' => 'Waktu masuk', 'name' => 'Nama pengirim'];
    }

    /** Pesan yang belum dibalas selalu di atas, lalu yang terbaru. */
    protected function defaultSort(): array
    {
        return ['prioritas', 'asc'];
    }

    protected function applySort(Builder $query, string $column, string $direction): void
    {
        if ($column === 'prioritas') {
            $query->orderByRaw("status = 'dibalas' ".($direction === 'asc' ? 'asc' : 'desc'))->latest()->orderByDesc('id');

            return;
        }

        $query->orderBy($column, $direction)->orderBy('id', $direction);
    }

    public function render()
    {
        return view('livewire.cms.inquiries', ['inquiries' => $this->rows()]);
    }
}
