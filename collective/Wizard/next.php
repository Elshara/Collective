<?php
namespace Collective;

/**
 * Returns the next question that needs an answer, or nothing if everything needed has been said.
 *
 *     Wizard::of(Actions::get('report'), [make('post')])->next()  →  'why'
 *     Wizard::of(Actions::get('share'), [make('post')])->next()  →  ''
 */
return function (Wizard $wizard): string {
    return (string) array_search(false, $wizard->steps(), true);
};
