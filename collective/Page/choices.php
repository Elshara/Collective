<?php
namespace Collective;

/**
 * Shows a page of the settings: a form with the choices that belong to it.
 *
 *     Person::current(ada());
 *     str_contains(Page::choices(Page::find('/settings/reading'), 'reading'), 'name="tone"')  →  true
 */
return function (Page $page, string $name): Html {
    $page->isIndexed = false;
    $page->trail = ['/settings' => t('Settings')];
    return Action::form(Actions::get('choose'), [], ['page' => $name]);
};
