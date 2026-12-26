<?php
namespace Collective;

/** Columns next to each other, one for each value of a field, as for planning. */
return ['title' => 'Board', 'icon' => 'kanban', 'order' => 12, 'arranges' => true,
    'show' => static function (array $things, View $view): Html {
        $fields = $view->fields();
        $group = (string) ($view->find->view['group'] ?? '');
        if ($group === '') { foreach ($fields as $name => $field) { if ($field->type()->is('choice') && ! in_array($name, ['place', 'audience', 'language'], true)) { $group = $name; break; } } }
        $group = $group ?: 'person';
        $field = $fields[$group] ?? null;
        $values = $field && $field->type()->is('choice') && ! $field->grows && $group !== 'place' ? array_map('strval', array_keys($field->options())) : array_map('strval', array_keys($view->find->groups($group, 12)));
        return Html::div(['class' => 'board', 'tabindex' => '0', 'role' => 'region', 'aria-label' => $view->facts['title'] ?? t('Board')], array_map(static function ($value) use ($view, $group) {
            $find = new Find(['where' => [...($view->find->view['where'] ?? []), [$group, 'is', $value]]] + $view->find->view, $view->person);
            return Html::section(['class' => 'board-column', 'data-value' => $value], Html::h2(View::nameOf($group, $value), ' ', Html::small(Text::number($find->count()), ['class' => 'muted'])), array_map(static fn ($thing) => Html::article(['class' => 'board-card', 'data-thing' => $thing->id], Html::a($thing->headline(100), ['href' => $thing->url()]), Html::div(['class' => 'small muted'], $thing->author()->title)), $find->things(30)));
        }, $values));
    }];
