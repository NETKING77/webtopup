<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Aktivitas Login di {{ $storeName }}</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; font-size: 14px; line-height: 1.6; color: #222222; margin: 0; padding: 16px;">
    <p style="margin: 0 0 12px 0;">
        Hai {{ $userName }}, kami mendeteksi aktivitas login ke akun Anda di {{ $storeName }} melalui Google. Berikut detailnya:
    </p>
    <p style="margin: 0 0 12px 0;">
        <strong>Lokasi</strong>: {{ $location }}<br>
        <strong>Browser</strong>: {{ $browser }}<br>
        <strong>Perangkat</strong>: {{ $device }}<br>
        <strong>Waktu</strong>: {{ $loggedInAt }}
    </p>
    <p style="margin: 0;">
        Kunjungi <a href="{{ $accountUrl }}" style="color: #1155cc;">halaman akun Anda</a> untuk memeriksa detail akun Anda.
        @if (filled($contactEmail))
            Jika Anda tidak mengenali aktivitas login ini, silakan hubungi kami di <a href="mailto:{{ $contactEmail }}" style="color: #1155cc;">{{ $contactEmail }}</a>.
        @elseif (filled($contactUrl))
            Jika Anda tidak mengenali aktivitas login ini, silakan hubungi kami melalui <a href="{{ $contactUrl }}" style="color: #1155cc;">Customer Service {{ $storeName }}</a>.
        @else
            Jika Anda tidak mengenali aktivitas login ini, silakan segera hubungi tim dukungan {{ $storeName }}.
        @endif
    </p>
</body>
</html>
