<?php

namespace App\Console\Commands;

use App\Services\RfmService;
use Carbon\Carbon;
use Illuminate\Console\Command;

// Artisan Command (dijadwalkan harian di routes/console.php):
// Menjalankan pengiriman kampanye email CRM otomatis mingguan ke pelanggan aktif via RfmService -> Queue Worker.
class SendAutomatedCrmCampaignsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'crm:send-automated-campaigns';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kirim kampanye email CRM & voucher mingguan otomatis ke pelanggan aktif (Pembeli Reguler, Loyal, Big Spender) via queue worker';

    /**
     * Execute the console command.
     */
    public function handle(RfmService $rfmService): int
    {
        $now = Carbon::now('Asia/Jakarta');
        $this->info("Menjalankan kampanye CRM otomatis mingguan pada {$now->toDateTimeString()}...");

        $result = $rfmService->sendWeeklyAutomatedCampaigns($now);

        $this->info("Selesai! Dispatched {$result['dispatched']} email ke queue worker. Dilewati {$result['skipped_active_voucher']} pelanggan karena masih memiliki voucher aktif belum terpakai.");

        return Command::SUCCESS;
    }
}
