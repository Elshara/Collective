<?php
namespace Collective;

/**
 * Counts that somebody has looked at an idea. Authors and programs do not count.
 *
 *     $post = make('post', [], ada()); $_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 Firefox';
 *     Person::current(ben()); $post->seen(); $post->seen();
 *     (int) Db::value('SELECT views FROM {idea} WHERE id = ?', [$post->id])  →  2
 *     Person::current(ada()); $post->seen();
 *     (int) Db::value('SELECT views FROM {idea} WHERE id = ?', [$post->id])  →  2
 */
return function (Idea $idea): void {
    $browser = $_SERVER['HTTP_USER_AGENT'] ?? '';
    if (! $idea->id || $idea->person === Person::current()->id || $browser === '' || preg_match('/bot|crawl|spider|slurp|preview|fetch|curl|wget|python|monitor|lighthouse/i', $browser)) { return; }
    Db::exec('UPDATE {idea} SET views = views + 1 WHERE id = ?', [$idea->id]);
};
