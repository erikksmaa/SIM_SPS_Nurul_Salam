<?php

namespace App\Livewire\Cms;

use App\Livewire\Concerns\Toasts;
use App\Livewire\Concerns\WithDataTable;
use App\Models\FeedbackTicket;
use App\Support\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Saran, pengaduan, dan apresiasi dari website. Bawaan hanya kepala sekolah & admin (izin `pengaduan.*`).
 * Tanggapan yang ditulis di sini terlihat oleh pengirim di halaman cek tiket.
 */
#[Layout('components.layouts.app')]
#[Title('Saran & Pengaduan')]
class FeedbackTickets extends Component
{
    use Toasts, WithDataTable;

    /** @var array<int, array{status: string, response: string}> */
    public array $drafts = [];

    public function respond(int $id): void
    {
        abort_unless(auth()->user()->can('pengaduan.kelola'), 403);

        $ticket = FeedbackTicket::findOrFail($id);
        $draft = $this->drafts[$id] ?? [];
        $this->validate([
            "drafts.{$id}.status" => 'required|in:'.implode(',', array_keys(FeedbackTicket::STATUSES)),
            "drafts.{$id}.response" => 'nullable|string|max:3000',
        ], [], ["drafts.{$id}.status" => 'status', "drafts.{$id}.response" => 'tanggapan']);

        $response = trim((string) ($draft['response'] ?? ''));
        $ticket->update([
            'status' => $draft['status'],
            'response' => $response ?: null,
            'responded_at' => $response !== '' && $response !== $ticket->response ? now() : $ticket->responded_at,
            'responded_by' => $response !== '' ? auth()->id() : $ticket->responded_by,
        ]);

        $this->toast('Tanggapan tiket '.$ticket->code.' disimpan.');
    }

    protected function baseQuery(): Builder
    {
        return FeedbackTicket::query()->with('responder');
    }

    protected function filters(): array
    {
        return [
            Filter::search('cari', ['code', 'name', 'message'], 'Cari kode / nama / isi...'),
            Filter::select('jenis', 'Jenis', collect(FeedbackTicket::CATEGORIES)->map(fn ($category) => $category[0])->all(), 'category'),
            Filter::select('status', 'Status', collect(FeedbackTicket::STATUSES)->map(fn ($status) => $status[0])->all()),
            Filter::dateRange('tanggal', 'Tanggal masuk', 'created_at'),
        ];
    }

    protected function sortable(): array
    {
        return ['prioritas' => 'Belum selesai dulu', 'created_at' => 'Waktu masuk'];
    }

    protected function defaultSort(): array
    {
        return ['prioritas', 'asc'];
    }

    protected function applySort(Builder $query, string $column, string $direction): void
    {
        if ($column === 'prioritas') {
            $query->orderByRaw("status = 'selesai' ".($direction === 'asc' ? 'asc' : 'desc'))->latest()->orderByDesc('id');

            return;
        }

        $query->orderBy($column, $direction)->orderBy('id', $direction);
    }

    public function render()
    {
        $tickets = $this->rows();
        foreach ($tickets as $ticket) {
            $this->drafts[$ticket->id] ??= ['status' => $ticket->status, 'response' => (string) $ticket->response];
        }

        return view('livewire.cms.feedback-tickets', [
            'tickets' => $tickets,
            'canManage' => auth()->user()->can('pengaduan.kelola'),
        ]);
    }
}
