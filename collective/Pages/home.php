<?php
namespace Collective;

/** The first page: what somebody has built for it. Until then it is blank, and visitors find there how to join. */
return ['title' => 'Home', 'keep' => 60, 'opens' => true, 'view' => static function (Page $page): ?View {
    // A blank page has no list, and neither has one that somebody has written
    $first = isset($page->query['tab']) ? null : Home::first(Person::current());
    if ($first instanceof Idea) { return $first->kind === 'view' ? View::built($first, $page->query, '/') : null; }
    return $first ?? (isset($page->query['tab']) ? new View(['title' => (string) Setting::get('name'), 'loose' => true, 'sort' => 'newest', 'display' => 'feed'], array_diff_key($page->query, ['tab' => 0]), '/') : null);
}, 'show' => static function (Page $page): Html {
    $person = Person::current();
    $page->title = (string) Setting::get('name');
    $page->address = '/';
    $page->hasHeading = false;
    $page->feeds['/feed'] = t('News from {network}', ['network' => $page->title]);
    $page->facts[] = ['@type' => 'WebSite', 'name' => $page->title, 'url' => Request::origin() . '/'] + (Page::find('/search')->isOpen() ? ['potentialAction' => ['@type' => 'SearchAction', 'target' => Request::origin() . '/search?words={words}', 'query-input' => 'required name=words']] : []);
    // What people have to say about themselves here, and have not said yet, comes first
    if ($person->id && $person->missing()) { return Html::join([Html::p(t('Hello {name}. Something about you is still missing here.', ['name' => $person->title])), Wizard::of(Actions::get('introduce'), [], ['only' => 'missing'])->show()]); }
    $first = isset($page->query['tab']) ? null : Home::first($person);
    if ($first instanceof Idea && $first->kind === 'page') { $page->idea = $first; return $page->word('page')->show($page); }
    if ($first instanceof Idea) { $page->idea = $first; $first = View::built($first, $page->query, '/'); }
    return $person->id ? Home::member($page, $first) : Home::guest($page, $first);
}];
