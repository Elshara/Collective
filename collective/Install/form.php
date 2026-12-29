<?php
namespace Collective;

/**
 * Makes the page with the questions, what this server can do, and a picture of the network that changes with the answers.
 *
 *     $html = Install::form(['name' => 'Garden Friends'], ['email' => 'This is needed.']);
 *     [str_contains($html, 'value="Garden Friends"'), str_contains($html, 'id="f-email-problem"'), substr_count($html, '<h1'), str_contains($html, 'https://network.example')]  →  [true, true, 1, true]
 *     preg_match_all('/ required/', $html) - (Install::isFree() ? 0 : 1)  →  4
 */
return function (array $values = [], array $problems = []): string {
    $found = Checkup::all('before');
    $isReady = Checkup::isReady($found);
    $lacks = array_filter($found, static fn ($result) => $result[0] !== 'good');
    $server = Server::here();
    $checks = Html::details(['class' => ['card', 'install-checks'], 'open' => ! $isReady], Html::summary(Icon::show($isReady ? 'circle-check' : 'circle-alert'), Html::span($isReady ? ($lacks ? Text::count(count($lacks), 'Your server is ready. One thing could be better.', 'Your server is ready. {n} things could be better.') : t('Your server is ready.')) : t('Your server is not ready yet.'))), Checkup::shown($found));
    // What only a browser can find out stands here already, for the script to show
    $rules = Html::div(['class' => 'card problem-card', 'id' => 'rules', 'role' => 'alert', 'hidden' => true], Html::p(Html::b(t('The web server does not pass addresses on to the network yet.'))), Html::p(t((string) $server->how)), $server->file === '' && $server->can('rules') ? Html::pre(['tabindex' => '0'], Html::code($server->rules())) : null, Html::a(t('Look again'), ['href' => '/install.php', 'class' => 'button']));
    if (! $isReady) { return Install::frame(t('Set up your network'), [Html::p(t('This server cannot run a network yet. What is missing is in the list, with what to do about it.'), ['class' => 'lead']), $checks, Html::p(Html::a(t('Look again'), ['href' => '/install.php', 'class' => 'button main-button']))]); }
    $isOriginal = Install::isOriginal();
    $fields = Install::fields(null, ! Install::isFree(), $isOriginal);
    if (! Install::isFree()) { Install::code(); }
    // The original is larger than one page: its own steps follow. The script is there for both, the picture only for the new edition
    return Install::frame($isOriginal ? t('Set up the original of 2008') : t('Set up your network'), [
        $isOriginal ? Html::p(t('Four answers, and it is there. Then come its own steps, as they were: what it is about, its features, its look, and the launch.'), ['class' => 'lead']) : Html::p(t('Four answers, and it is there. You can change all of them later.'), ['class' => 'lead']),
        $rules,
        Html::form(['method' => 'post', 'action' => $isOriginal ? '/install.php?edition=2008' : '/install.php', 'class' => 'card', 'id' => 'found', 'data-plain' => $isOriginal], Html::input(['type' => 'hidden', 'name' => '_form', 'value' => '1']),
            isset($problems['']) ? Html::p($problems[''], ['class' => 'problem', 'role' => 'alert']) : ($problems ? Html::p(t('Please check what is marked.'), ['class' => 'problem', 'role' => 'alert']) : null),
            isset($problems['url']) ? Html::p($problems['url'], ['class' => 'problem', 'role' => 'alert']) : null,
            Form::fields($fields, $values, $problems),
            Html::p(t('Its address is {address}.', ['address' => Install::address()]), ['class' => 'muted', 'id' => 'address']),
            Html::div(['class' => 'buttons'], Html::button(t('Make my network'), ['class' => 'main-button'])), Html::p(['class' => 'problem', 'id' => 'failed', 'role' => 'alert'])),
        Html::section(['class' => 'card', 'id' => 'progress', 'hidden' => true], Html::h2(t('Your network is being made'), ['tabindex' => '-1']), Html::ol(['class' => 'install-steps', 'aria-live' => 'polite'])),
        $checks,
        // Whoever has the files of both can still choose the other one
        is_file(NF_APP_BASE . '/lib/index.php') ? Html::p(Html::a($isOriginal ? t('Set up the new edition instead') : t('Set up the original of 2008 instead'), ['href' => '/install.php?edition=' . ($isOriginal ? 'new' : '2008')])) : null,
        $isOriginal ? Html::script(['type' => 'module', 'src' => Look::file('found.js')]) : null,
    ], $isOriginal ? null : (string) ($values['name'] ?? ''));
};
