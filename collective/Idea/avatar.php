<?php
namespace Collective;

/**
 * Shows the picture of a person or a space, or the first letters of the name if there is none.
 *
 *     Idea::avatar(ada(), '', false)  →  '<span class="avatar" aria-hidden="true">A</span>'
 *     str_contains(Idea::avatar(ada()), 'href="/@ada"')  →  true
 *     str_contains(Idea::avatar(Idea::make('space', ['title' => 'Green Fingers']), 'small', false), '>GF<')  →  true
 */
return function (Idea $idea, string $size = '', bool $isLink = true): Html {
    $class = ['avatar', $size === '' ? '' : "avatar-$size", $idea->kind === 'space' ? 'of-space' : ''];
    $words = preg_split('/[\s_.-]+/u', trim($idea->title) ?: '?');
    $letters = mb_strtoupper(mb_substr($words[0], 0, 1) . (count($words) > 1 ? mb_substr(end($words), 0, 1) : ''));
    $inside = $idea->picture === '' ? $letters : Html::img(['src' => File::resized($idea->picture, ['small' => 64, 'large' => 240][$size] ?? 96, '1:1'), 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async']);
    // The name stands next to it: whoever listens to the page should not hear the same twice
    return $isLink && ($leads = $idea->leads()) ? Html::a(['class' => $class, 'href' => $leads, 'tabindex' => '-1', 'aria-hidden' => 'true'], $inside) : Html::span(['class' => $class, 'aria-hidden' => 'true'], $inside);
};
