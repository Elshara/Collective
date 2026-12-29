<?php
namespace Collective;

/**
 * Puts a function into a toolbar, at its end, or takes it out if it stands there already.
 *
 *     $toolbar = make('toolbar', ['title' => 'Mine', 'stands' => 'top', 'entries' => [['what' => 'page:search']]], ada());
 *     $say = static fn (string $what) => Action::run('put_in', $toolbar, ['what' => $what], ada())->message;
 *     [$say('page:home'), array_column($toolbar->entries, 'what')]  →  ['“Home” stands in “Mine” now.', ['page:search', 'page:home']]
 *     [$say('page:search'), array_column($toolbar->entries, 'what')]  →  ['“Search” is taken out of “Mine”.', ['page:home']]
 *     Action::run('put_in', $toolbar, ['what' => 'page:discover'], ben())->isGood()  →  false
 */
return function (Idea $toolbar, array $values, Person $person, Outcome $outcome): void {
    $rows = array_values(array_filter((array) $toolbar->entries, 'is_array'));
    $other = array_values(array_filter($rows, static fn ($row) => ($row['what'] ?? '') !== $values['what']));
    $isIn = count($other) < count($rows) && $values['what'] !== '-';
    $most = (int) (Field::of($toolbar)['entries']->most ?? 40);
    if (! $isIn && count($rows) >= $most) { throw new Problem(t('“{title}” is full: {n} functions stand in it.', ['title' => $toolbar->headline(60), 'n' => $most]), 'what'); }
    $toolbar->entries = $isIn ? $other : [...$rows, ['what' => $values['what']]];
    $names = ['title' => (string) Menu::at()->means($values['what']), 'toolbar' => $toolbar->headline(60)];
    $outcome->message = $isIn ? t('“{title}” is taken out of “{toolbar}”.', $names) : t('“{title}” stands in “{toolbar}” now.', $names);
};
