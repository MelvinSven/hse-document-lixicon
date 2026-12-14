{{-- One navigation link. The glyph carries the colour, the label carries the words. --}}
<a href="{{ route($route) }}"
   @if (request()->routeIs($route)) aria-current="page" @endif
   class="flex items-center gap-3 rounded-md px-3 text-sm transition {{ $class }} {{ request()->routeIs($route) ? $area['chip'].' font-medium text-ink-900' : 'text-ink-600 hover:bg-ink-100 hover:text-ink-900' }}">
    <span class="{{ $area['nav'] }}">
        @include('partials.icon', ['name' => $area['icon'], 'class' => 'h-5 w-5'])
    </span>
    {{ $label }}
</a>
