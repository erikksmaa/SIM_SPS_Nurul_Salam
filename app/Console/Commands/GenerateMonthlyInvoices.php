<?php

namespace App\Console\Commands;

use App\Services\BillingService;
use Illuminate\Console\Command;

class GenerateMonthlyInvoices extends Command
{
    protected $signature = 'sps:tagihan-bulanan {--periode= : Format YYYY-MM, default bulan ini}';

    protected $description = 'Menerbitkan tagihan SPP bulanan untuk seluruh peserta didik aktif';

    public function handle(BillingService $billing): int
    {
        $count = $billing->generateMonthly($this->option('periode'));

        $this->info("{$count} tagihan SPP berhasil diterbitkan.");

        return self::SUCCESS;
    }
}
