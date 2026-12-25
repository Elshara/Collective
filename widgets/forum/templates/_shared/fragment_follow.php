<?php
/**
 * A button to start/stop following new topics
 */
$this->_widget->includeFileOnce('/lib/helpers/Forum_SecurityHelper.php');
$this->_widget->includeFileOnce('/lib/helpers/Forum_NotificationHelper.php');
$isFollowing = Forum_NotificationHelper::currentUserIsFollowingNewTopics(); ?>
<p class="right" data-part="follow">
    <?= XG_JoinPromptHelper::button($this->_buildUrl('notification', $isFollowing ? 'stopFollowingNewTopics' : 'startFollowingNewTopics'), xg_html($isFollowing ? 'STOP_NOTIFYING' : 'NOTIFY'),
            array('class' => $isFollowing ? 'desc follow-remove' : 'desc follow-add', 'back' => true, 'part' => 'follow')) ?>
    &#8211; <?= xg_html($isFollowing ? 'DO_NOT_EMAIL_WHEN_NEW_DISCUSSIONS' : 'EMAIL_WHEN_NEW_DISCUSSIONS') ?>
</p>
