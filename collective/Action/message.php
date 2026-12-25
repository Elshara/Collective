<?php
namespace Collective;

/**
 * Says what an action has led to, in one sentence.
 *
 *     $outcome = new Outcome(Actions::get('delete')); $outcome->done = [1];
 *     Action::message($outcome)  →  'Deleted.'
 *     $outcome->done = [1, 2, 3]; $outcome->refused = [4 => 'You are not allowed to do this.'];
 *     Action::message($outcome)  →  'Deleted: 3 things. It did not work with one thing: You are not allowed to do this.'
 */
return function (Outcome $outcome): string {
    $done = count($outcome->done);
    $action = $outcome->action;
    // What can be switched on and off says which of the two has happened
    $isOff = $done && ($action->relation || $action->switch) && ($first = Thing::get($outcome->done[0])) && ! Action::isOn($action, $first);
    $said = $isOff ? ($action->undone ?? 'Taken back') : ($action->after ?? $action->said);
    $text = $done === 0 ? '' : ($done === 1 ? t($said ? (string) $said : 'Done') . '.' : t($said ? (string) $said : 'Done') . ': ' . Text::count($done, 'one thing', '{n} things') . '.');
    if ($outcome->later) { $text .= ' ' . Text::count($outcome->later, 'One more follows in the background.', '{n} more follow in the background.'); }
    if ($outcome->refused) {
        $reasons = implode(' ', array_slice(array_unique($outcome->refused), 0, 3));
        $text .= ' ' . (count($outcome->refused) === 1 && $done === 0 ? $reasons : Text::count(count($outcome->refused), 'It did not work with one thing:', 'It did not work with {n} things:') . ' ' . $reasons);
    }
    return trim($text);
};
