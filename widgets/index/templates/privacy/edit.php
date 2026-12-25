<?php
$check = function ($name, $label, $help = '') { return Index_ManageHelper::check($name, $this->switches[$name], $label, $help); };
xg_header('manage', xg_text('PRIVACY_FEATURE_CONTROLS')); ?>
<div id="xg_body">
    <?= Index_ManageHelper::start('privacy', xg_text('PRIVACY_FEATURE_CONTROLS'), xg_html('MANAGE_PRIVACY_ABOUT')) ?>
    <form id="xg_privacy_form" method="post" action="<?= xnhtmlentities($this->_buildUrl('privacy', 'edit')) ?>">
        <section class="xg_section">
            <h2><?= xg_html('WHO_CAN_SEE_AND_JOIN') ?></h2>
            <?= Index_ManageHelper::choice('access', array(
                    'everything' => array(xg_text('ACCESS_EVERYTHING'), xg_html('ACCESS_EVERYTHING_ABOUT')),
                    'homepage' => array(xg_text('ACCESS_HOMEPAGE'), xg_html('ACCESS_HOMEPAGE_ABOUT')),
                    'members' => array(xg_text('ACCESS_MEMBERS'), xg_html('ACCESS_MEMBERS_ABOUT')),
                    'invited' => array(xg_text('ACCESS_INVITED'), xg_html('ACCESS_INVITED_ABOUT'))), $this->access, xg_text('WHO_CAN_SEE_AND_JOIN')) ?>
            <?= $check('approveMembers', xg_text('APPROVE_MEMBERS_BEFORE_JOIN')) ?>
        </section>
        <section class="xg_section">
            <h2><?= xg_html('WHAT_MEMBERS_CAN_ADD') ?></h2>
            <?= $check('groupCreation', xg_text('ALLOW_MEMBERS_CREATE_GROUPS')) ?>
            <?= $check('approveGroups', xg_text('APPROVE_GROUPS_BEFORE')) ?>
            <?= $check('eventCreation', xg_text('ALLOW_MEMBERS_CREATE_EVENTS')) ?>
            <?= $check('approveMedia', xg_text('APPROVE_PHOTOS_VIDEOS')) ?>
            <?= $check('enableMusicDownload', xg_text('ENABLE_MUSIC_DOWNLOAD_LINKS')) ?>
        </section>
        <section class="xg_section">
            <h2><?= xg_html('PAGES_OF_MEMBERS') ?></h2>
            <?= $check('allowCustomizeTheme', xg_text('ALLOW_MEMBERS_TO_CUSTOMIZE_THEIR_MY_PAGE_THEME')) ?>
            <?= $check('allowCustomizeLayout', xg_text('ALLOW_MEMBERS_TO_ADJUST_THEIR_MY_PAGE_LAYOUT')) ?>
        </section>
        <?= Index_SetupHelper::buttons() ?>
    </form>
    <section class="xg_section" id="link">
        <h2><?= xg_html('INVITATION_LINK') ?></h2>
        <p><label for="xg_invitation_url"><?= xg_html('SHARE_LINK_WITH_PEOPLE') ?></label></p>
        <p class="xg_copy">
            <input type="text" class="textfield" id="xg_invitation_url" value="<?= xnhtmlentities($this->invitationUrl) ?>" readonly>
            <button type="button" class="button" data-copy="xg_invitation_url" data-copied="<?= xg_html('COPIED') ?>" hidden><?= xg_html('COPY') ?></button>
        </p>
        <p><?= XG_ActionHelper::button($this->_buildUrl('privacy', 'generateBulkInvitationUrl'), xg_html('CREATE_INVITATION_LINK'), array('class' => 'button', 'confirm' => xg_text('CREATING_LINK_WILL_DISABLE'))) ?></p>
    </section>
    <?= Index_ManageHelper::end() ?>
</div>
<?php xg_footer(); ?>
