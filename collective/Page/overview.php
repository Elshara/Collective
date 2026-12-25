<?php
namespace Collective;

/**
 * Shows all pages of a part of the network as tiles, with a field for finding the right one quickly.
 *
 *     Person::current(ada());
 *     str_contains(Page::overview(Page::find('/settings'), 'settings'), 'href="/settings/privacy"')  →  true
 */
return function (Page $page, string $part): Html {
    $groups = Page::parts($part);
    $here = '/' . strtr($page->word->name, '_', '/');
    $tiles = [];
    foreach ($groups as $group => $words) {
        unset($words[$here]);
        if (! $words) { continue; }
        $tiles[] = Html::section(['data-sieved' => 'group'], $group === '' ? null : Html::h2(t((string) $group), ['class' => 'group-title']), Html::ul(['class' => 'ways'], array_map(static fn ($address, $word) => Html::li(['data-sieved' => 'one'], Html::a(['href' => $address, 'class' => 'way'], Icon::show($word->icon), Html::span(Html::b(t((string) $word->title)), $word->about ? Html::small(t((string) $word->about)) : null))), array_keys($words), $words)));
    }
    return Html::div(['data-does' => 'sieve'], Html::label(['class' => 'sieve', 'data-only' => 'with-script', 'hidden' => true], Html::span(t('What are you looking for?'), ['class' => 'only-heard']), Html::input(['type' => 'search', 'placeholder' => t('What are you looking for?')])), $tiles);
};
