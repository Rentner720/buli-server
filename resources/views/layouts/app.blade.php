<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">

        <title>{{ $title ?? 'Bundesliga Tipps' }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @livewireStyles
    </head>

    <body class="min-h-screen bg-gray-50 text-gray-900">

        @auth
            <nav class="border-b border-gray-200 bg-white shadow-sm">
                <div class="mx-auto flex max-w-7xl items-center justify-between gap-8 px-8 py-4">

                    {{-- Logo / Website name --}}
                    <a
                        href="{{ route('matches') }}"
                        class="flex shrink-0 items-center gap-3"
                    >
                        <img
                            src="{{ asset('images/Bundesliga-logo.svg') }}"
                            alt="Bundesliga"
                            class="h-12 w-auto"
                        >

                        <div class="hidden sm:block">
                            <div class="text-base font-bold leading-tight text-gray-900">
                                Bundesliga Tipps
                            </div>

                            <div class="mt-1 h-0.5 w-10 rounded-full bg-bundesliga"></div>
                        </div>
                    </a>

                    {{-- Navigation --}}
                    <div class="flex items-center gap-2">
                        <a
                            href="{{ route('matches') }}"
                            class="rounded-lg px-5 py-3 text-base font-medium transition
                                {{ request()->routeIs('matches')
                                    ? 'bg-bundesliga/10 text-bundesliga'
                                    : 'text-gray-700 hover:bg-bundesliga/10 hover:text-bundesliga' }}"
                        >
                            Tippen
                        </a>

                        <a
                            href="{{ route('overview') }}"
                            class="rounded-lg px-5 py-3 text-base font-medium transition
                                {{ request()->routeIs('overview')
                                    ? 'bg-bundesliga/10 text-bundesliga'
                                    : 'text-gray-700 hover:bg-bundesliga/10 hover:text-bundesliga' }}"
                        >
                            Tippübersicht
                        </a>

                        <a
                            href="{{ route('user-table') }}"
                            class="rounded-lg px-5 py-3 text-base font-medium transition
                                {{ request()->routeIs('user-table')
                                    ? 'bg-bundesliga/10 text-bundesliga'
                                    : 'text-gray-700 hover:bg-bundesliga/10 hover:text-bundesliga' }}"
                        >
                            Nutzertabelle
                        </a>

                        <a
                            href="{{ route('league-table') }}"
                            class="rounded-lg px-5 py-3 text-base font-medium transition
                                {{ request()->routeIs('league-table')
                                    ? 'bg-bundesliga/10 text-bundesliga'
                                    : 'text-gray-700 hover:bg-bundesliga/10 hover:text-bundesliga' }}"
                        >
                            Ligatabelle
                        </a>
                    </div>

                    {{-- User / Logout --}}
                    <div class="flex shrink-0 items-center gap-4">
                        <span class="hidden text-base font-medium text-gray-700 md:block">
                            {{ auth()->user()->name }}
                        </span>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <button
                                type="submit"
                                class="rounded-lg border border-bundesliga/30 bg-bundesliga/10
                                    px-4 py-2.5 text-base font-medium text-bundesliga
                                    transition hover:bg-bundesliga hover:text-white
                                    focus:outline-none focus:ring-2
                                    focus:ring-bundesliga focus:ring-offset-2"
                            >
                                Ausloggen
                            </button>
                        </form>
                    </div>

                </div>
            </nav>
        @endauth

        @if (isset($slot))
            {{ $slot }}
        @else
            @yield('content')
        @endif

        @livewireScripts
    </body>
</html>