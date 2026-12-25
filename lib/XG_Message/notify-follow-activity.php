<?php
/**
 * There is something new about something the recipient follows.
 *
 * @param $mail XG_MessageLayout  the e-mail to add parts to
 * @param $message array  to (the recipient), appName, appTagline and appDescription
 * @param $activity string  what has happened, in one sentence
 * @param $viewActivity string  a sentence that introduces the link
 * @param $content XN_Content|W_Content  what has been commented on
 * @param $comment XN_Content|W_Content  optional comment or reply
 * @param $isReply boolean  whether it is a reply in a discussion
 * @param $type string  what the recipient follows, e.g., "blog post"
 * @param $url string  where to read it
 * @param $unfollowLink string  the page on which the recipient can stop following
 * @param $thumb string  optional address of a picture
 */

$mail->heading($activity);
if ($comment) { $mail->quote(XG_MessageHelper::excerpt($comment->description), $comment->contributorName); }
if ($thumb) { $mail->card(array('title' => $content->title, 'url' => $url, 'picture' => $thumb)); }
$mail->button($url, xg_text($isReply ? 'VIEW_REPLY' : 'VIEW_COMMENT'), $viewActivity ?? '');
$mail->link($unfollowLink, xg_text('STOP_FOLLOWING'), xg_text('TO_STOP_FOLLOWING_THIS_X_GO_TO', mb_strtolower($type)));
