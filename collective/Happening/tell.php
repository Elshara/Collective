<?php
namespace Collective;

/**
 * Tells everybody who should know that something has been done. People get their notices at once; automations, webhooks
 * and other networks follow in the background, so that nobody has to wait for them.
 *
 *     $post = make('post', ['title' => 'Roses'], ada());
 *     Link::add(ben()->id, 'likes', $post->id, '❤️');
 *     Happening::tell(Actions::get('like'), $post, ben(), ['value' => '❤️'], 'page');
 *     Db::value('SELECT COUNT(*) FROM {notice} WHERE person = ? AND actor = ?', [ada()->id, ben()->id])  →  1
 *     Action::run('reply', $post, ['text' => '<p>@ada, I like them</p>'], cora());
 *     Db::column('SELECT type FROM {notice} WHERE person = ? AND actor = ?', [ada()->id, cora()->id])  →  ['reply']
 */
return function (Word $action, ?Idea $idea, Person $person, array $values = [], string $via = 'page', array $changed = []): void {
    $notices = array_filter(Notices::all(), static fn ($notice) => Happening::heard($action->name, $notice->on ?? []));
    uasort($notices, static fn ($a, $b) => $a->order <=> $b->order);
    // Whoever is answered and mentioned at the same time hears of it once, in the way that comes first
    $told = [];
    foreach ($notices as $notice) { array_push($told, ...Notice::spread($notice, $idea, $person, $values, $told)); }
    if (Happening::matters($action->name)) {
        Job::add('happened', ['action' => $action->name, 'idea' => $idea?->id ?? 0, 'person' => $person->id, 'via' => $via, 'changed' => $changed, 'values' => array_filter($values, static fn ($value) => is_scalar($value) && strlen((string) $value) < 500), 'when' => time()]);
    }
};
