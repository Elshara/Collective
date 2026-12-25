<?php
/**
 * The messages of a folder, newest first.
 *
 * @param $folder string  the name of the folder
 * @param $messages array  XN_Messages of the current page
 * @param $otherParties array  ID of the message => screen names and e-mail addresses of its sender or its recipients
 * @param $profiles array  screen name => XN_Profile
 */
XG_App::includeFileOnce('/lib/XG_PaginationHelper.php');
$isSent = $this->folder === Profiles_MessageHelper::FOLDER_NAME_SENT;
$button = function($operation, $labelHtml, $class, $question = null) {
    return XG_ActionHelper::button($question ? $this->_buildUrl('message', 'update', array('folder' => $this->folder, 'page' => $this->page)) : null, $labelHtml, array(
            'form' => 'xg_mailbox', 'class' => "desc $class", 'name' => 'operation', 'value' => $operation, 'confirm' => $question, 'needsChoice' => xg_text('PLEASE_SELECT_A_MESSAGE')));
};
xg_header('inbox', $this->title); ?>
<div id="xg_body">
    <div class="xg_column xg_span-16">
        <?= xg_headline(xg_text('MESSAGES')) ?>
        <div class="xg_module">
            <div class="xg_module_body pad">
                <?php $this->renderPartial('fragment_tabNavigation');
                if ($this->errorMessage) { ?>
                    <p class="errordesc"><?= xnhtmlentities($this->errorMessage) ?></p>
                <?php } elseif (! $this->messages) { ?>
                    <p><?= xg_html('NO_MESSAGES_IN_' . strtoupper($this->folder)) ?></p>
                <?php } else { ?>
                    <form id="xg_mailbox" method="post" action="<?= xnhtmlentities($this->_buildUrl('message', 'update', array('folder' => $this->folder, 'page' => $this->page))) ?>">
                        <p class="xg_tools">
                            <label hidden data-needs-script><input type="checkbox" data-check-all="xg_messages"> <?= xg_html('SELECT_ALL') ?></label>
                            <?php if (! $isSent) { echo $button('markRead', xg_html('MARK_AS_READ'), 'approve'), $button('markUnread', xg_html('MARK_AS_UNREAD'), 'message-unread'); }
                            echo $this->folder === Profiles_MessageHelper::FOLDER_NAME_ARCHIVE ? $button('inbox', xg_html('MOVE_TO_INBOX'), 'folder-inbox') : $button('archive', xg_html('ARCHIVE'), 'folder-archive');
                            echo $button('delete', xg_html('DELETE'), 'delete', xg_text('ARE_YOU_SURE_DELETE_MESSAGES'));
                            if ($this->folder === Profiles_MessageHelper::FOLDER_NAME_INBOX) { echo $button('blockSender', xg_html('BLOCK_SENDER'), 'msgblock', xg_text('ARE_YOU_SURE_BLOCK_SENDERS')); } ?>
                        </p>
                        <ul id="xg_messages" class="xg_messages">
                            <?php foreach ($this->messages as $message) {
                                $others = $this->otherParties[$message->id];
                                $names = array_map(fn ($other) => isset($this->profiles[$other]) ? xg_username($this->profiles[$other]) : $other, $others);
                                $isOwn = $others && $others[0] !== $message->sender;
                                $isNew = ! $message->read && ! $isOwn;
                                $subject = Profiles_MessageHelper::formatSubjectForDisplay($message->subject); ?>
                                <li<?= $isNew ? ' class="is-new"' : '' ?>>
                                    <input type="checkbox" name="ids[]" value="<?= xnhtmlentities($message->id) ?>" aria-label="<?= xnhtmlentities($subject) ?>">
                                    <?php foreach ($others as $other) { if (isset($this->profiles[$other])) { xg_avatar($this->profiles[$other], 44); break; } } ?>
                                    <a href="<?= xnhtmlentities($this->_buildUrl('message', 'show', array('id' => $message->id, 'folder' => $this->folder, 'page' => $this->page))) ?>">
                                        <span class="xg_message_from"><?= xnhtmlentities(implode(', ', $names)) ?><?= $isOwn && count($message->recipients) > count($others) ? ' +' . (count($message->recipients) - count($others)) : '' ?></span>
                                        <small class="xg_lightfont"><?= $message->hasReplies ? '<span class="desc message-reply" title="' . xg_html('REPLIED') . '"></span> ' : '' ?><?= xg_elapsed_time($message->createdDate) ?></small>
                                        <span class="xg_message_text"><strong><?= xnhtmlentities($subject) ?></strong> <?= xnhtmlentities($message->bodyExcerpt) ?></span>
                                    </a>
                                </li>
                            <?php } ?>
                        </ul>
                    </form>
                    <?php XG_PaginationHelper::outputPagination($this->totalMessages, $this->pageSize);
                } ?>
            </div>
        </div>
    </div>
    <div class="xg_column xg_span-4 xg_last">
        <?php xg_sidebar($this); ?>
    </div>
</div>
<?php xg_footer(); ?>
