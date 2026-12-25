<?php
class Activity_LogController extends XG_BrowserAwareController {

    protected function _before() {
        XG_App::includeFileOnce('/lib/XG_ActivityHelper.php');
    }

    public function action_overridePrivacy($action) {
        return ($action == 'list' && $_GET['fmt'] == 'rss');
    }

    /** Deletes entries of the latest activity. Members can delete what is said about them, administrators everything. */
    public function action_remove() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirectTo('list');
            return;
        }
        $ids = array_slice(array_filter(explode(',', (string) $_REQUEST['idList'])), 0, 100);
        $log = $ids ? XG_ActivityHelper::getUserActivityLog(null, 0, 100, $ids) : array('items' => array());
        foreach ($log['items'] as $item) {
            if (Activity_LogHelper::canDelete($item)) { XN_Content::delete($item); }
        }
        XG_ActivityHelper::invalidateCache();
    }
    /**
     * Shows the latest activity of everybody or of one member: a page, a feed (fmt=rss) or data for other programs (fmt=json).
     *
     * Expected GET variables:
     *     screenName - the member, or empty for everybody
     *     page - the number of the page, starting with 1
     *     begin, end - the entries for a feed
     */
    public function action_list() {
        $this->_widget->includeFileOnce('/lib/helpers/Activity_LogHelper.php');
        $screenName = is_string($_GET['screenName'] ?? null) && $_GET['screenName'] !== '' ? $_GET['screenName'] : null;
        $this->profile = $screenName ? XG_Cache::profiles($screenName) : null;
        if ($screenName && ! ($this->profile && User::isMember($this->profile))) {
            XG_App::showNotFound();
            return;
        }
        $network = XN_Application::load();
        $this->title = $this->profile ? xg_text('XS_LATEST_ACTIVITY_ON_APPNAME', xg_username($this->profile), $network->name) : xg_text('LATEST_ACTIVITY_ON_APPNAME', $network->name);
        $this->feedUrl = XG_App::appIsPrivate() ? null : $this->_buildUrl('log', 'list', array('fmt' => 'rss') + ($screenName ? array('screenName' => $screenName) : array()));
        if (in_array($_GET['fmt'] ?? null, array('rss', 'json'), true)) {
            $this->setCaching(array('activity-log-list-' . md5(XG_HttpHelper::currentUrl())), 1800);
            $begin = max(0, (int) ($_GET['begin'] ?? 0));
            $end = max($begin + 1, min($begin + 100, (int) ($_GET['end'] ?? 0) ?: $begin + 20));
            $log = Activity_LogHelper::items($screenName, $begin, $end);
            $this->logItems = $log['items'];
            $this->link = xg_absolute_url($this->profile ? User::quickProfileUrl($screenName) : '/');
            header('Content-Type: ' . ($_GET['fmt'] === 'rss' ? 'application/rss+xml' : 'application/json') . '; charset=utf-8');
            $this->render($_GET['fmt']);
            return;
        }
        $this->pageSize = 20;
        $begin = XG_PaginationHelper::computeStart($_GET['page'] ?? 1, $this->pageSize);
        $log = Activity_LogHelper::items($screenName, $begin, $begin + $this->pageSize, $screenName === XN_Profile::current()->screenName);
        $this->logItems = $log['items'];
        $this->numItems = $log['numItems'];
    }

	/*
	 * Displays a list of recent activity feed items (paginated, iPhone-specific)
	 *
     * Expected GET variables:
     *     page - page number (optional)
	 */
	public function action_list_iphone() {
		XG_App::includeFileOnce('/lib/XG_FullNameHelper.php');
		$this->pageSize = 20;
		$pageNum = isset($_GET['page']) ? (integer) $_GET['page'] : 1;
		$offset = ($pageNum - 1) * $this->pageSize;
		// We have some activity log item types that we don't support for iphone, so we just skip them and fetch more items to
		// increase our chances to show 20 items. [Andrey 2008-09-12]
		$logData = XG_ActivityHelper::getUserActivityLog(null, $offset, intval($offset + $this->pageSize * 1.5));
        $this->logItems = $logData['items'];
        $this->showNextLink = (xg_count($this->logItems) > $this->pageSize);
        array_pop($this->logItems);
	}
}
?>