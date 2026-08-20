<div class="rounded-lg border border-dashed border-ink-200 bg-white px-6 py-12 text-center">
    <p class="text-sm text-ink-600">{{ $message }}</p>
    @isset($action)
        <div class="mt-4">{!! $action !!}</div>
    @endisset
</div>
