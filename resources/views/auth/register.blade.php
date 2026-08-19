@extends('layouts.app')

    @section('content') 
    
        <div class="min-h-screen flex items-center justify-center px-4 py-6 sm:p-6"> <div class="w-full max-w-md">

            <div class="mb-2 flex items-center gap-3 sm:gap-4">

                <img
                    src="{{ asset('images/Bundesliga-logo.svg') }}"
                    alt="Bundesliga"
                    class="h-12 w-auto sm:h-18"
                >

                <div class="min-w-0">

                    <h1 class="text-2xl font-bold tracking-tight text-gray-900 sm:text-4xl">
                        Bundesliga Tipps
                    </h1>

                    <div class="mt-1 h-1 w-full rounded-full bg-bundesliga sm:w-78"></div>

                </div>

            </div>


            <p class="mb-6 text-sm text-black">
                Erstelle deinen Account.
            </p>


            <div class="rounded-xl border border-gray-200 bg-gray-100 p-4 shadow-sm sm:p-6">

                <form
                    method="POST"
                    action="{{ route('register.store') }}"
                    class="space-y-5"
                >

                    @csrf


                    <div>

                        <label
                            for="name"
                            class="mb-1 block text-sm font-medium text-gray-700"
                        >
                            Name
                        </label>

                        <input
                            id="name"
                            name="name"
                            type="text"
                            value="{{ old('name') }}"
                            required
                            autofocus
                            autocomplete="name"
                            class="w-full rounded-lg border border-gray-300 bg-white p-3
                                text-base outline-none transition
                                focus:border-bundesliga focus:ring-2 focus:ring-bundesliga/50"
                        >

                        @error('name')

                            <p class="mt-1 text-sm text-bundesliga">
                                {{ $message }}
                            </p>

                        @enderror

                    </div>


                    <div>

                        <label
                            for="email"
                            class="mb-1 block text-sm font-medium text-gray-700"
                        >
                            Email
                        </label>

                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            required
                            autocomplete="email"
                            class="w-full rounded-lg border border-gray-300 bg-white p-3
                                text-base outline-none transition
                                focus:border-bundesliga focus:ring-2 focus:ring-bundesliga/50"
                        >

                        @error('email')

                            <p class="mt-1 text-sm text-bundesliga">
                                {{ $message }}
                            </p>

                        @enderror

                    </div>


                    <div>

                        <label
                            for="password"
                            class="mb-1 block text-sm font-medium text-gray-700"
                        >
                            Passwort
                        </label>

                        <input
                            id="password"
                            name="password"
                            type="password"
                            required
                            autocomplete="new-password"
                            class="w-full rounded-lg border border-gray-300 bg-white p-3
                                text-base outline-none transition
                                focus:border-bundesliga focus:ring-2 focus:ring-bundesliga/50"
                        >

                        @error('password')

                            <p class="mt-1 text-sm text-bundesliga">
                                {{ $message }}
                            </p>

                        @enderror

                    </div>


                    <div>

                        <label
                            for="password_confirmation"
                            class="mb-1 block text-sm font-medium text-gray-700"
                        >
                            Passwort bestätigen
                        </label>

                        <input
                            id="password_confirmation"
                            name="password_confirmation"
                            type="password"
                            required
                            autocomplete="new-password"
                            class="w-full rounded-lg border border-gray-300 bg-white p-3
                                text-base outline-none transition
                                focus:border-bundesliga focus:ring-2 focus:ring-bundesliga/50"
                        >

                    </div>


                    <button
                        type="submit"
                        class="w-full rounded-lg bg-bundesliga/80 p-3 font-semibold text-white
                            transition hover:bg-bundesliga focus:outline-none
                            focus:ring-2 focus:ring-bundesliga focus:ring-offset-2"
                    >
                        Registrieren
                    </button>

                </form>

            </div>


            <p class="mt-6 text-sm text-gray-700">
                Du hast schon einen Account?

                <a
                    href="{{ route('login') }}"
                    class="font-medium text-bundesliga hover:underline"
                >
                    Einloggen
                </a>
            </p>


            <p class="mt-6 text-sm text-gray-700">
                Nach der Registrierung muss dein Account zunächst vom Betreiber freigeschaltet werden.
            </p>

        </div>
    </div>

@endsection
