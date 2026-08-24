<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — Document Master List</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex h-full items-center justify-center bg-ink-100 px-4">

<div class="w-full max-w-sm">
    <div class="mb-8 text-center">
        <h1 class="text-xl font-semibold tracking-tight text-ink-900">Document Master List</h1>
        <p class="mt-1 text-sm text-ink-600">PT Lixicon Indonesia</p>
    </div>

    <form action="{{ route('login') }}" method="POST" class="space-y-4 rounded-lg border border-ink-200 bg-white p-6 shadow-sm">
        @csrf

        @if ($errors->any())
            <div class="rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-900">
                {{ $errors->first() }}
            </div>
        @endif

        <div>
            <label for="username" class="block text-sm font-medium text-ink-800">Nama Pengguna</label>
            <input id="username" name="username" type="text" required autofocus autocomplete="username"
                   value="{{ old('username', 'admin') }}"
                   class="mt-1 w-full rounded-md border border-ink-200 px-3 py-2 text-sm focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none">
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-ink-800">Kata Sandi</label>
            <input id="password" name="password" type="password" required
                   class="mt-1 w-full rounded-md border border-ink-200 px-3 py-2 text-sm focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none">
        </div>

        <label class="flex items-center gap-2 text-sm text-ink-600">
            <input type="checkbox" name="remember" value="1" class="rounded border-ink-200 text-accent focus:ring-accent">
            Tetap masuk
        </label>

        <button type="submit" class="w-full rounded-md bg-accent px-4 py-2 text-sm font-medium text-white transition hover:bg-accent-dark">
            Masuk
        </button>
    </form>
</div>

</body>
</html>
