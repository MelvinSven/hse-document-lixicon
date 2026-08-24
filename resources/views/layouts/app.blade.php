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

<header class="bg-ink-900 text-ink-100">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-4 px-4 py-3 sm:px-6">
        <a href="{{ route('sops.index') }}" class="flex items-baseline gap-2">
            <span class="text-sm font-semibold tracking-tight">Document Master List</span>
            <span class="hidden text-xs text-ink-400 sm:inline">PT Lixicon Indonesia</span>
        </a>

        <form action="{{ route('search') }}" method="GET" class="order-last w-full sm:order-none sm:ml-4 sm:w-auto sm:flex-1 sm:max-w-md">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari dokumen, formulir, SOP…"
                   class="w-full rounded-md border-0 bg-ink-800 px-3 py-1.5 text-sm text-ink-100 placeholder:text-ink-400 focus:ring-2 focus:ring-accent focus:outline-none">
        </form>

        <nav class="ml-auto flex items-center gap-1 text-sm">
            {{-- Activity, Users and Roles are admin-only. The routes enforce it;
                 this only keeps a link out of sight that would 403 anyway. --}}
            @php($nav = ['sops.index' => 'Master List', 'records.index' => 'Unggahan'])
            @if (auth()->user()?->isAdmin())
                @php($nav += ['activity' => 'Aktivitas', 'admin.users.index' => 'Pengguna', 'admin.roles.index' => 'Peran'])
            @endif
            @foreach ($nav as $route => $label)
                <a href="{{ route($route) }}"
                   class="rounded px-2.5 py-1.5 transition {{ request()->routeIs($route) ? 'bg-ink-800 text-white' : 'text-ink-400 hover:text-ink-100' }}">{{ $label }}</a>
            @endforeach
            <form action="{{ route('logout') }}" method="POST" class="ml-2">
                @csrf
                <button type="submit" class="rounded px-2.5 py-1.5 text-ink-400 transition hover:text-ink-100">Keluar</button>
            </form>
        </nav>
    </div>
</header>

<main class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
    @yield('breadcrumbs')

    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">@yield('heading')</h1>
            @hasSection('subheading')
                <p class="mt-1 text-sm text-ink-600">@yield('subheading')</p>
            @endif
        </div>
        <div class="flex gap-2">@yield('actions')</div>
    </div>

    @include('partials.flash')

    @yield('content')
</main>

</body>
</html>
