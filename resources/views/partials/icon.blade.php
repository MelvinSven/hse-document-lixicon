{{-- The glyph library. One place, so an icon means the same thing on every
     screen that draws it and there is one file to change when one is wrong.

     Colour is not set here — the caller passes it, because the hue belongs to
     the thing being labelled rather than to the drawing. See the entity hue
     tokens in resources/css/app.css.

     Outline strokes at 1.6, matching the action buttons that predate this file.

     Expects: $name. Optional: $class (defaults to 20px square). --}}
<svg class="{{ $class ?? 'h-5 w-5' }}" fill="none" viewBox="0 0 24 24"
     stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"
     aria-hidden="true">
    @switch($name)
        {{-- The whole archive at a glance: four panes, no one of them favoured. --}}
        @case('dashboard')
            <path d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z"/>
            @break

        {{-- The master list: the register itself, open. --}}
        @case('register')
            <path d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25"/>
            @break

        {{-- A blank form, ruled and waiting to be filled in. --}}
        @case('form')
            <path d="M9 12h6m-6 3.75h6M9 8.25h3M6.75 3.75h10.5a1.5 1.5 0 0 1 1.5 1.5v13.5a1.5 1.5 0 0 1-1.5 1.5H6.75a1.5 1.5 0 0 1-1.5-1.5V5.25a1.5 1.5 0 0 1 1.5-1.5Z"/>
            @break

        {{-- Filing a scan. --}}
        @case('upload')
            <path d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 7.5 12 3m0 0L7.5 7.5M12 3v13.5"/>
            @break

        {{-- What has already been filed: the box on the shelf. --}}
        @case('archive')
            <path d="m20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z"/>
            @break

        {{-- A month of filing. --}}
        @case('calendar')
            <path d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5M7.5 12.75h.008v.008H7.5v-.008Zm3.75 0h.008v.008h-.008v-.008Zm3.75 0h.008v.008h-.008v-.008ZM7.5 16.5h.008v.008H7.5V16.5Zm3.75 0h.008v.008h-.008V16.5Z"/>
            @break

        {{-- The log is a record of when, so it wears a clock. --}}
        @case('clock')
            <path d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
            @break

        {{-- Accounts. A department, not a person, hence the group. --}}
        @case('users')
            <path d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z"/>
            @break

        {{-- Grants. A role is a key to a set of SOPs, and nothing more. --}}
        @case('key')
            <path d="M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1 1 21.75 8.25Z"/>
            @break

        @case('logout')
            <path d="M8.25 9V5.25A2.25 2.25 0 0 1 10.5 3h6a2.25 2.25 0 0 1 2.25 2.25v13.5A2.25 2.25 0 0 1 16.5 21h-6a2.25 2.25 0 0 1-2.25-2.25V15m-3 0-3-3m0 0 3-3m-3 3H15"/>
            @break

        @case('search')
            <path d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/>
            @break

        @case('help')
            <path d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z"/>
            @break

        @case('check')
            <path d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
            @break

        @case('warning')
            <path d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/>
            @break

        {{-- One account, on the sign-in field. The group glyph above is
             accounts as an area of the application; this is the person
             typing. --}}
        @case('user')
            <path d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/>
            @break

        {{-- A password field. Not the grant key above: that is what a role may
             reach, this is the secret being typed. --}}
        @case('lock')
            <path d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/>
            @break

        {{-- Reading something rather than downloading it. --}}
        @case('eye')
            <path d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.964-7.178Z"/>
            <path d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
            @break

        {{-- The same eye, struck through: what is shown can be hidden again. --}}
        @case('eye-off')
            <path d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243"/>
            @break

        {{-- The video gallery: a frame with the play triangle cut into it. --}}
        @case('photo')
            <rect x="3.75" y="4.5" width="16.5" height="15" rx="2.25"/>
            <path d="m3.75 16 4.5-4.5 4.5 4.5 3-3 4.5 4.5"/>
            <circle cx="15.75" cy="8.75" r="1.25"/>
            @break

        @case('chevron-left')
            <path d="m14.25 5.25-6.75 6.75 6.75 6.75"/>
            @break

        @case('chevron-right')
            <path d="m9.75 5.25 6.75 6.75-6.75 6.75"/>
            @break

        @case('video')
            <path d="M3.75 6.75A2.25 2.25 0 0 1 6 4.5h12a2.25 2.25 0 0 1 2.25 2.25v10.5A2.25 2.25 0 0 1 18 19.5H6a2.25 2.25 0 0 1-2.25-2.25V6.75Zm6.6 2.47a.6.6 0 0 0-.9.52v4.52a.6.6 0 0 0 .9.52l3.9-2.26a.6.6 0 0 0 0-1.04l-3.9-2.26Z"/>
            @break

        {{-- Start the player. Filled, not outlined: it is a state, not a shape. --}}
        @case('play')
            {{-- Filled rather than stroked: at 14px an outlined triangle reads
                 as a smudge, and this one sits on a chip beside a stroked
                 pause. fill overrides the root's fill="none". --}}
            <path fill="currentColor" stroke="none" d="M6.75 5.6a.75.75 0 0 1 1.13-.65l10.2 6.4a.75.75 0 0 1 0 1.3l-10.2 6.4a.75.75 0 0 1-1.13-.65V5.6Z"/>
            @break

        {{-- Hold it where it is. --}}
        @case('pause')
            <path d="M9 5.25v13.5M15 5.25v13.5"/>
            @break

        {{-- Fill the screen: four corners pushing outward. --}}
        @case('fullscreen')
            <path d="M3.75 9V4.5a.75.75 0 0 1 .75-.75H9m6 0h4.5a.75.75 0 0 1 .75.75V9m0 6v4.5a.75.75 0 0 1-.75.75H15m-6 0H4.5a.75.75 0 0 1-.75-.75V15"/>
            @break

        {{-- The navigation, folded away. Three rules, the bar itself reduced
             to the lines it holds. Drawn only below the breakpoint where the
             links no longer fit along one row. --}}
        @case('menu')
            <path d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5"/>
            @break

        {{-- The same bar, unfolded: what closes what 'menu' opened. Not a
             delete — nothing is destroyed by it — which is why it is its own
             glyph and not the one the Hapus buttons draw. --}}
        @case('close')
            <path d="M6 18 18 6M6 6l12 12"/>
            @break

        {{-- Nothing filed here yet: an empty tray, not a warning. --}}
        @case('empty')
            <path d="M2.25 13.5h3.86a2.25 2.25 0 0 1 2.012 1.244l.256.512a2.25 2.25 0 0 0 2.013 1.244h3.218a2.25 2.25 0 0 0 2.013-1.244l.256-.512a2.25 2.25 0 0 1 2.013-1.244h3.859m-19.5.338V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18v-4.162c0-.224-.034-.447-.1-.661L19.24 5.338a2.25 2.25 0 0 0-2.15-1.588H6.911a2.25 2.25 0 0 0-2.15 1.588L2.35 13.177a2.25 2.25 0 0 0-.1.661Z"/>
            @break
    @endswitch
</svg>
