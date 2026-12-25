<?php

/**
 * Pages with the badges and players that people can put on other websites.
 */
class Index_EmbeddableController extends W_Controller {

    /** Pictures that the owner can choose: name of the form field => setting. */
    private static $images = array('bgImage' => 'embeds_backgroundImageUrl', 'badgeFgImage' => 'embeds_badgeLogoImageUrl', 'playerLogoImage' => 'embeds_playerLogoImageUrl');

    protected function _before() {
        XG_App::includeFileOnce('/lib/XG_EmbeddableHelper.php');
        XG_App::includeFileOnce('/lib/XG_ModuleHelper.php');
    }

    public function action_overridePrivacy($action) {
        // The page for frames checks the access code itself
        return $action == 'embeddable';
    }

    /**
     * Displays the badges and players that the network offers, with the code for other websites.
     */
    public function action_list() {
        $modules = XG_ModuleHelper::getEnabledModules();
        $isMember = User::isMember($this->_user);
        $screenName = $this->_user->screenName;
        $name = xnhtmlentities(XN_Application::load()->name);
        $sizes = array();
        foreach (XG_EmbeddableHelper::sizes() as $size => $dimensions) { $sizes[] = array('label' => xg_text(mb_strtoupper($size) . '_N_PIXELS_WIDE', $dimensions[0]), 'width' => $dimensions[0], 'height' => $dimensions[1]); }
        $this->badges = array();
        $this->players = array();
        if ($isMember) {
            $this->badges[] = array('title' => xg_text('MEMBER_BADGE'), 'textHtml' => xg_html('WEAR_IT_WITH_PRIDE', $name), 'hasCustomText' => true,
                    'url' => W_Cache::getWidget('profiles')->buildUrl('profile', 'embeddable', array('username' => $screenName)), 'width' => 280, 'height' => 70,
                    'linkUrl' => User::quickProfileUrl($screenName), 'linkHtml' => xg_html('VIEW_PAGE_ON_APPNAME', $name));
        }
        if (! XG_App::appIsPrivate()) {
            foreach (array('LARGE' => 260, 'SMALL' => 70) as $size => $height) {
                $this->badges[] = array('title' => xg_text('NETWORK_BADGE_' . $size), 'textHtml' => xg_html('SPREAD_THE_WORD_NETWORK_BADGE_' . $size, $name),
                        'url' => $this->_buildUrl('embeddable', 'embeddable', $size == 'LARGE' ? array('large' => 1) : array()), 'width' => 280, 'height' => $height,
                        'linkUrl' => '/', 'linkHtml' => xg_html('VISIT_APPNAME', $name));
            }
        }
        if ($modules['photo']) {
            W_Cache::getWidget('photo')->includeFileOnce('/lib/helpers/Photo_AlbumHelper.php');
            $sources = array(xg_text('FROM_THE_BAZEL') => array('photoSet' => 'all'), xg_text('FEATURED') => array('photoSet' => 'promoted'));
            if ($isMember) {
                $sources = array(xg_text('MY_MOST_RECENT') => array('photoSet' => 'for_contributor', 'contributorName' => $screenName)) + $sources;
                foreach (array_slice(Photo_AlbumHelper::getAllAvailableAlbums($screenName), 0, 100, true) as $id => $title) { $sources[$title] = array('photoSet' => 'album_' . $id); }
            }
            $this->players[] = array('title' => xg_text('PHOTO_SLIDESHOW_PROPER'), 'textHtml' => xg_html('DISPLAY_SELECTION_OF_PHOTOS'), 'sources' => $sources, 'sizes' => $sizes,
                    'url' => W_Cache::getWidget('photo')->buildUrl('photo', 'embeddable'), 'linkUrl' => W_Cache::getWidget('photo')->buildUrl('photo', 'index'), 'linkHtml' => xg_html('FIND_MORE_PHOTOS_LIKE_THIS', $name));
        }
        if ($modules['music']) {
            W_Cache::getWidget('music')->includeFileOnce('/lib/helpers/Music_PlaylistHelper.php');
            $sources = array(xg_text('NETWORK_PLAYLIST') => array(), xg_text('MOST_RECENT') => array('list' => 'most_recent'), xg_text('FEATURED_TRACKS') => array('list' => 'featured'), xg_text('HIGHEST_RATED') => array('list' => 'highest_rated'));
            $playlistId = $isMember ? Music_PlaylistHelper::get(User::load($this->_user), 'defaultPlaylist') : null;
            if ($playlistId) { $sources = array(xg_text('MY_PLAYLIST') => array('list' => $playlistId)) + $sources; }
            $this->players[] = array('title' => xg_text('MUSIC_PLAYER'), 'textHtml' => xg_html('PLAY_MUSIC_ON_WEBSITE'), 'sources' => $sources, 'sizes' => array_slice($sizes, 1),
                    'url' => W_Cache::getWidget('music')->buildUrl('playlist', 'embeddable'), 'linkUrl' => '/', 'linkHtml' => xg_html('FIND_MORE_MUSIC_LIKE_THIS', $name));
        }
        if ($modules['video']) {
            $sources = array(xg_text('MOST_RECENT') => array('list' => 'most_recent'), xg_text('HIGHEST_RATED') => array('list' => 'highest_rated'), xg_text('FEATURED') => array('list' => 'promoted'));
            if ($isMember) { $sources += array(xg_text('MY_MOST_RECENT') => array('list' => 'most_recent', 'contributorName' => $screenName)); }
            $this->players[] = array('title' => xg_text('VIDEO_PLAYER'), 'textHtml' => xg_html('ADD_A_VIDEO_MORE_OPTIONS', xnhtmlentities(W_Cache::getWidget('video')->buildUrl('video', 'index')), $name), 'sources' => $sources, 'sizes' => $sizes,
                    'url' => W_Cache::getWidget('video')->buildUrl('video', 'embeddable'), 'linkUrl' => W_Cache::getWidget('video')->buildUrl('video', 'index'), 'linkHtml' => xg_html('FIND_MORE_VIDEOS_LIKE_THIS', $name));
        }
    }

