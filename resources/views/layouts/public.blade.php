<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800">
        <flux:header class="border-b border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 pl-6! pr-6!">
            <x-app-logo href="{{ route('home') }}" wire:navigate />
            <flux:navbar class="ml-4">
                <flux:navbar.item href="{{ route('connections.map') }}" :current="request()->routeIs('connections.map')" wire:navigate>Encyclopedia Galactica</flux:navbar.item>
                <flux:navbar.item href="{{ route('planets.catalog') }}" :current="request()->routeIs('planets.catalog')" wire:navigate>Stellar Catalog</flux:navbar.item>
            </flux:navbar>
            <flux:spacer />
            @auth
                <flux:button href="{{ route('party') }}" variant="ghost" size="sm" wire:navigate>Dashboard</flux:button>
            @else
                <flux:button href="{{ route('login') }}" variant="ghost" size="sm" wire:navigate>Log in</flux:button>
                <flux:button href="{{ route('register') }}" variant="primary" size="sm" wire:navigate>Register</flux:button>
            @endauth
        </flux:header>
        {{ $slot }}
        @fluxScripts
    </body>
</html>
