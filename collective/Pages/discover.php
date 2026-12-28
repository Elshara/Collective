<?php
namespace Collective;

return ['title' => 'Discover', 'about' => 'People, spaces and ideas worth knowing', 'icon' => 'compass', 'door' => 2, 'keep' => 60, 'view' => static function (Page $page): ?View {
    $tab = is_string($page->query['tab'] ?? null) ? $page->query['tab'] : '';
    $views = ['people' => ['kinds' => ['person'], 'sort' => 'popular', 'display' => 'people'], 'spaces' => ['kinds' => ['space'], 'sort' => 'popular', 'display' => 'people'],
        '' => ['sort' => 'trending'], 'recommended' => ['where' => [['featured', 'filled']], 'sort' => 'newest', 'empty' => 'Nothing has been recommended yet.'], 'tags' => ['kinds' => ['tag'], 'sort' => 'popular', 'display' => 'cloud', 'size' => 100, 'filters' => []], 'quiet' => ['where' => [['replies', 'is', 0]], 'kinds' => array_values(array_intersect(['topic', 'question', 'post'], array_keys(Kind::used()))), 'sort' => 'newest', 'empty' => 'Everything has been answered.', 'display' => 'list']];
    return isset($views[$tab]) ? new View($views[$tab] + ['title' => t('Discover'), 'display' => 'cards', 'size' => 24], array_diff_key($page->query, ['tab' => 0]), '/discover' . ($tab === '' ? '' : "?tab=$tab")) : null;
}, 'show' => static function (Page $page): Html {
    $person = Person::current();
    $page->views = ['/discover' => [t('Trending'), 'flame'], '/discover?tab=recommended' => [t('Recommended'), 'star'], '/discover?tab=people' => [t('People'), 'user', null, t('People worth knowing')], '/discover?tab=spaces' => [t('Spaces'), 'users', null, t('Spaces worth knowing')], '/discover?tab=tags' => [t('Tags'), 'hash', null, t('Tags that many use')], '/discover?tab=quiet' => [t('Waiting for an answer'), 'ear']];
    if (! Kind::isOn(Kinds::get('space'))) { unset($page->views['/discover?tab=spaces']); }
    $tab = is_string($page->query['tab'] ?? null) ? $page->query['tab'] : '';
    $chosen = array_diff_key($page->query, ['tab' => 0]);
    $path = '/discover' . ($tab === '' ? '' : "?tab=$tab");
    if ($tab === 'people' || $tab === 'spaces') {
        $kind = $tab === 'people' ? 'person' : 'space';
        $found = $person->id && ! $chosen ? ($tab === 'people' ? Suggest::people($person, 12) : Suggest::spaces($person, 12)) : [];
        $suggested = $found ? Html::section(Html::h2(t('For you')), Html::div(['class' => 'cards'], array_map(static fn ($id, $reason) => Html::div(Idea::portrait(Idea::get($id)), $reason !== '' ? Html::p(['class' => 'small muted row'], Html::span($reason, ['class' => 'grow']), Html::form(['method' => 'post', 'action' => '/do/decline', 'data-does' => 'act'], Html::input(['type' => 'hidden', 'name' => 'about', 'value' => $id]), Html::button(Icon::show('close'), ['class' => 'round plain small-button', 'aria-label' => Idea::get($id)->label(t('Do not suggest again'))]))) : null), array_keys($found), $found))) : null;
        return Html::join([$suggested, Html::h2(Kinds::get($kind)->called('All')), $page->view()->show()]);
    }
    $view = $page->view() ?? throw new Problem(t('This page does not exist.'), '', 404);
    $page->beside = $person->id ? Suggest::beside($person) : [];
    $page->feeds[str_replace('/discover', '/discover/feed', $path)] = $page->title;
    return $view->show();
}];
