<?php

/**
 * Dispatches requests pertaining to videos.
 */
class Video_VideoController extends W_Controller {
    /** The number of video thumbs on a two column view. */
    const NUM_THUMBS_ONECOLUMNVIEW = 10; //10; // 5 rows with 2 columns
    /** The number of video thumbs on a two column view. */
    const NUM_THUMBS_TWOCOLUMNVIEW = 20; // 10 rows with 2 columns
    /** The number of comments on the detail view. */
    const NUM_COMMENTS_DETAILVIEW  = 10;
    const NUM_THUMBS_RSS = 5;
    const APPROVAL_PAGE_SIZE = 6;

    /** What was wrong when createVideo() returned null, as plain text. */
    private $problem;

    public function action_overridePrivacy($action) {
        return
            // This page checks the access code itself
            $action == 'embeddable' ||
            (! XG_App::appIsPrivate() && $action == 'rss') ||
            (! XG_App::appIsPrivate() && $action == 'listFavorites' && $_GET['rss'] == 'yes') ||
            (! XG_App::appIsPrivate() && $action == 'listForContributor' && $_GET['rss'] == 'yes') ||
            (! XG_App::appIsPrivate() && $action == 'listTagged' && $_GET['rss'] == 'yes');
    }

    protected function _before() {
        XG_App::includeFileOnce('/lib/XG_HttpHelper.php');
        XG_App::includeFileOnce('/lib/XG_PromotionHelper.php');
        XG_App::includeFileOnce('/lib/XG_FullNameHelper.php');
        XG_App::includeFileOnce('/lib/XG_SecurityHelper.php');
        W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_AppearanceHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Video_FullNameHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Video_LogHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Video_HtmlHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Video_HttpHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Video_SecurityHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Video_JsonHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Video_ContentHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Video_VideoHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Video_UserHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Video_CommentHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Video_ColorHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Video_AppearanceHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Video_MessagingHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Video_GeocodingHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Video_TrackingHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Video_PrivacyHelper.php');
        XG_App::includeFileOnce('/lib/XG_MapHelper.php');
        XG_App::includeFileOnce('/lib/XG_TagHelper.php');
        Video_PrivacyHelper::checkMembership();
        Video_TrackingHelper::insertHeader();
        Video_HttpHelper::trimGetAndPostValues();
        Video_AppearanceHelper::updateFilesIfNecessary();
        Video_UserHelper::autoCreateAppOwnerUserObject();

        $this->pageSize = self::NUM_THUMBS_TWOCOLUMNVIEW;
        $this->sorts    = Video_VideoHelper::getKnownSortingOrders();
        $this->sort     = self::getSortDescriptor();
    }

    /**
     * Returns the sort order description (one of the $this->sorts items) for the sort order
     * specified in the $_GET array.
     *
     * @param _GET['sort'] The current sort order
     * @return The sort descriptor, one of the $this->sorts items
     */
    private function getSortDescriptor() {
        $result = $this->sorts[$_GET['sort']];
        if (!$result) {
            $result = $this->sorts[Video_VideoHelper::SORT_ORDER_MOSTRECENT];
        }
        return $result;
    }

    /**
     * Returns the first video of a list, for the player on other websites.
     *
     * @param $list string  most_recent, highest_rated, or promoted
     * @param $screenName string  (optional) whose videos to choose from
     * @return XN_Content|W_Content  the Video, or null if there is none
     */
    private function firstVideo($list, $screenName = null) {
        if ($list == 'promoted' && ! XG_PromotionHelper::areQueriesEnabled()) { return null; }
        $query = Video_VideoHelper::query(null, 1, 1, $this->sorts[$list == 'highest_rated' ? Video_VideoHelper::SORT_ORDER_HIGHESTRATED : Video_VideoHelper::SORT_ORDER_MOSTRECENT], false);
        $query->filter('my->approved', '=', 'Y');
        $query->filter('my->visibility', '=', 'all');
        if ($list == 'promoted') { XG_PromotionHelper::addPromotedFilterToQuery($query); }
        if (mb_strlen((string) $screenName)) { $query->filter('contributorName', 'eic', $screenName); }
        $videos = $query->execute();
        return $videos ? reset($videos) : null;
    }

    public function action_index() {
        $this->forwardTo('list');
    }

    public function action_list() {
        if ($_GET['q']) { return $this->forwardTo('search'); }
        if (! $this->_user->isLoggedIn()) {
            $this->setCaching(array(md5(XG_HttpHelper::currentUrl())), 300);
        }
        self::handleSortingAndPagination(array('searchTerms' => $_GET['q']), self::NUM_THUMBS_TWOCOLUMNVIEW);
        Video_FullNameHelper::initialize($this->videos);
        if ($this->page == 1) {
            $this->featuredVideos = Video_VideoHelper::getPromotedVideos(6);
            if (xg_count($this->featuredVideos) == 6) {
                $this->showViewAllFeaturedUrl = true;
                array_pop($this->featuredVideos);
                $this->preLoadVideoPreviewFrames($this->featuredVideos);
            }
        }
        $this->pageTitle = xg_text('VIDEOS');
        $this->title = xg_text('ALL_VIDEOS');
        if ($_GET['q']) { $this->title = xg_text('SEARCH_RESULTS'); }
    }

    /**
     * Displays all videos for the given search terms.
     */
    public function action_search() {
        XG_App::includeFileOnce('/lib/XG_PaginationHelper.php');
        XG_App::includeFileOnce('/lib/XG_QueryHelper.php');
        if (XG_QueryHelper::getSearchMethod() == 'search') {
            try {
                $this->pageSize = self::NUM_THUMBS_TWOCOLUMNVIEW;
                $begin = XG_PaginationHelper::computeStart($_GET['page'], $this->pageSize);
                $query = XN_Query::create('Search');
                $query->filter('type', 'like', 'Video');
                $query->begin($begin);
                $query->end($begin + $this->pageSize);
                $query->alwaysReturnTotalCount(true);
                XG_QueryHelper::addSearchFilter($query, $_GET['q'], true);
                XG_QueryHelper::addExcludeFromPublicSearchFilter($query, true);
                $this->videos = XG_QueryHelper::contentFromSearchResults($query->execute(), false);
                $this->numVideos = $query->getTotalCount();
            } catch (Exception $e) {
                // According to David Sklar, the search core may throw an exception
                // while searchability is being added to an app without search. [Jon Aquino 2008-02-13]
                self::handleSortingAndPagination(array('searchTerms' => $_GET['q']), 20);
            }
        } else {
            self::handleSortingAndPagination(array('searchTerms' => $_GET['q']), 20);
        }
        Video_FullNameHelper::initialize($this->videos);
    }

