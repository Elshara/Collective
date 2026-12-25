<?php
/**
 * Somebody would like to become a member and must be approved.
 *
 * @param $mail XG_MessageLayout  the e-mail to add parts to
 * @param $message array  to (the recipient), appName, appTagline and appDescription
 * @param $joiner XN_Profile  that person
 */

$mail->heading(xg_text('YOU_HAVE_A_NEW_MEMBER_TO_APPROVE_ON_X', $message['appName']));
$mail->quote('', $joiner);
$mail->facts(array(xg_text('EMAIL_COLON') => $joiner->email));
$mail->button(W_Cache::getWidget('profiles')->buildUrl('profile', 'showPending', array('id' => $joiner->screenName)), xg_text('APPROVE'), xg_text('TO_APPROVE_XS_PROFILE_VISIT', xg_username($joiner)));
