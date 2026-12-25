<?php

class Photo_AlbumController extends W_Controller {
    /** The number of albums on a four column view. */
    const NUM_THUMBS_FOURCOLUMNVIEW = 12; // 3 rows with 4 columns
    /** The number of photo thumbs on a two column view. */
    const NUM_THUMBS_TWOCOLUMNVIEW = 10; // 5 rows with 2 columns
    /** The number of photo thumbs on the make/edit album view. */
    const NUM_THUMBS_ALBUMEDITVIEW = 24;
    /** The largest number of photos in an album. */
    const MAX_PHOTOS = 100;
    /** The cahe lifetime for RSS feeds */
    const TIME_CACHE_RSS = 1200;


    public function action_overridePrivacy($action) {
        return (! XG_App::appIsPrivate() && $action == 'show' && $_GET['rss'] == 'yes');
    }

    protected function _before() {
        $this->_widget->includeFileOnce('/lib/helpers/Photo_FullNameHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Photo_HtmlHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Photo_SlideshowHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Photo_SecurityHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Photo_JsonHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Photo_ContentHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Photo_PhotoHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Photo_AlbumHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Photo_UserHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Photo_LogHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Photo_PrivacyHelper.php');
        Photo_PrivacyHelper::checkMembership();
        XG_HttpHelper::trimGetAndPostValues();
    }

    public function action_gfx() {
        Photo_LogHelper::log('debug: ' . XG_HttpHelper::currentUrl());
        Photo_LogHelper::log('referrer: ' . $_SERVER['HTTP_REFERER']);
    }

    /**
     * Returns the sort order description for the sort order
     * specified in the $_GET array.
     *
     * @param _GET['sort'] The current sort order
     * @return The sort descriptor
     */
    private function getSortDescriptor() {
        $sorts = Photo_AlbumHelper::getKnownSortingOrders();
        $result = $sorts[$_GET['sort']];
        if (! $result) { $result = $sorts[Photo_AlbumHelper::SORT_ORDER_MOSTRECENT]; }
        return $result;
    }

    /**
     * Adds a photo to one of the person's albums, or to a new one.
     * Expected GET variables: photoId
     * Expected POST variables: albumId, or newAlbumName
     */
    public function action_addPhoto() {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { throw new Exception('Not a POST'); }
        XG_SecurityHelper::redirectIfNotMember();
        XG_JoinPromptHelper::joinGroupOnSave();
        $photo = Photo_PhotoHelper::load($_GET['photoId']);
        if (! $photo) { throw new Exception('No such photo'); }
        if (Photo_SecurityHelper::failed(Photo_SecurityHelper::checkVisibleToCurrentUser($this->_user, $photo))) { throw new Exception('Not allowed to see this photo'); }
        if ($_POST['albumId']) {
            $_GET['id'] = $_POST['albumId'];
            $album = $this->requestedAlbum();
        } else {
            $title = trim((string) $_POST['newAlbumName']);
            if ($title === '') { $this->errorMessage = xg_text('PLEASE_ENTER_A_TITLE'); return; }
            $album = Photo_AlbumHelper::create();
            $album->setTitle($title);
        }
        $isNew = ! $album->id;
        Photo_AlbumHelper::addPhoto($this->_user, $album, $photo);
        if ($isNew) { Photo_AlbumHelper::logAlbumCreation($album); }
        $this->message = xg_text('PHOTO_IS_NOW_IN_ALBUM_X', $album->title);
    }
    /**
     * Shows the albums of a particular owner.
     */
    public function action_listForOwner() {
        if (isset($_GET['screenName']) && User::isMember($_GET['screenName'])) {
            // make sure the requested screenName is a member of the app otherwise we'll create xn_anonymous User objects (BAZ-8401) [ywh 2008-07-22]
            $this->user = Photo_UserHelper::load($_GET['screenName']);
        } else {
            XG_SecurityHelper::redirectIfNotMember();
            $this->user = Photo_UserHelper::load($this->_user);
        }
        if (! $this->user) {
            // TODO: Throw exception instead - simpler, consistent with other mozzles [Jon Aquino 2008-02-19]
            $this->error = array('title' => xg_text('SLOW_DOWN_THERE_CHIEF'), 'subtitle' => '', 'description' => xg_text('I_DO_NOT_KNOW_USER'));
            return $this->render('error', 'index');
        }
        $this->myOwnAlbums = $this->user->title == $this->_user->screenName;
        $this->pageTitle = $this->myOwnAlbums ?
                                xg_text('MY_ALBUMS') :
                                xg_text('USER_ALBUMS', Photo_FullNameHelper::fullName($this->user->title));
        self::handleSortingAndPagination(array('owner' => $this->user->title, 'includeHidden' => $this->myOwnAlbums), self::getSortDescriptor());
    }

