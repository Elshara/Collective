<?php
namespace Collective;

/**
 * Connects two ideas as they were connected before: who has liked what, who is a member where, who follows whom. Only
 * administrators can do that, because it speaks for others.
 *
 *     $post = make('post', [], ada());
 *     $import = Idea::make('import', ['format' => 'json', 'site' => 'old.example', 'options' => []], cora())->save();
 *     $post->was = [$import->key('8')]; $post->save(); $ben = ben(); $ben->was = [$import->key('9')]; $ben->save();
 *     $import->tie(['source' => 9, 'relation' => 'likes', 'target' => 8, 'value' => '❤️', 'created' => 86400])  →  'links'
 *     [Link::value(ben()->id, 'likes', $post->id), $import->tie(['source' => 9, 'relation' => 'likes', 'target' => 8])]  →  ['❤️', 'same']
 *     $import->tie(['source' => 9, 'relation' => 'reports', 'target' => 8])  →  'left'
 *     $tried = make('action', ['title' => 'Tried', 'does' => 'keep', 'kinds' => ['post'], 'was' => [$import->key('10')]], olivia());
 *     [$import->tie(['source' => 9, 'relation' => 'n10', 'target' => 8]), Link::exists(ben()->id, "n$tried->id", $post->id), $import->tie(['source' => 9, 'relation' => 'n11', 'target' => 8])]  →  ['links', true, 'left']
 */
return function (Import $import, array $record): string {
    $relation = (string) ($record['relation'] ?? '');
    // Who has pressed a button that somebody has built: here the button has another number
    if (preg_match('/^n(\d+)$/D', $relation, $is)) { $relation = ($button = $import->earlier($is[1])) && $button->kind === 'action' ? "n$button->id" : ''; }
    elseif (! in_array($relation, Export::LINKS, true)) { $relation = ''; }
    if ($relation === '' || ! in_array('administrator', $import->author()->rank(), true)) { return 'left'; }
    [$source, $target] = [$import->earlier((string) ($record['source'] ?? '')), $import->earlier((string) ($record['target'] ?? ''))];
    if (! $source || ! $target || $source->id === $target->id || $source->state === 'deleted' || $target->state === 'deleted') { return 'left'; }
    // Whoever may do more in a space than others is chosen by those who are responsible for it now
    $value = mb_substr(Input::clean((string) ($record['value'] ?? '')), 0, 100);
    $data = array_filter(array_map(static fn ($one) => is_string($one) ? Input::clean(mb_substr($one, 0, 2000)) : (is_scalar($one) || is_array($one) ? $one : null), (array) ($record['data'] ?? [])), static fn ($one) => $one !== null);
    $isNew = Db::insertIgnore('link', ['source' => $source->id, 'relation' => $relation, 'target' => $target->id, 'value' => $value, 'number' => is_numeric($record['number'] ?? null) ? (float) $record['number'] : null, 'data' => json_encode($data + ['came' => $import->id], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'created' => (int) ($record['created'] ?? 0) ?: time()]);
    if (! $isNew) { return 'same'; }
    $import->touched[$target->id] = true;
    if ($relation === 'shares') { $import->touched[$source->id] = true; }
    return 'links';
};
