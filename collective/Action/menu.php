<?php
namespace Collective;

/**
 * Shows everything that somebody can do with a thing, in groups.
 *
 *     $post = make('post', ['title' => 'Roses'], ada()); Person::current(ada());
 *     $html = (string) Action::menu(Page::find('/do'), [$post->id]);
 *     [str_contains($html, "/do/edit?about=$post->id"), str_contains($html, "/do/delete?about=$post->id"), str_contains($html, '/do/hide')]  →  [true, true, false]
 */
return function (Page $page, array $ids): Html {
    $things = Thing::many(array_slice($ids, 0, 20));
    $person = Person::current();
    if (! $person->id) { throw new Problem(t('Please sign in first.'), '', 401); }
    $thing = reset($things) ?: null;
    if (! $thing || ! $person->sees($thing)) { throw new Problem(t('It does not exist any more.'), '', 404); }
    $page->title = count($things) === 1 ? $thing->headline() : Text::count(count($things), 'One thing', '{n} things');
    $offers = Action::offers($thing, $person);
    unset($offers['like'], $offers['reply'], $offers['fill'], $offers['vote'], $offers['attend']);
    $groups = [];
    foreach ($offers as $name => $action) { if (! $action->many || $action->fits && false) { $groups[$action->group][$name] = $action; } }
    $order = array_flip(['use', 'react', 'make', 'manage', 'members', 'people', 'moderate', 'safety']);
    uksort($groups, static fn ($a, $b) => ($order[$a] ?? 9) <=> ($order[$b] ?? 9));
    $html = [];
    foreach ($groups as $group => $actions) {
        if ($html) { $html[] = Html::hr(); }
        foreach ($actions as $action) { $html[] = Action::button($action, $thing, ['class' => $action->isDangerous ? 'danger' : '', 'title' => $action->about ? t((string) $action->about) : null]); }
    }
    $html[] = Html::hr();
    $html[] = Html::a(['href' => $thing->url(), 'data-does' => 'copy', 'data-text' => $thing->url(true)], Icon::show('link'), t('Copy the address'));
    $html[] = Html::a(['href' => "/history?thing=$thing->id"], Icon::show('history'), t('What has happened to it'));
    return Html::div(['class' => $page->frame === 'bare' ? 'offers' : 'menu-list offers-page'], $html);
};
