<?php
/**
 * Checks who sees what, with a network put together by chance: spaces in spaces, albums on comments, folders in folders,
 * drafts, secrets, friends, people who block each other. Then hundreds of changes are made, and after them
 *
 *   - everything has taken over what it should from what it is in, however deep (see collective/Idea/inherit.php),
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

$options = getopt('', ['seed:', 'ideas:', 'rounds:']);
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

/** Says what an idea is, for a message. */
function told(Idea $idea): string {
    $in = implode(' < ', array_map(static fn ($one) => "$one->kind#$one->id($one->audience,$one->state,by $one->person)", $idea->above()));
    return "$idea->kind#$idea->id($idea->audience,$idea->state,gate $idea->gate,around $idea->around,by $idea->person)" . ($in ? " < $in" : '');
}

\fresh_network();
clear();
$people = [ada(), ben(), cora(), olivia(), person_called('dina'), person_called('emil'), person_called('fumi'), person_called('gina', 'moderator')];
$far = Idea::make('person', ['title' => 'Far', 'name' => 'far@other.example', 'origin' => 'https://other.example/far'])->save();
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
    $space = Idea::make('space', ['title' => "Space $n", 'audience' => any_of(['everyone', 'everyone', 'members', 'place']), 'contents' => any_of(['everyone', 'members', 'insiders']), 'place' => $spaces && chance(30) ? any_of($spaces)->id : 0], any_of($people))->save();
    foreach ($ids as $id) { if (chance(40)) { Link::add($id, 'member', $space->id, any_of(['', '', '', 'guide', 'host'])); } }
    $spaces[] = $space;
}

// Anything in anything, and answers to it
$ideas = [];
$kinds = ['post', 'article', 'photo', 'album', 'folder', 'project', 'event', 'collection'];
$values = static function () use ($audiences, $states): array {
    $state = any_of($states);
    return ['audience' => any_of($audiences), 'state' => $state, 'published' => $state === 'scheduled' ? time() + 9999 : time() - mt_rand(1, 9999)];
};
for ($n = 0; $n < (int) ($options['ideas'] ?? 260); $n++) {
    if ($ideas && chance(25)) { $made = Idea::make('comment', ['parent' => any_of($ideas)->id, 'state' => any_of(['public', 'public', 'public', 'hidden', 'deleted'])], any_of($people)); }
    else {
        $place = chance(30) ? 0 : ($ideas && chance(65) ? any_of($ideas)->id : (chance(80) ? any_of($spaces)->id : any_of($people)->id));
        $made = Idea::make(any_of($kinds), ['title' => "Idea $n", 'place' => $place] + $values(), any_of($people));
    }
    $ideas[] = $made->save();
    if (chance(8)) { Link::add(any_of($ids), 'writes', $made->id); }
    if (chance(12)) { Link::add($made->id, 'invites', any_of($ids)); }
    if (chance(8)) { Link::add(any_of($ids), 'bought', $made->id); }
}

/** Compares what the database finds with what is allowed, for everybody and everything. */
function compare(string $when): void {
    global $people, $far;
    Idea::forget(); Person::forgetRoles();
    $all = [];
    foreach (Db::all('SELECT * FROM {idea} ORDER BY id') as $row) { $all[(int) $row['id']] = Idea::from($row); }
    foreach ($all as $id => $idea) {
        $above = $idea->parent ? $all[$idea->root] ?? null : ($all[$idea->place] ?? null);
        $should = Idea::inherit($idea->row(), $above?->row());
        right(array_intersect_key($idea->row(), $should) == $should, "$when: has not followed: " . told($idea) . ' should be ' . json_encode($should));
        if ($idea->parent && $above) { right($idea->place === $above->place, "$when: is somewhere else than what it answers: " . told($idea)); }
    }
    $isInside = static fn (Idea $idea): bool => ($space = $all[$idea->around] ?? null) instanceof Space && $space->id !== $idea->id && $space->limit() === 'place';
    foreach ([null, ...$people, $far] as $one) {
        $person = $one ? Idea::get($one->id) : Person::guest();
        Person::current($person);
        $found = array_flip((new Find(['kinds' => array_keys(Kinds::all()), 'states' => Idea::STATES, 'answers' => true, 'muted' => true, 'sort' => 'newest'], $person))->ids(100000));
        foreach ($all as $id => $idea) {
            // Guests are shown nothing but what is public
            $sees = $person->sees($idea) && ($person->id || $idea->state === 'public');
            right($sees === isset($found[$id]), "$when: " . ($person->name ?: 'a guest') . ($sees ? ' sees ' : ' does not see ') . told($idea) . ', but the list says otherwise');
            if (! $sees || $idea->person === $person->id) { continue; }
            // Whoever has bought an album sees what is in it
            if ($idea->state === 'public' && $idea->gate && ! Link::exists($person->id, 'writes', $id) && ! Link::exists($id, 'invites', $person->id) && ! array_filter([$id, ...array_keys($idea->above())], static fn ($one) => Link::exists($person->id, 'bought', $one))) { right($person->sees($all[$idea->gate]), "$when: $person->name sees a part without the whole: " . told($idea)); }
            if ($isInside($idea) && ! array_intersect(['insider', 'moderator', 'coauthor', 'invited', 'buyer', 'guide', 'host'], $person->roles($idea))) { right(false, "$when: $person->name sees into a closed space: " . told($idea)); }
        }
    }
    Person::current(null);
}

compare('At first');
for ($round = 1; $round <= (int) ($options['rounds'] ?? 6); $round++) {
    for ($n = 0; $n < 60; $n++) {
        Idea::forget();
        $idea = Idea::get(any_of($ideas)->id);
        try {
            match (mt_rand(1, 9)) {
                1, 2 => (static function () use ($idea, $audiences) { $idea->audience = any_of($audiences); $idea->save(); })(),
                3, 4 => (static function () use ($idea) { $idea->state = $idea->state === 'public' || $idea->state === 'away' ? any_of(['deleted', 'hidden', 'draft']) : 'public'; $idea->save(); })(),
                5, 6 => (static function () use ($idea, $ideas, $spaces) { if (! $idea->parent) { $idea->place = chance(20) ? 0 : (chance(50) ? any_of($ideas)->id : any_of($spaces)->id); $idea->save(); } })(),
                7 => (static function () use ($spaces) { $space = Idea::get(any_of($spaces)->id); $space->contents = any_of(['everyone', 'members', 'insiders']); $space->audience = any_of(['everyone', 'members', 'place']); $space->save(); })(),
                8 => (static function () use ($idea) { if ($idea->parent) { $idea->detach(); } })(),
                9 => (static function () use ($ideas, $idea) { $other = Idea::get(any_of($ideas)->id); if ($other->id !== $idea->id && ! $other->parent && ! $idea->parent && ! isset($idea->above()[$other->id]) && ! isset($other->above()[$idea->id])) { Idea::absorb($idea, $other); } })(),
            };
        } catch (Problem $problem) { /* something cannot be in itself */ }
    }
    if ($round === 4) { Rule::set('member', 'see', 'article', 'never'); }
    compare("After round $round");
}

printf("%d checks, %d failures in %.1f s (seed %d)\n", $checks, $failures, microtime(true) - $begun, $seed);
exit($failures ? 1 : 0);
