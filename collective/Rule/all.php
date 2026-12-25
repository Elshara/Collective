<?php
namespace Collective;

/**
 * Returns all rules of the network: role => action => kind => "allow" or "never". The kind "*" stands for all kinds.
 *
 *     Rule::set('member', 'pin', '*', 'allow');
 *     Rule::all()['member']['pin']  →  ['*' => 'allow']
 *     Rule::set('member', 'pin', '*', '');
 *     isset(Rule::all()['member']['pin'])  →  false
 */
return function (): array {
    return (array) Setting::get('rules', []);
};
