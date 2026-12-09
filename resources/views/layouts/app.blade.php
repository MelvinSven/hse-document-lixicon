<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Document Master List') — PT Lixicon Indonesia</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{-- Set before first paint, so a hidden sidebar does not flash in on every
         page load. The choice is per browser; the rules live in app.css. --}}
    <script>
        document.documentElement.classList.toggle('sidebar-off', localStorage.getItem('sidebar') === 'off');
        function toggleSidebar() {
            const off = document.documentElement.classList.toggle('sidebar-off');
            localStorage.setItem('sidebar', off ? 'off' : 'on');
        }
    </script>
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
        'tbm' => ['icon' => 'tbm', 'nav' => 'text-tbm-600', 'chip' => 'bg-tbm-600/10', 'badge' => 'bg-tbm-600'],
    ];

    /* Activity, Users and Roles are admin-only. The routes enforce it; this only
       keeps a link out of sight that would 403 anyway. */
    $nav = [
        'dashboard' => ['Dashboard', 'home'],
        'sops.index' => ['Master List', 'sop'],
        'records.index' => ['Unggahan', 'record'],
    ];

    if (auth()->user()?->can('video.view')) {
        $nav['videos.index'] = ['Video', 'video'];
    }

    if (auth()->user()?->can('photo.view')) {
        $nav['photos.index'] = ['Foto', 'photo'];
    }

    /* TBM is the role's own checkbox (or full access); same reasoning as above. */
    if (auth()->user()?->can('tbm')) {
        $nav['tbm.index'] = ['Toolbox Meeting', 'tbm'];
    }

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
        'photos.*' => 'photo',
        'tbm.*' => 'tbm',
        'search' => 'record',
    ] as $pattern => $candidate) {
        if (request()->routeIs($pattern)) {
            $area = $candidate;
            break;
        }
    }
@endphp

{{-- From lg up the navigation is a sidebar (2026-12-09): the top bar had
     grown to ten links and no longer fit on one row. Below lg the top bar
     and its dropdown menu below carry it instead. --}}
<aside data-sidebar class="fixed inset-y-0 left-0 z-30 hidden w-64 flex-col border-r border-ink-200 bg-white lg:flex">
    <div class="flex items-center gap-2 border-b border-ink-200 px-3 py-4">
        <a href="{{ route('sops.index') }}" class="flex min-w-0 items-center gap-2.5">
            {{-- alt is empty on purpose. The logo carries the company name in its
                 own wordmark and the text beside it says the same thing again;
                 announcing both would read the name twice to a screen reader,
                 and "Document Master List" already labels this link.

                 The intrinsic size is declared so the bar does not reflow around
                 the image while it loads. --}}
            <img src="{{ asset('lixicon-logo.png') }}" alt="" width="2000" height="2074"
                 class="h-8 w-auto shrink-0">
            {{-- Stacked, company name underneath (2026-08-27). Side by side it
                 read as one long title; under the name it reads as what it is,
                 an owner line. Stacking costs no width, so it no longer hides on
                 a narrow screen either. --}}
            <span class="flex flex-col leading-tight">
                <span class="whitespace-nowrap text-sm font-semibold tracking-tight text-ink-900">HSE Document Master List</span>
                <span class="whitespace-nowrap text-xs tracking-wide text-ink-400">PT LIXICON INDONESIA</span>
            </span>
        </a>
        <button type="button" onclick="toggleSidebar()" aria-label="Sembunyikan sidebar" title="Sembunyikan sidebar"
                class="ml-auto flex  h-6 w-6 shrink-0 items-center justify-center rounded-md text-ink-600 transition hover:bg-ink-100 hover:text-ink-900">
            @include('partials.icon', ['name' => 'chevron-left', 'class' => 'h-5 w-5'])
        </button>
    </div>

    <nav class="flex flex-1 flex-col gap-0.5 overflow-y-auto p-3 text-sm">
        @foreach ($nav as $route => [$label, $key])
            {{-- The glyph carries the colour, the label carries the words. --}}
            <a href="{{ route($route) }}"
               @if (request()->routeIs($route)) aria-current="page" @endif
               class="flex items-center gap-3 rounded-md px-3 py-2 transition {{ request()->routeIs($route) ? $areas[$key]['chip'].' font-medium text-ink-900' : 'text-ink-600 hover:bg-ink-100 hover:text-ink-900' }}">
                <span class="{{ $areas[$key]['nav'] }}">
                    @include('partials.icon', ['name' => $areas[$key]['icon'], 'class' => 'h-5 w-5'])
                </span>
                {{ $label }}
            </a>
        @endforeach
    </nav>

    <form action="{{ route('logout') }}" method="POST" class="border-t border-ink-200 p-3">
        @csrf
        <button type="submit" class="flex w-full items-center gap-3 rounded-md px-3 py-2 text-sm text-ink-600 transition hover:bg-ink-100 hover:text-ink-900">
            @include('partials.icon', ['name' => 'logout', 'class' => 'h-5 w-5'])
            Keluar
        </button>
    </form>
</aside>

{{-- Shown only while the sidebar is hidden, from lg up (app.css). --}}
<button type="button" data-sidebar-open onclick="toggleSidebar()" aria-label="Tampilkan sidebar" title="Tampilkan sidebar"
        class="fixed left-3 top-3 z-30 hidden h-9 w-9 items-center justify-center rounded-md border border-ink-200 bg-white text-ink-600 shadow-sm transition hover:bg-ink-100 hover:text-ink-900">
    @include('partials.icon', ['name' => 'menu', 'class' => 'h-5 w-5'])
</button>

<div data-sidebar-pad class="lg:pl-64">
{{-- relative, because the small-screen navigation hangs off the bottom of
     this bar rather than pushing the page down. Below lg only; the sidebar
     above takes over from there. See the <details> below. --}}
<header class="relative border-b lg:hidden border-ink-200 bg-white">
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

        {{-- Below lg, dropdowns.js enhances this into a Basecoat Dropdown Menu.
             The details/summary fallback keeps every link reachable if the
             bundle fails to boot. group-open swaps its icons without JS;
             Basecoat's enhanced trigger uses aria-expanded instead. --}}
        {{-- No `relative` here, deliberately. The panel below is positioned
             against the <header>, which is what `inset-x-0 top-full` is written
             for: full page width, hanging off the bottom of the bar. Position
             this element too and the panel resolves against it instead — a
             40px-wide summary — and the menu renders as a sliver of wrapped
             text in the corner. --}}
        <details data-basecoat-menu class="group ml-auto">
            {{-- The button is the span inside, not the summary itself. A
                 summary carrying display:flex stops being a list-item, and
                 Safari used to stop toggling the details along with it — so
                 the summary keeps its own display and the layout happens one
                 level down. list-none plus the WebKit rule in app.css are what
                 take the triangle off instead. --}}
            <summary class="nav-toggle cursor-pointer list-none rounded-md focus-visible:ring-2 focus-visible:ring-accent focus-visible:outline-none">
                <span class="sr-only">Menu navigasi</span>
                <span class="flex h-10 w-10 items-center justify-center rounded-md text-ink-600 transition hover:bg-ink-100 hover:text-ink-900">
                    <span data-menu-icon class="group-open:hidden">
                        @include('partials.icon', ['name' => 'menu', 'class' => 'h-6 w-6'])
                    </span>
                    <span data-close-icon class="hidden group-open:block">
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
</div>

<template id="dropdown-chevron">
    @include('partials.icon', ['name' => 'chevron-down', 'class' => 'h-4 w-4 shrink-0 text-ink-600'])
</template>

</body>
</html>
