<?php

namespace App\Livewire;

use App\Models\Budget;
use App\Models\DevelopmentReport;
use App\Models\LessonPlan;
use App\Models\Letter;
use App\Models\PpdbRegistration;
use App\Models\StaffLeave;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Pusat persetujuan kepala sekolah: semua antrean di satu halaman */
#[Layout('components.layouts.app')]
#[Title('Pusat Persetujuan')]
class Approvals extends Component
{
    public function render()
    {
        return view('livewire.approvals', [
            'ppdb' => PpdbRegistration::with('period')->whereIn('status', ['verified', 'interview'])->oldest('verified_at')->get(),
            'reports' => DevelopmentReport::with(['student', 'classGroup', 'teacher'])->where('status', 'submitted')->oldest('submitted_at')->get(),
            'leaves' => StaffLeave::with('user')->where('status', 'pending')->where('user_id', '!=', auth()->id())->oldest()->get(),
            'letters' => Letter::outgoing()->with('creator')->where('status', 'submitted')->oldest()->get(),
            'plans' => LessonPlan::with(['classGroup', 'creator'])->where('status', 'submitted')->oldest()->get(),
            'budgets' => Budget::where('status', 'submitted')->oldest()->get(),
        ]);
    }
}
