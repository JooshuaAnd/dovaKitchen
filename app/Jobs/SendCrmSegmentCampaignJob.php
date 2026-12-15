<?php

namespace App\Jobs;

use App\Mail\CrmCampaignMail;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherTemplate;
use App\Services\RfmService;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

// Queue Job Asinkron (dipanggil oleh CrmCampaignController & RfmService):
// Berjalan di background worker (php artisan queue:work) agar pengiriman email massal tidak membuat browser admin loading lama.
// Tugasnya: personalisasi placeholder pesan, terbitkan voucher aktif milik segmen jika belum punya, lalu kirim CrmCampaignMail.
class SendCrmSegmentCampaignJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $userId;
    public string $segment;
    public string $greetingTitle;
    public string $crmMessage;

    /**
     * Create a new job instance.
     */
    public function __construct(int $userId, string $segment, string $greetingTitle, string $crmMessage)
    {
        $this->userId = $userId;
        $this->segment = $segment;
        $this->greetingTitle = $greetingTitle;
        $this->crmMessage = $crmMessage;
    }

    /**
     * Execute the job in background queue worker.
     */
    public function handle(RfmService $rfmService): void
    {
        $user = User::find($this->userId);
        if (!$user || empty($user->email)) {
            return;
        }

        $now = Carbon::now('Asia/Jakarta');
        $rfmData = $rfmService->analyzeSingleUser($user, $now);

        $recencyDays = $rfmData['recency_days'] ?? null;
        $frequency = $rfmData['frequency_paid_orders'] ?? 0;
        $monetary = $rfmData['monetary_total_spent'] ?? 0;

        // Replace placeholders with real customer metrics
        $replacements = [
            '{nama}' => $user->name,
            '{name}' => $user->name,
            '{hari_terakhir}' => $recencyDays !== null ? (string)$recencyDays : 'beberapa',
            '{recency_days}' => $recencyDays !== null ? (string)$recencyDays : 'beberapa',
            '{jumlah_pesan}' => (string)max(1, $frequency),
            '{frequency}' => (string)max(1, $frequency),
        ];

        $finalTitle = str_replace(array_keys($replacements), array_values($replacements), $this->greetingTitle);
        $finalMessage = str_replace(array_keys($replacements), array_values($replacements), $this->crmMessage);

        // Auto-issue single-use vouchers for ALL active templates attached to this segment
        $templates = VoucherTemplate::where('rfm_segment', $this->segment)
            ->where('valid_until', '>=', $now)
            ->get();

        foreach ($templates as $template) {
            $alreadyHasThisTemplate = Voucher::where('user_id', $user->id)
                ->where('title', $template->title)
                ->where('is_used', false)
                ->where('valid_until', '>=', $now)
                ->exists();

            if (!$alreadyHasThisTemplate) {
                $prefix = $template->code_prefix ?: 'PROMO';
                do {
                    $code = $prefix . '-' . $user->id . '-' . Str::upper(Str::random(6));
                } while (Voucher::where('code', $code)->exists());

                Voucher::create([
                    'user_id' => $user->id,
                    'code' => $code,
                    'title' => $template->title,
                    'rfm_segment' => $this->segment,
                    'discount_type' => $template->discount_type,
                    'discount_value' => $template->discount_value,
                    'min_purchase' => $template->min_purchase,
                    'valid_until' => $template->valid_until,
                    'notes' => $template->notes,
                    'is_used' => false,
                ]);
            }
        }

        // Fetch ALL active, unused vouchers for this customer in this segment
        $vouchers = Voucher::where('user_id', $user->id)
            ->where('rfm_segment', $this->segment)
            ->where('is_used', false)
            ->where('valid_until', '>=', $now)
            ->orderBy('min_purchase', 'asc')
            ->get();

        $stats = [
            'recency_days' => $recencyDays,
            'frequency' => $frequency,
            'monetary' => $monetary,
            'segment' => $this->segment,
        ];

        try {
            Mail::to($user->email)->send(new CrmCampaignMail(
                $user,
                $this->segment,
                $finalTitle,
                $finalMessage,
                $vouchers,
                $stats
            ));
            $user->update(['last_crm_email_at' => $now]);
            Log::info("CRM campaign email successfully queued & sent to {$user->email} for segment {$this->segment}");
        } catch (\Throwable $e) {
            Log::error("Failed to send CRM campaign email to {$user->email}: " . $e->getMessage());
        }
    }
}
