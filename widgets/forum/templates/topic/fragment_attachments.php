<?php
/**
 * A list of file attachments.
 *
 * @param $attachedTo XN_Content|W_Content  An object which may have attachments
 */ ?>
 <dt><?= xg_html('ATTACHMENTS') ?></dt>
 <dd>
    <ul class="attachments">
        <?php
        foreach (Forum_FileHelper::getFileAttachments($attachedTo) as $fileAttachment) {
            $url = $this->_buildUrl('attachment', 'download', array('id' => $fileAttachment['id'])); ?>
            <li>
                <a href="<?= xnhtmlentities($url) ?>"><img src="<?= xnhtmlentities(Forum_HtmlHelper::attachmentIconUrl($fileAttachment['filename'])) ?>" alt="" /></a> <a href="<?= xnhtmlentities($url) ?>"><?= xnhtmlentities($fileAttachment['filename']) ?></a>, <?= xnhtmlentities(Forum_HtmlHelper::fileSizeDisplayText($fileAttachment['sizeInBytes'])) ?>
                <?php
                if (Forum_SecurityHelper::currentUserCanDeleteAttachments($attachedTo)) { ?>
                    &#160; <?= XG_ActionHelper::button($this->_buildUrl('attachment', 'delete', array('id' => $fileAttachment['id'], 'attachedTo' => $attachedTo->id)), xg_html('DELETE'), array('class' => 'desc delete', 'confirm' => xg_text('DELETE_ATTACHMENT_Q'), 'label' => xg_text('DELETE_ATTACHMENT'))) ?>
                <?php
                } ?>
            </li>
        <?php
        } ?>
    </ul>
</dd>
