@php
    $favVer = file_exists(public_path('favicon.ico')) ? filemtime(public_path('favicon.ico')) : '7';
@endphp
<!-- Favicons, Google Search Icons (48px multiples), Apple Touch Icon & Web Manifest -->
<link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v={{ $favVer }}" sizes="16x16 32x32 48x48">
<link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v={{ $favVer }}">
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}?v={{ $favVer }}">
<link rel="icon" type="image/png" sizes="48x48" href="{{ asset('favicon-48x48.png') }}?v={{ $favVer }}">
<link rel="icon" type="image/png" sizes="96x96" href="{{ asset('favicon-96x96.png') }}?v={{ $favVer }}">
<link rel="icon" type="image/png" sizes="192x192" href="{{ asset('images/favicon-192.png') }}?v={{ $favVer }}">
<link rel="icon" type="image/png" sizes="512x512" href="{{ asset('images/favicon-512.png') }}?v={{ $favVer }}">
<link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}?v={{ $favVer }}">
<link rel="manifest" href="{{ asset('site.webmanifest') }}?v={{ $favVer }}">
