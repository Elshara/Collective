<?php
namespace Collective;

/** Goes on with taking back what has been done with many ideas at once, a hundred at a time. */
return ['title' => 'Taking back what was done with many ideas', 'do' => static function (array $data): void {
    $person = Idea::get((int) $data['person']);
    if (! $person instanceof Person) { return; }
    Person::current($person);
    History::undoAll((string) $data['via'], $person, new Outcome(Actions::get('undo')), (int) $data['before']);
}];
