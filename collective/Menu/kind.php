<?php
namespace Collective;

/**
 * Returns the format of what is open, whether it is one idea or their list.
 *
 *     Person::current(ada());
 *     [Menu::at('/events')->kind()?->name, Menu::at(make('post')->url())->kind()?->name, Menu::at('/search')->kind()]  →  ['event', 'post', null]
 */
return function (Menu $menu): ?Word {
    $name = $menu->page?->word->name === 'kind' ? (string) $menu->page->rest[0] : (string) ($menu->part ?? $menu->idea)?->kind;
    return $name === '' ? null : Kinds::find($name);
};
