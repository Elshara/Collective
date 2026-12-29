<?php
namespace Collective;

/**
 * What a function does, before anything is done with it: /function?what=page:search, by its short name in the menus (see Entry). It says where it stands there, its key, what
 * follows, and offers the function itself. Whoever wants to know what something is for need not try it.
 */
return ['title' => 'What it does', 'icon' => 'info', 'frame' => 'full', 'pops' => true, 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $menu = Menu::here($page);
    $what = is_string($page->query['what'] ?? null) ? $page->query['what'] : '';
    [$entry, $title] = [$what === '' || $what === '-' ? null : $menu->entry($what), $menu->means($what)];
    if ($title === null || $what === '-') { throw new Problem(t('This page does not exist.'), '', 404); }
    [$page->title, $page->way] = [$title, $menu->path($what)];
    [$sort, $name] = explode(':', strtok($what, '?'), 2) + ['', ''];
    $kind = in_array($sort, ['add', 'insert', 'kind'], true) ? Kinds::find($name) : null;
    $action = in_array($sort, ['deed', 'do'], true) ? Action::known($name, $menu->person) : (in_array($sort, ['add', 'insert'], true) ? Actions::get('publish') : null);
    $about = $menu->part ?? $menu->idea;
    $page->about = trim(match (true) {
        (bool) $kind => Kind::about($kind, 200),
        ($entry['says'] ?? '') !== '' => (string) $entry['says'],
        (bool) $action?->can('tells') => (string) $action->tells($sort === 'deed' ? $about : null),
        default => t((string) $action?->about),
    });
    $says = array_filter([
        ($entry['is'] ?? '') === '' ? '' : t('Now: {value}', ['value' => $entry['is']]),
        ! empty($entry['keys']) ? t('Key: {key}', ['key' => $entry['keys']]) : '',
        match (true) {
            $entry === null => t('It can be used where something is open that it fits.'),
            isset($entry['holds']) => t('You choose one of its answers.'),
            isset($entry['sends']) => t('It works at once.') . (! $action || $action->silent ? '' : ' ' . ($action->isFinal ? t('It cannot be taken back.') : t('“Undo” takes it back.'))),
            ! empty($entry['asks']) && $action => t('It asks first, one question after the other. Nothing happens before you have answered.'),
            default => '',
        },
    ]);
    // What asks several questions begins with its own start page, and what has answers shows them
    $use = match (true) {
        $entry === null, isset($entry['runs']) => null,
        isset($entry['holds']) => $menu->tree($entry['holds']),
        default => Html::div(['class' => 'buttons'], $menu->choice($entry, isset($entry['sends']) ? $entry['title'] : t('Open it'), ['class' => 'button main-button'])),
    };
    $isTold = $action && $entry && $menu->person->id && $menu->person->may('make_key') && ! $action->inPerson;
    $known = $kind ? ['kind' => $kind->name] : ($sort === 'deed' && $about ? ['about' => $about->id] : []);
    return Html::join([Page::top($page), $says ? Html::p(implode(' ', $says)) : null, $use,
        $isTold ? Html::details(['class' => 'more'], Html::summary(t('The same in a terminal or a program')), Api::both("/do/$action->name", Command::spoken($kind ? $kind->name : $action->name, $sort === 'deed' && $about ? [$about->id] : []), $known)) : null]);
}];
