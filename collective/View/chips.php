<?php
namespace Collective;

/**
 * Shows what a list is filtered by. Each part can be taken away with a click.
 *
 *     $html = (string) View::chips(new View(['kinds' => ['photo']], ['words' => 'roses', 'where' => [['tags', 'is', 'red'], ['person', 'is', (string) ada()->id]]], '/photos'));
 *     [str_contains($html, 'Tags is “red”'), str_contains($html, 'Made by is “Ada”')]  →  [true, true]
 *     str_contains($html, 'href="/photos?words=roses&amp;where%5B0%5D%5B0%5D=tags')  →  true
 */
return function (View $view): Html {
    $where = array_values(array_filter((array) ($view->chosen['where'] ?? []), static fn ($row) => is_array($row) && ($row = array_values($row)) && is_string($row[0] ?? null) && $row[0] !== ''));
    $chips = [];
    $fields = $where ? $view->fields() : [];
    foreach ($where as $n => $row) {
        [$field, $how, $value] = array_values($row) + ['', '', ''];
        $word = is_string($how) ? Conditions::find($how) : null;
        if (! $word) { continue; }
        $value = is_array($value) ? implode(', ', array_map(static fn ($one) => View::nameOf($field, (string) $one), array_filter($value, 'is_scalar'))) : View::nameOf($field, (string) $value);
        $text = t((string) (($fields[$field] ?? null)?->title ?? $field)) . ' ' . mb_strtolower(t((string) $word->title)) . ($word->takes === '' ? '' : ' ' . t('“{text}”', ['text' => $value]));
        $chips[] = Html::li(Html::a(['href' => $view->address(['where' => array_values(array_diff_key($where, [$n => 0]))]), 'aria-label' => t('Remove the filter: {text}', ['text' => $text])], $text, Icon::show('close')));
    }
    if (is_string($view->chosen['words'] ?? null) && trim($view->chosen['words']) !== '') { array_unshift($chips, Html::li(Html::a(['href' => $view->address(['words' => null]), 'aria-label' => t('Remove the filter: {text}', ['text' => $view->chosen['words']])], t('“{text}”', ['text' => $view->chosen['words']]), Icon::show('close')))); }
    if (is_string($view->chosen['group'] ?? null) && $view->chosen['group'] !== '') { $chips[] = Html::li(Html::a(['href' => $view->address(['group' => null])], t('Divided by {field}', ['field' => t((string) (($view->fields()[$view->chosen['group']] ?? null)?->title ?? $view->chosen['group']))]), Icon::show('close'))); }
    return $chips ? Html::ul(['class' => 'chips'], $chips) : Html::raw('');
};
