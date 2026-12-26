<?php
namespace Collective;

/**
 * Shows the sentence with a control in every blank.
 *
 *     $field = new Field('said', ['type' => 'sentence', 'says' => '<p>I like {{flower}}</p>']);
 *     str_contains($field->input(['flower' => 'roses'], 'said'), 'name="said[flower]"')  →  true
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    return Html::div(['class' => 'prose sentence'], Html::raw(Sentence::shown((string) $field->says, $field->sentence, is_array($value) ? $value : [], [], '', $name)));
};
