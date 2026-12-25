<?php
/**
 * An administrator of a group has written to all its members.
 *
 * @param $mail XG_MessageLayout  the e-mail to add parts to
 * @param $message array  to (the recipient), appName, appTagline and appDescription
 * @param $body string  the message
 * @param $fromProfile XN_Profile  the administrator
 * @param $group XN_Content|W_Content  the group
 * @param $groupUrl string  its address
 */

$mail->heading(xg_text('A_MESSAGE_FROM_USERNAME_TO_GROUPNAME_ON_APPNAME', xg_username($fromProfile), $group->title, $message['appName']));
$mail->quote($body, $fromProfile);
$mail->button($groupUrl, xg_text('VIEW_GROUP'), xg_text('VISIT_GROUP_AT', $group->title));
