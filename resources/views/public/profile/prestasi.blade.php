@if ($achievements->isEmpty())
    <x-site.empty icon="trophy" title="Belum ada prestasi yang ditampilkan" text="Prestasi anak, guru, dan sekolah akan tampil di sini." />
@else
    <x-site.timeline class="max-w-4xl" :items="$achievements->map(fn ($achievement, $index) => [
        'image' => $achievement->photo_thumb_url,
        'icon' => 'trophy',
        'tone' => ['kuning', 'biru', 'hijau', 'jambu'][$index % 4],
        'eyebrow' => $achievement->year.' · '.$achievement->level_label,
        'title' => $achievement->title,
        'subtitle' => $achievement->achiever,
        'text' => $achievement->description,
    ])->all()" />
@endif
