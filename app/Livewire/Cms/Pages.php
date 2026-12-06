<?php

namespace App\Livewire\Cms;

use App\Livewire\Concerns\Toasts;
use App\Models\Faq;
use App\Models\Testimonial;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Kelola FAQ dan testimoni orang tua untuk website */
#[Layout('components.layouts.app')]
#[Title('FAQ & Testimoni')]
class Pages extends Component
{
    use Toasts;

    public array $faq = ['topic' => 'Umum', 'question' => '', 'answer' => ''];

    public ?int $faqId = null;

    public array $testi = ['name' => '', 'relation' => '', 'content' => ''];

    public ?int $testiId = null;

    public function editFaq(int $id): void
    {
        $this->faqId = $id;
        $this->faq = Faq::findOrFail($id)->only(['topic', 'question', 'answer']);
    }

    public function saveFaq(): void
    {
        $data = $this->validate(['faq.topic' => 'required|string|max:60', 'faq.question' => 'required|max:255', 'faq.answer' => 'required|max:2000'], [], ['faq.topic' => 'topik', 'faq.question' => 'pertanyaan', 'faq.answer' => 'jawaban'])['faq'];
        $data['topic'] = trim($data['topic']);
        Faq::updateOrCreate(['id' => $this->faqId], $data + ['sort' => $this->faqId ? Faq::find($this->faqId)->sort : Faq::max('sort') + 1]);
        $this->reset(['faq', 'faqId']);
        $this->toast('FAQ disimpan.');
    }

    public function moveFaq(int $id, int $dir): void
    {
        $faqs = Faq::orderBy('sort')->get()->values();
        $i = $faqs->search(fn ($f) => $f->id === $id);
        $j = $i + $dir;
        if ($i === false || ! isset($faqs[$j])) {
            return;
        }
        [$a, $b] = [$faqs[$i], $faqs[$j]];
        [$sa, $sb] = [$a->sort, $b->sort];
        $a->update(['sort' => $sb === $sa ? $sa + $dir : $sb]);
        $b->update(['sort' => $sa]);
    }

    public function deleteFaq(int $id): void
    {
        Faq::findOrFail($id)->delete();
    }

    public function editTesti(int $id): void
    {
        $this->testiId = $id;
        $this->testi = Testimonial::findOrFail($id)->only(['name', 'relation', 'content']);
    }

    public function saveTesti(): void
    {
        $data = $this->validate(['testi.name' => 'required|max:100', 'testi.relation' => 'nullable|max:150', 'testi.content' => 'required|max:1000'], [], ['testi.name' => 'nama', 'testi.content' => 'isi testimoni'])['testi'];
        Testimonial::updateOrCreate(['id' => $this->testiId], $data);
        $this->reset(['testi', 'testiId']);
        $this->toast('Testimoni disimpan.');
    }

    public function toggleTesti(int $id): void
    {
        $t = Testimonial::findOrFail($id);
        $t->update(['is_published' => ! $t->is_published]);
    }

    public function deleteTesti(int $id): void
    {
        Testimonial::findOrFail($id)->delete();
    }

    public function render()
    {
        return view('livewire.cms.pages', [
            'faqs' => Faq::orderBy('sort')->get(),
            'faqTopics' => Faq::query()->distinct()->orderBy('topic')->pluck('topic'),
            'testimonials' => Testimonial::latest()->get(),
        ]);
    }
}
