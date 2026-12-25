<?php

/**
 * The search of the whole network.
 */
class Index_SearchController extends W_Controller {

    /**
     * Shows what was found.
     *
     * Expected GET variables:
     *     q - what to search for
     *     type - one of the keys of Index_SearchHelper::kinds() (optional)
     *     page - number of the page (optional)
     */
    public function action_search() {
        $this->words = is_string($_REQUEST['q'] ?? null) ? mb_substr(trim($_REQUEST['q']), 0, 200) : '';
        $this->kinds = Index_SearchHelper::kinds();
        $this->kind = is_string($_GET['type'] ?? null) && isset($this->kinds[$_GET['type']]) ? $_GET['type'] : '';
        $this->pageSize = Index_SearchHelper::PAGE_SIZE;
        $page = max(1, (int) ($_GET['page'] ?? 1));
        list($contents, $this->numResults) = $this->words === '' ? array(array(), 0) : Index_SearchHelper::find($this->words, $this->kind, $page);
        $this->hasMore = $this->numResults >= Index_SearchHelper::MOST_RESULTS; // then the number says nothing
        $this->results = Index_SearchHelper::describe($contents, $this->words);
        $this->friendStatuses = array();
        if ($this->_user->isLoggedIn()) {
            $members = array();
            foreach ($contents as $content) {
                if ($content->type === 'User') { $members[] = $content->contributorName; }
            }
            if ($members) { $this->friendStatuses = XG_ContactHelper::getFriendStatusFor($this->_user->screenName, $members); }
        }
    }
}
