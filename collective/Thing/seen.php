<?php
namespace Collective;

/**
 * Counts that somebody has looked at a thing. Authors and programs do not count.
 *
 *     $post = make('post', [], ada()); $_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 Firefox';
 *     Person::current(ben()); $post->seen(); $post->seen();
 *     (int) Db::value('SELECT views FROM {thing} WHERE id = ?', [$post->id])  →  2
 *     Person::current(ada()); $post->seen();
 *     (int) Db::value('SELECT views FROM {thing} WHERE id = ?', [$post->id])  →  2
 */
return function (Thing $thing): void {
    $browser = $_SERVER['HTTP_USER_AGENT'] ?? '';
    if (! $thing->id || $thing->person === Person::current()->id || $browser === '' || preg_match('/bot|crawl|spider|slurp|preview|fetch|curl|wget|python|monitor|lighthouse/i', $browser)) { return; }
    Db::exec('UPDATE {thing} SET views = views + 1 WHERE id = ?', [$thing->id]);
};
