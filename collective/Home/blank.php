<?php
namespace Collective;

/**
 * Says that nothing stands on the first page yet: to whoever can build it, with the way to begin; to everybody else in a few words.
 *
 *     Person::current(olivia());
 *     str_contains(Home::blank(), '“Add”')  →  true
 *     Person::current(ada());
 *     (string) Home::blank()  →  '<p class="blank">There is nothing here yet.</p>'
 */
return function (): Html {
    return Html::p(['class' => 'blank'], Person::current()->may('shape') ? t('This page is blank, and so is everything else: it holds what you put there. “Manage” is where the network itself is decided, “Add” makes a page, a list or a format of your own, and any page or list can become the first one.') : t('There is nothing here yet.'));
};
