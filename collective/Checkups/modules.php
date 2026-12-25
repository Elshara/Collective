<?php
namespace Collective;

return ['title' => 'Parts of PHP', 'icon' => 'puzzle', 'order' => 2, 'do' => static function (): array {
    $wanted = ['mbstring' => 'letters of all languages', 'gd' => 'smaller versions of pictures', 'curl' => 'connections with other networks', 'openssl' => 'encryption', 'dom' => 'reading web pages', 'zip' => 'packed files', 'intl' => 'dates and names in all languages', 'fileinfo' => 'recognizing files', 'exif' => 'where and when photos were taken'];
    $missing = array_filter($wanted, static fn ($module) => ! extension_loaded($module), ARRAY_FILTER_USE_KEY);
    return $missing ? [array_intersect_key($missing, ['mbstring' => 1, 'gd' => 1, 'openssl' => 1, 'curl' => 1]) ? 'bad' : 'warn', t('These parts of PHP are missing: {names}', ['names' => implode(', ', array_map(static fn ($name, $use) => "$name (" . t($use) . ')', array_keys($missing), $missing))])] : ['good', t('Everything is there.')];
}];
