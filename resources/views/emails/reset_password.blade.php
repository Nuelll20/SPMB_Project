<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password — SPMB E-Kanisius</title>
</head>
<body style="margin:0; padding:0; background-color:#f0f2f8; font-family:Arial, Helvetica, sans-serif; color:#1a1f36;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f0f2f8; padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px; background-color:#ffffff; border-radius:16px; overflow:hidden; border:1px solid #e0e4ef;">
                    <tr>
                        <td style="background:linear-gradient(135deg, #1a2a6c 0%, #243b8a 100%); padding:28px 32px; text-align:left;">
                            <div style="font-size:12px; font-weight:700; letter-spacing:1.2px; text-transform:uppercase; color:#f5d742;">
                                SAKTI Portal · Sistem Admisi Kanisius Terintegrasi
                            </div>
                            <h1 style="margin:8px 0 0; font-size:22px; line-height:1.3; color:#ffffff;">
                                Permintaan Reset Password
                            </h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:30px 32px;">
                            <p style="margin:0 0 14px; font-size:15px; line-height:1.6;">
                                Halo <strong>{{ $userName }}</strong>,
                            </p>
                            <p style="margin:0 0 22px; font-size:14px; line-height:1.65; color:#475569;">
                                Kami menerima permintaan untuk mengatur ulang password akun Orang Tua Anda di <strong>SPMB E-Kanisius (SAKTI Portal)</strong>. Klik tombol di bawah ini untuk membuat password baru:
                            </p>
                            <table role="presentation" cellspacing="0" cellpadding="0" style="margin:0 0 24px;">
                                <tr>
                                    <td align="center" style="border-radius:10px; background-color:#1a2a6c;">
                                        <a href="{{ $resetUrl }}" target="_blank" style="display:inline-block; padding:14px 28px; font-size:14px; font-weight:700; color:#ffffff; text-decoration:none; border-radius:10px;">
                                            Atur Ulang Password
                                        </a>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin:0 0 14px; font-size:13px; line-height:1.6; color:#64748b;">
                                Link ini hanya berlaku selama <strong>{{ $expireMinutes }} menit</strong> dan hanya dapat digunakan satu kali. Jika Anda tidak merasa meminta reset password, Anda dapat mengabaikan email ini dengan aman.
                            </p>
                            <hr style="border:none; border-top:1px solid #e2e8f0; margin:20px 0;">
                            <p style="margin:0 0 6px; font-size:12px; color:#64748b;">
                                Jika tombol di atas tidak berfungsi, salin dan buka tautan berikut di browser Anda:
                            </p>
                            <p style="margin:0; font-size:12px; line-height:1.5; word-break:break-all; color:#1a2a6c;">
                                <a href="{{ $resetUrl }}" style="color:#1a2a6c;">{{ $resetUrl }}</a>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color:#f8fafc; padding:16px 32px; text-align:center; font-size:11px; color:#94a3b8; border-top:1px solid #e2e8f0;">
                            &copy; {{ date('Y') }} Yayasan Kanisius · SPMB E-Kanisius (SAKTI Portal)
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
