<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Kode OTP Reset Kata Sandi - Nextask</title>
    </head>
    <body style="margin:0;background:#f5f8fc;padding:32px 16px;font-family:Arial,Helvetica,sans-serif;color:#202b3b;">
        <table role="presentation" style="width:100%;max-width:560px;margin:0 auto;border-collapse:collapse;background:#fff;border:1px solid #e6ebf2;border-radius:16px;">
            <tr>
                <td style="padding:32px;">
                    <p style="margin:0 0 8px;color:#1857a4;font-size:13px;font-weight:700;letter-spacing:1px;text-transform:uppercase;">Nextask</p>
                    <h1 style="margin:0 0 16px;font-size:24px;line-height:1.3;">Reset kata sandi</h1>
                    <p style="margin:0 0 24px;color:#526176;font-size:15px;line-height:1.6;">
                        Gunakan kode verifikasi berikut untuk membuat kata sandi baru:
                    </p>
                    <p style="margin:0 0 24px;padding:18px;border-radius:12px;background:#f2f7ff;text-align:center;color:#0c54ae;font-size:36px;font-weight:700;letter-spacing:10px;">
                        {{ $otp }}
                    </p>
                    <p style="margin:0 0 12px;color:#526176;font-size:14px;line-height:1.6;">
                        Kode ini berlaku selama <strong>10 menit</strong>. Jangan bagikan kode ini kepada siapa pun.
                    </p>
                    <p style="margin:0;color:#758196;font-size:13px;line-height:1.6;">
                        Jika Anda tidak meminta reset kata sandi, abaikan email ini.
                    </p>
                </td>
            </tr>
        </table>
    </body>
</html>
