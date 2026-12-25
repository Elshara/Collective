<?php
/**
 * Players for photos, music and videos, made of plain HTML.
 *
 * Each of them also works without scripts: the slideshow is then a row of pictures to swipe through, and the music
 * player a list of songs. players.js adds the buttons, players.css the looks. The same players appear on the pages of
 * the network and, inside a frame, on other websites (see XG_EmbeddableHelper::startPage()).
 */
class XG_PlayerHelper {

    /** Returns the texts that players.js needs, as an HTML attribute. */
    private static function texts() {
        return ' data-texts="' . xnhtmlentities(json_encode(array('previous' => xg_text('PREVIOUS'), 'next' => xg_text('NEXT'), 'play' => xg_text('PLAY_BUTTON'), 'pause' => xg_text('PAUSE_BUTTON'),
                'full' => xg_text('FULLSCREEN'), 'shuffle' => xg_text('SHUFFLE'), 'repeat' => xg_text('REPEAT'), 'error' => xg_text('CANNOT_BE_PLAYED')), JSON_UNESCAPED_UNICODE)) . '"';
    }

    // Photos ---------------------------------------------------------------------------------------

    /**
     * Returns a slideshow.
     *
     * @param $photos array  Photo objects
     * @param $options array  width - largest width of the slideshow, in CSS pixels;
     *         autoplay - whether it starts by itself; query - parameters to add to the addresses of the photos;
     *         start - number of the first photo to show; fullUrl - address of the page with the large slideshow
     * @return string  HTML
     */
    public static function slideshow($photos, $options = array()) {
        $widget = W_Cache::getWidget('photo');
        $widget->includeFileOnce('/lib/helpers/Photo_HtmlHelper.php');
        // Twice as many pixels, because most screens can show them
        $size = min(1600, 2 * ($options['width'] ?? 800));
        $html = '';
        foreach ($photos as $number => $photo) {
            Photo_HtmlHelper::fitImageIntoThumb($photo, $size, $size, $imageUrl, $width, $height);
            $title = trim((string) $photo->title) === '' ? xg_text('UNTITLED') : $photo->title;
            $url = $widget->buildUrl('photo', 'show', array('id' => $photo->id) + ($options['query'] ?? array()));
            $html .= '<li><a href="' . xnhtmlentities($url) . '"><img src="' . xnhtmlentities($imageUrl) . '" width="' . (int) $width . '" height="' . (int) $height . '" alt="' . xnhtmlentities($title) . '"'
                    . ($number > 1 ? ' loading="lazy"' : '') . ' decoding="async"></a>'
                    . '<p><a href="' . xnhtmlentities($url) . '">' . xnhtmlentities($title) . '</a> <small>' . xg_html('BY_X', xnhtmlentities(xg_username($photo->contributorName))) . '</small></p></li>';
        }
        return '<xg-slideshow class="xg_slideshow" data-seconds="5"' . (empty($options['autoplay']) ? '' : ' data-autoplay') . (empty($options['start']) ? '' : ' data-start="' . (int) $options['start'] . '"')
                . (empty($options['fullUrl']) ? '' : ' data-full="' . xnhtmlentities($options['fullUrl']) . '"') . self::texts() . '><ol>' . $html . '</ol></xg-slideshow>';
    }

    // Music ----------------------------------------------------------------------------------------

