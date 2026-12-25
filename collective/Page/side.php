<?php
namespace Collective;

/**
 * Makes the ways on the left. On phones they open with a button.
 *
 *     substr_count(Page::side(Page::find('/photos')), 'aria-current="page"')  →  1
 */
return function (Page $page): Html {
    $person = Person::current();
    $current = '/' . ($page->thing && $page->thing->kind !== 'space' ? $page->thing->word()->address : explode('/', trim($page->path, '/'))[0]);
    $link = static fn (string $address, string $title, mixed $icon) => Html::li(Html::a(['href' => $address, 'aria-current' => $address === $current || $address === $page->path ? 'page' : null], $icon instanceof Html ? $icon : Icon::show($icon), Html::span($title)));
    $groups = [];
    foreach (Page::ways() as [$address, $title, $icon, $group]) { $groups[$group][] = $link($address, $title, $icon); }
    $spaces = $person->id ? array_slice(Find::kind('space', ['where' => [['id', 'joined']], 'sort' => 'active'])->things(12), 0, 12) : [];
    return Html::nav(['class' => 'side', 'id' => 'side', 'popover' => 'auto', 'aria-label' => t('Ways')],
        array_map(static fn ($title, $links) => $title === '' ? Html::ul($links) : Html::details(['open' => str_contains((string) Html::join($links), 'aria-current')], Html::summary(Icon::show('more'), Html::span($title)), Html::ul($links)), array_keys($groups), $groups),
        $spaces ? [Html::h2(t('My spaces'), ['class' => 'side-title']), Html::ul(array_map(static fn ($space) => $link($space->url(), $space->title, Thing::avatar($space, 'small', false)), $spaces))] : null,
        in_array('moderator', $person->rank(), true) ? [Html::h2(t('Behind the scenes'), ['class' => 'side-title']), Html::ul($link('/manage', t('Manage'), 'sliders'))] : null);
};
