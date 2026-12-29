<?php
namespace Collective;

/**
 * Sets up the network with the answers from the page. A script gets each step as a line of its own while it happens, and
 * at the end a key with which the owner comes in; without scripts, the next page is the network itself.
 */
return function (array $sent): void {
    $isWatched = str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/x-ndjson');
    $say = static function (array $line): void {
        echo json_encode($line, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
        flush();
    };
    if ($isWatched) {
        header('Content-Type: application/x-ndjson; charset=utf-8');
        header('Cache-Control: no-store, no-transform');
        header('X-Accel-Buffering: no');
        while (ob_get_level()) { ob_end_flush(); }
    }
    try {
        $isTheirs = Install::isFree() || Install::isTheirs($sent['code'] ?? '');
        $problems = $isTheirs ? Install::run($sent + Install::given(), Install::address(), $isWatched ? static fn (string $step) => $say(['step' => $step]) : null) : ['code' => t('This is not the code in the file.')];
    } catch (\Throwable $e) {
        Errors::log($e);
        $problems = ['' => t('The network could not be set up: {reason}', ['reason' => $e->getMessage()])];
    }
    if ($problems) {
        usleep(400000); // nobody can try many answers quickly
        if ($isWatched) { $say(['problems' => $problems]); return; }
        http_response_code(422);
        echo Install::form($sent, $problems);
        return;
    }
    if (Install::isOriginal()) {
        Session::start((string) \Collective_Settings::get('app.owner'));
        header('Location: /', true, 303);
        return;
    }
    $owner = (string) Setting::get('owner');
    if ($isWatched) { parse_str((string) parse_url(Account::key('come in', $owner, '/', 600), PHP_URL_QUERY), $query); $say(['key' => $query['key']]); return; }
    Session::start($owner);
    Page::say(t('Your network is there. Welcome!'));
    header('Location: /', true, 303);
};