    /**
     * Returns a music player with a list of songs.
     *
     * @param $tracks array  Track objects, or arrays with the keys url, title, artist, artwork, duration (seconds) for songs of another website
     * @param $options array  autoplay, shuffle; showPlaylist - whether to show the list (default: true);
     *         showContributor - whether to tell who has added a song; canRate, canAdd, canFeature - whether to show these controls;
     *         popupUrl - address of the player in a window of its own
     * @return string  HTML
     */
    public static function music($tracks, $options = array()) {
        $showDownload = ! XG_App::musicDownloadIsDisabled();
        $songs = array();
        foreach ($tracks as $track) { $songs[] = is_array($track) ? $track : self::song($track); }
        $songs = array_values(array_filter($songs, function ($song) { return mb_strlen((string) $song['url']); }));
        if (! $songs) { return ''; }
        $isExternal = ! empty($options['external']);
        $html = '<xg-player class="xg_player"' . (empty($options['autoplay']) ? '' : ' data-autoplay') . (empty($options['shuffle']) ? '' : ' data-shuffle') . self::texts() . '>'
                . '<audio controls preload="none" src="' . xnhtmlentities($songs[0]['url']) . '"></audio><ol' . (($options['showPlaylist'] ?? true) ? '' : ' hidden') . '>';
        foreach ($songs as $song) {
            $seconds = (int) round((float) ($song['duration'] ?? 0));
            $html .= '<li><a class="xg_song" href="' . xnhtmlentities($song['url']) . '">'
                    . (mb_strlen((string) ($song['artwork'] ?? '')) ? '<img src="' . xnhtmlentities($song['artwork']) . '" width="40" height="40" alt="" loading="lazy">' : '<span class="xg_song_cover">' . xg_icon('music') . '</span>')
                    . '<span class="xg_song_title">' . xnhtmlentities($song['title']) . '</span><span class="xg_song_artist">' . xnhtmlentities((string) ($song['artist'] ?? '')) . '</span></a>'
                    . ($seconds ? '<span class="xg_song_time">' . sprintf('%d:%02d', intdiv($seconds, 60), $seconds % 60) . '</span>' : '');
            $details = array();
            if (! empty($options['showContributor']) && ! empty($song['contributor'])) { $details[] = xg_html('ADDED_BY_X', xg_userlink(XG_Cache::profiles($song['contributor']), $isExternal ? 'target="_blank"' : '')); }
            if (! empty($song['id'])) {
                if (! empty($options['canRate'])) { $details[] = self::stars($song['rating'], W_Cache::getWidget('music')->buildUrl('rating', 'update', array('trackId' => $song['id'], 'xn_out' => 'json'))); }
                if ($showDownload && $song['canDownload'] && ! $isExternal) { $details[] = '<a href="' . xnhtmlentities($song['url']) . '" download>' . xg_html('DOWNLOAD') . '</a>'; }
                if (! empty($options['canAdd']) && $song['canAdd']) { $details[] = self::quietButton(W_Cache::getWidget('music')->buildUrl('playlist', 'addTrack', array('id' => $song['id'], 'xn_out' => 'json')), xg_text('ADD_TO_MY_PAGE'), xg_text('ADDED')); }
                if (! empty($options['canFeature'])) {
                    $details[] = $song['isFeatured'] ? self::quietButton(W_Cache::getWidget('music')->buildUrl('track', 'unfeature', array('id' => $song['id'], 'xn_out' => 'json')), xg_text('STOP_FEATURING'), xg_text('SAVED'))
                            : self::quietButton(W_Cache::getWidget('music')->buildUrl('track', 'feature', array('id' => $song['id'], 'xn_out' => 'json')), xg_text('FEATURE'), xg_text('SAVED'));
                }
            }
            $html .= ($details ? '<small class="xg_song_details">' . implode(' ', $details) . '</small>' : '') . '</li>';
        }
        return $html . '</ol>' . (empty($options['popupUrl']) ? '' : '<p class="xg_player_popup"><a href="' . xnhtmlentities($options['popupUrl']) . '" target="xg_music" data-popup="360x480">' . xg_html('OPEN_IN_WINDOW') . '</a></p>') . '</xg-player>';
    }

    /**
     * Returns a small button that plays a single song.
     *
     * @param $track W_Content  the Track
     * @param $class string  additional CSS classes
     */
    public static function playButton($track, $class = '') {
        $isOwn = XN_Profile::current()->isLoggedIn() && $track->contributorName == XN_Profile::current()->screenName;
        $canDownload = ! XG_App::musicDownloadIsDisabled() && ($track->my->enableDownloadLink || $isOwn || XG_SecurityHelper::userIsAdmin());
        $attributes = ' class="' . trim($class . ' play-button') . '" aria-label="' . xg_html('PLAY_X', xnhtmlentities((string) $track->my->trackTitle)) . '"';
        return $canDownload ? '<a href="' . xnhtmlentities($track->my->audioUrl) . '"' . $attributes . '>' . xg_icon('play') . '</a>'
                : '<button type="button" data-src="' . xnhtmlentities($track->my->audioUrl) . '"' . $attributes . '>' . xg_icon('play') . '</button>';
    }

