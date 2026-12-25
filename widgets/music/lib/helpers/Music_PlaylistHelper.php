<?php

/**
 * Common code for saving and querying playlists
 */
class Music_PlaylistHelper {
    /** The maximum number of music tracks per playlist */
    const PLAYLIST_TRACK_LIMIT = 100;

    /**
     * Loads the user default playlist(library) object from the content store.
     *  If there is no default playlist yet for the specified user, a new one will be created and stored.
     */
    public static function loadOrCreateDefaultUserPlaylist($profileOrScreenName, $begin = 0, $end = 100) {
        W_Cache::getWidget('music')->includeFileOnce('/lib/helpers/Music_TrackHelper.php');
        $user = User::load($profileOrScreenName);
        if ($user && !self::get($user, 'defaultPlaylist')) {
            $playlist = Playlist::create();
            $tracks = array();
            $tracksData = array('numTracks'=>0);
            $playlist->my->set('tracks', '', XN_Attribute::STRING);
            $playlist->my->set('trackCount', 0,  XN_Attribute::NUMBER);
            $playlist->save();
            self::set($user, 'defaultPlaylist', $playlist->id, XN_Attribute::STRING);
            self::set($user, 'playlistCount', 1, XN_Attribute::NUMBER);
            $user->save();
        } elseif ($user && self::get($user, 'defaultPlaylist') ) {
            $playlist = Playlist::load(self::get($user, 'defaultPlaylist'));
            $tracksData = Music_TrackHelper::getSpecificTracks($profileOrScreenName, explode(',',$playlist->my->tracks), null,$begin, $end);
            $tracks = $tracksData['tracks'];
        } else {
            throw new Exception('Error loading user object');
        }
        return array('playlist'=>$playlist,'tracks'=>$tracks, 'numTracks' => $tracksData['numTracks']);
    }

    public static function loadOrCreateDefaultNetworkPlaylist($widget = null, $begin = 0, $end = 100) {
        if(!$widget) {
            $widget = W_Cache::getWidget('music');
        }
        if(!$widget->privateConfig['mainPlaylist']) {
            $playlist = Playlist::create();
            $tracks = array();
            $tracksData = array('numTracks'=>0);
            $playlist->my->set('tracks', '', XN_Attribute::STRING);
            $playlist->my->set('trackCount', 0,  XN_Attribute::NUMBER);
            $playlist->my->allowAdminEditing = true;
            $playlist->save();
            $widget->privateConfig['mainPlaylist'] = $playlist->id;
            $widget->saveConfig();
        } else {
            $playlist = Playlist::load($widget->privateConfig['mainPlaylist']);
            $tracksData = Music_TrackHelper::getSpecificTracks(null , explode(',',$playlist->my->tracks), null,$begin, $end);
            $tracks = $tracksData['tracks'];
        }
        return array('playlist'=>$playlist,'tracks'=>$tracks, 'numTracks' => $tracksData['numTracks']);
    }

    public static function limitReached($playlist){
        return ($playlist->my->trackCount >= self::PLAYLIST_TRACK_LIMIT);
    }

    /*returns the number of tracks that can be added before the playlist limit is reached*/
    public static function getRemainingSize($playlist){
        return (self::PLAYLIST_TRACK_LIMIT - $playlist->my->trackCount);
    }

