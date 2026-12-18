<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-svh bg-brand font-sans text-ink antialiased">
        {{--
            On desktop, five yard photos rotate behind the card, under a layer of the brand blue (T98). Below lg they are
            hidden and lazy, so the phone never downloads them. Each photo keeps its own framing.
        --}}
        @php
            $photos = [
                ['file' => 'yard-inspector.webp', 'class' => 'object-[50%_60%]'],
                ['file' => 'reefer-technician.webp', 'class' => 'auth-photo object-[50%_45%] [animation-delay:7s]'],
                ['file' => 'reach-stacker.webp', 'class' => 'auth-photo object-[50%_70%] [animation-delay:15s]'],
                ['file' => 'container-stacks.webp', 'class' => 'auth-photo object-[50%_75%] [animation-delay:23s]'],
                ['file' => 'yard-night.webp', 'class' => 'auth-photo auth-photo-last object-[50%_70%] [animation-delay:31s]'],
            ];
        @endphp
        <div aria-hidden="true" class="fixed inset-0 hidden lg:block">
            @foreach ($photos as $photo)
                <img src="{{ asset('images/login/'.$photo['file']) }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover {{ $photo['class'] }}">
            @endforeach
            <div class="absolute inset-0 bg-linear-to-b from-brand/35 to-brand/55"></div>
        </div>

        <div class="relative flex min-h-svh flex-col items-center justify-center gap-6 px-4 py-8">
            {{-- On the phone the card keeps less padding and the fields are taller, so they take more of the screen (T98). A wide card holds the branches to choose from (T144). --}}
            <flux:card :class="(($wide ?? false) ? 'max-w-190' : 'max-w-135').' flex w-full flex-col gap-6 p-10 shadow-auth! max-md:px-5 max-md:py-8 max-md:[&_input[data-flux-control]]:h-12!'">
                <img src="{{ asset('images/sigla-logo-cropped.png') }}" alt="SIGLA, Powered by Macromar" class="h-auto w-50 max-w-full self-center">

                {{ $slot }}
            </flux:card>

            <span class="text-center text-sm text-white lg:rounded-full lg:bg-brand/70 lg:px-3.5 lg:py-1">SIGLA 2.0 · Acceso solo para personal autorizado</span>
        </div>

        @fluxScripts
    </body>
</html>
