<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <meta http-equiv="refresh" content="600">
    <title>@yield('title', 'Informasi Masjid Nurul Haqq')</title>
    <meta name="theme-color" content="#0b3b2c">
    <link rel="icon" type="image/png" href="{{ asset('images/icons/icon-512.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @php($tvCssPath = public_path('css/tv.css'))
    <link rel="stylesheet" href="{{ asset('css/tv.css') }}?v={{ is_file($tvCssPath) ? filemtime($tvCssPath) : '1' }}">
</head>
<body class="tv-body">
    @yield('content')
    @stack('scripts')
</body>
</html>
