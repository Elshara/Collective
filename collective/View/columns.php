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
    $number = static fn (string $title, string $column, ?string $sort) => ['title' => t($title), 'sort' => $sort, 'class' => 'number', 'show' => static fn (Idea $idea) => Text::number((int) $idea->$column)];
    $known = [
        'title' => ['title' => t('Title'), 'sort' => 'title', 'class' => null, 'show' => static fn (Idea $idea) => Html::div(['class' => 'in-title'], $idea->kind === 'person' || $idea->kind === 'space' ? Idea::avatar($idea, 'small', false) : ($idea->picture !== '' ? Html::img(['src' => File::resized($idea->picture, 80, '1:1'), 'alt' => '', 'class' => 'thumbnail', 'loading' => 'lazy']) : null),
            Html::div(Html::a($idea->headline(90), ['href' => $idea->url(), 'class' => 'title']), Html::div(['class' => 'small'], $idea->kind === 'person' ? "@$idea->name" : $idea->word()->called('One'), $idea->state === 'public' ? null : [' · ', Html::b(View::nameOf('state', $idea->state))], $idea->pinned ? [' · ', t('Pinned')] : null, $idea->featured ? [' · ', t('Recommended')] : null)))],
        'person' => ['title' => t('Made by'), 'sort' => null, 'class' => null, 'show' => static fn (Idea $idea) => Html::a($idea->author()->title, ['href' => $idea->author()->leads()])],
        'place' => ['title' => t('In'), 'sort' => null, 'class' => null, 'show' => static fn (Idea $idea) => $idea->place && ($place = Idea::get($idea->place)) && Person::current()->sees($place) ? Html::a($place->headline(40), ['href' => $place->url()]) : ''],
        'state' => ['title' => t('State'), 'sort' => null, 'class' => null, 'show' => static fn (Idea $idea) => Html::span(View::nameOf('state', $idea->state), ['class' => ['badge', ['public' => 'good', 'hidden' => 'bad', 'deleted' => 'bad'][$idea->state] ?? 'warn']])],
        'published' => ['title' => $kinds === ['person'] ? t('Joined') : t('Published'), 'sort' => 'newest', 'class' => null, 'show' => static fn (Idea $idea) => Time::show($idea->published ?: $idea->created)],
        'active' => ['title' => t('Last activity'), 'sort' => 'active', 'class' => null, 'show' => static fn (Idea $idea) => $idea->active ? Time::show($idea->active) : ''],
        'replies' => $number('Comments', 'replies', 'discussed'), 'reactions' => $number('Reactions', 'reactions', 'best'), 'views' => $number('Views', 'views', 'viewed'), 'followers' => $number('Followers', 'followers', 'popular'), 'members' => $number('Members', 'members', 'popular'),
        'role' => ['title' => t('Role'), 'sort' => null, 'class' => null, 'show' => static fn (Idea $idea) => $idea instanceof Person ? t(['member' => 'Member', 'moderator' => 'Moderator', 'administrator' => 'Administrator', 'owner' => 'Owner', 'visitor' => 'Suspended'][array_slice($idea->rank(), -1)[0]] ?? '') : ''],
        'menu' => ['title' => Html::span(t('More'), ['class' => 'only-heard']), 'sort' => null, 'class' => 'check', 'show' => static fn (Idea $idea) => Idea::menu($idea)],
    ];
    $wanted = $view->facts['columns'] ?? ['title', ...(empty($view->facts['person']) && $kinds !== ['person'] ? ['person'] : []), 'state', 'published', 'replies', 'reactions', 'menu'];
    $columns = [];
    foreach ($wanted as $name) {
        if (isset($known[$name])) { $columns[$name] = $known[$name]; continue; }
        $field = null;
        foreach ($kinds as $kind) { $field ??= Field::all($kind)[$name] ?? null; }
        if ($field) { $columns[$name] = ['title' => t((string) $field->title), 'sort' => $field->column || $field->filter || $field->sort ? "field:$name" : null, 'class' => $field->type()->is('number') ? 'number' : null, 'show' => static fn (Idea $idea) => $field->show($idea->$name, $idea)]; }
    }
    return $columns;
};
