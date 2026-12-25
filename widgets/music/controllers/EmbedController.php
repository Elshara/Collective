<?php
/**

 * Dispatches requests pertaining to "embeds", which are reusable
 * page components.
 */
class Music_EmbedController extends W_Controller {
    protected function _before() {
        XG_App::includeFileOnce('/lib/XG_Embed.php');
        $this->_widget->includeFileOnce('/lib/helpers/Music_PlaylistHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Music_SecurityHelper.php');
    }

    public function action_embed1($args) { $this->renderEmbed($args['embed'], 1); }
    public function action_embed2($args) { $this->renderEmbed($args['embed'], 2); }
    private function renderEmbed($embed, $columnCount) {
        $this->userIsAdmin = XG_SecurityHelper::userIsAdmin($this->_user);
        $this->setValuesUrl = $this->_buildUrl('embed', 'setValues', array('id' => $embed->getLocator(), 'xn_out' => 'json', 'columnCount' => $columnCount, 'sidebar' => XG_App::isSidebarRendering() ? '1' : '0'));
        if ($embed->getType() == 'profiles') {
            $this->playlist_options = array(array('label' => xg_text('PLAYLIST'), 'value' => 'userplaylist'),
                                            array('label' => xg_text('PODCAST'), 'value' => 'podcast'));
            $defaultPlaylistSet = 'userplaylist';
        } else {
            $this->playlist_options = array(array('label' => xg_text('PLAYLIST'), 'value' => 'homeplaylist'),
                                            array('label' => xg_text('MOST_RECENT_TRACKS'), 'value' => 'recent'),
                                            array('label' => xg_text('FEATURED_TRACKS'), 'value' => 'featured'),
                                            array('label' => xg_text('HIGHEST_RATED_TRACKS'), 'value' => 'highestrated'),
                                            array('label' => xg_text('PODCAST'), 'value' => 'podcast'));
            $defaultPlaylistSet = 'homeplaylist';
        }
        $embed->set('autoplay', $embed->get('autoplay') ? $embed->get('autoplay') : '');
        $embed->set('shuffle', $embed->get('shuffle') ? $embed->get('shuffle') : '');
        $embed->set('playlistSet', $embed->get('playlistSet') ? $embed->get('playlistSet') : $defaultPlaylistSet);
        $embed->set('showPlaylist', $embed->get('showPlaylist') ? $embed->get('showPlaylist') : 'true');
        $this->columnCount = $columnCount;
        $this->prepareBody($embed);
        $this->title = xg_text('MUSIC');
        if ($embed->getType() == 'profiles' && $this->embed->isOwnedByCurrentUser()) { $this->title = xg_text('MY_MUSIC'); }
        $this->render('embed');
    }

    public function action_setValues() {
        $embed = XG_Embed::load($_GET['id']);
        if (! $embed->isOwnedByCurrentUser()) { throw new Exception('Not embed owner.'); }
        $embed->set('autoplay', $_POST['autoplay'] == 'true' ? 'true' : 'false');
        $embed->set('shuffle', $_POST['shuffle'] == 'true' ? 'true' : 'false');
        $embed->set('showPlaylist', $_POST['showPlaylist'] == 'false' ? 'false' : 'true');
        $embed->set('playlistSet', in_array($_POST['playlistSet'], array('homeplaylist', 'userplaylist', 'recent', 'featured', 'highestrated', 'podcast')) ? $_POST['playlistSet'] : 'homeplaylist');
        if ($embed->get('playlistSet') == 'podcast') {
            $url = trim((string) $_POST['playlistUrl']);
            $embed->set('playlistUrl', preg_match('@^https?://\S+$@i', $url) ? $url : '');
        }
        $this->prepareBody($embed);
        ob_start();
        $this->renderPartial('fragment_moduleBodyAndFooter', array('columnCount' => (int) $_POST['columnCount']));
        $this->moduleBodyAndFooterHtml = trim(ob_get_contents());
        ob_end_clean();

        // invalidate admin sidebar if necessary
        if ($_GET['sidebar']) {
            XG_App::includeFileOnce('/lib/XG_LayoutHelper.php');
            XG_LayoutHelper::invalidateAdminSidebarCache();
        }
    }

