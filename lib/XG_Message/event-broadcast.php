<?php
/**
 * The organizer of an event has written to its guests.
 *
 * @param $mail XG_MessageLayout  the e-mail to add parts to
 * @param $message array  to (the recipient), appName, appTagline and appDescription
 * @param $body string  the message
 * @param $fromProfile XN_Profile  the organizer
 * @param $event XN_Content|W_Content  the event
 * @param $eventUrl string  its address
 */

$mail->heading(xg_text('A_MESSAGE_FROM_USERNAME_TO_EVENTNAME_ON_APPNAME', xg_username($fromProfile), $event->title, $message['appName']));
$mail->quote($body, $fromProfile);
$mail->button($eventUrl, xg_text('VIEW_THIS_EVENT'), xg_text('VISIT_EVENT_AT', $event->title));
