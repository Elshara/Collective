<?php
/**
 * A banned member has written to the administrators.
 *
 * @param $mail XG_MessageLayout  the e-mail to add parts to
 * @param $message array  to (the recipient), appName, appTagline and appDescription
 * @param $subject string  that there is such a message
 * @param $body string  the message
 * @param $fromProfile XN_Profile  the banned member
 * @param $unblockUrl string  the page on which the administrators can remove the ban
 */

$mail->heading($subject);
$mail->quote($body, $fromProfile);
$mail->button($unblockUrl, xg_text('REMOVE_BAN'), xg_text('TO_UNBAN_USERNAME_GO_TO', xg_username($fromProfile)));
