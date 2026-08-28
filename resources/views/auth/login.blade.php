<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — Document Master List</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
{{--
    Two panels on a wide screen, one column on a narrow one.

    The left panel is the building itself — no copy over it. A photograph
    carries whose system this is faster than a sentence does, and text laid over
    a facade shot has to fight the sky behind it at every window width. The
    identity it used to caption now sits above the form on the right, where it
    reads on every screen size instead of only wide ones.

    The panel is hidden below lg. On a phone it would push the form off the
    fold, and the form is the only thing anyone came here to use.
--}}
<body class="h-full bg-ink-100 text-ink-900 antialiased">

<div class="flex min-h-full flex-col lg:flex-row">

    {{-- Brand panel: the photograph, and nothing else. aria-hidden with an
         empty alt — it carries no information the form does not already give.

         The accent wash over it ties the panel to the button on the other side
         of the fold, and drops the photograph's contrast so it reads as a
         ground rather than as a second thing to look at. It carries no text, so
         the opacity is chosen for that balance alone and not for legibility. --}}
    <div class="relative hidden lg:block lg:w-[46%] lg:shrink-0">
        <img src="{{ asset('foto-lixicon.png') }}" alt="" aria-hidden="true"
             class="h-full min-h-screen w-full object-cover object-left">
        <div class="absolute inset-0 bg-accent/45" aria-hidden="true"></div>
    </div>

    {{-- Sign-in panel --}}
    <div class="flex flex-1 items-center justify-center px-4 py-12 sm:px-8">
        <div class="w-full max-w-sm">

            {{-- The identity, on every screen size now that the left panel
                 carries none. --}}
            <div class="mb-8 flex items-center gap-3">
                <img src="{{ asset('lixicon-logo.png') }}" alt="Logo PT Lixicon Indonesia"
                     class="h-12 w-12 rounded-lg border border-ink-200 bg-white object-contain p-1.5">
                <div>
                    <p class="text-sm font-semibold text-ink-900">Document Master List</p>
                    <p class="text-xs text-ink-600">PT Lixicon Indonesia</p>
                </div>
            </div>

            <h1 class="text-2xl font-semibold tracking-tight text-ink-900">Masuk</h1>
            <p class="mt-1 text-sm text-ink-600">Gunakan akun departemen Anda untuk melanjutkan.</p>

            <form action="{{ route('login') }}" method="POST" class="mt-6 space-y-5 rounded-lg border border-ink-200 bg-white p-6 shadow-sm">
                @csrf

                {{-- One message, not a list: the controller answers a failed
                     attempt with a single error that names neither which half
                     was wrong nor whether the username exists. --}}
                @if ($errors->any())
                    <div role="alert" class="flex items-start gap-2 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-900">
                        @include('partials.icon', ['name' => 'warning', 'class' => 'mt-0.5 h-4 w-4 shrink-0'])
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <div>
                    <label for="username" class="block text-sm font-medium text-ink-800">Nama Pengguna</label>
                    {{-- No default value. It used to arrive pre-filled with
                         "admin", which named the one account worth attacking on
                         a screen anyone can reach. --}}
                    <input id="username" name="username" type="text" required autofocus autocomplete="username"
                           value="{{ old('username') }}"
                           class="mt-1.5 w-full rounded-md border border-ink-200 px-3 py-2 text-sm transition focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none">
                </div>

                <div x-data="{ show: false }">
                    <label for="password" class="block text-sm font-medium text-ink-800">Kata Sandi</label>
                    <div class="relative mt-1.5">
                        {{-- :type rather than a swapped input, so the field keeps
                             its value, focus and autofill entry when revealed. --}}
                        <input id="password" name="password" required autocomplete="current-password"
                               x-bind:type="show ? 'text' : 'password'" type="password"
                               class="w-full rounded-md border border-ink-200 py-2 pr-10 pl-3 text-sm transition focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none">
                        <button type="button" x-on:click="show = ! show"
                                x-bind:aria-label="show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                class="absolute inset-y-0 right-0 flex items-center px-3 text-ink-400 transition hover:text-ink-800 focus-visible:text-accent focus-visible:outline-none">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.964-7.178z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path x-show="show" x-cloak stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <label class="flex items-center gap-2 text-sm text-ink-600">
                    <input type="checkbox" name="remember" value="1" class="rounded border-ink-200 text-accent focus:ring-accent">
                    Tetap masuk
                </label>

                <button type="submit" class="w-full rounded-md bg-accent px-4 py-2.5 text-sm font-medium text-white transition hover:bg-accent-dark focus-visible:ring-2 focus-visible:ring-accent focus-visible:ring-offset-2 focus-visible:outline-none">
                    Masuk
                </button>
            </form>

            <p class="mt-6 text-center text-xs text-ink-400">
                Lupa kata sandi? Hubungi HRD untuk penyetelan ulang.
            </p>
        </div>
    </div>

</div>

</body>
</html>
