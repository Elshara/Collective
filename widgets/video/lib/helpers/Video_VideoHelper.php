<?php

/**
 * Common code for saving and querying Video objects
 */
class Video_VideoHelper {
    /** Constant for sorting by most popular. */
    const SORT_ORDER_MOSTPOPULAR  = 'mostPopular';
    /** Constant for sorting by highest rating. */
    const SORT_ORDER_HIGHESTRATED = 'highestRated';
    /** Constant for sorting by most recent. */
    const SORT_ORDER_MOSTRECENT   = 'mostRecent';
    /** Constant for sorting by most favorited. */
    const SORT_ORDER_MOSTFAVORITED   = 'mostFavorited';
    /** Constant for sorting by promoted. */
    const SORT_ORDER_PROMOTED   = 'promoted';
    /** Constant for random sorting order. */
    const SORT_ORDER_RANDOM = 'random';
    /** Cache key for number of videos to approve */
    const VIDEO_APPROVAL_COUNT_CHANGED = 'VIDEO_APPROVAL_COUNT_CHANGED';

    /**
     * Returns the descriptors of the known sorting orders.
     *
     * @return The descriptors keyed by the internal name, containing:
     *         name      => The descriptive name of the sorting order
     *         attribute => Which attribute to sort
     *         direction => The direction to order the result
     *         type      => The data type of the sorted attribute
     */
    public static function getKnownSortingOrders() {
        return array(self::SORT_ORDER_MOSTRECENT   => self::getMostRecentSortingOrder(),
                     self::SORT_ORDER_HIGHESTRATED => self::getHighestRatedSortingOrder(),
                     self::SORT_ORDER_MOSTPOPULAR  => self::getMostPopularSortingOrder(),
                     self::SORT_ORDER_RANDOM => self::getRandomSortingOrder());
    }

    /**
     * Returns the descriptor of the most-popular sorting order.
     *
     * @return The descriptor which is an array:
     *         name      => The descriptive name of the sorting order
     *         attribute => Which attribute to sort
     *         direction => The direction to order the result
     *         type      => The data type of the sorted attribute
     *         mainPageTitleKey => I18N key for the title of the main page
     */
    public static function getMostPopularSortingOrder() {
        return array('name'      => xg_text('MOST_POPULAR'),
                     'attribute'   => 'my->popularityCount',
                     'alias'     => self::SORT_ORDER_MOSTPOPULAR,
                     'direction' => 'desc',
                     'type'      => XN_Attribute::NUMBER,
					 'mainPageTitleKey' => 'MOST_POPULAR_VIDEOS');
    }

    /**
     * Returns the descriptor of the highest-rated sorting order.
     *
     * @return The descriptor which is an array:
     *         name      => The descriptive name of the sorting order
     *         attribute => Which attribute to sort
     *         direction => The direction to order the result
     *         type      => The data type of the sorted attribute
     *         mainPageTitleKey => I18N key for the title of the main page
     */
    public static function getHighestRatedSortingOrder() {
        return array('name'      => xg_text('TOP_RATED'),
                     'attribute'   => 'my->ratingAverage',
                     'alias'     => self::SORT_ORDER_HIGHESTRATED,
                     'direction' => 'desc',
                     'type'      => XN_Attribute::NUMBER,
					 'mainPageTitleKey' => 'TOP_RATED_VIDEOS');
    }

    /**
     * Returns the descriptor of the most-recent sorting order.
     *
     * @return The descriptor which is an array:
     *         name      => The descriptive name of the sorting order
     *         attribute => Which attribute to sort
     *         direction => The direction to order the result
     *         type      => The data type of the sorted attribute
     *         mainPageTitleKey => I18N key for the title of the main page
     */
    public static function getMostRecentSortingOrder() {
        return array('name'      => xg_text('LATEST'),
                     'attribute'   => 'createdDate',
                     'alias'     => self::SORT_ORDER_MOSTRECENT,
                     'direction' => 'desc',
                     'type'      => XN_Attribute::DATE,
					 'mainPageTitleKey' => 'LATEST_VIDEOS');
    }

