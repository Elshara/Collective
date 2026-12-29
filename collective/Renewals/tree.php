<?php
namespace Collective;

/** The menus have another order now: where you go, what you do there, and how. What somebody has put into a toolbar is still in it, and opens the same as before. */
return ['title' => 'Toolbars find the menus where they stand now', 'order' => 5, 'do' => static function (Person $owner): void {
    foreach (Db::column("SELECT id FROM {idea} WHERE kind = 'toolbar'") as $id) {
        $toolbar = Idea::get((int) $id);
        $entries = array_map(static fn ($row) => is_array($row) && is_string($row['what'] ?? null) ? ['what' => Menu::moved($row['what'])] + $row : $row, (array) $toolbar?->entries);
        // The same menu once is enough
        $entries = array_values(array_filter($entries, static fn ($row, $n) => ! is_array($row) || ($row['what'] ?? '-') === '-' || array_search($row, $entries, true) === $n, ARRAY_FILTER_USE_BOTH));
        if (! $toolbar || $entries === (array) $toolbar->entries) { continue; }
        [$toolbar->entries, $toolbar->quiet] = [$entries, true];
        $toolbar->save();
    }
}];
