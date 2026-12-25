<?php
/**
 * A video, song, map or other item from another website that is shown within a page.
 *
 * Members paste an address or the code that such a website offers. The code itself is never used: it is
 * only searched for the address of the item, from which the player is made anew.
 */
final class Collective_Embed {

    /**
     * Websites whose players can be shown: pattern of an address (without the scheme), the address of the player
     * with $1 for the first part in parentheses, width, height, and optionally the address of a picture and of the
     * page about the item (without the scheme).
     */
    const PROVIDERS = array(
            'YouTube' => array('~^(?:www\.|m\.|music\.)?(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:[^#]*&)?v=|v/|embed/(?!videoseries)|shorts/|live/|e/)|youtu\.be/)([\w-]{11})(?![\w-])~i', 'www.youtube-nocookie.com/embed/$1', 560, 315, 'https://i.ytimg.com/vi/$1/hqdefault.jpg', 'www.youtube.com/watch?v=$1'),
            'YouTube playlist' => array('~^(?:www\.|m\.)?youtube(?:-nocookie)?\.com/(?:playlist|embed/videoseries)\?(?:[^#]*&)?list=([\w-]{10,64})~i', 'www.youtube-nocookie.com/embed/videoseries?list=$1', 560, 315),
            'Vimeo' => array('~^(?:www\.|player\.)?vimeo\.com/(?:video/|channels/[\w-]+/|groups/[\w-]+/videos/|moogaloop\.swf\?(?:[^#]*&)?clip_id=)?(\d{4,12})(?!\d)~i', 'player.vimeo.com/video/$1?dnt=1', 560, 315, null, 'vimeo.com/$1'),
            'Dailymotion' => array('~^(?:www\.|geo\.)?(?:dailymotion\.com/(?:embed/)?(?:video|swf(?:/video)?)/|dailymotion\.com/player\.html\?video=|dai\.ly/)([a-z0-9]{5,12})(?![a-z0-9])~i', 'www.dailymotion.com/embed/video/$1', 560, 315, 'https://www.dailymotion.com/thumbnail/video/$1', 'www.dailymotion.com/video/$1'),
            'TED' => array('~^(?:www\.|embed\.)?ted\.com/talks/([\w-]+)~i', 'embed.ted.com/talks/$1', 560, 315, null, 'www.ted.com/talks/$1'),
            'Twitch video' => array('~^(?:(?:www\.|m\.)?twitch\.tv/videos/|player\.twitch\.tv/\?(?:[^#]*&)?video=v?)(\d{6,12})~i', 'player.twitch.tv/?video=$1&parent={host}&autoplay=false', 560, 315),
            'Twitch clip' => array('~^(?:clips\.twitch\.tv/(?:embed\?(?:[^#]*&)?clip=)?|(?:www\.|m\.)?twitch\.tv/\w+/clip/)([\w-]{6,100})~i', 'clips.twitch.tv/embed?clip=$1&parent={host}', 560, 315),
            'Loom' => array('~^(?:www\.)?loom\.com/(?:share|embed)/([0-9a-f]{32})~i', 'www.loom.com/embed/$1', 560, 315, null, 'www.loom.com/share/$1'),
            'Streamable' => array('~^(?:www\.)?streamable\.com/(?:[eos]/)?([a-z0-9]{5,8})(?![a-z0-9])~i', 'streamable.com/e/$1', 560, 315, null, 'streamable.com/$1'),
            'Internet Archive' => array('~^(?:www\.)?archive\.org/(?:details|embed)/([\w.-]{3,100})~i', 'archive.org/embed/$1', 560, 315),
            'TikTok' => array('~^(?:www\.|m\.)?tiktok\.com/(?:@[\w.-]+/video/|embed/(?:v2/)?|player/v1/)(\d{15,22})~i', 'www.tiktok.com/player/v1/$1', 325, 580),
            'Instagram' => array('~^(?:www\.)?instagram\.com/((?:p|reel|tv)/[\w-]{5,40})~i', 'www.instagram.com/$1/embed', 400, 560),
            'SoundCloud' => array('~^(?:w\.)?soundcloud\.com/player/?\?(?:[^#]*&)?url=(https?(?:%3A|:)(?:%2F|/){2}api\.soundcloud\.com(?:%2F|/)(?:tracks|playlists)(?:%2F|/)\d+)~i', 'w.soundcloud.com/player/?url=$1', 560, 166),
            'SoundCloud page' => array('~^(?:(?:www\.|m\.)?soundcloud\.com/|w\.soundcloud\.com/player/?\?(?:[^#]*&)?url=https%3A%2F%2Fsoundcloud\.com%2F)([\w-]+(?:/|%2F)(?:sets(?:/|%2F))?[\w-]+)~i', 'w.soundcloud.com/player/?url=https%3A%2F%2Fsoundcloud.com%2F$1', 560, 166),
            'Spotify' => array('~^open\.spotify\.com/(?:intl-\w+/)?(?:embed/)?((?:track|album|playlist|episode|show|artist)/[A-Za-z0-9]{22})~', 'open.spotify.com/embed/$1', 560, 352),
            'Apple Podcasts' => array('~^(?:embed\.)?podcasts\.apple\.com/([a-z]{2}/podcast/[\w%.-]+/id\d+(?:\?i=\d+)?)~i', 'embed.podcasts.apple.com/$1', 560, 175),
            'Apple Music' => array('~^(?:embed\.)?music\.apple\.com/([a-z]{2}/(?:album|playlist|song)/[\w%.-]+/(?:pl\.)?[\w-]+(?:\?i=\d+)?)~i', 'embed.music.apple.com/$1', 560, 450),
            'Bandcamp' => array('~^bandcamp\.com/EmbeddedPlayer/((?:[\w-]+=[\w%-]+/)+)~i', 'bandcamp.com/EmbeddedPlayer/$1', 560, 120),
            'Mixcloud' => array('~^(?:www\.|player-widget\.)?mixcloud\.com/widget/iframe/\?(?:[^#]*&)?feed=(%2F[\w%-]+%2F)~i', 'player-widget.mixcloud.com/widget/iframe/?feed=$1', 560, 120),
            'Google Maps' => array('~^(?:www|maps)\.google\.com/maps/(embed\?pb=[\w!%.:&;=+*-]+|d/(?:u/\d/)?embed\?mid=[\w&=.-]+)~i', 'www.google.com/maps/$1', 560, 420),
            'OpenStreetMap' => array('~^(?:www\.)?openstreetmap\.org/(export/embed\.html\?[\w=%&;.,-]+)~i', 'www.openstreetmap.org/$1', 560, 420),
            'Google Docs' => array('~^docs\.google\.com/((?:presentation|document|spreadsheets|forms)/d/(?:e/)?[\w-]{20,}/(?:embed|pub|pubhtml|viewform)(?:\?[\w=&;-]*)?)~i', 'docs.google.com/$1', 560, 420),
            'Google Calendar' => array('~^calendar\.google\.com/(calendar/embed\?[\w=%&;.@#+-]+)~i', 'calendar.google.com/$1', 560, 420),
            'CodePen' => array('~^codepen\.io/([\w-]+)/(?:pen|embed|details|full)/([\w-]+)~i', 'codepen.io/$1/embed/$2?default-tab=result', 560, 400),
            'Wikimedia Commons' => array('~^commons\.wikimedia\.org/wiki/(File:[^?#]+\.(?:webm|ogv|ogg|mp3|wav|flac))(?:\?embedplayer=yes)?~i', 'commons.wikimedia.org/wiki/$1?embedplayer=yes', 560, 315));

