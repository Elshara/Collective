<?php
namespace Collective;

/**
 * Returns whether the answer to a question finishes everything. What is made for others to see is looked at as a whole first: this says
 * the fact "sums" of the action.
 *
 *     Wizard::of(Actions::get('sign_in'))->isLast('password')  →  true
 *     Wizard::of(Actions::get('sign_in'))->isLast('name')  →  false
 *     Wizard::of(Actions::get('report'), [make('post')])->isLast('why')  →  true
 *     Person::current(Person::guest());
 *     Wizard::of(Actions::get('publish'), [], ['kind' => 'post'])->isLast('text')  →  false
 */
return function (Wizard $wizard, string $name): bool {
    if ($wizard->keeps) { return false; }
    $steps = $wizard->steps();
    if (array_key_last($steps) !== $name) { return false; }
    [$fields] = $wizard->read();
    return ! $wizard->action->sums || $fields[$name]->type()->is('password') || ! array_diff_key($fields, $steps, $wizard->given);
};
