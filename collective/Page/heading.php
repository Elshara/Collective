<?php
namespace Collective;

/**
 * Makes the title of a page, with the ways back, buttons and tabs.
 *
 *     $page = Page::find('/'); $page->title = 'Roses & thorns'; $page->trail = ['/photos' => 'Photos'];
 *     str_contains(Page::heading($page), '<h1>Roses &amp; thorns</h1>')  →  true
 *     str_contains(Page::heading($page), '<a href="/photos">Photos</a>')  →  true
 */
return function (Page $page): Html {
    return Html::join([
        $page->trail ? Html::nav(['aria-label' => t('Where you are')], Html::ol(['class' => 'trail'], array_map(static fn ($link, $title) => Html::li(Html::a(((array) $title)[0], ['href' => $link])), array_keys($page->trail), $page->trail))) : null,
        Html::div(['class' => 'page-head'], Html::h1($page->title), ($buttons = Html::join($page->buttons))->isEmpty() ? null : Html::div(['class' => 'buttons'], $buttons), $page->about !== '' ? Html::p($page->about) : null),
        $page->tabs ? Page::tabs($page) : null,
    ]);
};
