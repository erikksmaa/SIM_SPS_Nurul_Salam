<x-layouts.public title="Profil Sekolah">
    @include('public.partials.page-hero', ['heading' => 'Mengenal '.setting('school_name'), 'lead' => 'Sekolah pertama yang hangat bagi anak-anak Sidodadi dan sekitarnya sejak '.setting('founded_year').'.'])

    <section class="py-16">
        <div class="mx-auto grid max-w-7xl gap-12 px-4 sm:px-6 lg:grid-cols-[1.3fr_1fr] lg:px-8">
            <div>
                <h2 class="font-display text-2xl font-semibold text-brand-900">Sejarah singkat</h2>
                <p class="prose-sps mt-4">{{ setting('history') }}</p>

                <h2 class="mt-12 font-display text-2xl font-semibold text-brand-900">Visi</h2>
                <p class="mt-4 max-w-[60ch] font-display text-2xl leading-snug text-brand-700">“{{ setting('vision') }}”</p>

                <h2 class="mt-12 font-display text-2xl font-semibold text-brand-900">Misi</h2>
                <ol class="mt-5 space-y-4">
                    @foreach (array_filter(explode("\n", (string) setting('mission'))) as $i => $mission)
                        <li class="flex gap-4">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-mentari-soft font-display font-semibold text-amber-800">{{ $i + 1 }}</span>
                            <span class="pt-1 text-slate-700">{{ $mission }}</span>
                        </li>
                    @endforeach
                </ol>
            </div>

            <aside class="space-y-6">
                <div class="rounded-[2rem] bg-brand-700 p-7 text-white">
                    <p class="text-sm text-brand-100">Sambutan Kepala Sekolah</p>
                    <p class="mt-4 leading-relaxed text-brand-50">{{ setting('headmaster_message') }}</p>
                    <p class="mt-6 font-display text-lg font-semibold">{{ setting('headmaster_name') }}</p>
                </div>
                <dl class="grid grid-cols-2 gap-4 rounded-[2rem] p-6 ring-1 ring-slate-100">
                    <x-info label="NPSN">{{ setting('npsn') }}</x-info>
                    <x-info label="Bentuk">SPS</x-info>
                    <x-info label="Jalur / status">{{ setting('status') }}</x-info>
                    <x-info label="Berdiri">{{ setting('founded_year') }}</x-info>
                    <x-info label="Alamat" class="col-span-2">{{ setting('address') }}</x-info>
                </dl>
            </aside>
        </div>
    </section>

    <section class="border-t border-slate-100 py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <h2 class="font-display text-2xl font-semibold text-brand-900">Pendidik & tenaga kependidikan</h2>
            <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($teachers as $teacher)
                    <div class="rounded-[1.75rem] p-5 text-center ring-1 ring-slate-100">
                        <x-avatar :name="$teacher->user->name" :src="$teacher->user->avatar_url" size="size-20 text-xl" class="mx-auto" />
                        <p class="mt-4 font-semibold text-tinta">{{ $teacher->user->name }}</p>
                        <p class="text-sm text-slate-500">{{ $teacher->position }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
</x-layouts.public>
