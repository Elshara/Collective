<?php
/**
 * Somebody whom the recipient has invited has joined.
 *
 * @param $mail XG_MessageLayout  the e-mail to add parts to
 * @param $message array  to (the recipient), appName, appTagline and appDescription
 * @param $joiner XN_Profile  the new member
 */

$mail->heading(xg_text('X_IS_NOW_A_MEMBER_OF_Y', xg_username($joiner), $message['appName']));
$mail->quote('', $joiner);
$mail->button(User::quickProfileUrl($joiner->screenName), xg_text('VIEW_PAGE'), xg_text('WANT_TO_ADD_A_WELCOME_MESSAGE_FOR_X_ON_THEIR_PROFILE_GO_TO', xg_username($joiner)));
