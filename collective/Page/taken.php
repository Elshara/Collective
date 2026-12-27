<?php
namespace Collective;

/**
 * Returns whether an address cannot be chosen for a space or a page, because something is there already.
 *
 *     [Page::taken('manage'), Page::taken('photos'), Page::taken('gardening-in-winter')]  →  [true, true, false]
 */
return function (string $name): bool {
    $name = mb_strtolower($name);
    if (in_array($name, ['files', 'collective', 'runtime', 'lib', 'widgets', 'instances', 'docs', 'test', 'tests', 'extensions', 'private', 'build', 'xn', 'xn_private', 'xn_resources', 'www', 'admin', 'administrator', 'root', 'owner', 'moderator', 'support', 'system', 'null', 'undefined', 'api', 'do', 'part', 'inbox', 'outbox', 'index', 'install', 'cron', 'manage', 'well-known', 'nodeinfo', 'sitemap', 'robots', 'feed', 'home', 'news', 'about', 'contact', 'terms', 'privacy', 'login', 'signup', 'logout', 'settings'], true)) { return true; }
    if (in_array($name, Reader::names('Pages'), true) || is_file(dirname(ROOT) . "/$name.php")) { return true; }
    foreach (Kinds::all() as $kind) { if ($name === $kind->address || $name === $kind->prefix) { return true; } }
    return (bool) Db::value('SELECT id FROM {idea} WHERE name = ? AND kind IN (\'space\', \'page\', \'person\') LIMIT 1', [$name]);
};
