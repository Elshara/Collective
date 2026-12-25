<?php
/**
 * Somebody reports a problem to the administrators.
 *
 * @param $mail XG_MessageLayout  the e-mail to add parts to
 * @param $message array  to (the recipient), appName, appTagline and appDescription
 * @param $category string  what kind of problem
 * @param $body string  the message
 * @param $url string  the page with the problem
 * @param $sender XN_Profile  the member; null if signed out
 * @param $email string  address of a visitor who would like an answer; may be missing
 * @param $browser string  the name with which the member's browser introduces itself
 */

$mail->heading(xg_text('X_REPORTED_THE_FOLLOWING_ISSUE_ON_Y', $sender ? xg_username($sender) : xg_text('SOMEBODY'), $message['appName']));
$mail->facts(array(xg_text('ISSUE_COLON') => $category, xg_text('URL_REPORTED_COLON') => $url));
$mail->quote($body, $sender);
if ($url) { $mail->button($url, xg_text('VIEW_PAGE')); }
if ($sender) { $mail->link(W_Cache::getWidget('profiles')->buildUrl('message', 'new', array('screenName' => $sender->screenName)), xg_text('SEND_MESSAGE'), xg_text('SEND_X_A_MESSAGE_HERE', xg_username($sender))); }
$mail->facts(array(xg_text('EMAIL_ADDRESS') => $email ?? '', xg_text('ADDITIONAL_INFORMATION_COLON') => $browser));
