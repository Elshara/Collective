<?php
namespace Collective;

/**
 * Says what comes of a step, and which picture stands for it: [title, icon].
 *
 *     Example::called(['do' => 'shape', 'with' => ['title' => 'Topic']])  →  ['Format: Topic', 'shapes']
 *     Example::called(['do' => 'shape_question', 'with' => ['ask' => 'What is it about?']])[0]  →  'Question: What is it about?'
 *     Example::called(['do' => 'publish', 'also' => ['kind' => 'view'], 'with' => ['title' => 'All topics']])  →  ['List: All topics', 'list-filter']
 *     Example::called(['do' => 'start_with', 'with' => ['for' => 'everyone']])[0]  →  'Show it first'
 */
return function (array $step): array {
    $values = ($step['with'] ?? []) + ($step['also'] ?? []);
    if (isset($step['title'])) { return [$step['title'], (string) ($step['icon'] ?? Actions::get($step['do'])->icon)]; }
    $kind = $step['do'] === 'publish' ? Kinds::find((string) ($values['kind'] ?? 'post')) : null;
    [$what, $icon] = match (true) { (bool) $kind => [$kind->called('One'), (string) $kind->icon], $step['do'] === 'shape' => [t('Format'), 'shapes'], $step['do'] === 'shape_question' => [t('Question'), 'text-cursor-input'], default => ['', (string) Actions::get($step['do'])->icon] };
    $name = $what === '' ? '' : (string) ($values['ask'] ?? $values['title'] ?? '');
    return [$what === '' ? Actions::get($step['do'])->called('Do') : ($name === '' ? $what : t('{name}: {value}', ['name' => $what, 'value' => $name])), $icon];
};
