<?php
namespace Collective;

/**
 * Makes somebody a member, or asks the hosts if they decide about it.
 *
 *     $space = make('space', [], ada()); Action::run('join', $space, [], ben());
 *     [$space->roleOf(ben()), $space->members]  →  ['insider', 1]
 *     $careful = make('space', ['joining' => 'ask'], ada()); $outcome = Action::run('join', $careful, [], ben());
 *     [$careful->roleOf(ben()), Link::exists(ben()->id, 'asks', $careful->id), $outcome->message]  →  [null, true, 'The hosts have been asked. You will hear from them.']
 */
return function (Space $space, array $values, Person $person, Outcome $outcome): void {
    $isInvited = Link::exists($space->id, 'invites', $person->id);
    if ($space->joining === 'pay' && ! $isInvited && ! Link::exists($person->id, 'bought', $space->id)) { $outcome->go = "/do/buy?thing=$space->id"; $outcome->message = t('Please choose how you want to pay.'); return; }
    if ($space->joining === 'ask' && ! $isInvited) {
        $answers = [];
        foreach ((array) $space->questions as $n => $question) { $answers[$question] = $values['answer' . ($n + 1)] ?? ''; }
        Link::add($person->id, 'asks', $space->id, '', null, ['answers' => $answers]);
        $outcome->message = t('The hosts have been asked. You will hear from them.');
        return;
    }
    $space->admit($person);
    $outcome->go = $space->url();
};
