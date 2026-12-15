<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katering Spesial Dova Kitchen</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f8fafc; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1e293b;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #f8fafc; padding: 32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" style="max-width: 580px; background-color: #ffffff; border-radius: 20px; overflow: hidden; box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05); border: 1px solid #e2e8f0;" cellspacing="0" cellpadding="0">
                    
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #059669 0%, #047857 100%); padding: 30px 28px; text-align: center;">
                            <h1 style="margin: 0; font-size: 26px; font-weight: 900; color: #ffffff; letter-spacing: -0.5px;">DOVA KITCHEN</h1>
                            <p style="margin: 6px 0 0 0; font-size: 14px; color: #d1fae5; font-weight: 500;">Katering Harian & Mingguan Lezat & Higienis</p>
                        </td>
                    </tr>

                    <!-- Streak / Activity Badge -->
                    @if(!empty($stats['recency_days']) || !empty($stats['frequency']))
                    <tr>
                        <td style="padding: 20px 28px 0 28px; text-align: center;">
                            <span style="display: inline-block; background-color: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; font-size: 12px; font-weight: 700; padding: 6px 14px; rounded-full; border-radius: 9999px;">
                                @if(!empty($stats['recency_days']))
                                    🔥 Terakhir pesan {{ $stats['recency_days'] }} hari lalu
                                @endif
                                @if(!empty($stats['frequency']) && $stats['frequency'] > 0)
                                    • {{ $stats['frequency'] }}x Pesanan Katering
                                @endif
                            </span>
                        </td>
                    </tr>
                    @endif

                    <!-- Personalized Rayuan CRM Message -->
                    <tr>
                        <td style="padding: 20px 28px 12px 28px;">
                            <h2 style="font-size: 19px; font-weight: 900; color: #0f172a; margin: 0 0 12px 0; line-height: 1.4;">
                                {{ $greetingTitle }}
                            </h2>
                            <p style="font-size: 14px; line-height: 1.6; color: #475569; margin: 0 0 20px 0;">
                                {{ $crmMessage }}
                            </p>
                        </td>
                    </tr>

                    <!-- Multiple Vouchers Section -->
                    @if(!empty($vouchers) && count($vouchers) > 0)
                    <tr>
                        <td style="padding: 0 28px 20px 28px;">
                            <div style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 16px; padding: 18px 20px;">
                                <p style="margin: 0 0 12px 0; font-size: 13px; font-weight: 800; color: #0f172a; text-transform: uppercase; letter-spacing: 0.5px;">
                                    🎁 Benefit Voucher Khusus Untukmu ({{ count($vouchers) }} Voucher):
                                </p>
                                
                                <div style="display: flex; flex-direction: column; gap: 10px;">
                                    @foreach($vouchers as $v)
                                    <div style="background-color: #ffffff; border: 1px solid #cbd5e1; border-left: 4px solid #059669; border-radius: 10px; padding: 12px 14px; margin-bottom: 8px;">
                                        <div style="display: flex; justify-content: space-between; align-items: baseline;">
                                            <strong style="color: #0f172a; font-size: 14px;">{{ $v->title ?? 'Voucher Spesial' }}</strong>
                                            <span style="font-family: monospace; font-size: 13px; font-weight: 800; color: #059669; background-color: #ecfdf5; padding: 2px 8px; border-radius: 6px;">
                                                {{ $v->code }}
                                            </span>
                                        </div>
                                        <div style="font-size: 12px; color: #64748b; margin-top: 4px;">
                                            Diskon: <strong style="color: #0f172a;">{{ $v->discount_type === 'percentage' ? round($v->discount_value) . '%' : 'Rp ' . number_format($v->discount_value, 0, ',', '.') }}</strong>
                                            • Min. Belanja: <strong style="color: #0f172a;">Rp {{ number_format($v->min_purchase, 0, ',', '.') }}</strong>
                                            @if($v->valid_until)
                                                • Berlaku s/d: {{ \Carbon\Carbon::parse($v->valid_until)->format('d M Y') }}
                                            @endif
                                        </div>
                                    </div>
                                    @endforeach
                                </div>
                            </div>
                        </td>
                    </tr>
                    @endif

                    <!-- CTA Button (Magic Login to Catalog) -->
                    <tr>
                        <td style="padding: 10px 28px 30px 28px; text-align: center;">
                            <!-- Bulletproof Magic Link CTA Button -->
                            <table border="0" cellpadding="0" cellspacing="0" role="presentation" style="margin: 0 auto;">
                                <tr>
                                    <td align="center" style="border-radius: 14px; background-color: #059669;">
                                        <a href="{!! $magicLoginUrl !!}" target="_blank" rel="noopener noreferrer" style="background-color: #059669; border: 1px solid #059669; border-radius: 14px; color: #ffffff; display: inline-block; font-size: 15px; font-weight: 800; padding: 16px 36px; text-decoration: none; text-align: center; box-shadow: 0 4px 12px rgba(5, 150, 105, 0.35);">
                                            Pesan Katering Sekarang &rarr;
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <!-- Direct Link Fallback (100% Clickable on All Mail Clients & Mobile) -->
                            <div style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px 16px; margin: 18px 0 0 0; text-align: left;">
                                <p style="margin: 0 0 6px 0; font-size: 11px; color: #64748b; font-weight: 700; text-transform: uppercase;">
                                    💡 Jika tombol di atas tidak dapat diklik di aplikasi email Anda, buka tautan langsung ini:
                                </p>
                                <p style="margin: 0; font-size: 12px; word-break: break-all; line-height: 1.5;">
                                    <a href="{!! $magicLoginUrl !!}" target="_blank" rel="noopener noreferrer" style="color: #059669; font-weight: 700; text-decoration: underline;">
                                        {!! $magicLoginUrl !!}
                                    </a>
                                </p>
                            </div>

                            <p style="margin: 12px 0 0 0; font-size: 12px; color: #94a3b8;">
                                Tautan langsung masuk ke katalog menu Dova Kitchen tanpa perlu login ulang.
                            </p>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color: #f1f5f9; padding: 20px 28px; text-align: center; border-top: 1px solid #e2e8f0;">
                            <p style="margin: 0; font-size: 12px; color: #64748b; font-weight: 500;">
                                Dova Kitchen Catering &bull; Makanan Sehat, Bergizi & Higienis
                            </p>
                            <p style="margin: 4px 0 0 0; font-size: 11px; color: #94a3b8;">
                                Email ini dikirimkan khusus untuk pelanggan setia Dova Kitchen.
                            </p>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>
