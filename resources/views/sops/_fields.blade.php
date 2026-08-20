<div>
    <label for="sop_code" class="block text-sm font-medium text-ink-800">SOP Code</label>
    <input id="sop_code" name="sop_code" type="text" required
           value="{{ old('sop_code', $sop?->sop_code) }}" placeholder="SOP-ENG-01/Rev.0"
           class="mt-1 w-full rounded-md border border-ink-200 px-3 py-2 font-mono text-sm focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none">
    <p class="mt-1 text-xs text-ink-600">Free text. Enter it exactly as it appears on the controlled document.</p>
</div>

<div>
    <label for="sop_name" class="block text-sm font-medium text-ink-800">SOP Name</label>
    <input id="sop_name" name="sop_name" type="text" required
           value="{{ old('sop_name', $sop?->sop_name) }}" placeholder="Control of Design &amp; Development"
           class="mt-1 w-full rounded-md border border-ink-200 px-3 py-2 text-sm focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none">
</div>
