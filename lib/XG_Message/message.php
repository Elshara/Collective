<?php
/**
 * Any other message.
 *
 * @param $mail XG_MessageLayout  the e-mail to add parts to
 * @param $message array  to (the recipient), appName, appTagline and appDescription
 * @param $body string  the text
 * @param $url string  optional address to link to
 * @param $anchor string  optional label of the link
 */

$mail->text($body);
if ($url) { $mail->button($url, $anchor ?: xg_text('CLICK_HERE')); }
