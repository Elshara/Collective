<?php
namespace Collective;

/**
 * Returns an answer in the form of another kind of answer, or nothing if it does not fit: an owner has changed what a question
 * asks for. It is read like something that has just been written, so nothing gets in that could not be written there.
 *
 *     $turn = static fn ($from, $to, $value) => Field::turned(new Field('a', (array) $from + ['type' => $from]), new Field('b', (array) $to + ['type' => $to]), $value);
 *     $turn('line', 'rich', 'a < b <script>x()</script>')  →  '<p>a &lt; b &lt;script&gt;x()&lt;/script&gt;</p>'
 *     [$turn('line', 'number', '12'), $turn('line', 'number', 'twelve'), $turn('number', 'line', 12.5), $turn('money', 'number', ['amount' => '24.50', 'currency' => 'EUR'])]  →  [12, null, '12.5', 24.5]
 *     [$turn('lines', 'line', ['red', 'green']), $turn('line', 'tags', 'red, green'), $turn('lines', 'tags', ['red', 'green']), $turn('tags', 'lines', ['red', 'green'])]  →  ['red, green', ['red', 'green'], ['red', 'green'], ['red', 'green']]
 *     [$turn('rich', 'line', '<p>Hello <b>you</b></p>'), $turn('line', 'yes', 'Some words'), $turn('line', 'yes', 'yes'), $turn('secret', 'line', 'sealed')]  →  ['Hello you', null, true, null]
 *     [$turn('date', 'moment', '2030-05-01'), $turn('moment', 'date', 1900000000), $turn('span', 'date', ['from' => 1900000000, 'to' => 1900003600])]  →  [Time::read('2030-05-01'), Time::date(1900000000, 'Y-m-d'), Time::date(1900000000, 'Y-m-d')]
 *     $turn(['type' => 'choice', 'options' => ['s' => 'Small']], ['type' => 'choices', 'options' => ['small' => 'Small', 'l' => 'Large']], 's')  →  ['small']
 *     [$turn('idea', 'ideas', ada()->id), $turn('people', 'person', [ada()->id, ben()->id])]  →  [[ada()->id], ada()->id]
 *     $files = [['id' => 1, 'name' => 'a.pdf', 'type' => 'application/pdf', 'url' => '/a.pdf'], ['id' => 2, 'name' => 'b.png', 'type' => 'image/png', 'url' => '/b.png']];
 *     [$turn('files', 'picture', $files)['name'], $turn('file', 'files', $files[0])[0]['name'], $turn('file', 'picture', $files[0])]  →  ['b.png', 'a.pdf', null]
 */
return function (Field $from, Field $to, mixed $value): mixed {
    [$was, $is] = [$from->type(), $to->type()];
    if (in_array($value, [null, '', []], true) || $was->is('secret') || $was->is('password') || $to->computed) { return null; }
    // What belongs together in both forms does not go through words
    if ($was->is('files') && $is->is('files')) {
        $files = array_values(array_filter(File::list($value), static fn ($file) => File::fits($file, (string) $to->accept)));
        return ! $files ? null : ($to->many ? array_slice($files, 0, (int) $to->most ?: null) : $files[0]);
    }
    $sent = match (true) {
        $was->is('idea') && $is->is('idea') => $to->many ? (array) $value : ((array) $value)[0],
        $was->is('date') && $is->is('date') => is_array($value) ? ($is->is('span') ? $value : $value['from'] ?? null) : ($is->is('span') ? ['from' => (string) $value] : $value),
        $was->is('group') && $is->is('rows') => [$value],
        $was->is('rows') && $is->is('group') => $from->open($value)[0] ?? null,
        $is->is('number') && $was->is('money') => $value['amount'] ?? null,
        $is->is('rich') => ['text' => $from->text($value), 'format' => 'plain'],
        is_array($value) && array_is_list($value) && ($is->is('lines') || $is->is('tags') || $is->is('choices')) => $was->is('choices') ? array_values(array_intersect_key($from->options(), array_flip($value))) : $value,
        default => $from->text($value),
    };
    // Any other word would count as "yes"
    if ($is->is('yes')) { return in_array(mb_strtolower(trim((string) $sent)), ['yes', '1', 'true', mb_strtolower(t('Yes'))], true) ?: null; }
    if ($is->is('date') && ! $is->is('moment') && ! $is->is('span') && is_int($sent)) { $sent = Time::date($sent, 'Y-m-d'); }
    try { $read = $to->read($sent, $was->is('idea') ? (array) $value : null); } catch (Problem) { return null; }
    return in_array($read, [null, '', [], false], true) ? null : $read;
};
