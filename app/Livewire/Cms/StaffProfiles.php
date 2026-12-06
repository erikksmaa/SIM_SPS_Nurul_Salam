<?php

namespace App\Livewire\Cms;

use App\Livewire\Concerns\Toasts;
use App\Livewire\Concerns\WithDataTable;
use App\Models\Employee;
use App\Models\User;
use App\Services\MediaService;
use App\Support\Table\Filter;
use App\Support\UploadPreview;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Profil publik pegawai untuk halaman Guru & staf website: foto publik, bio, riwayat pendidikan, sertifikasi.
 * Data kepegawaian internal (NIP, tanggal lahir, alamat, kontak) tidak disentuh dan tidak pernah tampil di website.
 */
#[Layout('components.layouts.app')]
#[Title('Guru & Staf (Website)')]
class StaffProfiles extends Component
{
    use Toasts, WithDataTable, WithFileUploads;

    public bool $showForm = false;

    public ?int $editingId = null;

    /** @var array{public_bio: string, public_education: string, public_certifications: string, remove_photo: bool} */
    public array $form = [];

    public $photo;

    public function edit(int $id): void
    {
        Gate::authorize('profil_sekolah.kelola');
        $this->resetValidation();
        $employee = $this->baseQuery()->findOrFail($id);
        [$this->editingId, $this->photo] = [$id, null];
        $this->form = [
            'public_bio' => (string) $employee->public_bio,
            'public_education' => implode("\n", (array) $employee->public_education),
            'public_certifications' => implode("\n", (array) $employee->public_certifications),
            'remove_photo' => false,
        ];
        $this->showForm = true;
    }

    public function save(MediaService $media): void
    {
        Gate::authorize('profil_sekolah.kelola');
        $this->validate([
            'form.public_bio' => 'nullable|string|max:600',
            'form.public_education' => 'nullable|string|max:2000',
            'form.public_certifications' => 'nullable|string|max:2000',
            'form.remove_photo' => 'boolean',
            'photo' => ['nullable', 'image', 'mimes:'.UploadPreview::BROWSER_IMAGE_MIMES, 'max:4096', MediaService::rule()],
        ], [], ['form.public_bio' => 'bio', 'form.public_education' => 'riwayat pendidikan', 'form.public_certifications' => 'sertifikasi']);

        $employee = $this->baseQuery()->findOrFail($this->editingId);
        $lines = fn (string $text) => array_values(array_filter(array_map('trim', preg_split('/\R/', $text)), 'filled'));
        $previousPhoto = $employee->public_photo;

        $data = [
            'public_bio' => trim($this->form['public_bio']) ?: null,
            'public_education' => $lines($this->form['public_education']) ?: null,
            'public_certifications' => $lines($this->form['public_certifications']) ?: null,
        ];
        if ($this->photo) {
            $data['public_photo'] = $media->store($this->photo, 'staff-public', 'public', 'profile', 'photo');
        } elseif ($this->form['remove_photo']) {
            $data['public_photo'] = null;
        }

        $employee->update($data);
        if (array_key_exists('public_photo', $data) && $previousPhoto) {
            $media->delete($previousPhoto);
        }

        $this->showForm = false;
        $this->toast('Profil publik '.$employee->user->name.' disimpan.');
    }

    /** Pegawai aktif selain akun admin sistem/wali (yang disembunyikan di Struktur tetap tampil di sini). */
    protected function baseQuery(): Builder
    {
        return Employee::with('user.roles')
            ->whereHas('user', fn ($q) => $q->where('is_active', true)->whereHas('roles', fn ($r) => $r->whereNotIn('name', ['admin', 'wali'])));
    }

    protected function filters(): array
    {
        return [
            Filter::search('cari', ['user.name', 'position'], 'Cari nama / jabatan...'),
            Filter::select('tampil', 'Tampil di website', ['1' => 'Ditampilkan', '0' => 'Disembunyikan'], 'show_on_website'),
            Filter::boolean('tanpa_foto', 'Belum ada foto publik', fn (Builder $q) => $q->whereNull('public_photo')),
            Filter::boolean('tanpa_bio', 'Belum ada bio', fn (Builder $q) => $q->where(fn ($q) => $q->whereNull('public_bio')->orWhere('public_bio', ''))),
        ];
    }

    protected function sortable(): array
    {
        return ['nama' => 'Nama', 'org_order' => 'Urutan struktur'];
    }

    protected function defaultSort(): array
    {
        return ['nama', 'asc'];
    }

    protected function applySort(Builder $query, string $column, string $direction): void
    {
        $column === 'nama'
            ? $query->orderBy(User::select('name')->whereColumn('users.id', 'employees.user_id'), $direction)
            : $query->orderBy('employees.org_order', $direction);

        $query->orderBy('employees.id');
    }

    public function render()
    {
        return view('livewire.cms.staff-profiles', [
            'employees' => $this->rows(),
            'editing' => $this->editingId ? Employee::with('user')->find($this->editingId) : null,
            'canManage' => auth()->user()->can('profil_sekolah.kelola'),
        ]);
    }
}
