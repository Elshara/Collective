<?php
/**
 * Somebody has started a discussion.
 *
 * @param $mail XG_MessageLayout  the e-mail to add parts to
 * @param $message array  to (the recipient), appName, appTagline and appDescription
 * @param $topic XN_Content|W_Content  the discussion
 * @param $url string  its address
 * @param $unfollowUrl string  the page on which the recipient can stop these e-mails
 */

$mail->heading(xg_text('X_STARTED_THE_DISCUSSION_Y', xg_username($topic->contributorName), $topic->title));
$mail->quote(XG_MessageHelper::excerpt($topic->description), $topic->contributorName);
$mail->button($url, xg_text('VIEW_THIS_DISCUSSION'), xg_text('TO_VIEW_THIS_DISCUSSION_GO_TO'));
$mail->link($unfollowUrl, xg_text('STOP_FOLLOWING'), xg_text('TO_STOP_BEING_NOTIFIED_OF_NEW_DISCUSSIONS_GO_TO'));
