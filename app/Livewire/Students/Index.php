<?php

namespace App\Livewire\Students;

use App\Models\ClassGroup;
use App\Models\Student;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('Data Peserta Didik')]
class Index extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(as: 'kelompok', except: '')]
    public string $group = '';

    #[Url(except: 'aktif')]
    public string $status = 'aktif';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $user = auth()->user();

        $query = Student::with('classGroup')
            ->search($this->search)
            ->when($this->group, fn ($q) => $q->where('class_group_id', $this->group))
            ->when($this->status, fn ($q) => $q->where('status', $this->status))
            // Guru hanya melihat anak di kelompok yang diampu
            ->when($user->hasRole('guru'), fn ($q) => $q->whereIn('class_group_id', $user->teachingGroups()->pluck('id')))
            ->orderBy('name');

        return view('livewire.students.index', [
            'students' => $query->paginate(20),
            'groups' => ClassGroup::where('is_active', true)->orderBy('age_min')->pluck('name', 'id'),
            'genderCounts' => Student::active()->selectRaw('gender, count(*) as total')->groupBy('gender')->pluck('total', 'gender'),
        ]);
    }
}
