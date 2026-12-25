<?php
namespace Collective;

return ['title' => 'Invitation', 'frame' => 'alone', 'open' => true, 'show' => static function (Page $page): ?Html {
    $page->isIndexed = false;
    $text = (string) ($page->rest[0] ?? '');
    $read = Invitation::read($text) ?? throw new Problem(t('This invitation does not work any more.'), '', 410);
    $by = Thing::get($read['person']);
    $place = $read['place'] ? Thing::get($read['place']) : null;
    $person = Person::current();
    if (! $person->id) { return $page->go('/sign-up?invitation=' . rawurlencode($text)); }
    return Html::section(['class' => 'card empty'], Thing::avatar($by), Html::p($place ? t('{name} invites you to “{space}”.', ['name' => $by->title, 'space' => $place->title]) : t('{name} invites you.', ['name' => $by->title])),
        Html::form(['method' => 'post', 'action' => '/do/accept_invitation'], Html::input(['type' => 'hidden', 'name' => 'invitation', 'value' => $text]), Html::button($place ? t('Join') : t('Follow {name}', ['name' => $by->title]), ['class' => 'main-button'])));
}];
