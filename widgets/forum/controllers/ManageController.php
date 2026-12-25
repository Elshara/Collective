<?php

/**
 * The page on which administrators set up the forum: its style and its categories.
 */
class Forum_ManageController extends XG_GroupEnabledController {

    /** What the settings may be; the first one is the default. */
    const SETTINGS = array('threadingModel' => array('flat', 'threaded'), 'forumMainStyle' => array('categories', 'latestByTime', 'latestByCategory'));

    /**
     * Shows the form, or saves it.
     *
     * Expected POST variables:
     *     threadingModel, forumMainStyle - see SETTINGS
     *     categories - list with id, title, description, and rights (see Category::RIGHTS)
     *     remove, move - see Index_ManageHelper::rows()
     */
    public function action_index() {
        XG_SecurityHelper::redirectIfNotMember();
        if (! Forum_SecurityHelper::currentUserCanManageForum()) { throw new Exception('Not allowed'); }
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            foreach (self::SETTINGS as $name => $values) {
                if (in_array($_POST[$name] ?? null, $values, true)) { $this->_widget->config[$name] = $_POST[$name]; }
            }
            $rows = array_filter(Index_ManageHelper::rows('categories'), static function ($row) { return trim((string) ($row['title'] ?? '')) !== ''; });
            $categories = Category::buildCategories(array_map(static function ($row) { return Category::fromRights((string) ($row['rights'] ?? '')) + $row; }, $rows));
            $this->_widget->config['usingCategories'] = count($categories) < 2 ? 0 : 1;
            $this->_widget->saveConfig();
            NF_Controller::invalidateCache(NF::INVALIDATE_ALL);
            return $this->redirectTo('index', 'manage', array('saved' => 1));
        }
        foreach (self::SETTINGS as $name => $values) { $this->$name = $this->_widget->config[$name] ?? $values[0]; }
        $this->categories = $this->topicCounts = array();
        foreach (Category::findAll() as $category) {
            $query = XN_Query::create('Content')->end(1);
            Category::addCategoryFilter($query, $category);
            Forum_Filter::get('mostRecentDiscussions')->execute($query);
            $this->categories[] = $category;
            $this->topicCounts[] = $query->getTotalCount();
        }
    }

    /** The address of the form until version 4. */
    public function action_update() {
        $this->redirectTo('index', 'manage');
    }

}