    /**
     * Returns the songs of a playlist that the current person may play.
     *
     * @param $id string  the ID of a Playlist, or 'most_recent', 'featured' or 'highest_rated'
     * @param $limit integer  maximum number of songs
     * @return array  Track objects
     */
    public static function tracks($id, $limit = self::PLAYLIST_TRACK_LIMIT) {
        $widget = W_Cache::getWidget('music');
        $widget->includeFileOnce('/lib/helpers/Music_TrackHelper.php');
        switch ((string) $id) {
            case '': return array();
            case 'most_recent': $data = Music_TrackHelper::getRecentTracks(0, min($limit, 20)); break;
            case 'featured': $data = Music_TrackHelper::getPromotedTracks(min($limit, 50)); break;
            case 'highest_rated': $data = Music_TrackHelper::getHighestRatedTracks(min($limit, 50)); break;
            default:
                try { $playlist = Playlist::load($id); } catch (Exception $e) { return array(); }
                if (! $playlist || ! mb_strlen(trim((string) $playlist->my->tracks, ', '))) { return array(); }
                $data = Music_TrackHelper::getSpecificTracks(XN_Profile::current(), array_values(array_filter(explode(',', $playlist->my->tracks))), null, 0, $limit);
                // A song that may not be put on the pages of others is played only in the playlist of the member who has added it
                return array_values(array_filter($data['tracks'], function ($track) use ($playlist) {
                    return $track->my->enableProfileUsage == 'on' || $track->contributorName == $playlist->contributorName;
                }));
        }
        return array_values($data['tracks']);
    }

    /**
     * Returns the episodes of a podcast, or the songs of a playlist on another website.
     *
     * @param $url string  address of an RSS or Atom feed, or of an XSPF or M3U playlist
     * @return array  the songs, in the form that XG_PlayerHelper::music() takes
     */
    public static function externalTracks($url, $limit = 50) {
        $cacheId = 'music-external-' . md5((string) $url);
        $tracks = XN_Cache::get($cacheId, 15 * 60);
        if (is_array($tracks)) { return array_slice($tracks, 0, $limit); }
        try {
            $response = Collective_Http::fetch((string) $url, array('timeout' => 8, 'maxSize' => 5000000));
            $tracks = $response['status'] == 200 ? self::parsePlaylist($response['body'], $response['url']) : array();
        } catch (Exception $e) {
            error_log('Cannot read the playlist ' . $url . ': ' . $e->getMessage());
            $tracks = array();
        }
        XN_Cache::put($cacheId, $tracks);
        return array_slice($tracks, 0, $limit);
    }

