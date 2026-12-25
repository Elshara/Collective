<?php
XG_App::includeFileOnce('/lib/XG_ModuleHelper.php');
XG_App::includeFileOnce('/lib/XG_Layout.php');
XG_App::includeFileOnce('/lib/XG_LayoutHelper.php');
XG_App::includeFileOnce('/lib/XG_LayoutEditHelper.php');

/**
 * Switches features on and off, and arranges the modules of the main page.
 */
class Index_FeatureHelper {

    /** Places on the main page: name => (width of the column, path of the column in the layout, key of the column in XG_LayoutEditHelper::determineNewLayout()) */
    private static $places = array(
        'left' => array(1, '/layout/colgroup/column/colgroup/column[1]', 'col1'),
        'center' => array(2, '/layout/colgroup/column/colgroup/column[2]', 'col2'),
        'everywhere' => array(1, '/layout/colgroup/column[2]', 'sidebar'),
        'right' => array(1, '/layout/colgroup/column[2]', 'col3'));

    /** Icons of the modules; see xg_icon() */
    private static $icons = array('activity' => 'activity', 'forum' => 'forum', 'photo' => 'image', 'video' => 'video', 'music' => 'music', 'profiles' => 'pencil', 'events' => 'calendar',
            'groups' => 'people', 'notes' => 'document', 'html' => 'text', 'feed' => 'rss', '_members' => 'people', '_description' => 'info', '_you' => 'lock', '_createdBy' => 'info', '_badges' => 'badge');

    /** Features that do not work without the servers of Ning */
    private static $unavailable = array('chat', 'opensocial');

    /**
     * Returns the features that can be switched on and off.
     *
     * @return array  name of the widget => array(title, about, icon, isEnabled)
     */
    public static function features() {
        $features = array();
        foreach (XG_LayoutEditHelper::getEmbedList('homepage') as $key => $embed) {
            $widget = XG_ModuleHelper::getAllModules()[$key] ?? null;
            if (! $widget || ! $widget->config['isFirstOrderFeature'] || in_array($key, self::$unavailable)) { continue; }
            $features[$key] = array('title' => $embed['title'], 'about' => $embed['about'], 'icon' => self::$icons[$widget->root] ?? 'plus', 'isEnabled' => self::isEnabled($key));
        }
        return $features;
    }

    /** Returns whether a feature is switched on. */
    public static function isEnabled($widgetName) {
        // The profile pages, to which the blogs belong, are always there
        if ($widgetName === 'profiles') { return W_Cache::getWidget('profiles')->config['showBlogsTab'] == 1; }
        return (bool) XG_ModuleHelper::getModule($widgetName);
    }

    /**
     * Switches features on and off.
     *
     * @param $features array  name of the widget => Y or N
     */
    public static function setFeatures($features) {
        $added = $removed = array();
        foreach (self::features() as $name => $feature) {
            $isWanted = ($features[$name] ?? null) === 'Y';
            if (! isset($features[$name]) || $isWanted === $feature['isEnabled']) { continue; }
            $widget = W_Cache::getWidget($name);
            if ($name === 'profiles') {
                $widget->config['showBlogsTab'] = $isWanted ? 1 : 0;
                self::updateBlogsTab($isWanted);
            } elseif ($isWanted) {
                $added[] = $name;
            } else {
                $removed[] = $name;
            }
            $widget->privateConfig['isEnabled'] = $name === 'profiles' || $isWanted ? 1 : 0;
            $widget->saveConfig();
            if ($isWanted && XG_App::appIsLaunched()) {
                XG_App::includeFileOnce('/lib/XG_ActivityHelper.php');
                XG_ActivityHelper::logActivityIfEnabled(XG_ActivityHelper::CATEGORY_NETWORK, XG_ActivityHelper::SUBCATEGORY_MESSAGE_NEW_FEATURE, null, null, null, $name);
            }
        }
        self::fireEvents($removed, $added);
    }

    /** Adds the tab of the blogs to the navigation, or removes it. */
    private static function updateBlogsTab($isWanted) {
        XG_App::includeFileOnce('/lib/XG_TabLayout.php');
        $tabs = XG_TabLayout::loadOrCreate(false);
        if (! $tabs || $isWanted === $tabs->hasTab('blogs')) { return; }
        if ($isWanted) {
            $tabs->insertTabBefore('manage', 'blogs', W_Cache::getWidget('profiles')->buildUrl('blog', 'list'), xg_text('BLOGS_TAB_TEXT'))->save();
        } else {
            $tabs->removeTab('blogs', true)->save();
        }
    }

