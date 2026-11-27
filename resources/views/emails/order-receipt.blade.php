<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Pemesanan - Dova Kitchen</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f3f4f6; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1f2937;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #f3f4f6; padding: 32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" style="max-width: 600px; background-color: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05); border: 1px solid #e5e7eb;" cellspacing="0" cellpadding="0">
                    
                    <!-- Header -->
                    <tr>
                        <td style="background-color: #dc2626; padding: 28px 32px; text-align: center;">
                            <h1 style="margin: 0; font-size: 24px; font-weight: 800; color: #ffffff; letter-spacing: -0.5px;">DOVA KITCHEN</h1>
                            <p style="margin: 6px 0 0 0; font-size: 14px; color: #fecaca; font-weight: 500;">Struk Resmi Pembayaran & Pemesanan</p>
                        </td>
                    </tr>

                    <!-- Status Banner -->
                    <tr>
                        <td style="padding: 24px 32px 12px 32px;">
                            @if(($order->payment_status ?? '') === 'paid')
                            <div style="background-color: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 12px; padding: 14px 18px; text-align: center;">
                                <p style="margin: 0; color: #065f46; font-weight: 700; font-size: 15px;">✓ Pembayaran Berhasil Diverifikasi (LUNAS)</p>
                                <p style="margin: 4px 0 0 0; color: #047857; font-size: 13px;">Nota pesanan Anda telah di-ACC oleh admin. Pesanan Anda akan disiapkan sesuai jadwal.</p>
                            </div>
                            @elseif(($order->payment_status ?? '') === 'awaiting_verification')
                            <div style="background-color: #eff6ff; border: 1px solid #bfdbfe; border-radius: 12px; padding: 14px 18px; text-align: center;">
                                <p style="margin: 0; color: #1e40af; font-weight: 700; font-size: 15px;">⏳ Bukti Pembayaran Diterima (Menunggu Verifikasi Admin)</p>
                                <p style="margin: 4px 0 0 0; color: #1d4ed8; font-size: 13px;">Terima kasih! Bukti transfer Anda telah kami terima dan pesanan sedang dalam proses verifikasi admin.</p>
                            </div>
                            @else
                            <div style="background-color: #fffbeb; border: 1px solid #fde68a; border-radius: 12px; padding: 14px 18px; text-align: center;">
                                <p style="margin: 0; color: #92400e; font-weight: 700; font-size: 15px;">⚠️ Menunggu Pembayaran & Bukti Transfer</p>
                                <p style="margin: 4px 0 0 0; color: #b45309; font-size: 13px;">Silakan lakukan transfer ke rekening BCA 8930 1234 5678 a.n Dova Kitchen dan unggah bukti transfer Anda.</p>
                            </div>
                            @endif
                        </td>
                    </tr>

                    <!-- Customer & Order Meta -->
                    <tr>
                        <td style="padding: 12px 32px;">
                            <p style="font-size: 15px; margin: 0 0 16px 0; color: #374151;">
                                Halo <strong>{{ $order->user->name ?? $order->customer_name ?? 'Pelanggan' }}</strong>,
                            </p>
                            <table width="100%" cellspacing="0" cellpadding="0" style="font-size: 13px; color: #4b5563; background-color: #f9fafb; border-radius: 10px; padding: 14px; border: 1px solid #f3f4f6;">
                                <tr>
                                    <td style="padding: 4px 0; width: 40%; font-weight: 600;">No. Pesanan:</td>
                                    <td style="padding: 4px 0; font-weight: 700; color: #111827; font-family: monospace; font-size: 14px;">{{ $order->order_code }}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 4px 0; font-weight: 600;">Waktu Pesanan:</td>
                                    <td style="padding: 4px 0; color: #111827;">{{ $order->created_at ? $order->created_at->timezone('Asia/Jakarta')->format('d F Y, H:i') . ' WIB' : '-' }}</td>
                                </tr>
                                @if($order->customer_phone || ($order->user && $order->user->phone))
                                <tr>
                                    <td style="padding: 4px 0; font-weight: 600;">No. WhatsApp:</td>
                                    <td style="padding: 4px 0; color: #111827;">{{ $order->customer_phone ?? $order->user->phone }}</td>
                                </tr>
                                @endif
                            </table>
                        </td>
                    </tr>

                    <!-- Items Table -->
                    <tr>
                        <td style="padding: 12px 32px;">
                            <h3 style="font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px; color: #6b7280; margin: 0 0 12px 0; font-weight: 700;">Rincian Menu</h3>
                            <table width="100%" cellspacing="0" cellpadding="0" style="border-collapse: collapse; font-size: 13px;">
                                <thead>
                                    <tr style="border-bottom: 2px solid #e5e7eb; text-align: left; color: #4b5563;">
                                        <th style="padding: 8px 4px; font-weight: 700;">Menu & Tanggal</th>
                                        <th style="padding: 8px 4px; text-align: center; font-weight: 700;">Porsi</th>
                                        <th style="padding: 8px 4px; text-align: right; font-weight: 700;">Harga</th>
                                        <th style="padding: 8px 4px; text-align: right; font-weight: 700;">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($order->orderItems as $item)
                                    <tr style="border-bottom: 1px solid #f3f4f6;">
                                        <td style="padding: 10px 4px;">
                                            <div style="font-weight: 700; color: #111827;">{{ $item->menu->name ?? 'Menu' }}</div>
                                            @if($item->service_date)
                                                <div style="font-size: 11px; color: #6b7280; margin-top: 2px;">
                                                    Layanan: {{ \Carbon\Carbon::parse($item->service_date)->locale('id')->isoFormat('dddd, D MMMM Y') }}
                                                </div>
                                            @endif
                                        </td>
                                        <td style="padding: 10px 4px; text-align: center; color: #374151;">{{ $item->portion_quantity }}x</td>
                                        <td style="padding: 10px 4px; text-align: right; color: #374151;">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                                        <td style="padding: 10px 4px; text-align: right; font-weight: 600; color: #111827;">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="4" style="padding: 12px; text-align: center; color: #9ca3af;">Tidak ada rincian item.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </td>
                    </tr>

                    <!-- Totals Summary -->
                    <tr>
                        <td style="padding: 8px 32px 24px 32px;">
                            <table width="100%" cellspacing="0" cellpadding="0" style="font-size: 13px; color: #4b5563; border-top: 1px solid #e5e7eb; padding-top: 12px;">
                                <tr>
                                    <td style="padding: 4px 0;">Subtotal:</td>
                                    <td style="padding: 4px 0; text-align: right; font-weight: 600; color: #111827;">
                                        Rp {{ number_format($order->subtotal_amount ?? $order->total_amount, 0, ',', '.') }}
                                    </td>
                                </tr>
                                @if(($order->discount_amount ?? 0) > 0)
                                <tr>
                                    <td style="padding: 4px 0; color: #dc2626; font-weight: 600;">
                                        {{ $order->discount_type ?: 'Potongan Diskon' }}:
                                    </td>
                                    <td style="padding: 4px 0; text-align: right; font-weight: 700; color: #dc2626;">
                                        - Rp {{ number_format($order->discount_amount, 0, ',', '.') }}
                                    </td>
                                </tr>
                                @endif
                                <tr style="border-top: 2px solid #e5e7eb;">
                                    <td style="padding: 10px 0 4px 0; font-size: 15px; font-weight: 800; color: #111827;">TOTAL DIBAYAR:</td>
                                    <td style="padding: 10px 0 4px 0; text-align: right; font-size: 18px; font-weight: 900; color: #dc2626;">
                                        Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color: #f9fafb; padding: 20px 32px; border-top: 1px solid #e5e7eb; text-align: center;">
                            <p style="margin: 0; font-size: 12px; color: #6b7280;">
                                Terima kasih telah mempercayakan kebutuhan catering harian Anda kepada <strong>Dova Kitchen</strong>.
                            </p>
                            <p style="margin: 6px 0 0 0; font-size: 11px; color: #9ca3af;">
                                Email ini dibuat secara otomatis oleh sistem kami sebagai tanda bukti pembayaran yang sah.
                            </p>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>
