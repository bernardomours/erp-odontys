<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'ERP Odontys') }}</title>

        <link rel="icon" href="{{ asset('images/favicon.png') }}" type="image/png">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <script defer src="https://cdn.jsdelivr.net/npm/@alpinejs/mask@3.x.x/dist/cdn.min.js"></script>
    </head>
    <body class="font-sans antialiased bg-gray-50 text-gray-900">
        
        <!-- Componente Volt que guardará a Sidebar e a Topbar -->
        <livewire:layout.navigation />

        <!-- Área Principal de Conteúdo -->
        <!-- O ml-64 empurra o conteúdo para a direita da Sidebar, e o pt-16 empurra para baixo da Topbar -->
        <div class="ml-64 pt-16 min-h-screen flex flex-col transition-all duration-300">
            <main class="flex-1 p-6 sm:p-8">
                {{ $slot }}
            </main>
        </div>
        
    </body>
</html>