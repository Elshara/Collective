<?php
namespace Collective;

/**
 * What was made only for this, and is empty again, goes as well.
 *
 *     $post = make('post', [], ben()); $list = make('collection', ['title' => 'Mine'], ada());
 *     Action::run('collect', $post, ['into' => [$list->id], 'new' => 'Best roses', 'as' => 'collection'], ada());
 *     $new = Idea::written('Best roses');
 *     History::undo(History::of(['idea' => $post->id])[0]['id'], ada());
 *     [$list->held(), $list->refresh()->state, $new->refresh()->state]  →  [[], 'public', 'deleted']
 */
return function (Idea $idea, array $row, Person $person): void {
    foreach ((array) (json_decode((string) $row['was'], true)['_links'] ?? []) as [$source, , , $old]) {
        $holder = $old ? null : Idea::get($source);
        if ($holder && $holder->person === (int) $row['person'] && ! $holder->text && ! $holder->held() && Db::value('SELECT 1 FROM {history} WHERE idea = ? AND action = \'publish\' AND person = ? AND id < ? AND id > ? LIMIT 1', [$holder->id, $holder->person, $row['id'], $row['id'] - 20])) { Action::run('delete', $holder, [], $person); }
    }
};
