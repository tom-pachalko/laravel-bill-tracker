<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="Track recurring subscriptions and upcoming payments in one place.">

        <title>{{ config('app.name', 'Bill Tracker') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=fraunces:500,600|source-sans-3:400,500,600&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/css/landing.css', 'resources/js/app.js'])
    </head>
    <body class="font-body antialiased text-[color:var(--landing-ink)]">
        <div class="landing-shell min-h-screen">
            <main class="mx-auto flex min-h-screen w-full max-w-5xl flex-col justify-center px-6 py-16 sm:px-8">
                <div class="max-w-2xl">
                    <p class="landing-fade font-display text-5xl font-semibold leading-[1.05] tracking-tight sm:text-6xl lg:text-7xl">
                        {{ config('app.name', 'Bill Tracker') }}
                    </p>

                    <h1 class="landing-fade landing-fade-delay mt-6 text-2xl font-medium leading-snug text-[color:var(--landing-ink)] sm:text-3xl">
                        Know what you pay—and when—before it hits.
                    </h1>

                    <p class="landing-fade landing-fade-delay-2 mt-4 max-w-xl text-lg leading-relaxed text-[color:var(--landing-muted)]">
                        Track recurring subscriptions and upcoming payments in one calm place.
                    </p>

                    <div class="landing-fade landing-fade-delay-2 mt-10 flex flex-wrap items-center gap-3">
                        <a
                            href="{{ route('register') }}"
                            class="inline-flex items-center justify-center rounded-md bg-[color:var(--landing-accent)] px-6 py-3 text-base font-semibold text-white transition hover:bg-[color:var(--landing-accent-hover)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[color:var(--landing-accent)] focus-visible:ring-offset-2"
                        >
                            Register
                        </a>
                        <a
                            href="{{ route('login') }}"
                            class="inline-flex items-center justify-center rounded-md border border-[color:var(--landing-ink)]/20 bg-white/70 px-6 py-3 text-base font-semibold text-[color:var(--landing-ink)] backdrop-blur transition hover:border-[color:var(--landing-ink)]/40 hover:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-[color:var(--landing-accent)] focus-visible:ring-offset-2"
                        >
                            Log in
                        </a>
                    </div>
                </div>
            </main>
        </div>
    </body>
</html>
