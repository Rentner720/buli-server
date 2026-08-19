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

                <div class="mx-auto max-w-7xl px-4 sm:px-8">

                    {{-- Main navigation row --}}
                    <div class="flex h-16 items-center justify-between sm:h-auto sm:py-4">

                        {{-- Logo / Website name --}}
                        <a
                            href="{{ route('matches') }}"
                            class="flex shrink-0 items-center gap-3"
                        >

                            <img
                                src="{{ asset('images/Bundesliga-logo.svg') }}"
                                alt="Bundesliga"
                                class="h-10 w-auto sm:h-12"
                            >

                            <div class="hidden sm:block">

                                <div class="text-base font-bold leading-tight text-gray-900">
                                    Bundesliga Tipps
                                </div>

                                <div class="mt-1 h-0.5 w-full rounded-full bg-bundesliga"></div>

                            </div>

                        </a>


                        {{-- Desktop navigation --}}
                        <div class="hidden items-center gap-2 sm:flex">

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

                            <a
                                href="{{ route('table-prediction') }}"
                                class="rounded-lg px-5 py-3 text-base font-medium transition
                                    {{ request()->routeIs('league-table')
                                        ? 'bg-bundesliga/10 text-bundesliga'
                                        : 'text-gray-700 hover:bg-bundesliga/10 hover:text-bundesliga' }}"
                            >
                                Sondertipp
                            </a>

                        </div>


                        {{-- Desktop user / logout --}}
                        <div class="hidden shrink-0 items-center gap-4 sm:flex">

                            <span class="flex items-center gap-2 text-base font-medium text-gray-700">

                                @if (auth()->user()->is_admin && \App\Models\User::where('approved', false)->exists())

                                    <span
                                        class="inline-flex h-5 w-5 items-center justify-center
                                            rounded-full bg-red-600 text-xs font-extrabold text-white"
                                        title="Nicht freigegebene Benutzer vorhanden"
                                        aria-label="Nicht freigegebene Benutzer vorhanden"
                                    >
                                        !
                                    </span>

                                @endif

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


                        {{-- Mobile user / hamburger --}}
                        <div class="flex items-center gap-3 sm:hidden">

                            <span class="flex max-w-32 items-center gap-1.5 truncate text-sm font-medium text-gray-700">

                                @if (auth()->user()->is_admin && \App\Models\User::where('approved', false)->exists())

                                    <span
                                        class="inline-flex h-4 w-4 shrink-0 items-center justify-center
                                            rounded-full bg-red-600 text-[10px] font-extrabold text-white"
                                        title="Nicht freigegebene Benutzer vorhanden"
                                        aria-label="Nicht freigegebene Benutzer vorhanden"
                                    >
                                        !
                                    </span>

                                @endif

                                {{ auth()->user()->name }}

                            </span>

                            <button
                                type="button"
                                onclick="document.getElementById('mobile-menu').classList.toggle('hidden')"
                                class="inline-flex h-10 w-10 items-center justify-center rounded-lg
                                    border border-gray-300 bg-white text-gray-700
                                    transition hover:border-bundesliga hover:bg-bundesliga/5
                                    hover:text-bundesliga focus:outline-none
                                    focus:ring-2 focus:ring-bundesliga focus:ring-offset-2"
                                aria-label="Menü öffnen"
                                aria-controls="mobile-menu"
                            >

                                <svg
                                    class="h-6 w-6"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                    aria-hidden="true"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M4 6h16M4 12h16M4 18h16"
                                    />
                                </svg>

                            </button>

                        </div>

                    </div>


                    {{-- Mobile navigation --}}
                    <div
                        id="mobile-menu"
                        class="hidden border-t border-gray-200 pb-4 pt-3 sm:hidden"
                    >

                        <div class="space-y-1">

                            <a
                                href="{{ route('matches') }}"
                                class="block rounded-lg px-4 py-3 text-sm font-medium transition
                                    {{ request()->routeIs('matches')
                                        ? 'bg-bundesliga/10 text-bundesliga'
                                        : 'text-gray-700 hover:bg-bundesliga/10 hover:text-bundesliga' }}"
                            >
                                Tippen
                            </a>

                            <a
                                href="{{ route('overview') }}"
                                class="block rounded-lg px-4 py-3 text-sm font-medium transition
                                    {{ request()->routeIs('overview')
                                        ? 'bg-bundesliga/10 text-bundesliga'
                                        : 'text-gray-700 hover:bg-bundesliga/10 hover:text-bundesliga' }}"
                            >
                                Tippübersicht
                            </a>

                            <a
                                href="{{ route('user-table') }}"
                                class="block rounded-lg px-4 py-3 text-sm font-medium transition
                                    {{ request()->routeIs('user-table')
                                        ? 'bg-bundesliga/10 text-bundesliga'
                                        : 'text-gray-700 hover:bg-bundesliga/10 hover:text-bundesliga' }}"
                            >
                                Nutzertabelle
                            </a>

                            <a
                                href="{{ route('league-table') }}"
                                class="block rounded-lg px-4 py-3 text-sm font-medium transition
                                    {{ request()->routeIs('league-table')
                                        ? 'bg-bundesliga/10 text-bundesliga'
                                        : 'text-gray-700 hover:bg-bundesliga/10 hover:text-bundesliga' }}"
                            >
                                Ligatabelle
                            </a>

                        </div>


                        {{-- Mobile logout --}}
                        <div class="mt-3 border-t border-gray-200 pt-3">

                            <form method="POST" action="{{ route('logout') }}">
                                @csrf

                                <button
                                    type="submit"
                                    class="w-full rounded-lg border border-bundesliga/30 bg-bundesliga/10
                                        px-4 py-3 text-left text-sm font-medium text-bundesliga
                                        transition hover:bg-bundesliga hover:text-white
                                        focus:outline-none focus:ring-2
                                        focus:ring-bundesliga focus:ring-offset-2"
                                >
                                    Ausloggen
                                </button>

                            </form>

                        </div>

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