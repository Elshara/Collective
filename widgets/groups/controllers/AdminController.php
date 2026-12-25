<?php
/**
* Admin dispatcher for the Groups widget; currently just used for moderation activities.
*/
class Groups_AdminController extends XG_GroupEnabledController {

    protected function _before() {
        XG_SecurityHelper::redirectIfNotAdmin();
        XG_App::includeFileOnce('/lib/XG_PaginationHelper.php'); //TODO move this to getModeratedGroups()
        $this->_widget->includeFileOnce('/lib/helpers/Groups_SecurityHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Groups_HtmlHelper.php');
    }

    /**
    *  Approve or reject an individual group that's awaiting moderation. Must be a post operation.
    *
    *  Expected GET variables: id - ID of the Group
    *  Expected POST variables: approved - Y to approve the group, N to delete it
    */
    public function action_approve() {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { throw new Exception('Not a POST'); }
        $group = Group::load($_GET['id']);
        if (! in_array($_POST['approved'], array('Y', 'N'), true)) { throw new Exception('Expected Y or N'); }
        if ($_POST['approved'] == 'Y') {
            $this->_widget->includeFileOnce('/lib/helpers/Groups_MessagingHelper.php');
            $group->my->approved = 'Y';
            $group->save();
            XG_App::includeFileOnce('/lib/XG_ActivityHelper.php');
            XG_ActivityHelper::logActivityIfEnabled(XG_ActivityHelper::CATEGORY_NEW_CONTENT, XG_ActivityHelper::SUBCATEGORY_GROUP, $group->contributorName, array($group));
            Groups_MessagingHelper::groupApproved($group);
        } else {
            $groupObjects = XN_Query::create('Content')->filter('owner')->filter('type', '=', 'GroupMembership')->filter('my.groupId', '=', $group->id)->end(15)->execute();
            XN_Content::delete(array_merge((array) $groupObjects, array($group)));
        }
        W_Controller::invalidateCache(XG_Cache::key('moderation', XN_Application::load(), W_Cache::current('W_Widget')));
    }



    /**
     * Returns a list of groups requiring admin approval.
     *
     */
     public function action_listForApproval() {
         self::getModeratedGroups();
     }


     /**
      * establishes variables for group moderation:
      * $this->pageSize
      * $this->groups
      * $this->totalCount
      */
     private function getModeratedGroups() {
         $this->_widget->includeFileOnce('/lib/helpers/Groups_Filter.php');
         $query = XN_Query::create('Content');
         $this->pageSize = 20;
         $begin = XG_PaginationHelper::computeStart($_GET['page'], $this->pageSize);
         $query->begin($begin);
         $query->end($begin + $this->pageSize);
         list($this->groups, $this->totalCount) = array(Groups_Filter::get('moderation')->execute($query, null), $query->getTotalCount());
     }

}
