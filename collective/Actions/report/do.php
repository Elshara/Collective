<?php
namespace Collective;

/**
 * Reports a thing. When enough people have done so, it is hidden until a moderator has looked at it.
 *
 *     $post = make('post', [], ada()); Setting::set('reports_hide', 2);
 *     Action::run('report', $post, ['why' => 'spam'], ben());
 *     [$post->state, Link::value(ben()->id, 'reports', $post->id)]  →  ['public', 'spam']
 *     Action::run('report', $post, ['why' => 'insult', 'text' => 'Look at line 2'], cora());
 *     $post->state  →  'waiting'
 */
return function (Thing $thing, array $values, Person $person): void {
    Link::add($person->id, 'reports', $thing->id, (string) $values['why'], null, array_filter(['text' => $values['text'] ?? null]));
    $most = (int) Setting::get('reports_hide');
    if ($most > 0 && $thing->state === 'public' && $thing->kind !== 'person' && (int) Db::value('SELECT COUNT(*) FROM {link} WHERE target = ? AND relation = \'reports\' AND value <> \'settled\'', [$thing->id]) >= $most) { $thing->state = 'waiting'; }
};
