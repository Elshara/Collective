<?php
namespace Collective;

/**
 * Makes the menu for filtering: rows of field, comparison and value, all of which must be true. More rows can be added.
 *
 *     $html = (string) View::filter(new View(['kinds' => ['event']], ['where' => [['time', 'next', '7']]], '/events'));
 *     [str_contains($html, 'name="where[0][0]"'), str_contains($html, '<option value="next" selected')]  →  [true, true]
 */
return function (View $view): Html {
    $fields = $view->fields();
    if (! $fields) { return Html::raw(''); }
    $rows = array_values(array_filter((array) ($view->chosen['where'] ?? []), 'is_array'));
    $rows[] = ['', '', ''];
    $groups = array_filter(array_keys($fields), static fn ($name) => in_array($name, ['kind', 'person', 'place', 'tags'], true) || $fields[$name]->type()->is('choice') || $fields[$name]->type()->is('yes'));
    return Html::details(['class' => 'menu', 'data-does' => 'menu'], Html::summary(['class' => 'button'], Icon::show('filter'), t('Filter'), count($rows) > 1 ? Html::span(count($rows) - 1, ['class' => 'badge']) : null),
        Html::div(['class' => 'menu-list start'], Html::div(['data-does' => 'rows', 'data-name' => 'where', 'data-title' => t('One more condition')], array_map(static fn ($row, $n) => View::filterRow($fields, $row, "where[$n]"), $rows, array_keys($rows))),
            Html::div(['class' => 'pair'], ! isset($view->facts['groups']) || $view->facts['groups'] ? Html::label(Html::span(t('Divide by'), ['class' => 'small']), Html::select(['name' => 'group'], Html::option('–', ['value' => '']), array_map(static fn ($name) => Html::option(t((string) $fields[$name]->title), ['value' => $name, 'selected' => $name === ($view->find->view['group'] ?? '')]), $groups))) : null,
                Html::label(Html::span(t('Direction'), ['class' => 'small']), Html::select(['name' => 'turn'], Html::option(t('As usual'), ['value' => '']), Html::option(t('Turned around'), ['value' => '1', 'selected' => ! empty($view->chosen['turn'])])))),
            Html::div(['class' => 'buttons'], Html::button(t('Apply'), ['class' => 'main-button']), Html::a(t('Reset'), ['href' => $view->path, 'class' => 'button plain']),
                $view->person->id && ($view->facts['keeps'] ?? true) ? Html::a(['href' => '/do/publish?kind=view&view=' . rawurlencode($view->address()), 'class' => 'button plain'], Icon::show('save'), t('Keep as a view')) : null)));
};
