<?php

class Music_PlaylistController extends W_Controller {

    public function _before() {
        $this->_widget->includeFileOnce('/lib/helpers/Music_TrackHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Music_PlaylistHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Music_SecurityHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Music_UserHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Music_ContentHelper.php');
        XG_App::includeFileOnce('/lib/XG_FullNameHelper.php');
        XG_App::includeFileOnce('/lib/XG_PromotionHelper.php');
    }

    /**
     * Pokes a hole in the app-wide privacy mechanism.
     *
     * @param $action string  The name of the action
     * @return boolean  Whether to bypass the privacy mechanism for the given action
     */
    public function action_overridePrivacy($action) {
        // The page for frames checks the access code itself
        return $action == 'embeddable' || (isset($_GET['fmt']) && $action == 'show');
    }

    /**
     * Adds a song to a playlist of the current member.
     *
     * Expected parameters:
     *     id - ID of the Track
     *     playlistId - ID of the Playlist; if it is missing, the song goes to the member's own page
     *     xn_out - "json"
     */
    public function action_addTrack() {
        XG_SecurityHelper::redirectIfNotMember();
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { throw new Exception('Not a POST'); }
        if (! $_REQUEST['id']) { throw new Exception('No track specified'); }
        if ($_REQUEST['playlistId']) {
            $playlist = Playlist::load($_REQUEST['playlistId']);
            if ($this->error = XG_SecurityHelper::checkCurrentUserContributedOrIsAdmin($this->_user, $playlist)) {
                $this->render('error', 'index');
                return;
            }
        } else {
            $playlistData = Music_PlaylistHelper::loadOrCreateDefaultUserPlaylist($this->_user);
            $playlist = $playlistData['playlist'];
        }
        $track = Track::load($_REQUEST['id']);
        if (! $track->my->enableProfileUsage && $track->contributorName != $this->_user->screenName) {
            throw new Exception("This track cannot be added to user pages, ask the owner to check the 'Allow people to put this song on their pages' checkbox");
        }
        $trackIds = array_filter(explode(',', (string) $playlist->my->tracks));
        if (! in_array($track->id, $trackIds) && ! Music_PlaylistHelper::limitReached($playlist)) {
            array_unshift($trackIds, $track->id);
            $playlist->my->set('tracks', implode(',', $trackIds), XN_Attribute::STRING);
            $playlist->my->set('trackCount', count($trackIds), XN_Attribute::NUMBER);
            $playlist->save();
        }
        $this->success = in_array($track->id, $trackIds);
    }

    public function action_edit() {
        XG_SecurityHelper::redirectIfNotMember();
        $this->begin = isset($_GET['begin'])?$_GET['begin']:0;
        $this->end = isset($_GET['end'])?$_GET['end']:100;
        if(!$_REQUEST['id']) {
            //use default playlist for that user
            $playlistData = Music_PlaylistHelper::loadOrCreateDefaultUserPlaylist($this->_user, $this->begin, $this->end);
        } else {
            $playlist = Playlist::load($_REQUEST['id']);
            if ($this->error = XG_SecurityHelper::checkCurrentUserContributedOrIsAdmin($this->_user, $playlist)) {
                $this->render('error', 'index');
                return;
            }
            $playlistData = Music_TrackHelper::getSpecificTracks($this->_user, explode(',',$playlist->my->tracks));
        }
        $tracks = $playlistData['tracks'];
        $this->tracks = $playlistData['tracks'];
        if(!$playlist) $playlist = $playlistData['playlist'];
        //assure that tracks without the enableProfileUsage mark will not be playable (striked visual)
        $tracks = self::removeUnavailableTracks($tracks, $playlist->contributorName);

        $this->playlist = $playlist;
        $this->canReorder         = ( (XG_SecurityHelper::passed(XG_SecurityHelper::checkCurrentUserContributed($this->_user, $this->playlist)))
                                      || ($playlist->my->allowAdminEditing && XG_SecurityHelper::userIsAdmin($this->_user)) );
        $this->canEditTracks      = ( (XG_SecurityHelper::passed(XG_SecurityHelper::checkCurrentUserContributed($this->_user, $this->playlist)))
                                      || ($playlist->my->allowAdminEditing && XG_SecurityHelper::userIsAdmin($this->_user)) );
        $this->canAddTracks       = $this->canReorder;
        $this->trackCountChange = $_GET['trackCountChange'];
        $this->uploaded = $_GET['uploaded'];
        $this->limitReached = $_GET['limitReached'];;
        $this->playlistLimit = Music_PlaylistHelper::PLAYLIST_TRACK_LIMIT;
    }

