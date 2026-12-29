<?php
namespace Collective;

/** What can be done with one part of the page that is open: its own local menu. What is about the whole page does not stand there once more. */
return function (Menu $menu, string $id): array {
    $part = $menu->idea && isset($menu->idea->ranks()[(int) $id]) ? Idea::get((int) $id) : null;
    if (! $part || ! $menu->person->sees($part)) { return []; }
    return $menu->without($menu->with($part)->holds('local'), ['menu:local/list', 'menu:local/page', 'run:native', ...array_map(static fn ($name) => "insert:$name", array_keys(Kind::pieces()))]);
};
