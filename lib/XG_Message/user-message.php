<?php
/**
 * A member has sent the recipient a message.
 *
 * @param $mail XG_MessageLayout  the e-mail to add parts to
 * @param $message array  to (the recipient), appName, appTagline and appDescription
 * @param $profile XN_Profile  the sender
 * @param $body string  the message; empty if the administrators do not want it in e-mails
 */

$mail->heading(xg_text('USER_HAS_SENT_YOU_A_MESSAGE_ON_X', xg_username($profile), $message['appName']));
$mail->quote($body, $profile);
$recipient = XG_Cache::profiles($message['to']);
if ($recipient && User::isMember($recipient)) {
    $mail->button(W_Cache::getWidget('profiles')->buildUrl('message', 'listInbox'), xg_text('REPLY'), xg_text('TO_REPLY_CLICK_HERE_COLON'));
} else {
    $mail->button(XG_AuthorizationHelper::signUpUrl(xg_absolute_url('/'), null, $message['to']), xg_text('JOIN_NOW'), xg_text('TO_JOIN_CLICK_HERE'));
}
