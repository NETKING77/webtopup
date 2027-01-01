<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kode OTP Verifikasi Akun {{ $storeName }}</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; font-size: 14px; line-height: 1.6; color: #222222; margin: 0; padding: 16px;">
    <p style="margin: 0 0 12px 0;">
        Hai {{ $userName }}, terima kasih telah mendaftar di {{ $storeName }}. Gunakan kode OTP berikut untuk memverifikasi alamat email akun Anda:
    </p>
    <div style="margin: 16px 0; padding: 14px 18px; background-color: #f4f4f5; border: 1px solid #e4e4e7; border-radius: 8px; display: inline-block;">
        <span style="font-family: 'Courier New', Courier, monospace; font-size: 28px; font-weight: 700; letter-spacing: 8px; color: #111827;">{{ $code }}</span>
    </div>
    <p style="margin: 0 0 12px 0;">
        Kode OTP ini berlaku selama <strong>{{ $expireMinutes }} menit</strong>. Demi keamanan akun Anda, jangan bagikan kode ini kepada siapa pun, termasuk pihak yang mengatasnamakan {{ $storeName }}.
    </p>
    <p style="margin: 0;">
        @if (filled($contactEmail))
            Jika Anda tidak merasa mendaftar di {{ $storeName }}, silakan abaikan email ini atau hubungi kami di <a href="mailto:{{ $contactEmail }}" style="color: #1155cc;">{{ $contactEmail }}</a>.
        @elseif (filled($contactUrl))
            Jika Anda tidak merasa mendaftar di {{ $storeName }}, silakan abaikan email ini atau hubungi kami melalui <a href="{{ $contactUrl }}" style="color: #1155cc;">Customer Service {{ $storeName }}</a>.
        @else
            Jika Anda tidak merasa mendaftar di {{ $storeName }}, silakan abaikan email ini.
        @endif
    </p>
</body>
</html>
