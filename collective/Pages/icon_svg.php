<?php
namespace Collective;

/** The icon of the network in every size. */
return ['title' => 'Icon', 'at' => 'icon.svg', 'isData' => true, 'open' => true, 'starts' => false, 'keep' => 86400, 'type' => 'image/svg+xml', 'show' => static function (Page $page): ?string {
    if ((string) Setting::get('icon') !== '') { return $page->go('/icon?size=512', 302); }
    return Picture::sign((string) Setting::get('name'), (string) (Look::of()['accent'] ?? '#1d6b52'));
}];
