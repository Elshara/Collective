<?php
namespace Collective;

return ['title' => 'Files', 'icon' => 'hard-drive', 'order' => 3, 'do' => static function (): array {
    if (! is_writable(Files::root())) { return ['bad', t('Files cannot be stored. The folder “{folder}” has to be writable.', ['folder' => basename(dirname(Files::root())) . '/' . basename(Files::root())])]; }
    $free = @disk_free_space(Files::root());
    return $free !== false && $free > 0 && $free < 200 * 1048576 ? ['warn', t('Only {size} are left on the server.', ['size' => File::size((int) $free)])] : ['good', t('Files up to {size} can be uploaded.', ['size' => File::size(Uploads::largestFile())])];
}];
