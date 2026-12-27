<?php
namespace Collective;

/** A table with columns that can be sorted, for looking after many ideas. */
return ['title' => 'Table', 'icon' => 'table', 'isRegion' => true, 'about' => 'Columns that can be sorted, for looking after many', 'order' => 8,
    'show' => static function (array $ideas, View $view): Html {
        $columns = View::columns($view);
        $sort = (string) ($view->find->view['sort'] ?? 'newest');
        $isDown = ! empty($view->chosen['turn']);
        $title = static function (string $name, array $column) use ($view, $sort, $isDown) {
            if (! $column['sort']) { return Html::th($column['title'], ['scope' => 'col', 'class' => $column['class']]); }
            $isThis = $column['sort'] === $sort;
            return Html::th(['scope' => 'col', 'class' => $column['class'], 'aria-sort' => $isThis ? ($isDown ? 'ascending' : 'descending') : null], Html::a($column['title'], $isThis ? ($isDown ? ' ↑' : ' ↓') : null, ['href' => $view->address(['sort' => $column['sort'], 'turn' => $isThis && ! $isDown ? 1 : null])]));
        };
        return Html::div(['class' => 'sheet', 'tabindex' => '0', 'role' => 'region', 'aria-label' => $view->facts['title'] ?? t('Table')], Html::table(
            Html::thead(Html::tr(array_map($title, array_keys($columns), $columns))),
            Html::tbody(['data-items' => true], array_map(static fn ($idea) => Html::tr(['data-idea' => $idea->id], array_map(static fn ($column) => Html::td(($column['show'])($idea), ['class' => $column['class']]), $columns)), $ideas))));
    }];
