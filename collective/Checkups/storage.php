<?php
namespace Collective;

return ['title' => 'Files', 'icon' => 'hard-drive', 'group' => 'host', 'order' => 8, 'before' => true, 'isNeeded' => true, 'do' => static function (): array {
    foreach ([Files::root(), dirname(Config::path())] as $folder) {
        if (! is_dir($folder) && ! @mkdir($folder, 0755, true)) { return ['bad', t('The folder “{folder}” is missing and cannot be made.', ['folder' => basename($folder)]), t('Create it in the file manager of your host, next to “index.php”.')]; }
        if (! is_writable($folder)) { return ['bad', t('Nothing can be stored in the folder “{folder}”.', ['folder' => basename($folder)]), t('In the file manager of your host, set the permissions of this folder to 755, or to 775 if that does not help.')]; }
    }
    $memory = Images::bytes((string) ini_get('memory_limit'));
    if ($memory > 0 && $memory < 96 * 1048576) { return ['warn', t('PHP may use only {size} of memory, which is not enough for large photos.', ['size' => File::size($memory)]), Host::says('limit', ['name' => 'memory_limit', 'value' => '256M'])]; }
    $free = @disk_free_space(Files::root());
    if ($free !== false && $free > 0 && $free < 200 * 1048576) { return ['warn', t('Only {size} are left on the server.', ['size' => File::size((int) $free)]), t('Delete what you do not need any more, or ask your host for more space.')]; }
    return ['good', t('Files of up to {size} can be stored.', ['size' => File::size(Uploads::largestFile())])];
}];
