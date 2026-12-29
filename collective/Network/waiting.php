<?php
namespace Collective;

/**
 * Counts what waits for a decision: ideas that have been reported, ideas that somebody has to approve, and people who would like to join.
 *
 *     Network::waiting()  →  ['reports' => 0, 'ideas' => 0, 'people' => 0]
 *     make('post', ['state' => 'waiting'], ada()); make('person', ['state' => 'waiting', 'name' => 'dora']);
 *     $post = make('post', [], ben()); Action::run('report', $post, ['why' => 'spam'], ada()); Action::run('report', $post, ['why' => 'spam'], cora());
 *     Network::waiting()  →  ['reports' => 1, 'ideas' => 1, 'people' => 1]
 */
return function (): array {
    $waits = Db::pairs('SELECT CASE WHEN kind = \'person\' THEN \'people\' ELSE \'ideas\' END AS what, COUNT(*) FROM {idea} WHERE state = \'waiting\' GROUP BY what');
    $reports = Db::value('SELECT COUNT(DISTINCT l.target) FROM {link} l JOIN {idea} t ON t.id = l.target WHERE l.relation = \'reports\' AND l.value <> \'settled\' AND t.state <> \'deleted\'');
    return ['reports' => (int) $reports, 'ideas' => (int) ($waits['ideas'] ?? 0), 'people' => (int) ($waits['people'] ?? 0)];
};
