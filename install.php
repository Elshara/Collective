<?php
/**
 * Sets up the network: open this file in a browser after uploading all files, or enter "php install.php" in a terminal.
 *
 * This file must stay readable for old versions of PHP, so that it can say what is wrong with them.
 */
if (!defined('PHP_VERSION_ID') || PHP_VERSION_ID < 80100) {
    header('HTTP/1.1 503 Service Unavailable');
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><title>PHP is too old</title><h1>The network needs PHP 8.1 or newer</h1><p>The server uses PHP ' . PHP_VERSION
        . '. You can choose a newer version in the control panel of your hosting account, under a name such as &ldquo;Select PHP Version&rdquo; or &ldquo;MultiPHP Manager&rdquo;. Then open this page again.</p>';
    exit;
}
define('NF_APP_BASE', dirname(__FILE__));

/** Where the program is developed. runtime/Collective/Fetch.php names the same place. */
define('COLLECTIVE_FROM', getenv('COLLECTIVE_SOURCE') ? getenv('COLLECTIVE_SOURCE') : 'Elshara/Collective@claude/sleepy-brown-290l4w');

/**
 * Whether the original of 2008 is wanted instead of the new edition: install.php?edition=2008, or php install.php --edition=2008.
 * Where there is a network already, nobody can bring its files with that address.
 */
function is_original_wanted() {
    $asked = PHP_SAPI === 'cli' ? in_array('--edition=2008', $GLOBALS['argv'], true) : (isset($_GET['edition']) && $_GET['edition'] === '2008');
    if (!$asked) { return false; }
    foreach (array('private/config.php', 'xn_private/collective-config.php') as $name) {
        try { $settings = is_file(NF_APP_BASE . '/' . $name) ? include NF_APP_BASE . '/' . $name : array(); } catch (Throwable $e) { return false; }
        if (!empty($settings['installed'])) { return false; }
    }
    return true;
}
define('COLLECTIVE_ORIGINAL', is_original_wanted());

/** Gets everything else if this file is alone, or if the program does not start. Returns what went wrong, or ''. */
function get_the_program() {
    try {
        $path = NF_APP_BASE . '/runtime/Collective/Fetch.php';
        if (!class_exists('Collective_Fetch', false)) {
            if (!is_file($path)) {
                // The part that does the work comes first
                $path = tempnam(sys_get_temp_dir(), 'get');
                if (substr(COLLECTIVE_FROM, -7) === '.tar.gz') {
                    $code = @file_get_contents('phar://' . COLLECTIVE_FROM . '/Collective/runtime/Collective/Fetch.php');
                } else {
                    list($name, $branch) = explode('@', COLLECTIVE_FROM, 2);
                    $url = "https://raw.githubusercontent.com/$name/refs/heads/$branch/runtime/Collective/Fetch.php";
                    // What a host forbids one way, it often allows another way
                    $code = '';
                    $curl = function_exists('curl_init') ? @curl_init($url) : null;
                    if (is_object($curl)) {
                        curl_setopt_array($curl, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_FAILONERROR => true, CURLOPT_CONNECTTIMEOUT => 15, CURLOPT_TIMEOUT => 60, CURLOPT_USERAGENT => 'Collective'));
                        $code = curl_exec($curl);
                    }
                    if (!$code) { $code = @file_get_contents($url); }
                    if (!$code && function_exists('stream_socket_client')) {
                        $parts = parse_url($url);
                        $in = @stream_socket_client('tls://' . $parts['host'] . ':443', $number, $problem, 15);
                        if (is_resource($in)) {
                            fwrite($in, 'GET ' . $parts['path'] . " HTTP/1.0\r\nHost: " . $parts['host'] . "\r\nUser-Agent: Collective\r\nConnection: close\r\n\r\n");
                            $code = (string) strstr((string) stream_get_contents($in), '<?php');
                        }
                    }
                }
                if (!$code || strpos($code, 'class Collective_Fetch') === false) { return 'This host does not let PHP connect to GitHub. Please upload the complete program instead: the ZIP file, unpacked in this folder.'; }
                file_put_contents($path, $code);
            }
            require_once $path;
            if (strpos($path, NF_APP_BASE) !== 0) { @unlink($path); }
        }
        Collective_Fetch::bring(NF_APP_BASE, COLLECTIVE_FROM, COLLECTIVE_ORIGINAL ? true : null);
        return '';
    } catch (Throwable $e) { return $e->getMessage(); }
}

