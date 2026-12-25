<?php
namespace Collective;

/**
 * Tells somebody something. If the person has not yet read a message of the same sort about the same thing, it is brought
 * up to date instead of adding another one.
 *
 *     $post = make('post', ['title' => 'Roses'], ada());
 *     Notice::send(ada(), 'like', $post, ben()) > 0  →  true
 *     Notice::send(ada(), 'like', $post, cora()); Notice::send(ada(), 'like', $post, cora());
 *     Db::all('SELECT actor, others FROM {notice} WHERE person = ?', [ada()->id]) == [['actor' => cora()->id, 'others' => 1]]  →  true
 *     Notice::send(Person::guest(), 'like', $post, ben())  →  0
 */
return function (Person $to, string $type, ?Thing $thing = null, ?Person $actor = null, array $data = []): int {
    $notice = Notices::find($type);
    if (! $notice || ! $to->id || $to->origin !== '') { return 0; }
    $wants = Notice::wants($to, $type);
    if (! $wants['site'] && ! $wants['push'] && $wants['mail'] === 'never') { return 0; }
    $now = time();
    $old = $notice->joins ? Db::row('SELECT * FROM {notice} WHERE person = ? AND type = ? AND thing = ? AND seen = 0 AND created > ? ORDER BY id DESC LIMIT 1', [$to->id, $type, $thing?->id ?? 0, $now - 7 * 86400]) : null;
    if ($old) {
        $had = (array) json_decode((string) $old['data'], true);
        $people = (array) ($had['people'] ?? [(int) $old['actor']]);
        $isNew = $actor && ! in_array($actor->id, $people, true);
        if ($isNew) { array_unshift($people, $actor->id); }
        Db::update('notice', ['actor' => $actor?->id ?? (int) $old['actor'], 'others' => (int) $old['others'] + ($isNew ? 1 : 0), 'data' => json_encode($data + ['people' => array_slice($people, 0, 50)] + $had), 'created' => $now], ['id' => $old['id']]);
        Pulse::beat($to);
        return (int) $old['id'];
    }
    $id = (int) Db::insert('notice', ['person' => $to->id, 'type' => $type, 'thing' => $thing?->id ?? 0, 'actor' => $actor?->id ?? 0, 'others' => 0, 'data' => $data ? json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null, 'created' => $now, 'seen' => $wants['site'] ? 0 : $now, 'sent' => 0]);
    if ($wants['push'] || $wants['mail'] === 'now') { Job::add('deliver', ['notice' => $id]); }
    Pulse::beat($to);
    return $id;
};
