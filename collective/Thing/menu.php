<?php
namespace Collective;

/**
 * Makes the button for everything else that can be done with a thing. What is behind it is worked out when somebody opens
 * it; without JavaScript it is a page.
 *
 *     $post = make('post');
 *     Thing::menu($post)->isEmpty()  →  true
 *     Person::current(ben());
 *     str_contains(Thing::menu($post), "href=\"/do?about=$post->id\"")  →  true
 */
return function (Thing $thing): Html {
    if (! Person::current()->id || ! $thing->id) { return Html::raw(''); }
    return Html::a(['href' => "/do?about=$thing->id", 'class' => 'button plain round small-button', 'data-does' => 'offers', 'aria-label' => t('More for “{title}”', ['title' => $thing->headline(40)]), 'rel' => 'nofollow'], Icon::show('more'));
};
