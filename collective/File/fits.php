<?php
namespace Collective;

/**
 * Returns whether a file is of a type that a field accepts.
 *
 *     File::fits(['type' => 'image/png', 'name' => 'a.png'], 'image')  →  true
 *     File::fits(['type' => 'application/pdf', 'name' => 'a.pdf'], 'image,video')  →  false
 *     File::fits(['type' => 'application/pdf', 'name' => 'a.pdf'], '.pdf')  →  true
 *     File::fits(['type' => 'application/pdf', 'name' => 'a.pdf'], '')  →  true
 */
return function (array $file, string $accept): bool {
    $wanted = array_filter(array_map('trim', explode(',', $accept)));
    if (! $wanted) { return true; }
    foreach ($wanted as $type) {
        if ($type[0] === '.' ? str_ends_with(strtolower($file['name'] ?? ''), strtolower($type)) : str_starts_with($file['type'] ?? '', rtrim($type, '*'))) { return true; }
    }
    return false;
};
