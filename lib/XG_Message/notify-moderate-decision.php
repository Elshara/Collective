<?php
/**
 * What the recipient has contributed has been approved.
 *
 * @param $mail XG_MessageLayout  the e-mail to add parts to
 * @param $message array  to (the recipient), appName, appTagline and appDescription
 * @param $content XN_Content|W_Content  what has been contributed
 * @param $type string  what it is, e.g., "photo"
 * @param $thumb string  optional address of a picture
 */

$url = '/xn/detail/' . $content->id;
$mail->heading(mb_strlen((string) $content->title) ? xg_text('YOUR_X_Y_HAS_BEEN_APPROVED_ON_Z', $type, $content->title, $message['appName']) : xg_text('YOUR_X_HAS_BEEN_APPROVED_ON_Y', $type, $message['appName']));
if ($thumb) { $mail->card(array('title' => $content->title, 'url' => $url, 'picture' => $thumb)); }
$mail->button($url, xg_text('VIEW'), xg_text('TO_VIEW_YOUR_X_VISIT', $type));
