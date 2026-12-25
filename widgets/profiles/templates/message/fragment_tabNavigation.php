<?php
/**
 * The folders with messages, and the link for writing a new one.
 */
$numUnread = Profiles_MessageHelper::getInboxUnreadMessageCount(); ?>
<ul class="page_tabs">
    <?php foreach (Profiles_MessageHelper::FOLDERS as $folder) {
        $isCurrent = $folder === $this->folder && ! $this->action; ?>
        <li<?= $isCurrent ? ' class="this"' : '' ?>><a href="<?= xnhtmlentities($this->_buildUrl('message', "list$folder")) ?>"<?= $isCurrent ? ' aria-current="page"' : '' ?>><?=
                $folder === Profiles_MessageHelper::FOLDER_NAME_INBOX && $numUnread ? xg_html('INBOX_N_TAB_TEXT', 'class="xg_unread"', $numUnread) : xg_html(strtoupper($folder)) ?></a></li>
    <?php } ?>
    <li class="right<?= $this->action === Profiles_MessageHelper::COMPOSE_NEW ? ' this' : '' ?>"><a class="desc add" href="<?= xnhtmlentities($this->_buildUrl('message', 'new')) ?>"><?= xg_html('COMPOSE') ?></a></li>
</ul>
