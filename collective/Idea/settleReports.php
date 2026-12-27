<?php
namespace Collective;

/**
 * Closes the reports about an idea: somebody has looked at it.
 *
 *     $post = make('post', [], ada()); Link::add(ben()->id, 'reports', $post->id, 'spam', null, ['text' => 'Look']);
 *     $post->settleReports();
 *     Link::row(ben()->id, 'reports', $post->id)  →  ['value' => 'settled', 'number' => null, 'data' => '{"text":"Look"}']
 */
return function (Idea $idea): void {
    foreach (Step::$open ? Db::column('SELECT source FROM {link} WHERE target = ? AND relation = \'reports\' AND value <> \'settled\'', [$idea->id]) : [] as $source) { Step::connects((int) $source, 'reports', $idea->id); }
    Db::update('link', ['value' => 'settled'], ['relation' => 'reports', 'target' => $idea->id]);
};
