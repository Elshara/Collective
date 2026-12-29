<?php
namespace Collective;

/**
 * Returns what goes along from question to question: where the answers wait or, as long as there are none, what it is about and what was given.
 *
 *     Wizard::of(Actions::get('publish'), [], ['kind' => 'post', 'here' => '/say'])->known()  →  ['kind' => 'post', 'here' => '/say']
 *     $idea = make('post');
 *     Wizard::of(Actions::get('report'), [$idea], ['why' => 'spam'])->known() == ['about' => (string) $idea->id, 'why' => 'spam']  →  true
 */
return function (Wizard $wizard): array {
    $known = $wizard->code !== '' ? ['walk' => $wizard->code]
        : ($wizard->ideas || isset($wizard->look['about']) ? ['about' => (string) ($wizard->look['about'] ?? implode(',', array_map(static fn ($idea) => $idea->id, $wizard->ideas)))] : []) + $wizard->given;
    return array_filter($known + (isset($wizard->look['here']) ? ['here' => $wizard->look['here']] : []) + ($wizard->isAlone ? ['_alone' => 1] : []), static fn ($value) => is_scalar($value) && (string) $value !== '');
};
