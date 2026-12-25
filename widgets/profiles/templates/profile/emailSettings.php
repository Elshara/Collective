<?php
Profiles_SettingsHelper::start('email');
$isAdmin = XG_SecurityHelper::userIsAdmin();
$groups = array(
    'NETWORK_MESSAGES' => array('emailNewMessagePref' => 'MESSAGES_SENT_TO_ME', 'emailGroupBroadcastPref' => 'MESSAGES_SENT_TO_GROUPS')
            + ($this->enabledModules['events'] ? array('emailEventBroadcastPref' => 'MESSAGES_SENT_TO_EVENTS') : array())
            + array('emailSiteBroadcastPref' => 'MESSAGES_SENT_TO_NETWORK', 'emailAllFriendsPref' => 'MESSAGES_SENT_TO_ALL_FRIENDS'),
    'MEMBER_ACTIVITY' => array('emailFriendRequestPref' => 'FRIEND_REQUESTS', 'emailInviteeJoinPref' => 'PEOPLE_IVE_INVITED_JOIN')
            + (XG_App::contentIsModerated() && ! $isAdmin ? array('emailModeratedPref' => 'THINGS_IVE_ADDED_APPROVED') : array())
            + array('emailCommentApprovalPref' => 'I_HAVE_NEW_COMMENTS')
            + ($isAdmin ? array('emailApprovalPref' => 'I_HAVE_NEW_NETWORK_CONTENT', 'emailAdminMessagesPref' => 'FEEDBACK_AND_PROBLEM_REPORTS') : array()),
    'FOLLOWING_DISCUSSIONS_AND_BLOG_POSTS' => array('emailActivityPref' => 'FOLLOW_DISCUSSIONS_AND_BLOG_POSTS_I_ADD', 'autoFollowOnReplyPref' => 'FOLLOW_DISCUSSIONS_AND_BLOG_POSTS_I_REPLY_TO'));
$values = array('emailModeratedPref' => 'each', 'emailActivityPref' => 'activity'); // the others are Y ?>
<?= $this->successMessage && ! $this->errors ? '<p class="success" role="status">' . $this->successMessage . '</p>' : '' ?>
<?= XG_FormHelper::errors($this->errors) ?>
<form id="settings_form" action="<?= xnhtmlentities($this->_buildUrl('profile', 'emailSettings')) ?>" method="post">
    <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
    <p><?= xg_html('WHAT_NETWORK_ACTIVITY_EMAIL_FOR') ?></p>
    <div id="xg_mail_kinds">
        <?php foreach ($groups as $title => $fields) { ?>
            <fieldset>
                <legend><?= xg_html($title) ?></legend>
                <?php foreach ($fields as $name => $text) { echo XG_FormHelper::box($this->form->checkbox($name, $values[$name] ?? 'Y'), xg_html($text)); } ?>
            </fieldset>
        <?php } ?>
    </div>
    <?= XG_FormHelper::box($this->form->checkbox('emailNeverPref', 'Y', 'data-none="xg_mail_kinds"'), '<strong>' . xg_html('NONE_I_DO_NOT_WANT', xnhtmlentities(XN_Application::load()->name)) . '</strong>') ?>
    <?= Profiles_SettingsHelper::buttons() ?>
</form>
<form id="clear_follow_list" class="xg_leave" action="<?= xnhtmlentities($this->_buildUrl('profile', 'clearFollowList')) ?>" method="post">
    <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
    <p><?= xg_html('IF_YOU_CLICK_X_YOU_WILL_STOP_FOLLOWING', xg_html('CLEAR_MY_FOLLOW_LIST')) ?></p>
    <p><button type="submit" class="button" data-confirm="<?= xnhtmlentities(xg_text('ARE_YOU_SURE_STOP_RECEIVING_EMAILS_DISCUSSIONS_BLOG_POSTS', xg_text('OK'))) ?>"><?= xg_html('CLEAR_MY_FOLLOW_LIST') ?></button></p>
</form>
<?php Profiles_SettingsHelper::end($this); ?>
