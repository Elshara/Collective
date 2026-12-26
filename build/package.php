<?php
/**
 * Makes the ZIP file that people upload to their host, with only what a network needs:
 *
 *   php build/package.php [collective.zip]
 *
 * With a folder instead of a ZIP file, the files are copied there. The same source code always gives the same ZIP file, so
 * that anybody can check from what a package has been made. All files get the date of the last commit (or that in
 * SOURCE_DATE_EPOCH): the cache of PHP notices new files only by their date.
 *
 * The version gets an addition that is different for every state of the files, so that a network notices any new package.
 * collective/files.txt is the list of all files with their check sums; see runtime/Collective/Package.php.
 */
$root = dirname(__DIR__);
$target = $argv[1] ?? "$root/build/collective.zip";
$files = require __DIR__ . '/files.php';

$contents = [];
foreach ($files as $file) { $contents[$file] = file_get_contents("$root/$file"); }
$sums = array_map(static fn ($data) => hash('sha256', $data), $contents);
$start = 'runtime/bootstrap.php';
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

if (! str_ends_with($target, '.zip')) {
    foreach ($contents as $file => $data) {
        if (! is_dir(dirname("$target/$file"))) { mkdir(dirname("$target/$file"), 0755, true); }
        file_put_contents("$target/$file", $data);
    }
    echo count($contents), " files of version $version in $target\n";
    exit;
}

$zip = $list = '';
$made = (int) (getenv('SOURCE_DATE_EPOCH') ?: shell_exec('git -C ' . escapeshellarg($root) . ' log -1 --format=%ct 2>/dev/null') ?: time());
[$year, $month, $day, $hour, $minute, $second] = array_map('intval', explode(' ', gmdate('Y n j G i s', $made)));
$time = ($hour << 11) | ($minute << 5) | intdiv($second, 2);
$date = (($year - 1980) << 9) | ($month << 5) | $day;
foreach ($contents as $file => $data) {
    $packed = gzdeflate($data, 9);
    $isPacked = strlen($packed) < strlen($data);
    $head = pack('vvvvvVVVvv', 20, 0x0800, $isPacked ? 8 : 0, $time, $date, crc32($data), strlen($isPacked ? $packed : $data), strlen($data), strlen($file), 0);
    $list .= "PK\x01\x02" . pack('v', 0x0314) . $head . pack('vvvVV', 0, 0, 0, 0100644 << 16, strlen($zip)) . $file;
    $zip .= "PK\x03\x04" . $head . $file . ($isPacked ? $packed : $data);
}
$zip .= $list . "PK\x05\x06" . pack('vvvvVVv', 0, 0, count($contents), count($contents), strlen($list), strlen($zip), 0);
file_put_contents($target, $zip);
printf("%s: version %s, %d files, %.1f MB, SHA-256 %s\n", $target, $version, count($contents), strlen($zip) / 1048576, hash('sha256', $zip));