    /*
     * Replace the track order of the playlist section from $begin to $end
     * with the given trackList (a comma separated track ids list)
    */
    public function action_reorder() {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { return $this->redirectTo('edit', 'playlist', array('id' => $_REQUEST['id'])); }
        XG_SecurityHelper::redirectIfNotMember();
        if (! isset($_REQUEST['id'])) { throw new Exception("No playlist specified"); }
        $playlist = Playlist::load($_REQUEST['id']);
        if ($this->error = XG_SecurityHelper::checkCurrentUserContributedOrIsAdmin($this->_user, $playlist)) {
            $this->render('error', 'index');
            return;
        }
        $trackIds = array_filter(explode(',', (string) $playlist->my->tracks), 'strlen');
        $newTrackIds = array_values(array_unique(array_intersect(array_filter((array) $_POST['tracks'], 'is_string'), $trackIds)));
        list($movedId, $step) = explode(' ', $_POST['move'] . ' ');
        $from = array_search($movedId, $newTrackIds, true);
        if ($from !== false) {
            $moved = array_splice($newTrackIds, $from, 1);
            array_splice($newTrackIds, max(0, $from + (int) $step), 0, $moved);
        }
        if ($newTrackIds) {
            $begin = max(0, (int) $_POST['begin']);
            array_splice($trackIds, $begin, max(0, (int) $_POST['end'] - $begin), $newTrackIds);
            $playlist->my->set('tracks', implode(',', array_unique($trackIds)));
            $playlist->save();
        }
        if ($from !== false) { return $this->redirectTo('edit', 'playlist', array('id' => $playlist->id, 'begin' => $_POST['begin'], 'end' => $_POST['end'])); }
        $this->redirectTo($playlist->id == $this->_widget->privateConfig['mainPlaylist'] ? xg_absolute_url('/') : W_Cache::getWidget('profiles')->buildUrl('profile', 'show', '?id=' . $playlist->contributorName));
    }

