<?php
namespace Collective;

/**
 * Sets up the network without anybody watching, if the host has handed over all answers in variables of its environment.
 * Returns whether the network is there now; what is wrong with an answer is in the list of errors.
 *
 *     Install::alone(['COLLECTIVE_NAME' => 'Gardeners', 'COLLECTIVE_OWNER' => 'Ada', 'COLLECTIVE_EMAIL' => 'ada@example.com'])  →  false
 */
return function (?array $environment = null): bool {
    $given = Install::given($environment);
    // The address is among them: the first visitor could be a program of the host that looks whether the server is awake
    foreach (['name', 'owner', 'email', 'password', 'url'] as $needed) { if (! isset($given[$needed])) { return false; } }
    Server::prepare();
    $problems = Install::run($given, $given['url']);
    if (! $problems) { return true; }
    // Another visitor may have been a moment earlier
    Config::reload();
    if (Config::installed()) { return true; }
    foreach ($problems as $name => $problem) { Errors::log(new Problem(($name === '' ? '' : 'COLLECTIVE_' . strtoupper($name) . ': ') . $problem)); }
    return false;
};