    /**
     * Returns the descriptor of the most-favorited sorting order.
     * Note that this sort order is not included in the known sorting
     * orders as we do not offer it in the sort drop down.
     *
     * @return The descriptor which is an array:
     *         name      => The descriptive name of the sorting order
     *         attribute => Which attribute to sort
     *         direction => The direction to order the result
     *         type      => The data type of the sorted attribute
     */
    public static function getMostFavoritedSortingOrder() {
        return array('name'      => xg_text('MOST_FAVORITED'),
                     'attribute'   => 'my->favoritedCount',
                     'alias'     => self::SORT_ORDER_MOSTFAVORITED,
                     'direction' => 'desc',
                     'type'      => XN_Attribute::NUMBER);
    }

    /**
     * Returns the descriptor of the random sorting order.
     * Note that this sort order is not included in the known sorting
     * orders as we do not offer it in the sort drop down.
     *
     * @return The descriptor which is an array:
     *         name      => The descriptive name of the sorting order
     *         attribute => Which attribute to sort
     *         direction => The direction to order the result
     *         type      => The data type of the sorted attribute
     *         mainPageTitleKey => I18N key for the title of the main page
     */
    public static function getRandomSortingOrder() {
        return array('name' => xg_text('RANDOM'),
                     'alias'     => self::SORT_ORDER_RANDOM,
					 'mainPageTitleKey' => 'RANDOM_VIDEOS');
    }

    /**
     * Returns the descriptor of the promoted sorting order.
     * Note that this sort order is not included in the known sorting
     * orders as we do not offer it in the sort drop down.
     *
     * @return The descriptor which is an array:
     *         name      => The descriptive name of the sorting order
     *         attribute => Which attribute to sort
     *         direction => The direction to order the result
     *         type      => The data type of the sorted attribute
     *         mainPageTitleKey => I18N key for the title of the main page
     */
    public static function getPromotedSortingOrder() {
        return array('name' => xg_text('FEATURED'),
                     'alias'     => self::SORT_ORDER_PROMOTED,
					 'mainPageTitleKey' => 'PROMOTED_VIDEOS');
    }

    public static function query($profile, $page, $pageSize, $sort=null, $addVisibilityFilter=true) {
        $query = XN_Query::create('Content');
        if ($addVisibilityFilter) {
            Video_SecurityHelper::addVisibilityFilter($profile, $query);
            Video_SecurityHelper::addApprovedFilter($profile, $query);
        }
        Video_SecurityHelper::addConversionCompleteFilter($query);
        $query->filter('type', '=', 'Video');
        $query->filter('owner');
        if ($sort) {
            $query->order($sort['attribute'], $sort['direction'], $sort['type']);
        }
        $page = $page ? $page : 1;
        $start = ($page-1) * $pageSize;
        $query->begin($start);
        $query->end($start + $pageSize);
        $query->alwaysReturnTotalCount(true);
        if (!XN_Profile::current()->isLoggedIn()) {
            $query = XG_Query::create($query);
            $query->setCaching(XG_Cache::key('type','Video'));
        }
        return $query;
    }

    /**
     * Returns the given number of promoted videos.
     *
     * @param $n max number of videos to return
     * @param $returnTuple boolean specifies whether an array of data and totalCount should be returned rather than just the data
     * @param $begin The number of the first video to return
     * @return an array of XN_Content objects of type Video or an array of content objects and the totalCount of objects
     */
    public static function getPromotedVideos($n, $returnTuple = false, $begin = 0) {
        return self::getPromotedVideosProper($n, true, $returnTuple, $begin);
    }

