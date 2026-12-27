<?php
namespace Collective;

/**
 * Says sentences with their blanks filled in, for people who only want to read how something is made.
 *
 *     $fields = Field::list(['title' => ['title' => 'Name'], 'does' => ['type' => 'choices', 'options' => ['x' => 'comment', 'y' => 'react']], 'sort' => ['type' => 'choice', 'options' => ['a' => 'Newest']]]);
 *     Form::told(['what' => 'It is called {title}.', 'why' => 'People can {does}.', 'how' => 'First comes {sort}.'], $fields, ['title' => 'Roses', 'does' => ['x', 'y'], 'sort' => 'a'])  →  'It is called Roses. People can comment and react. First comes Newest.'
 *     Form::told(['why' => 'It is for {title}. People can {does}.'], $fields, [])  →  ''
 */
return function (array $sentences, array $fields, array $values): string {
    $said = [];
    foreach (preg_split('/(?<=\.)\s+/u', implode(' ', $sentences)) as $sentence) {
        $isEmpty = false;
        $text = preg_replace_callback('/\{(\w+)\}/', static function ($match) use ($fields, $values, &$isEmpty) {
            $field = $fields[$match[1]] ?? null;
            $value = $values[$match[1]] ?? $field?->default;
            if (! $field || in_array($value, [null, '', []], true)) { $isEmpty = true; return ''; }
            $options = $field->type()->can('options') ? $field->options() : [];
            $all = array_values(array_map(static fn ($one) => (string) ($options[$one] ?? $one), (array) $value));
            return count($all) < 2 ? ($all[0] ?? '') : implode(', ', array_slice($all, 0, -1)) . ' ' . t('and') . ' ' . end($all);
        }, $sentence);
        if (! $isEmpty) { $said[] = preg_replace('/([.!?…])\.$/u', '$1', $text); }
    }
    return implode(' ', $said);
};
