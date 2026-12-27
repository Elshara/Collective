<?php
namespace Collective;

/**
 * Returns the form in which a program wants its answer, from the header "Accept"; nothing means JSON.
 *
 *     $form = function (string $accept) { $_SERVER['HTTP_ACCEPT'] = $accept; return Api::form(); };
 *     [$form(''), $form('application/json'), $form('*' . '/*'), $form('text/csv'), $form('text/markdown;q=0.9')]  →  ['', '', '', 'csv', 'markdown']
 *     $form('text/html,application/xhtml+xml')  →  ''
 */
return function (): string {
    $wanted = array_map(static fn ($one) => trim((string) strtok($one, ';')), explode(',', strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''))));
    if (array_intersect(['', '*/*', 'application/json', 'text/html'], $wanted)) { return ''; }
    foreach (Formats::all() as $name => $format) { if (array_intersect(['export', 'feed', 'idea'], (array) $format->for) && in_array(strtok((string) $format->type, ';'), $wanted, true)) { return $name; } }
    return '';
};
