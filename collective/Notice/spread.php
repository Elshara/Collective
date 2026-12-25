<?php
namespace Collective;

/**
 * Tells all people who should know about something that has happened. Nobody is told about their own actions, about what
 * they may not see, or by people whom they have muted or blocked.
 *
 *     $post = make('post', [], ada()); Link::add(ben()->id, 'likes', $post->id);
 *     Notice::spread(Notices::get('like'), $post, ben(), [])  →  1
 *     Link::add(ada()->id, 'mutes', cora()->id); Link::add(cora()->id, 'likes', $post->id);
 *     Notice::spread(Notices::get('like'), $post, cora(), [])  →  0
 */
return function (Word $notice, ?Thing $thing, Person $person, array $values = []): int {
    $told = 0;
    $about = $notice->about;
    $subject = $about instanceof \Closure ? $about($thing, $values) : match ($about) { 'root' => Thing::get((int) $thing?->root) ?? $thing, 'shared' => Thing::get((int) $thing?->shared) ?? $thing, default => $thing };
    $why = $notice->why && ($values['why'] ?? '') !== '' ? ['why' => (string) $values['why']] : [];
    if ($thing && $subject && $subject->id !== $thing->id && $about && $about !== 'self' && ! $about instanceof \Closure) { $why['at'] = $thing->id; }
    foreach (array_unique(array_filter(array_map('intval', $notice->to($thing, $person, $values)))) as $id) {
        if ($id === $person->id) { continue; }
        $to = Thing::get($id);
        if (! $to instanceof Person || $to->origin !== '' || $to->state !== 'public') { continue; }
        if (! $notice->required && (Link::exists($id, 'mutes', $person->id) || Link::exists($id, 'blocks', $person->id) || Link::exists($id, 'silences', (int) $subject?->id))) { continue; }
        if ($subject && ! $notice->required && ! $to->sees($thing ?? $subject)) { continue; }
        if ($notice->can('fits') && ! $notice->fits($to, $thing, $person)) { continue; }
        if (Notice::send($to, $notice->name, $subject, $person, $why)) { $told++; }
    }
    return $told;
};
