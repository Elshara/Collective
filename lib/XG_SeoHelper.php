<?php
/**
 * Tells search engines and social networks what a page is about.
 *
 * Pages about one object pass it to xg_header() in the option "about"; everything else follows from here:
 * the address, the preview picture and the description in the vocabulary of schema.org.
 */
class XG_SeoHelper {

    /** Types of objects that have a page of their own which search engines may list. */
    const TYPES = array('Topic', 'BlogPost', 'Photo', 'Album', 'Video', 'Event', 'Group', 'Note', 'Page', 'User');

    /** Number of comments that are included in the description of a page. */
    const MAX_COMMENTS = 20;

    /**
     * Describes the current page.
     *
     * @param $content XN_Content|W_Content  the object that the page shows
     * @param $options array  comments: the comments that the page shows; title: title of the page
     */
    public static function describe($content, $options = array()) {
        $method = 'describe' . $content->type;
        if (! method_exists(__CLASS__, $method)) { return; }
        $path = Collective_Routes::pathOf($content);
        $url = xg_origin() . $path;
        $text = Collective_Text::fromHtml((string) $content->description);
        $image = self::image($content);
        $tags = self::tags($content);
        $created = strtotime((string) $content->createdDate);
        $author = $content->type === 'User' ? null : self::person($content->contributorName);
        $facts = array(
            'path' => $path,
            'isPublic' => self::isPublic($content),
            'published' => $created,
            'modified' => max($created, self::modified($content)),
            'author' => $author ? $author['name'] : null,
            'tags' => $tags,
            'sections' => self::sections($content));
        if ($text !== '') { $facts['description'] = XG_MetatagHelper::excerpt($text); }
        if ($image) { $facts['image'] = $image; }
        $schema = array(
            'name' => (string) $content->title,
            'author' => $author,
            'datePublished' => gmdate('c', $created),
            'dateModified' => gmdate('c', $facts['modified']),
            'keywords' => $tags ? implode(', ', $tags) : null,
            'interactionStatistic' => array_values(array_filter(array(
                self::counter('ViewAction', $content->my->viewCount),
                self::counter('LikeAction', $content->my->favoritedCount),
                self::counter('CommentAction', self::commentCount($content))))));
        $facts['schema'] = self::$method($content, $schema, $text, $image, $url, $facts, $options);
        Collective_Seo::describe($facts);
    }

    // One function for each type. They return the object in the vocabulary of schema.org, and may change the facts about the page -----

    private static function describeTopic($content, $schema, $text, $image, $url, &$facts, $options) {
        unset($schema['name']);
        return array('@type' => 'DiscussionForumPosting', 'headline' => mb_substr((string) $content->title, 0, 110), 'text' => Collective_Text::excerpt($text, 5000),
                'image' => $image ? self::absolute($image['url']) : null, 'mainEntityOfPage' => $url) + self::comments($content, $options, $url) + $schema;
    }

    private static function describeBlogPost($content, $schema, $text, $image, $url, &$facts, $options) {
        unset($schema['name']);
        return array('@type' => 'BlogPosting', 'headline' => mb_substr((string) $content->title, 0, 110), 'description' => XG_MetatagHelper::excerpt($text), 'wordCount' => count(preg_split('/\s+/u', $text)),
                'image' => $image ? self::absolute($image['url']) : null, 'mainEntityOfPage' => $url, 'publisher' => array('@id' => xg_origin() . '/#organization')) + self::comments($content, $options, $url) + $schema;
    }

    private static function describePhoto($content, $schema, $text, $image, $url, &$facts, $options) {
        $name = $schema['author']['name'] ?? '';
        $location = trim((string) $content->my->location);
        return array('@type' => 'ImageObject', 'contentUrl' => self::absolute((string) $content->fileUrl('data')), 'thumbnailUrl' => $image ? self::absolute($image['url']) : null, 'caption' => $text,
                'width' => $image['width'] ?? null, 'height' => $image['height'] ?? null, 'uploadDate' => $schema['datePublished'], 'creator' => $schema['author'], 'creditText' => $name, 'copyrightNotice' => $name === '' ? null : "© $name",
                'contentLocation' => $location === '' ? null : array('@type' => 'Place', 'name' => $location)) + self::comments($content, $options, $url) + $schema;
    }

    private static function describeAlbum($content, $schema, $text, $image, $url, &$facts, $options) {
        $facts['openGraphType'] = 'website';
        return array('@type' => 'ImageGallery', 'description' => $text, 'image' => $image ? self::absolute($image['url']) : null) + $schema;
    }

