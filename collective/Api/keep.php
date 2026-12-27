<?php
namespace Collective;

/**
 * Keeps files that a program sends to /api/files, and returns their numbers. Actions take these where they ask for files. A
 * file can come as in a form, or alone, with its name in the address: POST /api/files?name=rose.jpg.
 *
 *     Person::current(ada()); $page = Page::find('/api');
 *     $files = Api::keep($page, file_get_contents(picture()), 'rose.png')['files'];
 *     [$files[0]['name'], $files[0]['type'], File::own($files[0]['id']) !== null]  →  ['rose.png', 'image/png', true]
 *     Action::run('publish', null, ['kind' => 'photo', 'image' => $files[0]['id']])->isGood()  →  true
 *     Api::keep($page, '', 'rose.png')  →  throws
 *     Pass::current(Pass::opened(Pass::make(ada(), 'Reader')));
 *     Api::keep($page, 'x', 'rose.png')  →  throws
 */
return function (Page $page, ?string $body = null, string $name = ''): array {
    if (Pass::current()?->can === 'read') { throw new Problem(t('This key may only read.'), '', 403); }
    $person = Person::current();
    if (! $person->may('add_file')) { throw new Problem(t('You are not allowed to do this.'), '', 403); }
    $files = [];
    foreach ($_FILES as $sent) {
        foreach ((array) $sent['name'] as $n => $title) {
            $path = ((array) $sent['tmp_name'])[$n];
            if (((array) $sent['error'])[$n] === UPLOAD_ERR_NO_FILE) { continue; }
            if (((array) $sent['error'])[$n] !== UPLOAD_ERR_OK || ! is_uploaded_file($path)) { throw new Problem(t('The file “{name}” did not arrive completely. Please try again.', ['name' => $title]), '', 413); }
            $files[] = File::take(['name' => $title, 'tmp_name' => $path], $person);
        }
    }
    if (! $files) {
        $path = tempnam(Files::temporaryDirectory(), 'sent');
        try {
            $most = \Collective_Uploads::largestFile();
            $size = $body !== null ? file_put_contents($path, $body) : file_put_contents($path, fopen('php://input', 'rb'));
            if (! $size) { throw new Problem(t('No file has arrived.')); }
            if ($size > $most) { throw new Problem(t('This file is too large.'), '', 413); }
            $files[] = File::add($path, basename($name ?: (is_string($_GET['name'] ?? null) ? $_GET['name'] : '') ?: 'file'), $person);
        } finally { @unlink($path); }
    }
    return ['ok' => true, 'message' => t('The file has arrived.'), 'files' => array_map(static fn ($file) => ['id' => $file['id'], 'name' => $file['name'], 'type' => $file['type'], 'url' => Request::origin() . $file['url']], $files)];
};
