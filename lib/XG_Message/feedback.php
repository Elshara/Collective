<?php
/**
 * A member tells the administrators what they think of the network.
 *
 * @param $mail XG_MessageLayout  the e-mail to add parts to
 * @param $message array  to (the recipient), appName, appTagline and appDescription
 * @param $heading string  who has written
 * @param $body string  the message
 * @param $sender XN_Profile  the member; null if signed out
 * @param $email string  address of a visitor who would like an answer; may be missing
 * @param $browser string  the name with which the member's browser introduces itself
 */

$mail->heading($heading);
$mail->quote($body, $sender);
if ($sender) { $mail->button(W_Cache::getWidget('profiles')->buildUrl('message', 'new', array('screenName' => $sender->screenName)), xg_text('SEND_MESSAGE'), xg_text('SEND_X_A_MESSAGE_HERE', xg_username($sender))); }
$mail->facts(array(xg_text('EMAIL_ADDRESS') => $email ?? '', xg_text('ADDITIONAL_INFORMATION_COLON') => $browser));
