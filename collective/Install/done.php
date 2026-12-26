<?php
namespace Collective;

/**
 * Makes the page that everybody sees who opens install.php once there is a network.
 *
 *     str_contains(Install::done(), 'href="/"')  →  true
 */
return function (): string {
    return Install::frame(t('This network has been set up'), [Html::div(['class' => 'card'],
        Html::p(Html::a(t('Go to {network}', ['network' => (string) Setting::get('name')]), ['href' => '/', 'class' => 'button main-button'])),
        Html::p(t('Was it not you? Then somebody was faster. Delete the folder “private” in the file manager of your host, and open this page again: it begins anew.'), ['class' => 'muted']))]);
};
