<?php

namespace App\Livewire\Concerns;

use App\Models\MessageThread;
use App\Models\Student;
use App\Services\MediaService;
use App\Support\Notifier;

/** Logika bersama pesan pribadi guru ↔ wali (dipakai halaman guru dan portal wali). */
trait HandlesMessages
{
    public string $body = '';

    public $attachment;

    protected function threadFor(Student $student): MessageThread
    {
        abort_unless(MessageThread::canAccess(auth()->user(), $student), 403);

        return MessageThread::firstOrCreate(['student_id' => $student->id]);
    }

    protected function sendTo(Student $student): void
    {
        $this->validate([
            'body' => 'required|string|max:2000',
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096', MediaService::rule()],
        ], [], ['body' => 'pesan']);

        $thread = $this->threadFor($student);
        $thread->messages()->create([
            'sender_id' => auth()->id(),
            'body' => trim($this->body),
            'attachment' => $this->attachment ? app(MediaService::class)->store($this->attachment, 'messages', 'local', 'document', 'attachment') : null,
        ]);
        $thread->update(['last_message_at' => now()]);
        $thread->markReadBy(auth()->user());

        $sender = auth()->user();
        $recipients = MessageThread::participantsFor($student)->reject(fn ($u) => $u->id === $sender->id);
        foreach ($recipients as $recipient) {
            Notifier::users([$recipient], 'Pesan baru dari '.$sender->name, ($student->nickname ?: $student->name).': '.str($this->body)->limit(80),
                $recipient->isParent() ? route('parent.messages') : route('messages.index', ['anak' => $student->id]), 'message-circle');
        }

        $this->reset('body', 'attachment');
    }
}
