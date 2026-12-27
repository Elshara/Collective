<?php
namespace Collective;

/**
 * Keeps what the sentences about the network say, in its settings.
 *
 *     $shape = fn ($values, $who) => Action::run('shape_network', null, $values + ['_form' => '1', 'name' => 'Garden Friends', 'theme' => 'moss', 'language' => 'en', 'description' => 'people who love gardens', 'privacy' => 'members', 'joining' => 'ask'], $who);
 *     [$shape([], olivia())->isGood(), Setting::get('name'), Setting::get('look')['theme'], Setting::get('description'), Setting::get('joining')]  →  [true, 'Garden Friends', 'moss', 'people who love gardens', 'ask']
 *     [$shape(['name' => 'Mine'], ada())->isGood(), $shape(['name' => ''], olivia())->problems]  →  [false, ['name' => 'This is needed.']]
 *     [Action::run('undo', null, ['step' => 'last'], olivia())->isGood(), Setting::get('joining')]  →  [true, 'everyone']
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
    Setting::change(['look' => ['theme' => (string) $values['theme']] + (array) Setting::get('look')] + array_map(static fn ($value) => (string) $value, array_diff_key($values, ['theme' => 0])), $outcome);
    $outcome->message = $outcome->became ? t('Kept.') : t('Nothing has changed.');
    $outcome->go = '/';
};
