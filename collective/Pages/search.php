<?php
namespace Collective;

return ['title' => 'Search', 'icon' => 'search', 'view' => static function (Page $page): ?View {
    $words = mb_substr(trim((string) (is_string($page->query['words'] ?? null) ? $page->query['words'] : '')), 0, 200);
    $tab = (string) (is_string($page->query['in'] ?? null) ? $page->query['in'] : '');
    $kinds = ['' => array_keys(Kind::used()), 'people' => ['person'], 'spaces' => ['space'], 'comments' => ['comment'], 'tags' => ['tag']];
    if (! Kind::isOn(Kinds::get('space'))) { unset($kinds['spaces']); }
    foreach (Kind::used() as $name => $kind) { $kinds[$name] ??= [$name]; }
    if (! isset($kinds[$tab])) { $tab = ''; }
    if ($words === '') { return null; }
    return new View(['kinds' => $kinds[$tab], 'title' => t('What was found'), 'words' => '', 'answers' => $tab === 'comments', 'sort' => 'related', 'display' => ['people' => 'people', 'spaces' => 'people', 'tags' => 'cloud'][$tab] ?? 'list', 'size' => 20, 'empty' => 'Nothing fits. Try fewer or other words.'], ['words' => $words] + array_diff_key($page->query, ['words' => 0, 'in' => 0]), '/search' . ($tab === '' ? '' : "?in=$tab"));
}, 'show' => static function (Page $page): Html {
    $words = mb_substr(trim((string) (is_string($page->query['words'] ?? null) ? $page->query['words'] : '')), 0, 200);
    $page->isIndexed = false;
    $page->hasHeading = false;
    $tab = (string) (is_string($page->query['in'] ?? null) ? $page->query['in'] : '');
    $kinds = ['' => array_keys(Kind::used()), 'people' => ['person'], 'spaces' => ['space'], 'comments' => ['comment'], 'tags' => ['tag']];
    if (! Kind::isOn(Kinds::get('space'))) { unset($kinds['spaces']); }
    foreach (Kind::used() as $name => $kind) { $kinds[$name] ??= [$name]; }
    if (! isset($kinds[$tab])) { $tab = ''; }
    $page->title = $words === '' ? t('Search') : t('Search: {words}', ['words' => $words]);
    $form = Html::form(['action' => '/search', 'role' => 'search', 'class' => 'card row', 'aria-label' => t('What are you looking for?')], Html::label(['class' => 'grow'], Html::span(t('What are you looking for?'), ['class' => 'only-heard']), Html::input(['type' => 'search', 'name' => 'words', 'value' => $words, 'placeholder' => t('Words, names, #tags, "whole sentences", -without'), 'autofocus' => $words === ''])), $tab !== '' ? Html::input(['type' => 'hidden', 'name' => 'in', 'value' => $tab]) : null, Html::button(t('Search'), ['class' => 'main-button']));
    if ($words === '') { return Html::join([Html::h1(t('Search')), $form, Html::section(['class' => 'card'], Html::h2(t('What people talk about')), Html::ul(['class' => 'tags'], array_map(static fn ($tag) => Html::li(Html::a("#$tag", ['href' => '/tag/' . rawurlencode($tag)])), Suggest::tags(30))))]); }
    $query = http_build_query(['words' => $words]);
    foreach (['' => [t('All'), 'layers'], 'people' => [Kinds::get('person')->called('Many'), 'user'], 'spaces' => [Kinds::get('space')->called('Many'), 'users'], 'comments' => [Kinds::get('comment')->called('Many'), 'message-circle'], 'tags' => [Kinds::get('tag')->called('Many'), 'hash']] as $id => $of) { if (isset($kinds[$id])) { $page->views["/search?$query" . ($id === '' ? '' : "&in=$id")] = [...$of, null, "$of[0]: $words"]; } }
    foreach ($tab === '' ? (new Find(['words' => $words]))->groups('kind', 12) : [] as $name => $count) { if (isset($kinds[$name])) { $page->views["/search?$query&in=$name"] = [$title = Kinds::get($name)->called('Many'), Kinds::get($name)->icon, $count, "$title: $words"]; } }
    if ($tab !== '' && ! isset($page->views["/search?$query&in=$tab"])) { $page->views["/search?$query&in=$tab"] = [$title = Kinds::get($tab)->called('Many'), Kinds::get($tab)->icon, null, "$title: $words"]; }
    $first = [];
    if ($tab === '' && empty($page->query['page'])) {
        // A member or a space with this name is probably what somebody is looking for
        $first = Find::kind(['person', ...$kinds['spaces'] ?? []], ['words' => $words, 'sort' => 'related'])->ideas(4);
    }
    $view = $page->view();
    $page->feeds["/search/feed?$query"] = $page->title;
    return Html::join([Html::h1($page->title, ['class' => 'only-heard']), $form, empty($page->query['page']) ? Home::meet($words) : null, $first ? Html::div(['class' => 'cards search-first'], array_map(static fn ($idea) => Idea::portrait($idea), Idea::warm($first))) : null, $view->show(),
        Setting::get('federation') && Person::current()->id && preg_match('@^(https?://\S+|\@?[\w.-]+\@[\w.-]+\.\w+)$@', $words) ? Html::form(['method' => 'post', 'action' => '/do/fetch', 'class' => 'card row'], Html::span(t('Look in other networks as well'), ['class' => 'grow']), Html::input(['type' => 'hidden', 'name' => 'address', 'value' => $words]), Html::button(['class' => 'main-button'], Icon::show('globe'), t('Look it up'))) : null]);
}];
