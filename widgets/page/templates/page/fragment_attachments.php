<?php
/**
 * A list of file attachments.
 *
 * @param $attachedTo XN_Content|W_Content  An object which may have attachments
 */
if (xg_count(Page_FileHelper::getFileAttachments($attachedTo))) { ?>
    <h4><?= xg_html('ATTACHMENTS') ?></h4>
    <ul class="attachments">
        <?php
        foreach (Page_FileHelper::getFileAttachments($attachedTo) as $fileAttachment) {
            $url = $this->_buildUrl('attachment', 'download', array('id' => $fileAttachment['id'])); ?>
            <li>
                <a href="<?= xnhtmlentities($url) ?>"><img src="<?= xnhtmlentities(Page_HtmlHelper::attachmentIconUrl($fileAttachment['filename'])) ?>" alt="" /></a> <a href="<?= xnhtmlentities($url) ?>"><?= xnhtmlentities($fileAttachment['filename']) ?></a>, <?= xnhtmlentities(Page_HtmlHelper::fileSizeDisplayText($fileAttachment['sizeInBytes'])) ?>
                <?php
                if (Page_SecurityHelper::currentUserCanDeleteAttachments($attachedTo)) { ?>
                    <?= XG_ActionHelper::button($this->_buildUrl('attachment', 'delete', array('id' => $fileAttachment['id'], 'attachedTo' => $attachedTo->id, 'target' => XG_HttpHelper::currentUrl())), xg_html('DELETE'), array('class' => 'desc delete', 'confirm' => xg_text('DELETE_ATTACHMENT_Q'), 'label' => xg_text('DELETE_ATTACHMENT'))) ?>
                <?php
                } ?>
            </li>
        <?php
        } ?>
    </ul>
<?php
}
