<?php
namespace Collective;

return ['title' => 'Home', 'keep' => 60, 'view' => static fn (Page $page): View => new View(['title' => (string) Setting::get('name'), 'loose' => true, 'sort' => 'newest', 'display' => 'feed'], array_diff_key($page->query, ['tab' => 0]), '/'), 'show' => static function (Page $page): Html {
    $person = Person::current();
    $page->title = (string) Setting::get('name');
    $page->address = '/';
    $page->hasHeading = false;
    $page->feeds['/feed'] = t('News from {network}', ['network' => $page->title]);
    $page->facts[] = ['@type' => 'WebSite', 'name' => $page->title, 'url' => Request::origin() . '/', 'potentialAction' => ['@type' => 'SearchAction', 'target' => Request::origin() . '/search?words={words}', 'query-input' => 'required name=words']];
    // The owner can arrange a front page of blocks
    $front = Thing::called('page', 'front');
    if ($front && $front->state === 'public' && ! empty($front->blocks) && (! $person->id || $front->everyone)) { $page->thing = $front; return $page->word('page')->show($page); }
    if (! $person->id) { return Home::guest($page); }
    return Home::member($page);
}];
