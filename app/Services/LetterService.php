<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Archive;
use App\Models\Letter;
use App\Support\Notifier;
use App\Support\Numbering;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Alur surat: draf (TU) → diajukan → disahkan kepala sekolah (nomor terbit, terkunci)
 * → otomatis masuk arsip digital → wali pengaju menerima notifikasi.
 */
class LetterService
{
    public function submit(Letter $letter): void
    {
        abort_unless($letter->direction === 'out' && in_array($letter->status, ['draft', 'revision'], true), 422);

        $letter->update(['status' => 'submitted', 'review_note' => null]);

        Notifier::roles(['kepsek'], 'Surat menunggu pengesahan', $letter->type_label.': '.$letter->subject, route('letters.index', ['tab' => 'keluar']), 'stamp');
    }

    public function requestRevision(Letter $letter, string $note): void
    {
        abort_unless($letter->status === 'submitted', 422);

        $letter->update(['status' => 'revision', 'review_note' => $note]);
        ActivityLog::record('rejected', $letter);

        Notifier::users([$letter->creator], 'Surat perlu revisi', $letter->subject.' — '.$note, route('letters.index', ['tab' => 'keluar']), 'pencil');
    }

    public function issue(Letter $letter): void
    {
        abort_unless($letter->status === 'submitted', 422);
        // Pemisahan tugas: pembuat surat tidak mengesahkan suratnya sendiri
        abort_if($letter->created_by === auth()->id(), 403, 'Pembuat surat tidak dapat mengesahkan suratnya sendiri.');

        DB::transaction(function () use ($letter) {
            $letter->update([
                'number' => Numbering::letter(Letter::TYPES[$letter->type]['code'] ?? 'SRT'),
                'status' => 'issued',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);

            $this->archive($letter, 'Surat keluar '.$letter->number);

            $letter->request?->update(['status' => 'done']);
        });

        ActivityLog::record('approved', $letter);
        Notifier::users([$letter->creator], 'Surat disahkan', $letter->number.' · '.$letter->subject, route('letters.index', ['tab' => 'keluar']), 'stamp');

        if ($letter->request) {
            Notifier::users([$letter->request->requester], 'Surat sudah terbit', $letter->type_label.' untuk '.$letter->student?->name.' dapat diunduh di portal.', route('parent.letters'), 'mail-check', true);
        }
    }

    /** Catat surat ke arsip digital (sekali per surat) */
    public function archive(Letter $letter, string $title): Archive
    {
        $file = $letter->attachment;

        return Archive::updateOrCreate(
            ['source_type' => $letter->getMorphClass(), 'source_id' => $letter->id],
            [
                'title' => $title.' — '.$letter->subject,
                'category' => 'surat',
                'description' => $letter->type_label.($letter->counterpart ? ' · '.$letter->counterpart : ''),
                'document_date' => $letter->letter_date,
                'file_path' => $file,
                'file_name' => $file ? basename($file) : null,
                'mime' => $file && Storage::disk('local')->exists($file) ? Storage::disk('local')->mimeType($file) : null,
                'size' => $file && Storage::disk('local')->exists($file) ? Storage::disk('local')->size($file) : 0,
                'access' => 'pimpinan',
                'tags' => $letter->number,
                'uploaded_by' => auth()->id(),
            ],
        );
    }
}
