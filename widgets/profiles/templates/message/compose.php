<?php
/**
 * The form for a new message, a reply, or a message that is forwarded.
 *
 * @param $action string  new, reply or forward
 * @param $message XN_Message  the message that is answered or forwarded, or null
 * @param $fixedRecipient string  screen name of the only recipient, or null if people can choose the recipients
 * @param $recipients array  suggested recipients: screen names or e-mail addresses
 * @param $allFriends boolean  whether the message goes to all friends
 * @param $profiles array  screen name => XN_Profile
 * @param $errors array  what is wrong with the entries: name of the field => HTML
 */
$isNew = $this->action === Profiles_MessageHelper::COMPOSE_NEW;
$isReply = $this->action === Profiles_MessageHelper::COMPOSE_REPLY;
$value = static fn ($name) => is_string($_POST[$name] ?? null) ? xnhtmlentities($_POST[$name]) : '';
$place = array('action' => $this->action, 'folder' => $this->folder, 'page' => $this->page, 'id' => $this->message ? $this->message->id : null, 'target' => $_GET['target'] ?? null, 'allFriends' => $this->allFriends ? 1 : null);
$friendsHtml = $this->fixedRecipient || $this->allFriends ? '' : XG_FriendPickerHelper::html();
$fields = function($name) {
    if (isset($this->errors[$name])) { echo '<p class="errordesc" id="', $name, '_error">', $this->errors[$name], '</p>'; }
};
xg_header('inbox', $this->title); ?>
<div id="xg_body">
    <div class="xg_column xg_span-16">
        <?= xg_headline(xg_text($this->allFriends ? 'SEND_MESSAGE_TO_FRIENDS' : ($this->fixedRecipient ? 'SEND_A_MESSAGE' : 'MESSAGES'))) ?>
        <div class="xg_module">
            <div class="xg_module_body pad">
                <?php if (! $this->fixedRecipient && ! $this->allFriends) { $this->renderPartial('fragment_tabNavigation'); }
                if ($this->message) { $this->renderPartial('fragment_titleDetail', array('message' => $this->message, 'profiles' => $this->profiles)); } ?>
                <form id="xg_mail_compose" class="xg_form" method="post" action="<?= xnhtmlentities($this->_buildUrl('message', 'send', array_filter($place))) ?>">
                    <?php if ($this->fixedRecipient) { ?>
                        <input type="hidden" name="fixedRecipient" value="<?= xnhtmlentities($this->fixedRecipient) ?>">
                        <p class="xg_member"><?php xg_avatar($this->profiles[$this->fixedRecipient], 48) ?> <?= xg_html('TO_RECIPIENT', 'class="xg_lightfont"', xg_userlink($this->profiles[$this->fixedRecipient])) ?></p>
                    <?php } elseif ($this->allFriends) { ?>
                        <input type="hidden" name="friendSet" value="ALL_FRIENDS">
                    <?php } else { ?>
                        <fieldset class="xg_recipients">
                            <legend><?= xg_html($isNew ? 'SEND_TO' : strtoupper($this->action) . '_TO') ?></legend>
                            <?php $fields('recipients');
                            foreach ($this->recipients as $recipient) { ?>
                                <label class="xg_check"><input type="checkbox" name="presetRecipients[]" value="<?= xnhtmlentities($recipient) ?>" checked> <?= xnhtmlentities(is_object($this->profiles[$recipient]) ? xg_username($this->profiles[$recipient]) : $recipient) ?></label>
                            <?php }
                            if ($this->recipients) { ?><details<?= $value('recipients') . $value('friendSet') !== '' || ! empty($_POST['friends']) ? ' open' : '' ?>><summary><?= xg_html('ADD_MORE') ?></summary><?php }
                            if ($friendsHtml) { ?>
                                <h4><?= xg_html('SELECT_RECIPIENTS_FROM_MY') ?></h4>
                                <?= $friendsHtml ?>
                            <?php } ?>
                            <p><label for="recipients"><?= xg_html('ENTER_EMAIL_ADDRESSES_SEPARATE') ?></label><br>
                            <input type="text" class="textfield" id="recipients" name="recipients" value="<?= $value('recipients') ?>" autocomplete="email"></p>
                            <?php if ($this->recipients) { ?></details><?php } ?>
                        </fieldset>
                    <?php }
                    if ($this->fixedRecipient || $this->allFriends) { $fields('recipients'); }
                    if ($isNew) { ?>
                        <p><label for="subject"><?= xg_html('SUBJECT') ?></label><br>
                        <input type="text" class="textfield" id="subject" name="subject" value="<?= $value('subject') ?>" maxlength="<?= Profiles_MessageHelper::MAX_SUBJECT_LENGTH ?>"></p>
                    <?php }
                    $fields('message'); ?>
                    <p><label for="message"><?= xg_html('MESSAGE') ?></label><br>
                    <textarea id="message" name="message" rows="10" maxlength="<?= Profiles_MessageHelper::MAX_MESSAGE_LENGTH ?>"<?= $isReply ? ' autofocus' : '' ?>><?= $value('message') ?></textarea></p>
                    <p class="buttongroup"><button type="submit" class="button button-primary"><?= xg_html('SEND') ?></button></p>
                </form>
                <?php if ($this->message) { ?>
                    <blockquote class="xg_message_body"><?= Profiles_MessageHelper::formatMessageForDisplay($this->message->body, true) ?></blockquote>
                <?php } ?>
            </div>
        </div>
    </div>
    <div class="xg_column xg_span-4 xg_last">
        <?php xg_sidebar($this); ?>
    </div>
</div>
<?php xg_footer(); ?>
