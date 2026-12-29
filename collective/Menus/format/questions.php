<?php
namespace Collective;

/**
 * What a format asks, one question after the other, with the kind of answer; and one more. Questions about questions stand inside of them.
 *
 *     Person::current(olivia());
 *     $questions = Menu::at('/')->holds('format/questions/event');
 *     [array_column($questions, 'address', 'title')['When does it take place?'], end($questions)['title']]  →  ['/do/shape_question?kind=event&question=time', 'One more question']
 */
return function (Menu $menu, string $name): array {
    if (! $menu->person->may('shape_question') || ! Kinds::exists($name)) { return []; }
    $ask = static fn (array $of): string => '/do/shape_question?' . http_build_query(['kind' => $name] + $of, '', '&', PHP_QUERY_RFC3986);
    $entries = [];
    foreach (Kind::asIdea($name)['fields'] as $row) {
        if (! empty($row['off'])) { continue; }
        $type = Fields::find((string) ($row['type'] ?? 'line'));
        $isNeeded = ! empty($row['isNeeded']) || ! empty($row['required']);
        $entry = ['title' => (string) (($row['ask'] ?? '') ?: ($row['title'] ?? $row['name'])), 'icon' => (string) $type?->icon, 'says' => implode(', ', array_filter([t((string) $type?->title), $isNeeded ? t('has to be answered') : '', ! empty($row['when']) ? t('only in some cases') : '']))];
        $one = ['address' => $ask(['question' => $row['name']]), 'asks' => true];
        // Each entry of a list with several fields asks questions of its own
        if (! empty($row['fields'])) {
            $inside = array_map(static fn ($of) => ['title' => (string) (($of['ask'] ?? '') ?: ($of['title'] ?? $of['name'])), 'icon' => (string) Fields::find((string) ($of['type'] ?? 'line'))?->icon, 'address' => $ask(['question' => "$row[name].$of[name]"]), 'asks' => true], array_values((array) $row['fields']));
            $entries[] = $entry + ['holds' => [['title' => t('The question itself'), 'icon' => 'pencil'] + $one, '-', ...$inside, '-', ['title' => t('One more question for each entry'), 'icon' => 'plus', 'address' => $ask(['in' => $row['name']]), 'asks' => true]]];
        } else { $entries[] = $entry + $one; }
    }
    return [...$entries, '-', ['title' => t('One more question'), 'icon' => 'plus', 'address' => $ask([]), 'asks' => true]];
};
