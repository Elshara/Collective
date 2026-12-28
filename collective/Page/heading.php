<?php
namespace Collective;

/**
 * Makes the title of a page, with what it says about itself and its buttons. Where the page belongs and what else can be seen there stands in the menu.
 *
 *     $page = Page::find('/'); $page->title = 'Roses & thorns'; $page->about = 'All about them';
 *     str_contains(Page::heading($page), '<h1>Roses &amp; thorns</h1>')  →  true
 *     str_contains(Page::heading($page), '<p>All about them</p>')  →  true
 */
return function (Page $page): Html {
    return Html::div(['class' => 'page-head'], Html::h1($page->title), ($buttons = Html::join($page->buttons))->isEmpty() ? null : Html::div(['class' => 'buttons'], $buttons), $page->about !== '' ? Html::p($page->about) : null);
};
