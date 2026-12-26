<?php
namespace Collective;

/**
 * Puts files into the folder of an import. $files: [path, name]. Several files become one archive, and what is in a ZIP
 * among them is put next to the others, because some places give out their archives in several parts.
 *
 *     $import = make('import')->bring([[file_called('# A', 'a.md')->path, 'a.md'], [archive(['b.md' => '# B', 'c/d.md' => '# D'])->path, 'part-2.zip']]);
 *     $import->open()->names()  →  ['a.md', 'b.md', 'c/d.md']
 *     [make('import')->bring([[file_called('# A', 'a.md')->path, 'a.md']])->open()->names(), $import->called]  →  [['a.md'], 'a.md …']
 */
return function (Import $import, array $files): Import {
    if (! $import->stage) { $import->clear(); } // a network that was here before may have left something under the same number
    $folder = $import->folder();
    $import->archive = $import->places = null;
    if (count($files) === 1) {
        [$path, $name] = reset($files);
        if (! @rename($path, "$folder/source") && ! @copy($path, "$folder/source")) { throw new Problem(t('There is not enough space on the server.')); }
        @chmod("$folder/source", 0600);
        $import->called = $name;
        return $import;
    }
    $parts = [];
    foreach ($files as [$path, $name]) {
        $one = new Archive($path, $name);
        if (! in_array(Archive::type($path), ['zip', 'gz', 'tar'], true) || preg_match('/\.(docx|xlsx|pptx|odt|ods|odp|epub|json\.gz)$/i', $name)) { $parts[$name] ??= ['path' => $path]; continue; }
        foreach ($one->names() as $inner) { $parts[$inner] ??= (static function () use ($one, $inner) { yield from $one->parts($inner); })(); }
    }
    $out = fopen("$folder/source", 'wb');
    foreach (Archive::pack($parts) as $piece) { if (fwrite($out, $piece) !== strlen($piece)) { throw new Problem(t('There is not enough space on the server.')); } }
    fclose($out);
    $import->called = reset($files)[1] . ' …';
    return $import;
};
