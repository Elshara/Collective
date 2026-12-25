<?php
/**
 * An application has sent a message on behalf of a member.
 *
 * @param $mail XG_MessageLayout  the e-mail to add parts to
 * @param $message array  to (the recipient), appName, appTagline and appDescription
 * @param $profile XN_Profile  the member
 * @param $body string  the message
 * @param $osAppTitle string  the name of the application
 */

$mail->heading(xg_text('MESSAGE_SENT_ON_BEHALF_BY_APP', xg_username($profile), $osAppTitle));
$mail->quote($body, $profile);
$mail->button(W_Cache::getWidget('profiles')->buildUrl('message', 'listAlerts'), xg_text('VIEW'), xg_text('TO_VIEW_CLICK_HERE_COLON'));
