<?php
/**
 * The ways of inviting people, or of sending them a page. See action_chooseInvitationMethod() for the variables.
 */
$spamForms = array('invite_by_emails'); ?>
<details class="xg_fold" <?= $this->formToOpen == 'enterEmailAddresses' ? 'open' : '' ?>>
    <summary><?= xg_html('ENTER_EMAIL_ADDRESSES') ?></summary>
    <form id="invite_by_emails" method="post" action="<?= xnhtmlentities(xg_url($this->createUrl, array('formType' => 'enter-email-addresses'))) ?>">
        <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
        <input type="hidden" name="form" value="enterEmailAddresses" />
        <?php if ($this->enterEmailAddressesErrors) { ?><div class="errordesc"><?= reset($this->enterEmailAddressesErrors) ?></div><?php } ?>
        <p>
            <label for="emailAddresses"><?= xg_html('SEND_TO') ?></label>
            <?= $this->form->textarea('emailAddresses', 'id="emailAddresses" cols="60" rows="3"') ?>
            <small><?= xg_html('SEPARATE_MULTIPLE_ADDRESSES') ?></small>
        </p>
        <p>
            <label for="message"><?= xg_html('YOUR_MESSAGE_OPTIONAL') ?></label>
            <?= $this->form->textarea('message', 'id="message" cols="60" rows="5" maxlength="200"') ?>
        </p>
        <p class="buttongroup"><input name="inviteEmailsSend" type="submit" class="button submit" value="<?= xnhtmlentities($this->enterEmailAddressesButtonText) ?>" /></p>
    </form>
</details>
<?php
if ($this->showInviteFriendsForm) { $spamForms[] = 'invite_friends_form'; ?>
    <details class="xg_fold" <?= $this->formToOpen == 'inviteFriends' ? 'open' : '' ?>>
        <summary><?= xnhtmlentities($this->inviteFriendsTitle) ?></summary>
        <form id="invite_friends_form" method="post" action="<?= xnhtmlentities(xg_url($this->createUrl, array('formType' => 'invite-friends'))) ?>">
            <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
            <input type="hidden" name="form" value="inviteFriends" />
            <?php if ($this->inviteFriendsErrors) { ?><div class="errordesc"><?= reset($this->inviteFriendsErrors) ?></div><?php } ?>
            <p><?= xnhtmlentities($this->inviteFriendsDescription) ?></p>
            <?php $this->_widget->dispatch('message', 'friendList', array(array(
                    'friendDataUrl' => $this->friendDataUrl,
                    'initialFriendSet' => $this->initialFriendSet,
                    'numFriends' => $this->numFriends,
                    'numSelectableFriends' => $this->numSelectableFriends,
                    'numSelectableFriendsOnNetwork' => $this->numSelectableFriendsOnNetwork,
                    'showSelectAllFriendsLink' => $this->showSelectAllFriendsLink,
                    'showSelectFriendsOnNetworkLink' => $this->showSelectFriendsOnNetworkLink))); ?>
            <p class="clear">
                <label for="inviteFriendsMessage"><?= xg_html('YOUR_MESSAGE_OPTIONAL') ?></label>
                <?= $this->form->textarea('inviteFriendsMessage', 'id="inviteFriendsMessage" cols="60" rows="5" maxlength="200"') ?>
            </p>
            <p class="buttongroup"><input name="inviteFriendsSend" type="submit" class="button submit" value="<?= xnhtmlentities($this->enterEmailAddressesButtonText) ?>" /></p>
        </form>
    </details>
<?php
} ?>
<details class="xg_fold" <?= $this->formToOpen == 'emailApplication' ? 'open' : '' ?>>
    <summary><?= xg_html('IMPORT_FROM_ADDRESS_BOOK_APPLICATION') ?></summary>
    <form method="post" action="<?= xnhtmlentities(xg_url($this->createUrl, array('formType' => 'import-from-address-book-application'))) ?>" enctype="multipart/form-data">
        <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
        <input type="hidden" name="form" value="emailApplication" />
        <?php if ($this->emailApplicationErrors) { ?><div class="errordesc"><?= reset($this->emailApplicationErrors) ?></div><?php } ?>
        <p><?= xg_html('UPLOAD_CSV_OR_VCF') ?></p>
        <p>
            <label for="address_book"><?= xg_html('BROWSE_FOR_FILE') ?></label>
            <?= $this->form->file('file', 'id="address_book" class="file" accept=".csv,.vcf,.txt,text/csv,text/vcard" required') ?>
        </p>
        <p><small><?= xg_html('DONT_WORRY_YOULL_GET_CHANCE') ?></small></p>
        <p class="buttongroup"><input type="submit" class="button submit" value="<?= xg_html('UPLOAD') ?>" /></p>
    </form>
</details>
<div dojoType="SpamWarning"
    _messageParts="<?= xnhtmlentities(json_encode($this->messageParts)) ?>"
    _attachTo="<?= xnhtmlentities(json_encode($spamForms)) ?>"
    _url="<?= xnhtmlentities($this->_buildUrl('invitation', 'checkMessageForSpam')) ?>"
    style="display:none"></div>
<?php XG_App::ningLoaderRequire('xg.shared.SpamWarning', 'xg.index.invitation.chooseInvitationMethod'); ?>
