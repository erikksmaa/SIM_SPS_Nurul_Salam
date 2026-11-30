<div>
    <x-page-header title="Jam kerja" subtitle="Dipakai untuk menghitung keterlambatan, pulang lebih awal, dan hari kerja. Agenda bertanda libur otomatis tidak dihitung.">
        <x-button icon="plus" wire:click="create">Jadwal baru</x-button>
    </x-page-header>

    <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($schedules as $s)
            <x-card wire:key="ws-{{ $s->id }}">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="font-display text-lg font-semibold">{{ $s->name }}</p>
                        <p class="text-sm text-slate-500">{{ $s->days_label }}</p>
                    </div>
                    @if ($s->is_default)<x-badge color="brand">Default</x-badge>@endif
                </div>
                <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
                    <div><dt class="text-slate-500">Presensi dibuka</dt><dd class="font-semibold">{{ \App\Models\StaffAttendance::clock($s->check_in_start) }}</dd></div>
                    <div><dt class="text-slate-500">Jam masuk</dt><dd class="font-semibold">{{ \App\Models\StaffAttendance::clock($s->check_in_time) }} <span class="font-normal text-slate-500">(+{{ $s->late_tolerance_minutes }} mnt)</span></dd></div>
                    <div><dt class="text-slate-500">Jam pulang</dt><dd class="font-semibold">{{ \App\Models\StaffAttendance::clock($s->check_out_time) }}</dd></div>
                    <div><dt class="text-slate-500">Kerja minimal</dt><dd class="font-semibold">{{ $s->min_work_minutes ? intdiv($s->min_work_minutes, 60).' jam '.($s->min_work_minutes % 60 ? ($s->min_work_minutes % 60).' mnt' : '') : '—' }}</dd></div>
                </dl>
                <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-xs text-slate-500">
                    <span>{{ $s->is_default ? 'Semua pegawai tanpa jadwal khusus' : $s->users_count.' pegawai' }}</span>
                    <span class="flex gap-1">
                        <button type="button" class="btn-icon size-8" wire:click="edit({{ $s->id }})" aria-label="Ubah"><x-icon name="pencil" class="size-4" /></button>
                        @unless ($s->is_default)
                            <button type="button" class="btn-icon size-8 hover:text-rose-600" wire:click="delete({{ $s->id }})" wire:confirm="Hapus jadwal ini? Pegawai terkait kembali memakai jadwal default." aria-label="Hapus"><x-icon name="trash-2" class="size-4" /></button>
                        @endunless
                    </span>
                </div>
            </x-card>
        @endforeach
    </div>

    <x-card title="Jadwal per pegawai" :padding="false" class="mt-6">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Pegawai</th><th>Jabatan</th><th class="w-72">Jam kerja</th></tr></thead>
                <tbody>
                    @foreach ($staff as $u)
                        <tr wire:key="u-{{ $u->id }}">
                            <td class="font-semibold">{{ $u->name }}</td>
                            <td class="text-sm text-slate-600">{{ $u->employee?->position ?? $u->role_label }}</td>
                            <td>
                                <x-select x-on:change="$wire.assign({{ $u->id }}, $event.target.value || null)" aria-label="Jam kerja {{ $u->name }}">
                                    <option value="" @selected(! $u->work_schedule_id)>Default</option>
                                    @foreach ($schedules->where('is_default', false) as $s)
                                        <option value="{{ $s->id }}" @selected($u->work_schedule_id === $s->id)>{{ $s->name }}</option>
                                    @endforeach
                                </x-select>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-card>

    <x-modal wire:model="showForm" :title="$editingId ? 'Ubah jam kerja' : 'Jam kerja baru'" max-width="max-w-xl">
        <form wire:submit="save" id="schedule-form" class="grid gap-4 sm:grid-cols-2">
            <x-input label="Nama jadwal" wire:model="form.name" placeholder="Jam kerja guru" class="sm:col-span-2" required />
            <div class="sm:col-span-2">
                <span class="form-label">Hari kerja</span>
                <div class="flex flex-wrap gap-2">
                    @foreach (\App\Models\WorkSchedule::DAYS as $num => $day)
                        <label class="cursor-pointer">
                            <input type="checkbox" value="{{ $num }}" wire:model="form.days" class="peer sr-only">
                            <span class="inline-flex rounded-full px-3 py-1.5 text-sm font-semibold ring-1 ring-slate-200 peer-checked:bg-brand-700 peer-checked:text-white peer-checked:ring-brand-700">{{ $day }}</span>
                        </label>
                    @endforeach
                </div>
                @error('form.days')<p class="form-error">{{ $message }}</p>@enderror
            </div>
            <x-input label="Presensi datang dibuka" type="time" wire:model="form.check_in_start" hint="Scan sebelum jam ini ditolak" />
            <x-input label="Jam masuk" type="time" wire:model="form.check_in_time" />
            <x-input label="Toleransi terlambat (menit)" type="number" min="0" wire:model="form.late_tolerance_minutes" />
            <x-input label="Jam pulang" type="time" wire:model="form.check_out_time" />
            <x-input label="Masa kerja minimal (menit)" type="number" min="0" wire:model="form.min_work_minutes" hint="0 = tidak dipakai" class="sm:col-span-2" />
            <x-checkbox wire:model="form.is_default" label="Jadikan jadwal default" description="Dipakai semua pegawai yang tidak punya jadwal khusus" class="sm:col-span-2" />
        </form>
        <x-slot:footer><x-button variant="secondary" x-on:click="open = false">Batal</x-button><x-button type="submit" form="schedule-form" wire:target="save">Simpan</x-button></x-slot:footer>
    </x-modal>
</div>
