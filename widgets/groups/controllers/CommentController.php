<?php

XG_App::includeFileOnce('/lib/XG_Message.php');
XG_App::includeFileOnce('/lib/XG_CommentHelper.php');

class Groups_CommentController extends XG_GroupEnabledController  {

    public function action_create() {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { throw new Exception('Not a POST'); }
        XG_SecurityHelper::redirectIfNotMember();
        $this->_widget->includeFileOnce('/lib/helpers/Groups_MessagingHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Groups_SecurityHelper.php');
        $this->group = Group::load($_GET['attachedTo']);
        if (! Groups_SecurityHelper::currentUserCanAccessGroup($this->group)) { throw new Exception('Not allowed to comment on this group'); }
        $text = trim((string) xg_scrub(mb_substr($_POST['comment'], 0, 4000)));
        if ($text === '') { throw new Exception('Empty comment'); }
        $this->comment = Comment::createAndAttachTo($this->group, $text);
        $this->comment->my->groupId = $this->group->id;
        if (Group::isPrivate($this->group)) {
            $this->comment->my->excludeFromPublicSearch = 'Y';
        }
        $this->comment->save();
        Group::updateActivityScore($this->group, Group::ACTIVITY_SCORE_COMMENT);
        $this->group->save();
        Groups_MessagingHelper::notifyNewActivityFollowers($this->comment, $this->group);
        if (! Group::isPrivate($this->group)) {
            XG_ActivityHelper::logActivityIfEnabled(XG_ActivityHelper::CATEGORY_NEW_COMMENT, XG_ActivityHelper::SUBCATEGORY_GROUP, $this->_user->screenName, array($this->comment, $this->group));
        }
        header('Location: ' . $this->_buildUrl('group', 'show', array('id' => $this->group->id)) . '#' . XG_CommentHelper::commentAnchorId($this->comment));
        exit;
    }

    /**
     * Deletes a comment. Note that this action should only be called by doing a POST via AJAX as it returns nothing.
     */
    public function action_delete() {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { throw new Exception('Not a POST'); }
        $comment = Comment::load($_REQUEST['id']);
        if (! $comment || $comment->my->attachedToType !== 'Group') { throw new Exception('No such comment'); }
        if (! Groups_CommentHelper::userCanDeleteComment($this->_user, $comment)) { throw new Exception('Not allowed to delete this comment'); }
        if (Comment::remove($comment) === false) { throw new Exception('Comment::remove failed'); }
        $this->success = true;
    }
}