    public function action_listFeatured() {
        if (! $this->_user->isLoggedIn()) {
            $this->setCaching(array(md5(XG_HttpHelper::currentUrl())), 300);
        }
        $this->sort = Video_VideoHelper::getPromotedSortingOrder();
        self::handleSortingAndPagination();
        $this->pageTitle = xg_text('VIDEOS');
        $this->title = xg_text('FEATURED_VIDEOS');
    }

    /**
     * Displays all videos for a given location.
     */
    public function action_listForLocation() {
        $this->location = $_GET['location'];
        $this->pageSize = self::NUM_THUMBS_TWOCOLUMNVIEW;
        self::handleSortingAndPagination(array('location' => $this->location), $this->pageSize);
        Video_FullNameHelper::initialize($this->videos);
        if ($_GET['rss']) {
            header("Content-Type: text/xml");
            $this->setCaching(array('video-video-rss-' . md5(XG_HttpHelper::currentUrl())), 1800);
            if ($_GET['test_caching']) { var_dump('Not cached'); }
            $this->title = xg_text('VIDEOS_FOR_LOCATION', $this->location);
            $this->link = xg_origin();
            $this->render('rss');
            return;
        }
    }

    public function action_listForApproval() {
        $this->pageSize = self::APPROVAL_PAGE_SIZE;
        if ($this->error = Video_SecurityHelper::checkCurrentUserIsAdmin($this->_user)) {
            $this->render('error', 'index');
            return;
        }
        $this->bodyId = 'videos-to-approve';
        if (Video_SecurityHelper::isApprovalRequired()) {
            $this->query = Video_VideoHelper::query($this->_user, $_GET['page'], $this->pageSize, $this->sorts[Video_VideoHelper::SORT_ORDER_MOSTRECENT], false);
            $this->query->filter('my->approved', '=', 'N');
            $this->videos = $this->query->execute();
            if (xg_count($this->videos) == 0 && $this->query->getTotalCount() > 0) {
                $this->redirectTo('listForApproval');
                return;
            }
        } else {
            $this->videos = array();
        }
        Video_FullNameHelper::initialize($this->videos);
    }



    public function action_rss() {
        $this->setCaching(array('video-video-rss-' . md5(XG_HttpHelper::currentUrl())), 1800);
        if ($_GET['test_caching']) { var_dump('Not cached'); }
        $query = Video_VideoHelper::query($this->_user, 1, self::NUM_THUMBS_RSS, $this->sorts[Video_VideoHelper::SORT_ORDER_MOSTRECENT]);
        $this->videos = $query->execute();
        $this->title = xg_text('LATEST_VIDEOS');
        foreach ($this->videos as $video) {
            $thumbnail = '';
            if ($video->my->previewFrame) {
                ob_start(); ?>
                <a href="<?php echo $this->_buildUrl('video', 'show') . '?id=' . $video->id ?>">
                    <img src="<?php echo xnhtmlentities(Video_HtmlHelper::addParamToUrl(xg_absolute_url(Video_VideoHelper::previewFrameUrl($video)), 'width', 320, false)) ?>" width="320" alt="<?= xg_html('THUMBNAIL') ?>" />
                </a>
                <?php
                $thumbnail = trim(ob_get_contents()) . '<br />';
                ob_end_clean();
            }
            $video->description = $thumbnail . xg_nl2br($video->description);
        }
        header('Content-Type: application/atom+xml');
    }


    public function action_listTagged() {
        $this->tag = $_GET['tag'];
        if (!$this->tag) {
            $this->error = xg_text('NO_TAG_WAS_SPECIFIED');
            $this->render('error', 'index');
            return;
        }
        if ($_GET['rss']) {
            header("Content-Type: text/xml");
        }
        if ($_GET['rss']) { $this->sort = Video_VideoHelper::getMostRecentSortingOrder(); }
        self::handleSortingAndPagination(array('tag' => $this->tag), $_GET['rss'] ? self::NUM_THUMBS_RSS : self::NUM_THUMBS_TWOCOLUMNVIEW);
        $this->rssTitle = xg_text('ALL_VIDEOS_TAGGED_X_X', $_GET['tag'], XN_Application::load()->name);
        if ($_GET['rss']) {
            $this->title = $this->rssTitle;
            $this->link = $this->_buildUrl('video', 'listTagged', array('tag' => $_GET['tag']));
            $this->render('rss');
            return;
        }
        $this->pageUrl = $this->_buildUrl('video', 'listTagged', array('tag' => $_GET['tag']));
        Video_FullNameHelper::initialize($this->videos);
    }

