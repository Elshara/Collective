<?php
/**
 * Somebody has commented on what the recipient has contributed.
 *
 * @param $mail XG_MessageLayout  the e-mail to add parts to
 * @param $message array  to (the recipient), appName, appTagline and appDescription
 * @param $activity string  what has happened, in one sentence
 * @param $viewActivity string  a sentence that introduces the link
 * @param $content XN_Content|W_Content  what has been commented on
 * @param $comment XN_Content|W_Content  optional comment
 * @param $url string  where to read it
 * @param $thumb string  optional address of a picture
 */

$mail->heading($activity);
if ($comment) { $mail->quote(XG_MessageHelper::excerpt($comment->description), $comment->contributorName); }
if ($thumb) { $mail->card(array('title' => $content->title, 'url' => $url, 'picture' => $thumb)); }
$mail->button($url, xg_text('VIEW_COMMENT'), $viewActivity ?? '');
