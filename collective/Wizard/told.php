<?php
namespace Collective;

/**
 * Says sentences with blanks: every value stands in its place and leads to its question, and what is missing is a blank to fill in.
 *
 *     $wizard = Wizard::of(Actions::get('shape_network'));
 *     $told = (string) $wizard->told(['It is for {description}.'], ...array_slice($wizard->read(), 0, 2));
 *     [str_contains($told, 'step=description'), str_contains($told, 'It is for')]  →  [true, true]
 */
return function (Wizard $wizard, array $sentences, array $fields, array $values): Html {
    return Html::div(['class' => 'told-lines'], array_map(static fn ($text) => Html::p(array_map(static function ($part, $n) use ($wizard, $fields, $values) {
        if ($n % 2 === 0) { return $part; }
        if (! isset($fields[$part])) { return null; }
        $value = $values[$part] ?? null;
        $isBlank = in_array($value, [null, '', []], true);
        $title = t((string) $fields[$part]->title);
        return Html::a($isBlank ? '___' : Wizard::text($fields[$part], $value), ['href' => $wizard->address($part), 'data-walks' => 'on', 'autofocus' => $wizard->was === $part, 'class' => ['word', $isBlank ? 'is-blank' : ''], 'aria-label' => $isBlank ? t('fill in: {what}', ['what' => $title]) : null, 'title' => $title]);
    }, $parts = preg_split('/\{(\w+)\}/', (string) $text, -1, PREG_SPLIT_DELIM_CAPTURE), array_keys($parts))), array_values($sentences)));
};
