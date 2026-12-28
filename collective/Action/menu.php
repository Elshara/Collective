<?php
namespace Collective;

/**
 * Shows what can be done with an idea: in the menu, when somebody asks for it at the idea, and as a page of its own.
 *
 *     Person::current(ada()); $page = new Page(Pages::get('do'), '/do');
 *     str_contains(Action::menu($page, [make('post', ['title' => 'Tea'], ada())->id]), '/do/edit?about=')  →  true
 *     $page->title  →  'Tea'
 *     Person::current(Person::guest());
 *     Action::menu($page, [make('post')->id])  →  throws
 */
return function (Page $page, array $ids): Html {
    if (! Person::current()->id) { throw new Problem(t('Please sign in first.'), '', 401); }
    $idea = Idea::get((int) reset($ids));
    if (! $idea || ! Person::current()->sees($idea)) { throw new Problem(t('It does not exist any more.'), '', 404); }
    $page->title = $idea->headline();
    return Menu::panel($page, Menu::deeds($idea, (int) ($page->query['in'] ?? 0)));
};
