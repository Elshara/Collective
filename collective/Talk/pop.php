<?php
namespace Collective;

/**
 * Puts together what one of the four buttons opens: with a heading of its own in a dialog, without one on a page.
 *
 *     $page = Page::find('/mine');
 *     str_contains(Talk::pop($page, 'x'), '<h2')  →  false
 *     $page->frame = 'bare';
 *     str_contains(Talk::pop($page, 'x'), '<h2>What do you want to change?</h2>')  →  true
 */
return function (Page $page, mixed ...$content): Html {
    $page->isIndexed = false;
    if ($page->word->ask) { [$page->title, $page->about] = [t((string) $page->word->ask), '']; }
    $page->title = $page->title ?: t((string) $page->word->title);
    if ($page->frame !== 'bare') { return Html::join($content); }
    return Html::div(['class' => 'pop'], Html::h2($page->title), ...$content);
};
