<?php

namespace App\Livewire\Students;

use App\Livewire\Concerns\WithDataTable;
use App\Models\ClassGroup;
use App\Models\Student;
use App\Support\Exports\StudentsCsv;
use App\Support\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Data Peserta Didik')]
class Index extends Component
{
    use WithDataTable;

    /** Guru hanya melihat anak di kelompok yang diampu (aturan data yang dikunci di kode). */
    protected function baseQuery(): Builder
    {
        $user = auth()->user();

        return Student::with('classGroup')
            ->when($user->isLimitedToTaughtGroups(), fn ($q) => $q->whereIn('class_group_id', $user->teachingGroups()->pluck('id')));
    }

    protected function filters(): array
    {
        $user = auth()->user();

        return [
            Filter::search('cari', fn (Builder $q, string $term) => $q->search($term)->orWhere('nik', 'like', "%{$term}%"), 'Nama / NIS / NIK...'),
            Filter::select('status', 'Status', Student::STATUSES)->default('aktif'),
            Filter::relation('kelompok', 'Kelompok', 'class_group_id', fn () => ($user->isLimitedToTaughtGroups() ? $user->teachingGroups() : ClassGroup::where('is_active', true))
                ->orderBy('age_min')->pluck('name', 'id')),
            Filter::select('jk', 'Jenis kelamin', ['L' => 'Laki-laki', 'P' => 'Perempuan'], 'gender'),
            Filter::dateRange('masuk', 'Tanggal masuk', 'enrolled_at'),
            Filter::boolean('alergi', 'Punya alergi', fn (Builder $q) => $q->whereNotNull('allergies')->where('allergies', '!=', '')),
        ];
    }

    protected function sortable(): array
    {
        return ['name' => 'Nama', 'nis' => 'NIS', 'usia' => 'Usia', 'enrolled_at' => 'Tanggal masuk', 'created_at' => 'Terbaru ditambahkan'];
    }

    /** Buku induk: urut nama. */
    protected function defaultSort(): array
    {
        return ['name', 'asc'];
    }

    protected function csvExport(): ?array
    {
        return [
            'name' => 'peserta-didik',
            'permission' => 'peserta_didik.ekspor',
            'headers' => StudentsCsv::headers(),
            'rows' => fn () => $this->tableQuery()->with(StudentsCsv::WITH)->lazy()->map(StudentsCsv::row(...)),
        ];
    }

    public function render()
    {
        return view('livewire.students.index', [
            'students' => $this->rows(),
            'genderCounts' => Student::active()->selectRaw('gender, count(*) as total')->groupBy('gender')->pluck('total', 'gender'),
        ]);
    }
}
