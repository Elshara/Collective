<?php
namespace Collective;

return ['title' => 'Person', 'inner' => true, 'keep' => 60, 'view' => static function (Page $page): ?View {
    $idea = $page->idea;
    $url = $idea->url();
    $tab = (string) ($page->rest[0] ?? '');
    $lists = ['followers' => ['Followers', 'follows', true], 'following' => ['Following', 'follows', false], 'spaces' => ['Spaces', 'member', false]];
    if ($tab === '') { return new View(['person' => $idea->id, 'title' => $idea->title, 'sort' => 'newest', 'display' => 'feed', 'loose' => true, 'size' => 15, 'bar' => false, 'empty' => 'Nothing has been posted here yet.', 'pinned' => true], $page->query, $url); }
    if ($tab === 'replies') { return new View(['kinds' => ['comment'], 'answers' => true, 'person' => $idea->id, 'title' => "$idea->title: " . t('Answers'), 'sort' => 'newest', 'display' => 'list', 'bar' => false], $page->query, "$url/replies"); }
    if (isset($lists[$tab])) {
        [$title, $relation, $isTarget] = $lists[$tab];
        $ids = $isTarget ? Link::sources($idea->id, $relation) : Link::targets($idea->id, $relation);
        return new View(['kinds' => $tab === 'spaces' ? ['space'] : ['person'], 'ids' => $ids ?: [0], 'title' => "$idea->title: " . t($title), 'display' => 'people', 'size' => 24, 'words' => '', 'filters' => [], 'sorts' => ['newest', 'title', 'popular']], $page->query, "$url/$tab");
    }
    foreach (Kind::used() as $name => $kind) { if ($kind->address === $tab) { return new View(['kinds' => [$name], 'person' => $idea->id, 'display' => $kind->display ?? 'cards', 'size' => 24, 'title' => "$idea->title: " . $kind->called('Section')], $page->query, "$url/$tab"); } }
    return null;
}, 'show' => static function (Page $page): ?Html {
    $idea = $page->idea;
    $person = Person::current();
    if ($page->path !== rawurldecode($idea->url()) && ! $page->rest) { return $page->go($idea->url(), 301); }
    Page::about($page, $idea);
    $page->trail = [];
    $page->beside = [];
    $page->feeds[$idea->url() . '/feed'] = $idea->title;
    $tab = (string) ($page->rest[0] ?? '');
    $url = $idea->url();
    $counts = Find::kind(array_keys(Kind::used()), ['person' => $idea->id], $person)->groups('kind', 50);
    $page->tabs = [$url => [t('Posts'), 'rows-2', null, Kinds::get('post')->called('Of', ['name' => $idea->title])]];
    foreach (Kind::used() as $name => $kind) { if (! empty($counts[$name]) && $name !== 'post') { $page->tabs["$url/$kind->address"] = [$kind->called('Section'), $kind->icon, $counts[$name], $kind->called('Of', ['name' => $idea->title])]; } }
    $page->tabs["$url/replies"] = [t('Answers'), 'message-circle', null, t('Answers by {name}', ['name' => $idea->title])];
    $view = $page->view() ?? throw new Problem(t('This page does not exist.'), '', 404);
    if (in_array($tab, ['followers', 'following', 'spaces'], true)) { $page->tabs["$url/$tab"] = [t(['followers' => 'Followers', 'following' => 'Following', 'spaces' => 'Spaces'][$tab]), 'users', null, $view->facts['title']]; $page->isIndexed = false; }
    elseif ($tab !== '' && $tab !== 'replies') { $page->title = $view->facts['title']; $page->address = "$url/$tab"; }
    $interests = $idea->tags ? Html::ul(['class' => 'tags'], array_map(static fn ($tag) => Html::li(Html::a("#$tag", ['href' => '/tag/' . rawurlencode($tag)])), (array) $idea->tags)) : null;
    $page->beside = array_values(array_filter([
        ($facts = $idea->contents('facts')) && ! $facts->isEmpty() || $interests ? Html::section(['class' => 'card'], Html::h2(t('About {name}', ['name' => $idea->title])), $facts, $interests) : null,
        $person->id === $idea->id ? Html::section(['class' => 'card'], Html::h2(t('Your page')), Html::p(t('Say something about yourself and choose how others may get in touch with you.'), ['class' => 'small']), Html::a(t('Change your page'), ['href' => "/do/edit?about=$idea->id", 'class' => 'button small-button', 'data-does' => 'ask'])) : null,
        ($like = $person->id && $person->id !== $idea->id ? Suggest::shared($person, $idea) : null) ? $like : null]));
    return Html::join([Person::header($idea, $page), $tab === '' && $person->id === $idea->id && $view->page === 1 ? Idea::composer() : null, $view->show()]);
}];
