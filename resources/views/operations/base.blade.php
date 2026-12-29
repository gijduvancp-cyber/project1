<!doctype html>
<html lang="uz">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>@yield('title') · ADETTO</title>
    <link rel="stylesheet" href="{{ asset('fonts/filament/filament/inter/index.css') }}">
    @if (file_exists(public_path('build/manifest.json')))
        @vite('resources/css/filament/admin/theme.css')
    @endif
    <script>
        const preference = localStorage.getItem('filament:theme:mode') ?? 'system';
        const systemTheme = window.matchMedia('(prefers-color-scheme: dark)');
        const syncTheme = () => document.documentElement.classList.toggle(
            'dark', preference === 'dark' || (preference === 'system' && systemTheme.matches),
        );
        syncTheme();
        systemTheme.addEventListener('change', syncTheme);
    </script>
</head>
<body class="adet-admin">
    <header class="adet-operations-bar">
        <div class="adet-operations-shell">
            <a class="adet-operations-link" href="{{ url('/admin') }}">← Boshqaruv paneli</a>
            <strong>ADETTO · Amaliyotlar</strong>
        </div>
    </header>
    <main class="adet-operations-shell adet-operations">
        <h1>@yield('title')</h1>
        @if (session('operation_status'))
            <p class="adet-alert adet-alert--success" role="status">{{ session('operation_status') }}</p>
        @endif
        @if ($errors->any())
            <ul class="adet-alert adet-alert--danger" role="alert">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
        @yield('content')
    </main>
</body>
</html>
