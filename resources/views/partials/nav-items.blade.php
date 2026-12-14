{{-- The navigation, rendered once for the sidebar and once for the small-screen
     menu. Expects $nav, $areas and $link (the per-link spacing class). An entry
     is a link ['Label', 'area'] or a group: a heading over its own links
     (2026-12-11), keyed by route like the top level. --}}
@foreach ($nav as $route => $entry)
    @if (array_is_list($entry))
        @include('partials.nav-link', ['route' => $route, 'label' => $entry[0], 'area' => $areas[$entry[1]], 'class' => $link])
    @else
        <div role="group" aria-label="{{ $route }}" class="py-1">
            <div aria-hidden="true" class="px-3 pb-1 text-xs font-semibold uppercase tracking-wide text-ink-400">{{ $route }}</div>
            @foreach ($entry as $child => [$label, $key])
                @include('partials.nav-link', ['route' => $child, 'label' => $label, 'area' => $areas[$key], 'class' => $link.' pl-6'])
            @endforeach
        </div>
    @endif
@endforeach
