<?php
namespace Collective;

/**
 * Returns where somebody is led who has made a kind: to the list, where the first one can be posted.
 *
 *     $kind = Idea::make('kind', ['title' => 'Recipe', 'plural' => 'Recipes'], olivia())->save();
 *     Kinds::get('kind')->goes($kind)  →  '/recipes'
 */
return function (Idea $kind): string {
    return '/' . (Kinds::find($kind->name)?->address ?? $kind->address);
};
