<?php
namespace Collective;

/** A table with columns that can be sorted, for looking after many things. */
return ['title' => 'Table', 'icon' => 'table', 'order' => 8,
    'show' => static function (array $things, View $view): Html {
        $columns = View::columns($view);
        $isBulk = ! empty($view->facts['bulk']);
        $sort = (string) ($view->find->view['sort'] ?? 'newest');
        $isDown = ! empty($view->chosen['turn']);
        $title = static function (string $name, array $column) use ($view, $sort, $isDown) {
            if (! $column['sort']) { return Html::th($column['title'], ['scope' => 'col', 'class' => $column['class']]); }
            $isThis = $column['sort'] === $sort;
            return Html::th(['scope' => 'col', 'class' => $column['class'], 'aria-sort' => $isThis ? ($isDown ? 'ascending' : 'descending') : null], Html::a($column['title'], $isThis ? ($isDown ? ' ↑' : ' ↓') : null, ['href' => $view->address(['sort' => $column['sort'], 'turn' => $isThis && ! $isDown ? 1 : null])]));
        };
        return Html::div(['class' => 'sheet', 'tabindex' => '0', 'role' => 'region', 'aria-label' => $view->facts['title'] ?? t('Table')], Html::table(
            Html::thead(Html::tr($isBulk ? Html::th(Html::span(t('Mark'), ['class' => 'only-heard']), ['class' => 'check', 'scope' => 'col']) : null, array_map($title, array_keys($columns), $columns))),
            Html::tbody(['data-items' => true], array_map(static fn ($thing) => Html::tr(['data-thing' => $thing->id], $isBulk ? Html::td(['class' => 'check'], Html::input(['type' => 'checkbox', 'name' => 'about[]', 'value' => $thing->id, 'aria-label' => t('Mark {title}', ['title' => $thing->headline(60)])])) : null,
                array_map(static fn ($column) => Html::td(($column['show'])($thing), ['class' => $column['class']]), $columns)), $things))));
    }];