    /**
     * Expected GET parameters:
     *     uploaded - whether to notify the user that her videos were successfully uploaded
     */
    public function action_listForContributor() {
        if (isset($_GET['screenName']) && User::isMember($_GET['screenName'])) {
            $this->user = Video_UserHelper::load($_GET['screenName']);
        } else {
            XG_SecurityHelper::redirectIfNotMember();
            $this->user = Video_UserHelper::load($this->_user);
        }
        if (! $this->user) { throw new Exception(); }
        if (! $_GET['screenName']) {
            // Redirect; otherwise Bloglines bookmarklet will hit sign-in page when looking for RSS autodiscovery elements  [Jon Aquino 2006-09-29]
            $this->redirectTo('listForContributor', 'video', array('screenName' => $this->user->title));
            return;
        }
        if ($_GET['rss']) {
            header("Content-Type: text/xml");
            $this->setCaching(array('video-video-listForContributor-' . md5(XG_HttpHelper::currentUrl())), 1800);
            if ($_GET['test_caching']) { var_dump('Not cached'); }
        }
        $this->myOwnVideos = ($this->user->title == $this->_user->screenName);
        $this->title = $this->myOwnVideos ? xg_text('MY_VIDEOS') :
                            xg_text('XS_VIDEOS', Video_FullNameHelper::fullName($this->user->title));
        $this->pageTitle = $this->myOwnVideos ? xg_text('MY_VIDEOS') :
                            xg_text('XS_VIDEOS', Video_FullNameHelper::fullName($this->user->title));
        $this->pageUrl = $this->_buildUrl('video', 'listForContributor');
        $this->pageUrl = XG_HttpHelper::addParameter($this->pageUrl,'screenName',xnhtmlentities($this->user->title));

        if ($this->myOwnVideos || $_GET['rss']) {
            $this->sort = $_GET['sort'] ? $this->sort : $this->sorts[Video_VideoHelper::SORT_ORDER_MOSTRECENT];
        }//force merge conflict

        self::handleSortingAndPagination(array('contributor'              => $this->user->title,
                                               'includeUnconvertedVideos' => $this->myOwnVideos),
                                         $_GET['rss'] ? self::NUM_THUMBS_RSS : self::NUM_THUMBS_TWOCOLUMNVIEW);

        if ($_GET['rss']) {
            Video_FullNameHelper::initialize(array_merge((array) $this->videos, array($this->user)));
            $this->title = xg_text('XS_VIDEOS_X',  Video_FullNameHelper::fullName($this->user->title), XN_Application::load()->name);
            $this->link = $this->_buildUrl('video', 'listForContributor', array('screenName' => $this->user->title));
            $this->render('rss');
            return;
        }

        $this->friends = Video_UserHelper::getFriends($this->user->title, 7, $numFriends);
        Video_FullNameHelper::initialize(array_merge((array) $this->videos, array($this->user), (array) $this->friends));
        if ($_GET['uploaded']) {
            if (XG_SecurityHelper::userIsAdmin(XN_Profile::current()) || !Video_SecurityHelper::isApprovalRequired()) {
                $this->uploadMessage = xg_text('VIDEOS_SUCCESSFULLY_UPLOADED');
            } else {
                $this->uploadMessage = xg_text('VIDEOS_UPLOADED_AWAITING', XN_Application::load()->name);
            }
        }
    }

    public function action_listFriends() {
        XG_SecurityHelper::redirectIfNotMember();
        $this->pageUrl = $this->_buildUrl('video', 'listFriends');
        self::handleSortingAndPagination(array('friends' => true));
        $this->friends = Video_UserHelper::getFriends($this->_user->screenName, 7, $numFriends);
        $this->numFriends = $numFriends;
        Video_FullNameHelper::initialize(array_merge((array) $this->friends, (array) $this->videos));
    }

    /**
     * Handles pagination and sorting for the list actions.
     *
     * @param filters    The filters for selecting the videos
     *                   (see Video_VideoHelper::getSortedVideos)
     * @param numPerPage The number of thumbs per page
     */
    private function handleSortingAndPagination($filters = null, $numPerPage = self::NUM_THUMBS_TWOCOLUMNVIEW, $beginOffset = 0) {
        $begin = 0;
        if (intval($_GET['page']) > 0) {
            $begin = ($_GET['page'] - 1) * $numPerPage;
        }
        $begin = max(0, $begin + $beginOffset);
        if ($this->sort['alias'] == Video_VideoHelper::SORT_ORDER_PROMOTED) {
            $videosData = Video_VideoHelper::getPromotedVideos($numPerPage,true,$begin);
        } else {
            $videosData = Video_VideoHelper::getSortedVideos($this->_user,$filters,$this->sort,$begin,$begin + $numPerPage);
        }
        $this->videos   = $videosData['videos'];
        $this->page = 1 + (int)($begin / $numPerPage);
        $this->pageSize = $numPerPage;
        $this->isSortRandom = $this->sort['alias'] == Video_VideoHelper::SORT_ORDER_RANDOM;
        $this->numPages = $videosData['numVideos'] == 0 ? 1 : 1 + (int)(($videosData['numVideos'] - 1) / $numPerPage);
        $this->numVideos = $videosData['numVideos'];
        $this->sortOptions = $this->getSortOptions();
        $this->preLoadVideoPreviewFrames($this->videos);
    }

    /**
     * Loads the VideoPreviewFrames with a single query, to prevent them from being queried
     * one by one later in the request.
     *
     * @param $videos array  the Video objects
     */
    private function preLoadVideoPreviewFrames($videos) {
        $videoPreviewFrameIds = array();
        foreach ($videos as $video) {
            if ($video->my->previewFrame) { $videoPreviewFrameIds[] = $video->my->previewFrame; }
        }
        XG_Cache::content($videoPreviewFrameIds);
    }

    /**
     * Returns metadata for the Sort By combobox.
     *
     * @return array  array of arrays, each with displayText, url, and selected
     */
    private function getSortOptions() {
        $sortOptions = array();
        foreach (Video_VideoHelper::getKnownSortingOrders() as $key => $metadata) {
            $sortOptions[] = array(
                    'displayText' => $metadata['name'],
                    'url' => XG_HttpHelper::addParameters(XG_HttpHelper::currentUrl(), array('sort' => $key, 'page' => null)),
                    'selected' => $key == $this->sort['alias']);
        }
        return $sortOptions;
    }

    /**
     * Determines whether there are videos with locations in the given array.
     *
     * @param videos The videos
     * @return true if there is at least one video with a location
     */
    private function areCompleteAndHaveLocations($videos) {
        return xg_count(Video_VideoHelper::completedVideosWithLocations($videos)) > 0;
    }

