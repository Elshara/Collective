<?php
namespace Collective;

/**
 * Returns the questions that need an answer, in their order, and whether each has one: what is needed and does not stand there by
 * itself, and what says about itself that it is asked. Everything else can be added when somebody wants it.
 *
 *     Wizard::of(Actions::get('report'), [make('post')])->steps()  →  ['why' => false]
 *     Wizard::of(Actions::get('sign_up'), [])->steps()  →  ['title' => false, 'email' => false, 'password' => false]
 *     Wizard::of(Actions::get('move'), [make('post')])->steps()  →  ['place' => false]
 *     Wizard::of(Actions::get('choose'), [], ['page' => 'reading'])->steps()  →  []
 *     Wizard::of(Actions::get('publish'), [], ['kind' => 'post'])->steps()  →  ['text' => false]
 */
return function (Wizard $wizard): array {
    [$fields, $values] = $wizard->read();
    if ($wizard->keeps) { return $wizard->action->can('open') ? array_intersect_key($wizard->action->open($wizard->ideas, $wizard->given), $fields) : []; }
    $isThere = static fn (string $name) => ! in_array($values[$name] ?? null, [null, '', [], false], true);
    $steps = $last = [];
    foreach ($fields as $name => $field) {
        $isSent = array_key_exists($name, $wizard->sent) || array_key_exists($name, $wizard->secret);
        $isAsked = $field->isAsked || count($fields) === 1;
        $isNeeded = $field->required && in_array($field->default, [null, '', [], false], true) || $field->needs && ! array_filter((array) $field->needs, $isThere);
        if (! $isAsked && ! $isNeeded || ! $isSent && $isThere($name) && (! $isAsked || isset($wizard->given[$name]))) { continue; }
        $isDone = $isSent && ($isThere($name) || ! $field->required);
        // A password is never kept, so nothing comes after it
        if ($field->type()->is('password')) { $last[$name] = $isDone; } else { $steps[$name] = $isDone; }
    }
    return $steps + $last;
};
