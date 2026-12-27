<?php
namespace Collective;

/**
 * Makes the page on which an action asks what it needs to know, or whether one is sure.
 *
 *     $photo = make('photo', ['title' => 'Roses'], ada()); Person::current(ada());
 *     $page = Page::find('/do/delete');
 *     $html = (string) Action::ask($page, Actions::get('delete'), [$photo->id], []);
 *     [str_contains($html, 'Roses'), str_contains($html, 'action="/do/delete"'), $page->title]  →  [true, true, 'Delete']
 *     Action::ask($page, Actions::get('hide'), [$photo->id], [])  →  throws
 */
return function (Page $page, Word $action, array $ids, array $values, array $problems = []): Html {
    $person = Person::current();
    $ideas = Idea::many(array_slice($ids, 0, 100));
    $isAlone = in_array($action->on, ['nothing', 'kind'], true);
    $kind = $action->on === 'kind' ? Kinds::find((string) ($values['kind'] ?? 'post')) : null;
    $page->title = $kind ? $kind->called('New') : (count($ideas) === 1 && $action->can('says') ? $action->says(reset($ideas), $values) : $action->called('Do', [], reset($ideas) ?: null));
    $page->about = $action->about && ! $kind ? t((string) $action->about) : '';
    if ($action->on === 'kind') {
        if ($kind && in_array($kind->group, ['content', 'moment'], true) && ! Kind::isOn($kind) && ! ($person->may('switch_kind') && isset(Kind::library()[$kind->name]))) { $kind = null; }
        if (! $kind || ! $person->may($action->name, Idea::make($kind->name, ['place' => (int) ($values['place'] ?? 0)], $person)) && ! Action::begins($action, $kind->name, $person)) { throw $person->id ? new Problem(t('You are not allowed to post this.'), '', 403) : new Problem(t('Please sign in first.'), '', 401); }
    } elseif ($action->on === 'nothing') {
        if (! $person->may($action->name)) { throw $person->id ? new Problem(t('You are not allowed to do this.'), '', 403) : new Problem(t('Please sign in first.'), '', 401); }
    } else {
        $ideas = array_filter($ideas, static fn ($idea) => Action::fits($action, $idea, $person, $values) || Action::begins($action, $idea, $person));
        if (! $ideas) { throw $person->id ? new Problem($ids ? (count($ids) > 1 ? t('This cannot be done with what you have marked.') : t('You are not allowed to do this.')) : t('Please choose something first.'), '', $ids ? 403 : 422) : new Problem(t('Please sign in first.'), '', 401); }
    }
    $count = count($ids);
    $list = $isAlone ? null : Html::div(['class' => 'about-what'], count($ideas) === 1 && $count === 1 ? Html::p(t('About: {title}', ['title' => reset($ideas)->headline(100)]), ['class' => 'muted']) : Html::details(Html::summary(Text::count($count, 'About one idea', 'About {n} ideas')), Html::ul(array_map(static fn ($idea) => Html::li(Html::a($idea->headline(100), ['href' => $idea->url()])), array_slice($ideas, 0, 30))), $count > 30 ? Html::p(t('and {n} more', ['n' => $count - 30]), ['class' => 'muted']) : null));
    $from = Page::back($_GET['go'] ?? $_SERVER['HTTP_REFERER'] ?? '', '');
    $given = array_intersect_key($values, Action::fields($action, $ideas, $values) + array_flip((array) $action->takes) + ['go' => 0]);
    return Html::join([$page->frame === 'bare' ? Html::h2($page->title) : null, $page->frame === 'bare' && $page->about !== '' ? Html::p($page->about, ['class' => 'muted']) : null,
        $kind && $kind->group !== 'building' && count(Kind::used($place = Idea::get((int) ($values['place'] ?? 0)))) > 1 ? Html::nav(['aria-label' => t('Kinds of content')], Kind::ways($place, $kind->name)) : null, $list, $action->confirm ? Html::p(t((string) $action->confirm), ['class' => 'question']) : null,
        Action::form($action, $ideas, $given, $problems, ['about' => implode(',', $ids), 'go' => $from !== '' && ! str_starts_with($from, '/do') ? $from : null, 'class' => $page->frame === 'bare' ? '' : 'card', 'button' => $kind ? ($action->name === 'publish' ? 'Publish' : null) : null, 'more' => $from !== '' ? Html::a(t('Cancel'), ['href' => str_starts_with($from, '/do') ? '/' : $from, 'class' => 'button plain', 'data-closes' => true]) : null]), Action::same($action, $ids, $values)]);
};
