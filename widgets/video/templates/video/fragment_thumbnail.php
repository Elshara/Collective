<?php
/**
 * @param video
 * @param editable
 * @param deleteUrl
 * @param deleteText
 * @param deleteConfirmQuestion
 */ ?>
<div class="video">
    <p class="video_thumb">
        <?php $this->renderPartial('fragment_thumbnailProper', 'video', array('video' => $video, 'thumbWidth' => 150)); ?>
    </p>
    <div class="video_description">
        <h3><a href="<?= xnhtmlentities($this->_buildUrl('video', 'show', array('id' => $video->id))) ?>"><?= xnhtmlentities($video->title) ?></a></h3>
        <p><?= Video_HtmlHelper::averageRating($video->my->ratingAverage, $video->my->ratingCount) ?></p>
        <?php
        $descriptionHtml = Video_HtmlHelper::excerpt($video->description, 100, $this->_buildUrl('video', 'show', '?id=' . $video->id), $excerpted);
        ?>
        <p class="description"><?= $descriptionHtml ? $descriptionHtml : '<em>' . xg_html('NO_DESCRIPTION') . '</em>' ?></p>
        <?php
        $commentCounts = Comment::getCounts($video) ?>
        <p><small>
            <?= xg_html('ADDED_ON_DATE_BY_X', Video_HtmlHelper::prettyDate($video->createdDate), Video_HtmlHelper::linkedScreenName($video->contributorName, FALSE, FALSE)) ?>
            <strong><a href="<?= $this->_buildUrl('video', 'show') . '?id=' . $video->id ?>#comments"><?= str_replace(' ', '&nbsp;', xg_html('N_COMMENTS', $commentCounts['commentCount'])) ?></a></strong>
        </small></p>
        <?php if ($editable || $deleteUrl) { ?>
            <p><small><?php if ($editable) { ?><a class="desc edit" href="<?= xnhtmlentities($this->_buildUrl('video', 'edit', array('id' => $video->id))) ?>"><?= xg_html('EDIT') ?></a> <?php } ?>
            <?php if ($deleteUrl) { echo XG_ActionHelper::button(sprintf($deleteUrl, $video->id), $deleteText, array('confirm' => html_entity_decode($deleteConfirmQuestion, ENT_QUOTES, 'UTF-8'), 'back' => true)); } ?></small></p>
        <?php } ?>
    </div>
</div>