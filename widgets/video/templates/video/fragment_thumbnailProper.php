<?php
// Renders the picture of a video, with a link to its page
//
// @param video       The video whose thumb to show
// @param thumbWidth  The width of the thumb
// @param imgClass
$duration = Video::getDuration($video); ?>
<a class="xg_video_thumb" href="<?= xnhtmlentities($this->_buildUrl('video', 'show', array('id' => $video->id))) ?>"><img <?= $imgClass ? 'class="' . $imgClass . '" ' : '' ?>src="<?= xnhtmlentities(Video_VideoHelper::thumbnailUrl($video, $thumbWidth, round($thumbWidth * 9 / 16))) ?>" alt="<?= xnhtmlentities(Video_HtmlHelper::alternativeText($video)) ?>" width="<?= $thumbWidth ?>" height="<?= round($thumbWidth * 9 / 16) ?>" loading="lazy" /><?= $duration ? '<span>' . $duration . '</span>' : '' ?></a>