    /**
     * Fires feature/add/after and feature/remove/after events.
     *
     * @param $initialWidgetNames array  names of the widgets before a change
     * @param $finalWidgetNames array  names of the widgets after a change
     */
    public static function fireEvents($initialWidgetNames, $finalWidgetNames, $addEventName = 'feature/add/after', $removeEventName = 'feature/remove/after') {
        XG_App::includeFileOnce('/lib/XG_TabLayout.php'); // XG_TabLayout listens for these events [Jon Aquino 2008-08-28]
        $changes = array($addEventName => array_diff((array) $finalWidgetNames, (array) $initialWidgetNames), $removeEventName => array_diff((array) $initialWidgetNames, (array) $finalWidgetNames));
        foreach ($changes as $eventName => $widgetNames) {
            foreach ($widgetNames as $widgetName) {
                // What the feature creates, e.g., its first page, belongs to its own widget
                W_Cache::push(W_Cache::getWidget($widgetName));
                try { XN_Event::fire($eventName, array($widgetName)); } finally { W_Cache::pop(); }
            }
        }
    }

    // Main page --------------------------------------------------------------------------------------

    /**
     * Returns the modules of the main page.
     *
     * @return array  place (left, center, everywhere, right, none) => list of array(key, id: empty for one that is not
     *         on the page, title, about, icon, feature: name of the widget that can be switched off, places: where it fits,
     *         isRepeatable, isFixed)
     */
    public static function modules() {
        $embeds = XG_LayoutEditHelper::getEmbedList('homepage');
        $modules = array('left' => array(), 'center' => array(), 'everywhere' => array(), 'right' => array(), 'none' => array());
        $layout = XG_Layout::load('index');
        $isUsed = array();
        foreach (self::$places as $place => list(, $path)) {
            foreach ($layout->query("$path/module") as $element) {
                if (($place === 'everywhere') !== ($element->getAttribute('sitewide') == '1') && ($place === 'everywhere' || $place === 'right')) { continue; }
                $key = XG_LayoutEditHelper::getEmbedKey('homepage', $element->getAttribute('widgetName'), $element->getAttribute('action'));
                if (! $key || in_array($key, self::$unavailable)) { continue; }
                $modules[$place][] = self::describe($key, $embeds[$key], $element->getAttribute('embedInstanceId'));
                $isUsed[$key] = true;
            }
        }
        foreach ($embeds as $key => $embed) {
            if (in_array($key, self::$unavailable) || (isset($isUsed[$key]) && $embed['embedLimit'] == 1)) { continue; }
            $modules['none'][] = self::describe($key, $embed, '');
        }
        return $modules;
    }

    private static function describe($key, $embed, $id) {
        $places = array();
        foreach (self::$places as $place => list($width)) {
            if (strpos($embed['widthOption'], (string) $width) !== false) { $places[] = $place; }
        }
        return array('key' => $key, 'id' => $id, 'title' => $embed['title'], 'about' => $embed['about'], 'icon' => self::$icons[$key] ?? self::$icons[$embed['widgetName']] ?? 'plus',
                'feature' => $key[0] === '_' ? '' : $key, 'places' => $places, 'isRepeatable' => $embed['embedLimit'] != 1, 'isFixed' => (bool) $embed['fixed']);
    }

    /**
     * Saves the arrangement of the main page.
     *
     * @param $items array  the modules, from top to bottom: "key:id"
     * @param $places array  the place of each of them; see modules()
     * @param $iteration integer  number of the layout to which the changes were made
     * @return boolean  whether the arrangement was accepted; not if someone else has changed it in the meantime
     */
    public static function saveModules($items, $places, $iteration) {
        $known = array();
        foreach (self::modules() as $modules) {
            foreach ($modules as $module) { $known[$module['key'] . ':' . $module['id']] = $module; }
        }
        $columns = array('col1' => array(), 'col2' => array(), 'col3' => array(), 'sidebar' => array(), 'iteration' => (int) $iteration);
        foreach ($items as $i => $item) {
            $module = $known[$item] ?? null;
            $place = $places[$i] ?? 'none';
            if ($module && $module['isFixed'] && $place === 'none') { $place = 'everywhere'; }
            if (! $module || $place === 'none' || ! in_array($place, $module['places'])) { continue; }
            $columns[self::$places[$place][2]][] = array('xg_embed_key' => $module['key'], 'xg_embed_instance_id' => $module['id'] === '' ? null : $module['id']);
        }
        $layout = XG_Layout::load('index');
        // The box that welcomes the owner is not in the list; it stays as it is
        $welcome = $layout->query("//module[@action='embed2welcome']/visible")->item(0);
        list(, $layout) = XG_LayoutEditHelper::determineNewLayout($layout, json_encode($columns));
        $isAccepted = XG_Layout::getIteration($layout->getLayout()) == $iteration + 1;
        if ($isAccepted) { $layout->setEmbedInstanceProperty('visible', $welcome && $welcome->nodeValue ? '1' : '0', XG_LayoutHelper::addWelcomeBoxIfNecessary($layout)); }
        $layout->save();
        return $isAccepted;
    }

    /** Returns the number of the current layout; it changes with each arrangement. */
    public static function iteration() {
        return XG_Layout::getIteration(XG_Layout::load('index')->getLayout());
    }
}
