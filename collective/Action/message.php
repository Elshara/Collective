<?php
namespace Collective;

/**
 * Says what an action has led to, in one sentence.
 *
 *     $outcome = new Outcome(Actions::get('delete')); $outcome->done = [1];
 *     Action::message($outcome)  →  'Deleted.'
 *     $outcome->done = [1, 2, 3]; $outcome->refused = [4 => 'You are not allowed to do this.'];
 *     Action::message($outcome)  →  'Deleted: 3 ideas. It did not work with one idea: You are not allowed to do this.'
 *
 * An answer that counts at once, such as a setting, is confirmed as well, although no idea has changed.
 *
 *     [Action::message(new Outcome(Actions::get('configure'))), Action::message(new Outcome(Actions::get('sign_in')))]  →  ['Kept.', '']
 */
return function (Outcome $outcome): string {
    $done = count($outcome->done);
    $action = $outcome->action;
    // What can be switched on and off says which of the two has happened
    $isOff = $done && ($action->relation || $action->switch) && ($first = Idea::get($outcome->done[0])) && ! Action::isOn($action, $first);
    $said = (string) ($isOff ? ($action->undone ?? 'Taken back') : ($action->after ?? $action->said ?? 'Done'));
    $isKept = $done === 0 && $action->on === 'nothing' && $action->keeps && ! $outcome->refused && ! $outcome->problems;
    $text = $isKept ? t($said) . '.' : ($done === 0 || $said === '' ? '' : ($done === 1 ? t($said) . '.' : t($said) . ': ' . Text::count($done, 'one idea', '{n} ideas') . '.'));
    if ($outcome->later) { $text .= ' ' . Text::count($outcome->later, 'One more follows in the background.', '{n} more follow in the background.'); }
    if ($outcome->refused) {
        $reasons = implode(' ', array_slice(array_unique($outcome->refused), 0, 3));
        $text .= ' ' . (count($outcome->refused) === 1 && $done === 0 ? $reasons : Text::count(count($outcome->refused), 'It did not work with one idea:', 'It did not work with {n} ideas:') . ' ' . $reasons);
    }
    return trim($text);
};
