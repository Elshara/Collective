<?php
/**
 * Somebody would like to join a group. Goes to the administrators of the group.
 *
 * @param $mail XG_MessageLayout  the e-mail to add parts to
 * @param $message array  to (the recipient), appName, appTagline and appDescription
 * @param $subject string  who would like to join what
 * @param $body string  the message of that person
 * @param $fromName string  the person's name
 * @param $requester XN_Profile  the person, if there is an account
 * @param $manageUrl string  the page on which the administrators decide
 */

$mail->heading($subject);
$mail->quote($body, $requester);
$mail->button($manageUrl, xg_text('VIEW_REQUEST'), xg_text('TO_APPROVE_OR_DENY_USER_REQUEST', $fromName));
