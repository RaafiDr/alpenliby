<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; color: #1e293b; line-height: 1.6;">
    <h2 style="color: #4338ca; margin-bottom: 8px;">{{ $title }}</h2>

    @if ($member !== null)
        <p>Halo <strong>{{ $member->name }}</strong> ({{ $member->member_code }}),</p>
    @endif

    <p>{{ $body }}</p>

    <p style="margin-top: 24px; font-size: 12px; color: #64748b;">
        Pesan otomatis dari {{ config('app.name', 'Alpenliby') }}. Mohon tidak membalas email ini.
    </p>
</body>
</html>