    public function action_listFavorites() {
        if ($_GET['screenName'] && User::isMember($_GET['screenName'])) {
            $this->user = Video_UserHelper::load($_GET['screenName']);
        } else {
            XG_SecurityHelper::redirectIfNotMember();
            $this->user = Video_UserHelper::load($this->_user);
        }
        if (! $this->user) { throw new Exception(); }
        if (! $_GET['screenName']) {
            // Redirect; otherwise Bloglines bookmarklet will hit sign-in page when looking for RSS autodiscovery elements  [Jon Aquino 2006-09-29]
            $this->redirectTo('listFavorites', 'video', array('screenName' => $this->user->title));
            return;
        }
        if ($_GET['rss']) {
            header("Content-Type: text/xml");
            $this->setCaching(array('video-video-listFavorites-' . md5(XG_HttpHelper::currentUrl())), 1800);
            if ($_GET['test_caching']) { var_dump('Not cached'); }
        }
        $this->myOwnFavorites = ($this->user->title == $this->_user->screenName);
        $this->pageUrl = $this->_buildUrl('video', 'listFavorites', array('screenName' => $this->user->title));
        $numPerPage = $_GET['rss'] ? self::NUM_THUMBS_RSS : self::NUM_THUMBS_TWOCOLUMNVIEW;
        $begin = 0;
        if (preg_match('@^[.0-9]+$@u', $_GET['page']) && ($_GET['page'] > 0)) {
            $begin = ($_GET['page'] - 1) * $numPerPage;
        }
        if ($_GET['rss']) {
            $this->sort = $_GET['sort'] ? $this->sort : $this->sorts[Video_VideoHelper::SORT_ORDER_MOSTRECENT];
        }
        $favoritesData = Video_VideoHelper::getSpecificVideos($this->_user,
                                                              Video_ContentHelper::ids($this->user, Video_UserHelper::attributeName('favorites')),
                                                              $this->sort['alias'] == Video_VideoHelper::SORT_ORDER_MOSTRECENT ? null : $this->sort,
                                                              $begin,
                                                              $begin + $numPerPage);
        $this->videos = $favoritesData['videos'];
        if ($_GET['rss']) {
            Video_FullNameHelper::initialize(array_merge((array) $this->videos, array($this->user)));
            $this->title = xg_text('XS_FAVORITES_X', Video_FullNameHelper::fullName($this->user->title), XN_Application::load()->name);
            $this->link = $this->_buildUrl('video', 'listFavorites', array('screenName' => $this->user->title));
            $this->idToDateArray = xg_count($this->videos) == 0 ? array() : array_combine((array) Video_ContentHelper::ids($this->user, Video_UserHelper::attributeName('favorites')), (array) Video_ContentHelper::timestamps($this->user, Video_UserHelper::attributeName('favorites')));
            $this->render('rss');
            return;
        }
        $this->page      = 1 + (int)($begin / $numPerPage);
        $this->numPages  = $favoritesData['numVideos'] == 0 ? 1 : 1 + (int)(($favoritesData['numVideos'] - 1) / $numPerPage);
        $this->numVideos = $favoritesData['numVideos'];
        $this->pageTitle = $this->myOwnFavorites ? xg_text('MY_FAVORITE_VIDEOS') :
                    xg_text('XS_FAVORITE_VIDEOS', Video_FullNameHelper::fullName($this->user->title));
        $this->title = $this->myOwnFavorites ? xg_html('MY_FAVORITE_VIDEOS') :
                    xg_html('XS_FAVORITE_VIDEOS', xnhtmlentities(Video_FullNameHelper::fullName($this->user->title)));
        $this->sortOptions = $this->getSortOptions();
        $this->isSortRandom = $this->sort['alias'] == Video_VideoHelper::SORT_ORDER_RANDOM;
    }


    public function action_show() {
        XG_App::includeFileOnce('/lib/XG_CommentHelper.php');
        try {
            $this->video = Video_ContentHelper::findByID('Video', $_GET['id']);
        } catch (Exception $e) {
            $mainWidget = W_Cache::getWidget('main');
            $mainWidget->dispatch('error','404');
            exit;
        }

        if (!$this->_user->isLoggedIn()) {
            //  Users not logged in can see a cached page
            //  Detail page - cache only if we're caching order n items (BAZ-2969)
            if (XG_Cache::cacheOrderN()) {
                $this->setCaching(array(crc32($_SERVER['QUERY_STRING'])), 300);
                // TODO: Better to use md5(XG_HttpHelper::currentUrl())  [Jon Aquino 2007-10-25]
            }
        }
        if ($this->error = Video_SecurityHelper::checkVisibleToCurrentUser($this->_user, $this->video)) {
            $this->render('error', 'index');
            return;
        }
        XG_App::includeFileOnce('/lib/XG_FeedHelper.php');
        if (XG_CommentHelper::feedAvailable($this->video)) {
            $this->commentFeedUrl = $this->_buildUrl('comment', 'feed', array('attachedTo' => $this->video->id, 'xn_auth' => 'no'));
        }
        $this->title = mb_strlen((string) $this->video->title) ? $this->video->title : xg_text('VIDEO_BY_X', Video_FullNameHelper::fullName($this->video->contributorName));
        $this->pageSize = self::NUM_COMMENTS_DETAILVIEW;
        $commentResults = Video_CommentHelper::getCommentsFor($this->video->id, $_GET['page'], $this->pageSize);
        $this->commentQuery = $commentResults['query'];
        $this->comments = $commentResults['comments'];
        $this->numComments = $commentResults['numComments'];

        $related = Video_VideoHelper::getRelatedVideos($this->_user, $this->video, 5);
        $this->relatedVideos = $related['videos'];
        $this->relatedTitle = $related['title'];

        // TODO: Move this call before the setCaching() call; otherwise it won't be called
        // when the page is cached. But this would greatly increase the number of saves,
        // which will cause heavy database load on very active networks like thisis50. [Jon Aquino 2008-04-09]
        $this->video->incrementViewCount();
        // BAZ-1507: Don't invalidate cache here, or the cache gets blown away on each detail view
        XG_App::setInvalidateFromHooks(false);
        $this->video->save();
        XG_App::setInvalidateFromHooks(true);

        Video_FullNameHelper::initialize(array_merge((array) $this->comments, (array) $this->relatedVideos, array($this->video)));
        $this->tags = XG_TagHelper::getTagNamesForObject($this->video);

        // get tags for user if they're admin/NC or contributor
        if (XG_SecurityHelper::userIsAdminOrContributor($this->_user, $this->video)) {
            $this->currentUserTagString = XG_TagHelper::implode(XG_TagHelper::getTagNamesForObjectAndUser($this->video, $this->_user->screenName));
        }
    }

