<?php
/**
 * Somebody has forgotten the password.
 *
 * @param $mail XG_MessageLayout  the e-mail to add parts to
 * @param $message array  to (the recipient), appName, appTagline and appDescription
 * @param $fullName string  that person's name
 */

list($before, $after) = explode('#{URL}', xg_text('RESET_PASSWORD_EMAIL_BODY', $fullName, $message['appName']), 2) + array('', '');
$mail->text(trim($before));
$mail->button('#{URL}', xg_text('CREATE_NEW_PASSWORD'));
$mail->text(trim($after));