    /**
     * Finds the songs in a feed or playlist.
     *
     * @param $data string  contents of the file
     * @param $baseUrl string  its address
     */
    public static function parsePlaylist($data, $baseUrl) {
        $tracks = array();
        $add = function ($url, $title, $artist = '', $artwork = '', $duration = '') use (&$tracks) {
            $url = trim((string) $url);
            if (! preg_match('@^https?://@i', $url) || count($tracks) >= 200) { return; }
            $seconds = 0;
            foreach (explode(':', trim((string) $duration)) as $part) { $seconds = $seconds * 60 + (int) $part; }
            $title = trim(strip_tags((string) $title));
            $tracks[] = array('url' => $url, 'title' => $title === '' ? rawurldecode(basename((string) parse_url($url, PHP_URL_PATH))) : $title, 'artist' => trim(strip_tags((string) $artist)),
                    'artwork' => preg_match('@^https://@i', trim((string) $artwork)) ? trim((string) $artwork) : '', 'duration' => $seconds);
        };
        if (preg_match('/^\s*(?:\xEF\xBB\xBF)?\s*</', $data)) {
            $previous = libxml_use_internal_errors(true);
            $xml = simplexml_load_string(ltrim($data, "\xEF\xBB\xBF \t\r\n"), 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
            if (! $xml) { return array(); }
            if (isset($xml->trackList)) {
                foreach ($xml->trackList->track as $track) { $add($track->location, $track->title, $track->creator, $track->image, (float) $track->duration / 1000); }
                return $tracks;
            }
            $itunes = 'http://www.itunes.com/dtds/podcast-1.0.dtd';
            $channel = $xml->channel;
            $author = $channel ? (string) $channel->children($itunes)->author : '';
            $picture = $channel && $channel->children($itunes)->image ? (string) $channel->children($itunes)->image->attributes()->href : '';
            foreach ($channel ? $channel->item : array() as $item) {
                $enclosure = $item->enclosure;
                if (! $enclosure || ! self::isAudio($enclosure['type'], $enclosure['url'])) { continue; }
                $own = $item->children($itunes);
                $add($enclosure['url'], $item->title, (string) $own->author ? $own->author : $author, $own->image ? $own->image->attributes()->href : $picture, $own->duration);
            }
            foreach ($xml->entry as $entry) {
                foreach ($entry->link as $link) {
                    if ((string) $link['rel'] === 'enclosure' && self::isAudio($link['type'], $link['href'])) { $add($link['href'], $entry->title, $entry->author->name); }
                }
            }
            return $tracks;
        }
        // A list of addresses, each perhaps after a line like "#EXTINF:123,Artist - Title"
        $title = '';
        $duration = 0;
        foreach (preg_split('/\R/', $data) as $line) {
            $line = trim($line);
            if (preg_match('/^#EXTINF:\s*(-?\d+)[^,]*,(.*)$/', $line, $match)) { list(, $duration, $title) = $match; continue; }
            if ($line === '' || $line[0] === '#') { continue; }
            if (! preg_match('@^https?://@i', $line)) { $line = Collective_Http::resolve($line, $baseUrl); }
            if (preg_match('/[\x00-\x1f<>]/', $line)) { continue; }
            $add($line, $title, '', '', max(0, (int) $duration));
            $title = '';
            $duration = 0;
        }
        return $tracks;
    }

    /** Whether a file is one that browsers play as sound. */
    private static function isAudio($type, $url) {
        return preg_match('@^audio/@i', trim((string) $type)) || preg_match('/\.(?:mp3|m4a|aac|ogg|oga|opus|wav|flac)(?:$|\?)/i', (string) $url);
    }

    public static function get($user, $name) {
        return $user->my->raw(self::attributeName($name));
    }

    public static function set($user, $name, $value, $type = XN_Attribute::STRING) {
        $user->my->set(self::attributeName($name), $value, $type);
    }

    public static function attributeName($attributeName) {
        if (in_array($attributeName, array('defaultVisibility', 'addCommentPermission', 'emailActivityPref', 'emailModeratedPref'))) {
            // These attributes are shared with the Video and Blog widgets [Jon Aquino 2006-12-01]
            return $attributeName;
        }
        return XG_App::widgetAttributeName(W_Cache::getWidget('music'), $attributeName);
    }

    public static function removeTrackEntry($user, $playlist, $trackId) {
        $tracksData = Music_TrackHelper::getSpecificTracks($user, explode(',',$playlist->my->tracks));
        $tracks = $tracksData['tracks'];
        $newtracks = array();
        foreach($tracks as $track ) {
            if($track->id != $trackId) {
                $newtracks[] = $track->id;
            }
        }
        $playlist->my->set('tracks', implode(',', $newtracks), XN_Attribute::STRING);
        $playlist->my->trackCount = count($newtracks);
        $playlist->save();
    }
    
    /**
     *  Remove all Playlist-related content objects (except for home playlist) for the specified user
     *
     *  @param $userObj User object for the user in question
     *  @return array number of objects removed, number of objects remaining
     */
    public static function removeByUser($userObj) {
        $removedCount = 0;
        $remainingCount = 0;

        $query = XN_Query::create('Content')
                ->filter('owner')
                ->filter('contributorName', '=', $userObj->contributorName)
                ->filter('type', '=', 'Playlist')
                ->alwaysReturnTotalCount(true);
                
        // BAZ-3207 [Charles 2008-08-14] deleting the homepage playlist causes an error (reference to null)  
        // for the music player. Jon A says its ok for the home playlist to be owned by a banned user
        $homePlaylistId = W_Cache::getWidget('music')->privateConfig['mainPlaylist'];
        if ($homePlaylistId) {
            $query->filter('id', '<>', $homePlaylistId);
        }
                
        $oldCount = $query->execute();
        if (xg_count($oldCount) > 0) {
            $removedCount += xg_count($oldCount);
            XN_Content::delete($oldCount);
        }
        if ($query->getTotalCount() > xg_count($oldCount)) {
            $remainingCount += ($query->getTotalCount() - xg_count($oldCount));
        }

        self::set($userObj, 'defaultPlaylist', '');

        if ($removedCount > 0) {
            $userObj->save();
        }
        
        return array($removedCount, $remainingCount);
    }
    
    public static function updateTrackCount($user, $playlist) {
        $tracksData = Music_TrackHelper::getSpecificTracks($user, explode(',',$playlist->my->tracks));
        $trackIds = array();
        foreach($tracksData['tracks'] as $track){
            $trackIds[] = $track->id;
        }
        $playlist->my->set('tracks', implode(',', $trackIds), XN_Attribute::STRING);
        $playlist->my->trackCount = count($trackIds);
        $playlist->save();
    }

    /** @deprecated  This function is no longer used */
    public static function removeRestrictedTracks($tracks) {
        $result = array();
        foreach($tracks as $track) {
            if ($track->my->enableProfileUsage == 'on') {
                $result[] = $track;
            }
        }
        return $result;
    }

    /**
     * Adds the tracks to the playlist
     *
     * @param $tracks array  the XN_Content or W_Content Track objects
     * @param $playlistId string  the ID of the playlist to update
     * @param $isMainPlaylist boolean  (if $playlistId is null) whether to update the network playlist or the user playlist
     * @param $helpers array
     *         musicUserHelper - Music_UserHelper or mock object;
     *         musicPlaylistHelper - Music_PlaylistHelper or mock object;
     *         xgActivityHelper - XG_ActivityHelper or mock object;
     *         playlistModel - Playlist or mock object;
     * @return $playlist XN_Content|W_Content  the updated Playlist
     */
    public static function addTracks($tracks, $playlistId, $isMainPlaylist, $helpers) {
        foreach ($helpers as $key => $value) { ${$key} = $value; }
        $playlist = self::loadOrCreatePlaylist($playlistId, $isMainPlaylist, $helpers);
        $playlist->my->trackCount += xg_count($tracks);
        $trackIds = array();
        foreach ($tracks as $track) { $trackIds[] = $track->id; }
        $playlist->my->set('tracks', implode(',', $trackIds) . ',' . $playlist->my->tracks, XN_Attribute::STRING);
        $playlist->save();
        $user = $musicUserHelper->load(XN_Profile::current());
        $musicUserHelper->addTracks($user, xg_count($tracks));
        $user->save();
        XG_App::includeFileOnce('/lib/XG_ActivityHelper.php');
        $subcategory = $isMainPlaylist ? XG_ActivityHelper::SUBCATEGORY_HOME_TRACK : XG_ActivityHelper::SUBCATEGORY_TRACK;
        $xgActivityHelper->logActivityIfEnabled(XG_ActivityHelper::CATEGORY_NEW_CONTENT, $subcategory, $user->contributorName, $tracks);
        return $playlist;
    }

    /**
     * Loads the specified playlist, or creates it if necessary.
     *
     * @param $playlistId string  the ID of the playlist to update
     * @param $isMainPlaylist boolean  (if $playlistId is null) whether to update the network playlist or the user playlist
     * @param $helpers array
     *         musicPlaylistHelper - Music_PlaylistHelper or mock object;
     *         playlistModel - Playlist or mock object;
     * @return $playlist XN_Content|W_Content  the updated Playlist
     */
    public static function loadOrCreatePlaylist($playlistId, $isMainPlaylist, $helpers) {
        foreach ($helpers as $key => $value) { ${$key} = $value; }
        if ($playlistId) {
            return $playlistModel->load($playlistId);
        } elseif ($isMainPlaylist) {
            $playlistData = $musicPlaylistHelper->loadOrCreateDefaultNetworkPlaylist(W_Cache::current('W_Widget'));
            return $playlistData['playlist'];
        } else {
            $playlistData = $musicPlaylistHelper->loadOrCreateDefaultUserPlaylist(XN_Profile::current());
            return $playlistData['playlist'];
        }
    }

}

