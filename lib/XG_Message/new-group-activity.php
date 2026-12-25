<?php
/**
 * Something new has happened in a group that the recipient follows.
 *
 * @param $mail XG_MessageLayout  the e-mail to add parts to
 * @param $message array  to (the recipient), appName, appTagline and appDescription
 * @param $subject string  what has happened, in one sentence
 * @param $object XN_Content|W_Content  the new Topic, Comment or GroupMembership
 * @param $group XN_Content|W_Content  the group
 * @param $url string  where to see it
 * @param $unfollowUrl string  the page on which the recipient can stop following the group
 */

$mail->heading($subject);
if ($object->type == 'Topic') { $mail->card(array('title' => $object->title, 'url' => $url, 'author' => $object->contributorName, 'text' => XG_MessageHelper::excerpt($object->description))); }
else { $mail->quote($object->type == 'Comment' ? XG_MessageHelper::excerpt($object->description) : '', $object->contributorName); }
$mail->button($url, xg_text('VIEW'), xg_text('TO_VIEW_THIS_ACTIVITY_GO_TO'));
$mail->link($unfollowUrl, xg_text('STOP_FOLLOWING'), xg_text('TO_STOP_FOLLOWING_GROUP_GO_TO'));
