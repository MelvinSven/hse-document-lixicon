<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Document Master List') — PT Lixicon Indonesia</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-ink-100 text-ink-900 antialiased">

@php
    /*
     * The areas of the application, and the colour each one owns. A hue means
     * one thing everywhere: the navigation link, the page heading and the
     * dashboard tile for the same subject all wear it, so you can see where you
     * are before you read where you are. The tokens are defined and reasoned
     * about in resources/css/app.css.
     *
     * Dashboard is deliberately the one without a hue. It is not an area of the
     * archive, it is the view of all of them at once, so it wears ink and white
     * — which also keeps the real hues reading as a set rather than one more
     * colour competing along the bar.
     *
     * Class names are written out in full rather than composed, because the
     * Tailwind scanner reads this file as text and would never find
     * "text-{$hue}-600".
     *
     *   nav    the glyph on the bar, which is white as of 2026-08-26
     *   chip   the wash behind the link you are on
     *   badge  the filled square beside the page heading
     */
    $areas = [
        'home' => ['icon' => 'dashboard', 'nav' => 'text-ink-900', 'chip' => 'bg-ink-900/10', 'badge' => 'bg-ink-900'],
        'sop' => ['icon' => 'register', 'nav' => 'text-sop-600', 'chip' => 'bg-sop-600/10', 'badge' => 'bg-sop-600'],
        'form' => ['icon' => 'form', 'nav' => 'text-form-600', 'chip' => 'bg-form-600/10', 'badge' => 'bg-form-600'],
        'record' => ['icon' => 'upload', 'nav' => 'text-record-600', 'chip' => 'bg-record-600/10', 'badge' => 'bg-record-600'],
        'log' => ['icon' => 'clock', 'nav' => 'text-log-600', 'chip' => 'bg-log-600/10', 'badge' => 'bg-log-600'],
        'people' => ['icon' => 'users', 'nav' => 'text-people-600', 'chip' => 'bg-people-600/10', 'badge' => 'bg-people-600'],
        'grant' => ['icon' => 'key', 'nav' => 'text-grant-600', 'chip' => 'bg-grant-600/10', 'badge' => 'bg-grant-600'],
        'video' => ['icon' => 'video', 'nav' => 'text-video-600', 'chip' => 'bg-video-600/10', 'badge' => 'bg-video-600'],
        'photo' => ['icon' => 'photo', 'nav' => 'text-photo-600', 'chip' => 'bg-photo-600/10', 'badge' => 'bg-photo-600'],
    ];

    /* Activity, Users and Roles are admin-only. The routes enforce it; this only
       keeps a link out of sight that would 403 anyway. */
    $nav = [
        'dashboard' => ['Dashboard', 'home'],
        'sops.index' => ['Master List', 'sop'],
        'records.index' => ['Unggahan', 'record'],
        'videos.index' => ['Video', 'video'],
        'photo-albums.index' => ['Dokumentasi Foto', 'photo'],
    ];

    if (auth()->user()?->isAdmin()) {
        $nav += [
            'activity' => ['Aktivitas', 'log'],
            'admin.users.index' => ['Pengguna', 'people'],
            'admin.roles.index' => ['Peran', 'grant'],
        ];
    }

    /* Which area this page belongs to, for the badge beside its heading. Matched
       on the route name, so every screen under an area inherits it: a form's own
       page is violet like the form tile, an SOP's own page blue like the
       register. Falls back to the neutral badge, so a route named by none of
       these still renders. */
    $area = 'home';

    foreach ([
        'admin.users.*' => 'people',
        'admin.roles.*' => 'grant',
        'activity' => 'log',
        'activity.*' => 'log',
        'sops.*' => 'sop',
        'documents.*' => 'sop',
        'forms.*' => 'form',
        'templates.*' => 'form',
        'records.*' => 'record',
        'videos.*' => 'video',
        'photo-albums.*' => 'photo',
        'photos.*' => 'photo',
        'search' => 'record',
    ] as $pattern => $candidate) {
        if (request()->routeIs($pattern)) {
            $area = $candidate;
            break;
        }
    }
@endphp

{{-- relative, because the small-screen navigation hangs off the bottom of
     this bar rather than pushing the page down. See the <details> below. --}}
