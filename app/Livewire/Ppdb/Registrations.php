<?php

namespace App\Livewire\Ppdb;

use App\Livewire\Concerns\WithDataTable;
use App\Models\PpdbPeriod;
use App\Models\PpdbRegistration;
use App\Support\Exports\PpdbCsv;
use App\Support\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Pendaftar PPDB')]
class Registrations extends Component
{
    use WithDataTable;

    protected function baseQuery(): Builder
    {
        return PpdbRegistration::with('period');
    }

    protected function filters(): array
    {
        return [
            Filter::search('cari', ['child_name', 'registration_number', 'mother_name', 'father_name', 'contact_phone'], 'Nama / nomor / orang tua...'),
            Filter::select('status', 'Status', collect(PpdbRegistration::STATUSES)->map(fn ($status) => $status[0])),
            Filter::relation('periode', 'Periode', 'ppdb_period_id', fn () => PpdbPeriod::latest('start_date')->pluck('name', 'id')),
            Filter::select('jk', 'Jenis kelamin', ['L' => 'Laki-laki', 'P' => 'Perempuan'], 'gender'),
            Filter::age('usia', 'Usia', 'birth_date', range(1, 6)),
            Filter::dateRange('tanggal', 'Tanggal daftar', 'created_at'),
        ];
    }

    protected function sortable(): array
    {
        return ['created_at' => 'Tanggal daftar', 'child_name' => 'Nama', 'usia' => 'Usia'];
    }

    protected function csvExport(): ?array
    {
        return [
            'name' => 'ppdb',
            'permission' => 'ppdb.ekspor',
            'headers' => PpdbCsv::headers(),
            'rows' => fn () => $this->tableQuery()->lazy()->map(PpdbCsv::row(...)),
        ];
    }

    public function render()
    {
        $period = $this->filterValue('periode');

        return view('livewire.ppdb.registrations', [
            'registrations' => $this->rows(),
            'counts' => PpdbRegistration::when($period, fn ($q) => $q->where('ppdb_period_id', $period))
                ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }
}
