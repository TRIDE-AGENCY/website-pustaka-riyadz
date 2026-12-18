<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="color-scheme" content="light only">

    <title inertia>{{ $meta_title ?? $setting->site_title }}</title>
    <meta name="description" content="{{ $meta_description ?? $setting->meta_description }}" inertia>
    <meta name="keywords" content="{{ $setting->meta_keywords }}" inertia>
    <meta name="author" content="Tride Agency">

    <meta property="og:type" content="{{ $meta_type ?? 'website' }}" inertia>
    <meta property="og:title" content="{{ $meta_title ?? $setting->og_title }}" inertia>
    <meta property="og:description" content="{{ $meta_description ?? $setting->og_description }}" inertia>
    <meta property="og:image" content="{{ $meta_image ?? ($setting->og_image ? asset('storage/' . $setting->og_image) : asset('assets/media/logos/logo-og.jpg')) }}" inertia>
    <meta property="og:image:secure_url" content="{{ $meta_image ?? ($setting->og_image ? asset('storage/' . $setting->og_image) : asset('assets/media/logos/logo-og.jpg')) }}" inertia>
    <meta property="og:image:width" content="1200" inertia>
    <meta property="og:image:height" content="630" inertia>
    <meta property="og:image:alt" content="{{ $meta_image_alt ?? ($meta_title ?? $setting->og_title) }}" inertia>
    <meta property="og:url" content="{{ $meta_url ?? $setting->site_url }}" inertia>
    <meta property="og:locale" content="id_ID" inertia>

    <meta name="twitter:card" content="{{ $twitter_card ?? 'summary_large_image' }}" inertia>
    <meta name="twitter:title" content="{{ $meta_title ?? $setting->og_title }}" inertia>
    <meta name="twitter:description" content="{{ $meta_description ?? $setting->og_description }}" inertia>
    <meta name="twitter:image" content="{{ $meta_image ?? ($setting->og_image ? asset('storage/' . $setting->og_image) : asset('assets/media/logos/logo-og.jpg')) }}" inertia>
    <meta name="twitter:url" content="{{ $meta_url ?? $setting->site_url }}" inertia>

    <link rel="icon" href="{{ $setting->site_favicon ? asset('storage/' . $setting->site_favicon) : asset('assets/media/logos/logo-favicon.png') }}" type="image/png" />

    <link href="{{ asset('assets/plugins/custom/datatables/datatables.bundle.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/plugins/global/plugins.bundle.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/css/style.bundle.css') }}" rel="stylesheet" type="text/css" />
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.5.0/fonts/remixicon.css" rel="stylesheet" />

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @if(isset($setting) && $setting->ga_measurement_id)
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $setting->ga_measurement_id }}"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', '{{ $setting->ga_measurement_id }}');
        </script>
    @endif

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @inertiaHead
</head>

<body>
    @inertia

    <!-- Scripts -->
    <script src="{{ asset('assets/plugins/global/plugins.bundle.js') }}"></script>
    <script src="{{ asset('assets/js/scripts.bundle.js') }}"></script>
</body>

</html>
