<?php
/**
 * The ways of inviting people, or of sending them a page. See action_chooseInvitationMethod() for the variables.
 */
if ($this->friendsHtml !== '') { ?>
    <details class="xg_fold" <?= $this->formToOpen == 'inviteFriends' ? 'open' : '' ?>>
        <summary><?= xnhtmlentities($this->friendsTitle) ?></summary>
        <form id="invite_friends_form" method="post" action="<?= xnhtmlentities($this->createUrl) ?>">
            <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
            <input type="hidden" name="form" value="inviteFriends" />
            <?= $this->formToOpen == 'inviteFriends' ? $this->errorHtml : '' ?>
            <p><?= xnhtmlentities($this->friendsText) ?></p>
            <?= $this->friendsHtml ?>
            <p>
                <label for="inviteFriendsMessage"><?= xg_html('YOUR_MESSAGE_OPTIONAL') ?></label>
                <?= $this->form->textarea('inviteFriendsMessage', 'id="inviteFriendsMessage" cols="60" rows="3" maxlength="' . Index_InvitationHelper::MAX_MESSAGE_LENGTH . '"') ?>
            </p>
            <p class="buttongroup"><input type="submit" class="button submit" value="<?= xnhtmlentities($this->submitText) ?>" /></p>
        </form>
    </details>
<?php
} ?>
<details class="xg_fold" <?= $this->formToOpen == 'enterEmailAddresses' ? 'open' : '' ?>>
    <summary><?= xg_html('ENTER_EMAIL_ADDRESSES') ?></summary>
    <form id="invite_by_emails" method="post" action="<?= xnhtmlentities($this->createUrl) ?>">
        <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
        <input type="hidden" name="form" value="enterEmailAddresses" />
        <?= $this->formToOpen == 'enterEmailAddresses' ? $this->errorHtml : '' ?>
        <p>
            <label for="emailAddresses"><?= xg_html('SEND_TO') ?></label>
            <?= $this->form->textarea('emailAddresses', 'id="emailAddresses" cols="60" rows="3" required') ?>
            <small><?= xg_html('SEPARATE_MULTIPLE_ADDRESSES') ?></small>
        </p>
        <p>
            <label for="message"><?= xg_html('YOUR_MESSAGE_OPTIONAL') ?></label>
            <?= $this->form->textarea('message', 'id="message" cols="60" rows="3" maxlength="' . Index_InvitationHelper::MAX_MESSAGE_LENGTH . '"') ?>
        </p>
        <p class="buttongroup"><input type="submit" class="button submit" value="<?= xnhtmlentities($this->submitText) ?>" /></p>
    </form>
</details>
<details class="xg_fold" <?= $this->formToOpen == 'emailApplication' ? 'open' : '' ?>>
    <summary><?= xg_html('IMPORT_FROM_ADDRESS_BOOK_APPLICATION') ?></summary>
    <form id="invite_from_file" method="post" action="<?= xnhtmlentities($this->createUrl) ?>" enctype="multipart/form-data">
        <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
        <input type="hidden" name="form" value="emailApplication" />
        <?= $this->formToOpen == 'emailApplication' ? $this->errorHtml : '' ?>
        <p><?= xg_html('UPLOAD_CSV_OR_VCF') ?></p>
        <p>
            <label for="address_book"><?= xg_html('BROWSE_FOR_FILE') ?></label>
            <?= $this->form->file('file', 'id="address_book" class="file" accept=".csv,.vcf,.txt,text/csv,text/vcard" required') ?>
        </p>
        <p><small><?= xg_html('DONT_WORRY_YOULL_GET_CHANCE') ?></small></p>
        <p class="buttongroup"><input type="submit" class="button submit" value="<?= xg_html('UPLOAD') ?>" /></p>
    </form>
</details>
