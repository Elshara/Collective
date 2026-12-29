<?php
namespace Collective;

/**
 * Returns an example by its name if somebody can follow it from the first step to the last, or null.
 *
 *     [Example::find('forum', olivia())?->title, Example::find('forum', ada()), Example::find('nonsense', olivia())]  →  ['Forum', null, null]
 *     [Example::find('mine', ada())?->title, Example::find('mine', Person::guest())]  →  ['A first page of your own', null]
 */
return function (string $name, ?Person $person = null): ?Word {
    $person ??= Person::current();
    $example = $person->id ? Examples::find($name) : null;
    $may = static function (array $step) use ($person): bool {
        $action = Actions::get($step['do']);
        return $action->on === 'kind' ? $person->may($step['do'], (string) $step['also']['kind']) : ($action->on === 'nothing' ? $person->may($step['do']) : Action::mayEver($action, $person));
    };
    return $example && $example->name !== 'any' && ! array_filter($example->steps(), static fn ($step) => ($step['if'] ?? true) && ! $may($step)) ? $example : null;
};
