{{-- Flash keeps green and red rather than an entity hue: these say whether
     something worked, not what it was about. The icon is there so the two are
     told apart by shape as well as by colour. --}}
@if (session('status'))
    <div class="mb-6 flex items-start gap-2.5 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
        <span class="mt-px shrink-0 text-emerald-600">
            @include('partials.icon', ['name' => 'check', 'class' => 'h-[18px] w-[18px]'])
        </span>
        <span>{{ session('status') }}</span>
    </div>
@endif

@if ($errors->any())
    <div class="mb-6 flex items-start gap-2.5 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">
        <span class="mt-px shrink-0 text-red-600">
            @include('partials.icon', ['name' => 'warning', 'class' => 'h-[18px] w-[18px]'])
        </span>
        <ul class="space-y-1">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