    /**
     * Shows all albums.
     */
    public function action_list() {
        self::handleSortingAndPagination(null, self::getSortDescriptor());
        $sort = self::getSortDescriptor();
       	$this->title = xg_text('ALL_ALBUMS');
        $this->pageTitle = xg_text('ALBUMS_NO_COLON');
        if ($this->begin == 0) {
            $visibleFeaturedAlbumCount = 5;
            $albumData = Photo_AlbumHelper::getSortedAlbums(array('promoted' => true), null, 0, $visibleFeaturedAlbumCount);
            $this->featuredAlbums = $albumData['albums'];
            $this->featuredCoverPhotos = Photo_AlbumHelper::getCoverPhotos($this->featuredAlbums);
            $this->showViewAllFeaturedUrl = $albumData['numAlbums'] > $visibleFeaturedAlbumCount;
        }
    }

    /**
     * Displays all albums for the given search terms.
     */
    public function action_search() {
        XG_App::includeFileOnce('/lib/XG_PaginationHelper.php');
        XG_App::includeFileOnce('/lib/XG_QueryHelper.php');
        if (XG_QueryHelper::getSearchMethod() == 'search') {
            try {
                $this->pageSize = 20;
                $begin = XG_PaginationHelper::computeStart($_GET['page'], $this->pageSize);
                $query = XN_Query::create('Search');
                $query->filter('type', 'like', 'Album');
                $query->begin($begin);
                $query->end($begin + $this->pageSize);
                $query->alwaysReturnTotalCount(true);
                XG_QueryHelper::addSearchFilter($query, $_GET['q'], true);
                XG_QueryHelper::addExcludeFromPublicSearchFilter($query, true);
                $this->albums = XG_QueryHelper::contentFromSearchResults($query->execute(), false);
                $this->numAlbums = $query->getTotalCount();
                Photo_FullNameHelper::initialize($this->albums);
                foreach($this->albums as $album) {
                    $this->coverPhotos[] = $album->coverPhotoId;
                }
            } catch (Exception $e) {
                // DS said that the search core may throw an exception
                // while searchability is being added to an app without search. [Jon Aquino 2008-02-13]
                self::handleSortingAndPagination(array('searchTerms' => $_GET['q']), self::getSortDescriptor());
            }
        } else {
            self::handleSortingAndPagination(array('searchTerms' => $_GET['q']), self::getSortDescriptor());
        }
    }

    /**
     * Shows a list of albums that have been promoted.
     */
    public function action_listFeatured() {
        self::handleSortingAndPagination(array('promoted' => true), null);
    }

    /**
     * AJAX POST action that increments the view count of a specific photo.
     */
    public function action_registershown() {
        try {
            if ($_SERVER['REQUEST_METHOD'] != 'POST') { throw new Exception('Not a POST (1065400139)'); }
            $album = Photo_ContentHelper::findByID('Album', $_REQUEST['id'], true, false);
            if ($album && (!$this->_user->isLoggedIn() || ($this->_user->screenName != $album->contributorName))) {
                $album->my->viewCount = $album->my->viewCount + 1;
                // BAZ-1507: Don't invalidate cache here, or the cache gets blown away on each detail view
                XG_App::setInvalidateFromHooks(false);
                $album->save();
                XG_App::setInvalidateFromHooks(true);
            }
            Photo_JsonHelper::outputAndExit(array());
        } catch (Exception $e) {
            Photo_JsonHelper::handleExceptionInAjaxCall($e);
        }
    }

