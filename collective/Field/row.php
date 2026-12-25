<?php
namespace Collective;

/**
 * Returns a field for a form: its name, a hint, the control and what is wrong with it.
 *
 *     $field = new Field('city', ['title' => 'City', 'help' => 'Where you live']);
 *     $field->row('Rome')  →  '<div class="field field-line"><label for="f-city">City</label><p class="help" id="f-city-help">Where you live</p><input id="f-city" name="city" aria-describedby="f-city-help" type="text" value="Rome" maxlength="250"></div>'
 */
return function (Field $field, mixed $value = null, string $problem = '', ?string $name = null): Html {
    $name ??= $field->name;
    $id = Field::id($name);
    $about = implode(' ', array_filter([$field->help ? "$id-help" : '', $problem !== '' ? "$id-problem" : '']));
    $label = [t((string) ($field->title ?? $field->name)), $field->required ? Html::span(' ', t('(needed)'), ['class' => 'needed']) : null];
    $outer = ['class' => ['field', 'field-' . $field->type()->name, $problem !== '' ? 'has-problem' : ''], 'data-when' => $field->when ? json_encode($field->when) : null, 'data-field' => $field->when || $field->steers ? $field->name : null];
    $help = $field->help ? Html::p(t((string) $field->help), ['class' => 'help', 'id' => "$id-help"]) : null;
    $wrong = $problem !== '' ? Html::p($problem, ['class' => 'problem', 'id' => "$id-problem"]) : null;
    $control = $field->input($value, $name, ['id' => $id, 'name' => $name, 'required' => $field->required && ! $field->when, 'aria-describedby' => $about ?: null, 'aria-invalid' => $problem !== '' ? 'true' : null]);
    // Several controls need a frame with a name; a tick box has its name behind it
    if ($field->isGroup) { return Html::fieldset(['id' => $id, 'aria-describedby' => $about ?: null], $outer, Html::legend($label), $help, $control, $wrong); }
    if ($field->isLabelled) { return Html::div($outer, $control, $help, $wrong); }
    return Html::div($outer, Html::label($label, ['for' => $id]), $help, $control, $wrong);
};
