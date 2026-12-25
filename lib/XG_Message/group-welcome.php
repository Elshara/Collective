<?php
/**
 * Somebody has joined a group.
 *
 * @param $mail XG_MessageLayout  the e-mail to add parts to
 * @param $message array  to (the recipient), appName, appTagline and appDescription
 * @param $profile XN_Profile  the new member
 * @param $group XN_Content|W_Content  the group
 */

$url = XG_GroupHelper::buildUrl('groups', 'group', 'show', array('id' => $group->id));
$mail->heading(xg_text('WELCOME_TO_THE_GROUP_X_ON_Y', $group->title, $message['appName']));
$mail->card(array('title' => $group->title, 'url' => $url, 'picture' => Group::iconUrl($group, 240), 'text' => XG_MessageHelper::excerpt($group->description, 200)));
$mail->button($url, xg_text('VIEW_GROUP'), xg_text('TO_VIEW_THIS_GROUP_VISIT'));
