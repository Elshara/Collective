<?php
namespace Collective;

/**
 * Refuses a form that a program has filled in: the field that nobody sees has something in it, or it came back at once.
 *
 *     Trap::check(['sent_at' => Trap::stamp(time() - 10)])  →  null
 *     Trap::check(['sent_at' => Trap::stamp(time() - 10), 'website_url' => 'x'])  →  throws
 *     Trap::check(['sent_at' => Trap::stamp()])  →  throws
 *     Trap::check(['sent_at' => '5.wrong'])  →  throws
 */
return function (array $sent): void {
    [$time, $signature] = explode('.', (string) ($sent['sent_at'] ?? ''), 2) + ['', ''];
    $isFast = time() - (int) $time < 2;
    if (! empty($sent['website_url']) || ! Crypto::verify($time, 'form', $signature) || time() - (int) $time > 172800) { throw new Problem(t('This form does not work any more. Please open the page again.'), '', 400); }
    if ($isFast) { throw new Problem(t('That was very fast. Please press the button again.'), '', 429); }
};
