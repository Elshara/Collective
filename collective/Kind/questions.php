<?php
namespace Collective;

/**
 * Shows what a format asks, one question after the other, each leading to everything that is set about it; then what can be said
 * besides, and the way to one more question. With the name of a question that holds others, it shows those.
 *
 *     $html = (string) Kind::questions(Kinds::get('photo'));
 *     [str_contains($html, '<ol'), str_contains($html, 'Which photo is it?'), str_contains($html, 'question=image'), str_contains($html, 'One more question')]  →  [true, true, true, true]
 *     [strpos($html, 'question=image') < strpos($html, '<details'), strpos($html, 'question=tags') > strpos($html, '<details')]  →  [true, true]
 */
return function (Word $kind, string $in = ''): Html {
    $rows = Kind::asIdea($kind->name)['fields'];
    if ($in !== '') { $rows = (array) (Field::found($rows, $in)['fields'] ?? []); }
    $go = static fn (array $of): string => '/do/shape_question?' . http_build_query(['kind' => $kind->name] + $of, '', '&', PHP_QUERY_RFC3986);
    $rows = array_filter($rows, static fn ($row) => empty($row['off']));
    $isAsked = static fn (array $row): bool => $in !== '' || ! empty($row['isNeeded']) || ! empty($row['required']) || ! empty($row['isAsked']);
    $line = static function (array $row) use ($go, $in): Html {
        $says = [Field::answers((string) ($row['type'] ?? 'line'))['options'][$row['type'] ?? 'line'] ?? '', ! empty($row['isNeeded']) || ! empty($row['required']) ? t('has to be answered') : t('can be left out'), ! empty($row['when']) ? t('only in some cases') : ''];
        return Html::li(Html::a((string) (($row['ask'] ?? '') ?: ($row['title'] ?? $row['name'])), ['href' => $go(['question' => ($in === '' ? '' : "$in.") . $row['name']]), 'data-does' => 'ask']), ' ', Html::small(implode(', ', array_filter($says)), ['class' => 'muted']));
    };
    $asked = array_filter($rows, $isAsked);
    $besides = array_diff_key($rows, $asked);
    return Html::section(['class' => 'asked'],
        Html::h2($in !== '' ? t('What is asked in each entry') : ($kind->name === 'person' ? t('What is asked about people') : t('What is asked, one after the other'))),
        $asked ? Html::ol(['class' => 'asked-ones'], array_map($line, array_values($asked))) : Html::p(t('Nothing yet.'), ['class' => 'muted']),
        Html::p(Html::a(['href' => $go($in === '' ? [] : ['in' => $in]), 'class' => 'button', 'data-does' => 'ask'], Icon::show('plus'), t('One more question'))),
        $besides ? Html::details(['class' => 'more'], Html::summary(t('What can be said besides')), Html::ul(['class' => 'asked-ones'], array_map($line, array_values($besides)))) : null);
};