    /**
     * Shows a video inside a frame, usually on another website.
     *
     * Expected GET parameters:
     *     id - content ID of the video; or
     *     list - which video to show: most_recent (default), highest_rated, or promoted
     *     contributorName - (optional) whose videos to choose from
     *     x - access code, for networks whose videos are not public
     *     autoplay - whether the video starts by itself
     *     and settings for a preview: see XG_EmbeddableHelper::startPage() and brand()
     */
    public function action_embeddable() {
        XG_App::includeFileOnce('/lib/XG_EmbeddableHelper.php');
        $this->video = null;
        $this->options = $_GET;
        if (! Video_SecurityHelper::canAccessEmbeddableData($_GET)) { return; }
        if ($_GET['id']) {
            try { $this->video = Video_ContentHelper::findByID('Video', $_GET['id']); } catch (Exception $e) { }
            if ($this->video && ! Video_SecurityHelper::isEmbeddable($this->video)) { $this->video = null; }
        } else {
            $this->video = $this->firstVideo($_GET['list'], $_GET['contributorName']);
        }
    }

    public function action_setTitle() {
        try {
            XG_SecurityHelper::redirectIfNotMember();
            XG_JoinPromptHelper::joinGroupOnSave();
            $video = Video_ContentHelper::findByID('Video', $_POST['id']);
            if ($this->error = Video_SecurityHelper::checkCurrentUserContributedOrIsAdmin($this->_user, $video)) {
                $this->render('error', 'index');
                return;
            }
            $title = mb_ereg_replace("[[:space:]]*(.*)[[:space:]]*", "\\1", $_POST['value']);
            if (mb_strlen($title) == 0) {
                $video->setTitle('untitled');
            } else {
                $video->setTitle(mb_substr($title, 0, 200));
            }
            $video->save();
            Video_JsonHelper::outputAndExit(array('html' => xnhtmlentities($video->title)));
        } catch (Exception $e) {
            Video_JsonHelper::handleExceptionInAjaxCall($e);
        }
    }



    public function action_tag() {
        XG_SecurityHelper::redirectIfNotMember();
        try {
            $video = Video_ContentHelper::findByID('Video', $_GET['id']);
            if (! XG_SecurityHelper::userIsAdminOrContributor($this->_user, $video)) {
                $this->render('error', 'index');
                return;
            }
            XG_TagHelper::updateTagsAndSave($video, $_POST['tags']);

            $popularTags = XG_TagHelper::getTagNamesForObject($video->id, 6);
            $hasMoreTags = xg_count($popularTags) > 5;
            $popularTags = array_slice((array) $popularTags, 0, 5);

            ob_start();
            $this->renderPartial('fragment_listForDetailPage',
                                 'tag',
                                 array('tags'           => $popularTags,
                                       'videoId'        => $video->id,
                                       'hasMoreTags'    => $hasMoreTags));
            $html = trim(ob_get_contents());
            ob_end_clean();

            Video_JsonHelper::outputAndExit(array('html' => $html));
        } catch (Exception $e) {
            Video_JsonHelper::handleExceptionInAjaxCall($e);
        }
    }

    public function action_getTitle() {
        try {
            $video = Video_ContentHelper::findByID('Video', $_GET['id']);
            if ($this->error = Video_SecurityHelper::checkVisibleToCurrentUser($this->_user, $video)) {
                $this->render('error', 'index');
                return;
            }
            Video_JsonHelper::outputAndExit(array('html' => xnhtmlentities($video->title)));
        } catch (Exception $e) {
            Video_JsonHelper::handleExceptionInAjaxCall($e);
        }
    }



    public function action_setDescription() {
        try {
            XG_SecurityHelper::redirectIfNotMember();
            XG_JoinPromptHelper::joinGroupOnSave();
            $video = Video_ContentHelper::findByID('Video', $_POST['id']);
            if ($this->error = Video_SecurityHelper::checkCurrentUserContributedOrIsAdmin($this->_user, $video)) {
                $this->render('error', 'index');
                return;
            }
            $video->setDescription(mb_substr($_POST['value'], 0, 4000));
            $video->save();
            // Don't wrap the description in xnhtmlentities, as we want to display the raw HTML  [Jon Aquino 2006-07-17]
            Video_JsonHelper::outputAndExit(array('html' => xg_nl2br(xg_resize_embeds($video->description, 737))));
        } catch (Exception $e) {
            Video_JsonHelper::handleExceptionInAjaxCall($e);
        }
    }



    public function action_getDescription() {
        try {
            $video = Video_ContentHelper::findByID('Video', $_GET['id']);
            if ($this->error = Video_SecurityHelper::checkVisibleToCurrentUser($this->_user, $video)) {
                $this->render('error', 'index');
                return;
            }
            Video_JsonHelper::outputAndExit(array('html' => xg_nl2br($video->description)));
        } catch (Exception $e) {
            Video_JsonHelper::handleExceptionInAjaxCall($e);
        }
    }

    public function action_edit() {
        XG_SecurityHelper::redirectIfNotMember();
        $this->video = Video_ContentHelper::findByID('Video', $_GET['id']);
        if ($this->error = XG_SecurityHelper::userIsNotContributorError($this->_user, $this->video)) {
            $this->render('error', 'index');
            return;
        }
        $this->bodyId = 'add-photos';
        $this->tags = XG_TagHelper::getTagsForUser($this->_user->screenName, 25);
    }

    public function action_update() {
        XG_SecurityHelper::redirectIfNotMember();
        XG_JoinPromptHelper::joinGroupOnSave();
        $video = Video_ContentHelper::findByID('Video', $_GET['id']);
        if ($this->error = XG_SecurityHelper::userIsNotContributorError($this->_user, $video)) {
            $this->render('error', 'index');
            return;
        }
        if ($_POST['picture'] && ! $_POST['picture:status'] && XG_FileHelper::isValidImageType('picture')) {
            $earlier = $video->my->previewFrame;
            $previewFrame = VideoPreviewFrame::create($video, 'picture');
            $previewFrame->save();
            $video->my->previewFrame = $previewFrame->id;
            if ($earlier) { XN_Content::delete($earlier); }
        }
        $this->updateWithPostValuesAndSave($video, $_POST);
       	Video_VideoHelper::updateVideoCount(Video_UserHelper::load($video->contributorName), true);
        $this->redirectTo('show', 'video', array('id' => $_GET['id']));
    }

