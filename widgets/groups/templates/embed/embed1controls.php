<?php if (Groups_SecurityHelper::currentUserCanSeeAdminControls($this->group)) { ?>
<div class="xg_module adminbox">
    <div class="xg_module_head">
        <h2><?= xg_html('ADMIN_OPTIONS') ?></h2>
    </div>
    <div class="xg_module_body">
        <ul class="nobullets last-child">
            <?php if (XG_SecurityHelper::userIsAdmin() && ! Group::userIsMember($this->group)) { ?>
                <li><?= XG_ActionHelper::button($this->_buildUrl('group', 'join', array('id' => $this->group->id)), xg_html('JOIN_GROUP', xnhtmlentities($this->group->title)), array('class' => 'desc add')) ?></li>
            <?php } ?>
            <?php if (XG_PromotionHelper::currentUserCanPromote($this->group)) { ?>
                <li><?php W_Cache::getWidget('main')->dispatch('promotion', 'link', array($this->group)) ?></li>
            <?php } ?>
            <?php if (Groups_SecurityHelper::currentUserCanEditGroup($this->group)) { ?>
                <li><a href="<?= xnhtmlentities($this->_buildUrl('group','edit', array('id' => $this->group->id))) ?>" class="desc edit"><?= xg_html('EDIT_GROUP_INFO') ?></a></li>
            <?php } ?>
            <?php if (Groups_SecurityHelper::currentUserCanEditMemberships($this->group)) { ?>
                <li><a href="<?= xnhtmlentities($this->_buildUrl('user','edit', array('groupId' => $this->group->id))) ?>" class="desc friends"><?= xg_html('MANAGE_GROUP_MEMBERS') ?></a></li>
            <?php } ?>
            <?php if (Groups_SecurityHelper::currentUserCanDeleteGroup($this->group)) { ?>
                <li><?= XG_ActionHelper::button($this->_buildUrl('group', 'delete', array('id' => $this->group->id)), xg_html('DELETE_GROUP'), array('class' => 'desc delete', 'confirm' => xg_text('DELETE_GROUP_Q'))) ?></li>
            <?php } ?>
        </ul>
    </div>
</div>
<?php } ?>
<?php if (Group::userIsMember($this->group) || XG_SecurityHelper::userIsAdmin()) { ?>
<div class="xg_module">
    <div class="xg_module_body">
        <ul class="nobullets last-child">
            <?php if (Groups_SecurityHelper::currentUserCanSendMessageToGroup($this->group)) { ?>
                <li><?= XG_ActionHelper::broadcastForm($this->_buildUrl('bulk', 'broadcast', array('groupId' => $this->group->id)), xg_html('SEND_MESSAGE_TO_GROUP'), xg_text('YOUR_MESSAGE_HAS_BEEN_SENT_GROUP')) ?></li>
            <?php } ?>
            <?= xg_follow_unfollow_links($this->group) ?>
            <?php if (Groups_SecurityHelper::currentUserCanLeaveGroup($this->group)) { ?>
                <li><?= XG_ActionHelper::button($this->_buildUrl('group', 'leave', array('id' => $this->group->id)), xg_html('LEAVE_GROUP'), array('class' => 'desc leave')) ?></li>
            <?php } ?>
        </ul>
    </div>
</div>
<?php } ?>