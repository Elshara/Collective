<?php
namespace Collective;

/** Everything about one subject: what has the tag, who likes it, and what is close to it. */
return ['title' => 'Tag', 'inner' => true, 'keep' => 60, 'view' => static function (Page $page): ?View {
    $tag = $page->idea;
    $tab = (string) ($page->rest[0] ?? '');
    if ($tab === 'people') { return new View(['kinds' => ['person'], 'where' => [['tags', 'is', $tag->name]], 'title' => "#$tag->title: " . t('People'), 'sort' => 'popular', 'display' => 'people', 'filters' => []], $page->query, $tag->url() . '/people'); }
    return $tab !== '' ? null : new View(['where' => [['tags', 'is', $tag->name]], 'title' => "#$tag->title", 'about' => $tag->text === '' ? null : Text::excerpt($tag->text, 300), 'sort' => 'newest', 'display' => 'cards', 'size' => 24, 'empty' => 'Nobody has written about this yet.'], $page->query, $tag->url());
}, 'show' => static function (Page $page): ?Html {
    $tag = $page->idea;
    $url = $tag->url();
    if ($page->path !== rawurldecode($url) && ! $page->rest) { return $page->go($url, 301); }
    $view = $page->view() ?? throw new Problem(t('This page does not exist.'), '', 404);
    $person = Person::current();
    $people = Find::kind('person', ['where' => [['tags', 'is', $tag->name]]])->count();
    $count = $person->id ? $tag->members : Find::kind(array_keys(Kind::used()), ['where' => [['tags', 'is', $tag->name]]])->count(); // visitors hear of nothing that they cannot see
    $page->title = "#$tag->title";
    $page->hasHeading = false;
    $page->trail = ['/tags' => t('Tags')];
    $page->address = $url . ($page->rest ? '/people' : '') . ($view->page > 1 ? "?page=$view->page" : '');
    $page->description = $tag->text !== '' ? Text::excerpt($tag->text, 200) : t('Everything about {tag} on {network}', ['tag' => $tag->title, 'network' => (string) Setting::get('name')]);
    $page->picture = $tag->picture;
    $page->feeds["$url/feed"] = "#$tag->title";
    // A subject with hardly anything about it is of no use to search engines
    $page->isIndexed = ! $page->rest && $count >= 2 && ! array_diff_key($page->query, ['page' => 0]);
    $page->views = [$url => [t('Everything'), 'layers', $count ?: null, t('Everything about {word}', ['word' => $tag->title])], "$url/people" => [t('People'), 'user', $people ?: null, t('People who care about {word}', ['word' => $tag->title])]];
    $page->facts[] = ['@type' => 'CollectionPage', 'name' => $page->title, 'url' => $tag->url(true), 'about' => ['@type' => 'Thing', 'name' => $tag->title]];
    $like = Suggest::tagsLike($tag->name, 15);
    $page->beside = array_values(array_filter([$like ? Html::section(['class' => 'card'], Html::h2(t('Related tags')), Html::ul(['class' => 'tags'], array_map(static fn ($one) => Html::li(Html::a("#$one", ['href' => '/tag/' . rawurlencode($one)])), $like))) : null, ...($view->page === 1 && ! $page->rest ? [Sentence::crossings($tag->name), ...array_slice(Suggest::beside($person), 0, 1)] : [])], static fn ($part) => $part && ! $part->isEmpty()));
    return Html::join([
        Html::section(['class' => 'card', 'data-idea' => $tag->id ?: null], Html::div(['class' => 'row'], Html::h1("#$tag->title", ['class' => 'grow']), $tag->id ? [$tag->together(), $tag->menu()] : null),
            Html::p(['class' => 'muted'], Text::count($count, 'One idea', '{n} ideas'), $tag->followers ? ' · ' . Text::count($tag->followers, 'One follower', '{n} followers') : null),
            $tag->text === '' ? null : Html::div(['class' => 'prose'], Html::raw(Markup::shown($tag->text, $tag)))),
        $view->show()]);
}];
