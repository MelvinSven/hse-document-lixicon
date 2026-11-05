@extends('layouts.app')

@section('title', 'Akses '.$role->name)
@section('heading', 'Akses '.$role->name)
@section('subheading', $role->has_full_access
    ? 'Peran ini sudah menjangkau semua SOP. Atur akses galeri Video dan Foto di sini.'
    : 'SOP yang dicentang terlihat oleh semua pemegang peran ini, pada setiap revisi.')

@section('breadcrumbs')
    @include('partials.breadcrumbs', ['items' => [
        ['label' => 'Peran', 'url' => route('admin.roles.index')],
        ['label' => $role->name],
    ]])
@endsection

@section('content')
    <form action="{{ route('admin.roles.update', $role) }}" method="POST"
          x-data="{ all: false }"
          class="card gap-0 overflow-visible px-6">
        @csrf
        @method('PUT')

        @unless ($role->has_full_access)
            @if ($catalogue->isEmpty())
                <p class="mb-4 text-sm text-ink-600">Belum ada SOP di Master List, jadi tidak ada yang bisa diberikan.</p>
            @else
                <div class="mb-4 flex items-center justify-between gap-3">
                    <p class="text-sm text-ink-600">{{ $catalogue->count() }} SOP di Master List.</p>
                    <button type="button" class="text-sm text-accent hover:underline"
                            x-on:click="all = !all; $root.querySelectorAll('input[name=\'sop_codes[]\']').forEach(c => c.checked = all)">
                        Pilih semua / tidak sama sekali
                    </button>
                </div>

                <div class="grid gap-x-6 gap-y-1 sm:grid-cols-2">
                    @foreach ($catalogue as $entry)
                        <label class="flex items-start gap-3 rounded px-2 py-2 transition hover:bg-ink-50">
                            <input type="checkbox" name="sop_codes[]" value="{{ $entry['code'] }}"
                                   @checked(in_array($entry['code'], old('sop_codes', $granted), true))
                                   class="input mt-0.5">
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
            @endif
        @endunless

        {{-- Gallery access. Not tied to any SOP grant, and not implied by full
             access: each box is its own gate (Role::MEDIA_ABILITIES). --}}
        <fieldset class="{{ $role->has_full_access ? '' : 'mt-6 border-t border-ink-200 pt-6' }}">
            <legend class="mb-3 text-sm font-semibold text-ink-900">Akses Video dan Foto</legend>
            <div class="overflow-x-auto">
                <table class="text-sm">
                    <thead class="text-left text-xs font-semibold uppercase tracking-wide text-ink-600">
                        <tr>
                            <th class="py-2 pr-6"></th>
                            @foreach (['view' => 'Lihat', 'create' => 'Tambah', 'edit' => 'Ubah', 'delete' => 'Hapus'] as $label)
                                <th class="px-4 py-2 text-center">{{ $label }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach (['video' => 'Video', 'photo' => 'Foto'] as $area => $areaLabel)
                            <tr>
                                <td class="py-2 pr-6 font-medium">{{ $areaLabel }}</td>
                                @foreach (['view' => 'Lihat', 'create' => 'Tambah', 'edit' => 'Ubah', 'delete' => 'Hapus'] as $verb => $label)
                                    <td class="px-4 py-2 text-center">
                                        <input type="checkbox" name="media_access[]" value="{{ $area }}.{{ $verb }}"
                                               aria-label="{{ $label }} {{ $areaLabel }}"
                                               @checked(in_array("{$area}.{$verb}", old('media_access', $media), true))
                                               class="input">
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </fieldset>

        <div class="flex gap-2 pt-6">
            <button type="submit" class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white transition hover:bg-accent-dark">Simpan akses</button>
            <a href="{{ route('admin.roles.index') }}" class="rounded-md border border-ink-200 px-4 py-2 text-sm text-ink-800 transition hover:bg-ink-50">Batal</a>
        </div>
    </form>
@endsection
