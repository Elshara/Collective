<?php
namespace Collective;

/**
 * Says where to find on this host what is needed, step by step. Several names become one sentence.
 *
 *     Host::says('part', ['name' => 'gd'], Hosts::get('cpanel'))  →  'In cPanel, open “Select PHP Version”, then “Extensions”, and tick “gd”. If there is no such page, ask your host to switch it on.'
 *     str_contains(Host::says('part', ['name' => ['gd', 'intl']], Hosts::get('cpanel')), 'tick “gd”, “intl”.')  →  true
 *     preg_match('/php[\d.]+-xml php[\d.]+-gd$/', Host::says('part', ['name' => ['dom', 'xmlreader', 'gd']], Hosts::get('debian')))  →  1
 *     Host::says('part', ['name' => 'dom'], Hosts::get('docker'))  →  Host::says('part', ['name' => 'dom'], Hosts::get('any'))
 *     Host::says('address', ['address' => 'friends.example.com', 'folder' => '/srv/friends'], Hosts::get('debian'))  →  'In the panel of your host, create the subdomain friends.example.com. As its folder, enter /srv/friends'
 */
return function (string $what, array $values = [], ?Word $host = null): string {
    $host ??= Host::here();
    // Packages have names of their own; '' if this part always comes with PHP there
    $names = (array) ($values['name'] ?? []);
    $packages = array_values(array_unique(array_filter(array_map(static fn ($name) => $host->names[$name] ?? $name, $names), 'strlen')));
    if ($names && ! $packages) { [$host, $packages] = [Hosts::get('any'), $names]; }
    // Only the word with the name is repeated: “gd”, “intl” or php8.3-gd php8.3-intl
    $text = preg_replace_callback('/“\{name\}”|[\w{}.-]*\{name\}/u', static fn ($match) => implode($match[0][0] === "\xE2" ? ', ' : ' ', array_map(static fn ($name) => str_replace('{name}', $name, $match[0]), $packages)), t((string) $host->$what));
    unset($values['name']);
    $all = $values + ['here' => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION, 'file' => (string) php_ini_loaded_file() ?: 'php.ini', 'version' => '8.4'];
    return strtr($text, array_combine(array_map(static fn ($name) => '{' . $name . '}', array_keys($all)), array_map('strval', $all)));
};
