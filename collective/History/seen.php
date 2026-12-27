<?php
namespace Collective;

/**
 * Returns an entry of the history as far as a person may know it, or null if it is not for this person.
 *
 * What people have done themselves they see whole. Of what others do, they see what has become different: values of fields
 * that they may see, and connections with ideas that they may see. What others do for themselves stays with them.
 *
 *     $post = make('post', ['title' => 'Old'], ada()); $list = make('collection', ['title' => 'Mine', 'audience' => 'me'], ben());
 *     Action::run('edit', $post, ['title' => 'New'], ada()); Action::run('collect', $post, ['into' => [$list->id]], ben()); Action::run('save', $post, [], ben()); Action::run('mute', ada(), [], ben());
 *     $seen = static fn (Person $person, Idea $idea) => array_column(array_filter(array_map(static fn ($row) => History::seen($row, $person), History::of(['idea' => $idea->id]))), 'action');
 *     [$seen(ada(), $post), $seen(cora(), $post), $seen(ben(), $post)]  →  [['edit'], ['edit'], ['save', 'collect', 'edit']]
 *     [$seen(ada(), ada()), $seen(cora(), ada()), $seen(ben(), ada())]  →  [[], [], ['mute']]
 *
 * Whoever has reported something stays unknown when it is hidden:
 *
 *     Action::run('report', $post, ['why' => 'spam'], ben()); Action::run('hide', $post, [], cora());
 *     $hidden = History::of(['idea' => $post->id])[0];
 *     [count($hidden['was']['_links']), History::seen($hidden, ada())['was']['_links'], count(History::seen($hidden, cora())['was']['_links'])]  →  [1, [], 1]
 *
 * What only friends may see in a profile, only friends see in its history.
 *
 *     $row = ['person' => ada()->id, 'action' => 'edit', 'idea' => ada()->id, 'was' => ['city' => 'Rome', 'birthday' => '1990-01-01'], 'became' => ['city' => 'Milan', 'birthday' => '1991-01-01']];
 *     History::seen($row, ben())['became']  →  ['city' => 'Milan']
 */
return function (array $row, ?Person $person = null): ?array {
    $person ??= Person::current();
    if ($person->id && (int) $row['person'] === $person->id) { return $row; }
    $action = Actions::find($row['action']);
    if (! $action || Action::isPrivate($action)) { return null; }
    if (! $row['idea']) { return $row; }
    $idea = Idea::get((int) $row['idea']);
    if (! $idea || ! $person->sees($idea)) { return null; }
    $fields = Field::all($idea->kind);
    foreach (['was', 'became'] as $side) {
        foreach (array_keys((array) $row[$side]) as $name) { if (isset($fields[$name]) && ! $fields[$name]->visible($idea, $person)) { unset($row[$side][$name]); } }
    }
    // Who comes, or who has reported something, is not for everybody who may look back
    $sees = static fn (int $id): bool => ($one = Idea::get($id)) && $person->sees($one);
    if (isset($row['was']['_links'])) { $row['was']['_links'] = array_values(array_filter($row['was']['_links'], static fn ($link) => in_array($link[1], ['holds', 'member', 'writes'], true) && $sees((int) ($link[0] === (int) $row['idea'] ? $link[2] : $link[0])))); }
    if (isset($row['was']['_ideas'])) { $row['was']['_ideas'] = array_filter($row['was']['_ideas'], $sees, ARRAY_FILTER_USE_KEY); }
    return $row;
};
