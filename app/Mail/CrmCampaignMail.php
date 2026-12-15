<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

// Mailable Email Kampanye CRM (dipanggil oleh SendCrmSegmentCampaignJob):
// Merender template Blade 'resources/views/emails/crm-campaign.blade.php' lengkap dengan signed Magic Login URL.
class CrmCampaignMail extends Mailable
{
    use Queueable, SerializesModels;

    public User $user;
    public string $segment;
    public string $greetingTitle;
    public string $crmMessage;
    public $vouchers;
    public array $stats;
    public string $magicLoginUrl;

    public function __construct(
        User $user,
        string $segment,
        string $greetingTitle,
        string $crmMessage,
        $vouchers = [],
        array $stats = []
    ) {
        $this->user = $user;
        $this->segment = $segment;
        $this->greetingTitle = $greetingTitle;
        $this->crmMessage = $crmMessage;
        $this->vouchers = $vouchers;
        $this->stats = $stats;

        $baseUrl = $this->resolveBaseUrl();
        URL::forceRootUrl($baseUrl);
        URL::forceScheme(str_starts_with($baseUrl, 'https') ? 'https' : 'http');

        // Generate magic link login to catalog
        $this->magicLoginUrl = URL::temporarySignedRoute(
            'customer-access.magic-login',
            now()->addDays(14)->endOfDay(),
            [
                'user' => $user->id,
            ]
        );
    }

    protected function resolveBaseUrl(): string
    {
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

        if (!app()->runningInConsole() && request() && request()->getHost() && !in_array(request()->getHost(), ['localhost', '127.0.0.1'])) {
            return request()->schemeAndHttpHost();
        }

        return rtrim(config('app.url'), '/');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "✨ {$this->user->name}, {$this->greetingTitle} - Dova Kitchen",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.crm-campaign',
        );
    }
}
