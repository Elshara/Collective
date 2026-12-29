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
 *
 * What has the same name as something that stands there takes its place.
 *
 *     $page = make('page', ['title' => 'Events'], olivia());
 *     [$say('kind:event'), $say('page:discover'), $say("idea:$page->id")][2]  →  '“Events” stands in “Mine” now, in the place of the other “Events”.'
 *     array_column($toolbar->entries, 'what') === ['page:home', "idea:$page->id", 'page:discover']  →  true
 */
return function (Idea $toolbar, array $values, Person $person, Outcome $outcome): void {
    $rows = array_values(array_filter((array) $toolbar->entries, 'is_array'));
    $other = array_values(array_filter($rows, static fn ($row) => ($row['what'] ?? '') !== $values['what']));
    $isIn = count($other) < count($rows) && $values['what'] !== '-';
    $most = (int) (Field::of($toolbar)['entries']->most ?? 40);
    // Two entries with the same name could not be told apart, above all by ear: the new one takes the place of the other
    $called = static fn (array $row) => (string) (($row['title'] ?? '') ?: Menu::at()->means((string) ($row['what'] ?? '')));
    $same = $isIn || $values['what'] === '-' ? false : array_search(mb_strtolower($called(['what' => $values['what']])), array_map(static fn ($row) => mb_strtolower($called($row)), $rows), true);
    if (! $isIn && $same === false && count($rows) >= $most) { throw new Problem(t('“{title}” is full: {n} functions stand in it.', ['title' => $toolbar->headline(60), 'n' => $most]), 'what'); }
    $toolbar->entries = match (true) { $isIn => $other, $same !== false => array_replace($rows, [$same => array_diff_key(['what' => $values['what']] + $rows[$same], ['title' => 0])]), default => [...$rows, ['what' => $values['what']]] };
    $names = ['title' => (string) Menu::at()->means($values['what']), 'toolbar' => $toolbar->headline(60)];
    $outcome->message = match (true) { $isIn => t('“{title}” is taken out of “{toolbar}”.', $names), $same !== false => t('“{title}” stands in “{toolbar}” now, in the place of the other “{title}”.', $names), default => t('“{title}” stands in “{toolbar}” now.', $names) };
};
