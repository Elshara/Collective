<?php
/**
 * A member has invited somebody to the network.
 *
 * @param $mail XG_MessageLayout  the e-mail to add parts to
 * @param $message array  to (the recipient), appName, appTagline and appDescription
 * @param $fromProfile XN_Profile  the member
 * @param $body string  the member's own words; a standard text is used if empty
 * @param $url string  the address that accepts the invitation
 * @param $members array  screen names of members to show
 * @param $contents array  what there is on the network
 */

$mail->heading(xg_text('USER_HAS_INVITED_YOU_TO_JOIN_NETWORK', xg_username($fromProfile), $message['appName']));
$mail->quote($body ?: xg_text('COME_JOIN_ME_ON_X_EXCL', $message['appName']), $fromProfile);
$mail->button($url, xg_text('JOIN_NOW'), xg_text('CLICK_LINK_BELOW_TO_JOIN_COLON'));
$mail->people(xg_text('MEMBERS_ALREADY_ON_X', $message['appName']), $members);
$mail->aboutNetwork($contents);
