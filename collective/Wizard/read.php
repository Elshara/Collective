<?php
namespace Collective;

/**
 * Returns the questions that make sense after what has been answered, all values as they are now, and what is wrong with them.
 *
 *     array_keys(Wizard::of(Actions::get('report'), [make('post')])->read()[0])  →  ['why', 'text']
 *     Wizard::of(Actions::get('report'), [make('post')], ['why' => 'spam'])->read()[1]['why']  →  'spam'
 */
return function (Wizard $wizard): array {
    $sent = $wizard->secret + $wizard->sent + $wizard->given;
    $all = Action::fields($wizard->action, $wizard->ideas, $sent);
    if (! $wizard->keeps) { $all = Example::suggest($wizard->example, $all); }
    [$values, $problems] = Form::read($all, $sent, $wizard->action->can('before') ? (array) $wizard->action->before($wizard->ideas, $sent) : []);
    // Files are only taken from people who are known here
    $isKnown = Person::current()->id > 0;
    return [array_filter($all, static fn ($field) => ! $field->computed && ! $field->type()->is('hidden') && $field->applies($values) && ($isKnown || ! $field->type()->is('files'))), $values, $problems];
};
