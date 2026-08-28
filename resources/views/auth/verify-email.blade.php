<div class="min-h-screen bg-gray-50 px-4 py-8 text-gray-900">

    <div class="mx-auto flex min-h-[70vh] max-w-md items-center justify-center">

        <div class="w-full rounded-2xl border border-gray-200 bg-white p-6 shadow-sm sm:p-8">

            <div class="text-center">

                <img
                    src="{{ asset('images/Bundesliga-logo.png') }}"
                    alt="Bundesliga"
                    class="mx-auto mb-6 h-12 w-auto"
                >

                <h1 class="text-2xl font-extrabold text-gray-900">
                    E-Mail-Adresse bestätigen
                </h1>

                <p class="mt-3 text-sm leading-6 text-gray-600">
                    Wir haben dir eine E-Mail an
                    <span class="font-bold text-gray-900">
                        {{ auth()->user()->email }}
                    </span>
                    geschickt.
                </p>

                <p class="mt-2 text-sm leading-6 text-gray-600">
                    Bitte klicke auf den Link in der E-Mail,
                    um deine E-Mail-Adresse zu bestätigen.
                </p>

                <form
                    method="POST"
                    action="{{ route('verification.send') }}"
                    class="mt-6"
                >
                    @csrf

                    <button
                        type="submit"
                        class="w-full rounded-xl bg-bundesliga px-5 py-3
                            text-sm font-extrabold text-white shadow-sm
                            transition hover:opacity-90"
                    >
                        Bestätigungs-E-Mail erneut senden
                    </button>
                </form>

                @if (session('status') === 'verification-link-sent')
                    <p class="mt-4 text-sm font-semibold text-green-600">
                        ✓ Eine neue Bestätigungs-E-Mail wurde gesendet.
                    </p>
                @endif

                <form
                    method="POST"
                    action="{{ route('logout') }}"
                    class="mt-4"
                >
                    @csrf

                    <button
                        type="submit"
                        class="text-sm font-semibold text-gray-500
                            transition hover:text-bundesliga"
                    >
                        Abmelden
                    </button>
                </form>

            </div>

        </div>

    </div>

</div>