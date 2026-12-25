<?php
/**
 * A member has invited somebody to a group.
 *
 * @param $mail XG_MessageLayout  the e-mail to add parts to
 * @param $message array  to (the recipient), appName, appTagline and appDescription
 * @param $fromProfile XN_Profile  the member
 * @param $body string  the member's own words; a standard text is used if empty
 * @param $url string  the address that accepts the invitation
 * @param $group XN_Content|W_Content  the group
 * @param $counters array  what there is in the group
 * @param $contents array  what there is on the network
 */

$mail->heading(xg_text('USER_HAS_INVITED_YOU_TO_JOIN_GROUP_ON_X', xg_username($fromProfile), $group->title, $message['appName']));
$mail->quote($body ?: xg_text('COME_JOIN_ME_ON_X_ON_Y', $group->title, $message['appName']), $fromProfile);
$mail->card(array('title' => $group->title, 'url' => $url, 'picture' => Group::iconUrl($group, 240), 'author' => $group->contributorName, 'notes' => $counters, 'text' => XG_MessageHelper::excerpt($group->description, 300)));
$mail->button($url, xg_text('JOIN_NOW'), xg_text('CHECK_OUT_X_ON_Y_COLON', $group->title, $message['appName']));
$mail->aboutNetwork($contents);
