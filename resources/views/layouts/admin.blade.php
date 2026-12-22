<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') · Admin GOR Kamandanoe</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    {{-- Gaya bersama untuk navigasi, layout, tabel, tombol, dan modal admin. --}}
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-neo.css') }}">
    {{-- Interaksi bersama yang dipakai semua menu admin. --}}
    <script src="{{ asset('js/admin.js') }}" defer></script>
</head>
<body class="admin-app">

<div class="shell">
    @include('admin.partials.sidebar')

    <main class="main">
        <div class="admin-page-frame">
            @yield('content')
        </div>
    </main>
</div>

@if (session('sukses') || session('galat'))
    <div class="toast {{ session('galat') ? 'err' : '' }}" id="toast" role="status">
        {{ session('galat') ?? session('sukses') }}
    </div>
@endif

@stack('scripts')
</body>
</html>