/** Offers to get the program. It is the same for everybody, so nobody can do harm with the button. */
function offer_the_program($title, $says) {
    if (PHP_SAPI === 'cli') {
        fwrite(STDOUT, "$title\n$says\n");
        $problem = get_the_program();
        fwrite(STDOUT, ($problem === '' ? 'The program is there.' : $problem) . "\n\n");
        if ($problem !== '') { exit(1); }
        return;
    }
    $problem = '';
    $last = (int) @filemtime(NF_APP_BASE . '/private/source.txt');
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $last < time() - 20) {
        $problem = get_the_program();
        if ($problem === '') { header('Location: install.php?' . (COLLECTIVE_ORIGINAL ? 'edition=2008&' : '') . 'begin', true, 303); exit; }
    }
    header('HTTP/1.1 503 Service Unavailable');
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>' . $title . '</title>'
        . '<style>body{margin:0;font:1.05rem/1.6 system-ui,sans-serif;background:#eef3ef;color:#1b2721}main{max-width:36rem;margin:10vh auto;padding:2rem;background:#fff;border-radius:1rem}h1{margin-top:0;line-height:1.2}button{font:inherit;font-weight:600;padding:.7rem 1.4rem;border:0;border-radius:2rem;background:#1d6b52;color:#fff;cursor:pointer}button:focus-visible{outline:3px solid #1b2721;outline-offset:3px}.bad{color:#a02020}@media(prefers-color-scheme:dark){body{background:#101714;color:#e4ece7}main{background:#1a2420}button{background:#7ad0b0;color:#0c1a14}.bad{color:#ffa8a0}}</style></head><body><main><h1>' . $title . '</h1>'
        . ($problem === '' ? '' : '<p class="bad" role="alert">' . htmlspecialchars($problem, ENT_QUOTES, 'UTF-8') . '</p>')
        . '<p>' . $says . '</p><form method="post" action="install.php' . (COLLECTIVE_ORIGINAL ? '?edition=2008' : '') . '"><button>' . ($problem === '' ? 'Get the program' : 'Try again') . '</button></form>'
        . '<p><small>It comes from <a href="https://github.com/Elshara/Collective">GitHub</a>, where it is developed, and takes a few seconds. You can also upload the complete program yourself and open this page again.</small></p></main></body></html>';
    exit(1);
}

$needed = array('runtime/bootstrap.php', 'runtime/Collective/Errors.php', 'runtime/Collective/Package.php', 'collective/start.php');
if (COLLECTIVE_ORIGINAL) { $needed[] = 'lib/index.php'; }
$there = array_filter($needed, function ($name) { return is_file(NF_APP_BASE . '/' . $name); });
if (count($there) < count($needed)) {
    if (!is_dir(NF_APP_BASE . '/runtime') && !is_dir(NF_APP_BASE . '/collective')) {
        offer_the_program(COLLECTIVE_ORIGINAL ? 'Set up the original of 2008' : 'Set up your network', 'This file is all you need: it gets everything else by itself, and then asks you four questions.');
    } else {
        $first = array_values(array_diff($needed, $there));
        offer_the_program('Not all files are there yet', 'The first missing file is ' . $first[0] . '. If you are uploading the program, open this page again when all of it is there. If not, this page can get it.');
    }
}
try {
    require_once NF_APP_BASE . '/runtime/Collective/Errors.php';
    require_once NF_APP_BASE . '/runtime/Collective/Package.php';
    $missing = Collective_Package::missing();
    if ($missing) {
        // Somebody may be uploading at this moment: the page says what is missing, and offers to get it
        offer_the_program('Not all files are there yet', (count($missing) === 1 ? 'One file has not arrived yet: ' : count($missing) . ' files have not arrived yet: ') . htmlspecialchars(implode(', ', array_slice($missing, 0, 5)), ENT_QUOTES, 'UTF-8') . (count($missing) > 5 ? ' …' : '.') . ' If you are uploading them, open this page again when it is done. If not, this page can get them.');
    }
    require NF_APP_BASE . '/runtime/bootstrap.php';
    require NF_APP_BASE . '/collective/start.php';
} catch (ParseError $e) {
    offer_the_program('The program does not start', 'One of its files is damaged. This page can get all of them anew; your data and settings stay as they are.');
}
if (PHP_SAPI === 'cli') { exit(Collective\Install::terminal(array_slice($argv, 1))); }
Collective\Install::page();