    private function handleSortingAndPagination($filters, $sort) {
        $this->pageSize = 20;
        // TODO: Use XG_PaginationHelper::computeStart(). [Jon Aquino 2008-02-16]
        $this->begin = 0;
        if (intval($_GET['page']) > 0) {
            $this->begin = ($_GET['page'] - 1) * $this->pageSize;
        }
        $albumData = Photo_AlbumHelper::getSortedAlbums($filters, $sort, $this->begin, $this->begin + $this->pageSize);
        $this->albums = $albumData['albums'];
        $this->numAlbums = $albumData['numAlbums'];
        $this->coverPhotos = Photo_AlbumHelper::getCoverPhotos($this->albums);
        $this->sortOptions = Photo_HtmlHelper::toSortOptions(Photo_AlbumHelper::getKnownSortingOrders(), $sort['alias']);
        $this->isSortRandom = $sort['alias'] == Photo_AlbumHelper::SORT_ORDER_RANDOM;
        Photo_FullNameHelper::initialize($this->albums);
    }

    /**
     * Shows a specific album.
     */
    public function action_show() {
        XG_App::includeFileOnce('/lib/XG_PaginationHelper.php');
        XG_App::includeFileOnce('/lib/XG_CommentHelper.php');
        if (isset($_GET['id'])) {
            // Don't use a cached query here so that the view count will be up to date
            $this->album = Photo_AlbumHelper::load($_GET['id'], false);
        }
        if (!$this->album) {
            // TODO: Throw exception instead - simpler, consistent with other mozzles [Jon Aquino 2008-02-19]
            $this->error = array('title' => xg_text('SLOW_DOWN_THERE_CHIEF'), 'subtitle' => '', 'description' => xg_text('I_DO_NOT_HAVE_ALBUM'));
            return $this->render('error', 'index');
        }
        XG_CommentHelper::stopFollowingIfRequested($this->album);
        $this->isOwner = XG_SecurityHelper::userIsContributor($this->_user, $this->album);
        if ($this->isOwner) { $this->updateAlbum($this->album); }
        if($_GET['rss']=='yes'){
            header("Content-Type: text/xml");
            $this->setCaching(array('photos-album-show-' . md5(XG_HttpHelper::currentUrl())), 1800);
            if ($_GET['test_caching']) { var_dump('Not cached'); }
        }
        $this->pageSize = 24;
        $begin = 0;
        if (preg_match('@^[.0-9]+$@u', $_GET['page']) && ($_GET['page'] > 0)) {
            $begin = ($_GET['page'] - 1) * $this->pageSize;
        }
        $this->coverPhoto = Photo_AlbumHelper::getCoverPhotos(array($this->album));
        $photoIds = Photo_ContentHelper::ids($this->album, 'photos');
        // The order is that of the album, which the database does not know
        $photosData = Photo_PhotoHelper::getSpecificPhotos($this->isOwner ? null : $this->_user, $photoIds, null, 0, self::MAX_PHOTOS);
        Photo_ContentHelper::sortByAttribute($photosData['photos'], $photoIds);
        $this->photos = array_slice(array_values($photosData['photos']), (int) $begin, $this->pageSize);
        // For the non-owner, $album->my->photoCount might be wrong due to removed/no longer visible
        // photos; hence we store the real number of photos for use in the template
        $this->numPhotos = $photosData['numPhotos'];
        Photo_FullNameHelper::initialize(array_merge(array($this->album), (array) $this->photos));
        if ($this->isOwner && $this->album->my->photoCount != $this->numPhotos) {
            $this->album->my->photoCount = $this->numPhotos;
            $this->album->save();
        }
        if($_GET['rss']=='yes'){
            $appname = XN_Application::load()->name;
            // TODO: Use xg_xmlentities instead of htmlspecialchars [Jon Aquino 2008-02-20]
            $this->title = htmlspecialchars($this->album->title, ENT_COMPAT, 'UTF-8');
            $this->description = xg_xmlentities(xg_text('ALBUM_BY_X_ON_X', $this->album->contributorName, $appname));
            $this->link = $this->_buildUrl('album','show', '?id=' . $this->album->id);
            if ($this->album->my->coverPhotoId && $this->coverPhoto[0]) {
                Photo_HtmlHelper::fitImageIntoThumb($this->coverPhoto[0], 50, 50, $imgUrl, $imgWidth, $imgHeight);
                $this->feedImageUrl = $imgUrl;
                $this->feedImageHeight = 50;
            }
            $this->useTags = 1;
            $this->render('rss','photo');
        }
    }

