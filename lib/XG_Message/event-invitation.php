<?php
/**
 * A member has invited somebody to an event.
 *
 * @param $mail XG_MessageLayout  the e-mail to add parts to
 * @param $message array  to (the recipient), appName, appTagline and appDescription
 * @param $fromProfile XN_Profile  the member
 * @param $body string  the member's own words; a standard text is used if empty
 * @param $url string  the address of the event
 * @param $event XN_Content|W_Content  the event
 * @param $contents array  what there is on the network
 */

$mail->heading(xg_text('USER_INVITED_YOU_TO_EVENT', xg_username($fromProfile), $event->title, $message['appName']));
$mail->quote($body ?: xg_text('CHECK_OUT_TITLE_ON_APPNAME', $event->title, $message['appName']), $fromProfile);
$mail->card(array('title' => $event->title, 'url' => $url, 'picture' => Events_TemplateHelper::photoUrl($event, 240), 'text' => XG_MessageHelper::excerpt($event->description, 300)));
$mail->facts(array(
        xg_text('TIME_COLON') => Collective_Text::fromHtml(Events_TemplateHelper::startDate($event, true)),
        xg_text('LOCATION_COLON') => Events_TemplateHelper::location($event, true, false),
        xg_text('ORGANIZED_BY_COLON') => Events_TemplateHelper::organizedBy($event, true, false)));
$mail->button($url, xg_text('VIEW_THIS_EVENT'), xg_text('SEE_DETAILS_AND_RSVP', $message['appName']));
$mail->aboutNetwork($contents);
