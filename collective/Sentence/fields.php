<?php
namespace Collective;

/**
 * Returns the blanks of a text as fields of a form: name => field. What others have put into the same blank is offered.
 *
 *     $fields = Sentence::fields('I like {{flower: rose | tulip}} and run {{how much: km*}}');
 *     [$fields['flower']->options(), $fields['km']->type()->name, $fields['km']->required]  →  [['rose' => 'rose', 'tulip' => 'tulip'], 'number', true]
 *     $fields['flower']->read('daisy')  →  throws
 *     Sentence::fields('Meet {{who}}')['who']->read('@ada')  →  '@ada'
 */
return function (string $text, ?Idea $sentence = null): array {
    $fields = [];
    foreach (Sentence::blanks($text) as $name => $blank) {
        $question = Questions::get($blank['asks']);
        $facts = ['title' => $blank['title'], 'required' => $blank['isNeeded'], 'blank' => $blank] + (array) $question->field;
        if ($blank['options'] && ! $blank['isOpen']) { $facts = ['options' => $blank['options'], 'grows' => false] + $facts; }
        elseif (($facts['type'] ?? '') === 'choice') {
            $facts['options'] = static function () use ($blank, $question, $sentence): array {
                $offers = [...$blank['options'], ...($question->offers instanceof \Closure ? ($question->offers)() : []), ...($sentence && $sentence->id ? array_column(Sentence::results($sentence, 30)[$blank['name']]['values'] ?? [], 'text') : [])];
                return array_values(array_unique(array_map('strval', $offers)));
            };
        }
        $fields[$name] = new Field((string) $name, $facts);
    }
    return $fields;
};
