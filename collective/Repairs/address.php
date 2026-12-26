<?php
namespace Collective;

return ['title' => 'The network has moved here', 'about' => 'It still sends everybody to its old address. From now on, it uses the one at which you are reading this.', 'button' => 'Use this address', 'order' => 1, 'option' => 'url',
    'fits' => static fn (string $address): bool => $address !== '' && $address !== rtrim((string) Config::get('url'), '/'),
    'do' => static function (array $values, string $address): string {
        $address = rtrim($address, '/');
        if (! preg_match('@^https?://[\w.-]+(:\d+)?$@D', $address)) { throw new Problem(t('This is not the address of a domain, such as https://example.com.'), 'url'); }
        $old = rtrim((string) Config::get('url'), '/');
        // Links that people have written with the old address go on working
        Config::save(['url' => $address, 'earlier' => [$address => null, $old => $old]]);
        Request::prepare();
        \Collective_Settings::set('https.seen', '0');
        if (PHP_SAPI !== 'cli') { try { \Collective_Jobs::testLoopback(); } catch (\Throwable $e) { Errors::log($e); } }
        return t('The address of the network is {address} now.', ['address' => $address]);
    }];
