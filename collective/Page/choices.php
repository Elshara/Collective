<?php
namespace Collective;

/**
 * Shows a page of the settings: the choices that belong to it, each of which leads to its question.
 *
 *     Person::current(ada());
 *     str_contains(Page::choices(Page::find('/settings/reading'), 'reading'), 'step=tone')  →  true
 */
return function (Page $page, string $name): Html {
    $page->isIndexed = false;
    $page->trail = ['/settings' => t('Settings')];
    return Action::form(Actions::get('choose'), [], ['page' => $name, 'here' => $page->address()]);
};
