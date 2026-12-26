<?php
namespace Collective;

/**
 * Makes the page that says that a network needs an address of its own, and how to get one at this host.
 *
 *     $_SERVER['SCRIPT_NAME'] = '/community/install.php';
 *     $html = Install::folder(); $_SERVER['SCRIPT_NAME'] = '/index.php';
 *     [str_contains($html, 'community.network.example'), str_contains($html, NF_APP_BASE)]  →  [true, true]
 */
return function (): string {
    $address = preg_replace('/[^a-z0-9-]+/', '-', strtolower(basename(Request::directory()))) . '.' . preg_replace('/^www\.|:\d+$/', '', Request::sentHost());
    return Install::frame(t('The network needs an address of its own'), [Html::div(['class' => 'card'],
        Html::p(t('It is in a folder of a website now. It needs a domain or a subdomain, such as {address}, so that its addresses are short and nothing gets in the way of the other website.', ['address' => $address])),
        Html::p(Host::says('address', ['address' => $address, 'folder' => NF_APP_BASE])),
        Html::p(Html::a(t('Then go on there'), ['href' => (Request::sentSecurely() ? 'https://' : 'http://') . "$address/install.php", 'class' => 'button main-button'])))]);
};
