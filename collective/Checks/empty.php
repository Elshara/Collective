<?php
namespace Collective;

return ['title' => 'Is there anything in it?', 'order' => 1,
    'do' => static function (string $path, string $name): ?array {
        if (! is_file($path) || ! filesize($path)) { return ['problem' => t('The file “{name}” is empty. Perhaps it was not copied completely.', ['name' => $name])]; }
        if (filesize($path) > Uploads::largestFile()) { return ['problem' => t('The file “{name}” is too large. {most} MB are possible.', ['name' => $name, 'most' => intdiv(Uploads::largestFile(), 1048576)])]; }
        return null;
    }];