    /**
     * Returns the given number of recent videos.
     *
     * @param $n max number of videos to return;
     * @param $promotedOrUnpromoted whether to return promoted or unpromoted videos
     * @param $returnTuple boolean specifies whether an array of data and totalCount should be returned rather than just the data
     * @param $begin The number of the first video to return
     * @return an array of XN_Content objects of type Video or an array of content objects and the totalCount of objects
     */
    private static function getPromotedVideosProper($n, $promotedOrUnpromoted, $returnTuple = false, $begin = 0) {
        if ($n == 0) { return array(); }
        $query = XN_Query::create('Content');
        $query->filter('type', '=', 'Video');
        $query->filter('owner');
        $query->begin($begin);
        $query->end($n + $begin);
        if ($returnTuple) {
            $query->alwaysReturnTotalCount(true);
        }

        // When displaying promoted videos, we only display videos viewable
        // by everyone (BAZ-6710)
        if ($promotedOrUnpromoted) {
            $query->filter('my.visibility','=','all');
        } else {
            Video_SecurityHelper::addVisibilityFilter(XN_Profile::current(), $query);
        }
        Video_SecurityHelper::addApprovedFilter(XN_Profile::current(), $query);
        XG_App::includeFileOnce('/lib/XG_PromotionHelper.php');
        if($promotedOrUnpromoted){
            if (! XG_PromotionHelper::areQueriesEnabled()) { return $returnTuple ? array('videos' => array(), 'numVideos' => 0) : array(); }
            XG_PromotionHelper::addPromotedFilterToQuery($query);
            $query->order('my->' . XG_PromotionHelper::attributeName(), 'desc', XN_Attribute::DATE);
        } else {
            XG_PromotionHelper::addUnpromotedFilterToQuery($query);
            $query->order('createdDate', 'desc', XN_Attribute::DATE);
        }

        // BAZ-6710: cache this and only expire when promotion changes
        if ($promotedOrUnpromoted) {
            $query = XG_Query::create($query);
            $query->setCaching(XG_CacheExpiryHelper::promotedObjectsChangedCondition('Video'));
        } else if (!XN_Profile::current()->isLoggedIn()) {
            $query = XG_Query::create($query);
            $query->setCaching(XG_Cache::key('type','Video'));
        }

        if ($returnTuple) {
            $videos = $query->execute();
            $numVideos = $query->getTotalCount();
            return array('videos' => $videos, 'numVideos' => $numVideos);
        }
        return $query->execute();
    }

    /**
     * Returns an array of sorted videos.
     *
     * @param profile The XN_Profile object of the user for whom the videos are queried for
     * @param filters An array of filters to limit the returned videos:
     *                'contributor'      => The contributor of the video
     *                'locationRequired' => Whether the videos need to have a location
     *                'friends'          => Whether to return videos from friends only
     *                'tag'              => A tag that the videos must have (case insensitive)
     * @param sort    The sort descriptor as returned by getKnownSortingOrders()
     * @param begin   The number of the first video to return
     * @param end     The number of the video after the last video to return
     * @return An array 'videos' => the videos, 'numVideos' => the total number of videos that match the query
     */
    public static function getSortedVideos($profile, $filters, $sort, $begin = 0, $end = 100) {
        $query = XN_Query::create('Content')
                         ->filter('type', '=', 'Video')
                         ->filter('owner');
        W_Cache::getWidget('video')->includeFileOnce('/lib/helpers/Video_SecurityHelper.php');
        Video_SecurityHelper::addVisibilityFilter($profile, $query);
        $needApprovedFilter = true;

        /* Perhaps cache if the user is not logged in */
        $shouldCache = (! XN_Profile::current()->isLoggedIn()); // Should this not be $profile? [Jon Aquino 2008-09-19]

        if (!$filters || !$filters['includeUnconvertedVideos']) {
            Video_SecurityHelper::addConversionCompleteFilter($query);
        }
        if ($filters) {
            /* Only cache if the current user is not logged in AND the friends
             * filter is not in use.
             *
             * Only cache if order N queries are allowed if any of the following
             * filters are in use: contributor, tag
             */
             // TODO: Allow caching for friends queries, but use XG_QueryHelper::setMaxAgeForFriendsQuery [Jon Aquino 2008-09-17]
             if (isset($filters['friends'])) {
                 $shouldCache = false;
             }
             if ((isset($filters['contributor']) || isset($filters['tag'])) &&
                 (! XG_Cache::cacheOrderN())) {
                $shouldCache = false;
             }


            if ($filters['contributor']) {
                $query->filter('contributorName', 'eic', $filters['contributor']);
                // we don't want the approved filter for the "My Videos"
                if ($profile->screenName == $filters['contributor']) {
                    $needApprovedFilter = false;
                }
            } else if ($filters['friends'] && XN_Profile::current()->isLoggedIn()) {  // Should this not be $profile? [Jon Aquino 2008-09-19]
                $query->filter('contributorName', 'in', XN_Query::FRIENDS());
            }
            if (mb_strlen($filters['location'])) {
                $query->filter('my->location', 'eic', $filters['location']);
            }
            if ($filters['locationRequired']) {
                $query->filter('my->lat', '<>', null);
                $query->filter('my->lat', '<>', '');
                $query->filter('my->lng', '<>', null);
                $query->filter('my->lng', '<>', '');
            }
            if ($filters['tag']) {
                $query->filter('tag->value', 'eic', $filters['tag']);
            }
            if (mb_strlen($filters['searchTerms'])) {
                XG_App::includeFileOnce('/lib/XG_QueryHelper.php');
                XG_QueryHelper::addSearchFilter($query, $filters['searchTerms']);
            }
        }
        if ($needApprovedFilter) {
            Video_SecurityHelper::addApprovedFilter($profile, $query);
        }
        if ($sort) {
            if ($sort['alias'] == self::SORT_ORDER_RANDOM) {
                $query->order('random()');
            } else {
                if ($sort['attribute'] == 'my->favoritedCount') {
                    $query->filter('my->favoritedCount', '>', 0);
                }
                $query->order($sort['attribute'], $sort['direction'], $sort['type']);
            }
        }
        if (isset($_GET['test_video_count'])) { $videosPerPage = $end - $begin; $begin = 0; $end = 1; }
        $query->begin($begin);
        $query->end($end);
        $query->alwaysReturnTotalCount(true);

        if ($shouldCache) {
            $query = XG_Query::create($query);
            $query->setCaching(XG_Cache::key('type','Video'));
        }
        $videos    = $query->execute();
        $numVideos = $query->getTotalCount();
        if (isset($_GET['test_video_count'])) { $numVideos = $_GET['test_video_count']; }
        if (isset($_GET['test_video_count']) && xg_count($videos) > 0) {
            $video = $videos[0];
            $videos = array();
            for ($i = 0; $i < min($videosPerPage, $numVideos); $i++) {
                $videos[] = $video;
            }
        }
        return array('videos' => $videos, 'numVideos' => $numVideos);
    }

