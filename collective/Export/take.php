<?php
namespace Collective;

/**
 * Takes a file of this network along, and returns its name in the package; null if it does not exist (any more). With
 * a width, pictures are taken in a smaller copy.
 *
 *     $file = File::add(picture(), 'red rose.png', ada()); [, , , $token, $name] = explode('/', $file['url']);
 *     $export = make('export', ['options' => ['files' => true]], ada());
 *     [$export->take($token, $name), $export->take($token, $name), $export->take(str_repeat('a', 24), 'x.png')]  →  ['files/' . $name, 'files/' . $name, null]
 */
return function (Export $export, string $token, string $name, int $width = 0): ?string {
    if (isset($export->taken["$token/$name"])) { return $export->taken["$token/$name"] ?: null; }
    $path = Files::path($token, $name);
    if (! is_file($path)) { $export->taken["$token/$name"] = ''; return null; }
    $given = $name;
    if ($width && ($small = Images::copyFor($path, ['width' => $width, 'plain' => 1]))) { $path = $small; }
    [$stem, $ending] = [pathinfo($name, PATHINFO_FILENAME), pathinfo($name, PATHINFO_EXTENSION)];
    $export->names ??= array_flip($export->taken);
    for ($n = 1; isset($export->names[$as = 'files/' . ($n > 1 ? "$stem-$n" : $stem) . ".$ending"]); $n++) { }
    $export->names[$as] = true;
    $export->taken["$token/$given"] = $as;
    $export->append('taken', "$token/$given\t$as\t$path\n");
    $counts = (array) $export->counts;
    $counts['files'] = ($counts['files'] ?? 0) + 1;
    $export->counts = $counts;
    return $as;
};
