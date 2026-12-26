<?php
namespace Collective;

return ['title' => 'Feeds', 'icon' => 'rss', 'order' => 10, 'show' => static function (Person $person): Html {
    $key = $person->id ? '?key=' . $person->pass('feed') : '';
    $row = static fn (string $title, string $address, string $icon) => Html::li(['class' => 'line'], Icon::show($icon), Html::div(['class' => 'grow'], $title), Html::span(['class' => 'row'], array_map(static fn ($name, $ending) => Html::a($name, ['href' => rtrim($address, '/') . "/feed$ending$key", 'class' => 'button small-button', 'aria-label' => "$name: $title", 'type' => Format::of(ltrim($ending, '.') ?: 'atom', 'feed')->type]), ['Atom', 'RSS', 'JSON'], ['', '.rss', '.json'])));
    $spaces = $person->id ? Find::kind('space', ['where' => [['id', 'joined']], 'sort' => 'active'])->ideas(20) : [];
    return Html::join([Html::p(t('With a feed, new ideas come to you: in a feed reader, a podcast program or on another website. Every list, every person, every space and every tag has one: add “/feed” to the address.')),
        Html::ul(['class' => 'lines'], $row(t('Everything new'), '/', 'rows-2'), $person->id ? $row(t('My page'), $person->url(), 'user') : null, array_map(static fn ($space) => $row($space->title, $space->url(), 'users'), $spaces)),
        Html::details(['class' => 'more'], Html::summary(t('Feeds for each kind')), Html::ul(['class' => 'lines'], array_map(static fn ($kind) => $row($kind->called('Section'), "/$kind->address", (string) $kind->icon), array_filter(Kind::used(), static fn ($kind) => ! $kind->places)))),
        $person->id ? Html::p(['class' => 'note'], Icon::show('key'), t('These addresses contain a key of your own, so that you find there what you may see here. Do not pass them on.'), ' ', Html::a(t('Make new addresses'), ['href' => '/do/renew_addresses', 'data-does' => 'ask'])) : null]);
}];
