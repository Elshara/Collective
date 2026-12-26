<?php
namespace Collective;

return ['title' => 'Space', 'inner' => true, 'keep' => 60, 'view' => static function (Page $page): ?View {
    $space = $page->idea;
    $url = $space->url();
    $tab = (string) ($page->rest[0] ?? '');
    if (! $space->shows(Person::current())) { return null; }
    if ($tab === '') { return new View(['place' => $space->id, 'deep' => true, 'loose' => true, 'title' => $space->title, 'sort' => 'newest', 'display' => 'feed', 'size' => 15, 'bar' => false, 'empty' => 'Nothing has been posted here yet.'], $page->query, $url); }
    if ($tab === 'members') { return new View(['kinds' => ['person'], 'ids' => [$space->person, ...Link::sources($space->id, 'member')], 'title' => "$space->title: " . t('Members'), 'display' => 'people', 'filters' => [], 'sorts' => ['popular', 'newest', 'title', 'active']], $page->query, "$url/members"); }
    return $space->tab($tab, $page->query);
}, 'show' => static function (Page $page): ?Html {
    $space = $page->idea;
    $person = Person::current();
    $url = $space->url();
    if ($page->path !== rawurldecode($url) && ! $page->rest) { return $page->go($url, 301); }
    Page::about($page, $space);
    $page->trail = [];
    $page->beside = [];
    $page->feeds["$url/feed"] = $space->title;
    $tab = (string) ($page->rest[0] ?? '');
    $maySeeInside = $space->shows($person);
    $isGuide = (bool) array_intersect(['guide', 'host', 'moderator'], $person->roles($space));
    $page->tabs = [$url => [t('News'), 'rows-2', null, t('News from {place}', ['place' => $space->title])], ...($maySeeInside ? $space->tabs($tab) : [])];
    $page->tabs["$url/members"] = [t('Members'), 'users', $space->members, t('Members of {place}', ['place' => $space->title])];
    $page->tabs["$url/about"] = [t('About'), 'info', null, t('About {name}', ['name' => $space->title])];
    if ($isGuide) { $page->tabs["$url/manage"] = [t('Manage'), 'sliders', count(Link::sources($space->id, 'asks')) ?: null, t('Manage {place}', ['place' => $space->title])]; }
    $head = Space::header($space, $page);
    if ($space->guidelines) { $page->beside[] = Html::section(['class' => 'card'], Html::h2(t('Rules of the space')), Html::div(['class' => 'prose'], Html::raw((string) $space->guidelines))); }
    if ($tab === 'about') { return Html::join([$head, Html::section(['class' => 'card'], $space->contents('about'), $space->contents('facts'), $space->contents('tags'), Html::p(['class' => 'muted'], t('Started on {date} by {name}', ['date' => Time::date($space->created, t('j F Y')), 'name' => $space->author()->title])))]); }
    if ($tab === 'manage') { if (! $isGuide) { throw new Problem(t('You are not allowed to see this page.'), '', $person->id ? 403 : 401); } $page->isIndexed = false; return Html::join([$head, Space::board($space, $page)]); }
    if ($tab === 'rules') { if (! $person->may('set_space_rules', $space)) { throw new Problem(t('You are not allowed to see this page.'), '', $person->id ? 403 : 401); } $page->isIndexed = false; return Html::join([$head, Rule::page($page, "$url/rules", (string) ($page->rest[1] ?? ''), $space)]); }
    if ($tab === 'members') {
        if (! $maySeeInside) { throw new Problem(t('Only members of the space can see this.'), '', $person->id ? 403 : 401); }
        $page->isIndexed = false;
        return Html::join([$head, $page->view()->show()]);
    }
    if (! $maySeeInside) { return Html::join([$head, Html::section(['class' => 'card empty'], Icon::show('lock'), Html::p(t('Only members of the space can see what is in it.')), $space->together())]); }
    if ($tab === '') {
        // What stands on the shelf is not repeated below it
        $view = $page->view()->without(array_keys(Kind::shelves()));
        if ($space->parts()) { $view->facts['empty'] = 'Nothing else has been posted here yet.'; }
        return Html::join([$head, $view->page > 1 ? null : [Idea::composer($space), Space::pinned($space), $space->shelf()], $view->show()]);
    }
    $view = $page->view() ?? throw new Problem(t('This page does not exist.'), '', 404);
    $page->title = $view->facts['title'];
    $page->address = "$url/$tab";
    return Html::join([$head, $view->show()]);
}];
