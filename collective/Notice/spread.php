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
return function (Word $notice, ?Idea $idea, Person $person, array $values = []): int {
    $told = 0;
    $about = $notice->about;
    $subject = $about instanceof \Closure ? $about($idea, $values) : match ($about) { 'root' => Idea::get((int) $idea?->root) ?? $idea, 'shared' => Idea::get((int) $idea?->shared) ?? $idea, default => $idea };
    $why = $notice->why && ($values['why'] ?? '') !== '' ? ['why' => (string) $values['why']] : [];
    if ($idea && $subject && $subject->id !== $idea->id && $about && $about !== 'self' && ! $about instanceof \Closure) { $why['at'] = $idea->id; }
    foreach (array_unique(array_filter(array_map('intval', $notice->to($idea, $person, $values)))) as $id) {
        if ($id === $person->id) { continue; }
        $to = Idea::get($id);
        if (! $to instanceof Person || $to->origin !== '' || $to->state !== 'public') { continue; }
        if (! $notice->required && (Link::exists($id, 'mutes', $person->id) || Link::exists($id, 'blocks', $person->id) || Link::exists($id, 'silences', (int) $subject?->id))) { continue; }
        if ($subject && ! $notice->required && ! $to->sees($idea ?? $subject)) { continue; }
        if ($notice->can('fits') && ! $notice->fits($to, $idea, $person)) { continue; }
        if (Notice::send($to, $notice->name, $subject, $person, $why)) { $told++; }
    }
    return $told;
};
