<?php
namespace Collective;

/**
 * Returns what is to be taken along from what a form or an address says: a sealed list ("view"), numbers of things
 * ("about"), or "what" with kinds and times.
 *
 *     Export::choice(['about' => '3,4'])  →  ['ids' => [3, 4]]
 *     Export::choice(['what' => 'saved', 'kinds' => ['post'], 'since' => '2024-05-01'])  →  ['what' => 'saved', 'kinds' => ['post'], 'since' => 1714521600]
 *     Export::choice(['view' => 'nonsense'])  →  throws
 */
return static function (array $values): array {
    if (! empty($values['about'])) { return ['ids' => Action::things(['about' => $values['about']])]; }
    if (! empty($values['view'])) {
        $facts = is_string($values['view']) ? View::opened($values['view']) : null;
        if ($facts === null) { throw new Problem(t('This list is not known any more. Please open it again.')); }
        return ['view' => $facts] + (is_string($values['title'] ?? null) && $values['title'] !== '' ? ['title' => mb_substr($values['title'], 0, 100)] : []);
    }
    $time = static fn (mixed $value, string $clock) => is_string($value) && $value !== '' ? (int) strtotime("$value $clock " . Time::zone()->getName()) : 0;
    return array_filter(['what' => is_string($values['what'] ?? null) ? $values['what'] : 'mine', 'kinds' => array_values(array_filter((array) ($values['kinds'] ?? []), 'is_string')), 'since' => $time($values['since'] ?? '', '00:00:00'), 'until' => $time($values['until'] ?? '', '23:59:59')]);
};
