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
 */
return function (): Html {
    $isEmpty = ! View::places(1);
    return Html::p(['class' => 'blank'], match (true) {
        Person::current()->may('shape') && $isEmpty => t('This page is blank, and so is everything else: it holds what you put there. “Manage” is where the network itself is decided, “Add” makes a page, a list or a format of your own, and any page or list can become the first one.'),
        Person::current()->may('shape') => t('This page is blank: it holds what you put there. “Add” makes a page or a list. While it is open, “Manage” offers “Show it first”, and then it stands here.'),
        $isEmpty => t('There is nothing here yet.'),
        default => t('Nothing has been put on this page yet. What there is stands under “View”.'),
    });
};
