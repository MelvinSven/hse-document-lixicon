{{-- The video's own fields, shared by the add and edit screens so the two
     cannot drift — the same rule sops/_fields follows one level up.

     Not the component root: both callers put x-data="videoForm(...)" on the
     form that wraps this, because the preview below is a reading of the link
     field and Alpine scope is DOM scope.

     Expects: $video (null when adding). --}}
<div>
    <label for="youtube_url" class="block text-sm font-medium text-ink-800">Tautan Video YouTube</label>
    {{-- name as well as x-model: the name is what the form posts, x-model is
         what drives the preview. --}}
    <input id="youtube_url" name="youtube_url" type="url" required x-model="url"
           value="{{ old('youtube_url', $video?->youtube_url) }}" placeholder="https://www.youtube.com/watch?v=xxxxxxxxxxx"
           class="mt-1 w-full rounded-md border border-ink-200 px-3 py-2 text-sm focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none">
    <p class="mt-1 text-xs text-ink-600">Tautan tonton, tautan bagikan, tautan sematan, atau Shorts — semuanya diterima.</p>

    {{-- Only once something has been typed that is not a YouTube link. An empty
         box is not an error, it is a box nobody has reached yet. --}}
    <p x-show="url.trim() !== '' && ! videoId" x-cloak
       class="mt-2 text-xs text-red-700">Tautan ini belum dikenali sebagai video YouTube.</p>
</div>

{{-- The preview. Hidden until the link parses, so the card never shows an empty
     black rectangle. :src rather than src so the frame is only ever pointed at
     an id the parse produced. --}}
<div x-show="videoId" x-cloak>
    <p class="mb-1 text-sm font-medium text-ink-800">Pratinjau</p>
    <div class="aspect-video w-full overflow-hidden rounded-lg bg-ink-900">
        <iframe :src="previewUrl" title="Pratinjau video"
                referrerpolicy="strict-origin-when-cross-origin"
                allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture"
                allowfullscreen
                class="h-full w-full border-0"></iframe>
    </div>
</div>

<div class="grid gap-5 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label for="title" class="block text-sm font-medium text-ink-800">Judul</label>
        <input id="title" name="title" type="text" required maxlength="255"
               value="{{ old('title', $video?->title) }}" placeholder="Serah Terima Proyek Cikarang"
               class="mt-1 w-full rounded-md border border-ink-200 px-3 py-2 text-sm focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none">
    </div>

    <div>
        <label for="video_date" class="block text-sm font-medium text-ink-800">Tanggal</label>
        {{-- Same ceiling the scans are filed under: the gallery holds what has
             been made, not what is planned. --}}
        <input id="video_date" name="video_date" type="date" required max="{{ now()->toDateString() }}"
               value="{{ old('video_date', ($video?->video_date ?? now())->toDateString()) }}"
               class="mt-1 w-full rounded-md border border-ink-200 px-3 py-2 text-sm focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none">
    </div>

    <div>
        <label for="proyek" class="block text-sm font-medium text-ink-800">Proyek</label>
        <input id="proyek" name="proyek" type="text" required maxlength="255"
               value="{{ old('proyek', $video?->proyek) }}" placeholder="Cikarang Plant"
               class="mt-1 w-full rounded-md border border-ink-200 px-3 py-2 text-sm focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none">
    </div>

    <div class="sm:col-span-2">
        <label for="description" class="block text-sm font-medium text-ink-800">Deskripsi <span class="font-normal text-ink-400">(opsional)</span></label>
        <textarea id="description" name="description" rows="3" maxlength="5000"
                  class="mt-1 w-full rounded-md border border-ink-200 px-3 py-2 text-sm focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none">{{ old('description', $video?->description) }}</textarea>
    </div>
</div>
