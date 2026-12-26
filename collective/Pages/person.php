<?php
namespace Collective;

return ['title' => 'Person', 'inner' => true, 'keep' => 60, 'show' => static function (Page $page): ?Html {
    $thing = $page->thing;
    $person = Person::current();
    if ($page->path !== rawurldecode($thing->url()) && ! $page->rest) { return $page->go($thing->url(), 301); }
    Page::about($page, $thing);
    $page->trail = [];
    $page->beside = [];
    $page->feeds[$thing->url() . '/feed'] = $thing->title;
    $tab = (string) ($page->rest[0] ?? '');
    $url = $thing->url();
    $counts = Find::kind(array_keys(Kind::used()), ['person' => $thing->id], $person)->groups('kind', 50);
    $page->tabs = [$url => [t('Posts'), 'rows-2']];
    foreach (Kind::used() as $name => $kind) { if (! empty($counts[$name]) && $name !== 'post') { $page->tabs["$url/$kind->address"] = [t((string) $kind->plural), $kind->icon, $counts[$name]]; } }
    $page->tabs["$url/replies"] = [t('Answers'), 'message-circle'];
    $lists = ['followers' => [t('Followers'), 'follows', true], 'following' => [t('Following'), 'follows', false], 'spaces' => [t('Spaces'), 'member', false]];
    $view = null;
    if ($tab === '') { $view = new View(['person' => $thing->id, 'sort' => 'newest', 'display' => 'feed', 'loose' => true, 'size' => 15, 'bar' => false, 'empty' => 'Nothing has been posted here yet.', 'pinned' => true], $page->query, $url); }
    elseif ($tab === 'replies') { $view = new View(['kinds' => ['comment'], 'answers' => true, 'person' => $thing->id, 'sort' => 'newest', 'display' => 'list', 'bar' => false], $page->query, "$url/replies"); }
    elseif (isset($lists[$tab])) {
        [$title, $relation, $isTarget] = $lists[$tab];
        $ids = $isTarget ? Link::sources($thing->id, $relation) : Link::targets($thing->id, $relation);
        $page->tabs["$url/$tab"] = [$title, 'users'];
        $view = new View(['kinds' => $tab === 'spaces' ? ['space'] : ['person'], 'ids' => $ids ?: [0], 'display' => 'people', 'size' => 24, 'words' => '', 'filters' => [], 'sorts' => ['newest', 'title', 'popular']], $page->query, "$url/$tab");
        $page->isIndexed = false;
    } else {
        foreach (Kind::used() as $name => $kind) { if ($kind->address === $tab) { $view = new View(['kinds' => [$name], 'person' => $thing->id, 'display' => $kind->display ?? 'cards', 'size' => 24, 'title' => t((string) $kind->plural)], $page->query, "$url/$tab"); $page->title = "$thing->title: " . t((string) $kind->plural); $page->address = "$url/$tab"; } }
        if (! $view) { throw new Problem(t('This page does not exist.'), '', 404); }
    }
    $interests = $thing->tags ? Html::ul(['class' => 'tags'], array_map(static fn ($tag) => Html::li(Html::a("#$tag", ['href' => '/people?' . http_build_query(['where' => [['tags', 'is', $tag]]])])), (array) $thing->tags)) : null;
    $page->beside = array_values(array_filter([
        ($facts = $thing->contents('facts')) && ! $facts->isEmpty() || $interests ? Html::section(['class' => 'card'], Html::h2(t('About {name}', ['name' => $thing->title])), $facts, $interests) : null,
        $person->id === $thing->id ? Html::section(['class' => 'card'], Html::h2(t('Your page')), Html::p(t('Say something about yourself and choose how others may get in touch with you.'), ['class' => 'small']), Html::a(t('Change your page'), ['href' => "/do/edit?about=$thing->id", 'class' => 'button small-button', 'data-does' => 'ask'])) : null,
        ($like = $person->id && $person->id !== $thing->id ? Suggest::shared($person, $thing) : null) ? $like : null]));
    return Html::join([Person::header($thing, $page), $tab === '' && $person->id === $thing->id && $view->page === 1 ? Thing::composer() : null, $view->show()]);
}];
