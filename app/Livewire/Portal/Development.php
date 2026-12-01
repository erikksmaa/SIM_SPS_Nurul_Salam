<?php

namespace App\Livewire\Portal;

use App\Livewire\Concerns\InteractsWithChild;
use App\Models\DevelopmentAspect;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Perkembangan, portofolio, pertumbuhan, dan laporan semester yang sudah terbit */
#[Layout('components.layouts.app')]
#[Title('Perkembangan Anak')]
class Development extends Component
{
    use InteractsWithChild;

    public function render()
    {
        $child = $this->child();
        abort_unless($child, 404);

        $growth = $child->growthRecords()->get();

        return view('livewire.portal.development', [
            'child' => $child,
            'aspects' => DevelopmentAspect::ordered(),
            'latest' => $child->observations()->with('aspect')->get()->groupBy('development_aspect_id')->map->first(),
            'portfolio' => $child->observations()->where('in_portfolio', true)->whereNotNull('photo')->with('aspect')->take(12)->get(),
            'reports' => $child->reports()->with('academicYear')->where('status', 'published')->latest('published_at')->get(),
            'growth' => $growth,
            'chart' => [
                'type' => 'line',
                'data' => [
                    'labels' => $growth->map(fn ($r) => $r->measured_at->translatedFormat('M y'))->all(),
                    'datasets' => [
                        ['label' => 'Berat (kg)', 'data' => $growth->pluck('weight')->all(), 'borderColor' => '#855836', 'backgroundColor' => '#855836', 'tension' => .35, 'yAxisID' => 'y'],
                        ['label' => 'Tinggi (cm)', 'data' => $growth->pluck('height')->all(), 'borderColor' => '#f5b52e', 'backgroundColor' => '#f5b52e', 'tension' => .35, 'yAxisID' => 'y1'],
                    ],
                ],
                'options' => ['maintainAspectRatio' => false, 'scales' => ['y1' => ['position' => 'right', 'grid' => ['drawOnChartArea' => false]]]],
            ],
        ]);
    }
}
