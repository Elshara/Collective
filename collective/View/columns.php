<?php
namespace Collective;

/**
 * Returns the columns of a table: name => [title, sort, class, show]. The list says which ones it wants; without that they
 * are title, author, state and numbers. The name of any field works.
 *
 *     $columns = (new View(['kinds' => ['photo'], 'columns' => ['title', 'taken']]))->columns();
 *     array_column($columns, 'title')  →  ['Title', 'Taken on']
 *     (string) $columns['title']['show'](make('photo', ['title' => 'Roses', 'id' => 0]))  !== ''  →  true
 */
return function (View $view): array {
    $kinds = (array) ($view->find->view['kinds'] ?? []) ?: ['any'];
    $number = static fn (string $title, string $column, ?string $sort) => ['title' => t($title), 'sort' => $sort, 'class' => 'number', 'show' => static fn (Thing $thing) => Text::number((int) $thing->$column)];
    $known = [
        'title' => ['title' => t('Title'), 'sort' => 'title', 'class' => null, 'show' => static fn (Thing $thing) => Html::div(['class' => 'in-title'], $thing->kind === 'person' || $thing->kind === 'space' ? Thing::avatar($thing, 'small', false) : ($thing->picture !== '' ? Html::img(['src' => File::resized($thing->picture, 80, '1:1'), 'alt' => '', 'class' => 'thumbnail', 'loading' => 'lazy']) : null),
            Html::div(Html::a($thing->headline(90), ['href' => $thing->url(), 'class' => 'title']), Html::div(['class' => 'small'], $thing->kind === 'person' ? "@$thing->name" : t((string) $thing->word()->title), $thing->state === 'public' ? null : [' · ', Html::b(View::nameOf('state', $thing->state))], $thing->pinned ? [' · ', t('Pinned')] : null, $thing->featured ? [' · ', t('Recommended')] : null)))],
        'person' => ['title' => t('Made by'), 'sort' => null, 'class' => null, 'show' => static fn (Thing $thing) => Html::a($thing->author()->title, ['href' => $thing->author()->url()])],
        'place' => ['title' => t('In'), 'sort' => null, 'class' => null, 'show' => static fn (Thing $thing) => $thing->place && ($place = Thing::get($thing->place)) ? Html::a($place->headline(40), ['href' => $place->url()]) : ''],
        'state' => ['title' => t('State'), 'sort' => null, 'class' => null, 'show' => static fn (Thing $thing) => Html::span(View::nameOf('state', $thing->state), ['class' => ['badge', ['public' => 'good', 'hidden' => 'bad', 'deleted' => 'bad'][$thing->state] ?? 'warn']])],
        'published' => ['title' => $kinds === ['person'] ? t('Joined') : t('Published'), 'sort' => 'newest', 'class' => null, 'show' => static fn (Thing $thing) => Time::show($thing->published ?: $thing->created)],
        'active' => ['title' => t('Last activity'), 'sort' => 'active', 'class' => null, 'show' => static fn (Thing $thing) => $thing->active ? Time::show($thing->active) : ''],
        'replies' => $number('Comments', 'replies', 'discussed'), 'reactions' => $number('Reactions', 'reactions', 'best'), 'views' => $number('Views', 'views', 'viewed'), 'followers' => $number('Followers', 'followers', 'popular'), 'members' => $number('Members', 'members', 'popular'),
        'role' => ['title' => t('Role'), 'sort' => null, 'class' => null, 'show' => static fn (Thing $thing) => $thing instanceof Person ? t(['member' => 'Member', 'moderator' => 'Moderator', 'administrator' => 'Administrator', 'owner' => 'Owner', 'visitor' => 'Suspended'][array_slice($thing->rank(), -1)[0]] ?? '') : ''],
        'menu' => ['title' => Html::span(t('More'), ['class' => 'only-heard']), 'sort' => null, 'class' => 'check', 'show' => static fn (Thing $thing) => Thing::menu($thing)],
    ];
    $wanted = $view->facts['columns'] ?? ['title', ...(empty($view->facts['person']) && $kinds !== ['person'] ? ['person'] : []), 'state', 'published', 'replies', 'reactions', 'menu'];
    $columns = [];
    foreach ($wanted as $name) {
        if (isset($known[$name])) { $columns[$name] = $known[$name]; continue; }
        $field = null;
        foreach ($kinds as $kind) { $field ??= Field::all($kind)[$name] ?? null; }
        if ($field) { $columns[$name] = ['title' => t((string) $field->title), 'sort' => $field->column || $field->filter || $field->sort ? "field:$name" : null, 'class' => $field->type()->is('number') ? 'number' : null, 'show' => static fn (Thing $thing) => $field->show($thing->$name, $thing)]; }
    }
    return $columns;
};