    /**
     * Displays a form for making an album.
     */
    public function action_new() {
        XG_SecurityHelper::redirectIfNotMember();
        $this->prepareForm(null, array('title' => '', 'description' => '', 'photos' => array(), 'cover' => ''));
    }

    /**
     * Displays a form for changing an album.
     * Expected GET variables: id
     */
    public function action_edit() {
        XG_SecurityHelper::redirectIfNotMember();
        $album = $this->requestedAlbum();
        $this->updateAlbum($album);
        $this->prepareForm($album, array('title' => $album->title, 'description' => $album->description,
                'photos' => Photo_ContentHelper::ids($album, 'photos'), 'cover' => $album->my->coverPhotoId));
    }

    /**
     * Deletes an album. The photos in it are kept.
     * Expected GET variables: id; target - page to go to afterwards
     */
    public function action_delete() {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { throw new Exception('Not a POST'); }
        XG_SecurityHelper::redirectIfNotMember();
        XG_JoinPromptHelper::joinGroupOnDelete();
        $album = Photo_AlbumHelper::load($_GET['id']);
        if (Photo_SecurityHelper::failed(Photo_SecurityHelper::checkCurrentUserCanDeleteAlbum($this->_user, $album))) { throw new Exception('Not allowed'); }
        Photo_AlbumHelper::delete($album);
        Photo_AlbumHelper::updateAlbumCount(User::load(XN_Profile::current()));
        header('Location: ' . $_GET['target']);
    }

    /**
     * Saves a new or changed album. The other buttons of the form show it again with other photos to choose from,
     * or with the photos in another order; nothing is saved then.
     *
     * Expected GET variables: id - the album; none for a new one
     * Expected POST variables:
     *     title, description
     *     photos - IDs of the photos, in their order in the album
     *     cover - ID of the photo for the cover
     *     source - where the photos to choose from are taken from, e.g., "my:2" for the second page of the person's own photos
     *     from - the same, if other photos are to be shown
     *     move - e.g., "c12:-1" to put the photo c12 one place nearer to the beginning
     */
    public function action_saveAlbum() {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { return $this->redirectTo($_GET['id'] ? 'edit' : 'new', 'album', $_GET['id'] ? array('id' => $_GET['id']) : array()); }
        XG_SecurityHelper::redirectIfNotMember();
        XG_JoinPromptHelper::joinGroupOnSave();
        $album = $_GET['id'] ? $this->requestedAlbum() : null;
        $values = array(
                'title' => trim((string) $_POST['title']),
                'description' => (string) $_POST['description'],
                'photos' => array_values(array_unique(array_filter(is_array($_POST['photos'] ?? null) ? $_POST['photos'] : array(), 'is_string'))),
                'cover' => (string) $_POST['cover']);
        if (is_string($_POST['move'] ?? null) && preg_match('/^(\w+):(-?1)$/', $_POST['move'], $match)) {
            $place = array_search($match[1], $values['photos'], true);
            $other = $place + (int) $match[2];
            if ($place !== false && isset($values['photos'][$other])) {
                list($values['photos'][$place], $values['photos'][$other]) = array($values['photos'][$other], $values['photos'][$place]);
            }
            return $this->showFormAgain($album, $values);
        }
        if (is_string($_POST['from'] ?? null)) { return $this->showFormAgain($album, $values, array(), $_POST['from']); }
        if ($values['title'] === '') { return $this->showFormAgain($album, $values, array(xg_html('PLEASE_ENTER_A_TITLE'))); }

        $isNew = ! $album;
        if ($isNew) { $album = Photo_AlbumHelper::create(); }
        $album->setTitle($values['title']);
        $album->setDescription($values['description']);
        $photos = $this->photos($values['photos']);
        $album->my->coverPhotoId = null;
        foreach ($photos as $photo) {
            if ($photo->id === $values['cover']) { $album->my->coverPhotoId = $photo->id; }
        }
        Photo_AlbumHelper::setPhotos($album, $photos);
        if ($isNew) { Photo_AlbumHelper::logAlbumCreation($album); }
        $this->redirectTo('show', 'album', array('id' => $album->id));
    }

