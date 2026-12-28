<?php
namespace Collective;

/**
 * What can be done: publish, edit, move, follow, buy ... Each action says what it needs to know, who may do it and what
 * happens. Everything that changes something is an action, so that permissions, history, bulk operations, automations,
 * the API and the assistant work for all of them. People can make their own: see the kind "action".
 */
final class Actions extends Words {
    const MADE = 'action';

    /** Of the buttons that people have made, those that do something of their own are actions. Their names never take the place of one that the program has. */
    protected static function made(): array {
        static $from = null, $made = [];
        $all = parent::made();
        if ($from !== $all) {
            [$from, $made] = [$all, []];
            foreach ($all as $own) { if ($facts = Button::facts($own)) { $made["n$own[idea]"] = $facts; } }
        }
        return $made;
    }
}
