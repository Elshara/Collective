<?php
namespace Collective;

return ['title' => 'Sign in', 'inPerson' => true, 'frame' => 'alone', 'open' => true, 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $go = Page::back((string) ($page->query['go'] ?? ''));
    if (($page->rest[0] ?? '') === 'link') {
        $page->title = t('Come in');
        $key = (string) ($page->query['key'] ?? '');
        if ($key !== '' && Account::opened('come in', $key)) { return Action::form(Actions::get('come_in'), [], ['key' => $key]); }
        return Html::section(['class' => 'card empty'], Icon::show('clock'), Html::p(t('This address does not work any more. Please sign in.')), Html::a(t('Sign in'), ['href' => '/sign-in', 'class' => 'button main-button']));
    }
    if (Person::current()->id && ($page->rest[0] ?? '') !== 'code') { return Html::section(['class' => 'card'], Html::p(t('You are signed in as {name}.', ['name' => Person::current()->title])), Html::a(t('Go on'), ['href' => $go, 'class' => 'button main-button'])); }
    if (($page->rest[0] ?? '') === 'code') { $page->title = t('Enter the code'); return Action::form(Actions::get('enter_code'), [], ['key' => (string) ($page->query['key'] ?? '')]); }
    return Html::join([Action::form(Actions::get('sign_in'), [], ['go' => $go, 'begun' => Input::text('begun')], [], ['more' => Html::a(t('Forgot your password?'), ['href' => '/password'])]),
        Setting::get('joining') === 'nobody' ? null : Html::p(['class' => 'message'], Html::span(t('Are you new here?'), ['class' => 'grow']), Html::a(t('Join'), ['href' => '/sign-up' . ($go === '/' ? '' : '?go=' . rawurlencode($go)), 'class' => 'button small-button']))]);
}];
