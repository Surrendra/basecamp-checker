<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="{{ Vite::asset('resources/images/basecamp-logo.png') }}">
    <link rel="shortcut icon" href="/favicon.ico?v=2">
    <link rel="apple-touch-icon" href="{{ Vite::asset('resources/images/basecamp-logo.png') }}">
    <title>AkuMendaki Administration</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-900 antialiased">
    <main class="mx-auto max-w-3xl px-6 py-20" x-data="{ expanded: false }">
        <p class="font-semibold text-emerald-700">AkuMendaki</p>
        <h1 class="mt-4 text-4xl font-bold">Administration foundation</h1>
        <p class="mt-6">Laravel, Blade, Alpine.js, and Tailwind CSS are ready.</p>
        <button type="button" class="mt-8 rounded bg-emerald-700 px-4 py-2 text-white" @click="expanded = !expanded" :aria-expanded="expanded" aria-controls="foundation-details">Foundation details</button>
        <p id="foundation-details" class="mt-4" x-cloak x-show="expanded">Business modules will be added in later phases.</p>
    </main>
</body>
</html>
