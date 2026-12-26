<?php
namespace Collective;

return ['title' => 'Space', 'inner' => true, 'keep' => 60, 'view' => static function (Page $page): ?View {
    $space = $page->idea;
    $url = $space->url();
    $tab = (string) ($page->rest[0] ?? '');
    if (! $space->shows(Person::current())) { return null; }
    if ($tab === '') { return new View(['place' => $space->id, 'deep' => true, 'title' => $space->title, 'sort' => 'newest', 'display' => 'feed', 'size' => 15, 'bar' => false, 'empty' => 'Nothing has been posted here yet.'], $page->query, $url); }
    if ($tab === 'members') { return new View(['kinds' => ['person'], 'ids' => [$space->person, ...Link::sources($space->id, 'member')], 'title' => "$space->title: " . t('Members'), 'display' => 'people', 'filters' => [], 'sorts' => ['popular', 'newest', 'title', 'active']], $page->query, "$url/members"); }
    foreach (Kind::used($space) as $name => $kind) { if ($kind->address === $tab) { return new View(['kinds' => [$name], 'place' => $space->id, 'deep' => true, 'title' => "$space->title: " . $kind->called('Section'), 'display' => $kind->display ?? 'cards', 'sort' => $kind->sort ?? 'newest', 'size' => 24], $page->query, "$url/$tab"); } }
    return null;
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
    $counts = $maySeeInside ? (new Find(['place' => $space->id, 'deep' => true]))->groups('kind', 50) : [];
    $page->tabs = [$url => [t('News'), 'rows-2', null, t('News from {place}', ['place' => $space->title])]];
    foreach (Kind::used($space) as $name => $kind) { if ($maySeeInside && $name !== 'post' && (! empty($counts[$name]) || in_array($name, (array) $space->offers, true))) { $page->tabs["$url/$kind->address"] = [$kind->called('Section'), $kind->icon, $counts[$name] ?? null, $kind->called('In', ['place' => $space->title])]; } }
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
        if (! empty($space->blocks)) { return Html::join([$head, Blocks::show((array) $space->blocks, $space)]); }
        $view = $page->view();
        return Html::join([$head, $view->page === 1 ? Idea::composer($space) : null, $view->page === 1 ? Space::pinned($space) : null, $view->show()]);
    }
    foreach (Kind::used($space) as $name => $kind) {
        if ($kind->address !== $tab) { continue; }
        $page->title = "$space->title: " . $kind->called('Section');
        $page->address = "$url/$tab";
        if ($person->may('fill', $space) && $person->may('publish', Idea::make($name, ['place' => $space->id], $person))) { $add = Html::p(Html::a(['href' => "/do/publish?kind=$name&place=$space->id", 'class' => 'button main-button', 'data-does' => 'ask', 'aria-label' => t('{what} in {place}', ['what' => $kind->called('New'), 'place' => $space->title])], Icon::show('plus'), $kind->called('New'))); }
        return Html::join([$head, $add ?? null, $page->view()->show()]);
    }
    throw new Problem(t('This page does not exist.'), '', 404);
}];