<header class="relative border-b border-ink-200 bg-white">
    <div class="mx-auto flex max-w-7xl items-center gap-4 px-4 py-3 sm:px-6">
        <a href="{{ route('sops.index') }}" class="flex items-center gap-3 sm:gap-4">
            {{-- alt is empty on purpose. The logo carries the company name in its
                 own wordmark and the text beside it says the same thing again;
                 announcing both would read the name twice to a screen reader,
                 and "Document Master List" already labels this link.

                 The intrinsic size is declared so the bar does not reflow around
                 the image while it loads. --}}
            <img src="{{ asset('lixicon-logo.png') }}" alt="" width="2000" height="2074"
                 class="h-9 w-auto shrink-0">
            {{-- Stacked, company name underneath (2026-08-27). Side by side it
                 read as one long title; under the name it reads as what it is,
                 an owner line. Stacking costs no width, so it no longer hides on
                 a narrow screen either. --}}
            <span class="flex flex-col leading-tight">
                <span class="text-sm font-semibold tracking-tight text-ink-900">Document Master List</span>
                <span class="text-xs tracking-wide text-ink-400">PT LIXICON INDONESIA</span>
            </span>
        </a>

        {{-- The bar itself, from lg up. Below that it does not fit: an Admin
             carries seven links plus Keluar, and the logo and owner line take
             the left half of a phone on their own. It used to wrap onto a
             second and third row, which pushed the page heading off the first
             screen. --}}
        <nav class="ml-auto hidden items-center gap-1 text-sm lg:flex">
            @foreach ($nav as $route => [$label, $key])
                {{-- The glyph carries the colour, the label carries the words.
                     Tinting the text as well would put six different contrast
                     ratios along one bar to say what the icon already says. --}}
                <a href="{{ route($route) }}"
                   class="flex items-center gap-1.5 rounded px-2.5 py-1.5 transition {{ request()->routeIs($route) ? $areas[$key]['chip'].' font-medium text-ink-900' : 'text-ink-600 hover:bg-ink-100 hover:text-ink-900' }}">
                    <span class="{{ $areas[$key]['nav'] }}">
                        @include('partials.icon', ['name' => $areas[$key]['icon'], 'class' => 'h-4 w-4'])
                    </span>
                    {{ $label }}
                </a>
            @endforeach
            <form action="{{ route('logout') }}" method="POST" class="ml-2">
                @csrf
                <button type="submit" class="flex items-center gap-1.5 rounded px-2.5 py-1.5 text-ink-600 transition hover:bg-ink-100 hover:text-ink-900">
                    @include('partials.icon', ['name' => 'logout', 'class' => 'h-4 w-4'])
                    Keluar
                </button>
            </form>
        </nav>

        {{-- The same links, folded away, below lg.

             <details> rather than an Alpine component, which is the one place
             in this application that reaches for markup instead. Every other
             piece of interactivity here degrades to something the server
             answers — the finder falls back to a plain GET, the uploader to a
             normal form post — but a navigation bar has no server-side fallback
             to fall back to. x-cloak plus x-show would leave the panel hidden
             for good if the bundle failed to boot, and the whole site would be
             unreachable from a phone. details/summary needs no script at all,
             carries its own expanded state for a screen reader, and closes by
             itself on the full page load every link here causes.

             `group` and `group-open:` are what swap the two glyphs; `list-none`
             takes the disclosure triangle off, with the Safari half of that in
             app.css. --}}
        {{-- No `relative` here, deliberately. The panel below is positioned
             against the <header>, which is what `inset-x-0 top-full` is written
             for: full page width, hanging off the bottom of the bar. Position
             this element too and the panel resolves against it instead — a
             40px-wide summary — and the menu renders as a sliver of wrapped
             text in the corner. --}}
        <details class="group ml-auto lg:hidden">
            {{-- The button is the span inside, not the summary itself. A
                 summary carrying display:flex stops being a list-item, and
                 Safari used to stop toggling the details along with it — so
                 the summary keeps its own display and the layout happens one
                 level down. list-none plus the WebKit rule in app.css are what
                 take the triangle off instead. --}}
            <summary class="nav-toggle cursor-pointer list-none rounded-md focus-visible:ring-2 focus-visible:ring-accent focus-visible:outline-none">
                <span class="sr-only">Menu navigasi</span>
                <span class="flex h-10 w-10 items-center justify-center rounded-md text-ink-600 transition hover:bg-ink-100 hover:text-ink-900">
                    <span class="group-open:hidden">
                        @include('partials.icon', ['name' => 'menu', 'class' => 'h-6 w-6'])
                    </span>
                    <span class="hidden group-open:block">
                        @include('partials.icon', ['name' => 'close', 'class' => 'h-6 w-6'])
                    </span>
                </span>
            </summary>

            {{-- Hung off the header rather than placed in the flow: opening the
                 menu should not shove the page heading down and then pull it
                 back up again when a link is picked. Full width, so the tap
                 targets are rows rather than a narrow card in the corner. --}}
            <nav class="absolute inset-x-0 top-full z-30 border-b border-ink-200 bg-white shadow-lg">
                <div class="mx-auto max-w-7xl px-2 py-2 sm:px-4">
                    @foreach ($nav as $route => [$label, $key])
                        <a href="{{ route($route) }}"
                           class="flex items-center gap-3 rounded px-3 py-3 text-sm transition {{ request()->routeIs($route) ? $areas[$key]['chip'].' font-medium text-ink-900' : 'text-ink-600 hover:bg-ink-100 hover:text-ink-900' }}">
                            <span class="{{ $areas[$key]['nav'] }}">
                                @include('partials.icon', ['name' => $areas[$key]['icon'], 'class' => 'h-5 w-5'])
                            </span>
                            {{ $label }}
                        </a>
                    @endforeach
                    <form action="{{ route('logout') }}" method="POST" class="mt-1 border-t border-ink-200 pt-1">
                        @csrf
                        <button type="submit" class="flex w-full items-center gap-3 rounded px-3 py-3 text-sm text-ink-600 transition hover:bg-ink-100 hover:text-ink-900">
                            @include('partials.icon', ['name' => 'logout', 'class' => 'h-5 w-5'])
                            Keluar
                        </button>
                    </form>
                </div>
            </nav>
        </details>
    </div>
</header>

<main class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
    @yield('breadcrumbs')

    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div class="flex items-center gap-3">
            {{-- The colour the navigation link wore, repeated here, so arriving
                 on a page confirms which one you clicked. --}}
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-white {{ $areas[$area]['badge'] }}">
                @include('partials.icon', ['name' => $areas[$area]['icon'], 'class' => 'h-6 w-6'])
            </span>
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">@yield('heading')</h1>
                @hasSection('subheading')
                    <p class="mt-1 text-sm text-ink-600">@yield('subheading')</p>
                @endif
            </div>
        </div>
        <div class="flex gap-2">@yield('actions')</div>
    </div>

    @include('partials.flash')

    @yield('content')
</main>

</body>
</html>
