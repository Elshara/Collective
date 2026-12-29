<?php
namespace Collective;

/**
 * Keeps in mind what a step has made: the number of an idea, the name of a question, or that it is done. Whoever does a step once more makes something new:
 * then what came after it is open again.
 *
 *     Person::current(olivia()); [$a, $b] = [make('page', [], olivia())->id, make('page', [], olivia())->id];
 *     $is = static fn () => ada()->id ? array_map(static fn ($step) => $step['state'], Example::steps(Examples::get('about'))) : [];
 *     Example::note('about.page', $a); Example::note('about.link', true);
 *     $is()  →  ['page' => 'done', 'link' => 'done']
 *     Example::note('about.page', $b);
 *     $is()  →  ['page' => 'done', 'link' => 'open']
 */
return function (string $code, int|string|bool $is, ?Person $person = null): void {
    $person ??= Person::current();
    [$name, $step] = explode('.', $code, 2) + ['', ''];
    if (! $person->id || ! Example::at($code, $person)) { return; }
    $all = (array) $person->_examples;
    $noted = (array) ($all[$name] ?? []);
    $names = array_keys(Examples::get($name)->steps());
    if (isset($noted[$step]) && $noted[$step] !== $is) { $noted = array_intersect_key($noted, array_flip(array_slice($names, 0, (int) array_search($step, $names, true)))); }
    $noted[$step] = $is;
    $person->_examples = [$name => $noted] + $all;
    $person->save();
};
