<?php
namespace Collective;

/**
 * Puts something right in a network that is there. Returns what has been done, and the problems by field.
 *
 *     $mend = fn ($name, $values, $address = '') => Install::mend(Repairs::get($name), $values, $address);
 *     $mend('address', [], 'example.com/community')[1]  →  ['url' => 'This is not the address of a domain, such as https://example.com.']
 *     $mend('password', ['password' => 'short'])[1]  →  ['password' => 'The password needs at least 8 characters.']
 *     olivia();
 *     $mend('password', ['password' => 'tulips and snow'])  →  ['There is a new password. You sign in with olivia@example.com.', []]
 *     Account::open('olivia', 'tulips and snow')['screen_name']  →  'olivia'
 *
 * Moving a network and changing its database are tried in test/install.php.
 */
return function (Word $repair, array $sent, string $address): array {
    try {
        [$values, $problems] = Form::read(Field::list((array) $repair->fields), $sent + ['_form' => '1']);
        return $problems ? ['', $problems] : [$repair->do($values, $address), []];
    } catch (Problem $problem) { return ['', [(string) $problem->field => $problem->getMessage()]];
    } catch (\PDOException) { return ['', ['' => t('The network cannot reach its data. Put this right first.')]]; }
};
