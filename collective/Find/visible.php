<?php
namespace Collective;

/**
 * Returns the condition for what a person may see. It gives the same answer as $person->sees($thing), which decides for a
 * single thing.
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
    $states = array_values(array_intersect((array) ($find->view['states'] ?? ['public']), ['public', 'draft', 'waiting', 'scheduled', 'hidden', 'deleted']));
    if (! $states) { $states = ['public']; }
    if ($states !== ['public'] && ! $me) { $states = ['public']; }
    $now = time();
    $where = [count($states) === 1 ? 't.state = ?' : 't.state IN (' . Db::marks($states) . ')'];
    $values = $states;
    $guided = static fn () => array_map('intval', array_merge(Db::column('SELECT target FROM {link} WHERE source = ? AND relation = \'member\' AND value IN (\'guide\', \'host\')', [$me]), Db::column('SELECT id FROM {thing} WHERE person = ? AND kind = \'space\'', [$me])));
    // What is not public is seen by its author, and by those who look after the network or the space
    $guide = $me && ! $isModerator ? $guided() : [];
    // Spaces that the person looks after, with everything that is in them or in their albums
    $within = $guide ? '(t.place IN (' . Db::marks($guide) . ') OR t.id IN (' . Db::marks($guide) . ') OR t.place IN (SELECT id FROM {thing} WHERE place IN (' . Db::marks($guide) . ')))' : '';
    $withinValues = array_merge($guide, $guide, $guide);
    if ($states !== ['public']) {
        $keepers = ['t.person = ?', '(t.state = \'public\' AND t.published <= ?)'];
        array_push($values, $me, $now);
        if ($isModerator) { $keepers[] = 't.state IN (\'waiting\', \'hidden\', \'scheduled\', \'deleted\')'; }
        elseif ($guide) { $keepers[] = "(t.state IN ('waiting', 'hidden', 'scheduled', 'deleted') AND $within)"; array_push($values, ...$withinValues); }
        $where[] = '(' . implode(' OR ', $keepers) . ')';
    } else { $where[] = $me ? '(t.published <= ? OR t.person = ?)' : 't.published <= ?'; $values[] = $now; if ($me) { $values[] = $me; } }
    $audience = ['t.audience = \'everyone\''];
    if ($me) {
        $audience[] = 't.person = ?'; $values[] = $me;
        if ($person->origin === '') { $audience[] = 't.audience = \'members\''; }
        if ($isModerator) { $audience[] = 't.audience IN (\'followers\', \'friends\', \'place\', \'buyers\')'; }
        else {
            if ($guide) { $audience[] = "(t.audience IN ('followers', 'friends', 'place', 'buyers') AND $within)"; array_push($values, ...$withinValues); }
            $audience[] = '(t.audience IN (\'followers\', \'friends\') AND t.circle = ?)'; $values[] = $me;
            $audience[] = '(t.audience IN (\'followers\', \'friends\') AND t.circle IN (SELECT a.target FROM {link} a JOIN {link} b ON b.source = a.target AND b.target = a.source AND b.relation = \'follows\' WHERE a.source = ? AND a.relation = \'follows\'))'; $values[] = $me;
            $audience[] = '(t.audience = \'followers\' AND t.circle IN (SELECT target FROM {link} WHERE source = ? AND relation = \'follows\'))'; $values[] = $me;
            $inside = '(SELECT target FROM {link} WHERE source = ? AND relation = \'member\')';
            $audience[] = "(t.audience = 'place' AND (t.place IN $inside OR t.id IN $inside OR t.place IN (SELECT id FROM {thing} WHERE place IN $inside OR person = ?)))"; array_push($values, $me, $me, $me, $me);
            $audience[] = '(t.audience = \'buyers\' AND (CASE WHEN t.root = 0 THEN t.id ELSE t.root END IN (SELECT target FROM {link} WHERE source = ? AND relation = \'bought\') OR t.place IN (SELECT target FROM {link} WHERE source = ? AND relation = \'bought\') OR t.circle IN (SELECT target FROM {link} WHERE source = ? AND relation = \'supports\')))'; array_push($values, $me, $me, $me);
        }
        $audience[] = '(t.audience IN (\'people\', \'me\') AND CASE WHEN t.root = 0 THEN t.id ELSE t.root END IN (SELECT source FROM {link} WHERE target = ? AND relation = \'invites\'))'; $values[] = $me;
    }
    $where[] = '(' . implode(' OR ', $audience) . ')';
    if ($me && ! $isModerator) {
        $where[] = 't.person NOT IN (SELECT source FROM {link} WHERE target = ? AND relation = \'blocks\')'; $values[] = $me;
        $where[] = 't.person NOT IN (SELECT target FROM {link} WHERE source = ? AND relation = \'blocks\')'; $values[] = $me;
    }
    if ($me && empty($find->view['muted'])) { $where[] = 't.person NOT IN (SELECT target FROM {link} WHERE source = ? AND relation = \'mutes\')'; $values[] = $me; }
    if (! $isModerator) {
        $role = end($rank);
        foreach (Rule::all()[$role]['see'] ?? [] as $kind => $verdict) {
            if ($verdict !== 'never') { continue; }
            $where[] = '(' . ($kind === '*' ? '' : 't.kind <> ? OR ') . 't.person = ?' . ($guide ? " OR $within" : '') . ')';
            if ($kind !== '*') { $values[] = $kind; }
            array_push($values, $me ?: -1, ...$withinValues);
        }
    }
    return [implode(' AND ', $where), $values];
};
