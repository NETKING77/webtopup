<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Reset Kata Sandi Akun {{ $storeName }}</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; font-size: 14px; line-height: 1.6; color: #222222; margin: 0; padding: 16px;">
    <p style="margin: 0 0 12px 0;">
        Hai {{ $userName }}, kami menerima permintaan untuk mengatur ulang kata sandi akun Anda di {{ $storeName }}. Klik tombol di bawah ini untuk membuat kata sandi baru:
    </p>
    <p style="margin: 16px 0;">
        <a href="{{ $resetUrl }}" style="display: inline-block; background-color: #111827; color: #ffffff; text-decoration: none; font-weight: 600; padding: 10px 20px; border-radius: 6px;">
            Reset Kata Sandi
        </a>
    </p>
    <p style="margin: 0 0 12px 0;">
        Tautan reset kata sandi ini berlaku selama <strong>{{ $expireMinutes }} menit</strong>.
        Jika tombol di atas tidak dapat diklik, salin dan buka tautan berikut di browser Anda:<br>
        <a href="{{ $resetUrl }}" style="color: #1155cc; word-break: break-all;">{{ $resetUrl }}</a>
    </p>
    <p style="margin: 0;">
        Jika Anda tidak mengajukan permintaan reset kata sandi ini, abaikan email ini karena kata sandi Anda tetap aman.
        @if (filled($contactEmail))
            Butuh bantuan? Hubungi kami di <a href="mailto:{{ $contactEmail }}" style="color: #1155cc;">{{ $contactEmail }}</a>.
        @elseif (filled($contactUrl))
            Butuh bantuan? Hubungi kami melalui <a href="{{ $contactUrl }}" style="color: #1155cc;">Customer Service {{ $storeName }}</a>.
        @endif
    </p>
</body>
</html>
