<?php
/**
 * Returns a function that puts together what a network gets: [version, file => contents]. The version has an addition that is
 * different for every state of the files, and collective/files.txt lists all of them with their check sums.
 */
return static function (): array {
    $root = dirname(__DIR__);
    $contents = [];
    foreach (require __DIR__ . '/files.php' as $file) { $contents[$file] = file_get_contents("$root/$file"); }
    $sums = array_map(static fn ($data) => hash('sha256', $data), $contents);
    $start = 'runtime/bootstrap.php';
    $version = '';
    $contents[$start] = preg_replace_callback("/(define\('COLLECTIVE_VERSION', ')([^']+)/", static function ($match) use ($sums, &$version) {
        $version = $match[2] . '+' . substr(hash('sha256', implode($sums)), 0, 8);
        return $match[1] . $version;
    }, $contents[$start], 1);
    $sums[$start] = hash('sha256', $contents[$start]);
    $listed = "# Collective $version\n";
    // What belongs to the owner may be changed
    foreach ($sums as $file => $sum) { if (! preg_match('~^(?:files|private)/~', $file)) { $listed .= "$sum  $file\n"; } }
    $contents['collective/files.txt'] = $listed;
    ksort($contents, SORT_STRING);
    return [$version, $contents];
};
