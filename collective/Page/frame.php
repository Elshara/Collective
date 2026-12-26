<?php
namespace Collective;

/**
 * Puts the frame around the contents of a page: the bar at the top, the ways on the left, more on the right.
 *
 *     $page = Page::find('/'); $page->title = 'Welcome';
 *     $html = Page::frame($page, Html::p('Hello'));
 *     [str_contains($html, '<title>Welcome · '), str_contains($html, '<p>Hello</p>'), str_contains($html, 'href="#main"')]  →  [true, true, true]
 */
return function (Page $page, Html $content): string {
    $isFull = $page->frame === 'full';
    $language = Text::language();
    $look = Look::of($page);
    // Every page has one main heading. Where the look has no place for it, only those who listen get it, and search engines
    $heading = $page->hasHeading ? Page::heading($page) : (str_contains((string) $content, '<h1') || $page->title === '' ? null : Html::h1($page->title, ['class' => 'only-heard']));
    $main = Html::main(['id' => 'main', 'tabindex' => '-1'], Page::said($page), $heading, ! $page->hasHeading && $page->tabs && ! $page->idea ? Page::tabs($page) : null, $content);
    $body = [
        Html::a(t('Go to the contents'), ['href' => '#main', 'class' => 'skip']),
        Page::top($page),
        Html::div(['class' => ['frame', $page->frame === 'alone' ? 'alone' : ($page->beside ? '' : 'without-beside')]], $isFull ? Page::side($page) : null, $main, $isFull && $page->beside ? Html::aside(['class' => 'beside', 'aria-label' => t('Related')], $page->beside) : null),
        Page::foot($page),
        $isFull ? Page::bottom($page) : null,
        Html::div(['class' => 'toasts', 'id' => 'toasts', 'role' => 'status', 'aria-live' => 'polite']),
    ];
    return '<!DOCTYPE html>' . Html::html(['lang' => $language, 'dir' => in_array(strtok($language, '-'), ['ar', 'fa', 'he', 'ur', 'yi', 'ps', 'dv', 'ckb'], true) ? 'rtl' : 'ltr', 'data-tone' => $look['tone'] === 'auto' ? null : $look['tone']],
        Html::head(Page::head($page, $look)), Html::body(['class' => 'page-' . strtr($page->word->name, '_', '-'), 'data-person' => Person::current()->id ?: null, 'data-shortcuts' => (Person::current()->reading['shortcuts'] ?? true) ? null : 'off'] + (Person::current()->id ? Pulse::listen(Person::current(), 'counts') : []), Html::raw(Page::outline((string) Html::join($body)))));
};
