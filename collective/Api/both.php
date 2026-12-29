<?php
namespace Collective;

/**
 * Shows how a program does something, and for those who look after the server also how a terminal does it: both can be copied.
 *
 *     Person::current(ada());
 *     $html = (string) Api::both('/17', '17');
 *     [str_contains($html, '/api/17'), str_contains($html, 'collective.php')]  →  [true, false]
 *     Person::current(olivia());
 *     str_contains(Api::both('/do/pin', 'pin 17', ['about' => 17]), 'php collective.php pin 17')  →  true
 */
return function (string $path, string $command, array $values = []): Html {
    return Html::join([Api::copied(Api::request($path, $values), t('The request'), t('Copy the request')),
        in_array('administrator', Person::current()->rank(), true) ? Api::copied("php collective.php $command", t('The command'), t('Copy the command')) : null]);
};
