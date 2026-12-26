<?php
namespace Collective;

/**
 * Returns a field for a form: its name, a hint, the control and what is wrong with it. One that does not apply at the moment
 * ("off") is hidden by the styles only where scripts can show it again.
 *
 *     $field = new Field('city', ['title' => 'City', 'help' => 'Where you live']);
 *     $field->row('Rome')  →  '<div class="field field-line"><label for="f-city">City</label><p class="help" id="f-city-help">Where you live</p><input id="f-city" name="city" aria-describedby="f-city-help" type="text" value="Rome" maxlength="250"></div>'
 */
return function (Field $field, mixed $value = null, string $problem = '', ?string $name = null, bool $isOff = false): Html {
    $name ??= $field->name;
    $id = Field::id($name);
    if ($field->type()->is('hidden')) { return $field->input($value, $name, ['id' => $id, 'name' => $name]); }
    $about = implode(' ', array_filter([$field->help ? "$id-help" : '', $problem !== '' ? "$id-problem" : '']));
    $label = [t((string) ($field->title ?? $field->name)), $field->required ? Html::span(' ', t('(needed)'), ['class' => 'needed']) : null];
    $outer = ['class' => ['field', 'field-' . $field->type()->name, $problem !== '' ? 'has-problem' : '', $isOff ? 'is-off' : ''], 'data-when' => $field->when ? json_encode(Condition::within((array) $field->when, str_ends_with($name, "[$field->name]") ? substr($name, 0, -strlen("[$field->name]")) : '')) : null, 'data-field' => $field->when || $field->steers ? $field->name : null];
    $help = $field->help ? Html::p(t((string) $field->help), ['class' => 'help', 'id' => "$id-help"]) : null;
    $wrong = $problem !== '' ? Html::p($problem, ['class' => 'problem', 'id' => "$id-problem"]) : null;
    // A browser does not send a form in which something needed is empty, but a row may be empty: then it is left out
    $isNeeded = $field->required && ! $field->when && ! str_contains($name, '[');
    $control = $field->input($value, $name, ['id' => $id, 'name' => $name, 'required' => $isNeeded, 'aria-describedby' => $about ?: null, 'aria-invalid' => $problem !== '' ? 'true' : null]);
    // Several controls need a frame with a name; a tick box has its name behind it
    if ($field->isGroup) { return Html::fieldset(['id' => $id, 'aria-describedby' => $about ?: null], $outer, Html::legend($label), $help, $control, $wrong); }
    if ($field->isLabelled) { return Html::div($outer, $control, $help, $wrong); }
    return Html::div($outer, Html::label($label, ['for' => $id]), $help, $control, $wrong);
};
