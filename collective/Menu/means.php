<?php
namespace Collective;

/**
 * Returns what the short name of an entry means, in words, also when nothing is open with which it could be done. null: there is no such thing, or the person
 * cannot know of it.
 *
 *     Person::current(ada());
 *     $menu = Menu::at('/');
 *     [$menu->means('page:search'), $menu->means('deed:pin'), $menu->means('deed:edit?step=title'), $menu->means('menu:file/new'), $menu->means('add:event'), $menu->means('-')]  →  ['Search', 'Pin', 'Title', 'New', 'Event', 'A line in between']
 *     [$menu->means('do:shape_me?tone=dark'), $menu->means('do:set_view?sort=title'), $menu->means('do:undo?step=last')]  →  ['Light or dark: Dark', 'Order: A to Z', 'Undo']
 *     [$menu->means('page:nothing'), $menu->means('deed:publish'), $menu->means('menu:build/formats'), $menu->means('idea:' . make('post', ['audience' => 'me'], ben())->id), $menu->means('rubbish')]  →  [null, null, null, null, null]
 */
return function (Menu $menu, string $what): ?string {
    if ($what === '-') { return t('A line in between'); }
    $entry = $menu->entry($what);
    // The local menu holds something as soon as something is open; another one that is empty is not there for this person
    if ($entry) { return isset($entry['branch']) && ! str_starts_with($entry['branch'], 'local') && ! $menu->isThere($entry['branch']) ? null : (string) $entry['title']; }
    [$sort, $rest] = explode(':', $what, 2) + ['', ''];
    [$name, $query] = explode('?', $rest, 2) + ['', ''];
    parse_str($query, $given);
    if (in_array($sort, ['deed', 'do'], true)) {
        $action = isset($given['about']) ? null : Action::known($name, $menu->person);
        if (! $action || ($action->on === 'nothing') !== ($sort === 'do') || $action->on === 'kind' || $sort === 'do' && ! $menu->person->may($name)) { return null; }
        $asked = static fn (mixed $step): ?Field => is_string($step) ? ($name === 'edit' ? Field::all('post') : ($sort === 'do' ? Action::fields($action, [], ['of' => '/people']) : []))[$step] ?? null : null;
        if ($field = $asked($given['step'] ?? null)) { return t((string) $field->title); }
        foreach ($given as $step => $answer) { if (is_string($answer) && $field = $asked($step)) { return t((string) $field->title) . ': ' . Wizard::text($field, $answer); } }
        return $action->called('Do');
    }
    if ($sort === 'at') { return preg_match('/=\{(idea|list)\}/', rawurldecode($rest)) && ($page = Page::find($name)) ? t((string) $page->word->title) : null; }
    if ($sort === 'insert') { return Kind::pieces()[$name]?->called('One') ?? null; }
    // The pages of the program are known to everybody, also those that are meant for visitors
    $page = $sort === 'page' ? Pages::find($name) : null;
    return $page && ! $page->inner && ! $page->isData && ($menu->person->may('shape_network') || in_array('visitor', (array) $page->who, true)) ? t((string) ($page->doors[$query][0] ?? $page->title)) : null;
};
