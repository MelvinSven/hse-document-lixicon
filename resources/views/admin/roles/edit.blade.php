@extends('layouts.app')

@section('title', 'Akses '.$role->name)
@section('heading', 'Akses '.$role->name)
@section('subheading', 'SOP yang dicentang terlihat oleh semua pemegang peran ini, pada setiap revisi.')

@section('breadcrumbs')
    @include('partials.breadcrumbs', ['items' => [
        ['label' => 'Peran', 'url' => route('admin.roles.index')],
        ['label' => $role->name],
    ]])
@endsection

@section('content')
    @if ($catalogue->isEmpty())
        @include('partials.empty', ['message' => 'Belum ada SOP di Master List, jadi tidak ada yang bisa diberikan.'])
    @else
        <form action="{{ route('admin.roles.update', $role) }}" method="POST"
              x-data="{ all: false }"
              class="rounded-lg border border-ink-200 bg-white p-6">
            @csrf
            @method('PUT')

            <div class="mb-4 flex items-center justify-between gap-3">
                <p class="text-sm text-ink-600">{{ $catalogue->count() }} SOP di Master List.</p>
                <button type="button" class="text-sm text-accent hover:underline"
                        x-on:click="all = !all; $root.querySelectorAll('input[type=checkbox]').forEach(c => c.checked = all)">
                    Pilih semua / tidak sama sekali
                </button>
            </div>

            <div class="grid gap-x-6 gap-y-1 sm:grid-cols-2">
                @foreach ($catalogue as $entry)
                    <label class="flex items-start gap-3 rounded px-2 py-2 transition hover:bg-ink-50">
                        <input type="checkbox" name="sop_codes[]" value="{{ $entry['code'] }}"
                               @checked(in_array($entry['code'], old('sop_codes', $granted), true))
                               class="mt-0.5 h-4 w-4 rounded border-ink-200 text-accent focus:ring-accent">
                        <span class="min-w-0">
                            <span class="block font-mono text-xs text-ink-800">{{ $entry['code'] }}</span>
                            <span class="block text-sm">{{ $entry['name'] }}</span>
                            @if (count($entry['revisions']) > 1)
                                <span class="block text-xs text-ink-400">{{ implode(', ', $entry['revisions']) }}</span>
                            @endif
                        </span>
                    </label>
                @endforeach
            </div>

            <div class="flex gap-2 pt-6">
                <button type="submit" class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white transition hover:bg-accent-dark">Simpan akses</button>
                <a href="{{ route('admin.roles.index') }}" class="rounded-md border border-ink-200 px-4 py-2 text-sm text-ink-800 transition hover:bg-ink-50">Batal</a>
            </div>
        </form>
    @endif
@endsection
