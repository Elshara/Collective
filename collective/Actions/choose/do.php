<?php
namespace Collective;

/**
 * Keeps what somebody has chosen on a page of the settings.
 *
 *     Action::run('choose', null, ['page' => 'reading', 'tone' => 'dark', 'language' => 'de'], ada());
 *     [ada()->reading, ada()->language]  →  [['tone' => 'dark'], 'de']
 *     Action::run('choose', null, ['page' => 'privacy', 'allows' => ['write' => 'friends']], ada());
 *     ada()->allows  →  ['write' => 'friends']
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
    $page = (string) ($values['page'] ?? 'reading');
    Choice::set($person, $page, $values);
    $person->save();
    Text::language($person->language ?: '');
    $outcome->go = (string) ($values['go'] ?? '') !== '' ? Page::back((string) $values['go']) : '/settings/' . strtr($page, '_', '-');
};
