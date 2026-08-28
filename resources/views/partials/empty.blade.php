{{-- An empty screen is an invitation, not a fault, so the tray is drawn in the
     page's own grey rather than in a warning colour. Expects: $message.
     Optional: $action (raw markup), $icon. --}}
<div class="rounded-lg border border-dashed border-ink-200 bg-white px-6 py-12 text-center">
    <span class="mx-auto mb-3 flex h-11 w-11 items-center justify-center rounded-xl bg-ink-100 text-ink-400">
        @include('partials.icon', ['name' => $icon ?? 'empty', 'class' => 'h-6 w-6'])
    </span>
    <p class="text-sm text-ink-600">{{ $message }}</p>
    @isset($action)
        <div class="mt-4">{!! $action !!}</div>
    @endisset
</div>