    /** @var string */
    public $provider;
    /** @var string  address of the player */
    public $source;
    /** @var string|null  address of a picture */
    public $picture;
    /** @var string  address of the page about the item, or what the member has pasted */
    public $page;
    /** @var int */
    public $width;
    /** @var int */
    public $height;

    private function __construct(string $provider, string $source, ?string $picture, string $page, int $width, int $height) {
        $this->provider = $provider;
        $this->source = $source;
        $this->picture = $picture;
        $this->page = $page;
        $this->width = $width;
        $this->height = $height;
    }

    /** Returns the item with the given address, or null if its website is not known. */
    public static function fromUrl(string $url, ?int $width = null, ?int $height = null): ?self {
        $address = preg_replace('@^(?:https?:)?//@i', '', trim(html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8')), 1, $count);
        if (! $count || strlen($address) > 1500 || preg_match('/[\s<>"\'\\\\]/', $address)) { return null; }
        foreach (self::PROVIDERS as $name => $provider) {
            if (! preg_match($provider[0], $address, $match)) { continue; }
            $insert = static function (string $pattern) use ($match) {
                return str_replace(array('$1', '$2', '{host}'), array($match[1], $match[2] ?? '', preg_replace('/:\d+$/', '', Collective_Request::host())), $pattern);
            };
            list(, $source, $defaultWidth, $defaultHeight) = $provider;
            if (stripos($address, 'youtube.com/shorts/') !== false) { list($defaultWidth, $defaultHeight) = array(315, 560); }
            // Keep the shape that the member has chosen, if it is plausible
            if ($width >= 100 && $height >= 60 && $width <= 2000 && $height <= 1200) { $defaultWidth = $width; $defaultHeight = $height; }
            return new self(strtok($name, ' ') === 'SoundCloud' ? 'SoundCloud' : preg_replace('/ (page|playlist|video|clip)$/', '', $name), 'https://' . $insert($source),
                    isset($provider[4]) ? $insert($provider[4]) : null, 'https://' . (isset($provider[5]) ? $insert($provider[5]) : $address), $defaultWidth, $defaultHeight);
        }
        return null;
    }

    /** Returns the item in the code that a website offers for embedding, or null. */
    public static function fromCode(string $html): ?self {
        $html = trim($html);
        if (preg_match('@^https?://\S+$@i', $html)) { return self::fromUrl($html); }
        $size = static fn ($name) => preg_match('/\b' . $name . '\s*[=:]\s*["\']?(\d{2,4})(?!\d*%)/i', $html, $match) ? (int) $match[1] : null;
        if (! preg_match_all('@(?:https?:)?//[^\s"\'<>\\\\]+@i', $html, $matches)) { return null; }
        foreach ($matches[0] as $url) {
            $embed = self::fromUrl($url, $size('width'), $size('height'));
            if ($embed) { return $embed; }
        }
        return null;
    }

    /** @internal  For Collective_Html. */
    public static function fromElement(string $name, array $attributes, string $inner): ?self {
        $width = isset($attributes['width']) && ctype_digit(trim($attributes['width'])) ? (int) $attributes['width'] : null;
        $height = isset($attributes['height']) && ctype_digit(trim($attributes['height'])) ? (int) $attributes['height'] : null;
        $url = trim($attributes['src'] ?? $attributes['data'] ?? '');
        return ($url === '' ? null : self::fromUrl($url, $width, $height)) ?? ($inner === '' ? null : self::fromCode($inner));
    }

    /** Returns the HTML of the player. The frame may not do anything to the page around it. */
    public function html(string $title = ''): string {
        return '<iframe class="collective_embed" src="' . htmlspecialchars($this->source, ENT_QUOTES, 'UTF-8') . '" width="' . $this->width . '" height="' . $this->height . '" title="' . htmlspecialchars($title !== '' ? $title : $this->provider, ENT_QUOTES, 'UTF-8') . '"'
                . ' style="aspect-ratio:' . $this->width . '/' . $this->height . '" loading="lazy" allowfullscreen="allowfullscreen" allow="fullscreen; picture-in-picture; encrypted-media; clipboard-write"'
                . ' sandbox="allow-scripts allow-same-origin allow-popups allow-popups-to-escape-sandbox allow-presentation allow-forms" referrerpolicy="strict-origin-when-cross-origin"></iframe>';
    }
}
