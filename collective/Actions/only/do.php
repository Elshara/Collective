<?php
namespace Collective;

/**
 * Leads to the list with only those ideas of which something is true, together with what has been chosen before.
 *
 *     Action::run('only', null, ['of' => '/photos', 'by' => 'words', 'value' => 'roses'], ada())->go  →  '/photos?words=roses'
 *     urldecode(Action::run('only', null, ['of' => '/photos', 'by' => 'tags', 'how' => 'is', 'value' => 'red'], ada())->go)  →  '/photos?where[0][0]=tags&where[0][1]=is&where[0][2]=red'
 *     Action::run('only', null, ['of' => '/nowhere', 'by' => 'words', 'value' => 'roses'], ada())->isGood()  →  false
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
    $view = View::at((string) ($values['of'] ?? '')) ?? throw new Problem(t('This page does not exist.'), '', 404);
    $by = (string) ($values['by'] ?? '');
    if ($by === 'words') { $outcome->go = $view->address(['words' => (string) $values['value'], 'page' => null]); return; }
    $value = $values['value'] ?? '';
    if ($value instanceof Idea) { $value = $value->id; }
    $where = array_values(array_filter((array) ($view->chosen['where'] ?? []), static fn ($row) => is_array($row) && ! empty(array_values($row)[0])));
    $where[] = [$by, (string) ($values['how'] ?? 'is'), is_array($value) ? implode(',', array_filter($value, 'is_scalar')) : (string) $value];
    $outcome->go = $view->address(['where' => $where, 'page' => null]);
};
