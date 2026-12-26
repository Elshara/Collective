<?php
namespace Collective;

/**
 * Shows what did not work, folded together.
 *
 *     $import = Idea::make('import', [], ada()); $import->remark('a.jpg', 'Damaged');
 *     str_contains($import->troubles(), '<b>a.jpg</b> Damaged')  →  true
 *     make('import')->troubles()  →  null
 */
return function (Work $work): ?Html {
    if (! $work->troubles) { return null; }
    return Html::details(['class' => 'more'], Html::summary(Text::count((int) $work->troubles, 'One idea did not work', '{n} ideas did not work')), Html::ul(['class' => 'import-remarks'], array_map(static fn ($one) => Html::li(Html::b($one['what']), ' ', $one['why']), (array) $work->remarks)));
};
