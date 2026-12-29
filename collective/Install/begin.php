<?php
namespace Collective;

/**
 * Prepares the private folder: keeps strangers out, gives the folder with the data a name that nobody can guess, and makes
 * the secret from which all keys come. Returns what is in the way, or ''.
 *
 *     putenv('COLLECTIVE_CONFIG=' . ($folder = $GLOBALS['directory'] . '/begin') . '/config.php'); Config::reload();
 *     Install::begin()  →  ''
 *     [is_file("$folder/.htaccess"), is_file("$folder/index.html"), strlen(Config::get('secret')) >= 32, (bool) preg_match('@/data-[0-9a-f]{16}/x$@', Config::privatePath('x'))]  →  [true, true, true, true]
 *     $before = Config::get('folder'); Install::begin();
 *     Config::get('folder') === $before  →  true
 *     putenv('COLLECTIVE_CONFIG=' . $GLOBALS['directory'] . '/config.php'); \fresh_network();
 */
return function (): string {
    $folder = dirname(Config::path());
    foreach ([$folder, Files::root()] as $needed) {
        if (! is_dir($needed) && ! @mkdir($needed, 0755, true) || ! is_writable($needed)) { return Checkups::get('storage')->do()[1] . ' ' . Checkups::get('storage')->do()[2]; }
    }
    // The folder in the package has these two; if it was made just now, or is elsewhere, it gets them as well
    foreach (['.htaccess' => "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nOrder deny,allow\nDeny from all\n</IfModule>\n", 'index.html' => '<!DOCTYPE html><title>Private</title><p>If you can read this in a browser, the server shows private files. See docs/DEPLOY.md.</p>'] as $name => $text) {
        if (! is_file("$folder/$name")) { @file_put_contents("$folder/$name", $text); }
    }
    if (($edition = Input::text('edition')) !== '' && (string) Config::get('edition') !== $edition && in_array($edition, ['2008', 'new'], true)) { Config::save(['installed' => false, 'edition' => $edition]); }
    if (! Config::get('secret') || ! Config::get('folder')) {
        Config::save(['installed' => false, 'folder' => Config::get('folder') ?: 'data-' . bin2hex(random_bytes(8)), 'secret' => Config::get('secret') ?: Crypto::token(32), 'cron_key' => Config::get('cron_key') ?: Crypto::token(18)]);
    }
    // The server has been looked at before the folder had its name
    @rmdir("$folder/setup/locks");
    @rmdir("$folder/setup");
    $data = rtrim(Config::privatePath(''), '/');
    return is_dir($data) || @mkdir($data, 0700, true) ? '' : t('The folder “{folder}” is missing and cannot be made.', ['folder' => $data]);
};
