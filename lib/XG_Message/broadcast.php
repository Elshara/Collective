<?php
/**
 * An administrator has written to all members of the network.
 *
 * @param $mail XG_MessageLayout  the e-mail to add parts to
 * @param $message array  to (the recipient), appName, appTagline and appDescription
 * @param $body string  the message
 * @param $fromProfile XN_Profile  the administrator
 */

$mail->heading(xg_text('MESSAGE_TO_ALL_MEMBERS_OF_X', $message['appName']));
$mail->quote($body, $fromProfile);
$mail->button('/', xg_text('VISIT_X', $message['appName']));
