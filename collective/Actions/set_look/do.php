<?php
namespace Collective;

/**
 * Changes how the network looks.
 *
 *     Action::run('set_look', null, ['theme' => 'sky', 'round' => 4], cora());
 *     Setting::get('look')  →  ['theme' => 'sky', 'round' => 4]
 *     Action::run('set_look', null, ['theme' => 'sky'], ada())->isGood()  →  false
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
    $look = array_filter(array_intersect_key($values, Action::fields(Actions::get('set_look'))), static fn ($value) => $value !== null && $value !== '');
    if (($look['tone'] ?? '') === 'auto') { unset($look['tone']); }
    Setting::change(['look' => $look], $outcome);
    $outcome->go = '/manage/look';
};