    private static function describeVideo($content, $schema, $text, $image, $url, &$facts, $options) {
        $facts['openGraphType'] = 'video.other';
        $file = $embed = null;
        W_Cache::getWidget('video')->includeFileOnce('/lib/helpers/Video_VideoHelper.php');
        $player = Collective_Embed::fromCode((string) $content->my->embedCode);
        if ($player) {
            $embed = $player->source;
            $facts['video'] = array('url' => $embed, 'type' => 'text/html', 'width' => $player->width, 'height' => $player->height);
        } elseif ($content->my->videoAttachment) {
            $file = self::absolute((string) Video_VideoHelper::videoAttachmentUrl($content));
            $facts['video'] = array('url' => $file, 'type' => preg_match('/\.webm$/i', $file) ? 'video/webm' : 'video/mp4');
        }
        $seconds = (int) round($content->my->duration / 1000);
        $schema['name'] = (string) $content->title !== '' ? (string) $content->title : (string) ($options['title'] ?? '');
        return array('@type' => 'VideoObject', 'description' => $text !== '' ? $text : $schema['name'], 'thumbnailUrl' => $image ? self::absolute($image['url']) : null, 'uploadDate' => $schema['datePublished'],
                'duration' => $seconds ? 'PT' . intdiv($seconds, 60) . 'M' . ($seconds % 60) . 'S' : null, 'contentUrl' => $file, 'embedUrl' => $embed) + self::comments($content, $options, $url) + $schema;
    }

    private static function describeEvent($content, $schema, $text, $image, $url, &$facts, $options) {
        $address = array('@type' => 'PostalAddress', 'streetAddress' => (string) $content->my->street, 'addressLocality' => (string) $content->my->city);
        $place = (string) $content->my->location;
        $isOnline = (bool) preg_match('@^https?://\S+$@', $place);
        $organizer = trim((string) $content->my->organizedBy);
        unset($schema['author'], $schema['datePublished'], $schema['dateModified'], $schema['interactionStatistic']);
        return array('@type' => 'Event', 'description' => $text, 'image' => $image ? self::absolute($image['url']) : null,
                'startDate' => self::localTime($content->my->startDate), 'endDate' => $content->my->hideEndDate ? null : self::localTime($content->my->endDate),
                'eventStatus' => 'https://schema.org/EventScheduled', 'eventAttendanceMode' => 'https://schema.org/' . ($isOnline ? 'OnlineEventAttendanceMode' : 'OfflineEventAttendanceMode'),
                'location' => $isOnline ? array('@type' => 'VirtualLocation', 'url' => $place) : array('@type' => 'Place', 'name' => $place !== '' ? $place : $address['addressLocality'], 'address' => $address),
                'organizer' => $organizer === '' ? self::person($content->contributorName) : array('@type' => 'Organization', 'name' => $organizer, 'url' => (string) $content->my->website)) + $schema;
    }

    private static function describeGroup($content, $schema, $text, $image, $url, &$facts, $options) {
        $facts['openGraphType'] = 'website';
        unset($schema['author'], $schema['interactionStatistic'], $schema['dateModified'], $schema['datePublished']);
        return array('@type' => 'Organization', 'description' => $text, 'image' => $image ? self::absolute($image['url']) : null, 'foundingDate' => gmdate('Y-m-d', $facts['published']),
                'memberOf' => array('@id' => xg_origin() . '/#organization'),
                'interactionStatistic' => array_values(array_filter(array(self::counter('JoinAction', $content->my->memberCount))))) + $schema;
    }

    private static function describeNote($content, $schema, $text, $image, $url, &$facts, $options) {
        return self::article($content, $schema, $text, $image, $url);
    }

    private static function describePage($content, $schema, $text, $image, $url, &$facts, $options) {
        return self::article($content, $schema, $text, $image, $url) + self::comments($content, $options, $url);
    }

    private static function article($content, $schema, $text, $image, $url) {
        unset($schema['name']);
        return array('@type' => 'Article', 'headline' => mb_substr((string) $content->title, 0, 110), 'description' => XG_MetatagHelper::excerpt($text), 'image' => $image ? self::absolute($image['url']) : null,
                'mainEntityOfPage' => $url, 'publisher' => array('@id' => xg_origin() . '/#organization')) + $schema;
    }

    private static function describeUser($content, $schema, $text, $image, $url, &$facts, $options) {
        $facts['pageType'] = 'ProfilePage';
        $facts['openGraphType'] = 'profile';
        $person = self::person($content->title);
        $facts['description'] = XG_MetatagHelper::excerpt(xg_text('XS_PAGE_ON_Y', $person['name'], XN_Application::load()->name) . ($text === '' ? '' : ". $text"));
        return array('image' => $image ? self::absolute($image['url']) : null, 'description' => $text, 'memberOf' => array('@id' => xg_origin() . '/#organization')) + $person;
    }

