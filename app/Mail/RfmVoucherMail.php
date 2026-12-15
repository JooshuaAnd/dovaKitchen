<?php

namespace App\Mail;

use App\Models\User;
use App\Models\Voucher;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

// Mailable Email Notifikasi Voucher RFM (dipanggil oleh VoucherController & RfmService):
// Merender template Blade 'resources/views/emails/rfm-voucher.blade.php' disertai link login otomatis + auto-klaim kode voucher.
class RfmVoucherMail extends Mailable
{
    use Queueable, SerializesModels;

    public User $user;
    public Voucher $voucher;
    public string $magicLoginUrl;
    public ?string $recommendedMenuName;

    public function __construct(User $user, Voucher $voucher, ?string $recommendedMenuName = null)
    {
        $this->user = $user;
        $this->voucher = $voucher;
        $this->recommendedMenuName = $recommendedMenuName;

        $baseUrl = $this->resolveBaseUrl();
        URL::forceRootUrl($baseUrl);
        URL::forceScheme(str_starts_with($baseUrl, 'https') ? 'https' : 'http');

        // Generate signed auto-login URL (magic link) valid until the voucher expiration date
        $expiration = $voucher->valid_until ? $voucher->valid_until->copy()->endOfDay() : now()->addDays(14);
        $this->magicLoginUrl = URL::temporarySignedRoute(
            'customer-access.magic-login',
            $expiration,
            [
                'user' => $user->id,
                'voucher' => $voucher->code,
            ]
        );
    }

    protected function resolveBaseUrl(): string
    {
        // 1. If Cloudflare tunnel is running locally, dynamically detect its active public URL
        try {
            $ctx = stream_context_create(['http' => ['timeout' => 0.4]]);
            $tunnelJson = @file_get_contents('http://127.0.0.1:20241/quicktunnel', false, $ctx);
            if ($tunnelJson) {
                $tunnelData = json_decode($tunnelJson, true);
                if (!empty($tunnelData['hostname'])) {
                    return 'https://' . $tunnelData['hostname'];
                }
            }
        } catch (\Throwable $e) {}

        // 2. If currently in a web request with an external host, use it
        if (!app()->runningInConsole() && request() && request()->getHost() && !in_array(request()->getHost(), ['localhost', '127.0.0.1'])) {
            return request()->schemeAndHttpHost();
        }

        // 3. Fallback to configured APP_URL
        return rtrim(config('app.url'), '/');
    }

    public function envelope(): Envelope
    {
        $discountLabel = $this->voucher->discount_type === 'percentage'
            ? round($this->voucher->discount_value) . '%'
            : 'Rp ' . number_format($this->voucher->discount_value, 0, ',', '.');

        $subject = "🎁 {$this->user->name}, Ada Diskon Spesial {$discountLabel} Buat Kamu di Dova Kitchen!";

        return new Envelope(
            subject: $subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.rfm-voucher',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
