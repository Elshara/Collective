<?php
/**
 * The e-mail address of an account has been changed. Goes to the old and the new address.
 *
 * @param $mail XG_MessageLayout  the e-mail to add parts to
 * @param $message array  to (the recipient), appName, appTagline and appDescription
 * @param $subject string  that it has been changed
 * @param $signInUrl string  the sign-in page
 * @param $undoUrl string  for the old address: the page that changes it back
 */

$mail->heading($subject);
if ($undoUrl) { $mail->button($undoUrl, xg_text('CHANGE_IT_BACK'), xg_text('IF_DID_NOT_CHANGE_EMAIL_ADDRESS')); }
else { $mail->button($signInUrl, xg_text('SIGN_IN'), xg_text('CLICK_HERE_TO_SIGN_IN_WITH_YOUR_NEW_EMAIL_ADDRESS')); }
