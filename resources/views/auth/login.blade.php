<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — Document Master List</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
{{--
    Built to the reference in public/contoh login ems.png, so this screen and
    the EMS sign-in read as one company rather than two systems.

    Form on the left, photograph on the right. The form panel is the narrower of
    the two and sits on white over a faint dot grid; the photograph fills the
    rest under an accent wash.

    The fields are underlines rather than boxes, each with a leading glyph and a
    placeholder where a visible label used to be. The labels are still there for
    screen readers — a placeholder is not a label, and it disappears the moment
    anyone types.

    The photograph is hidden below lg. On a phone it would push the form off the
    fold, and the form is the only thing anyone came here to use.
--}}
<body class="h-full bg-white text-ink-900 antialiased">

<div class="flex min-h-full flex-col lg:flex-row">

    {{-- Sign-in panel.

         The dot grid is one decorative rule with no Tailwind utility worth
         inventing, so it is written here: 1px dots on a 22px pitch, light
         enough to read as paper texture rather than as a grid to align to. --}}
    <div class="flex flex-1 items-center justify-center px-6 py-12 sm:px-10 lg:w-[42%] lg:flex-none"
         style="background-image: radial-gradient(circle, rgb(148 163 184 / 0.25) 1px, transparent 1px); background-size: 22px 22px;">
        <div class="w-full max-w-[26rem]">

            {{-- The mark carries the wordmark, so it stands alone: setting the
                 company name beside it would say it twice. --}}
            <img src="{{ asset('lixicon-logo.png') }}" alt="PT Lixicon Indonesia" class="h-24 w-auto">

            <h1 class="mt-10 text-4xl font-semibold tracking-tight text-ink-900">Masuk</h1>
            <p class="mt-2 text-sm text-ink-600">Masuk untuk melanjutkan.</p>

            <form action="{{ route('login') }}" method="POST" class="mt-8">
                @csrf

                {{-- One message, not a list: the controller answers a failed
                     attempt with a single error that names neither which half
                     was wrong nor whether the username exists. --}}
                @if ($errors->any())
                    <div role="alert" class="mb-6 flex items-start gap-2 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-900">
                        @include('partials.icon', ['name' => 'warning', 'class' => 'mt-0.5 h-4 w-4 shrink-0'])
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                {{-- focus-within on the row, so the underline answers the moment
                     the field is focused. --}}
                <div class="flex items-center gap-3 border-b border-ink-200 py-2.5 transition focus-within:border-accent">
                    <span class="text-ink-400">
                        @include('partials.icon', ['name' => 'user', 'class' => 'h-5 w-5'])
                    </span>
                    <label for="username" class="sr-only">Nama Pengguna</label>
                    {{-- No default value. It used to arrive pre-filled with
                         "admin", which named the one account worth attacking on
                         a screen anyone can reach. --}}
                    <input id="username" name="username" type="text" required autofocus autocomplete="username"
                           placeholder="Nama Pengguna" value="{{ old('username') }}"
                           class="w-full border-0 bg-transparent p-0 text-base text-ink-900 placeholder:text-ink-400 focus:ring-0 focus:outline-none">
                </div>

                <div x-data="{ show: false }"
                     class="mt-7 flex items-center gap-3 border-b border-ink-200 py-2.5 transition focus-within:border-accent">
                    <span class="text-ink-400">
                        @include('partials.icon', ['name' => 'lock', 'class' => 'h-5 w-5'])
                    </span>
                    <label for="password" class="sr-only">Kata Sandi</label>
                    {{-- x-bind:type rather than a swapped input, so the field
                         keeps its value, focus and autofill entry when
                         revealed. --}}
                    <input id="password" name="password" required autocomplete="current-password"
                           x-bind:type="show ? 'text' : 'password'" type="password" placeholder="Kata Sandi"
                           class="w-full border-0 bg-transparent p-0 text-base text-ink-900 placeholder:text-ink-400 focus:ring-0 focus:outline-none">
                    <button type="button" x-on:click="show = ! show"
                            x-bind:aria-label="show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                            class="shrink-0 text-ink-400 transition hover:text-ink-800 focus-visible:text-accent focus-visible:outline-none">
                        <span x-show="! show">
                            @include('partials.icon', ['name' => 'eye', 'class' => 'h-5 w-5'])
                        </span>
                        <span x-cloak x-show="show">
                            @include('partials.icon', ['name' => 'eye-off', 'class' => 'h-5 w-5'])
                        </span>
                    </button>
                </div>

                <label class="mt-7 flex items-center gap-2.5 text-sm text-ink-600">
                    <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-ink-200 text-accent focus:ring-accent">
                    Ingat saya
                </label>

                <button type="submit" class="mt-8 w-full rounded-lg bg-accent px-4 py-3.5 text-sm font-semibold text-white transition hover:bg-accent-dark focus-visible:ring-2 focus-visible:ring-accent focus-visible:ring-offset-2 focus-visible:outline-none">
                    Masuk
                </button>
            </form>

            <p class="mt-8 text-center text-xs text-ink-400">
                Lupa kata sandi? Hubungi Admin untuk penyetelan ulang.
            </p>
            <p class="mt-2 text-center text-xs text-ink-400">
                &copy; {{ date('Y') }} PT Lixicon Indonesia. All Rights Reserved.
            </p>
        </div>
    </div>

    {{-- Brand panel: the photograph, and nothing else. aria-hidden with an
         empty alt — it carries no information the form does not already give.

         The accent wash over it ties the panel to the button on the other side
         of the fold, and drops the photograph's contrast so it reads as a
         ground rather than as a second thing to look at. It carries no text, so
         the opacity is chosen for that balance alone and not for legibility. --}}
    <div class="relative hidden lg:block lg:flex-1">
        <img src="{{ asset('foto-lixicon.png') }}" alt="" aria-hidden="true"
             class="h-full min-h-screen w-full object-cover object-center">
        <div class="absolute inset-0 bg-accent/45" aria-hidden="true"></div>
    </div>

</div>

</body>
</html>