    /** Returns the length of a track, such as 3:25, or an empty string if it is unknown. */
    public static function duration($track) {
        $seconds = (int) round(self::seconds($track));
        return $seconds ? sprintf('%d:%02d', intdiv($seconds, 60), $seconds % 60) : '';
    }

    private static function seconds($track) {
        $duration = (string) $track->my->duration;
        // It is stored in milliseconds; the program before this one has also stored it as 3:25
        return preg_match('/^(?:(\d+):)?(\d+):(\d\d)$/', $duration, $parts) ? (int) $parts[1] * 3600 + $parts[2] * 60 + $parts[3] : xg_to_number($duration) / 1000;
    }

    /** Returns what the player shows of a track. */
    private static function song($track) {
        $isOwn = XN_Profile::current()->isLoggedIn() && $track->contributorName == XN_Profile::current()->screenName;
        return array('id' => $track->id, 'url' => $track->my->audioUrl, 'title' => mb_strlen((string) $track->my->trackTitle) ? $track->my->trackTitle : ($track->title ? $track->title : xg_text('UNTITLED')),
                'artist' => $track->my->artist, 'artwork' => $track->my->artworkUrl, 'duration' => self::seconds($track), 'contributor' => $track->contributorName,
                'rating' => $track->my->ratingAverage, 'canDownload' => $track->my->enableDownloadLink || $isOwn,
                'canAdd' => $track->my->enableProfileUsage && ! $isOwn, 'isFeatured' => (bool) $track->my->{XG_PromotionHelper::attributeName()});
    }

    // Videos ---------------------------------------------------------------------------------------

    /**
     * Returns the player for an uploaded video.
     *
     * @param $url string  address of the file
     * @param $options array  type - MIME type; poster - address of a picture; width, height - shape of the video; autoplay; title
     * @return string  HTML
     */
    public static function video($url, $options = array()) {
        $width = max(1, (int) ($options['width'] ?? 640));
        $height = max(1, (int) ($options['height'] ?? 360));
        return '<video class="xg_video" controls playsinline preload="metadata" width="' . $width . '" height="' . $height . '" style="aspect-ratio:' . $width . '/' . $height . '"'
                . (empty($options['poster']) ? '' : ' poster="' . xnhtmlentities($options['poster']) . '"') . (empty($options['autoplay']) ? '' : ' autoplay')
                . (empty($options['title']) ? '' : ' aria-label="' . xnhtmlentities($options['title']) . '"') . '>'
                . '<source src="' . xnhtmlentities($url) . '"' . (empty($options['type']) ? '' : ' type="' . xnhtmlentities($options['type']) . '"') . '>'
                . '<a href="' . xnhtmlentities($url) . '">' . xg_html('DOWNLOAD') . '</a></video>';
    }

    // Controls -------------------------------------------------------------------------------------

    /**
     * Returns five stars to click on.
     *
     * @param $rating float  the present average
     * @param $url string  address that gets the parameter "rating" (1 to 5) by POST
     */
    public static function stars($rating, $url) {
        $html = '';
        for ($i = 1; $i <= 5; $i++) {
            $html .= '<button type="button" value="' . $i . '"' . ($rating >= $i - 0.5 ? ' class="on"' : '') . ' aria-label="' . xnhtmlentities(xg_text('N_STARS_OUT_OF_M', $i, 5)) . '">★</button>';
        }
        return '<span class="xg_stars" role="group" aria-label="' . xg_html('RATING') . '" data-url="' . xnhtmlentities($url) . '">' . $html . '</span>';
    }

    /**
     * Returns a button that does something without leaving the page, so that the music goes on playing.
     *
     * @param $url string  address that is requested by POST
     * @param $label string  plain text of the button
     * @param $doneLabel string  its text afterwards
     */
    public static function quietButton($url, $label, $doneLabel) {
        return '<button type="button" class="xg_quiet" data-post="' . xnhtmlentities($url) . '" data-done="' . xnhtmlentities($doneLabel) . '">' . xnhtmlentities($label) . '</button>';
    }
}
