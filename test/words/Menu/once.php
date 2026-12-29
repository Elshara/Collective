<?php /* The menus are one tree: every function stands in one place only, in a group that says what one does there; and what somebody browses through are names, nothing else. */

require_once NF_APP_BASE . '/test/world.php';
extract(world());
$places = ['/', '/photos', '/people'];
foreach ([$post, $event, $album, $project, $space, ada()] as $one) { $places[] = strtok($one->url(), '#'); }
$places[] = strtok(current(Find::kind('page', [], olivia())->ideas(1))->url(), '#');
$twice = $loose = $names = $told = [];
$count = 0;
foreach ([olivia(), cora(), ada(), Person::guest()] as $person) {
    Person::current($person);
    $same = [[], []];
    foreach ($places as $n => $of) {
        $menu = Menu::at($of);
        // What the network is made of, who is in it and how it is set is the same on every page: that is looked at once, and compared with everything else each time
        [$seen, $groups] = $same;
        // What somebody has put into a menu themselves stands there because they want it so
        $menu->toolbars = [];
        $walk = static function (array $entries, string $way, int $deep) use (&$walk, &$seen, &$groups, &$twice, &$loose, &$told, &$count, $menu, $person, $of): void {
            foreach ($entries as $entry) {
                if (! is_array($entry) || ! empty($entry['isOff'])) { continue; }
                $count++;
                $here = "$way › $entry[title]";
                $holds = $entry['holds'] ?? (isset($entry['branch']) ? $menu->holds($entry['branch']) : null);
                // Nothing stands loose in a menu: each function is in a group
                if ($deep === 1 && $holds === null) { $loose["$person->name $here"] = $of; }
                // The same function, and with the same answer, stands nowhere else. A part of a page has a menu of its own, for something else; and a button that somebody has
                // built stands there because they want it so
                $is = isset($entry['branch']) ? "menu:$entry[branch]" : ($holds === null ? json_encode([$entry['address'] ?? '', $entry['sends'] ?? [], $entry['runs'] ?? '', empty($entry['address']) && empty($entry['sends']) && empty($entry['runs']) ? $entry['title'] : '']) : '');
                if ($is !== '' && Idea::get((int) substr($menu->key($entry), 5))?->kind !== 'action') { if (isset($seen[$is])) { $twice["$person->name $of: $here"] = $seen[$is]; } $seen[$is] = $here; }
                if ($deep <= 2 && $holds !== null) { $groups[$entry['title']][] = $way; }
                if (str_starts_with($entry['branch'] ?? '', 'local/part/')) { continue; }
                if ($holds) { $walk($holds, $here, $deep + 1); }
            }
        };
        $titles = $menu->titles();
        if (! $n) { foreach (array_diff_key($titles, ['file' => 0, 'local' => 0, 'view' => 0]) as $name => $title) { $groups[$title][] = ''; $walk($menu->holds($name), $title, 1); } $same = [$seen, $groups]; }
        foreach (array_intersect_key($titles, ['file' => 0, 'local' => 0, 'view' => 0]) as $name => $title) { $groups[$title][] = ''; $walk($menu->holds($name), $title, 1); }
        foreach ($groups as $title => $ways) { if (count($ways) > 1) { $names[$title] = $ways; } }
        // While browsing, nothing is described: that stands on the page of a function
        foreach (array_keys($menu->titles()) as $name) { if (preg_match('~<li[^>]*>\s*<[^>]*(?<!aria-disabled="true")>(?:(?!</li>).)*<small~s', (string) $menu->pull($menu->holds($name), $name))) { $told["$person->name $of $name"] = true; } }
    }
}
$count > 2500  →  true
$twice  →  []
$loose  →  []
$names  →  []
$told  →  []
