<?php
namespace Collective;

/**
 * Says in one sentence what a key can do.
 *
 *     $told = fn ($limits) => Pass::opened(Pass::make(ada(), 'x', $limits))->told();
 *     $told([])  →  'It may only read.'
 *     $told(['can' => 'some', 'actions' => ['publish', 'like'], 'kinds' => ['photo']])  →  'It may read, and do this: Publish, Like. Only photos.'
 *     $told(['can' => 'all', 'places' => [make('space', ['title' => 'Roses'], ada())->id]])  →  'It may do everything that you may do yourself. Only in: Roses.'
 */
return function (Pass $pass): string {
    $said = [match ($pass->can) {
        'all' => t('It may do everything that you may do yourself.'),
        'some' => t('It may read, and do this: {list}.', ['list' => implode(', ', array_filter(array_map(static fn ($name) => Actions::find($name)?->called('Do'), $pass->actions)))]),
        default => t('It may only read.'),
    }];
    if ($pass->kinds) { $said[] = t('Only {list}.', ['list' => implode(', ', array_filter(array_map(static fn ($name) => Kinds::find($name)?->called('many'), $pass->kinds)))]); }
    if ($pass->places) { $said[] = t('Only in: {list}.', ['list' => implode(', ', array_map(static fn ($space) => $space->title, Idea::many($pass->places)))]); }
    return implode(' ', $said);
};
