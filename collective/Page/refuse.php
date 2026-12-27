<?php
namespace Collective;

/**
 * Says why a page cannot be shown, and what to do next: sign in, search, go to the main page.
 *
 *     $page = Page::find('/manage');
 *     str_contains((string) Page::refuse($page, new Problem('Please sign in first.', '', 401)), 'action="/do/sign_in"')  →  true
 *     $page->status  →  401
 */
return function (Page $page, Problem $problem): mixed {
    $page->status = $problem->getCode() ?: 422;
    $page->isIndexed = false;
    $page->hasHeading = $page->frame === 'bare';
    $page->tabs = $page->trail = $page->beside = $page->buttons = [];
    if ($page->wantsData()) { return ['error' => $problem->getMessage(), 'field' => $problem->field]; }
    if ($page->frame === 'full') { $page->frame = 'alone'; }
    $page->title = [401 => t('Sign in'), 403 => t('Not allowed'), 404 => t('Not found')][$page->status] ?? t('That did not work');
    if ($page->frame === 'bare') { return Html::join([Html::h2($page->title), Html::p($problem->getMessage(), ['role' => 'status'])]); }
    if ($page->status === 401) {
        // Whoever comes to the front door of a network that is only for members is asked who they are, like everywhere else
        if ($page->path === '/') { $page->title = (string) Setting::get('name'); return Html::join([Home::door($problem->getMessage()), Account::door()]); }
        return Html::join([Html::p($problem->getMessage(), ['class' => 'message', 'role' => 'status']), Account::door('sign_in', ['go' => $page->path === '/sign-in' ? '/' : $page->address()])]);
    }
    return Html::section(['class' => 'card empty'], Icon::show($page->status === 404 ? 'compass' : 'circle-alert'), Html::h1($page->title), Html::p($problem->getMessage()),
        $page->status === 404 ? Html::form(['action' => '/search', 'role' => 'search', 'class' => 'row', 'aria-label' => t('What are you looking for?')], Html::input(['name' => 'words', 'type' => 'search', 'class' => 'grow', 'aria-label' => t('What are you looking for?'), 'placeholder' => t('Search'), 'value' => trim(preg_replace('@[^\p{L}\p{N}]+|\d{3,}@u', ' ', $page->path))]), Html::button(t('Search'), ['class' => 'main-button'])) : null,
        Html::p(Html::a(t('See what there is here'), ['href' => '/view']), ['class' => 'small']));
};
