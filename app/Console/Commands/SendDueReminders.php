<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Notifications\SystemNotification;
use Illuminate\Console\Command;

class SendDueReminders extends Command
{
    protected $signature = 'sps:pengingat-tagihan {--hari=3 : Kirim pengingat H-n sebelum jatuh tempo}';

    protected $description = 'Mengirim pengingat jatuh tempo tagihan ke akun wali';

    public function handle(): int
    {
        $target = today()->addDays((int) $this->option('hari'));

        $invoices = Invoice::with('student.guardians.user')
            ->outstanding()
            ->whereDate('due_date', $target)
            ->whereNotNull('student_id')
            ->get();

        $sent = 0;
        foreach ($invoices as $invoice) {
            $users = $invoice->student->guardians->pluck('user')->filter();

            foreach ($users as $user) {
                $user->notify(new SystemNotification(
                    'Pengingat jatuh tempo',
                    "{$invoice->title} untuk {$invoice->student->name} sebesar ".rupiah($invoice->remaining).' jatuh tempo '.tanggal($invoice->due_date).'.',
                    route('parent.bills'),
                    'calendar-clock',
                    mail: true,
                ));
                $sent++;
            }
        }

        $this->info("{$sent} pengingat terkirim.");

        return self::SUCCESS;
    }
}
