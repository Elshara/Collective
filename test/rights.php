<?php
/**
 * Checks who sees what, with a network put together by chance: spaces in spaces, albums on comments, folders in folders,
 * drafts, secrets, friends, people who block each other. Then hundreds of changes are made, and after them
 *
 *   - everything has taken over what it should from what it is in, however deep (see collective/Thing/inherit.php),
 *   - lists show exactly what single pages allow, for everybody and everything,
 *   - nobody sees a part of something without being allowed to see the whole.
 *
 *     php test/rights.php            the same network every time
 *     php test/rights.php --seed=7   another one
 */
namespace Collective;

require __DIR__ . '/network.php';
require dirname(__DIR__) . '/collective/start.php';
require __DIR__ . '/makers.php';

$options = getopt('', ['seed:', 'things:', 'rounds:']);
mt_srand($seed = (int) ($options['seed'] ?? 2026));
$checks = $failures = 0;
$begun = microtime(true);

function any_of(array $values): mixed { return $values[array_rand_of($values)]; }
function array_rand_of(array $values): int|string { return array_keys($values)[mt_rand(0, count($values) - 1)]; }
function chance(int $percent): bool { return mt_rand(1, 100) <= $percent; }

/** Counts a check, and shows what is wrong. Only the first problems are shown. */
function right(bool $isRight, string $what): void {
    global $checks, $failures;
    $checks++;
    if ($isRight) { return; }
    if (++$failures <= 12) { echo "FAILED $what\n"; }
}

/** Says what a thing is, for a message. */
function told(Thing $thing): string {
    $in = implode(' < ', array_map(static fn ($one) => "$one->kind#$one->id($one->audience,$one->state,by $one->person)", $thing->above()));
    return "$thing->kind#$thing->id($thing->audience,$thing->state,gate $thing->gate,around $thing->around,by $thing->person)" . ($in ? " < $in" : '');
}

\fresh_network();
clear();
$people = [ada(), ben(), cora(), olivia(), person_called('dina'), person_called('emil'), person_called('fumi'), person_called('gina', 'moderator')];
$far = Thing::make('person', ['title' => 'Far', 'name' => 'far@other.example', 'origin' => 'https://other.example/far'])->save();
$ids = array_map(static fn ($one) => $one->id, $people);
$audiences = ['', '', 'everyone', 'members', 'followers', 'friends', 'place', 'people', 'buyers', 'me'];
$states = ['public', 'public', 'public', 'public', 'draft', 'waiting', 'scheduled', 'hidden', 'deleted'];

foreach ($ids as $a) {
    foreach ($ids as $b) {
        if ($a === $b) { continue; }
        if (chance(35)) { Link::add($a, 'follows', $b); }
        if (chance(4)) { Link::add($a, 'blocks', $b); }
        if (chance(4)) { Link::add($a, 'supports', $b); }
    }
}
Link::add($far->id, 'follows', $ids[0]);

// Spaces, some of them in others
$spaces = [];
for ($n = 0; $n < 7; $n++) {
    $space = Thing::make('space', ['title' => "Space $n", 'audience' => any_of(['everyone', 'everyone', 'members', 'place']), 'contents' => any_of(['everyone', 'members', 'insiders']), 'place' => $spaces && chance(30) ? any_of($spaces)->id : 0], any_of($people))->save();
    foreach ($ids as $id) { if (chance(40)) { Link::add($id, 'member', $space->id, any_of(['', '', '', 'guide', 'host'])); } }
    $spaces[] = $space;
}

// Anything in anything, and answers to it
$things = [];
$kinds = ['post', 'article', 'photo', 'album', 'folder', 'project', 'event', 'collection'];
$values = static function () use ($audiences, $states): array {
    $state = any_of($states);
    return ['audience' => any_of($audiences), 'state' => $state, 'published' => $state === 'scheduled' ? time() + 9999 : time() - mt_rand(1, 9999)];
};
for ($n = 0; $n < (int) ($options['things'] ?? 260); $n++) {
    if ($things && chance(25)) { $made = Thing::make('comment', ['parent' => any_of($things)->id, 'state' => any_of(['public', 'public', 'public', 'hidden', 'deleted'])], any_of($people)); }
    else {
        $place = chance(30) ? 0 : ($things && chance(65) ? any_of($things)->id : (chance(80) ? any_of($spaces)->id : any_of($people)->id));
        $made = Thing::make(any_of($kinds), ['title' => "Thing $n", 'place' => $place] + $values(), any_of($people));
    }
    $things[] = $made->save();
    if (chance(8)) { Link::add(any_of($ids), 'writes', $made->id); }
    if (chance(12)) { Link::add($made->id, 'invites', any_of($ids)); }
    if (chance(8)) { Link::add(any_of($ids), 'bought', $made->id); }
}

