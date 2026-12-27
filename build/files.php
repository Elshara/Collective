<?php
/**
 * Returns the files that a network needs, relative to the folder of the program: everything of collective/, and of runtime/
 * only what collective/ uses. The edition of 2008 is not among them, and neither is .htaccess: hosts keep the choice of the
 * PHP version in that file, so the installation adds its rules to it instead of replacing it.
 */
return (static function (): array {
    $root = dirname(__DIR__);
    $files = ['index.php', 'install.php', 'cron.php', 'collective.php', 'README.md', 'CHANGELOG.md', 'runtime/bootstrap.php', 'files/.gitkeep', 'private/.htaccess', 'private/index.html'];
    foreach (['collective', 'docs'] as $folder) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/$folder", FilesystemIterator::SKIP_DOTS)) as $file) { if ($file->getExtension() !== 'webp') { $files[] = substr((string) $file, strlen($root) + 1); } }
    }
    // The classes of the runtime that are used, and those that they use in turn. What belongs to 2008 is only named there.
    $of2008 = ['Content', 'ContentQuery', 'Routes', 'Seo', 'Sitemap', 'IndexNow', 'Installer'];
    $code = implode("\n", array_map(static fn ($file) => str_ends_with($file, '.php') ? file_get_contents("$root/$file") : '', $files));
    $needed = $new = [];
    foreach (glob("$root/runtime/Collective/*.php") as $path) {
        $name = basename($path, '.php');
        if (! in_array($name, $of2008, true) && preg_match("/\\b(?:Collective_|(?<![\\w>:\$])\\\\?)$name(?:::|\\()/", $code)) { $new[$name] = $name; }
    }
    while ($new) {
        $name = array_shift($new);
        $needed[$name] = "runtime/Collective/$name.php";
        preg_match_all('/Collective_([A-Z]\w*)/', file_get_contents("$root/$needed[$name]"), $match);
        foreach ($match[1] as $other) { if (! isset($needed[$other]) && ! in_array($other, $of2008, true) && is_file("$root/runtime/Collective/$other.php")) { $new[$other] = $other; } }
    }
    $files = array_merge($files, array_values($needed));
    sort($files);
    return array_values(array_filter(array_unique($files), static fn ($file) => is_file("$root/$file")));
})();
