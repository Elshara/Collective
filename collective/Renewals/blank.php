<?php
namespace Collective;

/** Nothing ready-made any more: formats that nobody has used go back to the shelf, and pages that still say what they said in the beginning into the bin. Both stand in the history of the owner, and can be taken back. */
return ['title' => 'Nothing ready-made', 'order' => 1, 'do' => static function (Person $owner): void {
    Action::run('empty_shelf', null, [], $owner, 'update');
    $pages = array_filter(Find::kind('page', ['person' => $owner->id, 'states' => ['public']], $owner)->ideas(20), static fn ($page) => in_array($page->name, ['about', 'guidelines', 'privacy'], true) && ! $page->edited && ! $page->came && ! History::of(['idea' => $page->id], 1)); // made by the program, and never touched
    if ($pages) { Action::run('delete', array_values($pages), [], $owner, 'update'); }
}];
