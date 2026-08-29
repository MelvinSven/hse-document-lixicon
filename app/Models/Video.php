<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Video extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'video_date',
        'proyek',
        'youtube_url',
        'youtube_id',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'video_date' => 'date',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * The eleven characters every YouTube link is really carrying, or null if
     * the string is not one.
     *
     * Every link people actually paste is accepted — a watch URL with a
     * playlist or a timestamp hanging off it, a youtu.be share link with its
     * ?si= tracking parameter, the /embed/ form copied out of the share dialog,
     * a /shorts/ or /live/ link, the mobile host, and the nocookie domain. A
     * bare id is taken too: it is unambiguous, and refusing it would only teach
     * people to wrap it in a URL by hand.
     *
     * This is the only definition of what a valid link is. The form's live
     * preview mirrors it in JavaScript (youtubeId in resources/js/app.js) — the
     * two have to be changed together, but this one is what the store route
     * actually enforces, because the preview is presentation.
     */
    public static function youtubeId(?string $url): ?string
    {
        $url = trim((string) $url);

        if ($url === '') {
            return null;
        }

        // Pasted on its own. Checked first: an id is also a legal path segment,
        // so the patterns below would never see it.
        if (preg_match('~^[A-Za-z0-9_-]{11}$~', $url)) {
            return $url;
        }

        $patterns = [
            // watch?v=, /embed/, /shorts/, /live/ and the old /v/ form, on
            // youtube.com, m.youtube.com or youtube-nocookie.com.
            '~(?:youtube\.com|youtube-nocookie\.com)/(?:watch\?(?:[^\s]*&)?v=|embed/|shorts/|live/|v/)([A-Za-z0-9_-]{11})~i',
            // The share link.
            '~youtu\.be/([A-Za-z0-9_-]{11})~i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $url, $matches)) {
                return $matches[1];
            }
        }

        return null;
    }

    /**
     * What the gallery's iframe is pointed at.
     *
     * Built from the stored id, never from the stored URL: the id has been
     * through youtubeId() and cannot carry anything but eleven safe characters,
     * so nothing a user typed reaches the src attribute.
     *
     * enablejsapi is what lets the card's own Putar/Jeda buttons talk to the
     * player over postMessage — see videoPlayer in resources/js/app.js. rel=0
     * keeps the end screen to this channel rather than offering the archive's
     * readers whatever YouTube feels like next.
     *
     * There is no watch URL anywhere in this application on purpose: the
     * gallery is where a company video is watched, and the card carries no link
     * out. What the embedded player itself still offers is YouTube's to decide
     * and cannot be turned off from here — modestbranding has been ignored
     * since 2023, and no supported parameter removes the player's own link to
     * youtube.com.
     */
    public function embedUrl(): string
    {
        return 'https://www.youtube.com/embed/'.$this->youtube_id.'?enablejsapi=1&rel=0&playsinline=1';
    }
}
