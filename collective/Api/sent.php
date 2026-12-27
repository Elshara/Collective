<?php
namespace Collective;

/**
 * Returns what a program has sent: as JSON, or in the way of a form.
 *
 *     $_SERVER['CONTENT_TYPE'] = 'application/json; charset=utf-8';
 *     Api::sent('{"about": 17, "title": "Roses"}')  →  ['about' => 17, 'title' => 'Roses']
 *     [Api::sent(''), Api::sent('{"_form": 1}')]  →  [[], []]
 *     Api::sent('{"about": 17')  →  throws
 *     $_SERVER['CONTENT_TYPE'] = 'application/x-www-form-urlencoded'; $_POST = ['about' => '17', '_form' => '1'];
 *     Api::sent()  →  ['about' => '17']
 */
return function (?string $body = null): array {
    $sent = $_POST;
    if (str_contains(strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? '')), 'json')) {
        $body ??= (string) file_get_contents('php://input', false, null, 0, Api::LONGEST + 1);
        if (strlen($body) > Api::LONGEST) { throw new Problem(t('That is too much at once.'), '', 413); }
        $sent = trim($body) === '' ? [] : json_decode($body, true);
        if (! is_array($sent)) { throw new Problem(t('This cannot be read as JSON: {why}', ['why' => json_last_error() ? json_last_error_msg() : t('names and values are needed')]), '', 400); }
    } else { Input::whole(); }
    // Names that begin with "_" are between the page and its own forms
    return array_filter($sent, static fn ($name) => ! str_starts_with((string) $name, '_'), ARRAY_FILTER_USE_KEY);
};
