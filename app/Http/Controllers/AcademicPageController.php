<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\LearningMaterial;
use App\Models\PublicDocument;
use App\Models\SchoolProgram;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Halaman menu Akademik website: kegiatan anak, pembelajaran per kelas, agenda & kalender, dokumen sekolah.
 */
class AcademicPageController extends Controller
{
    public function activities(Request $request)
    {
        $frequency = array_key_exists($request->query('frekuensi'), SchoolProgram::FREQUENCIES) ? $request->query('frekuensi') : 'harian';

        return view('public.academic.activities', [
            'frequency' => $frequency,
            'programs' => SchoolProgram::published()->where('frequency', $frequency)->orderBy('sort')->orderBy('title')->get(),
            'counts' => SchoolProgram::published()->selectRaw('frequency, count(*) as total')->groupBy('frequency')->pluck('total', 'frequency'),
        ]);
    }

    public function learning()
    {
        return view('public.academic.learning', [
            'groups' => ClassGroup::where('is_active', true)->with('homeroomTeacher')->withCount([
                'students' => fn ($q) => $q->where('status', 'aktif'),
                'materials' => fn ($q) => $q->where('visibility', 'publik'),
            ])->orderBy('age_min')->get(),
            'year' => AcademicYear::current(),
        ]);
    }

    public function learningShow(Request $request, ClassGroup $group)
    {
        abort_unless($group->is_active, 404);

        $materials = $group->materials()->public()->orderBy('semester')->orderBy('sort')->orderBy('title')->get();
        $semesters = $materials->pluck('semester')->unique()->sort()->values();
        $semester = (int) $request->query('semester', $semesters->first() ?? 1);
        $type = array_key_exists($request->query('jenis'), LearningMaterial::TYPES) ? $request->query('jenis') : null;

        return view('public.academic.learning-show', [
            'group' => $group->load('homeroomTeacher'),
            'year' => AcademicYear::current(),
            'semesters' => $semesters->isEmpty() ? collect([1]) : $semesters,
            'semester' => $semester,
            'type' => $type,
            'typeCounts' => $materials->where('semester', $semester)->countBy('type'),
            'materials' => $materials->where('semester', $semester)->when($type, fn ($c) => $c->where('type', $type))->values(),
        ]);
    }

    /** Berkas materi di disk privat; visibilitas diperiksa setiap kali diunduh/dipratinjau. */
    public function learningFile(Request $request, LearningMaterial $material)
    {
        abort_unless($material->file_path && $material->isAccessibleBy($request->user()), 403);
        abort_unless(Storage::disk('local')->exists($material->file_path), 404);

        return Storage::disk('local')->response($material->file_path, $material->file_name, [], $request->boolean('unduh') ? 'attachment' : 'inline');
    }

    public function agenda(Request $request)
    {
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('bulan')) ? Carbon::createFromFormat('!Y-m', $request->query('bulan')) : now()->startOfMonth();
        $gridStart = $month->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $month->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $public = Event::with('category')->where('is_public', true);
        $inGrid = (clone $public)->whereBetween('start_at', [$gridStart, $gridEnd->copy()->endOfDay()])->orderBy('start_at')->get();

        return view('public.academic.agenda', [
            'month' => $month,
            'gridStart' => $gridStart,
            'gridEnd' => $gridEnd,
            'byDay' => $inGrid->groupBy(fn (Event $event) => $event->start_at->toDateString()),
            'thisMonth' => $inGrid->filter(fn (Event $event) => $event->start_at->isSameMonth($month))->values(),
            'upcoming' => (clone $public)->where('start_at', '>=', today())->orderBy('start_at')->take(6)->get(),
            'categories' => EventCategory::orderBy('sort')->get(),
        ]);
    }

    public function documents(Request $request)
    {
        $category = in_array($request->query('kategori'), PublicDocument::CATEGORIES, true) ? $request->query('kategori') : null;
        $search = trim((string) $request->query('cari'));

        $documents = PublicDocument::published()
            ->when($category, fn ($q) => $q->where('category', $category))
            ->when($search !== '', fn ($q) => $q->where('title', 'like', '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%'))
            ->orderBy('sort')->orderBy('title')->get();

        return view('public.academic.documents', [
            'grouped' => $documents->groupBy('category')->sortBy(fn ($items, $name) => array_search($name, PublicDocument::CATEGORIES, true)),
            'category' => $category,
            'search' => $search,
            'categories' => PublicDocument::published()->distinct()->pluck('category')->sortBy(fn ($name) => array_search($name, PublicDocument::CATEGORIES, true))->values(),
        ]);
    }

    public function documentDownload(PublicDocument $document)
    {
        abort_unless($document->is_published && Storage::disk('local')->exists($document->file_path), 404);

        $document->increment('download_count');

        return Storage::disk('local')->download($document->file_path, $document->file_name);
    }
}
