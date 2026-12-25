<?php
namespace Collective;

/**
 * Returns the boxes beside the feed: people and spaces that somebody could like, and what many talk about.
 *
 *     ada(); make('space', ['title' => 'Gardeners'], ada());
 *     str_contains((string) Html::join(Suggest::beside(ben())), 'Gardeners')  →  true
 */
return function (Person $person): array {
    $boxes = [];
    $row = static fn (int $id, string $reason) => ($one = Thing::get($id)) ? Html::li(['class' => 'line', 'data-thing' => $id], Thing::avatar($one), Html::div(['class' => 'grow'], Html::a($one->headline(40), ['href' => $one->url(), 'class' => 'title']), Html::div($reason !== '' ? $reason : ($one->kind === 'person' ? "@$one->name" : Text::count($one->members, 'One member', '{n} members')), ['class' => 'muted'])), $one->together()) : null;
    if ($people = Suggest::people($person, 4)) { $boxes[] = Html::section(['class' => 'card'], Html::h2(t('People you may like')), Html::ul(['class' => 'lines'], array_map($row, array_keys($people), $people)), Html::a(t('More people'), ['href' => '/discover?tab=people', 'class' => 'small'])); }
    if ($spaces = Suggest::spaces($person, 3)) { $boxes[] = Html::section(['class' => 'card'], Html::h2(t('Spaces for you')), Html::ul(['class' => 'lines'], array_map($row, array_keys($spaces), $spaces)), Html::a(t('More spaces'), ['href' => '/discover?tab=spaces', 'class' => 'small'])); }
    if ($tags = Suggest::tags()) { $boxes[] = Html::section(['class' => 'card'], Html::h2(t('What people talk about')), Html::ul(['class' => 'tags'], array_map(static fn ($tag) => Html::li(Html::a("#$tag", ['href' => '/tag/' . rawurlencode($tag)])), $tags))); }
    return $boxes;
};
