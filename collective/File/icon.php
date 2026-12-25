<?php
namespace Collective;

/**
 * Returns the name of the icon for a type of files.
 *
 *     [File::icon('video/mp4'), File::icon('application/zip'), File::icon('strange')]  →  ['file-video', 'file-archive', 'file']
 */
return function (string $type): string {
    return match (true) {
        str_starts_with($type, 'image/') => 'file-image',
        str_starts_with($type, 'video/') => 'file-video',
        str_starts_with($type, 'audio/') => 'file-audio',
        str_contains($type, 'zip') && ! str_contains($type, 'epub') => 'file-archive',
        str_contains($type, 'sheet') || str_contains($type, 'excel') || str_contains($type, 'csv') => 'file-spreadsheet',
        str_starts_with($type, 'text/') || preg_match('/pdf|word|document|rtf|epub|presentation|powerpoint/', $type) => 'file-text',
        default => 'file',
    };
};
