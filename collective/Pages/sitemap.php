<?php
namespace Collective;

/** Everything there is on the network on one page, for people who look for something and for those who listen to pages. */
return ['title' => 'Overview', 'about' => 'Everything there is here, on one page', 'icon' => 'map', 'keep' => 600, 'show' => static function (Page $page): Html {
    $person = Person::current();
    $counts = Network::sizes($person);
    $list = static fn (array $links) => Html::ul(['class' => 'columns-list'], array_map(static fn ($link) => Html::li(Html::a($link[1], ['href' => $link[0]]), isset($link[2]) ? [' ', Html::span($link[2], ['class' => 'muted'])] : null), $links));
    $part = static fn (string $title, array $links) => $links ? Html::section(['class' => 'card'], Html::h2($title), $list($links)) : null;
    $kinds = array_filter(Kind::used(), static fn ($kind) => ! $kind->places && $person->may('see', $kind->name));
    $spaces = Find::kind('space', ['sort' => 'title'])->ideas(200);
    $tags = Find::kind('tag', ['sort' => 'popular'])->ideas(100);
    $pages = Find::kind('page', ['sort' => 'title'])->ideas(100);
    return Html::join([
        $part(t('What people post'), array_map(static fn ($kind) => ["/$kind->address", $kind->called('Section'), Text::number((int) ($counts[$kind->name] ?? 0))], array_values($kinds))),
        $part(t('Find and join in'), [['/', t('Home')], ['/discover', t('Discover')], ['/people', t('People')], ['/spaces', t('Spaces')], ['/search', t('Search')], ...($person->id ? [['/me', t('Everything of mine')], ['/messages', t('Messages')], ['/notices', t('Notices')], ['/settings', t('Settings')]] : [['/sign-in', t('Sign in')], ['/sign-up', t('Join')]]), ['/connect', t('Feeds and connections')]]),
        $part(t('Spaces'), array_map(static fn ($space) => [$space->url(), $space->title, Text::number($space->members)], $spaces)),
        $part(t('Tags'), array_map(static fn ($tag) => [$tag->url(), "#$tag->title", Text::number($tag->members)], $tags)),
        $part(t('Pages'), array_map(static fn ($one) => [$one->url(), $one->title], $pages))]);
}];
