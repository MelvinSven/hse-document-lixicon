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
    ];

    /* Activity, Users and Roles are admin-only. The routes enforce it; this only
       keeps a link out of sight that would 403 anyway. */
    $nav = [
        'dashboard' => ['Dashboard', 'home'],
        'sops.index' => ['Master List', 'sop'],
        'records.index' => ['Unggahan', 'record'],
        'videos.index' => ['Video', 'video'],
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
        'search' => 'record',
    ] as $pattern => $candidate) {
        if (request()->routeIs($pattern)) {
            $area = $candidate;
            break;
        }
    }
@endphp

<header class="border-b border-ink-200 bg-white">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-4 px-4 py-3 sm:px-6">
        <a href="{{ route('sops.index') }}" class="flex items-center gap-4">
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

        <nav class="ml-auto flex items-center gap-1 text-sm">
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
