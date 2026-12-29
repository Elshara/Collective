<?php
namespace Collective;

/** What stands at the end of every page is a toolbar like others now, and no longer a tick on each page. The pages that were there stay there. */
return ['title' => 'The links at the end of every page are a toolbar', 'order' => 4, 'do' => static function (Person $owner): void {
    $found = Db::column("SELECT DISTINCT v.idea FROM {idea_value} v JOIN {idea} i ON i.id = v.idea WHERE v.field = 'foot' AND i.kind = 'page' AND i.state = 'public' ORDER BY v.idea");
    $pages = array_filter(array_map(static fn ($id) => Idea::get((int) $id), $found), static fn ($page) => $page && ! empty($page->data['foot']));
    if (! $pages) { return; }
    uasort($pages, static fn ($a, $b) => strnatcasecmp($a->title, $b->title));
    Toolbar::putAtFoot(array_values($pages), $owner);
    foreach ($pages as $page) { $page->foot = null; $page->save(); }
}];
