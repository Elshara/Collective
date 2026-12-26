<?php
namespace Collective;

return ['title' => 'Errors', 'icon' => 'bug', 'order' => 15, 'isWatched' => false, 'do' => static function (): array {
    $path = Errors::logPath();
    $when = is_file($path) && filesize($path) ? (int) filemtime($path) : 0;
    return $when > time() - 86400 ? ['warn', t('Something went wrong at {time}. The details are at the bottom of this page.', ['time' => Time::date($when, t('j F, H:i'))])] : ['good', t('Nothing has gone wrong today.')];
}];
