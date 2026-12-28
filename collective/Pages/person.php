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
    return $idea->tab($tab, $page->query);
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
    $page->views = [$url => [t('Posts'), 'rows-2', null, Kinds::get('post')->called('Of', ['name' => $idea->title])], ...$idea->tabs($tab), "$url/replies" => [t('Answers'), 'message-circle', null, t('Answers by {name}', ['name' => $idea->title])]];
    $view = $page->view() ?? throw new Problem(t('This page does not exist.'), '', 404);
    if (in_array($tab, ['followers', 'following', 'spaces'], true)) { $page->views["$url/$tab"] = [t(['followers' => 'Followers', 'following' => 'Following', 'spaces' => 'Spaces'][$tab]), 'users', null, $view->facts['title']]; $page->isIndexed = false; }
    elseif ($tab !== '' && $tab !== 'replies') { $page->title = $view->facts['title']; $page->address = "$url/$tab"; }
    $page->beside = array_values(array_filter([$person->id && $person->id !== $idea->id ? Suggest::shared($person, $idea) : null]));
    $head = Person::header($idea);
    if ($tab !== '') { return Html::join([$head, $view->show()]); }
    // What stands on the shelf is not repeated below it
    $view = $view->without(array_keys(Kind::shelves()));
    if ($idea->parts()) { $view->facts['empty'] = 'Nothing else has been posted here yet.'; }
    return Html::join([$head, $view->page > 1 ? null : $idea->shelf(), $view->show()]);
}];
