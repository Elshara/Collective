<?php
namespace Collective;

/**
 * Checks whether a password is good enough: long rather than strange, and not one of those that everybody tries first.
 *
 *     Account::check('violets and roses')  →  null
 *     Account::check('short')  →  throws
 *     Account::check('password1')  →  throws
 *     Account::check('ada@example.com', 'ada@example.com')  →  throws
 */
return function (string $password, string $email = ''): void {
    if (mb_strlen($password) < 8) { throw new Problem(t('The password needs at least 8 characters.'), 'password'); }
    $simple = mb_strtolower($password);
    $known = ['password', 'passwort', 'motdepasse', 'contraseña', '12345678', '87654321', 'qwertyui', 'qwertzui', 'azertyui', 'iloveyou', 'letmein1', 'sunshine', 'princess', 'football', 'baseball', 'superman', 'trustno1', 'whatever', 'welcome1', 'abcd1234', 'administrator'];
    foreach ($known as $one) { if (str_starts_with($simple, $one) && mb_strlen($simple) < mb_strlen($one) + 5) { throw new Problem(t('Many people use this password, so it is easy to guess. Several words after each other are better.'), 'password'); } }
    if ($email !== '' && ($simple === $email || $simple === strtok($email, '@')) || preg_match('/^(.)\1*$/u', $password)) { throw new Problem(t('This password is easy to guess. Several words after each other are better.'), 'password'); }
};
