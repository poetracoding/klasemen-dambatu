@php
    $_headLiga = $liga ?? \App\Models\Liga::current();
    $_headLigaName = $_headLiga?->nama_liga ?: 'Liga Dam Batu';
    $_headIconUrl = $_headLiga?->appIconUrl();
    $_headThemeColor = $_headLiga?->theme_color ?: '#4f46e5';
    $_defaultTagline = $_headLiga?->app_tagline ?: 'Portal resmi klasemen, jadwal, berita, dan arena hiburan ' . $_headLigaName . '.';

    $_yieldTitle = trim($__env->yieldContent('title', 'Dashboard'));
    $_ogTitle = trim($__env->yieldContent('meta_title', '')) ?: ($_yieldTitle . ' — ' . $_headLigaName);
    $_ogDesc = trim($__env->yieldContent('meta_description', '')) ?: $_defaultTagline;
    $_ogType = trim($__env->yieldContent('meta_type', '')) ?: 'website';
    $_customOgImage = trim($__env->yieldContent('meta_image', ''));
    $_ogImage = $_customOgImage !== '' ? $_customOgImage : ($_headIconUrl ?: asset('favicon.ico'));
    if (!preg_match('/^https?:\/\//i', $_ogImage)) {
        $_ogImage = url($_ogImage);
    }
    $_twitterCard = $_customOgImage !== '' ? 'summary_large_image' : 'summary';
@endphp
<meta name="theme-color" content="{{ $_headThemeColor }}">
<meta name="description" content="{{ $_ogDesc }}">
<meta property="og:site_name" content="{{ $_headLigaName }}">
<meta property="og:locale" content="id_ID">
<meta property="og:type" content="{{ $_ogType }}">
<meta property="og:title" content="{{ $_ogTitle }}">
<meta property="og:description" content="{{ $_ogDesc }}">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:image" content="{{ $_ogImage }}">
<meta name="twitter:card" content="{{ $_twitterCard }}">
<meta name="twitter:title" content="{{ $_ogTitle }}">
<meta name="twitter:description" content="{{ $_ogDesc }}">
<meta name="twitter:image" content="{{ $_ogImage }}">
@if ($_headIconUrl)
    <link rel="icon" href="{{ $_headIconUrl }}">
    <link rel="shortcut icon" href="{{ $_headIconUrl }}">
    <link rel="apple-touch-icon" href="{{ $_headIconUrl }}">
@else
    <link rel="icon" href="{{ asset('favicon.ico') }}">
@endif
