<?php
namespace Collective;

/** Takes away a shortcut, the start page or the usual way of a list that somebody has chosen. "what" is one of these, "address" says which. */
return ['title' => 'Take it away', 'said' => 'Taken away', 'icon' => 'x', 'group' => 'account', 'on' => 'nothing', 'who' => ['member'], 'inner' => true, 'silent' => true, 'takes' => ['what', 'address'],
    'do' => static function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
        [$what, $address] = [(string) ($values['what'] ?? ''), (string) ($values['address'] ?? '')];
        $step = Step::take(static function () use ($person, $what, $address) {
            if ($what === 'start') { $person->starts = null; }
            elseif ($what === 'usual') { $person->usual = array_diff_key((array) $person->usual, [$address => 1]) ?: null; }
            else { $person->shortcuts = array_values(array_filter((array) $person->shortcuts, static fn ($one) => $one['address'] !== $address)) ?: null; }
            $person->save();
        }, [$person]);
        [$old, $new] = Idea::diff($step->ideas[$person->id], Idea::copyOf($person));
        $outcome->step = History::add($person, 'forget_view', $person, $old ?: null, $new ?: null, $outcome->via);
        $outcome->go = '/me?tab=views';
    }];
