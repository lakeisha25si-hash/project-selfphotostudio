<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $headline }}</title>
</head>
<body style="margin:0;padding:0;background-color:#fff8f3;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#42382e;line-height:1.6;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#fff8f3;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:600px;background-color:#ffffff;border:1px solid #f0dfd6;border-radius:16px;overflow:hidden;">
                    <tr>
                        <td style="background-color:#c44d85;padding:24px 28px;color:#ffffff;">
                            <div style="font-size:12px;letter-spacing:0.12em;text-transform:uppercase;opacity:0.9;margin-bottom:6px;">{{ $brandName }}</div>
                            <h1 style="margin:0;font-size:22px;font-weight:700;line-height:1.3;color:#ffffff;">{{ $headline }}</h1>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 12px 0;font-size:15px;color:#42382e;">Halo <strong>{{ $reservation->displayCustomerName() }}</strong>,</p>
                            <p style="margin:0 0 22px 0;font-size:14px;color:#5b4b45;">{{ $intro }}</p>

                            @if ($event === 'payment_rejected' && filled($reason))
                                <div style="margin:0 0 22px 0;padding:14px 16px;background-color:#fff1f5;border:1px solid #f2bdd2;border-radius:12px;">
                                    <div style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:#c44d85;margin-bottom:4px;">Alasan Penolakan</div>
                                    <div style="font-size:14px;color:#42382e;">{{ $reason }}</div>
                                </div>
                            @endif

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#fff8f3;border:1px solid #f0dfd6;border-radius:12px;margin-bottom:22px;">
                                <tr>
                                    <td style="padding:16px 18px;">
                                        <div style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#c44d85;margin-bottom:10px;">Ringkasan Reservasi</div>
                                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="font-size:14px;color:#42382e;">
                                            <tr>
                                                <td style="padding:4px 0;color:#5b4b45;width:40%;">Kode Booking</td>
                                                <td style="padding:4px 0;font-weight:700;">{{ $reservation->code }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:4px 0;color:#5b4b45;">Nama Pemesan</td>
                                                <td style="padding:4px 0;">{{ $reservation->displayCustomerName() }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:4px 0;color:#5b4b45;">Layanan</td>
                                                <td style="padding:4px 0;">{{ $reservation->package?->service?->name ?? '-' }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:4px 0;color:#5b4b45;">Paket</td>
                                                <td style="padding:4px 0;">{{ $reservation->package?->name ?? '-' }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:4px 0;color:#5b4b45;">Tanggal</td>
                                                <td style="padding:4px 0;">{{ $scheduleDate }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:4px 0;color:#5b4b45;">Jam Sesi</td>
                                                <td style="padding:4px 0;">{{ $scheduleTime }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:8px 0 0 0;border-top:1px solid #ead8ce;color:#5b4b45;font-weight:600;">Total Tagihan</td>
                                                <td style="padding:8px 0 0 0;border-top:1px solid #ead8ce;font-weight:700;color:#c44d85;">{{ $totalFormatted }}</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            @if ($isStudio && $event !== 'cancelled')
                                <div style="margin:0 0 22px 0;padding:16px 18px;background-color:#fff8f3;border-left:4px solid #c44d85;border-radius:10px;">
                                    <div style="font-size:13px;font-weight:700;color:#42382e;margin-bottom:6px;">Informasi Kedatangan Studio</div>
                                    @if (filled($studioAddress))
                                        <p style="margin:0 0 8px 0;font-size:14px;color:#5b4b45;"><strong>Alamat Studio:</strong> {{ $studioAddress }}</p>
                                    @endif
                                    <p style="margin:0 0 8px 0;font-size:14px;font-weight:700;color:#c44d85;">Anda wajib hadir minimal 15 menit sebelum jadwal sesi dimulai.</p>
                                    @if (filled($arrivalPolicy))
                                        <p style="margin:0;font-size:13px;color:#5b4b45;">{{ $arrivalPolicy }}</p>
                                    @endif
                                </div>

                                @if ($event === 'results_ready' && $reservation->resultFiles->isNotEmpty())
                                    <div style="margin:0 0 22px 0;padding:16px 18px;background-color:#ffffff;border:1px solid #f0dfd6;border-radius:12px;">
                                        <div style="font-size:13px;font-weight:700;color:#42382e;margin-bottom:8px;">Tautan Unduh Aman Hasil Foto (Berlaku 14 Hari)</div>
                                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                                            @foreach ($reservation->resultFiles as $file)
                                                <tr>
                                                    <td style="padding:6px 0;border-bottom:1px solid #f5e9e2;font-size:13px;color:#42382e;">
                                                        {{ $file->original_name }}
                                                    </td>
                                                    <td align="right" style="padding:6px 0;border-bottom:1px solid #f5e9e2;">
                                                        <a href="{{ $file->signedDownloadUrl() }}" style="display:inline-block;padding:6px 12px;background-color:#c44d85;color:#ffffff;text-decoration:none;border-radius:8px;font-size:12px;font-weight:600;">Unduh</a>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </table>
                                    </div>
                                @endif
                            @endif

                            @if ($isOnDemand && $event !== 'cancelled')
                                <div style="margin:0 0 22px 0;padding:16px 18px;background-color:#fff8f3;border-left:4px solid #c44d85;border-radius:10px;">
                                    <div style="font-size:13px;font-weight:700;color:#42382e;margin-bottom:6px;">Panduan Layanan On-Demand</div>
                                    @if (filled($reservation->location?->address))
                                        <p style="margin:0 0 8px 0;font-size:14px;color:#5b4b45;"><strong>Alamat Lokasi:</strong> {{ $reservation->location->address }}</p>
                                    @endif
                                    <p style="margin:0 0 8px 0;font-size:14px;color:#5b4b45;">Tim {{ $brandName }} akan datang untuk <strong>memasang perlengkapan self-photo</strong> (bukan fotografer), sehingga Anda dan orang terdekat dapat bebas berfoto sendiri dengan nyaman.</p>
                                    <p style="margin:0 0 12px 0;font-size:13px;color:#5b4b45;">Silakan koordinasi jadwal dan kirimkan <em>live location</em> melalui WhatsApp admin agar proses pemasangan berjalan tepat waktu. Hasil foto akan dikirimkan melalui WhatsApp setelah sesi selesai.</p>
                                    <a href="{{ $whatsappAdminUrl }}" style="display:inline-block;padding:10px 18px;background-color:#c44d85;color:#ffffff;text-decoration:none;border-radius:10px;font-size:13px;font-weight:600;">Koordinasi &amp; Share Live Location via WhatsApp</a>
                                </div>

                                @if ($reservation->resultFiles->isNotEmpty())
                                    <div style="margin:0 0 22px 0;padding:16px 18px;background-color:#ffffff;border:1px solid #f0dfd6;border-radius:12px;">
                                        <div style="font-size:13px;font-weight:700;color:#42382e;margin-bottom:8px;">Tautan Aman Hasil Foto (Berlaku 14 Hari)</div>
                                        <p style="margin:0 0 10px 0;font-size:13px;color:#5b4b45;">Selain dikirim melalui WhatsApp, Anda juga dapat mengunduh berkas hasil foto langsung melalui tautan berikut:</p>
                                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                                            @foreach ($reservation->resultFiles as $file)
                                                <tr>
                                                    <td style="padding:6px 0;border-bottom:1px solid #f5e9e2;font-size:13px;color:#42382e;">
                                                        {{ $file->original_name }}
                                                    </td>
                                                    <td align="right" style="padding:6px 0;border-bottom:1px solid #f5e9e2;">
                                                        <a href="{{ $file->signedDownloadUrl() }}" style="display:inline-block;padding:6px 12px;background-color:#c44d85;color:#ffffff;text-decoration:none;border-radius:8px;font-size:12px;font-weight:600;">Unduh</a>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </table>
                                    </div>
                                @endif
                            @endif

                            @if (filled($trackingUrl))
                                <div style="text-align:center;margin:24px 0 8px 0;">
                                    <a href="{{ $trackingUrl }}" style="display:inline-block;padding:12px 24px;background-color:#42382e;color:#ffffff;text-decoration:none;border-radius:10px;font-size:14px;font-weight:600;">Lihat Detail &amp; Status Reservasi</a>
                                </div>
                            @endif
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:18px 28px;background-color:#fff8f3;border-top:1px solid #f0dfd6;text-align:center;font-size:12px;color:#5b4b45;">
                            Email ini dikirim otomatis oleh {{ $brandName }}. Mohon tidak membalas langsung email ini.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
