<?php
namespace Collective;

/** What people see without a connection: the pages that their device still knows. It needs nothing else, so it is kept as one piece. */
return ['title' => 'No connection', 'open' => true, 'frame' => 'bare', 'keep' => 3600, 'policy' => "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src * data:; object-src 'none'; base-uri 'self'", 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $look = Look::of($page);
    return Html::join([Html::raw('<!DOCTYPE html>'), Html::html(['lang' => Text::language(), 'data-tone' => $look['tone'] === 'auto' ? null : $look['tone']],
        Html::head(Html::meta(['charset' => 'utf-8']), Html::meta(['name' => 'viewport', 'content' => 'width=device-width, initial-scale=1']), Html::title(t('No connection') . ' · ' . Setting::get('name')), Html::style(Html::raw(Look::variables($look) . "\n" . file_get_contents(ROOT . '/Look/base.css'))), Html::script(['type' => 'module', 'src' => Look::file('offline.js')])),
        Html::body(Html::main(['class' => 'frame alone', 'style' => 'padding:3rem 1rem;max-inline-size:36rem;margin:auto'], Html::h1(t('No connection')), Html::p(t('Your device cannot reach {network} at the moment.', ['network' => (string) Setting::get('name')])),
            Html::p(Html::a(t('Try again'), ['href' => '', 'class' => 'button main-button', 'id' => 'again'])), Html::section(['id' => 'kept', 'hidden' => true], Html::h2(t('Pages that you have visited last')), Html::ul()))))]);
}];
