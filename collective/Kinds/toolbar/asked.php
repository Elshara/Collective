<?php
namespace Collective;

/**
 * What is asked about a toolbar, as far as it depends on where it stands, and on who makes it. One on a page belongs to that page. What members put together is
 * for themselves; whoever looks after the network says for whom it is.
 *
 *     $asks = static fn (array $values, ?Idea $place = null) => array_keys(array_filter(Field::askedIn('toolbar', $place, $values), static fn ($field) => $field->applies($values) && ($field->required || $field->isAsked) && ! $field->isFixed));
 *     Setting::set('privacy', 'chosen');
 *     Person::current(olivia()); $page = make('page', [], olivia());
 *     [$asks([]), $asks(['stands' => 'top']), $asks([], $page)]  →  [['stands', 'title', 'entries', 'audience'], ['stands', 'title', 'entries', 'audience'], ['title', 'entries']]
 *     [$asks(['stands' => 'page']), $asks(['stands' => 'bar'])]  →  [['stands', 'title', 'place', 'entries', 'audience'], ['stands', 'entries', 'audience']]
 *     [$asks(['stands' => 'local']), $asks(['stands' => 'inside'])]  →  [['stands', 'title', 'kinds', 'entries', 'audience'], ['stands', 'title', 'entries', 'menu', 'audience']]
 *
 * The menu at the top begins with what stands there already.
 *
 *     Field::askedIn('toolbar', null, ['stands' => 'bar'])['entries']->default[0]  →  ['what' => 'menu:file']
 *     [Field::askedIn('toolbar', null, ['stands' => 'foot'])['style']->default, Field::askedIn('toolbar', null, ['stands' => 'top'])['style']->default]  →  ['words', 'both']
 *     Person::current(ada());
 *     [$asks(['stands' => 'top']), array_keys(Field::askedIn('toolbar')['stands']->options)]  →  [['stands', 'title', 'entries'], ['top', 'menu', 'local', 'foot', 'bar', 'inside']]
 */
return static function (array $fields, array $values, ?Idea $place): array {
    $with = static function (string $name, array $facts) use (&$fields): void { if (isset($fields[$name])) { $fields[$name] = new Field($name, $facts + $fields[$name]->facts); } };
    if ($place?->kind === 'page') { return array_diff_key($fields, ['stands' => 0, 'kinds' => 0, 'below' => 0, 'menu' => 0]); }
    $person = Person::current();
    $stands = is_string($values['stands'] ?? null) ? $values['stands'] : '';
    if (! array_filter(Find::kind('page', ['sort' => 'title'], $person)->ideas(60), static fn ($page) => $person->may('fill', $page))) { $with('stands', ['options' => array_diff_key((array) $fields['stands']->options, ['page' => 0])]); }
    if ($stands === 'page') { $with('place', ['isAsked' => true, 'required' => true]); } else { unset($fields['place']); }
    // One in the local menu is for something; the others can stand everywhere. One that opens inside of another can stand in a menu of the program as well
    if ($stands === 'local') { $with('title', ['default' => t('My shortcuts'), 'help' => 'It stands above them.']); $with('kinds', ['isAsked' => true]); $with('entries', ['help' => 'Type a word of what you want to do with it, such as “pin”, “title” or “follow”, and choose. What is not possible with a thing does not stand in its menu.']); } else { unset($fields['below']); }
    if (! in_array($stands, ['top', 'menu', 'local', 'foot'], true)) { unset($fields['kinds']); }
    if ($stands === 'inside') { $with('menu', ['isAsked' => true, 'without' => 'In none of them', 'help' => 'It can be put into a toolbar as well.', 'options' => array_diff_key($fields['menu']->options(), ['none' => 0])]); } else { unset($fields['menu']); }
    if ($stands === 'foot') { $with('style', ['default' => 'words']); } // links at the end of a page are read, not aimed at
    if ($stands === 'bar') {
        $with('title', ['required' => false, 'default' => t('The menu at the top'), 'isFixed' => true]);
        $with('entries', ['default' => Toolbar::usual(), 'isAsked' => true]);
    }
    if (! $person->may('shape_network')) { $with('audience', ['options' => ['me'], 'default' => 'me', 'isFixed' => true, 'required' => false, 'isAsked' => false]); }
    return $fields;
};
