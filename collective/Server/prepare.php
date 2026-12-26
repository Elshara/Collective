<?php
namespace Collective;

/**
 * Writes the rules into the file that the web server reads by itself. What others have written there, such as the choice of
 * the PHP version by the panel of the host, stays as it is. If the server refuses them, they are taken back. Returns
 * whether they are there now.
 *
 *     $folder = $GLOBALS['directory'] . '/rules'; mkdir($folder);
 *     Server::prepare($folder, Servers::get('nginx'))  →  false
 *     Server::prepare($folder, Servers::get('apache'))  →  true
 *     file_get_contents("$folder/.htaccess") === Servers::get('apache')->rules() . "\n"  →  true
 *     file_put_contents("$folder/.htaccess", "# php -- BEGIN of the host\nAddHandler x .php\n# BEGIN Collective\nold\n# END Collective\n# after\n") > 0  →  true
 *     Server::prepare($folder, Servers::get('litespeed'));
 *     $text = file_get_contents("$folder/.htaccess");
 *     [str_starts_with($text, "# php -- BEGIN of the host\nAddHandler x .php\n# BEGIN Collective\n"), str_contains($text, "\nold\n"), str_ends_with($text, "\n# END Collective\n# after\n")]  →  [true, false, true]
 */
return function (string $folder = NF_APP_BASE, ?Word $server = null): bool {
    // In the terminal, the web server is not known; the file does no harm to those that do not read it
    $server ??= PHP_SAPI === 'cli' ? Servers::get('apache') : Server::here();
    if (! $server->file) { return false; }
    $path = "$folder/$server->file";
    $rules = $server->rules();
    $text = is_file($path) ? (string) file_get_contents($path) : '';
    if (str_contains($text, $rules)) { return true; }
    // The rules as they came with earlier versions had no first and last line
    $new = preg_replace_callback('/^# BEGIN Collective$.*?^# END Collective$/ms', static fn () => $rules, $text, 1, $count);
    if (! $count) { $new = ($text === '' || str_starts_with($text, '# Settings for Apache and LiteSpeed. The network must be') ? '' : rtrim($text) . "\n\n") . "$rules\n"; }
    if (@file_put_contents("$path.new", $new) === false) { return false; }
    if (! @rename("$path.new", $path)) { @unlink("$path.new"); return false; }
    if ($folder !== NF_APP_BASE || PHP_SAPI === 'cli') { return true; }
    // Some hosts refuse single lines, and then every address is answered with an error: better no rules than no website
    if (Http::self('/collective-rewrite-test', ['timeout' => 5])['status'] < 500) { return true; }
    if ($text === '') { @unlink($path); } else { @file_put_contents($path, $text); }
    error_log("The web server refuses the rules in $server->file. The reason is in its own list of errors.");
    return false;
};
