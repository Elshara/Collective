<?php
/**
 * The administrators have approved somebody's membership.
 *
 * @param $mail XG_MessageLayout  the e-mail to add parts to
 * @param $message array  to (the recipient), appName, appTagline and appDescription
 * @param $profile XN_Profile  the new member
 */

$mail->heading(xg_text('CONGRATULATIONS_BANG_YOUR_X_MEMBERSHIP_HAS_BEEN_APPROVED', $message['appName']));
$mail->button('/?' . XG_App::SIGN_IN_IF_SIGNED_OUT . '=1', xg_text('SIGN_IN'), xg_text('YOU_CAN_NOW_SIGN_IN_USING_YOUR_EMAIL_ADDRESS_HERE'));
$mail->aboutNetwork();