    /**
     * Returns the album whose ID is in the address, if the person may change it.
     */
    private function requestedAlbum() {
        $album = Photo_AlbumHelper::load($_GET['id']);
        if (! $album || $album->type !== 'Album') { throw new Exception('No such album'); }
        if (Photo_SecurityHelper::failed(Photo_SecurityHelper::checkCurrentUserCanEditAlbum($this->_user, $album))) { throw new Exception('Not allowed to edit this album'); }
        return $album;
    }

    /**
     * Loads photos that the person may see.
     *
     * @param $ids array  IDs, in the wanted order; those of photos that do not exist are left out
     */
    private function photos($ids) {
        if (! $ids) { return array(); }
        $data = Photo_PhotoHelper::getSpecificPhotos($this->_user, array_slice($ids, 0, self::MAX_PHOTOS), null, 0, self::MAX_PHOTOS, true);
        $photos = $data['photos'];
        Photo_ContentHelper::sortByAttribute($photos, $ids);
        return array_values($photos);
    }

    /**
     * Prepares the form for making or changing an album.
     *
     * @param $album XN_Content|W_Content  the album, or null for a new one
     * @param $values array  title, description, photos (IDs), cover (ID)
     * @param $errors array  HTML error messages
     * @param $source string  where the photos to choose from are taken from: "my" or "all", a colon, and the page
     */
    private function prepareForm($album, $values, $errors = array(), $source = null) {
        $this->album = $album;
        $this->values = $values;
        $this->errors = $errors;
        $this->albumPhotos = $this->photos($values['photos']);
        $parts = explode(':', (string) ($source ?? $_POST['source'] ?? ''));
        $this->source = $parts[0] === 'all' ? 'all' : 'my';
        $this->page = max(1, (int) ($parts[1] ?? 1));
        $filters = $this->source === 'my' ? array('contributor' => $this->_user->screenName) : array();
        $begin = ($this->page - 1) * self::NUM_THUMBS_ALBUMEDITVIEW;
        $data = Photo_PhotoHelper::getSortedPhotos($this->_user, $filters, Photo_PhotoHelper::getMostRecentSortingOrder(), $begin, $begin + self::NUM_THUMBS_ALBUMEDITVIEW);
        $this->pages = max(1, (int) ceil($data['numPhotos'] / self::NUM_THUMBS_ALBUMEDITVIEW));
        $chosen = array_map(function ($photo) { return $photo->id; }, $this->albumPhotos);
        $this->choice = array_filter($data['photos'], function ($photo) use ($chosen) { return ! in_array($photo->id, $chosen, true); });
    }

    private function showFormAgain($album, $values, $errors = array(), $source = null) {
        $this->prepareForm($album, $values, $errors, $source);
        $this->render($album ? 'edit' : 'new', 'album');
    }

    // AJAX POST action from editable text areas

    // AJAX POST action from editable text areas
    // udpated to allow empty descriptions; set json array as return var [Phil McCluskey 2006-09-24]

    /**
     * Updates the given album and stores the number of removed photos in $this->removedPhotoCount
     * if photos have been removed.
     *
     * @param $album Album The album
     */
    private function updateAlbum($album) {
        // we update the album before showing it in order to get rid of references to photos
        // that have been deleted or that are no longer visible to the owner of the album
        $old = $album->export();
        Photo_AlbumHelper::updateAlbum($this->_user, $album);
        if (array_diff_assoc((array) $old, (array) $album->export())) {
        	$album->save();
		}
        // TODO: Maybe eliminate removedPhotoCount [Jon Aquino 2008-02-20]
        if ($album->my->photoCount < $old['photoCount']) {
            $this->removedPhotoCount = $old['photoCount'] - $album->my->photoCount;
        }
    }
}
