<?php
/**
 * Somebody has accepted the recipient's friend request.
 *
 * @param $mail XG_MessageLayout  the e-mail to add parts to
 * @param $message array  to (the recipient), appName, appTagline and appDescription
 * @param $profile XN_Profile  the new friend
 */

$mail->heading(xg_text('X_HAS_ACCEPTED_YOUR_FRIEND_REQUEST', xg_username($profile), $message['appName']));
$mail->quote('', $profile);
$mail->button(User::quickProfileUrl($profile->screenName), xg_text('VIEW_PAGE'), xg_text('VIEW_XS_PAGE_ON_Y', xg_username($profile), $message['appName']) . ':');
