<nav class="mb-4 flex flex-wrap items-center gap-1.5 text-sm text-ink-600">
    @foreach ($items as $item)
        @if (! $loop->first)
            <span class="text-ink-400">/</span>
        @endif
        @if (! empty($item['url']) && ! $loop->last)
            <a href="{{ $item['url'] }}" class="hover:text-accent hover:underline">{{ $item['label'] }}</a>
        @else
            <span class="text-ink-900">{{ $item['label'] }}</span>
        @endif
    @endforeach
</nav>