    // Details ---------------------------------------------------------------------------------------

    /**
     * Returns whether everyone may see the object. It does not consider whether the network itself is private.
     *
     * @param $content XN_Content|W_Content
     * @return boolean
     */
    public static function isPublic($content) {
        $my = $content->my;
        // The objects of members are always private because of the personal data in them; their pages are not
        if (($content->isPrivate && $content->type !== 'User') || $my->excludeFromPublicSearch === 'Y') { return false; }
        if (in_array($my->approved, array('N'), true)) { return false; }
        if ($content->type !== 'Note' && ! in_array((string) $my->visibility, array('', 'all'), true)) { return false; }
        if ($my->groupId && ! self::groupIsPublic($my->groupId)) { return false; }
        switch ($content->type) {
            case 'BlogPost': return $my->publishStatus === 'publish' && (! $my->publishTime || strtotime((string) $my->publishTime) <= time());
            case 'Album': return $my->hidden !== 'Y';
            case 'Video': return $my->conversionStatus !== 'in progress' && $my->conversionStatus !== 'failed';
            case 'Event': return $my->privacy != 2; // Event::INVITED
            case 'Group': return $my->groupPrivacy !== 'private' && $my->deleted !== 'Y';
            case 'Note': return $my->visibility !== 'A'; // for administrators
            case 'User': return ! in_array((int) $my->memberStatus, array(XG_MembershipHelper::INVITED, XG_MembershipHelper::REQUESTED, XG_MembershipHelper::BANNED), true);
        }
        return true;
    }

    private static function groupIsPublic($id) {
        static $known = array();
        if (! isset($known[$id])) {
            $group = Collective_Content::load(array($id));
            $known[$id] = $group && self::isPublic($group[0]);
        }
        return $known[$id];
    }

    /** Returns when the contents that visitors see have last changed. Being looked at does not count. */
    public static function modified($content) {
        foreach (array('Topic' => 'lastEntryDate', 'Photo' => 'lastActivityOn', 'Video' => 'lastActivityOn', 'Group' => 'lastActivityOn') as $type => $name) {
            if ($content->type === $type) { return (int) strtotime((string) ($content->my->$name ?: $content->createdDate)); }
        }
        return (int) strtotime((string) (in_array($content->type, array('Note', 'Event', 'User'), true) ? $content->updatedDate : $content->createdDate));
    }

    /**
     * Returns the picture that stands for the object.
     *
     * @return array|null  url, width, height, alt
     */
    public static function image($content) {
        $picture = null;
        switch ($content->type) {
            case 'Photo': $picture = $content; break;
            case 'Album': $picture = self::load($content->my->coverPhotoId); break;
            case 'Video': $picture = self::load($content->my->previewFrame); break;
            case 'Event': $picture = $content->my->photoUrl ? null : self::load($content->my->photoId); break;
            case 'Group': $picture = $content->my->iconUrl ? null : self::load($content->my->iconId); break;
            case 'User': $picture = $content->my->thumbnailUrl ? null : self::load($content->my->thumbnailId); break;
        }
        $address = null;
        if ($picture && ($picture->type !== 'Photo' || self::isPublic($picture))) {
            $address = (string) $picture->fileUrl('data');
        } else {
            foreach (array('previewFrameUrl', 'photoUrl', 'iconUrl', 'thumbnailUrl') as $name) {
                if ($content->my->$name) { $address = (string) $content->my->$name; break; }
            }
        }
        $title = trim((string) $content->title);
        $alt = $content->type === 'User' ? self::person($content->title)['name'] : $title;
        if (! $address) {
            // The first picture in the text that is not just an icon
            if (! preg_match_all('@<img\b[^>]*?\bsrc=["\']([^"\'\s]+)["\'][^>]*>@i', (string) $content->description, $matches, PREG_SET_ORDER)) { return null; }
            foreach ($matches as $match) {
                if (preg_match('@\b(?:width|height)=["\']?(\d+)@i', $match[0], $size) && $size[1] < 100) { continue; }
                $address = html_entity_decode($match[1], ENT_QUOTES, 'UTF-8');
                break;
            }
            if (! $address) { return null; }
        }
        // Social networks do not accept very large files
        $isOwnPicture = preg_match('@/files/[\w-]{2}/[\w-]{20,64}/@', $address);
        $dimensions = $picture ? $picture->imageDimensions('data') : null;
        if ($isOwnPicture) {
            $address = strtok($address, '?');
            if ($content->type === 'User' || $content->type === 'Group') { return array('url' => $address . '?width=512&height=512&crop=1%3A1', 'width' => 512, 'height' => 512, 'alt' => $alt, 'isSmall' => true); }
            if ($dimensions && $dimensions[0] > 1200) { $dimensions = array(1200, (int) round($dimensions[1] * 1200 / $dimensions[0])); }
            $address .= '?width=1200';
        }
        if (! $isOwnPicture && ! preg_match('@^(?:https?:)?/@', $address)) { return null; }
        return array('url' => $address, 'width' => ($dimensions[0] ?? 0) ?: null, 'height' => ($dimensions[1] ?? 0) ?: null, 'alt' => $alt);
    }

