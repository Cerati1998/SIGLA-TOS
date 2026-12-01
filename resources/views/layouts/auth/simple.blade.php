<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-svh bg-brand font-sans text-ink antialiased">
        <div class="flex min-h-svh flex-col items-center justify-center gap-6 px-4 py-8">
            {{-- On the phone the card keeps less padding and the fields are taller, so they take more of the screen (T98). --}}
            <flux:card class="flex w-full max-w-135 flex-col gap-6 p-10 shadow-auth! max-md:px-5 max-md:py-8 max-md:[&_input[data-flux-control]]:h-12!">
                <img src="{{ asset('images/sigla-logo-cropped.png') }}" alt="SIGLA, Powered by Macromar" class="h-auto w-50 max-w-full self-center">

                {{ $slot }}
            </flux:card>

            <span class="text-center text-sm text-white">SIGLA 2.0 · Acceso solo para personal autorizado</span>
        </div>

        @fluxScripts
    </body>
</html>
