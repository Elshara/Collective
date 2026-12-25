<?php
XG_App::includeFileOnce('/lib/XG_TabLayout.php');
W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_TablayoutHelper.php');
W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_ManageHelper.php');

/** Arranges the tabs, i.e., the menu of the network. */
class Index_TablayoutController extends W_Controller {

    protected function _before() {
        XG_SecurityHelper::redirectIfNotAdmin();
    }

    public function action_index() {
        $this->redirectTo('edit');
    }

    /**
     * Shows and saves the form.
     *
     * Expected POST variables:
     *     tabs - the tabs, in their order: arrays of tabKey (empty for a new one), label, url, visibility, windowTarget, isSubTab,
     *            createPage: whether to create a page for the tab, and tabPageId: the page that has been created for it
     *     remove - index of the tab that is to be removed
     *     move - index of the tab that is to change places with its neighbor, and the direction, e.g., 4:-1 (without scripts)
     */
    public function action_edit() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $tabs = array_filter((array) ($_POST['tabs'] ?? array()), 'is_array');
            unset($tabs[(string) ($_POST['remove'] ?? '')]);
            if (preg_match('/^(\w+):(-?1)$/', (string) ($_POST['move'] ?? ''), $match)) { $tabs = self::move($tabs, $match[1], (int) $match[2]); }
            $layout = XG_TabLayout::loadOrCreate();
            $layout->updateFromArray(array_map(array($this, 'check'), array_values($tabs)))->save();
            NF_Controller::invalidateCache(NF::INVALIDATE_ALL);
            $this->redirectTo('edit', 'tablayout', array('saved' => 1));
            return;
        }
        $this->tabs = XG_TabLayout::loadOrCreate()->getTabs();
    }

    /** Checks the data of a tab. Of the tabs that every network has, only the label can be changed. */
    private function check($data) {
        $tab = array('tabKey' => preg_match('/^[\w-]{1,40}$/', $data['tabKey'] ?? '') ? $data['tabKey'] : '',
                'label' => mb_substr(trim(strip_tags($data['label'] ?? '')), 0, Index_TablayoutHelper::MAX_TABNAME_LENGTH),
                'url' => Index_TablayoutHelper::cleanUrl($data['url'] ?? ''),
                'visibility' => in_array($data['visibility'] ?? '', array('all', 'member', 'admin'), true) ? $data['visibility'] : XG_Tab::TAB_VISIBILITY_ALL,
                'windowTarget' => empty($data['windowTarget']) ? '' : '_blank',
                'isSubTab' => ! empty($data['isSubTab']),
                'tabPageId' => (string) ($data['tabPageId'] ?? ''));
        $existingTab = XG_TabLayout::loadOrCreate()->getTab($tab['tabKey']);
        if ($existingTab && Index_TablayoutHelper::isFixed($tab['tabKey'])) {
            return array('label' => $tab['label'] === '' ? $existingTab->label : $tab['label']) + $existingTab->toArray();
        }
        if ($tab['label'] !== '' && ! empty($data['createPage'])) {
            $tab['tabPageId'] = Index_TablayoutHelper::instance()->createPage($tab['label']);
            $tab['url'] = xg_relative_url(W_Cache::getWidget(Index_TablayoutHelper::NEW_PAGE_INSTANCE)->buildUrl('page', 'show', array('id' => $tab['tabPageId'])));
        }
        return $tab;
    }

    /** Exchanges a tab with the next or the previous one. */
    private static function move($tabs, $key, $direction) {
        $keys = array_map('strval', array_keys($tabs));
        $i = array_search((string) $key, $keys, true);
        if ($i === false || ! isset($keys[$i + $direction])) { return $tabs; }
        list($keys[$i], $keys[$i + $direction]) = array($keys[$i + $direction], $keys[$i]);
        $sorted = array();
        foreach ($keys as $key) { $sorted[$key] = $tabs[$key]; }
        return $sorted;
    }

    /** Restores the tabs of the features that are switched on. */
    public function action_reset() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            XG_TabLayout::createDefaultLayoutObject()->save();
            NF_Controller::invalidateCache(NF::INVALIDATE_ALL);
        }
        $this->redirectTo('edit', 'tablayout', array('saved' => 1));
    }
}
