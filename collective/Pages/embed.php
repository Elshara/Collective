<?php
namespace Collective;

/**
 * An idea or a list as a part of another website: /photos/25-roses/embed, /gardeners/embed, /events/embed?display=agenda.
 * Whoever looks at it there is a guest here, whether signed in or not. "tone=dark" and "tone=light" fit it to the page.
 */
return ['title' => 'Part of another website', 'inner' => true, 'frame' => 'bare', 'isFramed' => true, 'keep' => 300, 'type' => 'text/html; charset=utf-8',
    'policy' => "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src * data: blob:; media-src * data: blob:; font-src * data:; connect-src 'self'; frame-src * blob:; object-src 'none'; base-uri 'self'; frame-ancestors *",
    'show' => static function (Page $page): string {
        Person::current(Person::guest());
        $page->isIndexed = false;
        $page->of->allow();
        $tone = $page->query['tone'] ?? '';
        $look = Look::of($page);
        $isList = ! $page->idea || in_array($page->idea->kind, ['space', 'person', 'tag'], true) && empty($page->query['only']);
        if ($isList) {
            $view = $page->of->view(['bar' => false, 'size' => min(50, max(1, (int) ($page->query['size'] ?? 10)))]) ?? throw new Problem(t('This page does not exist.'), '', 404);
            $view->path = $page->path;
            $title = (string) ($view->facts['title'] ?? '');
            $body = Html::join([Html::p(['class' => 'row embedded-foot'], Html::a($title, ['href' => strtok($page->of->path, '?'), 'class' => 'title grow'])), $view->contents()]);
        } else { $title = $page->idea->headline(); $body = Idea::embedded($page->idea); }
        return '<!DOCTYPE html>' . Html::html(['lang' => Text::language(), 'data-tone' => in_array($tone, ['dark', 'light'], true) ? $tone : ($look['tone'] === 'auto' ? null : $look['tone'])],
            Html::head(Html::meta(['charset' => 'utf-8']), Html::meta(['name' => 'viewport', 'content' => 'width=device-width, initial-scale=1']), Html::title($title . ' · ' . Setting::get('name')), Html::meta(['name' => 'robots', 'content' => 'noindex']), Html::link(['rel' => 'canonical', 'href' => $page->idea ? $page->idea->url(true) : Request::origin() . $page->of->path]), Html::base(['target' => '_blank']),
                array_map(static fn ($name) => Html::link(['rel' => 'stylesheet', 'href' => Look::file("$name.css")]), ['base', 'ideas', 'prose', 'view', 'parts', 'inside']), Html::style(Html::raw(Look::variables($look))), Html::script(['type' => 'module', 'src' => Look::file('start.js')])),
            Html::body(['class' => 'embedded-page'], $body));
    }];
