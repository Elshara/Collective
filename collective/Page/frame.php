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
    $language = Text::language();
    $look = Look::of($page);
    // Every page has one main heading. Where the look has no place for it, only those who listen get it, and search engines
    $heading = $page->hasHeading ? Page::heading($page) : (str_contains((string) $content, '<h1') || $page->title === '' ? null : Html::h1($page->title, ['class' => 'only-heard']));
    $purpose = Talk::purpose($page);
    $body = [
        Html::a(t('Go to the contents'), ['href' => '#main', 'class' => 'skip']),
        Html::a($purpose === '' || $purpose === 'build' ? t('What do you want to do?') : t('Write an answer'), ['href' => $purpose === '' ? '#dock' : '#talk-words', 'class' => 'skip']),
        Talk::top($page),
        Html::div(['class' => ['frame', $page->frame === 'full' ? '' : 'is-narrow']], Html::main(['id' => 'main', 'tabindex' => '-1'], Page::said($page), $heading, ! $page->hasHeading && $page->tabs && ! $page->idea ? Page::tabs($page) : null, $content,
            $page->beside ? Html::details(['class' => 'more related'], Html::summary(t('Related')), Html::div(['class' => 'related-inside'], $page->beside)) : null)),
        Talk::dock($page),
        Page::foot($page),
        Html::div(['class' => 'toasts', 'id' => 'toasts', 'role' => 'status', 'aria-live' => 'polite', 'aria-atomic' => 'false']),
    ];
    return '<!DOCTYPE html>' . Html::html(['lang' => $language, 'dir' => Text::direction($language), 'data-tone' => $look['tone'] === 'auto' ? null : $look['tone']],
        Html::head(Page::head($page, $look)), Html::body(['class' => ['page-' . strtr($page->word->name, '_', '-'), Wizard::$isAsking ? 'asks' : ''], 'data-version' => Look::version(), 'data-person' => Person::current()->id ?: null, 'data-shortcuts' => (Person::current()->reading['shortcuts'] ?? true) ? null : 'off'] + (Person::current()->id ? Pulse::listen(Person::current(), 'counts') : []), Html::raw(Page::outline((string) Html::join($body)))));
};