    /**
     * Returns specific videos.
     *
     * @param profile The XN_Profile object of the user for whom the videos are queried for
     * @param ids     The array of ids of the videos to return
     * @param $ids sort    The sort descriptor as returned by getKnownSortingOrders(), or null to use the order given by
     * @param begin   The number of the first video to return
     * @param end     The number of the video after the last video to return
     * @return The videos
     */
    public static function getSpecificVideos($profile, $ids, $sort, $begin = 0, $end = 100) {
        W_Cache::getWidget('video')->includeFileOnce('/lib/helpers/Video_SecurityHelper.php');
        if ($_GET['test_video_count'] === '0') { return array('videos' => array(), 'numVideos' => 0); }

        if ($_GET['test_ids']) { var_dump($ids); }
        if (xg_count($ids) > 0) {
            $query = XN_Query::create('Content')
                             ->filter('type', '=', 'Video')
                             ->filter('id', 'in', $ids)
                             ->filter('owner');
            Video_SecurityHelper::addVisibilityFilter($profile, $query);
            Video_SecurityHelper::addApprovedFilter($profile, $query);
            Video_SecurityHelper::addConversionCompleteFilter($query);
            if ($sort) {
                if ($sort['alias'] == self::SORT_ORDER_RANDOM) {
                    $query->order('random()');
                } else {
                    if ($sort['attribute'] == 'my->favoritedCount') {
                        $query->filter('my->favoritedCount', '>', 0);
                    }
                    $query->order($sort['attribute'], $sort['direction'], $sort['type']);
                }
            $query->begin($begin);
            $query->end($end);
            }
            $query->alwaysReturnTotalCount(true);
            if (XG_Cache::cacheOrderN() && (!XN_Profile::current()->isLoggedIn())) {
                $query = XG_Query::create($query);
                $query->setCaching(XG_Cache::key('type','Video'));
            }
            $videos = $query->execute();
            if (! $sort) {
                $idsAndObjects = array();
                foreach ($videos as $video) {
                    $idsAndObjects[$video->id] = $video;
                }
                $videos = array();
                foreach($ids as $id) {
                    if ($idsAndObjects[$id]) {
                        $videos[] = $idsAndObjects[$id];
                    }
                }
                $videos = array_slice((array) $videos, $begin, $end-$begin);
            }
            $numVideos = $query->getTotalCount();
            return array('videos' => $videos, 'numVideos' => $numVideos);
        } else {
            return array('videos' => array(), 'numVideos' => 0);
        }
    }

