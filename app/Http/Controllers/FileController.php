<?php

namespace App\Http\Controllers;

use App\Models\Archive;
use App\Models\FeedbackTicket;
use App\Models\Letter;
use App\Models\Message;
use App\Models\MessageThread;
use App\Models\Payment;
use App\Models\PpdbDocument;
use App\Models\StudentLeaveRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Menyajikan berkas pribadi (dokumen PPDB, bukti bayar, surat izin) dari disk privat.
 * Berkas ini tidak bisa dibuka lewat URL publik — hanya pihak berwenang.
 */
class FileController extends Controller
{
    public function __invoke(Request $request, string $type, int $id)
    {
        $user = $request->user();

        [$path, $allowed] = match ($type) {
            'ppdb' => (function () use ($id, $user) {
                $doc = PpdbDocument::findOrFail($id);

                return [$doc->path, $user->can('ppdb.lihat')];
            })(),
            'payment' => (function () use ($id, $user) {
                $payment = Payment::with('invoice.student')->findOrFail($id);
                $isOwner = $user->isParent() && $payment->invoice->student?->isAccessibleBy($user);

                return [$payment->proof_path, $user->can('kas.lihat') || $isOwner];
            })(),
            'leave' => (function () use ($id, $user) {
                $leave = StudentLeaveRequest::with('student')->findOrFail($id);

                return [$leave->attachment, $leave->student->isAccessibleBy($user)];
            })(),
            'letter' => (function () use ($id, $user) {
                $letter = Letter::with('student')->findOrFail($id);
                $isOwner = $user->isParent() && $letter->status === 'issued' && $letter->student?->isAccessibleBy($user);

                return [$letter->attachment, $user->can('surat.kelola') || $user->can('surat.setujui') || $letter->disposed_to === $user->id || $isOwner];
            })(),
            'archive' => (function () use ($id, $user) {
                $archive = Archive::findOrFail($id);

                return [$archive->file_path, $archive->isAccessibleBy($user)];
            })(),
            'message' => (function () use ($id, $user) {
                $message = Message::with('thread.student.classGroup')->findOrFail($id);

                return [$message->attachment, MessageThread::canAccess($user, $message->thread->student)];
            })(),
            'feedback' => (function () use ($id, $user) {
                $ticket = FeedbackTicket::findOrFail($id);

                return [$ticket->attachment, $user->can('pengaduan.lihat')];
            })(),
            default => abort(404),
        };

        abort_unless($allowed && $path && Storage::disk('local')->exists($path), 403);

        return Storage::disk('local')->response($path);
    }
}
