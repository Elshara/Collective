<?php
/**
 * Somebody would like to be the recipient's friend.
 *
 * @param $mail XG_MessageLayout  the e-mail to add parts to
 * @param $message array  to (the recipient), appName, appTagline and appDescription
 * @param $profile XN_Profile  who has sent the friend request
 * @param $body string  that person's message
 */

$mail->heading(xg_text('X_HAS_ADDED_YOU_AS_A_FRIEND_ON_Y', xg_username($profile), $message['appName']));
$mail->quote($body, $profile);
$mail->button(W_Cache::getWidget('profiles')->buildUrl('friendrequest', 'listReceived', array('c' => 1)), xg_text('VIEW_FRIEND_REQUEST'), xg_text('TO_ACCEPT_THIS_FRIEND_REQUEST_VISIT'));
