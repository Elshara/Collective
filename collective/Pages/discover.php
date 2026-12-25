<?php
namespace Collective;

return ['title' => 'Discover', 'about' => 'People, spaces and things worth knowing', 'icon' => 'compass', 'keep' => 60, 'show' => static function (Page $page): Html {
    $person = Person::current();
    $page->tabs = ['/discover' => [t('Trending'), 'flame'], '/discover?tab=recommended' => [t('Recommended'), 'star'], '/discover?tab=people' => [t('People'), 'user'], '/discover?tab=spaces' => [t('Spaces'), 'users'], '/discover?tab=tags' => [t('Tags'), 'hash'], '/discover?tab=quiet' => [t('Waiting for an answer'), 'ear']];
    $tab = is_string($page->query['tab'] ?? null) ? $page->query['tab'] : '';
    $chosen = array_diff_key($page->query, ['tab' => 0]);
    $path = '/discover' . ($tab === '' ? '' : "?tab=$tab");
    if ($tab === 'people' || $tab === 'spaces') {
        $kind = $tab === 'people' ? 'person' : 'space';
        $found = $person->id && ! $chosen ? ($tab === 'people' ? Suggest::people($person, 12) : Suggest::spaces($person, 12)) : [];
        $suggested = $found ? Html::section(Html::h2(t('For you')), Html::div(['class' => 'cards'], array_map(static fn ($id, $reason) => Html::div(Thing::portrait(Thing::get($id)), $reason !== '' ? Html::p(['class' => 'small muted row'], Html::span($reason, ['class' => 'grow']), Html::form(['method' => 'post', 'action' => '/do/decline', 'data-does' => 'act'], Html::input(['type' => 'hidden', 'name' => 'about', 'value' => $id]), Html::button(Icon::show('close'), ['class' => 'round plain small-button', 'aria-label' => t('Do not suggest again')]))) : null), array_keys($found), $found))) : null;
        return Html::join([$suggested, Html::h2(t('All')), (new View(['kinds' => [$kind], 'sort' => 'popular', 'display' => 'people', 'size' => 24], $chosen, $path))->show()]);
    }
    $views = ['' => ['sort' => 'trending'], 'recommended' => ['where' => [['featured', 'filled']], 'sort' => 'newest', 'empty' => 'Nothing has been recommended yet.'], 'tags' => ['kinds' => ['tag'], 'sort' => 'popular', 'display' => 'cloud', 'size' => 100, 'filters' => []], 'quiet' => ['where' => [['replies', 'is', 0]], 'kinds' => array_values(array_intersect(['topic', 'question', 'post'], array_keys(Kind::used()))), 'sort' => 'newest', 'empty' => 'Everything has been answered.', 'display' => 'list']];
    if (! isset($views[$tab])) { throw new Problem(t('This page does not exist.'), '', 404); }
    $page->beside = $person->id ? Suggest::beside($person) : [];
    return (new View($views[$tab] + ['display' => 'cards', 'size' => 24], $chosen, $path))->show();
}];
