<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>
    {{ filled($title ?? null) ? $title.' - '.config('app.name', 'Laravel') : config('app.name', 'Laravel') }}
</title>

<link rel="icon" href="{{ asset('auriculo-icon.svg') }}" type="image/svg+xml">
<link rel="icon" href="{{ asset('auriculo-icon.png') }}" type="image/png" sizes="512x512">
<link rel="apple-touch-icon" href="{{ asset('auriculo-icon.png') }}">

<meta property="og:type" content="website">
<meta property="og:locale" content="pt_BR">
<meta property="og:site_name" content="{{ config('app.name') }}">
<meta property="og:title" content="{{ $title ?? config('app.name') }}">
<meta property="og:description" content="Atendimento em auriculoterapia.">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:image" content="{{ asset('auriculo-icon.png') }}">
<meta property="og:image:type" content="image/png">
<meta property="og:image:width" content="512">
<meta property="og:image:height" content="512">

@fonts

@vite(['resources/css/app.css', 'resources/js/app.js'])
@fluxAppearance