    /**
     * Returns a set of videos related to the current video.
     *
     * @param profile The XN_Profile object of the user for whom the videos are queried for
     * @param $video XN_Content|W_Content the Video to find related vids for
     * @param $max numeric the number of objects to retrieve
     *
     * defaults to returning the latest videos if it can't find any that are related. Tries to match the first given tag with searchText
     * if it exists and if the title is longer than 12 characters; otherwise does a match based on the title.
     * @return An array 'videos' => the videos, 'title' => the title of the related videos section; 'Related Videos' or 'Latest Videos'
     */

     // TODO: redo this to turn the title into an array, and do OR matches against each term in descneding order of term length
     public static function getRelatedVideos($profile, $video, $max = 5) {
         $title = xg_html('RELATED_VIDEOS');
         $query = self::query($profile, 1, $max, null);
         $query->filter('id', '<>', $video->id);
         if ($video->my->topTags && mb_strlen($video->title) > 12) {
             $tags = XN_Tag::parseTagString(trim($video->my->topTags));
             $query->filter('my->searchText', 'likeic', $tags[0]);
         } else {
             $query->filter('my->searchText', 'likeic', $video->title);
         }
         $results = $query->execute();
         if (!$results) {
             $title = xg_html('LATEST_VIDEOS');
             $query = self::query($profile, 1, $max, self::getMostRecentSortingOrder())
                 ->filter('id', '<>', $video->id);
             $results = $query->execute();
         }
         return array('videos'=>$results,'title'=>$title);
     }


    /**
     * Deletes a video (but not its comments).
     *
     * @param $video XN_Content|W_Content the Video to delete
     * @param $saveUser boolean whether to save the User object after adjusting its counts.
     *         Set to false if you are deleting several videos and will call save on the User object yourself.
     * @return the number of objects deleted (i.e. the video and any ancillary objects)
     */
    public static function delete($video, $saveUser = true) {
		$user = $video->contributorName ? Video_UserHelper::load($video->contributorName) : NULL;
        $numObjectsDeleted = 0;
        if ($video->my->videoAttachment) {
            XN_Content::delete(XG_Cache::content($video->my->videoAttachment));
            $numObjectsDeleted++;
        }
        if ($video->my->previewFrame) {
            XN_Content::delete(XG_Cache::content($video->my->previewFrame));
            $numObjectsDeleted++;
        }
        // If the video was moderated and not yet approved, invalidate the approval-link cache
        if ($video->my->approved == 'N') {
            W_Controller::invalidateCache(XG_Cache::key('moderation', XN_Application::load(), W_Cache::current('W_Widget')));
        }
        try {
            XN_Content::delete($video);
            $numObjectsDeleted++;
        } catch (Exception $e) {
            // nothing - do not increment $numObjectsDeleted
        }
		if (!is_null($user)) {
			Video_VideoHelper::updateVideoCount($user, $saveUser);
        }
        return $numObjectsDeleted;
    }

    /**
     * Deletes videos and their ancillary objects.
     *
     * @param $videos array The Video objects to delete.
     * @param $limit integer maximum number of content objects to remove (approximate).
     * @return the number of objects deleted
     */
    public static function deleteVideos($videos, $limit) {
        if (xg_count($videos) > $limit) { $videos = array_slice((array) $videos, 0, $limit); }
        if (xg_count($videos) < 1) { return 0; }

        $users = XG_UserHelper::uniqueContributorUserObjects($videos);
        $numObjectsDeleted = 0;
        foreach ($videos as $video) {
            $numObjectsDeleted += self::delete($video, false);
        }
        // save the unique users once, instead of once per deletion
        foreach ($users as $user) {
            $user->save();
        }
        return $numObjectsDeleted;
    }

