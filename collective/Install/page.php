<?php
namespace Collective;

/**
 * Answers a request for install.php: shows the questions, sets up the network with the answers, and later says that it is
 * there already.
 */
return function (): void {
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    header("Content-Security-Policy: default-src 'none'; img-src 'self' data:; font-src 'self'; style-src 'self' 'unsafe-inline'; script-src 'self'; connect-src 'self' https:; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    Request::prepare();
    if (Config::installed()) { echo Install::done(); return; }
    if (Request::directory() !== '') { echo Install::folder(); return; }
    @set_time_limit(180);
    ignore_user_abort(true); // once begun, it is finished
    Server::prepare();
    $problem = Install::begin();
    if ($problem === '' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') { Install::answer(Input::all()); return; }
    echo Install::form(Install::given(), $problem === '' ? [] : ['' => $problem]);
};
