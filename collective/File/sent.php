<?php
namespace Collective;

/**
 * Returns the files that a form without JavaScript has sent for a field: list of name and tmp_name. (With JavaScript,
 * files are uploaded as soon as they are chosen, and the form contains only their numbers.) With $isOver they are taken for good:
 * nothing else gets them again.
 *
 *     $_FILES = ['upload_files' => ['name' => ['a.png', ''], 'tmp_name' => ['/tmp/x', ''], 'error' => [0, 4], 'size' => [5, 0]]];
 *     File::sent('files')  →  [['name' => 'a.png', 'tmp_name' => '/tmp/x']]
 *     File::sent('cover')  →  []
 *     [count(File::sent('files', true)), File::sent('files')]  →  [1, []]
 *     $_FILES = ['upload_cover' => ['name' => ['large.mov'], 'tmp_name' => [''], 'error' => [1], 'size' => [0]]];
 *     File::sent('cover')  →  throws
 */
return function (string $name, bool $isOver = false): array {
    $key = 'upload_' . trim(preg_replace('/\W+/', '_', $name), '_');
    $sent = $_FILES[$key] ?? null;
    if ($isOver) { unset($_FILES[$key]); }
    $entries = [];
    foreach (is_array($sent['name'] ?? null) ? $sent['name'] : [] as $n => $file) {
        $error = $sent['error'][$n] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_NO_FILE) { continue; }
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) { throw new Problem(t('The file “{name}” is too large. {most} MB are possible.', ['name' => $file, 'most' => intdiv(Uploads::largestRequest(), 1048576)]), $name); }
        if ($error !== UPLOAD_ERR_OK) { throw new Problem(t('The file “{name}” did not arrive completely. Please try again.', ['name' => $file]), $name); }
        if (PHP_SAPI !== 'cli' && ! is_uploaded_file($sent['tmp_name'][$n])) { continue; }
        $entries[] = ['name' => (string) $file, 'tmp_name' => $sent['tmp_name'][$n]];
    }
    return $entries;
};