    private static function load($id) {
        if (! $id) { return null; }
        $found = Collective_Content::load(array($id));
        return $found ? $found[0] : null;
    }

    /** Returns the lists that the object belongs to, for the trail of links in search results: array(array(name, path), ...) */
    private static function sections($content) {
        $sections = array();
        if ($content->my->groupId && ($group = self::load($content->my->groupId))) {
            $sections[] = array(xg_text('GROUPS'), '/groups');
            $sections[] = array($group->title, Collective_Routes::pathOf($group));
        }
        $base = $sections ? $sections[1][1] : '';
        $directory = (string) $content->my->mozzle;
        $widget = $directory !== '' && W_Cache::hasWidget($directory) ? W_Cache::getWidget($directory) : null;
        switch ($content->type) {
            case 'Topic':
                $sections[] = array(xg_text('FORUM'), "$base/forum");
                if ($content->my->categoryId && ($category = self::load($content->my->categoryId))) { $sections[] = array($category->title, '/forum/topic/listForCategory?categoryId=' . $category->id); }
                break;
            case 'BlogPost': $sections[] = array(xg_text('BLOGS'), '/profiles/blog/list'); break;
            case 'Photo': $sections[] = array(xg_text('PHOTOS'), '/photo'); break;
            case 'Album': $sections[] = array(xg_text('PHOTOS'), '/photo'); break;
            case 'Video': $sections[] = array(xg_text('VIDEOS'), '/video'); break;
            case 'Event': $sections[] = array(xg_text('EVENTS'), '/events'); break;
            case 'Group': $sections[] = array(xg_text('GROUPS'), '/groups'); break;
            case 'Note': $sections[] = array(xg_text('NOTES'), '/notes'); break;
            case 'Page': $sections[] = array($widget ? $widget->title : xg_text('PAGES'), "/$directory"); break;
            case 'User': $sections[] = array(xg_text('MEMBERS'), '/profiles/friend/list'); break;
        }
        return $sections;
    }

    /** Returns a member in the vocabulary of schema.org. */
    private static function person($screenName) {
        $profile = XG_Cache::profiles($screenName);
        if (! $profile) { return null; }
        return array('@type' => 'Person', 'name' => xg_username($profile), 'url' => xg_origin() . Collective_Routes::shortenOne('/xn/detail/u_' . $screenName));
    }

    /** Returns the comments that the page shows, and how many there are. */
    private static function comments($content, $options, $url) {
        $count = self::commentCount($content);
        $comments = array();
        foreach (array_slice((array) ($options['comments'] ?? array()), 0, self::MAX_COMMENTS) as $comment) {
            $text = Collective_Text::fromHtml((string) $comment->description);
            if ($text === '' || $comment->my->approved === 'N') { continue; }
            $comments[] = array('@type' => 'Comment', 'text' => Collective_Text::excerpt($text, 1000), 'datePublished' => gmdate('c', strtotime((string) $comment->createdDate)), 'author' => self::person($comment->contributorName));
        }
        return array('commentCount' => $count === null ? null : (int) $count, 'comment' => $comments);
    }

    private static function commentCount($content) {
        $directory = (string) $content->my->mozzle;
        return $directory === '' ? null : $content->my->{'xg_' . $directory . '_commentCount'};
    }

    private static function counter($action, $number) {
        return $number > 0 ? array('@type' => 'InteractionCounter', 'interactionType' => "https://schema.org/$action", 'userInteractionCount' => (int) $number) : null;
    }

    /** @return string[] */
    private static function tags($content) {
        XG_App::includeFileOnce('/lib/XG_TagHelper.php');
        return $content->my->topTags ? array_values(array_filter(array_map('trim', (array) XN_Tag::parseTagString((string) $content->my->topTags)), 'strlen')) : array();
    }

    private static function localTime($text) {
        if (! preg_match('/^\d{4}-\d\d-\d\d(?: \d\d:\d\d)?/', (string) $text, $match)) { return null; }
        return (new DateTime($match[0], xg_timezone()))->format('c');
    }

    private static function absolute($url) {
        return strncmp($url, '/', 1) === 0 && strncmp($url, '//', 2) !== 0 ? xg_origin() . $url : $url;
    }
}