    /**
     * Shows the badge of the network inside a frame, on this network or on another website.
     *
     * Expected GET parameters:
     *     large - 1 to show pictures of members, too
     *     x - access code, for networks that are not public
     *     and settings for a preview: see XG_EmbeddableHelper::startPage() and memberBadge()
     */
    public function action_embeddable() {
        $this->options = $_GET;
        $this->isLarge = $_GET['large'] && XG_EmbeddableHelper::isAllowed($_GET);
    }

    /**
     * Displays the form for the colors and logos of the badges and players.
     */
    public function action_edit() {
        XG_SecurityHelper::redirectIfNotAdmin();
        $this->imageUrls = array();
        foreach (self::$images as $name => $setting) { $this->imageUrls[$name] = $this->_widget->privateConfig[$setting]; }
        $this->form = new XNC_Form(array(
                'badgeBranding' => $this->imageUrls['badgeFgImage'] ? 'logo' : 'name',
                'playerBranding' => XG_EmbeddableHelper::getPlayerBrandFormat()));
        $this->colors = array('bgColor' => XG_EmbeddableHelper::getBackgroundColor(), 'badgeFgColor' => XG_EmbeddableHelper::getNetworkNameColor());
        $modules = XG_ModuleHelper::getEnabledModules();
        $this->badgePreviews = array(
                xg_text('MEMBER_BADGE') => W_Cache::getWidget('profiles')->buildUrl('profile', 'embeddable', array('username' => $this->_user->screenName)),
                xg_text('LARGE_NETWORK_BADGE') => $this->_buildUrl('embeddable', 'embeddable', array('large' => 1)),
                xg_text('SMALL_NETWORK_BADGE') => $this->_buildUrl('embeddable', 'embeddable'));
        $this->playerPreviews = array();
        if ($modules['photo']) { $this->playerPreviews[xg_text('PHOTO_SLIDESHOW_PROPER')] = W_Cache::getWidget('photo')->buildUrl('photo', 'embeddable'); }
        if ($modules['video']) { $this->playerPreviews[xg_text('VIDEO_PLAYER')] = W_Cache::getWidget('video')->buildUrl('video', 'embeddable'); }
        $this->playerPreviews[xg_text('MUSIC_PLAYER')] = W_Cache::getWidget('music')->buildUrl('playlist', 'embeddable');
    }

    /**
     * Processes the form for the colors and logos of the badges and players.
     *
     * Expected POST parameters:
     *     bgColor, badgeFgColor - colors, such as #336699
     *     badgeBranding - "name" or "logo"
     *     playerBranding - "none", "name" or "logo"
     *     bgImage, badgeFgImage, playerLogoImage - uploaded pictures (optional)
     *     bgImage_remove, badgeFgImage_remove, playerLogoImage_remove - whether to remove the present picture
     */
    public function action_update() {
        XG_SecurityHelper::redirectIfNotAdmin();
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { return $this->redirectTo('edit', 'embeddable'); }
        $settings = array();
        foreach (array('bgColor' => 'embeds_backgroundColor', 'badgeFgColor' => 'embeds_networkNameColor') as $name => $setting) {
            if (preg_match('/^#?([0-9a-f]{6})$/i', (string) $_POST[$name], $matches)) { $settings[$setting] = mb_strtoupper($matches[1]); }
        }
        foreach (self::$images as $name => $setting) {
            if ($_POST[$name] && ! $_POST["$name:status"]) {
                if (! in_array($_POST["$name:type"], array('image/jpeg', 'image/png', 'image/gif', 'image/webp'))) { continue; }
                $image = XN_Content::create('PlayerCustomizationImage');
                $image->set('data', $_POST[$name], XN_Attribute::UPLOADEDFILE);
                $image->save();
                $settings[$setting] = $image->fileUrl('data');
            } elseif ($_POST[$name . '_remove']) {
                $settings[$setting] = '';
            }
        }
        if ($_POST['badgeBranding'] == 'name') { $settings['embeds_badgeLogoImageUrl'] = ''; }
        if ($_POST['playerBranding'] != 'logo') { $settings['embeds_playerLogoImageUrl'] = ''; }
        $settings['embeds_displayNameInPlayer'] = $_POST['playerBranding'] == 'name' ? 'Y' : '';
        XG_EmbeddableHelper::setEmbedCustomization($settings);
        $this->redirectTo('edit', 'embeddable', array('saved' => 1));
    }

}
