<?php
namespace Collective;

/** The texts of the scripts in one language. The scripts name them in English, as everything else does. */
return ['title' => 'Texts for scripts', 'isData' => true, 'opens' => true, 'starts' => false, 'keep' => 86400, 'show' => static function (Page $page): object {
    $used = [];
    foreach (array_merge(glob(ROOT . '/Scripts/*.js'), glob(ROOT . '/Scripts/*/*.js')) as $file) { if (preg_match_all('/\bt\(\'((?:[^\'\\\\]|\\\\.)+)\'/', (string) file_get_contents($file), $match)) { foreach ($match[1] as $text) { $used[stripslashes($text)] = true; } } }
    foreach (Tools::all() as $tool) { $used[(string) $tool->title] = true; }
    $before = Text::language();
    Text::language((string) ($page->rest[0] ?? ''));
    $texts = array_intersect_key(Text::translations(), $used);
    Text::language($before);
    return (object) array_filter($texts, 'is_string');
}];
