<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\RfmService;
use Carbon\Carbon;
use Illuminate\Console\Command;

// Artisan Command manual/terjadwal: `php artisan rfm:send-vouchers`
// Menyinkronkan & menerbitkan voucher RFM otomatis untuk seluruh pelanggan yang memenuhi kriteria segmen.
class SendRfmVouchersCommand extends Command
{
    protected $signature = 'rfm:send-vouchers';
    protected $description = 'Sinkronisasi voucher RFM otomatis dan kirim notifikasi email ke pelanggan yang memenuhi kriteria segmen';

    public function handle(RfmService $rfmService): int
    {
        $now = Carbon::now('Asia/Jakarta');
        $this->info("Memulai sinkronisasi voucher RFM pelanggan pada {$now->toDateTimeString()}...");

        $customers = User::where('is_admin', false)->get();
        $issuedCount = 0;
        $emailedCount = 0;

        foreach ($customers as $customer) {
            $existingActive = $customer->vouchers()
                ->where('is_used', false)
                ->where('valid_until', '>=', $now)
                ->exists();

            $voucher = $rfmService->syncCustomerVoucher($customer, $now);

            if ($voucher && !$existingActive) {
                $issuedCount++;
                if ($customer->email) {
                    $emailedCount++;
                }
            }
        }

        $this->info("Sinkronisasi selesai! {$issuedCount} voucher diterbitkan, {$emailedCount} email notifikasi dikirimkan.");

        return Command::SUCCESS;
    }
}
