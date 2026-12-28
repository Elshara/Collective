<?php
namespace Collective;

/**
 * Returns the buttons that stand on an idea because of its format, for somebody: id => button. Those on a page are parts of that page.
 *
 *     $button = make('action', ['title' => 'Tried', 'does' => 'keep', 'kinds' => ['post', 'event']], olivia());
 *     $cheap = make('action', ['title' => 'Cheap', 'does' => 'keep', 'kinds' => ['post'], 'where' => [['title', 'contains', 'cheap']], 'audience' => 'members'], olivia());
 *     $on = static fn (string $kind, array $values = [], ?Person $person = null) => array_column(array_map(static fn ($one) => ['title' => $one->title], array_values(Button::on(make($kind, $values, ada()), $person ?? ben()))), 'title');
 *     [$on('post'), $on('event'), $on('article'), $on('post', ['title' => 'A cheap pie'])]  →  [['Tried'], ['Tried'], [], ['Tried', 'Cheap']]
 *     $on('post', ['title' => 'A cheap pie'], Person::guest())  →  ['Tried']
 */
return function (Idea $idea, ?Person $person = null): array {
    $person ??= Person::current();
    $names = $idea->word()->names();
    $stands = static fn (array $own) => array_intersect($names, (array) ($own['kinds'] ?? [])) && (empty($own['place']) || in_array($own['place'], [$idea->place, $idea->around], true));
    $ids = array_column(array_filter(Idea::words('action'), $stands), 'idea');
    return array_filter($ids ? Idea::many($ids) : [], static fn ($button) => $person->sees($button) && (! $button->where || Condition::all((array) $button->where, Idea::reader($idea))));
};
