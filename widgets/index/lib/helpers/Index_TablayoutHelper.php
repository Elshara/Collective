<?php

/**
 * Useful functions for working with navigation tabs.
 */
class Index_TablayoutHelper {

    /** tab implementation constants */
    const MAX_TABS = 14;
    const MAX_SUBTABS_PER_TAB = 10;
    const MAX_TABNAME_LENGTH = 30;

    public static $fixedTabsTop = array('main', 'invite', 'profile');
    public static $fixedTabsBottom = array('manage');

    /** Widget instance name for new pages. */
    const NEW_PAGE_INSTANCE = 'page';

    /** Returns whether a tab always stays at its place, because every network needs it. */
    public static function isFixed($tabKey) {
        return in_array($tabKey, array_merge(self::$fixedTabsTop, self::$fixedTabsBottom), true);
    }

    /** Returns the address for a tab: a page of the network (/groups), or a page of another website. Nothing else, e.g., no scripts. */
    public static function cleanUrl($url) {
        $url = trim((string) $url);
        if ($url === '' || $url[0] === '/' || $url[0] === '#') { return $url; }
        if (preg_match('@^(https?://|mailto:)@i', $url)) { return strpos($url, xg_origin() . '/') === 0 ? substr($url, strlen(xg_origin())) : $url; }
        return preg_match('@^[\w-]+(\.[\w-]+)+([/?#]|$)@u', $url) ? "https://$url" : (strpos($url, ':') === false ? "/$url" : '');
    }

    /** Singleton instance of this helper. */
    protected static $instance = NULL;

    /**
     * Returns the singleton instance of this helper.
     *
     * @return Index_TablayoutHelper  the singleton
     */
    public static function instance() {
        if (is_null(self::$instance)) { self::$instance = new Index_TablayoutHelper(); }
        return self::$instance;
    }

    /**
     * Format a navigation link for display
     *
     * @param       $tab        array       TabLayout Tab array
     * @param       $isCurrent  boolean     does the tab lead to the current page?
     * @return                  string      HTML of the link
     */
    public static function formatTabAnchor($tab, $isCurrent = false){
        $url = (string) $tab['url'];
        $anchor = $url === '' ? '<a tabindex="0"' : '<a href="' . xnhtmlentities($url) . '"';
        if ($tab['windowTarget']) { $anchor .= ' target="' . xnhtmlentities($tab['windowTarget']) . '" rel="noopener"'; }
        if ($isCurrent) { $anchor .= ' aria-current="page"'; }
        return $anchor . '>' . xnhtmlentities($tab['label']) . '</a>';
    }

    /**
     * Creates a Page within the "page" widget instance.
     *
     * @return string  the id of the newly created page
     */
    public function createPage($title) { // Instance method rather than static, for easier unit testing [Jon Aquino 2008-08-30]
        $page = $this->createPageProper($title);
        $page->save();
        return $page->id;
    }

    /**
     * Creates a Page within the "page" widget instance.
     *
     * @return Page  the unsaved page object
     */
    protected function createPageProper($title) { // Instance method rather than static, for easier unit testing [Jon Aquino 2008-08-30]
        $page = Page::create(Page::cleanTitle($title), '');
        $page->my->mozzle = self::NEW_PAGE_INSTANCE;
        return $page;
    }

    /**
     * Removes all tabs that reference the specified page id
     *
     * @param pageId string  the page id to search for
     */
    public static function removeTabsByPageId($pageId) {
        XG_App::includeFileOnce('/lib/XG_TabLayout.php');
        $layout = XG_TabLayout::loadOrCreate(false);
        if ($layout) {
            $numRemoved = 0;
            foreach ($layout->getTabsByPageId($pageId) as $tab) {
                // remove associated sub-tabs as well (BAZ-9506) [ywh 2008-09-01]
                $layout->removeTab($tab->tabKey, true);
                $numRemoved++;
            }
            if ($numRemoved > 0) {
                $layout->save();
            }
        }
    }

}
