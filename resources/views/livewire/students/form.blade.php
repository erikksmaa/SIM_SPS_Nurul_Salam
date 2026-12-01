<div>
    <x-page-header :title="$student ? 'Ubah data '.$student->name : 'Tambah peserta didik'" subtitle="NIS dibuat otomatis bila dikosongkan."
        :back="$student ? route('students.show', $student) : route('students.index')" />

    <form wire:submit="save" class="space-y-6">
        <x-card title="Biodata anak">
            <div class="grid gap-5 md:grid-cols-4">
                <div class="md:row-span-3">
                    <span class="form-label">Foto</span>
                    <label class="flex aspect-square cursor-pointer items-center justify-center overflow-hidden rounded-3xl border-2 border-dashed border-slate-200 bg-slate-50 hover:border-brand-300">
                        @if ($photoPreview = \App\Support\UploadPreview::url($photo))
                            <img src="{{ $photoPreview }}" class="size-full object-cover" alt="">
                        @elseif ($student?->photo_url)
                            <img src="{{ $student->photo_url }}" class="size-full object-cover" alt="">
                        @else
                            <span class="text-center text-sm text-slate-400"><x-icon name="camera" class="mx-auto mb-2 size-7" />Unggah foto</span>
                        @endif
                        <input type="file" wire:model="photo" accept="image/*" class="sr-only">
                    </label>
                    @error('photo')<p class="form-error">{{ $message }}</p>@enderror
                </div>
                <x-input label="Nama lengkap" wire:model="form.name" required class="md:col-span-2" />
                <x-input label="Nama panggilan" wire:model="form.nickname" />
                <x-select label="Jenis kelamin" wire:model="form.gender" :options="['L' => 'Laki-laki', 'P' => 'Perempuan']" placeholder="Pilih" required />
                <x-input label="Tempat lahir" wire:model="form.birth_place" />
                <x-input label="Tanggal lahir" type="date" wire:model="form.birth_date" required />
                <x-select label="Agama" wire:model="form.religion" :options="array_combine(\App\Models\Student::RELIGIONS, \App\Models\Student::RELIGIONS)" />
                <x-input label="Anak ke-" type="number" wire:model="form.child_order" />
                <x-input label="NIK" wire:model="form.nik" maxlength="16" />
                <x-input label="NIS" wire:model="form.nis" placeholder="Otomatis" />
                <x-input label="NISN" wire:model="form.nisn" />
                <x-select label="Kelompok" wire:model="form.class_group_id" :options="$groups" placeholder="Belum ditempatkan" />
                <x-input label="Tanggal masuk" type="date" wire:model="form.enrolled_at" />
                <x-textarea label="Alamat" wire:model="form.address" rows="2" class="md:col-span-3" />
            </div>
        </x-card>

        <x-card title="Kesehatan & kebutuhan khusus" subtitle="Hanya dapat dilihat kepala sekolah, TU, guru kelompok, dan wali">
            <div class="grid gap-5 md:grid-cols-3">
                <x-select label="Golongan darah" wire:model="form.blood_type" :options="['A' => 'A', 'B' => 'B', 'AB' => 'AB', 'O' => 'O']" placeholder="Tidak diketahui" />
                <x-input label="Kontak darurat" wire:model="form.emergency_contact_name" />
                <x-input label="No. kontak darurat" wire:model="form.emergency_contact_phone" />
                <x-textarea label="Alergi" wire:model="form.allergies" rows="2" />
                <x-textarea label="Riwayat penyakit" wire:model="form.medical_history" rows="2" />
                <x-textarea label="Imunisasi" wire:model="form.immunizations" rows="2" />
                <x-textarea label="Kebutuhan khusus" wire:model="form.special_needs" rows="2" />
                <x-textarea label="Catatan makanan & gizi" wire:model="form.dietary_notes" rows="2" />
                <x-checkbox wire:model="form.photo_consent" label="Wali mengizinkan foto/video anak dipublikasikan" description="Mempengaruhi penggunaan foto di galeri & media sosial sekolah" class="self-center" />
            </div>
        </x-card>

        <x-card title="Orang tua & wali">
            <div class="grid gap-6 lg:grid-cols-3">
                @foreach (\App\Models\Guardian::RELATIONS as $relation => $label)
                    <div class="space-y-4 rounded-2xl bg-slate-50/70 p-4">
                        <div class="flex items-center justify-between">
                            <p class="font-display font-semibold">{{ $label }}</p>
                            @if (! ($guardians[$relation]['id'] ?? null) || $createAccount)
                                <label class="flex items-center gap-2 text-xs font-semibold text-slate-600">
                                    <input type="radio" wire:model="accountFor" value="{{ $relation }}" class="accent-brand-700"> Kontak utama
                                </label>
                            @endif
                        </div>
                        <x-input label="Nama" wire:model="guardians.{{ $relation }}.name" />
                        <x-input label="NIK" wire:model="guardians.{{ $relation }}.nik" maxlength="16" />
                        <x-input label="No. HP" wire:model="guardians.{{ $relation }}.phone" />
                        <x-input label="Email" type="email" wire:model="guardians.{{ $relation }}.email" />
                        <x-input label="Pekerjaan" wire:model="guardians.{{ $relation }}.occupation" />
                        <x-input label="Pendidikan terakhir" wire:model="guardians.{{ $relation }}.education" />
                    </div>
                @endforeach
            </div>
            <x-checkbox wire:model="createAccount" class="mt-5" label="Buatkan akun Portal Orang Tua untuk kontak utama"
                description="Jika email sudah terdaftar (misalnya kakaknya sudah bersekolah di sini), anak akan terhubung ke akun yang sama." />
        </x-card>

        <div class="flex justify-end gap-2">
            <x-button variant="secondary" href="{{ $student ? route('students.show', $student) : route('students.index') }}" wire:navigate>Batal</x-button>
            <x-button type="submit" icon="save" wire:target="save">Simpan data</x-button>
        </div>
    </form>
</div>