    /**
     * Loads a video.
     *
     * @param id The id of the video
     * @return The video object if it exists, or null
     */
    public static function load($id, $useWContent=TRUE, $useCache = TRUE) {
        W_Cache::current('W_Widget')->includeFileOnce('/lib/helpers/Video_ContentHelper.php');
        return Video_ContentHelper::findByID('Video', $id, $useWContent, $useCache);
    }

    // The files of a video ------------------------------------------------------------------------

    /**
     * Returns the address of the picture of a video.
     *
     * @param $video XN_Content|W_Content  the Video
     * @return string  the address, or null if the video has no picture
     */
    public static function previewFrameUrl($video) {
        $previewFrame = self::file($video->my->previewFrame);
        return $previewFrame ? $previewFrame->fileUrl('data') : null;
    }

    /**
     * Returns the address of an uploaded video file.
     *
     * @param $video XN_Content|W_Content  the Video
     * @return string  the address, or null if another website shows the video
     */
    public static function videoAttachmentUrl($video) {
        $videoAttachment = self::file($video->my->videoAttachment);
        return $videoAttachment ? $videoAttachment->fileUrl('data') : null;
    }

    /** Returns the VideoAttachment or VideoPreviewFrame with the given ID, or null. */
    private static function file($id) {
        if (! $id) { return null; }
        try {
            return XG_Cache::content($id);
        } catch (Exception $e) {
            error_log("File $id of a video is missing: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Returns the HTML of the player of a video.
     *
     * @param $video XN_Content|W_Content  the Video
     * @param $options array  autoplay - whether the video starts by itself, as far as the browser allows it
     */
    public static function player($video, $options = array()) {
        if ($video->my->embedCode) {
            $embed = Collective_Embed::fromCode($video->my->embedCode);
            return $embed ? $embed->html((string) $video->title) : '<p class="xg_empty">' . xg_html('CANNOT_BE_PLAYED') . '</p>';
        }
        $url = self::videoAttachmentUrl($video);
        if (! $url) { return '<p class="xg_empty">' . xg_html('CANNOT_BE_PLAYED') . '</p>'; }
        $previewFrame = self::file($video->my->previewFrame);
        list($width, $height) = $previewFrame ? $previewFrame->imageDimensions('data') : array(0, 0);
        return XG_PlayerHelper::video($url, array('poster' => self::previewFrameUrl($video), 'title' => $video->title, 'autoplay' => ! empty($options['autoplay']))
                + ($width && $height ? array('width' => $width, 'height' => $height) : array()));
    }

    /**
     * Returns the HTML with which other websites show a video, with a link to its page on this network.
     *
     * @param $video XN_Content|W_Content  the Video
     */
    public static function codeForOtherWebsites($video) {
        XG_App::includeFileOnce('/lib/XG_EmbeddableHelper.php');
        $widget = W_Cache::getWidget('video');
        $title = mb_strlen((string) $video->title) ? $video->title : xg_text('VIEW_THIS_VIDEO');
        $url = $widget->buildUrl('video', 'show', array('id' => $video->id));
        $embed = $video->my->embedCode ? Collective_Embed::fromCode($video->my->embedCode) : null;
        if ($embed) { return XG_EmbeddableHelper::code($embed->source, $title, $embed->width, $embed->height, $url, xnhtmlentities($title)); }
        $previewFrame = self::file($video->my->previewFrame);
        list($width, $height) = $previewFrame ? $previewFrame->imageDimensions('data') : array(0, 0);
        // The player has a line above and a line below the video
        $height = $width && $height ? min(900, (int) round(560 * $height / $width) + 74) : 389;
        return XG_EmbeddableHelper::code($widget->buildUrl('video', 'embeddable', array_filter(array('id' => $video->id, 'x' => XG_EmbeddableHelper::accessCode()))), $title, 560, $height, $url, xnhtmlentities($title));
    }

    /**
     * Returns whether browsers can play a type of file. Nothing converts videos on a shared host.
     *
     * @param $type string  MIME type
     */
    public static function isPlayable($type) {
        return in_array($type, array('video/mp4', 'video/webm', 'video/ogg', 'video/quicktime'));
    }

    public static function visibilityDescription($value) {
        if ($value == 'all') { return xg_text('ANYONE'); }
        if ($value == 'friends') { return xg_text('JUST_MY_FRIENDS'); }
        if ($value == 'me') { return xg_text('JUST_ME'); }
        throw new Exception('Shouldn\'t get here');
    }

    /**
     * Returns the given person's tags for the video.
     *
     * @return a comma-delimited list of tags, double-quoted when they contain commas, semicolons, or spaces
     */
    public static function getTagStringForUser($profile, $video) {
        return $profile->isLoggedIn() ? XG_TagHelper::getTagStringForObjectAndUser($video->id, $profile->screenName) : '';
    }



    public static function setVisibility($video, $visibility) {
        $video->my->visibility = $visibility;
        // Make the video and its supporting objects private to ensure they don't appear in the pivot and search results.  [Jon Aquino 2006-07-31]
        self::updatePrivacy($video);
    }

    private static function updatePrivacy($video) {
        $video->isPrivate = XG_App::contentIsPrivate() || $video->my->visibility != 'all' || Video_VideoHelper::isAwaitingApproval($video);
        if ($video->my->videoAttachment) {
            $videoAttachment = Video_ContentHelper::findById('VideoAttachment', $video->my->videoAttachment);
            if ($videoAttachment->isPrivate != $video->isPrivate) {
                $videoAttachment->isPrivate = $video->isPrivate;
                $videoAttachment->save();
            }
        }
        if ($video->my->previewFrame) {
            $previewFrame = Video_ContentHelper::findById('VideoPreviewFrame', $video->my->previewFrame);
            if ($previewFrame->isPrivate != $video->isPrivate) {
                $previewFrame->isPrivate = $video->isPrivate;
                $previewFrame->save();
            }
        }
    }

    public static function setApproved($video, $approved) {
        $video->my->approved = $approved;
        self::updatePrivacy($video);
        // Invalidate the approval-link cache
        W_Controller::invalidateCache(XG_Cache::key('moderation', XN_Application::load(), W_Cache::current('W_Widget')));
    }

    public static function isAwaitingApproval($video) {
        W_Cache::getWidget('video')->includeFileOnce('/lib/helpers/Video_SecurityHelper.php');
        return Video_SecurityHelper::isApprovalRequired() && ($video->my->approved == 'N');
    }

    public static function completedVideosWithLocations($videos) {
        $videosWithLocation = array();
        foreach ($videos as $video) {
            // Check that status is complete (VID-455)  [Jon Aquino 2006-08-24]
            if ($video->my->conversionStatus != null && $video->my->conversionStatus != 'complete') { continue; }
            if ($video->my->lat && (mb_strlen($video->my->lat) > 0) &&
                $video->my->lng && (mb_strlen($video->my->lng) > 0)) {
                    $videosWithLocation[] = $video;
            }
        }
        return $videosWithLocation;
    }


    /**
     * Returns the address of a small picture of a video.
     *
     * @param $video XN_Content|W_Content  the Video
     * @param $thumbWidth integer  width in pixels
     * @param $thumbHeight integer  (optional) height in pixels
     */
    public static function thumbnailUrl($video, $thumbWidth, $thumbHeight = null) {
        $url = self::previewFrameUrl($video);
        if (! $url) { return xg_cdn(W_Cache::getWidget('video')->buildResourceUrl('gfx/placeholder.svg')); }
        return XG_HttpHelper::addParameters($url, array_filter(array('width' => $thumbWidth, 'height' => $thumbHeight, 'crop' => $thumbHeight ? "$thumbWidth:$thumbHeight" : null)));
    }

    /**
     * Populates the xg_video_videoCount field on the User object.
     *
     * @param $user XN_Content|W_Content  the User object to update
     * @param $save boolean  whether to save the User object
     */
    public static function updateVideoCount($user, $save = TRUE) {
        XG_App::includeFileOnce('/lib/XG_LockHelper.php');
        if (! XG_LockHelper::lock('update-video-count-' . $user->title, 0)) { return; }
        W_Cache::getWidget('video')->includeFileOnce('/lib/helpers/Video_UserHelper.php');
        $videoData = Video_VideoHelper::getSortedVideos(Video_UserHelper::createAnonymousProfile(), array('contributor' => $user->title), NULL , 0, 1);
        $user->my->set('xg_video_videoCount', $videoData['numVideos'], XN_Attribute::NUMBER);
        if ($save) { $user->save(); }
    }

}
