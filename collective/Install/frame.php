<?php
namespace Collective;

/**
 * Puts the frame around the pages of the installation: they look like the network that is being made, in the colours that
 * have been chosen.
 *
 *     $html = Install::frame('Hello', [Html::p('There')]);
 *     [str_starts_with($html, '<!DOCTYPE html>'), str_contains($html, '<h1>Hello</h1>'), str_contains($html, ':root:has([value="berry"]:checked){--accent:')]  →  [true, true, true]
 */
return function (string $title, array $contents, ?string $name = null): string {
    // Every look is there already, so the colours change without a script
    $looks = implode('', array_map(static fn ($look) => str_replace(':root{', ":root:has([value=\"$look->name\"]:checked){", Look::variables($look->facts)), Looks::all()));
    // Only the page with the questions has a picture of the network
    $preview = $name === null ? null : Html::div(['class' => 'install-preview', 'aria-hidden' => 'true'],
        Html::div(['class' => 'preview-bar'], Html::span(['class' => 'brand-mark', 'id' => 'letter'], function_exists('mb_substr') ? mb_strtoupper(mb_substr($name !== '' ? $name : 'N', 0, 1)) : 'N'), Html::b($name !== '' ? $name : t('Your network'), ['id' => 'called']), Icon::show('search'), Icon::show('bell')),
        Html::div(['class' => 'preview-body'],
            Html::div(['class' => 'preview-side'], array_map(static fn ($icon) => Html::span(Icon::show($icon), Html::i()), ['home', 'compass', 'users', 'image', 'calendar'])),
            Html::div(['class' => 'preview-feed'],
                Html::div(['class' => 'preview-card'], Html::div(['class' => 'preview-by'], Html::span(['class' => 'preview-face'], Icon::show('user')), Html::b(t('You'), ['id' => 'owner-called']), Html::small(t('just now'))), Html::p(t('Hello! This is where we meet.')), Html::div(['class' => 'preview-doings'], Icon::show('heart'), Icon::show('message-circle'), Icon::show('share-2'))),
                Html::div(['class' => 'preview-card'], Html::div(['class' => 'preview-picture'], Icon::show('image')), Html::div(['class' => 'preview-lines'], Html::i(), Html::i())))));
    return '<!DOCTYPE html>' . Html::html(['lang' => Text::language(), 'dir' => Text::direction()], Html::head(
        Html::meta(['charset' => 'utf-8']), Html::meta(['name' => 'viewport', 'content' => 'width=device-width, initial-scale=1, viewport-fit=cover']), Html::meta(['name' => 'robots', 'content' => 'noindex']),
        Html::title($title), Html::raw('<link rel="icon" href="data:,">'),
        array_map(static fn ($file) => Html::link(['rel' => 'stylesheet', 'href' => Look::file("$file.css")]), ['base', 'forms', 'view', 'install']),
        Html::style(Html::raw($looks)), $preview ? Html::script(['type' => 'module', 'src' => Look::file('found.js')]) : null),
        Html::body(['class' => 'install'], Html::main(['id' => 'main', 'class' => ['install-main', $preview ? '' : 'is-alone']], Html::div(['class' => 'install-text'], Html::h1($title), $contents), $preview)));
};
