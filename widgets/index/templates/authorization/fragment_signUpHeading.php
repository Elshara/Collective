<?php
/**
 * Top portion of a sign-up form.
 *
 * @param $title string  heading text
 * @param $target string  (optional) URL to go to after sign-up
 * @param $groupToJoin string - (optional) URL of the group to make the user a member of
 * @param $invitation XN_Invitation  (optional) invitation for the current user
 */
$message = XG_App::membersAreModerated() ? 'APPLY_FOR_MEMBERSHIP_SIGN_IN' : 'IF_ALREADY_MEMBER_SIGN_IN';
$inviter = $invitation ? XG_Cache::profiles($invitation->inviter) : null;
$appName = xnhtmlentities(XN_Application::load()->name); ?>
<h1><?= $inviter ? xg_html('USERNAME_INVITED_YOU_TO_JOIN_APPNAME', xnhtmlentities(XG_UserHelper::getFullName($inviter)), $appName) : xnhtmlentities($title) ?></h1>
<p><?= xg_html($message, 'href="' . xnhtmlentities(XG_AuthorizationHelper::signInUrl($target, $groupToJoin)) . '"') ?></p>