    /**
     * Displays the form for uploading a video.
     *
     * @param $error string  An error message to display (optional).
     */
    public function action_new($error = NULL) {
        XG_SecurityHelper::redirectIfNotMember();
        if ($this->error = Video_SecurityHelper::checkCurrentUserCanAddVideos($this->_user)) {
            $this->render('error', 'index');
            return;
        }
        $this->errors = $error ? array($error) : NULL;
        $this->hideBulkUploaderReferences = W_Cache::getWidget('main')->config['hideBulkUploader'] == 'yes';
    }

    /**
     * Displays the uploader for many videos.
     */
    public function action_newWithUploader() {
        if (W_Cache::getWidget('main')->config['hideBulkUploader'] == 'yes') {
            $this->redirectTo('new');
        }
        XG_SecurityHelper::redirectIfNotMember();
        if ($this->error = Video_SecurityHelper::checkCurrentUserCanAddVideos($this->_user)) { return $this->render('error', 'index'); }
    }

    /**
     * Redirects to the page for adding videos.
     */
    public function action_chooseUploader() {
        W_Cache::getWidget('main')->dispatch('mediauploader', 'chooseUploader');
    }

    /**
     * Displays the form for adding a video of another website.
     *
     * @param $error string  An error message to display (optional).
     */
    public function action_addEmbed($error = NULL) {
        XG_SecurityHelper::redirectIfNotMember();
        if ($this->error = Video_SecurityHelper::checkCurrentUserCanAddVideos($this->_user)) {
            $this->render('error', 'index');
            return;
        }
        $this->errors = $error ? array($error) : NULL;
        $this->embedCode = $_REQUEST['embedCode'];
    }

    /**
     * AJAX action for accessing the internal geocoder.
     *
     * @param _GET['address'] The address to geocode
     * @return A JSON-encoded array containing 'lat' and 'lng' or nothing if the
     *         address could not be geocoded
     */
    public function action_geocode() {
        if ($this->_user->isLoggedIn()) {
            $result = Video_GeocodingHelper::geocode($_GET['address']);

            try {
                Video_JsonHelper::outputAndExit($result);
            } catch (Exception $e) {
                Video_JsonHelper::handleExceptionInAjaxCall($e);
            }
        }
    }


    /**
     * Adds a video that has been uploaded, or that another website shows.
     *
     * @param $uploadName string  name of the field with the file
     * @param $args array  other arguments, usually $_POST: embedCode (the address of the video on another website, or its code for embedding),
     *                    title, description, visibility, locationType, address, lat, lng, zoomLevel, tags
     * @return W_Content  the new Video, or null if there was a problem, which is described by $this->problem
     */
    private function createVideo($uploadName, $args) {
        $this->problem = null;
        $video = Video::create();
        Video_VideoHelper::setApproved($video, Video_SecurityHelper::passed(Video_SecurityHelper::checkCurrentUserIsAdmin($this->_user)) || ! Video_SecurityHelper::isApprovalRequired() ? 'Y' : 'N');
        $videoAttachment = $previewFrame = null;
        if (mb_strlen(trim((string) $args['embedCode']))) {
            $this->_widget->includeFileOnce('/lib/helpers/Video_ImportHelper.php');
            $found = Video_ImportHelper::find($args['embedCode']);
            if (! $found['embed']) { $this->problem = xg_text('VIDEO_WEBSITE_NOT_SUPPORTED'); return null; }
            if ($found['isBlocked']) { $this->problem = xg_text('VIDEO_CANNOT_BE_EMBEDDED'); return null; }
            if (! mb_strlen(trim((string) $args['title']))) { $args['title'] = $found['title']; }
            if (! mb_strlen(trim((string) $args['description']))) { $args['description'] = xnhtmlentities($found['description']); }
            $video->my->embedCode = $found['embed']->html((string) $args['title']);
            if ($found['duration']) { $video->my->duration = $found['duration']; }
            if ($found['picture']) { $previewFrame = VideoPreviewFrame::createFromData($video, $found['picture'], $args['title']); }
        } else {
            XG_App::includeFileOnce('/lib/XG_FileHelper.php');
            if ($_POST[$uploadName . ':status']) { $this->problem = XG_FileHelper::uploadErrorMessage($_POST[$uploadName . ':status']); return null; }
            if (! $_POST[$uploadName]) { $this->problem = xg_text('CHOOSE_VIDEO_FILE'); return null; }
            if (! Video_VideoHelper::isPlayable($_POST[$uploadName . ':type'])) { $this->problem = xg_text('VIDEO_FORMAT_NOT_SUPPORTED'); return null; }
            if (! mb_strlen(trim((string) $args['title']))) { $args['title'] = trim(str_replace('_', ' ', preg_replace('@^.*[/\\\\]|\.\w+$@u', '', $_POST[$uploadName]))); }
            $videoAttachment = VideoAttachment::create($_POST[$uploadName], $video, false, $uploadName);
            $videoAttachment->save();
            $video->my->videoAttachment = $videoAttachment->id;
            $video->my->videoSizeInBytes = (int) $_POST[$uploadName . ':size'];
            // The browser has measured the video, and has taken a picture out of it: see uploads.js
            if ((int) $_POST['duration'] > 0) { $video->my->duration = min(86400000, (int) $_POST['duration']); }
            if ($_POST['poster'] && ! $_POST['poster:status'] && mb_substr((string) $_POST['poster:type'], 0, 6) === 'image/') { $previewFrame = VideoPreviewFrame::create($video, 'poster'); }
            $video->my->conversionStatus = 'complete';
        }
        if ($previewFrame) {
            $previewFrame->save();
            $video->my->previewFrame = $previewFrame->id;
        }
        if ($_POST['featureOnMain'] && XG_PromotionHelper::currentUserCanPromote($video)) { XG_PromotionHelper::promote($video); }
        $this->updateWithPostValuesAndSave($video, $args);
        foreach (array_filter(array($videoAttachment, $previewFrame)) as $part) {
            // Load it again, because its privacy may have been changed together with that of the video
            $part = Video_ContentHelper::findByID($part->type, $part->id);
            $part->my->video = $video->id;
            $part->save();
        }
        if ($video->my->approved == 'N') { Video_MessagingHelper::videoAwaitingApproval($video, $this->_user->screenName); }
        $user = Video_UserHelper::load($this->_user);
        // BAZ-3343 You only get credit for videos once they are approved.
        if ($video->my->approved !== 'N') { Video_VideoHelper::updateVideoCount($user, false); }
        Video_UserHelper::set($user, 'lastUploadOn', date('c'), XN_Attribute::DATE);
        $user->save();
        self::logVideoCreation($video);
        return $video;
    }

