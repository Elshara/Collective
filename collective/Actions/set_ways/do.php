<?php
namespace Collective;

/**
 * Changes the menu.
 *
 *     Action::run('set_ways', null, ['ways' => [['title' => 'Our garden', 'address' => '/photos'], ['title' => 'Evil', 'address' => 'javascript:alert(1)']]], cora())->problems['ways'] !== null  →  true
 *     Action::run('set_ways', null, ['ways' => [['title' => 'Our garden', 'address' => '/photos', 'icon' => 'image']]], cora());
 *     Page::ways()  →  [['/photos', 'Our garden', 'image', '']]
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
    foreach ((array) $values['ways'] as $n => $way) { if (! preg_match('@^(/(?!/)|https?://|mailto:|tel:)@i', (string) $way['address'])) { throw new Problem(t('Row {n}: Please enter an address that begins with / or https://', ['n' => $n + 1]), 'ways'); } }
    Setting::change(['ways' => $values['ways'] ?: null], $outcome);
    $outcome->go = '/manage/menu';
};
