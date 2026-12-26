<?php
namespace Collective;

/**
 * Does what somebody has begun before joining or signing in, and leads to it. If that is not possible any more, it leads to
 * where it was begun and says why.
 *
 *     $post = make('post', [], ada());
 *     $outcome = new Outcome(Actions::get('sign_in'));
 *     Action::resume(['action' => 'reply', 'ideas' => [$post->id], 'values' => ['text' => 'I like roses']], ben(), $outcome)  →  true
 *     [str_starts_with($outcome->go, $post->url()), (int) Db::value("SELECT person FROM {idea} WHERE kind = 'comment' ORDER BY id DESC LIMIT 1") === ben()->id]  →  [true, true]
 *     Action::resume(null, ben(), $outcome)  →  false
 *     $post->locked = true; $post->save();
 *     Action::resume(['action' => 'reply', 'ideas' => [$post->id], 'values' => ['text' => 'More']], ben(), $outcome);
 *     [$outcome->go === $post->url(), $outcome->message]  →  [true, 'You are not allowed to do this.']
 */
return function (?array $begun, Person $person, Outcome $outcome): bool {
    if (! $begun) { return false; }
    $done = Action::run((string) $begun['action'], array_map('intval', (array) ($begun['ideas'] ?? [])), (array) ($begun['values'] ?? []), $person);
    $about = Idea::get((int) ($begun['ideas'][0] ?? 0));
    $made = is_array($done->made) ? ($done->made[0] ?? null) : $done->made;
    $outcome->go = $done->isGood() ? ($done->go ?? ($made ? $made->url() : null) ?? $about?->url() ?? '/') : ($about?->url() ?? '/');
    $outcome->message = $done->message;
    return true;
};