    // handler for the "quick post" feature
    public function action_createQuick () { # void
        $this->render('blank');
        XG_SecurityHelper::redirectIfNotMember();
        XG_JoinPromptHelper::joinGroupOnSave();
        $error = Video_SecurityHelper::checkCurrentUserCanAddVideos($this->_user);
        $video = $error ? null : $this->createVideo('file', $_POST);
        if (! $video) {
            $this->status = 'fail';
            $this->message = xnhtmlentities($error ? $error['description'] : $this->problem);
        } elseif ($video->my->approved != 'Y') {
            $this->status = 'not_approved';
            $this->message = xg_html('YOUR_VIDEO_WAS_SUCCESSFULLY');
        } else {
            $this->status = 'ok';
            $this->viewUrl = $this->_buildUrl('video', 'show', array('id' => $video->id));
            $this->viewText = xg_html('VIEW_THIS_VIDEO');
            $this->message = xg_html('YOUR_VIDEO_WAS_UPLOADED');
        }
    }

    public function action_create() {
        XG_SecurityHelper::redirectIfNotMember();
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { return $this->redirectTo(XG_MediaUploaderHelper::action(), 'video'); }
        XG_JoinPromptHelper::joinGroupOnSave();
        if ($this->error = Video_SecurityHelper::checkCurrentUserCanAddVideos($this->_user)) { return $this->render('error', 'index'); }
        $video = $this->createVideo('file', $_POST);
        if (! $video) { return $this->forwardTo(isset($_POST['embedCode']) ? 'addEmbed' : 'new', 'video', array($this->problem)); }
        $this->redirectTo('edit', 'video', array('new' => 'yes', 'id' => $video->id));
    }

    /**
     * Processes data from the Media Uploader. The HTTP Status Code is set to 201
     * if the upload succeeded; 202 if it requires approval; 4xx or 5xx if a problem occurs.
     * If a problem occurs, an XML error description is output.
     */
    public function action_createWithUploader() {
        try {
            XG_App::includeFileOnce('/lib/XG_FileHelper.php');
            if (! User::isMember($this->_user)) { XG_MediaUploaderHelper::exitWithError('media-uploader:3'); }
            if ($_SERVER['REQUEST_METHOD'] != 'POST') { XG_MediaUploaderHelper::exitWithError('media-uploader:4'); }
            if ($error = Video_SecurityHelper::checkCurrentUserCanAddVideos($this->_user)) { XG_MediaUploaderHelper::exitWithError('media-uploader:2'); }
            if ($_POST['content:status']) { XG_MediaUploaderHelper::exitWithError('media-uploader:1', XG_FileHelper::uploadErrorMessage($_POST['content:status'])); }
            if (! Video_VideoHelper::isPlayable($_POST['content:type'])) { XG_MediaUploaderHelper::exitWithError('media-uploader:5'); }
            if (! $this->createVideo('content', array('embedCode' => null) + $_POST)) { XG_MediaUploaderHelper::exitWithError('media-uploader:6', $this->problem); }
            XG_MediaUploaderHelper::exitWithSuccess(!XG_SecurityHelper::userIsAdmin(XN_Profile::current()) && Video_SecurityHelper::isApprovalRequired());
        } catch (Exception $e) {
            error_log($e->getMessage() . ' ' . $e->getTraceAsString());
            XG_MediaUploaderHelper::exitWithError('media-uploader:6', $e->getMessage());
        }
    }

    public function logVideoCreation($video) {
        //create activity log item
        if(($video->my->approved == 'Y')&&(!($video->my->newContentLogItem)&&($video->contributorName))){
            XG_App::includeFileOnce('/lib/XG_ActivityHelper.php');
            $logItem = XG_ActivityHelper::logActivityIfEnabled(XG_ActivityHelper::CATEGORY_NEW_CONTENT, XG_ActivityHelper::SUBCATEGORY_VIDEO, $video->contributorName, array($video));
            $video->my->newContentLogItem = $logItem->id;
            $video->save();
        }
    }

    public function logVideoUpdate($video) {
        //create activity log item
        if( ($video) && ($video->my->approved == 'Y') && ($video->my->newContentLogItem)) {
            try {
                $logItem = XN_Content::load($video->my->newContentLogItem);
            } catch (Exception $e) {
                $video->my->newContentLogItem = null;
                $video->save();
                return;
            }
            $visibilityChoices = array('all', 'friends', 'me');
            if( ($logItem->my->visibility) && (array_search($video->my->visibility,$visibilityChoices) > array_search($logItem->my->visibility,$visibilityChoices)) ){
                $logItem->my->visibility = $video->my->visibility;
                $logItem->save();
            }
        }
    }

