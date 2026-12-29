<?php /* Whatever the program can do is found in the menus, for each as far as they may; and nothing there leads to a closed door. */

require_once NF_APP_BASE . '/test/world.php';
require_once NF_APP_BASE . '/test/visit.php';
extract(world());
$places = ['/photos'];
foreach (['collection', 'person', 'project', 'page', 'course', 'space', 'poll'] as $kind) { $places[$kind] = strtok(current(Find::kind($kind, [], olivia())->ideas(1))->url(), '#'); }
$all = static function (Person $person, array $places): array { Person::current($person); $all = []; foreach ($places as $of) { $menu = Menu::at($of); array_push($all, ...$menu->flat($menu->all())); } return $all; };
$owner = $all(olivia(), $places);
$member = $all(ada(), ['/photos', $places['project'], $places['space']]);
// What stands in a list, on a page or in an album has a local menu of its own
$parts = static function (Person $person): array { Person::current($person); $all = []; foreach (['event', 'step', 'lesson', 'photo', 'comment'] as $kind) { foreach (Find::kind($kind, ['answers' => true], $person)->ideas(3) as $one) { $menu = Menu::at('/photos')->with($one); $menu->in = (int) $one->place; array_push($all, ...$menu->flat(['menu:local'])); } } return $all; };
array_push($owner, ...$parts(olivia())); array_push($member, ...$parts(ada()));
$does = static fn (array $entries) => array_unique(array_filter(array_map(static fn ($one) => preg_match('~^/do/([a-z_]+)~', (string) ($one['address'] ?? ''), $found) ? $found[1] : '', $entries)));

// What is missing here waits for something that is not there at the moment: a draft, a report, something in the bin; or it stands on the page to which the menu leads, such as what is done
// with many things at once
$waits = ['change', 'tag', 'approve', 'settle', 'erase', 'restore', 'readmit', 'release', 'leave', 'split', 'solved', 'fill_in', 'export', 'make_key', 'renew_addresses', 'undo'];
array_values(array_diff(array_keys(array_filter(Actions::all(), static fn ($one) => ! $one->inner && ! str_starts_with($one->name, 'n'))), $does($owner), $does($member), $waits))  →  []
$leads = static fn (array $entries) => array_values(array_unique(array_filter(array_map(static fn ($one) => empty($one['sends']) || ! empty($one['asks']) ? (string) ($one['address'] ?? '') : '', $entries))));
array_values(array_diff(['/', '/search', '/discover', '/people', '/messages', '/notices', '/import', '/export', '/add', '/manage/overview', '/manage/content', '/manage/people', '/manage/kinds', '/manage/roles', '/manage/look', '/manage/history', '/manage/system', '/same'], array_map(static fn ($one) => strtok($one, '?'), $leads($owner))))  →  []

// No entry leads to a page that is closed to whoever has it: members look at each of them, visitors at theirs
$closed = static fn (Person $person, array $addresses): array => array_values(array_filter($addresses, static fn ($one) => str_starts_with($one, '/') && ! str_starts_with($one, '/do/') && visit($one, $person)[0] >= 400));
[count($theirs = $leads($member)) > 40, $closed(ada(), $theirs)]  →  [true, []]
$open = $leads($all(Person::guest(), ['/', '/photos', $places['page'], $places['person']]));
[count($open) > 10, $closed(Person::guest(), $open), array_filter($open, static fn ($one) => str_starts_with($one, '/manage') || str_starts_with($one, '/me'))]  →  [true, [], []]

// Two entries of the same list never have the same title: nobody could tell them apart by ear
$twice = [];
foreach ([[olivia(), $places], [ada(), ['/photos', $places['space'], $places['person']]]] as [$person, $where]) {
    Person::current($person);
    foreach ($where as $of) {
        $menu = Menu::at($of);
        $look = static function (array $entries, string $way, int $deep = 0) use (&$look, &$twice, $menu): void {
            $list = array_merge(...array_map(static fn ($one) => ! is_array($one) ? [] : (isset($one['group']) ? array_filter($one['holds'], 'is_array') : [$one]), $entries));
            foreach (array_count_values(array_map(Menu::says(...), $list)) as $title => $count) { if ($count > 1) { $twice["$way › $title"] = $count; } }
            foreach ($list as $one) { if (isset($one['holds']) || isset($one['branch']) && $deep < 1) { $look($one['holds'] ?? $menu->holds($one['branch']), "$way › $one[title]", $deep + 1); } }
        };
        foreach ($menu->titles(true) as $name => $title) { $look($menu->holds($name), $title); }
    }
}
$twice  →  []