    /**
     * Returns whether the current user can see the Add Music link.
     *
     * @param $embed XG_Embed  stores the module data.
     * @return boolean  whether permission is granted
     */
    private function currentUserCanAddTracks($embed) {
        return $embed->isOwnedByCurrentUser() && in_array($embed->get('playlistSet'), array('recent', 'userplaylist', 'homeplaylist'));
    }

    /**
     * Returns whether the current user can see the Add Music link.
     *
     * @param $embed XG_Embed  stores the module data.
     * @param $playlist XN_Content|W_Content  the current Playlist, or null if there isn't one yet
     * @return boolean  whether permission is granted
     */
    private function currentUserCanEditPlaylist($embed, $playlist) {
        return in_array($embed->get('playlistSet'), array('userplaylist', 'homeplaylist')) && $playlist && XG_SecurityHelper::passed(XG_SecurityHelper::checkCurrentUserContributedOrIsAdmin($this->_user, $playlist));
    }

    /**
     * Returns the songs that the module plays.
     *
     * @param $embed XG_Embed  stores the module data.
     * @return array  Track objects, or arrays for the songs of a podcast
     */
    private function getSelectedTracks($embed) {
        $embed->set('playlistId', null);
        switch ($embed->get('playlistSet')) {
            case 'homeplaylist':
                $embed->set('playlistId', $this->_widget->privateConfig['mainPlaylist'] ? $this->_widget->privateConfig['mainPlaylist'] : null);
                return Music_PlaylistHelper::tracks($embed->get('playlistId'));
            case 'userplaylist':
                $embed->set('playlistId', Music_PlaylistHelper::get(User::load($embed->getOwnerName()), 'defaultPlaylist'));
                return Music_PlaylistHelper::tracks($embed->get('playlistId'));
            case 'recent': return Music_PlaylistHelper::tracks('most_recent');
            case 'featured': return Music_PlaylistHelper::tracks('featured');
            case 'highestrated': return Music_PlaylistHelper::tracks('highest_rated');
            case 'podcast': return $embed->get('playlistUrl') ? Music_PlaylistHelper::externalTracks($embed->get('playlistUrl')) : array();
            default: return array();
        }
    }

    /**
     * Sets the variables that the module's template needs.
     *
     * @param $embed XG_Embed  stores the module data.
     */
    private function prepareBody($embed) {
        $this->embed = $embed;
        $this->tracks = $this->getSelectedTracks($embed);
        $this->playlistSet = $embed->get('playlistSet');
        $this->playlistId = $embed->get('playlistId');
        $this->playlist = $this->playlistId ? Playlist::load($this->playlistId) : null;
        $this->addToMainPlaylist = $embed->getType() == 'profiles' ? null : 'yes';
        $this->userCanAddTracks = $this->currentUserCanAddTracks($embed);
        $this->userCanEditPlaylist = $this->currentUserCanEditPlaylist($embed, $this->playlist);
        $isOwnPage = $embed->getType() == 'profiles' && $embed->isOwnedByCurrentUser();
        $isPodcast = $this->playlistSet == 'podcast';
        $lists = array('recent' => 'most_recent', 'featured' => 'featured', 'highestrated' => 'highest_rated');
        $this->playerOptions = array(
                'autoplay' => $embed->get('autoplay') == 'true',
                'shuffle' => $embed->get('shuffle') == 'true',
                'showPlaylist' => $embed->get('showPlaylist') != 'false',
                'showContributor' => isset($lists[$this->playlistSet]),
                'canRate' => $this->_user->isLoggedIn() && ! $isPodcast,
                'canAdd' => User::isMember($this->_user) && ! $isPodcast && ! $isOwnPage,
                'canFeature' => XG_SecurityHelper::userIsAdmin() && ! $isPodcast && $embed->getType() == 'profiles',
                'popupUrl' => $isPodcast ? null : $this->_widget->buildUrl('playlist', 'embeddable', array('list' => $lists[$this->playlistSet] ?? $this->playlistId, 'popup' => 1)));
    }

}
