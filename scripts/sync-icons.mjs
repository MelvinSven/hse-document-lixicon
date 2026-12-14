import { mkdir, readFile, writeFile } from 'node:fs/promises';

// Preserve the application's semantic names while drawing official Lucide SVGs.
const icons = {
    dashboard: 'layout-dashboard',
    register: 'book-open',
    form: 'file-text',
    upload: 'upload',
    archive: 'archive',
    calendar: 'calendar-days',
    clock: 'clock',
    users: 'users',
    key: 'key-round',
    logout: 'log-out',
    search: 'search',
    help: 'circle-help',
    check: 'circle-check',
    warning: 'triangle-alert',
    user: 'user-round',
    lock: 'lock-keyhole',
    eye: 'eye',
    'eye-off': 'eye-off',
    photo: 'image',
    project: 'briefcase',
    'chevron-left': 'chevron-left',
    'chevron-down': 'chevron-down',
    'chevron-right': 'chevron-right',
    video: 'clapperboard',
    play: 'play',
    pause: 'pause',
    fullscreen: 'maximize',
    menu: 'menu',
    close: 'x',
    empty: 'inbox',
    download: 'download',
    edit: 'square-pen',
    delete: 'trash-2',
};

const project = new URL('../', import.meta.url);
const packageRoot = new URL('node_modules/lucide-static/', project);
const { version } = JSON.parse(await readFile(new URL('package.json', packageRoot), 'utf8'));
const cases = await Promise.all(Object.entries(icons).map(async ([name, lucide]) => {
    const svg = await readFile(new URL(`icons/${lucide}.svg`, packageRoot), 'utf8');
    const body = svg.match(/<svg\b[^>]*>([\s\S]*?)<\/svg>/)?.[1].trim();
    if (!body) throw new Error(`Lucide icon has no SVG body: ${lucide}`);
    const paths = body.split('\n').map((line) => `            ${line.trim()}`).join('\n');
    return `        @case('${name}') {{-- Lucide: ${lucide} --}}\n${paths}\n            @break`;
}));

const blade = `{{-- Generated from lucide-static ${version} by npm run icons:sync.
     Edit scripts/sync-icons.mjs to change the semantic icon mapping.
     Lucide (ISC / Feather MIT): see licenses/lucide.txt.
     Callers own colour, size and accessible control labels.
     Expects $name; optional $class defaults to 20px square. --}}
<svg xmlns="http://www.w3.org/2000/svg" class="lucide {{ $class ?? 'h-5 w-5' }}"
     width="24" height="24" viewBox="0 0 24 24" fill="none"
     stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
     aria-hidden="true" focusable="false">
    @switch($name)
${cases.join('\n\n')}
    @endswitch
</svg>
`;

await mkdir(new URL('licenses/', project), { recursive: true });
await writeFile(new URL('resources/views/partials/icon.blade.php', project), blade);
await writeFile(new URL('licenses/lucide.txt', project), await readFile(new URL('LICENSE', packageRoot)));
process.stdout.write(`Synced ${cases.length} Lucide icons (${version}) and license.\n`);
