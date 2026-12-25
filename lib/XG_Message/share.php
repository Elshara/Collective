<?php
/**
 * A member, or a visitor with their own mail program, tells somebody about a page.
 *
 * @param $mail XG_MessageLayout  the e-mail to add parts to
 * @param $message array  to (the recipient), appName, appTagline and appDescription
 * @param $fromProfile XN_Profile  the member; null for a visitor
 * @param $body string  the member's own words; a standard text is used if empty
 * @param $url string  the address of the page
 * @param $share_title string  the title of the page
 * @param $share_thumb string  optional address of a picture
 * @param $share_raw_type string  photo, album, video, topic, post, user or anything else
 * @param $share_raw_description string  HTML description
 * @param $share_content_author string  screen name of the person who has contributed it
 * @param $counters array  for a member's page, what that member has contributed
 * @param $contents array  what there is on the network
 */

$title = trim((string) $share_title);
$kinds = array('photo' => 'PHOTO', 'album' => 'ALBUM', 'video' => 'VIDEO', 'topic' => 'DISCUSSION', 'post' => 'POST', 'user' => 'PROFILE');
$labels = array('photo' => 'VIEW_THIS_PHOTO', 'video' => 'VIEW_THIS_VIDEO', 'topic' => 'VIEW_THIS_DISCUSSION', 'post' => 'VIEW_THIS_BLOG_ENTRY');
$kind = $kinds[$share_raw_type] ?? null;
if ($fromProfile) {
    $name = xg_username($fromProfile);
    if ($kind) { $mail->heading($title === '' ? xg_text("USER_WANTS_YOU_CHECK_OUT_THIS_$kind", $name) : xg_text("USER_WANTS_YOU_CHECK_OUT_$kind", $name, $title)); }
    else { $mail->heading($title === '' ? xg_text('USER_WANTS_YOU_CHECK_OUT_TITLE2', $name, $message['appName']) : xg_text('USER_WANTS_YOU_CHECK_OUT_TITLE', $name, $title)); }
}
$mail->quote($body ?: xg_text('CHECK_OUT_TITLE_ON_APPNAME', $title === '' ? $message['appName'] : $title, $message['appName']), $fromProfile);
$mail->card(array(
        'title' => $title,
        'url' => $url,
        'picture' => $share_thumb,
        'author' => $share_raw_type === 'user' ? '' : $share_content_author,
        'notes' => $counters,
        'text' => XG_MessageHelper::excerpt($share_raw_description, 200)));
$mail->button($url, xg_text($labels[$share_raw_type] ?? 'VIEW_PAGE'), xg_text($kind ? $kind . '_LINK' : 'LINK_COLON'));
$mail->aboutNetwork($contents ?? array());
