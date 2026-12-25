<?php
/**
 * Somebody would like to be invited to the network. Goes to the administrators.
 *
 * @param $mail XG_MessageLayout  the e-mail to add parts to
 * @param $message array  to (the recipient), appName, appTagline and appDescription
 * @param $body string  the message of that person
 * @param $fromName string  the person's name
 * @param $requester XN_Profile  the person, if there is an account
 * @param $inviteUrl string  the page on which the administrators invite the person
 */

$mail->heading(xg_text('X_HAS_REQUESTED_AN_INVITATION', $fromName, $message['appName']));
$mail->quote($body, $requester);
$mail->button($inviteUrl, xg_text('SEND_INVITE'), xg_text('SEND_AN_INVITATION_TO_X', $fromName) . ':');
