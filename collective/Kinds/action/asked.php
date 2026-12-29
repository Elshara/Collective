<?php
namespace Collective;

/**
 * What is asked about a button, as far as it depends on where it stands and on what has been said about it already. On a page, it is a
 * part of this page and about it, or about something else that exists; otherwise it stands on each idea of the formats that are chosen,
 * and is about the one on which it is pressed.
 *
 *     Person::current(olivia()); $page = make('page', [], olivia());
 *     $asks = static fn (array $values, ?Idea $place = null) => array_keys(array_filter(Field::askedIn('action', $place, $values), static fn ($field) => $field->applies($values) && ($field->required || $field->isAsked)));
 *     [$asks([], $page), $asks(['does' => 'open', 'opens' => 'elsewhere'], $page), $asks(['does' => 'open', 'opens' => 'one'], $page)]  →  [['title', 'does'], ['title', 'does', 'opens', 'to'], ['title', 'does', 'opens', 'with']]
 *     [$asks([]), $asks(['kinds' => ['post'], 'does' => 'act']), $asks(['does' => 'act'], $page)]  →  [['title', 'kinds', 'does'], ['title', 'kinds', 'does', 'deed'], ['title', 'does', 'with', 'deed']]
 *
 * Only what is possible is offered: a post has nothing that a button could change.
 *
 *     $ways = static fn (array $values, ?Idea $place = null) => array_keys(Field::askedIn('action', $place, $values)['does']->options());
 *     [$ways(['kinds' => ['post']]), $ways([], $page)]  →  [['open', 'add', 'act', 'keep'], ['open', 'add', 'act', 'keep']]
 *     make('kind', ['name' => 'thing', 'title' => 'Thing', 'plural' => 'Things', 'fields' => [['name' => 'stage', 'type' => 'choice', 'title' => 'Stage', 'options' => ['new' => 'New', 'sold' => 'Sold']], ['name' => 'checked', 'type' => 'done', 'title' => 'Checked']]], olivia());
 *     in_array('set', $ways(['kinds' => ['thing']]), true)  →  true
 *     $value = static fn (string $name) => Field::askedIn('action', null, ['kinds' => ['thing'], 'does' => 'set', 'sets' => $name])['value'] ?? null;
 *     [$value('stage')->options(), $value('checked')]  →  [['new' => 'New', 'sold' => 'Sold'], null]
 *
 * In the menu, it stands where it belongs by what it does, or where somebody says. What can be done there is done with whatever is open, or with one thing.
 *
 *     [$asks(['kinds' => ['menu'], 'does' => 'open', 'opens' => 'kind:post']), $asks(['kinds' => ['menu'], 'does' => 'act'])]  →  [['title', 'kinds', 'does', 'opens', 'menu'], ['title', 'kinds', 'does', 'with', 'deed', 'menu']]
 *     $menu = static fn (array $kinds) => Field::askedIn('action', null, ['kinds' => $kinds])['menu'] ?? null;
 *     [$ways(['kinds' => ['menu']]), array_key_exists('none', $menu(['menu'])->options()), $menu(['post'])]  →  [['open', 'add', 'act'], false, null]
 */
return static function (array $fields, array $values, ?Idea $place): array {
    $with = static function (string $name, array $facts) use (&$fields): void { if (isset($fields[$name])) { $fields[$name] = new Field($name, $facts + $fields[$name]->facts); } };
    $does = (string) (is_scalar($values['does'] ?? null) ? $values['does'] : '');
    $isOnPage = $place?->kind === 'page';
    $opensOne = $does === 'open' && ($values['opens'] ?? '') === 'one';
    $kinds = is_string($values['kinds'] ?? null) ? explode(',', $values['kinds']) : (array) ($values['kinds'] ?? []);
    $isInMenu = ! $isOnPage && in_array('menu', $kinds, true);
    if ($isOnPage) { unset($fields['kinds'], $fields['where']); } else { unset($fields['place']); if (! $opensOne && ! ($isInMenu && $does === 'act')) { unset($fields['with']); } }
    $kinds = $isOnPage ? [] : array_values(array_filter($kinds, static fn ($kind) => is_string($kind) && Kinds::exists($kind)));
    // In the menu, it is where it belongs by what it does, or where somebody says. What stands on ideas is in the menu of each of them
    if ($isInMenu) { $with('menu', ['isAsked' => true, 'options' => array_diff_key($fields['menu']->options(), ['none' => 0])]); if (! $kinds) { unset($fields['where']); } } elseif (! $isOnPage) { unset($fields['menu']); }
    if (isset($fields['where'])) { $with('where', ['among' => Button::among($kinds)]); }
    // What can happen here
    $changes = Button::changes($kinds);
    $possible = array_filter(['open' => true, 'add' => (bool) Kind::offered(), 'act' => $isOnPage || $kinds || $isInMenu, 'keep' => $kinds || ! $isInMenu, 'set' => (bool) $changes]);
    $with('does', ['options' => array_intersect_key((array) $fields['does']->options, $possible)]);
    if ($does === 'open') {
        $doors = array_diff_key(array_column(Button::doors(), null, 'key'), ["idea:$place?->id" => 0]); // it is open already
        $with('opens', ['options' => array_column($doors, 'title', 'key'), 'icons' => array_column($doors, 'icon', 'key'), 'explains' => array_column($doors, 'says', 'key'), 'groups' => array_column($doors, 'group', 'key'), 'rare' => array_keys(array_filter($doors, static fn ($door) => ! empty($door['isRare'])))]);
    }
    if ($opensOne) { $with('with', ['when' => [['does', 'is', 'open'], ['opens', 'is', 'one']], 'title' => 'Which one', 'ask' => 'Which one opens?', 'required' => true, 'without' => null, 'points' => true]); }
    if ($does === 'add') { $with('adds', ['icons' => array_map(static fn ($kind) => (string) $kind->icon, Kind::offered()), 'explains' => array_map(static fn ($kind) => Kind::about($kind), Kind::offered())]); }
    if ($does === 'act') {
        $about = $isOnPage || $isInMenu ? Idea::written((string) (is_scalar($values['with'] ?? null) ? $values['with'] : '')) ?? $place : null;
        $deeds = Button::deeds($kinds, $about);
        $with('with', ['isAsked' => true] + ($isInMenu ? ['without' => 'With whatever is open'] : []));
        $with('deed', ['options' => array_map(static fn ($deed) => $deed->called('Do', [], $about), $deeds), 'icons' => array_map(static fn ($deed) => (string) $deed->icon, $deeds), 'explains' => array_map(static fn ($deed) => t((string) $deed->about), $deeds),
            'rare' => array_keys(array_filter($deeds, static fn ($deed) => ! in_array($deed->group, ['use', 'react', 'make'], true)))]);
    }
    if ($does === 'set') {
        $with('sets', ['options' => array_map(static fn ($field) => t((string) $field->title), $changes)]);
        $changed = $changes[(string) (is_scalar($values['sets'] ?? null) ? $values['sets'] : '')] ?? null;
        // What can be ticked off is ticked off. Everything else becomes one of its answers
        if ($changed?->type()->name !== 'choice') { unset($fields['value']); } else { $with('value', ['type' => 'choice', 'options' => $changed->options(), 'literal' => true, 'ask' => t('What does “{what}” become?', ['what' => t((string) $changed->title)])]); }
    }
    return $fields;
};
