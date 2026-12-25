<?php
/**
 * Somebody has contributed something that must be approved.
 *
 * @param $mail XG_MessageLayout  the e-mail to add parts to
 * @param $message array  to (the recipient), appName, appTagline and appDescription
 * @param $content XN_Content|W_Content  what has been contributed
 * @param $type string  what it is, e.g., "photo"
 * @param $moderationUrl string  the page on which it can be approved
 * @param $thumb string  optional address of a picture
 */

$mail->heading(mb_strlen((string) $content->title) ? xg_text('YOU_HAVE_A_NEW_X_TITLE_TO_APPROVE_ON_Y', $type, $content->title, $message['appName']) : xg_text('YOU_HAVE_A_NEW_X_TO_APPROVE_ON_Y', $type, $message['appName']));
if ($content->type == 'Comment') { $mail->quote(XG_MessageHelper::excerpt($content->description), $content->contributorName); }
else { $mail->card(array('title' => $content->title, 'url' => $moderationUrl, 'picture' => $thumb, 'author' => $content->contributorName, 'text' => XG_MessageHelper::excerpt($content->description, 300))); }
$mail->button($moderationUrl, xg_text('APPROVE'), xg_text('TO_APPROVE_THIS_X_VISIT', $type));
