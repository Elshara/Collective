<?php
namespace Collective;

/**
 * Makes a whole page: at the top the menu, which is the same everywhere, and below it only what somebody has put on the page.
 *
 *     $html = Page::frame(new Page(Pages::get('home')), Html::p('Hello'));
 *     [str_starts_with($html, '<!DOCTYPE html>'), substr_count($html, '<h1'), str_contains($html, '<main id="main"')]  →  [true, 1, true]
 *     Person::current(ada()); $html = Page::frame(new Page(Pages::get('home')), Html::p('Hello'));
 *     [substr_count($html, '<nav'), substr_count($html, 'class="menu-way"'), str_contains($html, '<footer'), str_contains($html, '<textarea')]  →  [1, 7, false, false]
 */
return function (Page $page, Html $content): string {
    $language = Text::language();
    $look = Look::of($page);
    // Every page has one main heading. Where the look has no place for it, only those who listen get it, and search engines
    $heading = $page->hasHeading ? Page::heading($page) : (str_contains((string) $content, '<h1') || $page->title === '' ? null : Html::h1($page->title, ['class' => 'only-heard']));
    $menu = Menu::here($page);
    $body = [
        Menu::bar($page, $menu),
        Html::main(['id' => 'main', 'tabindex' => '-1', 'class' => $page->frame === 'full' ? null : 'is-narrow'], Page::said($page), $heading, $content),
        Toolbar::foot($menu),
        Html::div(['class' => 'toasts', 'id' => 'toasts', 'role' => 'status', 'aria-live' => 'polite', 'aria-atomic' => 'false']),
    ];
    return '<!DOCTYPE html>' . Html::html(['lang' => $language, 'dir' => Text::direction($language), 'data-tone' => $look['tone'] === 'auto' ? null : $look['tone']],
        Html::head(Page::head($page, $look)), Html::body(['class' => 'page-' . strtr($page->word->name, '_', '-'), 'data-version' => Look::version(), 'data-person' => Person::current()->id ?: null, 'data-local' => $menu->isLocal(), 'data-shortcuts' => (Person::current()->reading['shortcuts'] ?? true) ? null : 'off'] + (Person::current()->id ? Pulse::listen(Person::current(), 'counts') : []), Html::raw(Page::outline((string) Html::join($body)))));
};
