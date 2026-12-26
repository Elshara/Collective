<?php
namespace Collective;

/**
 * Tells all people who should know about something that has happened, and returns their numbers. Nobody is told about their
 * own actions, about what they may not see, or by people whom they have muted or blocked. Those who have heard of the same
 * happening already ($told) are left out, unless it is something that everybody has to know.
 *
 *     $post = make('post', [], ada()); Link::add(ben()->id, 'likes', $post->id);
 *     Notice::spread(Notices::get('like'), $post, ben())  →  [ada()->id]
 *     Notice::spread(Notices::get('like'), $post, ben(), [], [ada()->id])  →  []
 *     Link::add(ada()->id, 'mutes', cora()->id); Link::add(cora()->id, 'likes', $post->id);
 *     Notice::spread(Notices::get('like'), $post, cora())  →  []
 */
return function (Word $notice, ?Idea $idea, Person $person, array $values = [], array $told = []): array {
    $now = [];
    $about = $notice->about;
    $subject = $about instanceof \Closure ? $about($idea, $values) : match ($about) { 'root' => Idea::get((int) $idea?->root) ?? $idea, 'shared' => Idea::get((int) $idea?->shared) ?? $idea, default => $idea };
    $why = $notice->why && ($values['why'] ?? '') !== '' ? ['why' => (string) $values['why']] : [];
    if ($idea && $subject && $subject->id !== $idea->id && $about && $about !== 'self' && ! $about instanceof \Closure) { $why['at'] = $idea->id; }
    foreach (array_unique(array_filter(array_map('intval', $notice->to($idea, $person, $values)))) as $id) {
        if ($id === $person->id || in_array($id, $told, true) && ! $notice->required) { continue; }
        $to = Idea::get($id);
        if (! $to instanceof Person || $to->origin !== '' || $to->state !== 'public') { continue; }
        if (! $notice->required && (Link::exists($id, 'mutes', $person->id) || Link::exists($id, 'blocks', $person->id) || Link::exists($id, 'silences', (int) $subject?->id))) { continue; }
        if ($subject && ! $notice->required && ! $to->sees($idea ?? $subject)) { continue; }
        if ($notice->can('fits') && ! $notice->fits($to, $idea, $person)) { continue; }
        if (Notice::send($to, $notice->name, $subject, $person, $why)) { $now[] = $id; }
    }
    return $now;
};
