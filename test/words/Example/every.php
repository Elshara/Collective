<?php /* Every example can be built in a network that has just been set up: all of its steps work, its page can be seen by those who may, and one press takes all of it back. */

require_once NF_APP_BASE . '/test/visit.php';
$off = $built = [];
foreach (array_keys(Examples::all()) as $name) {
    foreach (['everyone', 'members'] as $sees) {
        clear();
        Kind::blank();
        Setting::set('privacy', 'chosen');
        Person::current($owner = olivia());
        $example = Examples::get($name);
        $is = static fn () => [(int) Db::value('SELECT COUNT(*) FROM {idea} WHERE state <> \'deleted\''), Setting::get('start'), Setting::get('kinds', []), Setting::get('look', []), $owner->starts];
        $before = $is();
        // Each step says what it is good for, and gives a reason only for what it asks
        foreach (Example::steps($example) as $step) {
            if ($step['why'] === '') { $off[] = "$step[code] does not say why"; }
            if ($other = array_diff_key($step['because'], $step['with'])) { $off[] = "$step[code] explains what it does not ask: " . implode(', ', array_keys($other)); }
        }
        $outcome = Action::run('build_example', null, ['example' => $name, 'sees' => $sees], $owner);
        if (! $outcome->isGood()) { $off[] = "$name ($sees): $outcome->message"; continue; }
        if ($next = Example::next($example)) { $off[] = "$name ($sees): $next[code] is still open"; }
        [$status, $text] = visit($outcome->go, $owner);
        if ($status !== 200) { $off[] = "$name ($sees): $outcome->go answers with $status"; }
        // Visitors see what is for everyone, and nothing else
        if (str_starts_with($outcome->go, '/pages/')) {
            [$status] = visit($outcome->go, Person::guest());
            if ($status !== ($sees === 'everyone' ? 200 : 401)) { $off[] = "$name ($sees): visitors get $status"; }
        }
        Person::current($owner);
        $built[$name] = count(Example::steps($example));
        if (! Action::run('undo', null, ['step' => $outcome->step], $owner)->isGood()) { $off[] = "$name ($sees) cannot be taken back"; }
        Words::forget();
        $owner = Idea::get($owner->id);
        if ($is() != $before) { $off[] = "$name ($sees) leaves something behind: " . json_encode([$before, $is()]); }
        if (array_filter(Example::steps($example), static fn ($step) => is_int($step['made']))) { $off[] = "$name ($sees) is still ticked off"; }
    }
}
$off  →  []
count($built) === count(Examples::all())  →  true
