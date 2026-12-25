<?php
/**
 * The addresses of an uploaded address book. See action_contactList() for the variables.
 */ ?>
<form id="contact_list_form" class="xg_module" method="post" action="<?= xnhtmlentities($this->createUrl) ?>">
    <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
    <div class="xg_module_body pad">
        <?php if ($this->errorHtml) { ?><div class="errordesc" role="alert"><?= $this->errorHtml ?></div><?php } ?>
        <p><?= xg_html('CHOOSE_WHO_GETS_MESSAGE') ?></p>
        <?= XG_FriendPickerHelper::contactsHtml($this->contacts) ?>
        <p>
            <label for="contact_list_message"><?= xg_html('YOUR_MESSAGE_OPTIONAL') ?></label>
            <textarea name="message" id="contact_list_message" cols="60" rows="3" maxlength="<?= Index_InvitationHelper::MAX_MESSAGE_LENGTH ?>"><?= xnhtmlentities($_POST['message']) ?></textarea>
        </p>
        <p class="buttongroup">
            <input type="submit" class="button submit" value="<?= xnhtmlentities($this->submitText) ?>" />
            <a class="button" href="<?= xnhtmlentities($this->cancelUrl) ?>"><?= xg_html('CANCEL') ?></a>
        </p>
    </div>
</form>
