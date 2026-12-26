<?php
namespace Collective;

/**
 * Returns the days that people call by a name, in their language, and how a program writes them.
 *
 *     Time::names()['Tomorrow']  →  'tomorrow'
 *     count(Time::names())  →  11
 */
return function (): array {
    $names = [t('Today') => 'today', t('Tomorrow') => 'tomorrow'];
    $now = new \DateTimeImmutable('now', Time::zone());
    // The seven days after tomorrow, each by its name
    for ($day = 2; $day < 9; $day++) { $name = $now->modify("+$day days")->format('l'); $names[t($name)] = strtolower($name); }
    return $names + [t('Next week') => 'monday next week', t('Next month') => 'first day of next month'];
};
