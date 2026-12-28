<?php
namespace Collective;

/**
 * Says that nothing stands on the first page yet: to whoever can build it, with the way to begin; to everybody else in a few words.
 *
 *     Person::current(olivia());
 *     str_contains(Home::blank(), 'so is everything else')  →  true
 *     Person::current(ada());
 *     (string) Home::blank()  →  '<p class="blank">There is nothing here yet.</p>'
 *     make('post');
 *     str_contains(Home::blank(), 'under “View”')  →  true
 *     Person::current(olivia());
 *     str_contains(Home::blank(), '“Show it first”')  →  true
 *     $page = make('page', ['title' => 'Welcome', 'state' => 'draft'], cora()); Setting::set('start', $page->url());
 *     str_starts_with(Home::blank(), '<p class="blank">Cora is building this page.')  →  true
 */
return function (): Html {
    $isEmpty = ! View::places(1);
    return Html::p(['class' => 'blank'], match (true) {
        Person::current()->may('shape') && ($begun = Home::begun()) !== null => t('{name} is building this page. It can be seen as soon as it has been published.', ['name' => $begun->author()->title]),
        Person::current()->may('shape') && $isEmpty => t('This page is blank, and so is everything else: it holds what you put there. “Add” puts a text, a list or a button on it, or makes a format of your own. “Manage” is where the network itself is decided.'),
        Person::current()->may('shape') => t('This page is blank: it holds what you put there. “Add” puts a text or a list on it. Any other page or list can stand here as well: while it is open, “Manage” offers “Show it first”.'),
        $isEmpty => t('There is nothing here yet.'),
        default => t('Nothing has been put on this page yet. What there is stands under “View”.'),
    });
};
