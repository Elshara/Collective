<?php
namespace Collective;

/**
 * Shows answers as boxes to tick, or as buttons of which one can be chosen. With the facts "explains" (value => a few words)
 * or "icons" they become cards. With "first", only so many are seen at once; if there are many without it, the right one is
 * found by typing.
 *
 *     $field = new Field('size', ['type' => 'pick', 'explains' => ['s' => 'For one']]);
 *     $field->ticks(['s' => 'Small', 'l' => 'Large'], ['s'], 'size', false)  →  '<div class="pick-cards"><label class="pick-card"><input type="radio" name="size" value="s" checked><span><b>Small</b><small>For one</small></span></label><label class="pick-card"><input type="radio" name="size" value="l"><span><b>Large</b></span></label></div>'
 *     $field = new Field('years', ['type' => 'choices']);
 *     str_contains($field->ticks(range(2000, 2026), [], 'years', true), 'data-does="sieve"')  →  true
 */
return function (Field $field, array $options, array $chosen, string $name, bool $isMany, bool $isRequired = false): Html {
    [$explains, $icons, $first] = [(array) $field->explains, (array) $field->icons, (int) $field->first];
    $isCards = $explains || $icons;
    $isLong = ! $first && count($options) > 12;
    $boxes = [];
    foreach ($options as $key => $title) {
        $boxes[] = Html::label(['class' => $isCards ? 'pick-card' : 'tick', 'data-sieved' => $isLong ? 'one' : null],
            Html::input(['type' => $isMany ? 'checkbox' : 'radio', 'name' => $isMany ? "{$name}[]" : $name, 'value' => (string) $key, 'checked' => in_array((string) $key, $chosen, true), 'required' => $isRequired]),
            $isCards ? [isset($icons[$key]) ? Icon::show($icons[$key]) : null, Html::span(Html::b($title), isset($explains[$key]) ? Html::small($explains[$key]) : null)] : [' ', $title]);
    }
    $show = static fn (array $some) => Html::div(['class' => $isCards ? 'pick-cards' : 'ticks', 'data-sieved' => $isLong ? 'group' : null], $some);
    if ($isLong) { return Html::div(['data-does' => 'sieve'], Html::label(['class' => 'sieve', 'data-only' => 'with-script', 'hidden' => true], Html::span(t('What are you looking for?'), ['class' => 'only-heard']), Html::input(['type' => 'search', 'placeholder' => t('What are you looking for?')])), $show($boxes)); }
    if (! $first || count($boxes) <= $first + 1) { return $show($boxes); }
    return Html::join([$show(array_slice($boxes, 0, $first)), Html::details(['class' => 'more', 'open' => (bool) array_intersect($chosen, array_map('strval', array_slice(array_keys($options), $first)))], Html::summary(t('More of them')), $show(array_slice($boxes, $first)))]);
};
