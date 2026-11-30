<div class="bg-kabut/70 py-12">
    <div class="mx-auto max-w-3xl px-4 sm:px-6">
        @if (! $period)
            <div class="rounded-[2rem] bg-white p-10 ring-1 ring-slate-100">
                <x-empty icon="calendar-x" title="Pendaftaran belum dibuka" text="Saat ini belum ada periode PPDB yang aktif. Pantau informasi terbaru di halaman PPDB atau hubungi sekolah.">
                    <a href="{{ route('contact') }}" class="btn btn-primary rounded-full">Hubungi sekolah</a>
                </x-empty>
            </div>
        @elseif ($result)
            <div class="rounded-[2rem] bg-white p-8 text-center ring-1 ring-slate-100 sm:p-12">
                <span class="mx-auto flex size-16 items-center justify-center rounded-full bg-brand-50 text-brand-600"><x-icon name="party-popper" class="size-8" /></span>
                <h1 class="mt-6 font-display text-3xl font-semibold text-brand-900">Pendaftaran {{ $result['name'] }} terkirim</h1>
                <p class="mt-3 text-slate-600">Simpan nomor pendaftaran dan kode akses di bawah ini untuk memantau status.</p>
                <div class="mx-auto mt-8 grid max-w-md grid-cols-2 gap-3">
                    <div class="rounded-2xl bg-kabut p-4"><p class="text-xs text-slate-500">Nomor pendaftaran</p><p class="mt-1 font-display text-lg font-semibold">{{ $result['number'] }}</p></div>
                    <div class="rounded-2xl bg-mentari-soft p-4"><p class="text-xs text-amber-800">Kode akses</p><p class="mt-1 font-display text-lg font-semibold tracking-widest">{{ $result['code'] }}</p></div>
                </div>
                @if ($result['fee'] > 0)
                    <p class="mx-auto mt-6 max-w-md text-sm text-slate-600">Biaya pendaftaran <strong>{{ rupiah($result['fee']) }}</strong> dapat dibayar tunai di sekolah atau transfer ke {{ setting('bank_name') }} {{ setting('bank_account') }} a.n. {{ setting('bank_holder') }}.</p>
                @endif
                <a href="{{ route('ppdb.status', ['nomor' => $result['number']]) }}" class="btn btn-primary mt-8 rounded-full px-6">Cek status pendaftaran</a>
            </div>
        @else
            <h1 class="font-display text-3xl font-semibold text-brand-900">Formulir pendaftaran</h1>
            <p class="mt-1 text-slate-600">{{ $period->name }} · Data tersimpan otomatis sebagai draf di perangkat ini.</p>

            {{-- Indikator langkah --}}
            @php $steps = ['Data anak', 'Orang tua', 'Dokumen', 'Periksa & kirim']; @endphp
            <ol class="mt-8 grid grid-cols-4 gap-2">
                @foreach ($steps as $i => $label)
                    <li>
                        <div @class(['h-1.5 rounded-full', 'bg-brand-600' => $step > $i, 'bg-slate-200' => $step <= $i])></div>
                        <p @class(['mt-2 text-xs font-semibold sm:text-sm', 'text-brand-700' => $step === $i + 1, 'text-slate-400' => $step !== $i + 1])>{{ $i + 1 }}. {{ $label }}</p>
                    </li>
                @endforeach
            </ol>

            <form wire:submit="proceed" class="mt-6 rounded-[2rem] bg-white p-6 ring-1 ring-slate-100 sm:p-9">
                @if ($step === 1)
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-input label="Nama lengkap anak" wire:model="form.child_name" required class="sm:col-span-2" hint="Sesuai akta kelahiran" />
                        <x-input label="Nama panggilan" wire:model="form.child_nickname" />
                        <x-select label="Jenis kelamin" wire:model="form.gender" :options="['L' => 'Laki-laki', 'P' => 'Perempuan']" placeholder="Pilih" required />
                        <x-input label="Tempat lahir" wire:model="form.birth_place" required />
                        <x-input label="Tanggal lahir" type="date" wire:model="form.birth_date" required />
                        <x-select label="Agama" wire:model="form.religion" :options="array_combine(\App\Models\Student::RELIGIONS, \App\Models\Student::RELIGIONS)" required />
                        <x-input label="Anak ke-" type="number" min="1" wire:model="form.child_order" />
                        <x-input label="NIK anak" wire:model="form.nik" inputmode="numeric" maxlength="16" hint="16 digit, lihat di KK" />
                        <x-select label="Kelompok yang diminati" wire:model="form.preferred_group" :options="$groups" placeholder="Biarkan sekolah menyesuaikan" />
                        <x-textarea label="Alamat tempat tinggal" wire:model="form.address" required class="sm:col-span-2" />
                        <x-textarea label="Catatan kesehatan" wire:model="form.health_notes" class="sm:col-span-2" hint="Alergi, riwayat penyakit, atau kebutuhan khusus yang perlu diketahui guru" />
                    </div>
                @elseif ($step === 2)
                    <div class="grid gap-5 sm:grid-cols-3">
                        <p class="font-display text-lg font-semibold text-tinta sm:col-span-3">Ayah</p>
                        <x-input label="Nama ayah" wire:model="form.father_name" />
                        <x-input label="No. HP ayah" wire:model="form.father_phone" inputmode="tel" />
                        <x-input label="Pekerjaan ayah" wire:model="form.father_occupation" />
                        <p class="mt-3 font-display text-lg font-semibold text-tinta sm:col-span-3">Ibu</p>
                        <x-input label="Nama ibu" wire:model="form.mother_name" />
                        <x-input label="No. HP ibu" wire:model="form.mother_phone" inputmode="tel" />
                        <x-input label="Pekerjaan ibu" wire:model="form.mother_occupation" />
                        <p class="mt-3 font-display text-lg font-semibold text-tinta sm:col-span-3">Kontak utama</p>
                        <x-input label="Email" type="email" wire:model="form.contact_email" required class="sm:col-span-2" hint="Dipakai untuk akun Portal Orang Tua setelah diterima" />
                        <x-input label="Nomor WhatsApp" wire:model="form.contact_phone" inputmode="tel" required />
                    </div>
                @elseif ($step === 3)
                    <x-alert class="mb-6">Unggah foto/scan yang jelas. Format JPG, PNG, atau PDF dengan ukuran maksimal 2 MB per berkas.</x-alert>
                    <div class="grid gap-5 sm:grid-cols-2">
                        @foreach (\App\Models\PpdbRegistration::DOCUMENT_TYPES as $type => $label)
                            <div>
                                <x-file-input :label="$label.(in_array($type, ['akta', 'kk', 'foto']) ? ' *' : ' (opsional)')" wire:model="files.{{ $type }}"
                                    :accept="$type === 'foto' ? 'image/*' : 'image/*,application/pdf'"
                                    :preview="($files[$type] ?? null) && str_starts_with($files[$type]->getMimeType(), 'image/') ? $files[$type]->temporaryUrl() : null" />
                                @if ($files[$type] ?? null)
                                    <p class="mt-1 truncate text-xs text-brand-700">✓ {{ $files[$type]->getClientOriginalName() }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <h2 class="font-display text-xl font-semibold">Periksa kembali data Anda</h2>
                    <dl class="mt-5 grid gap-4 rounded-2xl bg-kabut p-5 sm:grid-cols-2">
                        <x-info label="Nama anak">{{ $form['child_name'] }} @if ($form['child_nickname'])({{ $form['child_nickname'] }})@endif</x-info>
                        <x-info label="Tempat, tanggal lahir">{{ $form['birth_place'] }}, {{ tanggal($form['birth_date']) }}</x-info>
                        <x-info label="Jenis kelamin">{{ $form['gender'] === 'L' ? 'Laki-laki' : 'Perempuan' }}</x-info>
                        <x-info label="Agama">{{ $form['religion'] }}</x-info>
                        <x-info label="Ayah / Ibu">{{ $form['father_name'] ?: '-' }} / {{ $form['mother_name'] ?: '-' }}</x-info>
                        <x-info label="Kontak">{{ $form['contact_phone'] }} · {{ $form['contact_email'] }}</x-info>
                        <x-info label="Alamat" class="sm:col-span-2">{{ $form['address'] }}</x-info>
                        <x-info label="Dokumen" class="sm:col-span-2">{{ collect($files)->filter()->keys()->map(fn ($k) => \App\Models\PpdbRegistration::DOCUMENT_TYPES[$k])->implode(', ') }}</x-info>
                    </dl>
                    <x-checkbox wire:model="agree" class="mt-6" label="Saya menyatakan data yang diisi benar dan bersedia mengikuti ketentuan PPDB SPS Nurul Salam." />
                    @error('agree')<p class="form-error">{{ $message }}</p>@enderror
                @endif

                <div class="mt-8 flex items-center justify-between gap-3 border-t border-slate-100 pt-6">
                    @if ($step > 1)
                        <x-button variant="ghost" icon="arrow-left" wire:click="back">Sebelumnya</x-button>
                    @else
                        <span></span>
                    @endif
                    @if ($step < 4)
                        <x-button type="submit" wire:target="proceed" class="rounded-full px-6">Lanjut <x-icon name="arrow-right" class="size-4" /></x-button>
                    @else
                        <x-button type="submit" icon="send" wire:target="proceed" class="rounded-full px-6">Kirim pendaftaran</x-button>
                    @endif
                </div>
            </form>
        @endif
    </div>
</div>
