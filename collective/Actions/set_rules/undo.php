<?php
namespace Collective;

/**
 * The permissions are again as they were.
 *
 *     Action::run('set_rules', null, ['role' => 'member', 'kind' => '*', 'rules' => ['pin' => 'allow']], cora());
 *     History::undo(History::of(['action' => 'set_rules'])[0]['id'], cora());
 *     Rule::all()  →  []
 */
return function (?Thing $thing, array $row, Person $person): void {
    Setting::restore($row);
};
