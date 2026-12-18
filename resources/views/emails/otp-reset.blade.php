<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kode OTP Reset Password — Preasence</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif;color:#1e293b;-webkit-font-smoothing:antialiased;">
@php
    $logoPath = public_path('images/company-logo.png');
    $logoSrc = (isset($message) && file_exists($logoPath))
        ? $message->embed($logoPath)
        : asset('images/company-logo.png');
@endphp

<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f1f5f9;padding:32px 16px;">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:560px;background-color:#ffffff;border-radius:20px;overflow:hidden;border:1px solid #e2e8f0;box-shadow:0 12px 32px rgba(10,22,54,0.08);">
                <!-- Header -->
                <tr>
                    <td style="background-color:#0a1636;background-image:linear-gradient(135deg,#0a1636 0%,#172554 60%,#1e3a8a 100%);padding:28px 32px;">
                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                            <tr>
                                <td valign="middle">
                                    <table role="presentation" cellspacing="0" cellpadding="0" border="0">
                                        <tr>
                                            <td valign="middle" style="background-color:#ffffff;border-radius:12px;padding:6px 10px;">
                                                <img src="{{ $logoSrc }}" alt="PT Edrea Global Group" width="38" style="display:block;height:auto;max-width:38px;border:0;">
                                            </td>
                                            <td valign="middle" style="padding-left:14px;">
                                                <div style="font-size:18px;font-weight:800;letter-spacing:0.6px;color:#ffffff;line-height:1.2;">
                                                    PREASENCE
                                                </div>
                                                <div style="font-size:11px;font-weight:600;letter-spacing:0.8px;color:#93c5fd;text-transform:uppercase;margin-top:2px;">
                                                    PT Edrea Global Group
                                                </div>
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                                <td align="right" valign="middle">
                                    <span style="display:inline-block;background-color:rgba(255,255,255,0.14);border:1px solid rgba(255,255,255,0.2);color:#e0f2fe;font-size:10px;font-weight:700;letter-spacing:1px;text-transform:uppercase;padding:6px 12px;border-radius:999px;">
                                        Verifikasi OTP
                                    </span>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <!-- Body -->
                <tr>
                    <td style="padding:32px 32px 24px 32px;">
                        <h1 style="margin:0 0 10px 0;font-size:20px;font-weight:700;color:#0f172a;line-height:1.3;">
                            Halo, {{ $user->name }}!
                        </h1>
                        <p style="margin:0 0 24px 0;font-size:14px;line-height:1.65;color:#475569;">
                            Kami menerima permintaan untuk mengatur ulang password akun <strong style="color:#0f172a;">Preasence</strong> Anda. Masukkan kode OTP 6 digit di bawah ini pada halaman verifikasi website:
                        </p>

                        <!-- OTP Card -->
                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f8fafc;border:1.5px dashed #93c5fd;border-radius:16px;margin-bottom:24px;">
                            <tr>
                                <td align="center" style="padding:24px 16px;">
                                    <div style="font-size:11px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:#64748b;margin-bottom:12px;">
                                        Kode Verifikasi OTP
                                    </div>
                                    <div style="display:inline-block;background-color:#ffffff;border:1px solid #dbeafe;border-radius:12px;padding:12px 24px;box-shadow:0 4px 12px rgba(30,58,138,0.08);">
                                        <span style="font-family:'Courier New',Consolas,monospace;font-size:34px;font-weight:800;letter-spacing:10px;color:#0a1636;padding-left:10px;">{{ $otp }}</span>
                                    </div>
                                    <div style="margin-top:14px;">
                                        <span style="display:inline-block;background-color:#eff6ff;color:#1d4ed8;font-size:12px;font-weight:600;padding:5px 14px;border-radius:999px;">
                                            Berlaku 10 menit &bull; Hanya 1 kali pakai
                                        </span>
                                    </div>
                                </td>
                            </tr>
                        </table>

                        <!-- Request Details -->
                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;margin-bottom:22px;">
                            <tr>
                                <td style="padding:14px 18px;font-size:12px;color:#475569;">
                                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                                        <tr>
                                            <td style="padding:3px 0;color:#64748b;">Akun Terkait</td>
                                            <td align="right" style="padding:3px 0;font-weight:600;color:#0f172a;">{{ $user->email }}</td>
                                        </tr>
                                        <tr>
                                            <td style="padding:3px 0;color:#64748b;">Waktu Permintaan</td>
                                            <td align="right" style="padding:3px 0;font-weight:600;color:#0f172a;">{{ $requestedAt }}</td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>

                        <!-- Security Notice -->
                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#fffbeb;border-left:4px solid #f59e0b;border-radius:8px;">
                            <tr>
                                <td style="padding:12px 16px;font-size:12px;line-height:1.6;color:#92400e;">
                                    <strong>Penting untuk Keamanan:</strong> Jangan pernah membagikan kode OTP ini kepada siapa pun, termasuk pihak yang mengaku sebagai admin. Jika Anda tidak mengajukan reset password, abaikan email ini.
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <!-- Footer -->
                <tr>
                    <td style="background-color:#f8fafc;border-top:1px solid #e2e8f0;padding:18px 32px;text-align:center;">
                        <p style="margin:0 0 4px 0;font-size:12px;font-weight:600;color:#334155;">
                            &copy; {{ date('Y') }} Preasence &mdash; PT Edrea Global Group
                        </p>
                        <p style="margin:0;font-size:11px;color:#94a3b8;">
                            Email ini dikirim secara otomatis oleh sistem keamanan akun. Mohon tidak membalas email ini.
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
