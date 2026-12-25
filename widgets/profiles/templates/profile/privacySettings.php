<?php
Profiles_SettingsHelper::start('privacy');
$form = $this->form;
$modules = XG_ModuleHelper::getEnabledModules();
$people = array('all' => 'ANYONE', 'friends' => 'JUST_MY_FRIENDS', 'me' => 'JUST_ME');
$approval = array('Y' => 'YES_LET_ME_APPROVE', 'N' => 'NO_PUBLISH_COMMENTS');
$activities = array('activityNewContent' => 'NEW_CONTENT_I_ADD', 'activityNewComment' => 'NEW_COMMENTS_I_ADD', 'activityFriendships' => 'NEW_FRIENDS', 'activityProfileUpdate' => 'WHEN_I_UPDATE_MY_PROFILE');
if ($modules['events']) { $activities['activityEvents'] = 'MY_EVENTS_AND_RSVP'; } ?>
<?= $this->displaySavedNotification ? Profiles_SettingsHelper::savedMessage() : '' ?>
<?= XG_FormHelper::errors($this->errors) ?>
<form id="settings_form" action="<?= xnhtmlentities($this->_buildUrl('profile', 'privacySettings')) ?>" method="post">
    <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
    <?= Profiles_SettingsHelper::question($form, 'defaultVisibility', 'WHO_CAN_VIEW_YOUR_PHOTOS_VIDEOS', $people, xg_html('YOU_CAN_OVERRIDE_WHEN_YOU_ADD')) ?>
    <?= Profiles_SettingsHelper::question($form, 'addCommentPermission', 'WHO_CAN_COMMENT_ON_PHOTOS_VIDEOS', $people) ?>
    <?= Profiles_SettingsHelper::question($form, $this->moderationAttributeName, 'MODERATE_COMMENTS_ON_BLOG', $approval) ?>
    <?= Profiles_SettingsHelper::question($form, $this->commentWallModerationAttributeName, 'MODERATE_COMMENTS_ON_COMMENTWALL', $approval) ?>
    <?= $modules['events'] ? Profiles_SettingsHelper::question($form, 'viewEventsPermission', 'WHO_CAN_VIEW_EVENTS', $people) : '' ?>
    <?php if (XG_App::everythingIsVisible()) { ?>
        <fieldset>
            <legend><?= Profiles_SettingsHelper::plain('NOTIFY_BLOG_PING_SERVICES') ?></legend>
            <?= XG_FormHelper::box($form->checkbox('blogPingPermission', 'Y'), xg_html('YES_NOTIFY_BLOG_SERVICES', 'href="https://pingomatic.com" target="_blank" rel="noopener"')) ?>
        </fieldset>
    <?php } ?>
    <?php if ($modules['activity']) { ?>
        <fieldset>
            <legend><?= Profiles_SettingsHelper::plain('WHICH_OF_YOUR_ACTIONS_DISPLAY_ACTIVITY') ?></legend>
            <?php foreach ($activities as $name => $text) { echo XG_FormHelper::box($form->checkbox($name, 'Y'), xg_html($text)); } ?>
            <small><?= xg_html('THE_LATEST_ACTIVITY_WILL_NEVER') ?></small>
        </fieldset>
    <?php } ?>
    <?= Profiles_SettingsHelper::buttons() ?>
</form>
<?php Profiles_SettingsHelper::end($this); ?>
