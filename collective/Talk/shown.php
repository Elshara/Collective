<?php
namespace Collective;

/**
 * Shows a list in the conversation, with its beginning and a link to all of it; any other page is offered as a link.
 *
 *     make('post', ['title' => 'Roses'], ada()); Person::current(ada());
 *     [str_contains(Talk::shown('/posts'), 'Roses'), str_contains(Talk::shown('/settings'), 'href="/settings"')]  →  [true, true]
 *     str_contains(Talk::shown('/manage/system'), 'not allowed')  →  true
 */
return function (string $address): Html {
    parse_str((string) parse_url($address, PHP_URL_QUERY), $query);
    $page = Page::find(rawurldecode((string) parse_url($address, PHP_URL_PATH)), $query);
    if (! $page || $page->word->name === 'any' || $page->word->isData) { return Talk::said(t('I cannot find that.')); }
    try { $page->allow(); } catch (Problem $problem) { return Talk::said($problem->getMessage()); }
    $go = static fn (string $title) => Html::p(Html::a($title, ['href' => $address, 'class' => 'button']));
    $tab = (string) ($query['tab'] ?? '');
    $view = $address === '/me?tab=todo' ? new View(Person::current()->todo() + ['title' => t('To do'), 'kinds' => array_keys(Kind::used() + ['step' => 1]), 'display' => 'list'], [], '/me?tab=todo') : ($tab === '' || $page->word->name === 'home' ? $page->view() : null);
    if (! $view) { $title = $page->idea?->id ? $page->idea->headline() : t((string) $page->word->title); return Talk::said(Html::join([Html::p($title . ($page->word->about ? '. ' . t((string) $page->word->about) : '')), $go(t('Open {page}', ['page' => $title]))])); }
    $view = new View(['size' => 5, 'bar' => false, 'heading' => false, 'bulk' => false, 'id' => 'said'] + $view->facts, array_diff_key($view->chosen, ['size' => 0]), $view->path, $view->person);
    $count = $view->count();
    $title = (string) ($view->facts['title'] ?? '');
    if (! $count) { return Talk::said(Html::join([Html::p(t('{title}: there is nothing yet that fits.', ['title' => $title])), $go(t('Open {page}', ['page' => $title]))])); }
    $ideas = Idea::warm($view->find->ideas(5));
    return Talk::said(Html::join([Html::p(t('{title}: {n}', ['title' => $title, 'n' => Text::number($count)])), Html::ul(['class' => 'lines'], array_map(static fn ($idea) => $idea->line(), array_values($ideas))), $go($count > 5 ? t('See all {n}', ['n' => Text::number($count)]) : t('Open {page}', ['page' => $title]))]));
};