/** Compares what the database finds with what is allowed, for everybody and everything. */
function compare(string $when): void {
    global $people, $far;
    Thing::forget(); Person::forgetRoles();
    $all = [];
    foreach (Db::all('SELECT * FROM {thing} ORDER BY id') as $row) { $all[(int) $row['id']] = Thing::from($row); }
    foreach ($all as $id => $thing) {
        $above = $thing->parent ? $all[$thing->root] ?? null : ($all[$thing->place] ?? null);
        $should = Thing::inherit($thing->row(), $above?->row());
        right(array_intersect_key($thing->row(), $should) == $should, "$when: has not followed: " . told($thing) . ' should be ' . json_encode($should));
        if ($thing->parent && $above) { right($thing->place === $above->place, "$when: is somewhere else than what it answers: " . told($thing)); }
    }
    $isInside = static fn (Thing $thing): bool => ($space = $all[$thing->around] ?? null) instanceof Space && $space->id !== $thing->id && $space->limit() === 'place';
    foreach ([null, ...$people, $far] as $one) {
        $person = $one ? Thing::get($one->id) : Person::guest();
        Person::current($person);
        $found = array_flip((new Find(['kinds' => array_keys(Kinds::all()), 'states' => Thing::STATES, 'answers' => true, 'muted' => true, 'sort' => 'newest'], $person))->ids(100000));
        foreach ($all as $id => $thing) {
            // Guests are shown nothing but what is public
            $sees = $person->sees($thing) && ($person->id || $thing->state === 'public');
            right($sees === isset($found[$id]), "$when: " . ($person->name ?: 'a guest') . ($sees ? ' sees ' : ' does not see ') . told($thing) . ', but the list says otherwise');
            if (! $sees || $thing->person === $person->id) { continue; }
            if ($thing->state === 'public' && $thing->gate && ! Link::exists($person->id, 'writes', $id) && ! Link::exists($id, 'invites', $person->id) && ! Link::exists($person->id, 'bought', $id)) { right($person->sees($all[$thing->gate]), "$when: $person->name sees a part without the whole: " . told($thing)); }
            if ($isInside($thing) && ! array_intersect(['insider', 'moderator', 'coauthor', 'invited', 'buyer', 'guide', 'host'], $person->roles($thing))) { right(false, "$when: $person->name sees into a closed space: " . told($thing)); }
        }
    }
    Person::current(null);
}

compare('At first');
for ($round = 1; $round <= (int) ($options['rounds'] ?? 6); $round++) {
    for ($n = 0; $n < 60; $n++) {
        Thing::forget();
        $thing = Thing::get(any_of($things)->id);
        try {
            match (mt_rand(1, 9)) {
                1, 2 => (static function () use ($thing, $audiences) { $thing->audience = any_of($audiences); $thing->save(); })(),
                3, 4 => (static function () use ($thing) { $thing->state = $thing->state === 'public' || $thing->state === 'away' ? any_of(['deleted', 'hidden', 'draft']) : 'public'; $thing->save(); })(),
                5, 6 => (static function () use ($thing, $things, $spaces) { if (! $thing->parent) { $thing->place = chance(20) ? 0 : (chance(50) ? any_of($things)->id : any_of($spaces)->id); $thing->save(); } })(),
                7 => (static function () use ($spaces) { $space = Thing::get(any_of($spaces)->id); $space->contents = any_of(['everyone', 'members', 'insiders']); $space->audience = any_of(['everyone', 'members', 'place']); $space->save(); })(),
                8 => (static function () use ($thing) { if ($thing->parent) { $thing->detach(); } })(),
                9 => (static function () use ($things, $thing) { $other = Thing::get(any_of($things)->id); if ($other->id !== $thing->id && ! $other->parent && ! $thing->parent && ! isset($thing->above()[$other->id]) && ! isset($other->above()[$thing->id])) { Thing::absorb($thing, $other); } })(),
            };
        } catch (Problem $problem) { /* something cannot be in itself */ }
    }
    if ($round === 4) { Rule::set('member', 'see', 'article', 'never'); }
    compare("After round $round");
}

printf("%d checks, %d failures in %.1f s (seed %d)\n", $checks, $failures, microtime(true) - $begun, $seed);
exit($failures ? 1 : 0);
