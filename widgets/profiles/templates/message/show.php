<?php
/**
 * One message, with a form for answering.
 *
 * @param $message XN_Message  the message
 * @param $profiles array  screen name => XN_Profile, for the sender and the recipients
 * @param $folder string  the folder from which it was opened
 * @param $page integer  the page of the folder
 */
$place = array('id' => $this->message->id, 'folder' => $this->folder, 'page' => $this->page);
$button = function($operation, $labelHtml, $class, $question = null) use ($place) {
    return '<li>' . XG_ActionHelper::button($this->_buildUrl('message', 'update', $place), $labelHtml, array('class' => "desc $class", 'name' => 'operation', 'value' => $operation, 'confirm' => $question)) . '</li>';
};
xg_header('inbox', $this->title); ?>
<div id="xg_body">
    <div class="xg_column xg_span-16">
        <?= xg_headline(xg_text('MESSAGES')) ?>
        <div class="xg_module">
            <div class="xg_module_body pad">
                <?php $this->renderPartial('fragment_tabNavigation');
                $this->renderPartial('fragment_titleDetail', array('message' => $this->message, 'profiles' => $this->profiles)); ?>
                <div class="xg_message_body"><?= Profiles_MessageHelper::formatMessageForDisplay($this->message->body) ?></div>
                <?php if ($this->canReply) { ?>
                    <form id="xg_mail_reply" method="post" action="<?= xnhtmlentities($this->_buildUrl('message', 'send', $place + array('action' => Profiles_MessageHelper::COMPOSE_REPLY))) ?>">
                        <input type="hidden" name="presetRecipients[]" value="<?= xnhtmlentities($this->message->sender) ?>">
                        <p><label for="message"><?= xg_html('REPLY') ?></label><br>
                        <textarea id="message" name="message" rows="4" required maxlength="<?= Profiles_MessageHelper::MAX_MESSAGE_LENGTH ?>"></textarea></p>
                        <p class="buttongroup"><button type="submit" class="button button-primary"><?= xg_html('SEND') ?></button></p>
                    </form>
                <?php } ?>
                <ul class="xg_tools">
                    <?php if (count($this->message->recipients) > 1 || ! $this->canReply) { ?>
                        <li><a class="desc message-replytoall" href="<?= xnhtmlentities($this->_buildUrl('message', 'reply', $place + array('replyAll' => 1))) ?>"><?= xg_html(count($this->message->recipients) > 1 ? 'REPLY_ALL' : 'REPLY') ?></a></li>
                    <?php } ?>
                    <li><a class="desc forward" href="<?= xnhtmlentities($this->_buildUrl('message', 'forward', $place)) ?>"><?= xg_html('FORWARD') ?></a></li>
                    <?php echo $this->folder === Profiles_MessageHelper::FOLDER_NAME_ARCHIVE ? $button('inbox', xg_html('MOVE_TO_INBOX'), 'folder-inbox') : $button('archive', xg_html('ARCHIVE'), 'folder-archive');
                    if (! $this->isOwn) { echo $button('markUnread', xg_html('MARK_AS_UNREAD'), 'message-unread'); }
                    echo $button('delete', xg_html('DELETE'), 'delete', xg_text('ARE_YOU_SURE_DELETE_MESSAGE'));
                    if ($this->isBlocked) { ?>
                        <li><span class="desc blocked xg_lightfont"><?= xg_html('BLOCKED') ?></span></li>
                    <?php } elseif (! $this->isOwn) {
                        echo $button('blockSender', xg_html('BLOCK_SENDER'), 'msgblock', xg_text('ARE_YOU_SURE_BLOCK_SENDERS'));
                    } ?>
                </ul>
            </div>
        </div>
    </div>
    <div class="xg_column xg_span-4 xg_last">
        <?php xg_sidebar($this); ?>
    </div>
</div>
<?php xg_footer(); ?>
