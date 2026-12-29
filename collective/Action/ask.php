<?php
namespace Collective;

/**
 * Makes the page on which an action asks what it needs to know, one question at a time, or whether one is sure.
 *
 *     $photo = make('photo', ['title' => 'Roses'], ada()); Person::current(ada());
 *     $page = Page::find('/do/delete');
 *     $html = (string) Action::ask($page, Actions::get('delete'), [$photo->id], []);
 *     [str_contains($html, 'Roses'), str_contains($html, 'action="/do/delete"'), $page->title]  →  [true, true, 'Delete']
 *     Action::ask($page, Actions::get('hide'), [$photo->id], [])  →  throws
 */
return function (Page $page, Word $action, array $ids, array $values, array $problems = [], ?Wizard $wizard = null): Html {
    $ideas = Action::allow($action, $ids, $values);
    $first = reset($ideas) ?: null;
    $kind = $action->on === 'kind' ? Kinds::find((string) ($values['kind'] ?? 'post')) : null;
    $count = count($ids);
    $list = ! $first ? null : Html::div(['class' => 'about-what'], count($ideas) === 1 && $count === 1 ? Html::p(t('About: {title}', ['title' => $first->headline(100)]), ['class' => 'muted']) : Html::details(Html::summary(Text::count($count, 'About one idea', 'About {n} ideas')), Html::ul(array_map(static fn ($idea) => Html::li(Html::a($idea->headline(100), ['href' => $idea->url()])), array_slice($ideas, 0, 30)))));
    $from = Page::back($_GET['go'] ?? $_SERVER['HTTP_REFERER'] ?? '', '');
    $from = str_starts_with($from, '/do') ? '' : $from;
    $given = array_intersect_key($values, Action::fields($action, $ideas, $values) + array_flip((array) $action->takes) + ['go' => 0, 'walk' => 0, 'step' => 0, 'here' => 0, '_alone' => 0, 'example' => 0]);
    $isAsked = Wizard::fits(Action::fields($action, $ideas, $values));
    $wizard ??= Wizard::of($action, $ideas, $given + ($from === '' ? [] : ['go' => $from]));
    [$page->title, $page->way] = [$wizard->title(), $wizard->way()];
    // What it does, a wizard says itself, on its first page
    $says = $kind ? Kind::about($kind, 200) : ($action->can('tells') ? (string) $action->tells($first) : t((string) $action->about));
    $page->about = $isAsked ? '' : $says;
    return Html::join([Page::top($page),
        $list, $action->confirm ? Html::p(t((string) $action->confirm), ['class' => 'question']) : null,
        Action::form($action, $ideas, $given, $problems, ['wizard' => $wizard, 'starts' => true, 'says' => $says, 'about' => implode(',', $ids), 'go' => $from !== '' ? $from : null, 'back' => $from, 'class' => $page->frame === 'bare' ? '' : 'card', 'button' => $kind ? ($action->name === 'publish' ? 'Publish' : null) : null]
            + ($isAsked ? [] : ['more' => $from !== '' ? Html::a(t('Cancel'), ['href' => $from, 'class' => 'button plain', 'data-closes' => true]) : null])),
        $action->can('same') ? $action->same($ids, $values) : Action::same($action, $ids, $values)]);
};
