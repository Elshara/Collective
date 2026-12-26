<?php
namespace Collective;

/**
 * Answers a request for install.php: shows the questions, sets up the network with the answers, and later puts right what
 * its owner cannot put right from inside.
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
    if (Config::installed()) {
        if (! Database::isUsed()) { Config::override(['installed' => false]); } // its settings cannot be asked, so the usual ones count
        $name = Input::text('repair');
        $repair = Repairs::find($name);
        $sent = is_array($_POST[$name] ?? null) ? $_POST[$name] : [];
        if (! $repair || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { echo Install::done(); return; }
        if (! Install::isTheirs($sent['code'] ?? '')) { [$said, $problems] = ['', ['code' => t('This is not the code in the file.')]]; } else { [$said, $problems] = Install::mend($repair, $sent, Install::address()); }
        if (! $problems && ! empty($sent['here']) && Repairs::get('address')->fits(Install::address())) {
            [$also, $problems] = Install::mend(Repairs::get('address'), [], Install::address());
            $said = trim("$said $also");
        }
        if ($problems) { usleep(400000); http_response_code(422); echo Install::done($name, $sent, $problems); return; }
        @unlink(Install::codePath());
        Page::say($said);
        header('Location: ' . Request::origin() . '/', true, 303);
        return;
    }
    if (Request::directory() !== '') { echo Install::folder(); return; }
    @set_time_limit(180);
    ignore_user_abort(true); // once begun, it is finished
    Server::prepare();
    $problem = Install::begin();
    if ($problem === '' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') { Install::answer(Input::all()); return; }
    echo Install::form(Install::given(), $problem === '' ? [] : ['' => $problem]);
};
