<?php
namespace Collective;

/**
 * Puts together what a list is about and what somebody has chosen. Choices narrow a list, and never widen it.
 *
 *     View::merged(['kinds' => ['post', 'photo'], 'sort' => 'newest'], ['kinds' => 'photo', 'sort' => 'best'])  →  ['kinds' => ['photo'], 'sort' => 'best']
 *     View::merged(['kinds' => ['post']], ['kinds' => ['person']])  →  ['kinds' => ['post']]
 *     View::merged(['where' => [['person', 'is', 5]]], ['where' => [['city', 'is', 'Rome'], ['', '', '']]])  →  ['where' => [['person', 'is', 5], ['city', 'is', 'Rome']]]
 *     View::merged(['states' => ['public', 'draft']], ['states' => ['draft', 'deleted']])  →  ['states' => ['draft']]
 *     View::merged(['sort' => 'newest', 'sorts' => ['newest']], ['sort' => 'random'])  →  ['sort' => 'newest', 'sorts' => ['newest']]
 */
return function (array $facts, array $chosen): array {
    $view = $facts;
    foreach (['kinds', 'states'] as $name) {
        $wanted = array_values(array_filter((array) ($chosen[$name] ?? []), 'is_string'));
        $offered = (array) ($facts[$name] ?? []);
        if ($wanted && $wanted !== [''] && ($wanted = $offered ? array_values(array_intersect($wanted, $offered)) : $wanted)) { $view[$name] = $wanted; }
    }
    foreach (['sort' => 'sorts', 'display' => 'displays', 'group' => 'groups'] as $name => $offers) {
        $wanted = $chosen[$name] ?? '';
        if (is_string($wanted) && $wanted !== '' && preg_match('/^[\w:]+$/D', $wanted) && (! isset($facts[$offers]) || in_array($wanted, $facts[$offers], true))) { $view[$name] = $wanted; }
    }
    if (is_string($chosen['words'] ?? null) && trim($chosen['words']) !== '' && ($facts['words'] ?? '') !== false) { $view['words'] = mb_substr(trim(($facts['words'] ?? '') . ' ' . $chosen['words']), 0, 200); }
    if (! empty($chosen['turn'])) { $view['turn'] = empty($facts['turn']); }
    if (is_numeric($chosen['size'] ?? null)) { $view['size'] = max(5, min(200, (int) $chosen['size'])); }
    foreach ((array) ($chosen['where'] ?? []) as $condition) {
        if (! is_array($condition)) { continue; }
        $condition = array_values($condition) + ['', '', ''];
        if (is_string($condition[0]) && preg_match('/^\w+$/D', $condition[0]) && is_string($condition[1]) && Conditions::exists($condition[1])) { $view['where'][] = [$condition[0], $condition[1], $condition[2]]; }
    }
    return $view;
};
