<?php
namespace Collective;

/**
 * Keeps the settings of one page.
 *
 *     Action::run('configure', null, ['page' => 'money', 'currency' => 'CHF'], cora())->isGood()  →  true
 *     Setting::get('currency')  →  'CHF'
 *     Action::run('configure', null, ['page' => 'money', 'currency' => 'EUR'], ada())->isGood()  →  false
 *     $entry = History::of(['action' => 'configure'])[0];
 *     [$entry['was'], History::undo($entry['id'], cora()), Setting::get('currency')]  →  [['currency' => 'USD'], true, 'USD']
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
    $page = (string) (empty($values['only']) ? $values['page'] ?? 'network' : 'all');
    Setting::change(array_intersect_key($values, Setting::fields($page)), $outcome);
    $outcome->go = '/manage/settings' . (in_array($page, ['network', 'all'], true) ? '' : "/$page");
};
