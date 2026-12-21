<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        
        <title>{{ config('app.name', 'SaaS') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <div class="min-h-screen bg-gray-100">
            @include('layouts.navigation')

            <!-- Page Heading -->
            @isset($header)
                <header class="bg-white shadow">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- Page Content -->
            <main>
                {{ $slot }}
            </main>
        </div>

        <!-- Toast notifications: Livewire dispatches "toast", Alpine renders them. -->
        <div
            x-data="{
                toasts: [],
                push(event) {
                    const id = Date.now() + Math.random();
                    this.toasts.push({
                        id,
                        message: event.detail.message,
                        type: event.detail.type || 'info',
                    });
                    setTimeout(() => this.remove(id), 3000);
                },
                remove(id) {
                    this.toasts = this.toasts.filter((toast) => toast.id !== id);
                },
                tone(type) {
                    return {
                        success: 'bg-green-600',
                        error: 'bg-red-600',
                        info: 'bg-gray-700',
                    }[type] || 'bg-gray-700';
                },
            }"
            x-on:toast.window="push($event)"
            aria-live="polite"
            class="fixed bottom-4 right-4 z-50 flex w-72 max-w-[calc(100vw-2rem)] flex-col gap-2"
        >
            <template x-for="toast in toasts" :key="toast.id">
                <div
                    class="rounded-lg px-4 py-3 text-sm font-medium text-white shadow-lg"
                    :class="tone(toast.type)"
                    x-text="toast.message"
                ></div>
            </template>
        </div>

        @livewireScriptConfig
    </body>
</html>
