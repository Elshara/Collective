<?php
/**
 * Somebody has joined the network.
 *
 * @param $mail XG_MessageLayout  the e-mail to add parts to
 * @param $message array  to (the recipient), appName, appTagline and appDescription
 * @param $profile XN_Profile  the new member
 */

$mail->heading(xg_text('WELCOME_TO_X_THANK_YOU_FOR_JOINING', $message['appName']));
$mail->text($message['appDescription']);
$mail->button('/?' . XG_App::SIGN_IN_IF_SIGNED_OUT . '=1', xg_text('VISIT_X', $message['appName']), xg_text('YOU_CAN_SIGN_IN_USING_EMAIL_HERE', $profile->email));
