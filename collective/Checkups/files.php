<?php
namespace Collective;

return ['title' => 'Files of the program', 'icon' => 'folder-check', 'group' => 'host', 'order' => 1.5, 'before' => true, 'isSlow' => true, 'do' => static function (Word $word, ?array $files = null, string $root = NF_APP_BASE): ?array {
    $files ??= Package::files();
    if (! $files) { return null; } // the source code itself, which has no list
    ['missing' => $missing, 'changed' => $changed, 'extra' => $extra] = Package::compare($files, $root);
    $some = static fn (array $names) => implode(', ', array_slice($names, 0, 5)) . (count($names) > 5 ? ' …' : '');
    if ($missing) {
        return ['bad', Text::count(count($missing), 'One file has not arrived: {files}', '{n} files have not arrived: {files}', ['files' => $some($missing)]), t('Upload the program once more. It is safest as one ZIP file that you unpack in the file manager of your host.')];
    }
    if (count($changed) > count($files) / 2) {
        return ['warn', t('Nearly all files have been changed on the way.'), t('Programs for FTP do that if they take them for texts. Choose the way “binary” there, and upload everything once more.')];
    }
    if ($extra) {
        return ['warn', Text::count(count($extra), 'One file does not belong to the program: {files}', '{n} files do not belong to the program: {files}', ['files' => $some($extra)]), t('If you have not put them there yourself, delete them. They may be left over, or somebody else has brought them in.')];
    }
    if ($changed) {
        return ['warn', Text::count(count($changed), 'One file is not as it was published: {files}', '{n} files are not as they were published: {files}', ['files' => $some($changed)]), t('If you have not changed them yourself, upload them once more.')];
    }
    return ['good', t('All {n} files are there, and as they were published.', ['n' => Text::number(count($files))])];
}];
