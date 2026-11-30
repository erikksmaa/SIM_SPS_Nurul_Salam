<?php

namespace App\Livewire\Portal;

use App\Livewire\Concerns\InteractsWithChild;
use App\Models\Announcement;
use App\Models\DailyActivity;
use App\Models\Event;
use App\Models\Schedule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Portal Orang Tua')]
class Home extends Component
{
    use InteractsWithChild;

    public function render()
    {
        $child = $this->child();

        if (! $child) {
            return view('livewire.portal.no-child');
        }

        $monthAttendance = $child->attendances()->whereMonth('date', now()->month)->whereYear('date', now()->year)->get();

        return view('livewire.portal.home', [
            'child' => $child,
            'today' => $child->attendances()->whereDate('date', today())->first(),
            'note' => $child->dailyNotes()->with('teacher')->first(),
            'attendance' => $monthAttendance->countBy('status'),
            'outstanding' => $child->invoices()->outstanding()->get(),
            'activities' => DailyActivity::where('class_group_id', $child->class_group_id)->where('is_published', true)->latest('date')->take(3)->get(),
            'announcements' => Announcement::visibleTo(auth()->user())->latest('published_at')->take(3)->get(),
            'events' => Event::where('is_public', true)->upcoming()->take(4)->get(),
            'latestObservation' => $child->observations()->with('aspect')->first(),
            'schedule' => Schedule::where('day_of_week', now()->dayOfWeekIso)
                ->where(fn ($q) => $q->where('class_group_id', $child->class_group_id)->orWhereNull('class_group_id'))
                ->orderBy('start_time')->get(),
        ]);
    }
}
