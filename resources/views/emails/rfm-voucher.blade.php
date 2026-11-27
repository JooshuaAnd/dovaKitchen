<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voucher Spesial Dova Kitchen</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f8fafc; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1e293b;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #f8fafc; padding: 32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" style="max-width: 580px; background-color: #ffffff; border-radius: 20px; overflow: hidden; box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05); border: 1px solid #e2e8f0;" cellspacing="0" cellpadding="0">
                    
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%); padding: 32px 28px; text-align: center;">
                            <h1 style="margin: 0; font-size: 26px; font-weight: 900; color: #ffffff; letter-spacing: -0.5px;">DOVA KITCHEN</h1>
                            <p style="margin: 6px 0 0 0; font-size: 14px; color: #fee2e2; font-weight: 500;">Katering Harian Sehat, Higienis & Lezat</p>
                        </td>
                    </tr>

                    <!-- Notification Style Teaser Card (Ala GoFood) -->
                    <tr>
                        <td style="padding: 24px 28px 8px 28px;">
                            <div style="background-color: #fef3c7; border: 1px solid #fde68a; border-radius: 14px; padding: 14px 18px; text-align: left;">
                                <div style="display: flex; align-items: center; margin-bottom: 4px;">
                                    <span style="font-size: 16px; margin-right: 8px;">📣</span>
                                    <strong style="color: #92400e; font-size: 14px;">Spesial untuk {{ $user->name }}!</strong>
                                </div>
                                <p style="margin: 0; color: #78350f; font-size: 13px; line-height: 1.5;">
                                    Ada promo diskon spesial 
                                    <strong>{{ $voucher->discount_type === 'percentage' ? round($voucher->discount_value) . '%' : 'Rp ' . number_format($voucher->discount_value, 0, ',', '.') }}</strong> 
                                    siap kamu pakai untuk pesanan katering berikutnya! 👉
                                </p>
                            </div>
                        </td>
                    </tr>

                    <!-- Body Content -->
                    <tr>
                        <td style="padding: 16px 28px 24px 28px;">
                            <p style="font-size: 16px; margin: 0 0 12px 0; color: #0f172a; font-weight: 700;">
                                Halo, {{ $user->name }}! 👋
                            </p>

                            <p style="font-size: 14px; line-height: 1.6; color: #475569; margin: 0 0 16px 0;">
                                @if($voucher->rfm_segment === 'Pelanggan Baru')
                                    Selamat bergabung di Dova Kitchen! Kami telah menyiapkan <strong>Diskon Sambutan Pelanggan Baru</strong> agar Anda dapat menikmati menu katering lezat, sehat, dan bebas ribet.
                                @elseif($voucher->rfm_segment === 'Belum Pernah Belanja')
                                    Mau makan siang atau malam enak tanpa repot masak? Dova Kitchen menyediakan <strong>Voucher Pesanan Perdana</strong> spesial untuk transaksi pertamamu hari ini!
                                @elseif($voucher->rfm_segment === 'Pelanggan Loyal')
                                    Terima kasih telah menjadi pelanggan setia Dova Kitchen! Sebagai apresiasi kami atas kepercayaan Anda, silakan nikmati <strong>Voucher Apresiasi Pelanggan Loyal</strong> ini.
                                @elseif($voucher->rfm_segment === 'Big Spender')
                                    Penawaran istimewa untuk pelanggan terbaik kami! Nikmati <strong>Voucher Diskon Eksklusif</strong> untuk sajian katering porsi keluarga dan menu favorit Anda.
                                @elseif($voucher->rfm_segment === 'Tidak Aktif')
                                    Kami rindu memasakkan menu lezat untuk Anda! Spesial untuk menyambut Anda kembali ke Dova Kitchen, kami berikan <strong>Voucher Reaktivasi Diskon 20%</strong>.
                                @else
                                    Waktunya pre-order katering mingguan Anda! Gunakan voucher spesial ini untuk potongan harga hemat pada pesanan berikutnya.
                                @endif
                            </p>

                            @if(!empty($recommendedMenuName))
                            <div style="background-color: #ecfdf5; border-left: 4px solid #10b981; border-radius: 8px; padding: 12px 16px; margin: 0 0 20px 0;">
                                <p style="margin: 0; font-size: 13px; color: #065f46; font-weight: 600;">
                                    💡 <strong>Menu Rekomendasi:</strong> {{ $recommendedMenuName }} — pas banget dipesan sekarang!
                                </p>
                            </div>
                            @endif

                            <!-- Voucher Box (Clickable) -->
                            <a href="{!! $magicLoginUrl !!}" target="_blank" rel="noopener noreferrer" style="text-decoration: none; color: inherit; display: block;">
                                <div style="border: 2px dashed #dc2626; border-radius: 16px; background-color: #fff1f2; padding: 20px; text-align: center; margin: 16px 0 24px 0; cursor: pointer;">
                                    <span style="display: inline-block; background-color: #dc2626; color: #ffffff; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; padding: 3px 10px; border-radius: 20px; margin-bottom: 8px;">
                                        {{ $voucher->rfm_segment ?: 'Kupon CRM' }}
                                    </span>
                                    
                                    <h3 style="margin: 4px 0 8px 0; font-size: 18px; font-weight: 800; color: #991b1b;">
                                        {{ $voucher->title ?: 'Voucher Diskon Pelanggan' }}
                                    </h3>

                                    <div style="display: inline-block; background-color: #ffffff; border: 1px solid #fecdd3; border-radius: 12px; padding: 10px 24px; margin: 8px 0;">
                                        <span style="font-family: monospace; font-size: 24px; font-weight: 900; color: #b91c1c; letter-spacing: 2px;">
                                            {{ $voucher->code }}
                                        </span>
                                    </div>

                                    <table width="100%" cellspacing="0" cellpadding="0" style="margin-top: 12px; font-size: 12px; color: #64748b;">
                                        <tr>
                                            <td align="center">
                                                <strong>Potongan:</strong> 
                                                <span style="color: #dc2626; font-weight: 700;">
                                                    {{ $voucher->discount_type === 'percentage' ? round($voucher->discount_value) . '%' : 'Rp ' . number_format($voucher->discount_value, 0, ',', '.') }}
                                                </span>
                                                &nbsp;•&nbsp;
                                                <strong>Min. Belanja:</strong> Rp {{ number_format($voucher->min_purchase, 0, ',', '.') }}
                                                &nbsp;•&nbsp;
                                                <strong>Berlaku s.d:</strong> {{ $voucher->valid_until ? \Carbon\Carbon::parse($voucher->valid_until)->locale('id')->isoFormat('D MMMM Y') : '14 hari' }}
                                            </td>
                                        </tr>
                                    </table>
                                </div>
                            </a>

                            <!-- Bulletproof Magic Link CTA Button -->
                            <table border="0" cellpadding="0" cellspacing="0" role="presentation" style="margin: 28px auto 14px auto;">
                                <tr>
                                    <td align="center" style="border-radius: 50px; background-color: #059669;">
                                        <a href="{!! $magicLoginUrl !!}" target="_blank" rel="noopener noreferrer" style="background-color: #059669; border: 1px solid #059669; border-radius: 50px; color: #ffffff; display: inline-block; font-size: 15px; font-weight: 800; padding: 16px 36px; text-decoration: none; text-align: center; box-shadow: 0 4px 12px rgba(5, 150, 105, 0.35);">
                                            Pesan Sekarang & Gunakan Voucher 👉
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <!-- Direct Link Fallback (100% Clickable on All Mail Clients) -->
                            <div style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px 16px; margin: 18px 0 0 0; text-align: left;">
                                <p style="margin: 0 0 6px 0; font-size: 11px; color: #64748b; font-weight: 700; text-transform: uppercase;">
                                    💡 Jika tombol di atas tidak dapat diklik, buka tautan langsung ini:
                                </p>
                                <p style="margin: 0; font-size: 12px; word-break: break-all; line-height: 1.5;">
                                    <a href="{!! $magicLoginUrl !!}" target="_blank" rel="noopener noreferrer" style="color: #059669; font-weight: 700; text-decoration: underline;">
                                        {{ $magicLoginUrl }}
                                    </a>
                                </p>
                            </div>

                            <p style="text-align: center; margin: 10px 0 0 0; font-size: 11px; color: #94a3b8;">
                                🔒 Tautan di atas otomatis masuk ke akun Anda tanpa perlu mengisi nomor telepon atau login ulang.
                            </p>
                        </td>
                    </tr>

                    <!-- Rules / Terms -->
                    <tr>
                        <td style="padding: 16px 28px; background-color: #f8fafc; border-top: 1px solid #e2e8f0;">
                            <h4 style="margin: 0 0 6px 0; font-size: 12px; font-weight: 700; color: #475569; text-transform: uppercase;">Ketentuan Voucher:</h4>
                            <ul style="margin: 0; padding-left: 18px; font-size: 12px; color: #64748b; line-height: 1.6;">
                                <li>Voucher berlaku untuk 1 kali transaksi per pelanggan.</li>
                                <li>Hanya 1 voucher yang dapat digunakan dalam 1 kali transaksi.</li>
                                <li>Voucher akan langsung hangus setelah berhasil digunakan pada pesanan.</li>
                                <li>Silakan lakukan pre-order maksimal H-1 sebelum pukul 17:00 WIB.</li>
                            </ul>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color: #1e293b; padding: 20px 28px; text-align: center;">
                            <p style="margin: 0; font-size: 13px; font-weight: 700; color: #f8fafc;">DOVA KITCHEN</p>
                            <p style="margin: 4px 0 0 0; font-size: 11px; color: #94a3b8;">Layanan Katering Pre-Order Harian & Mingguan</p>
                            <p style="margin: 12px 0 0 0; font-size: 11px; color: #64748b;">Email ini dikirim secara otomatis oleh sistem CRM Dova Kitchen.</p>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>
