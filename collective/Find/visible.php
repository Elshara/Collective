<?php
namespace Collective;

/**
 * Returns the condition for what a person may see. It gives the same answer as $person->sees($idea), which decides for a
 * single idea.
 *
 *     $mine = make('quote', ['text' => 'A', 'audience' => 'me'], ada()); $all = make('quote', ['text' => 'B'], ada()); $draft = make('quote', ['text' => 'C', 'state' => 'draft'], ada());
 *     $seen = fn ($person, $view = []) => Find::kind('quote', $view, $person)->ids();
 *     $seen(ben())  →  [$all->id]
 *     $seen(ada())  →  [$all->id, $mine->id]
 *     $seen(ada(), ['states' => ['draft']])  →  [$draft->id]
 *     $seen(cora(), ['states' => ['draft', 'public']])  →  [$all->id]
 */
return function (Find $find): array {
    $person = $find->person;
    $me = $person->id;
    $rank = $person->rank();
    $isModerator = in_array('moderator', $rank, true);
    $states = array_values(array_intersect((array) ($find->view['states'] ?? ['public']), Idea::STATES));
    if (! $states) { $states = ['public']; }
    if ($states !== ['public'] && ! $me) { $states = ['public']; }
    $now = time();
    $where = [count($states) === 1 ? 't.state = ?' : 't.state IN (' . Db::marks($states) . ')'];
    $values = $states;
    $guided = static fn () => array_map('intval', array_merge(Db::column('SELECT target FROM {link} WHERE source = ? AND relation = \'member\' AND value IN (\'guide\', \'host\')', [$me]), Db::column('SELECT id FROM {idea} WHERE person = ? AND kind = \'space\'', [$me])));
    // What is not public is seen by its author, and by those who look after the network or the space
    $guide = $me && ! $isModerator ? $guided() : [];
    // Spaces that the person looks after, with everything that is in them, however deep
    $within = $guide ? 't.around IN (' . Db::marks($guide) . ')' : '';
    if ($states !== ['public']) {
        $written = '(SELECT target FROM {link} WHERE source = ? AND relation = \'writes\')';
        $keepers = ['t.person = ?', '(t.state = \'public\' AND t.published <= ?)', "(t.state IN ('draft', 'waiting', 'scheduled', 'away') AND t.id IN $written)"];
        array_push($values, $me, $now, $me);
        if (in_array('away', $states, true)) { $keepers[] = "(t.state = 'away' AND (t.gate IN (SELECT id FROM {idea} WHERE person = ?) OR t.gate IN $written))"; array_push($values, $me, $me); }
        if ($isModerator) { $keepers[] = 't.state IN (\'waiting\', \'hidden\', \'scheduled\', \'deleted\', \'away\')'; }
        elseif ($guide) { $keepers[] = "(t.state IN ('waiting', 'hidden', 'scheduled', 'deleted', 'away') AND $within)"; array_push($values, ...$guide); }
        $where[] = '(' . implode(' OR ', $keepers) . ')';
    } else { $where[] = $me ? '(t.published <= ? OR t.person = ?)' : 't.published <= ?'; $values[] = $now; if ($me) { $values[] = $me; } }
    // Nobody has chosen yet who can see a draft: then it is for those who write it, and in a closed space only for its members
    $drafts = $me && ! $isModerator && in_array('away', $states, true) ? Db::column("SELECT DISTINCT around FROM {idea} WHERE audience = '' AND state <> 'public' AND around > 0 AND (person = ? OR id IN $written)", [$me, $me]) : [];
    $closed = array_values(array_map(static fn ($space) => $space->id, array_filter(Idea::many($drafts), static fn ($space) => $space instanceof Space && $space->limit() === 'place' && $space->roleOf($person) === null)));
    $audience = ['t.audience = \'everyone\'', ...($states === ['public'] ? [] : ["t.audience = '' AND t.state <> 'public'" . ($closed ? ' AND t.around NOT IN (' . Db::marks($closed) . ')' : '')])];
    array_push($values, ...$closed);
    if ($me) {
        $add = static function (string $sql, array $more) use (&$audience, &$values): void { $audience[] = $sql; array_push($values, ...$more); };
        $linked = static fn (string $relation) => "(SELECT target FROM {link} WHERE source = ? AND relation = '$relation')";
        $add('t.person = ?', [$me]);
        if ($person->origin === '') { $add('t.audience = \'members\'', []); }
        if ($isModerator) { $add('t.audience IN (\'followers\', \'friends\', \'place\', \'buyers\')', []); }
        else {
            if ($guide) { $add("(t.audience IN ('followers', 'friends', 'place', 'buyers') AND $within)", $guide); }
            $add('(t.audience IN (\'followers\', \'friends\') AND t.circle = ?)', [$me]);
            $add('(t.audience IN (\'followers\', \'friends\') AND t.circle IN (SELECT a.target FROM {link} a JOIN {link} b ON b.source = a.target AND b.target = a.source AND b.relation = \'follows\' WHERE a.source = ? AND a.relation = \'follows\'))', [$me]);
            $add('(t.audience = \'followers\' AND t.circle IN ' . $linked('follows') . ')', [$me]);
            // A space in a space can be found by the members of both
            $add('(t.audience = \'place\' AND (t.around IN ' . $linked('member') . ' OR t.around = t.id AND t.place IN ' . $linked('member') . '))', [$me, $me]);
            // Bought is the idea itself, what decides about it, or what one of these is in: a course, for the files of a lesson
            $bought = $linked('bought');
            $add("(t.audience = 'buyers' AND (t.id IN $bought OR t.place IN $bought OR t.gate IN $bought OR t.gate IN (SELECT id FROM {idea} WHERE place IN $bought) OR t.circle IN " . $linked('supports') . '))', [$me, $me, $me, $me, $me]);
        }
        $invited = '(SELECT source FROM {link} WHERE target = ? AND relation = \'invites\')';
        $add("(t.audience IN ('people', 'me') AND (t.id IN $invited OR t.gate IN $invited))", [$me, $me]);
        $add('t.id IN ' . $linked('writes'), [$me]);
    }
    $where[] = '(' . implode(' OR ', $audience) . ')';
    if ($me && ! $isModerator) {
        // Neither what they have made, nor what others have said about it or put into it. Guides see everything in their spaces
        $enemies = array_values(array_unique(array_map('intval', array_merge(Db::column('SELECT source FROM {link} WHERE target = ? AND relation = \'blocks\'', [$me]), Db::column('SELECT target FROM {link} WHERE source = ? AND relation = \'blocks\'', [$me])))));
        if ($enemies) {
            $marks = Db::marks($enemies);
            $where[] = "(t.person = ? OR t.person NOT IN ($marks) AND t.circle NOT IN ($marks)" . ($guide ? " OR $within" : '') . ')';
            array_push($values, $me, ...$enemies, ...$enemies, ...$guide);
        }
    }
    if ($me && empty($find->view['muted'])) { $where[] = 't.person NOT IN (SELECT target FROM {link} WHERE source = ? AND relation = \'mutes\')'; $values[] = $me; }
    if (! $isModerator) {
        $role = end($rank);
        foreach (Rule::all()[$role]['see'] ?? [] as $kind => $verdict) {
            if ($verdict !== 'never') { continue; }
            // Whoever may not see articles does not see what others say about one, or what is in it
            $where[] = '(' . ($kind === '*' ? '' : 't.kind <> ? AND NOT EXISTS (SELECT 1 FROM {idea} h WHERE h.id IN (t.gate, t.root, t.place) AND h.kind = ?) OR ') . 't.person = ?' . ($guide ? " OR $within" : '') . ')';
            if ($kind !== '*') { array_push($values, $kind, $kind); }
            array_push($values, $me ?: -1, ...$guide);
        }
    }
    // A program sees only that for which its key was made, see Pass/covers.php
    $pass = Pass::current();
    if ($pass && $pass->person === $me) {
        if ($pass->kinds) {
            $marks = Db::marks($pass->kinds);
            $where[] = "(t.kind IN ($marks) OR t.parent > 0 AND t.root IN (SELECT id FROM {idea} WHERE kind IN ($marks)) OR t.id = ?" . ($pass->places ? ' OR t.id IN (' . Db::marks($pass->places) . ')' : '') . ')';
            array_push($values, ...$pass->kinds, ...$pass->kinds, ...[$me], ...$pass->places);
        }
        if ($pass->places) { $where[] = '(t.around IN (' . Db::marks($pass->places) . ') OR t.id = ?)'; array_push($values, ...$pass->places, ...[$me]); }
    }
    return [implode(' AND ', $where), $values];
};
