<?php
/**
 * General privacy policy. It describes what this program does; the owner can replace it under Manage > Policies.
 *
 * @param $appName string  HTML
 * @param $contactUrl string  HTML
 */
$captchaServices = array('turnstile' => 'Cloudflare Turnstile', 'hcaptcha' => 'hCaptcha', 'recaptcha' => 'Google reCAPTCHA');
$captchaService = $captchaServices[(string) Collective_Config::get('captcha.service', '')] ?? null; ?>
<p>This page explains which data <?= $appName ?> keeps about you, why, and what you can do about it.</p>
<h2>What is kept</h2>
<ul>
    <li><strong>Your account:</strong> e-mail address, name, date of birth, and an encrypted form of your password from
        which the password cannot be read.</li>
    <li><strong>What you tell us about yourself:</strong> for example your picture, place, gender and answers to the
        questions on your profile page. You can leave out whatever is not marked as required.</li>
    <li><strong>What you post:</strong> blog posts, photos, videos, music, comments, events, messages, and who your
        friends are.</li>
    <li><strong>Technical data:</strong> when and from which address on the Internet you signed in and with which browser,
        to protect your account; and the usual log files of the web server.</li>
</ul>
<h2>What it is used for</h2>
<p>To run the site: to show your posts to the people you have chosen, to send you the e-mails you have asked for, and
    to prevent abuse. Your data is not sold.</p>
<h2>Who can see it</h2>
<p>Your profile and your posts can be seen by the people you choose in your settings<?= XG_App::appIsPrivate() ? '' : '. What you make visible to everyone can also be seen without signing in, and found with search engines' ?>.
    Your e-mail address and full date of birth are not shown to other members. Administrators can see everything they need to run the site.</p>
<h2>Cookies</h2>
<p>A cookie keeps you signed in, and others remember choices such as your language. They are necessary for
    the site to work. If the owner of the site has added other services, such as statistics, those may set their own cookies.</p>
<h2>Other services</h2>
<p>Videos and other content that members have embedded come from the services they were posted on, for example YouTube.
    When you open them, your browser connects to that service, and its privacy policy applies.<?= $captchaService ? ' The sign-up form uses ' . $captchaService . ' to keep programs out.' : '' ?></p>
<h2>How long</h2>
<p>As long as you are a member. When you leave, your account is deleted; you decide whether your posts are deleted too.</p>
<h2>Your rights</h2>
<p>You can see and correct your data in your settings at any time. You can also ask for a copy of it, object to its use, or ask for
    it to be deleted. Depending on where you live you may complain to a data protection authority.</p>
<h2>Contact</h2>
<p><a href="<?= $contactUrl ?>">Write to the administrators of <?= $appName ?></a>.</p>
