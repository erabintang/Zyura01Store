<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $subjectLine }}</title>
</head>
<body style="margin:0;padding:0;background:#FFF7EC;font-family:'Segoe UI',Helvetica,Arial,sans-serif;color:#3E2415;">
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;">{{ $preheader }}</div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#FFF7EC;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border:1px solid #F1E2CF;border-radius:16px;overflow:hidden;">
                    <tr>
                        <td style="background:#3E2415;padding:18px 24px;">
                            <span style="font-size:20px;font-weight:800;letter-spacing:1px;color:#fff;">ZYURA<span style="color:#F7941D;">01</span> STORE</span>
                            <div style="font-size:11px;color:#F6D9B4;margin-top:2px;">Makanan Lezat, Belanja Jadi Mudah!</div>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:24px 24px 8px;">
                            <h1 style="margin:0 0 12px;font-size:19px;line-height:1.35;color:#3E2415;">{{ $heading }}</h1>

                            @foreach ($lines as $line)
                                <p style="margin:0 0 10px;font-size:14px;line-height:1.65;color:#5B4030;">{!! nl2br(e($line)) !!}</p>
                            @endforeach

                            @if ($rows !== [])
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:16px 0;border:1px solid #F1E2CF;border-radius:12px;border-collapse:separate;overflow:hidden;">
                                    @foreach ($rows as $row)
                                        <tr>
                                            <td style="padding:9px 14px;font-size:12.5px;color:#8A6A52;border-bottom:1px solid #F8EEE2;width:44%;">{{ $row['label'] }}</td>
                                            <td style="padding:9px 14px;font-size:12.5px;font-weight:700;color:#3E2415;border-bottom:1px solid #F8EEE2;">{{ $row['value'] }}</td>
                                        </tr>
                                    @endforeach
                                </table>
                            @endif

                            @if ($actionUrl && $actionLabel)
                                <table role="presentation" cellpadding="0" cellspacing="0" style="margin:18px 0 8px;">
                                    <tr>
                                        <td style="border-radius:999px;background:#F7941D;">
                                            <a href="{{ $actionUrl }}" style="display:inline-block;padding:12px 22px;font-size:13.5px;font-weight:700;color:#ffffff;text-decoration:none;">{{ $actionLabel }}</a>
                                        </td>
                                    </tr>
                                </table>
                                <p style="margin:0 0 10px;font-size:11.5px;color:#9B8574;word-break:break-all;">
                                    Jika tombol tidak berfungsi, salin tautan ini: {{ $actionUrl }}
                                </p>
                            @endif
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:14px 24px 22px;border-top:1px solid #F8EEE2;">
                            <p style="margin:0;font-size:11.5px;line-height:1.6;color:#9B8574;">
                                Email otomatis dari {{ config('zyura.brand.name') }}. Tidak perlu dibalas.<br>
                                Ingin berhenti menerima notifikasi? Ubah preferensi di halaman Profil akun Anda.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
