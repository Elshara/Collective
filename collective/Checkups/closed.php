<?php
namespace Collective;

return ['title' => 'Private files', 'icon' => 'lock', 'order' => 11, 'isSlow' => true, 'do' => static function (): ?array {
    // Asks for a harmless file next to the settings, as a stranger would
    $folder = dirname(Config::path());
    $name = is_file("$folder/index.html") ? 'index.html' : 'main-private-configuration.xml';
    if (dirname($folder) !== NF_APP_BASE || ! is_file("$folder/$name") || \Collective_Settings::get('jobs.loopback') === '0') { return null; }
    $reply = Http::self('/' . basename($folder) . "/$name", ['timeout' => 5, 'address' => \Collective_Settings::get('jobs.address') ?: null, 'headers' => ['X-Collective-Job' => '1']]);
    if ($reply['status'] === 0) { return null; }
    return $reply['status'] === 200 && $reply['body'] === file_get_contents("$folder/$name")
        ? ['warn', t('The server would show private files to anyone who knows what they are called. Nobody can guess their names, but it is better to close the folder “{folder}”.', ['folder' => basename($folder)]), t('Ask your host to allow files called “.htaccess”. For nginx, the rules are in docs/DEPLOY.md.')]
        : ['good', t('Nobody can open the settings and the data from outside.')];
}];
