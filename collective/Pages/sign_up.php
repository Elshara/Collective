<?php
namespace Collective;

return ['title' => 'Join', 'inPerson' => true, 'frame' => 'alone', 'open' => true, 'show' => static function (Page $page): Html {
    if (Person::current()->id) { return Html::section(['class' => 'card'], Html::p(t('You are signed in as {name}.', ['name' => Person::current()->title])), Html::a(t('Go on'), ['href' => '/', 'class' => 'button main-button'])); }
    $page->title = t('Join {network}', ['network' => (string) Setting::get('name')]);
    $page->description = (string) Setting::get('description');
    $invitation = (string) ($page->query['invitation'] ?? '');
    $read = $invitation === '' ? null : Invitation::read($invitation);
    if (Setting::get('joining') === 'nobody' || Setting::get('joining') === 'invited' && ! $read) { return Html::section(['class' => 'card empty'], Icon::show('mail'), Html::p(Setting::get('joining') === 'nobody' ? t('Nobody can join at the moment.') : t('You need an invitation to join. Please ask somebody who is here already.'))); }
    $by = $read ? Idea::get($read['person']) : null;
    $place = $read && $read['place'] ? Idea::get($read['place']) : null;
    return Html::join([$by ? Html::p(['class' => 'message'], Idea::avatar($by, 'small', false), $place ? t('{name} invites you to “{space}”.', ['name' => $by->title, 'space' => $place->title]) : t('{name} invites you.', ['name' => $by->title])) : null,
        Action::form(Actions::get('sign_up'), [], ['go' => (string) ($page->query['go'] ?? ''), 'invitation' => $invitation], [], ['more' => Trap::fields()]),
        Html::p(['class' => 'message'], Html::span(t('Do you have an account already?'), ['class' => 'grow']), Html::a(t('Sign in'), ['href' => '/sign-in', 'class' => 'button small-button']))]);
}];
