<?php
namespace Collective;

/** Everything there is on the network on one page, for people who look for something, for those who listen to pages, and for search engines. What is empty is not there. */
return ['title' => 'Overview', 'doors' => ['' => ['Everything on one page', 'list-tree']], 'about' => 'Everything there is here, on one page', 'menu' => 'view/lists', 'icon' => 'map', 'order' => 20, 'keep' => 600, 'show' => static function (Page $page): Html {
    $person = Person::current();
    $list = static fn (array $links) => Html::ul(['class' => 'columns-list'], array_map(static fn ($link) => Html::li(Html::a($link['title'], ['href' => $link['address']]), ($link['says'] ?? '') === '' ? null : [' ', Html::span($link['says'], ['class' => 'muted'])]), $links));
    $part = static fn (string $title, array $links) => $links ? Html::section(['class' => 'card'], Html::h2($title), $list($links)) : null;
    $places = View::places();
    $tags = array_map(static fn ($tag) => ['title' => "#$tag->title", 'address' => $tag->url(), 'says' => Text::number($tag->members)], Find::kind('tag', ['sort' => 'popular'])->ideas(100));
    $spaces = Kind::isOn(Kinds::get('space')) ? array_map(static fn ($space) => ['title' => $space->title, 'address' => $space->url(), 'says' => Text::number($space->members)], Find::kind('space', ['sort' => 'title'])->ideas(200)) : [];
    return Html::join([
        $part(t('What there is to see'), [['title' => (string) Setting::get('name'), 'address' => '/', 'says' => t('the first page')], ...$places]),
        $part(Kinds::get('space')->called('Many'), $spaces), $part(t('Tags'), $tags)]);
}];
