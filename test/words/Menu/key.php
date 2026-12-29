<?php /* Whatever stands in a menu has a short name, and with it the same comes out again: so everything can be put into a toolbar. */

require_once NF_APP_BASE . '/test/world.php';
extract(world());
$places = ['/', '/photos'];
foreach (['collection', 'person', 'project', 'page', 'course', 'space'] as $kind) { $places[] = strtok(current(Find::kind($kind, [], olivia())->ideas(1))->url(), '#'); }
$off = $without = [];
$count = 0;
$does = static fn (array $entry) => [$entry['address'] ?? '', $entry['sends'] ?? [], $entry['runs'] ?? '', $entry['branch'] ?? '', isset($entry['branch']) ? 0 : count($entry['holds'] ?? [])];
foreach ([[olivia(), $places], [ada(), $places], [Person::guest(), ['/', '/photos']]] as [$person, $where]) {
    Person::current($person);
    $seen = [];
    foreach ($where as $of) {
        $menu = Menu::at($of);
        $look = static function (array $entries, string $way, int $deep = 0) use (&$look, &$off, &$without, &$count, &$seen, $menu, $does): void {
            foreach ($entries as $entry) {
                if (! is_array($entry) || ! empty($entry['isOff'])) { continue; }
                if (isset($entry['group'])) { $look($entry['holds'], $way, $deep); continue; }
                // What only tells something, and the places into which something can be put, say themselves that they stand nowhere else
                if (($entry['key'] ?? null) === '') { if (isset($entry['holds'])) { $look($entry['holds'], "$way › $entry[title]", $deep + 1); } continue; }
                $key = $menu->key($entry);
                // What the formats of the network are like is the same on every page: that is looked at once
                $isSame = str_starts_with($key, 'menu:build/') || str_starts_with($key, 'menu:settings/') || str_starts_with($key, 'do:shape');
                if ($isSame && isset($seen[$key])) { continue; }
                $seen[$key] = true;
                $count++;
                // What only keeps others together has no name of its own: it is found by its title
                if ($key === '') { if (! isset($entry['holds'])) { $without[$entry['title']] = true; } }
                elseif (! ($again = $menu->entry($key)) || $does($again) !== $does($entry) && ! isset($entry['branch'])) { $off["$way › $entry[title]"] = [$key, json_encode($does($entry)), json_encode($again ? $does($again) : null)]; }
                elseif ($menu->means($key) === null) { $off["$way › $entry[title]"] = [$key, 'means nothing']; }
                // What stands on a page has a menu of its own, in which that part is meant
                if ($deep < 3 && ! str_starts_with($key, 'menu:local/part/') && (isset($entry['branch']) || isset($entry['holds']))) { $look(isset($entry['branch']) ? $menu->holds($entry['branch']) : $entry['holds'], "$way › $entry[title]", $deep + 1); }
            }
        };
        foreach ($menu->titles(true) as $name => $title) { $look($menu->holds($name), $title); }
    }
}
[$count > 2000, $off, array_keys($without)]  →  [true, [], []]
