<?php
namespace Collective;

/**
 * Makes the button for everything else that can be done with an idea. What is behind it is worked out when somebody opens
 * it; without JavaScript it is a page.
 *
 *     $post = make('post');
 *     Idea::menu($post)->isEmpty()  →  true
 *     Person::current(ben());
 *     str_contains(Idea::menu($post), "href=\"/menu/local?about=$post->id\"")  →  true
 */
return function (Idea $idea): Html {
    if (! Person::current()->id || ! $idea->id) { return Html::raw(''); }
    // In the list of an album or a collection, it can be taken out of there
    $holder = Page::current()?->idea;
    $in = $holder && $holder->id !== $idea->id && ! $holder instanceof Space && ! $holder instanceof Person ? "&in=$holder->id" : '';
    return Html::a(['href' => "/menu/local?about=$idea->id$in", 'class' => 'button plain round small-button', 'data-does' => 'pull', 'aria-label' => t('More for “{title}”', ['title' => $idea->headline(40)]), 'rel' => 'nofollow'], Icon::show('more'));
};
