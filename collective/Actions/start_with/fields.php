<?php
namespace Collective;

/**
 * Asks who shall see a page or a list first. Whoever looks after the network can decide it for everybody, everyone else for themselves; and if it is
 * the first one already, it can stop being that.
 *
 *     $page = make('page', ['title' => 'Welcome'], olivia());
 *     Person::current(olivia());
 *     array_keys(Actions::get('start_with')->fields([$page], [])['for']->options())  →  ['everyone', 'me']
 *     Person::current(ada()); ada()->starts = $page->url();
 *     array_keys(Actions::get('start_with')->fields([$page], [])['for']->options())  →  ['me', 'nobody']
 */
return function (array $ideas, array $values = []): array {
    $person = Person::current();
    $address = $ideas ? reset($ideas)->url() : '';
    $isFirst = $address !== '' && ($person->starts === $address || Setting::get('start') === $address && $person->may('configure'));
    return Field::list(['for' => ['type' => 'choice', 'title' => 'Who sees it first?', 'ask' => 'Who shall see it first?', 'required' => true,
        'options' => ($person->may('configure') ? ['everyone' => 'Everybody'] : []) + ['me' => 'Only I'] + ($isFirst ? ['nobody' => 'Nobody any more'] : [])]]);
};
