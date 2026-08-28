@extends('layouts.app')

@section('content')

<div class="min-h-screen flex items-center justify-center px-4 py-6 sm:p-6">

    <div class="w-full max-w-md">

        {{-- Header --}}
        <div class="mb-6 flex items-center gap-3 sm:gap-4">

            <img
                src="{{ asset('images/Bundesliga-logo.png') }}"
                alt="Bundesliga"
                class="h-12 w-auto sm:h-16"
            >

            <div class="min-w-0">

                <h1 class="text-2xl font-bold tracking-tight text-gray-900 sm:text-3xl">
                    Bundesliga Tipps
                </h1>

                <div class="mt-1 h-1 w-full rounded-full bg-bundesliga"></div>

            </div>

        </div>


        {{-- Card --}}
        <div class="rounded-xl border border-gray-200 bg-gray-100 p-4 shadow-sm sm:p-6">

            <h2 class="text-lg font-bold text-gray-900 sm:text-xl">
                Benutzer freischalten
            </h2>

            <p class="mt-2 text-sm text-gray-600">
                Ein neuer Benutzer wartet auf deine Freischaltung.
            </p>


            {{-- User information --}}
            <div class="mt-6 space-y-4 rounded-lg border border-gray-200 bg-white p-4">

                <div>

                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                        Name
                    </p>

                    <p class="mt-1 font-semibold text-gray-900">
                        {{ $user->name }}
                    </p>

                </div>


                <div>

                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                        E-Mail
                    </p>

                    <p class="mt-1 break-all font-semibold text-gray-900">
                        {{ $user->email }}
                    </p>

                </div>


                <div>

                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                        Status
                    </p>

                    <p class="mt-1 font-semibold {{ $user->approved ? 'text-green-600' : 'text-orange-500' }}">
                        {{ $user->approved ? 'Bereits freigeschaltet' : 'Wartet auf Freischaltung' }}
                    </p>

                </div>

            </div>


            {{-- Status message --}}
            @if (session('status'))

                <div class="mt-5 rounded-lg border border-green-200 bg-green-50 p-3 text-sm font-medium text-green-700">
                    {{ session('status') }}
                </div>

            @endif


            @if (!$user->approved)

                {{-- Approve --}}
                <form
                    method="POST"
                    action="{{ request()->fullUrl() }}"
                    class="mt-6"
                >

                    @csrf

                    <button
                        type="submit"
                        class="w-full rounded-lg bg-green-600 p-3
                            font-semibold text-white transition
                            hover:bg-green-700
                            focus:outline-none
                            focus:ring-2
                            focus:ring-green-600
                            focus:ring-offset-2"
                    >
                        Benutzer freischalten
                    </button>

                </form>

            @else

                <div class="mt-6 rounded-lg bg-green-50 p-4 text-center">

                    <p class="font-semibold text-green-700">
                        Dieser Benutzer wurde bereits freigeschaltet.
                    </p>

                </div>

            @endif


            <div class="mt-5 text-center">

                <a
                    href="{{ route('matches') }}"
                    class="text-sm font-medium text-bundesliga hover:underline"
                >
                    Zurück zur Website
                </a>

            </div>

        </div>

    </div>

</div>

@endsection