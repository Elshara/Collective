<?php

/**
 * Chooses the photos of slideshows, and the addresses of the pages that show them.
 *
 * A set of photos is one of these: all, popular, promoted, owner (by the owner of the network), album_[ID],
 * for_contributor, favorites (the last two with a screen name), friends, tag_[tag].
 */
class Photo_SlideshowHelper {

    /** The largest number of photos in a slideshow. */
    const MAX_PHOTOS = 100;

    /**
     * Returns the address of the page with a large slideshow.
     *
     * @param $photoSet string  see above
     * @param $contributorName string  screen name, for the sets for_contributor and favorites
     * @param $sort string  alias of a sorting order (optional)
     */
    public static function url($photoSet, $contributorName = null, $sort = null) {
        return W_Cache::getWidget('photo')->buildUrl('photo', 'slideshow', array_filter(array('photoSet' => $photoSet, 'screenName' => $contributorName, 'sort' => $sort), 'mb_strlen'));
    }

    /**
     * Returns the photos of a slideshow that the current person may see.
     *
     * @param $photoSet string  see above
     * @param $contributorName string  screen name, for the sets for_contributor and favorites
     * @param $options array  sort - alias of a sorting order; random - whether to shuffle the photos; limit
     * @return array  Photo objects
     */
    public static function photos($photoSet, $contributorName = null, $options = array()) {
        $widget = W_Cache::getWidget('photo');
        foreach (array('Photo_PhotoHelper', 'Photo_AlbumHelper', 'Photo_ContentHelper', 'Photo_UserHelper', 'Photo_SecurityHelper') as $helper) { $widget->includeFileOnce('/lib/helpers/' . $helper . '.php'); }
        $profile = XN_Profile::current();
        $limit = min(self::MAX_PHOTOS, $options['limit'] ?? self::MAX_PHOTOS);
        $random = ! empty($options['random']);
        $sorts = Photo_PhotoHelper::getKnownSortingOrders();
        $sort = $random ? Photo_PhotoHelper::getRandomSortingOrder() : ($sorts[$options['sort'] ?? ''] ?? Photo_PhotoHelper::getMostRecentSortingOrder());
        $photoSet = (string) $photoSet;
        $filters = array();
        if ($photoSet == 'promoted') { return array_values(Photo_PhotoHelper::getPromotedPhotos($limit, $random ? $sort : null)); }
        if ($photoSet == 'popular') { $sort = $random ? $sort : Photo_PhotoHelper::getMostPopularSortingOrder(); }
        if ($photoSet == 'owner') { $filters['contributor'] = XN_Application::load()->ownerName; }
        if ($photoSet == 'for_contributor') { $filters['contributor'] = $contributorName; }
        if ($photoSet == 'friends') { $filters['friends'] = true; }
        if (mb_substr($photoSet, 0, 4) == 'tag_') { $filters['tag'] = mb_substr($photoSet, 4); }
        if ($photoSet == 'for_contributor' && ! mb_strlen((string) $contributorName)) { return array(); }
        $ids = null;
        if ($photoSet == 'favorites') {
            $user = User::load($contributorName);
            $ids = $user ? Photo_ContentHelper::ids(Photo_UserHelper::load($contributorName), Photo_UserHelper::attributeName('favorites')) : array();
        } elseif (mb_substr($photoSet, 0, 6) == 'album_') {
            try { $album = Photo_AlbumHelper::load(mb_substr($photoSet, 6)); } catch (Exception $e) { $album = null; }
            $ids = $album && ! self::isHidden($album) ? Photo_ContentHelper::ids($album, 'photos') : array();
        }
        if (! is_null($ids)) {
            $ids = array_values(array_filter((array) $ids));
            if ($random) { shuffle($ids); }
            $ids = array_slice($ids, 0, $limit);
            if (! $ids) { return array(); }
            $data = Photo_PhotoHelper::getSpecificPhotos($profile, $ids, null, 0, $limit);
            Photo_ContentHelper::sortByAttribute($data['photos'], $ids);
        } else {
            $data = Photo_PhotoHelper::getSortedPhotos($profile, $filters, $sort, 0, $limit);
        }
        return array_values($data['photos']);
    }

    /** Whether the current person may not see an album. */
    private static function isHidden($album) {
        return $album->my->hidden == 'Y' && $album->contributorName != XN_Profile::current()->screenName && ! XG_SecurityHelper::userIsAdmin();
    }

    /**
     * Returns the title of a slideshow, and the page with the same photos.
     *
     * @return array  title and address
     */
    public static function titleAndUrl($photoSet, $contributorName = null) {
        $widget = W_Cache::getWidget('photo');
        $photoSet = (string) $photoSet;
        $isOwn = $contributorName && $contributorName == XN_Profile::current()->screenName;
        if (mb_substr($photoSet, 0, 6) == 'album_') {
            try {
                $album = Photo_AlbumHelper::load(mb_substr($photoSet, 6));
                if ($album && ! self::isHidden($album)) { return array($album->title, $widget->buildUrl('album', 'show', array('id' => $album->id))); }
            } catch (Exception $e) { /* it has been deleted */ }
        }
        if (mb_substr($photoSet, 0, 4) == 'tag_') { return array(xg_text('ALL_PHOTOS_TAGGED_X', mb_substr($photoSet, 4)), $widget->buildUrl('photo', 'listTagged', array('tag' => mb_substr($photoSet, 4)))); }
        switch ($photoSet) {
            case 'owner': $contributorName = XN_Application::load()->ownerName; // continue with the next case
            case 'for_contributor': return array($isOwn ? xg_text('MY_PHOTOS') : xg_text('XS_PHOTOS', xg_username($contributorName)), $widget->buildUrl('photo', 'listForContributor', array('screenName' => $contributorName)));
            case 'favorites': return array($isOwn ? xg_text('MY_FAVORITES') : xg_text('XS_FAVORITES', xg_username($contributorName)), $widget->buildUrl('photo', 'listFavorites', array('screenName' => $contributorName)));
            case 'friends': return array(xg_text('MY_FRIENDS_PHOTOS'), $widget->buildUrl('photo', 'listFriends'));
            case 'popular': return array(xg_text('POPULAR_PHOTOS'), $widget->buildUrl('photo', 'index', array('sort' => 'mostPopular')));
            case 'promoted': return array(xg_text('FEATURED_PHOTOS'), $widget->buildUrl('photo', 'listFeatured'));
            default: return array(xg_text('ALL_PHOTOS'), $widget->buildUrl('photo', 'index'));
        }
    }

}
