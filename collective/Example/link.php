<?php
namespace Collective;

/**
 * Returns the step with which people find something from everywhere: it is put into the row of functions that stands below the menu for everybody, or a row with it is made
 * if there is none yet.
 *
 *     Person::current(olivia());
 *     [Example::link('idea:{page}')['do'], Example::link('idea:{page}')['with']['entries']]  →  ['publish', [['what' => 'idea:{page}']]]
 *     $row = make('toolbar', ['title' => 'All of it', 'stands' => 'top', 'entries' => [['what' => 'page:search']]], olivia());
 *     [Example::link('idea:{page}')['do'], Example::link('idea:{page}')['about'], Example::link('idea:{page}')['with']]  →  ['put_in', $row->id, ['what' => 'idea:{page}']]
 */
return function (string $what): array {
    $person = Person::current();
    $rows = array_filter(Toolbar::mine($person), static fn ($one) => $one->state === 'public' && in_array($one->stands, ['bar', 'top'], true) && Toolbar::isForAll($one) && $one->audience !== 'me');
    $row = reset($rows);
    if ($row) { return ['do' => 'put_in', 'title' => t('Put it into “{title}”', ['title' => $row->headline(40)]), 'icon' => 'panel-top', 'about' => $row->id, 'with' => ['what' => $what], 'why' => t('Then people find it on every page.')]; }
    return ['do' => 'publish', 'also' => ['kind' => 'toolbar', 'stands' => 'top'], 'with' => ['title' => t('Main menu'), 'entries' => [['what' => $what]]], 'why' => t('So far, nobody finds it who does not know its address. A row below the menu stands on every page, and leads there with one press.'),
        'because' => ['entries' => t('More can be added at any time: other pages, lists, or functions such as the search.')]];
};