    public function action_show($playlistId = null, $playlistFormat = null) {
        $begin       = isset($_GET['begin'])?$_GET['begin']:0;
        $end         = isset($_GET['end'])?$_GET['end']:100;
        if(! is_null($playlistFormat))  $_GET['fmt']    = $playlistFormat;
        $playlistId = (! is_null($playlistId)) ? $playlistId : $_GET['id'];
        if (is_null($playlistId)) {
            if (!$this->_user->isLoggedIn()) {
                throw new Exception("No playlist specified");
            } else {
                $playlistData = Music_PlaylistHelper::loadOrCreateDefaultUserPlaylist($this->_user, $begin, $end);
                $playlist = $playlistData['playlist'];
                $tracks = $playlistData['tracks'];
            }
        } else {
            $playlist = Playlist::load($playlistId);
            $tracksData = Music_TrackHelper::getSpecificTracks($this->_user, explode(',',$playlist->my->tracks), null, $begin, $end);
            $tracks = $tracksData['tracks'];
        }

        //assure that tracks without the enableProfileUsage mark will only be visible on playlists by the track owner
        $tracks = self::removeUnavailableTracks($tracks, $playlist->contributorName);

        //assure that external/unlogged queries for the playlist dont get the special tracks (download link off or profileusage off)
        if (!$this->_user->isLoggedIn()) {
            if ((isset($_GET['fmt']))&&(! Music_SecurityHelper::canAccessEmbeddableData($_GET))) {
                throw new Exception();
            }
            //$tracks = Music_PlaylistHelper::removeRestrictedTracks($tracks);
        }

        $this->tracks = $tracks;
        $this->playlist = $playlist;
        $this->begin = (int) $begin;
        $this->listDescription = $playlist->description;
        $this->listPage = $this->_buildUrl('playlist', 'show', array('id' => $this->playlist->id));
        $this->feedLink = $this->_buildUrl('playlist', 'show', array('id' => $this->playlist->id, 'xn_auth' => 'no', 'fmt' => 'xspf'));
        $this->listIdentifier = $this->playlist->id;
        $this->pubDate = $this->playlist->createdDate;
        $this->title = $playlist->title;
        $this->creator = $playlist->contributorName;
        //use the first track album image as playlist image in case the playlist doesnt have one
        $this->playlistImage = $playlist->my->artworkUrl ? $playlist->my->artworkUrl : ($tracks ? $tracks[0]->my->artworkUrl : null);

        try{
            $user = Music_UserHelper::load($this->_user);
        } catch (Exception $e) {}
        $this->user = $user;

        if ($_GET['fmt'] == 'm3u') {
            header('Content-Type: audio/x-mpegurl');
            $this->render('m3u');
        }
        if ($_GET['fmt'] == 'xspf') {
            header('Content-Type: application/xspf+xml');
            $this->render('xspf');
        }
        if ($_GET['fmt'] == 'internal') {
            $this->render('blank');
        }
        return $tracks;
    }

    /*
    */
    public function removeUnavailableTracks($tracks, $playlistOwner) {
        $result = array();
        foreach($tracks as $track) {
            if (($track->my->enableProfileUsage=='on')||($track->contributorName == $playlistOwner)) {
                $result[] = $track;
            }
        }
        return $result;
    }

    /**
     * Shows the music player inside a frame, on this network or on another website, or in a window of its own.
     *
     * Expected GET parameters:
     *     list - ID of a Playlist, or most_recent, featured or highest_rated; the playlist of the network if it is missing
     *     autoplay, shuffle - "true" or "false"
     *     showPlaylist - "false" to show only the song that is playing
     *     popup - 1 if the player has been opened from a page of the network
     *     x - access code, for networks that are not public
     *     and settings for a preview: see XG_EmbeddableHelper::startPage() and brand()
     */
    public function action_embeddable() {
        XG_App::includeFileOnce('/lib/XG_EmbeddableHelper.php');
        $list = $_GET['list'] ? $_GET['list'] : $this->_widget->privateConfig['mainPlaylist'];
        $isAllowed = Music_SecurityHelper::canAccessEmbeddableData($_GET) || User::isMember($this->_user);
        $this->tracks = $isAllowed ? Music_PlaylistHelper::tracks($list) : array();
        $this->options = $_GET;
        $isMember = $_GET['popup'] && User::isMember($this->_user);
        $this->playerOptions = array(
                'external' => true,
                'autoplay' => $_GET['autoplay'] == 'true',
                'shuffle' => $_GET['shuffle'] == 'true',
                'showPlaylist' => $_GET['showPlaylist'] != 'false',
                'showContributor' => in_array($list, array('most_recent', 'featured', 'highest_rated')),
                'canRate' => $isMember,
                'canAdd' => $isMember);
    }

    /**
     * Removes the track from the specified playlist. Does not delete the Track object.
     *
     * Expected GET parameters:
     *     id - ID of the Playlist
     *     trackId - ID of the Track to remove from the playlist
     *     xn_out - "json"
     */
    public function action_removeTrack() {
        $playlist = Playlist::load($_GET['id']);
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { throw new Exception('Not a POST'); }
        if (XG_SecurityHelper::failed(XG_SecurityHelper::checkCurrentUserContributedOrIsAdmin($this->_user, $playlist))) { throw new Exception('Not allowed (962167123)'); }
        Music_PlaylistHelper::removeTrackEntry($this->_user, $playlist, $_GET['trackId']);
    }

}

?>
