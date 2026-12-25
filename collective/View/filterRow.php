<?php
namespace Collective;

/**
 * Makes one row of a filter: a field, how it is compared, and with what.
 *
 *     $html = (string) View::filterRow(Field::list(['city' => ['title' => 'City']]), ['city', 'is', 'Rome'], 'where[0]');
 *     [str_contains($html, '<option value="city" selected data-type="line">City</option>'), str_contains($html, 'value="Rome"')]  →  [true, true]
 */
return function (array $fields, array $row, string $name): Html {
    [$field, $how, $value] = array_values($row) + ['', '', ''];
    $value = is_array($value) ? implode(', ', array_filter($value, 'is_scalar')) : (string) $value;
    $of = $fields[$field] ?? null;
    $options = $of && ($of->type()->is('choice') || $of->type()->is('choices')) ? $of->options() : [];
    if ($of && $of->type()->is('person') && ctype_digit($value)) { $value = '@' . (Thing::get((int) $value)?->name ?? $value); }
    $conditions = array_filter(Conditions::all(), static fn ($word) => ! $word->inner);
    uasort($conditions, static fn ($a, $b) => $a->order <=> $b->order);
    return Html::div(['class' => 'filter-row'],
        Html::select(['name' => $name . '[0]', 'aria-label' => t('Field')], Html::option(t('Choose a field'), ['value' => '']), array_map(static fn ($id, $one) => Html::option(t((string) $one->title), ['value' => $id, 'selected' => $id === $field, 'data-type' => $one->type()->name]), array_keys($fields), $fields)),
        Html::select(['name' => $name . '[1]', 'aria-label' => t('Comparison')], array_map(static fn ($id, $word) => Html::option(t((string) $word->title), ['value' => $id, 'selected' => $id === $how, 'data-takes' => $word->takes]), array_keys($conditions), $conditions)),
        $options ? Html::select(['name' => $name . '[2]', 'aria-label' => t('Value')], array_map(static fn ($id, $title) => Html::option($title, ['value' => $id, 'selected' => (string) $id === $value]), array_keys($options), $options))
            : Html::input(['name' => $name . '[2]', 'value' => $value, 'aria-label' => t('Value'), 'placeholder' => t('Value'), 'maxlength' => 200]),
        Html::button(['type' => 'button', 'class' => 'round plain', 'aria-label' => t('Remove this row'), 'data-drops' => 'row'], Icon::show('close')));
};
