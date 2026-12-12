<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
        <meta name="robots" content="noindex, nofollow">
    </head>
    <body class="min-h-screen app-bg antialiased">
        <main class="mx-auto w-full max-w-2xl p-4 sm:p-8">
            {{ $slot }}
        </main>

        @fluxScripts
    </body>
</html>
