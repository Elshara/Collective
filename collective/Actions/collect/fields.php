<?php
namespace Collective;

/**
 * The albums, folders, projects and collections of the person, those in which it is already first; and the name of a new
 * one.
 *
 *     Person::current(ada()); $list = make('collection', ['title' => 'Best roses'], ada()); $post = make('post', [], ben());
 *     array_keys(Action::fields(Actions::get('collect'), [$post]))  →  ['into', 'new', 'as']
 *     Action::fields(Actions::get('collect'), [$post])['into']->options()  →  [$list->id => 'Best roses']
 *     array_keys(Action::fields(Actions::get('collect'), [make('photo')])['as']->options())  →  ['album', 'collection', 'project', 'folder']
 *     Person::current(ben());
 *     array_keys(Action::fields(Actions::get('collect'), [$post]))  →  ['new', 'as']
 */
return function (array $ideas, array $values): array {
    $kinds = array_values(array_unique(array_map(static fn ($idea) => $idea->kind, $ideas)));
    $before = (Actions::get('collect')->part('before'))($ideas, $values);
    $places = array_diff_key(Idea::many($before['into'] ?? []) + Person::current()->shelves($kinds, true, 60), array_flip(array_map(static fn ($idea) => $idea->id, $ideas)));
    $new = array_map(static fn ($kind) => $kind->called('One'), Kind::shelves($kinds));
    return Field::list(($places ? ['into' => ['type' => 'choices', 'title' => 'Where to?', 'literal' => true, 'options' => array_map(static fn ($one) => $one->headline(60), $places), 'explains' => array_map(static fn ($one) => $one->context(), $places), 'icons' => array_map(static fn ($one) => $one->word()->icon, $places)]] : []) + [
        'new' => ['title' => $places ? 'Or something new, with this name' : 'Something new, with this name', 'ask' => 'What is the new one called?', 'most' => 100, 'required' => ! $places],
        'as' => ['type' => 'choice', 'title' => 'What shall it be?', 'literal' => true, 'options' => $new, 'default' => array_key_first($new), 'required' => true, 'when' => [['new', 'filled']]],
    ]);
};