    /**
     * The uploaded file (if any) is expected to be a post variable named "file".
     *
     * @param $uploadName The name of the POST variable for the uploaded data (if any)
     * @param $args       Other arguments (typically $_POST): title, description, visibility,
     *                    locationType, address, lat, lng, zoomLevel, tags
     */
    private function updateWithPostValuesAndSave($video, $args) {
        $video->setTitle(mb_substr($args['title'], 0, 200));
        $video->setDescription(mb_substr($args['description'], 0, 4000));
        Video_VideoHelper::setVisibility($video, $args['visibility'] ? $args['visibility'] : Video_UserHelper::load($this->_user)->my->defaultVisibility);
        // location info
        $video->my->location = mb_substr($args['location'], 0, 200);
        if ($args['locationType'] == 'latlng' && $args['lat'] && $args['lng'] && $args['lat'] != 25 && $args['lng'] != -40) {
            if (! is_numeric($args['lat'])) { throw new Exception(); }
            if (! is_numeric($args['lng'])) { throw new Exception(); }
            if ($_POST['zoomLevel'] && ! is_numeric($args['zoomLevel'])) { throw new Exception(); }
            $video->my->lat          = $args['lat'];
            $video->my->lng          = $args['lng'];
            $video->my->locationInfo = $args['zoomLevel'];
        } else {
            $video->my->address = null;
            $video->my->lat = null;
            $video->my->lng = null;
            $video->my->locationInfo = null;
        }
        if (XG_PromotionHelper::isPromoted($video) && $video->my->visibility != 'all') { XG_PromotionHelper::remove($video); }
        XG_TagHelper::updateTagsAndSave($video, $args['tags']);
        self::logVideoUpdate($video);
    }

    /**
     * Deletes a video. Note that this action should only be called by doing a POST via AJAX as it returns nothing.
     */
    public function action_delete() {
        XG_SecurityHelper::redirectIfNotMember();
        XG_JoinPromptHelper::joinGroupOnDelete();
        $video = Video_ContentHelper::findByID('Video', $_POST['id']);
        if (Video_SecurityHelper::checkCurrentUserContributedOrIsAdmin($this->_user, $video) == null) {
            Video_VideoHelper::delete($video);
            // Output something; otherwise dojo.io.bind does not seem to get a response
            // (something to do with the v2 layout?) [Jon Aquino 2006-12-03]
            Video_JsonHelper::outputAndExit(array());
        } else {
            header("HTTP/1.0 403 Forbidden");
        }
    }

    private function approveOrReject($video, $approve, $notifyContributor = true) {
        if ($approve) {
            Video_VideoHelper::setApproved($video, 'Y');
            XG_App::includeFileOnce('/lib/XG_ActivityHelper.php');
            $logItem = XG_ActivityHelper::logActivityIfEnabled(XG_ActivityHelper::CATEGORY_NEW_CONTENT, XG_ActivityHelper::SUBCATEGORY_VIDEO, $video->contributorName, array($video));
            $video->my->newContentLogItem = $logItem->id;
            $video->save();
            $contributor = User::load($video->contributorName);
            if (! is_null($contributor)) {
				Video_VideoHelper::updateVideoCount($contributor, TRUE);
                if ($notifyContributor) { Video_MessagingHelper::videoApproved($video); }
            }
        } else {
            if ($notifyContributor) { Video_MessagingHelper::videoRejected($video); }
            Video_VideoHelper::delete($video);
        }
    }

    public function action_approve() {
        $video = Video_ContentHelper::findByID('Video', $_GET['id']);
        if ($this->error = Video_SecurityHelper::checkCurrentUserIsAdmin($this->_user)) {
            $this->render('error', 'index');
            return;
        }
        $this->approveOrReject($video, $_GET['approved'] == 'Y');
        if ($_GET['json'] != 'yes') {
            header('Location: ' . $_GET['target']);
            exit;
        }
        $parsedUrl = parse_url($_GET['target']);
        parse_str($parsedUrl['query'], $urlParameters);
        $query = Video_VideoHelper::query($this->_user, $urlParameters['page'], self::APPROVAL_PAGE_SIZE, $this->sorts[Video_VideoHelper::SORT_ORDER_MOSTRECENT], false);
        $query->filter('my->approved', '=', 'N');
        $videos = $query->execute();
        ob_start();
        $paginationValues = Video_HtmlHelper::pagination($query->getTotalCount(), self::APPROVAL_PAGE_SIZE, $_GET['target']);
        $this->renderPartial('fragment_pagination', 'video', $paginationValues);
        $this->pagination = trim(ob_get_contents());
        ob_end_clean();
        $this->html = '';
        if (xg_count($videos) == self::APPROVAL_PAGE_SIZE) {
            ob_start();
            $this->renderPartial('fragment_approvalListPlayer', array('video' => $videos[xg_count($videos)-1], 'currentUrl' => $_GET['target']));
            $this->html = trim(ob_get_contents());
            ob_end_clean();
        }
        if (xg_count($videos) == 0) {
            ob_start();
            $this->renderPartial('fragment_noVideosToApprove');
            $this->html = trim(ob_get_contents());
            ob_end_clean();
        }
        Video_JsonHelper::outputAndExit(array('page' => intval($paginationValues['curPage']), 'html' => $this->html, 'pagination' => $this->pagination, 'currentPageVideoCount' => xg_count($videos)));
    }


    /**
     * Supply an 'add content' form for the site and user setup.
     * If the request method is POST, attempt to save any provided info
     * If the request method is GET, just render the template. No error
     * messages are returned to speed the setup/join process
     *
     * @see Bazel Code Structure: The Add Content Page
     */
    public function action_addContent() {
        XG_SecurityHelper::redirectIfNotMember();
        XG_JoinPromptHelper::joinGroupOnSave();
        if (Video_SecurityHelper::failed(Video_SecurityHelper::checkCurrentUserCanAddVideos($this->_user))) { throw new Exception('Current user is not allowed to add videos'); }
        $this->prefix = W_Cache::current('W_Widget')->dir;
        try {
            if (($_SERVER['REQUEST_METHOD'] == 'POST') && isset($_POST[$this->prefix]) && is_array($_POST[$this->prefix])) {
                $uploadName = $this->prefix . '_file';
                $input = $_POST[$this->prefix];
                if (! $_POST[$uploadName] && ! $input['embedCode']) { return; }
                $video = $this->createVideo($uploadName, $input);
                if (! $video) { error_log("$this->prefix addContent: $this->problem"); }
            }
        } catch (Exception $e) {
            error_log("$this->prefix addContent error: {$e->getMessage()}");
            Video_LogHelper::log($e->getTraceAsString(), true);
        }
    }
}
