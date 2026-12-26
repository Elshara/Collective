<?php
namespace Collective;

/**
 * Puts an idea into a collection of the person.
 *
 *     $post = make('post', [], ben());
 *     Action::run('collect', $post, ['new' => 'Best roses'], ada());
 *     $collection = Idea::written('Best roses');
 *     [$collection->kind, Link::targets($collection->id, 'holds')]  →  ['collection', [$post->id]]
 */
return function (Idea $idea, array $values, Person $person, Outcome $outcome): void {
    $collection = ($values['new'] ?? '') !== '' ? ($outcome->result ??= Idea::make('collection', ['title' => $values['new']], $person)->save()) : Idea::get((int) $values['collection']);
    if (! $collection || ! $person->may('fill', $collection)) { throw new Problem(t('This collection was not found.'), 'collection'); }
    Link::add($collection->id, 'holds', $idea->id, '', 1 + (float) Db::value('SELECT MAX(number) FROM {link} WHERE source = ? AND relation = \'holds\'', [$collection->id]));
    $collection->liven();
    $outcome->result = null;
    $outcome->go = $collection->url();
};
