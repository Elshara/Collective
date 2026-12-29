<?php
namespace Collective;

/**
 * Makes the title of a page, with what it says about itself and its buttons. Above it stands where the function is in the menu, so that everybody finds it the next time.
 * Where the page belongs and what else can be seen there stands in the menu itself.
 *
 *     $page = Page::find('/'); $page->title = 'Roses & thorns'; $page->about = 'All about them';
 *     str_contains(Page::heading($page), '<h1>Roses &amp; thorns</h1>')  →  true
 *     str_contains(Page::heading($page), '<p>All about them</p>')  →  true
 *     Person::current(ada());
 *     str_starts_with(Page::heading(Page::find('/settings/keys')), '<div class="page-head"><nav class="crumbs"')  →  true
 */
return function (Page $page): Html {
    return Html::div(['class' => 'page-head'], Menu::crumbs(Page::stands($page)), Html::h1($page->title), ($buttons = Html::join($page->buttons))->isEmpty() ? null : Html::div(['class' => 'buttons'], $buttons), $page->about !== '' ? Html::p($page->about) : null);
};
