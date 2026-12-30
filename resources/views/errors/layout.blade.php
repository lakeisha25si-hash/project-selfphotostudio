<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>@yield('title') | {{ $brandName ?? config('app.name') }}</title>

    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center px-4">
    <main class="w-full max-w-md text-center">
        <p class="font-display text-display font-bold text-accent">@yield('code')</p>
        <h1 class="mt-2 text-heading font-bold">@yield('heading')</h1>
        <p class="mt-3 text-ink-soft">@yield('message')</p>

        <div class="mt-8">
            <x-button :href="url('/')">Kembali ke beranda</x-button>
        </div>
    </main>
</body>
</html>
