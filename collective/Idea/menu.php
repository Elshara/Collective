<?php
namespace Collective;

/**
 * Makes the button for everything else that can be done with an idea. What is behind it is worked out when somebody opens
 * it; without JavaScript it is a page.
 *
 *     $post = make('post');
 *     Idea::menu($post)->isEmpty()  →  true
 *     Person::current(ben());
 *     str_contains(Idea::menu($post), "href=\"/do?about=$post->id\"")  →  true
 */
return function (Idea $idea): Html {
    if (! Person::current()->id || ! $idea->id) { return Html::raw(''); }
    return Html::a(['href' => "/do?about=$idea->id", 'class' => 'button plain round small-button', 'data-does' => 'offers', 'aria-label' => t('More for “{title}”', ['title' => $idea->headline(40)]), 'rel' => 'nofollow'], Icon::show('more'));
};
