<?php
namespace Collective;

/**
 * Closes the package: packs the files that have grown, notes the pictures and files that are taken along, and writes the
 * list at the end. The size is known then, although the files are still in their old places.
 *
 *     $post = make('post', ['title' => 'Roses', 'text' => '<p>Red</p>'], ada());
 *     $export = Export::begin(ada(), ['what' => 'mine'], 'archive')->work(5);
 *     $archive = new Archive($export->written(), 'x.zip');
 *     [in_array('collective.json', $archive->names(), true), in_array('posts.html', $archive->names(), true), str_contains($archive->text('posts.html'), 'Red')]  →  [true, true, true]
 */
return function (Export $export, float $end): bool {
    $grows = array_diff_key((array) $export->grows, ['' => 0]);
    $folder = $export->folder();
    foreach ($export->handles as $handle) { fflush($handle); }
    if (isset($export->grows[''])) { $export->size = filesize("$folder/" . $export->grows['']); return true; }
    $export->at ??= 0;
    $names = array_values(array_filter(array_keys($grows), static fn ($name) => $name[0] !== '.'));
    $taken = is_file("$folder/taken") ? file("$folder/taken", FILE_IGNORE_NEW_LINES) : [];
    for (; $export->at < count($names) + count($taken); ) {
        if ($export->at < count($names)) {
            $name = $names[$export->at];
            $path = "$folder/$grows[$name]";
            if (filesize($path) < 8000000) { $export->put($name, (string) file_get_contents($path)); }
            else {
                // Too large for the memory: it is packed piece by piece into a file of its own first
                [$from, $to] = [fopen($path, 'rb'), fopen("$path.z", 'wb')];
                $deflate = deflate_init(ZLIB_ENCODING_RAW);
                while (! feof($from)) { fwrite($to, deflate_add($deflate, (string) fread($from, 1048576), ZLIB_NO_FLUSH)); }
                if (fwrite($to, deflate_add($deflate, '', ZLIB_FINISH)) === false) { throw new Problem(t('There is not enough space on the server.')); }
                fclose($from); fclose($to); clearstatcache();
                $export->enter($name, (int) $export->began, 8, hexdec(hash_file('crc32b', $path)), filesize("$path.z"), filesize($path));
                $from = fopen("$path.z", 'rb');
                while (! feof($from)) { $export->append('parcel', (string) fread($from, 1048576)); }
                fclose($from); unlink("$path.z");
            }
        } else {
            [, $name, $path] = explode("\t", $taken[$export->at - count($names)], 3);
            if (is_file($path)) { $size = (int) filesize($path); $export->enter($name, (int) filemtime($path), 0, hexdec(hash_file('crc32b', $path)), $size, $size, $path); }
        }
        $export->at++;
        if (microtime(true) > $end && $export->at < count($names) + count($taken)) { return false; }
    }
    if (isset($export->handles['list'])) { fflush($export->handles['list']); }
    $sizes = (array) $export->sizes;
    $at = $sizes['parcel'] + ($sizes['outside'] ?? 0);
    $export->append('parcel', (string) file_get_contents("$folder/list"));
    $export->append('parcel', Archive::ending($sizes['count'], $sizes['list'], $at));
    $export->size = $export->sizes['parcel'] + ($sizes['outside'] ?? 0);
    foreach ($export->handles as $handle) { fclose($handle); }
    $export->handles = [];
    foreach ([...array_values($grows), 'list', 'ids', 'taken'] as $name) { @unlink("$folder/$name"); }
    return true;
};
