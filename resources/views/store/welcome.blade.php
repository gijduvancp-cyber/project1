<!doctype html>
<html lang="uz">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'Project1') }}</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">
    <main class="mx-auto max-w-2xl px-6 py-20">
        <h1 class="text-3xl font-semibold">Project1</h1>
        <p class="mt-4 text-slate-600">Savdo tizimining poydevori. Mahsulot katalogi va buyurtma berish imkoniyatlari keyingi bosqichda qo‘shiladi.</p>
    </main>
</body>
</html>
