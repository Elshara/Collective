<?php

/**
 * Arranges the boxes of a member's profile page.
 */
class Profiles_LayoutHelper {

    /** Places on the page: name => (path of the column in the layout, its key in XG_LayoutEditHelper::determineNewLayout()) */
    const PLACES = array(
        'left' => array('/layout/colgroup/column/colgroup/column[1]', 'col1'),
        'center' => array('/layout/colgroup/column/colgroup/column[2]', 'col2'));

    /** The boxes that can be moved: key => (text, icon) */
    const BOXES = array('music' => array('MUSIC', 'music'), 'groups' => array('GROUPS', 'people'), 'forum' => array('DISCUSSIONS', 'forum'), 'events' => array('EVENTS', 'calendar'),
            'feed' => array('RSS', 'rss'), 'activity' => array('LATEST_ACTIVITY', 'activity'), '_profileqa' => array('PROFILE_INFORMATION', 'question'), 'html' => array('TEXT_BOX', 'text'),
            'photo' => array('PHOTOS', 'image'), 'video' => array('VIDEOS', 'video'), '_blogposts' => array('BLOG_POSTS', 'pencil'), '_chatterwall' => array('COMMENT_WALL', 'comment'));

    /**
     * Returns the boxes that the member can move. Those of features that the network does not have are missing.
     *
     * @param $screenName string  username of the member
     * @return array  place => list of boxes for XG_ArrangeHelper::place()
     */
    public static function boxes($screenName) {
        $boxes = array('left' => array(), 'center' => array());
        $layout = XG_Layout::load($screenName, 'profiles');
        $disabled = XG_ModuleHelper::getDisabledModules();
        $isKnown = array();
        foreach (self::PLACES as $place => list($path)) {
            foreach ($layout->query("$path/module") as $element) {
                $widgetName = $element->getAttribute('widgetName');
                $key = XG_LayoutEditHelper::getEmbedKey('profiles', $widgetName, $element->getAttribute('action'));
                if (! isset(self::BOXES[$key]) || isset($disabled[$widgetName]) || isset($isKnown[$key])) { continue; }
                $isKnown[$key] = true;
                $boxes[$place][] = array('key' => $key, 'id' => $element->getAttribute('embedInstanceId'), 'title' => xg_text(self::BOXES[$key][0]), 'icon' => self::BOXES[$key][1],
                        'about' => '', 'places' => array('left', 'center'), 'feature' => '', 'isRepeatable' => false, 'isFixed' => true);
            }
        }
        return $boxes;
    }

    /**
     * Saves the arrangement of a member's profile page. Boxes that are not mentioned keep their usual place.
     *
     * @param $screenName string  username of the member
     * @param $items array  the boxes, from top to bottom: "key:id"
     * @param $places array  the place of each of them: left or center
     * @param $iteration integer  number of the layout to which the changes were made
     * @return boolean  whether the arrangement was accepted; not if it has been changed in the meantime
     */
    public static function save($screenName, $items, $places, $iteration) {
        $known = array();
        foreach (self::boxes($screenName) as $boxes) {
            foreach ($boxes as $box) { $known[$box['key'] . ':' . $box['id']] = $box; }
        }
        $columns = array('col1' => array(), 'col2' => array(), 'iteration' => (int) $iteration);
        foreach ($items as $i => $item) {
            if (! isset($known[$item], self::PLACES[$places[$i] ?? ''])) { continue; }
            $columns[self::PLACES[$places[$i]][1]][] = array('xg_embed_key' => $known[$item]['key'], 'xg_embed_instance_id' => $known[$item]['id']);
            unset($known[$item]); // each box is there only once
        }
        if ($iteration != self::iteration($screenName)) { return false; }
        list(, $layout) = XG_LayoutEditHelper::determineNewLayout(XG_Layout::load($screenName, 'profiles'), json_encode($columns));
        $layout->save();
        return XG_Layout::getIteration($layout->getLayout()) == $iteration + 1;
    }

    /** Returns the number of the present arrangement; it changes with every change. */
    public static function iteration($screenName) {
        return (int) XG_Layout::getIteration(XG_Layout::load($screenName, 'profiles')->getLayout());
    }
}
