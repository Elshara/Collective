<?php
/**
 * What people see who may not visit a group: whether they can ask for an invitation.
 *
 * @param $group XN_Content|W_Content  the Group
 * @param $canCreate boolean  whether they can create a group of their own
 * @param $userHasRequested boolean  whether they have asked already
 */
$requestUrl = XG_HttpHelper::addParameter(XG_HttpHelper::currentUrl(), 'requestInv', 'true'); ?>
<div class="xg_module">
<?php if ($_GET['invitationRequestSent'] == 'yes' || $userHasRequested) { ?>
    <div class="xg_module_body success topmsg">
        <?php if (! $userHasRequested) { ?><h3><?= xg_html('REQUEST_SENT') ?></h3><?php } ?>
        <p><?= xg_html('YOUR_GROUP_REQUEST_SENT') ?></p>
    </div>
<?php } else { ?>
    <div class="xg_module_body notification topmsg">
        <h3><?= xg_html('MEMBERSHIP_IS_BY_INVITATION_ONLY') ?></h3>
        <?php if (Groups_SecurityHelper::currentUserCanRequestInvitation($group)) { ?>
            <p><?= xg_html('GROUP_IS_ACCEPTING_MEMBERS', xnhtmlentities($group->title), $this->_user->isLoggedIn() ? 'href="#invitation_request_form"' : XG_JoinPromptHelper::promptToJoin($requestUrl)) ?></p>
            <?php if ($this->_user->isLoggedIn()) { ?>
                <form id="invitation_request_form" class="xg_narrow" action="<?= xnhtmlentities($this->_buildUrl('invitationrequest', 'create', array('groupId' => $group->id))) ?>" method="post">
                    <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
                    <?= XG_FormHelper::field('message', xg_text('PERSONAL_MESSAGE_OPTIONAL'), '<textarea id="message" name="message" rows="3" cols="60" maxlength="' . GroupInvitationRequest::MAX_MESSAGE_LENGTH . '"'
                            . ($_GET['requestInv'] ? ' autofocus' : '') . '></textarea>') ?>
                    <p class="buttongroup"><input class="button button-primary" type="submit" value="<?= xg_html('SEND_REQUEST') ?>"></p>
                </form>
            <?php } ?>
        <?php } elseif ($canCreate) { ?>
            <p><?= xg_html('WHY_NOT_CREATE_YOUR_OWN', $this->_user->isLoggedIn() ? 'href="' . xnhtmlentities($this->_buildUrl('group', 'new')) . '"' : XG_JoinPromptHelper::promptToJoin($this->_buildUrl('group', 'new'))) ?></p>
        <?php } ?>
    </div>
<?php } ?>
</div>
