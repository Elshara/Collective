<?php
/* What the network says about its own files, with a small program instead of the real one

$root = sys_get_temp_dir() . '/collective-program-' . getmypid();
$put = function (array $files) use ($root) { foreach ($files as $name => $text) { @mkdir(dirname("$root/$name"), 0755, true); file_put_contents("$root/$name", $text); } };
$put(['collective/a.php' => 'a', 'collective/b.php' => 'b', 'runtime/c.php' => 'c', 'README.md' => 'read me']);
$files = array_map(fn ($text) => hash('sha256', $text), ['collective/a.php' => 'a', 'collective/b.php' => 'b', 'runtime/c.php' => 'c', 'README.md' => 'read me']);
$word = Checkups::get('files');
$say = fn (): array => array_slice($word->do($word, $files, $root), 0, 2);

$say()  →  ['good', 'All 4 files are there, and as they were published.']

// People may delete what is only there to be read:

unlink("$root/README.md");
$say()  →  ['good', 'All 4 files are there, and as they were published.']

$put(['collective/a.php' => 'my own']);
$say()  →  ['warn', 'One file is not as it was published: collective/a.php']

// What nobody has published may come from somebody who had no business here, so it is said first:

$put(['runtime/evil.php' => 'x']);
$say()  →  ['warn', 'One file does not belong to the program: runtime/evil.php']

unlink("$root/collective/b.php");
$say()  →  ['bad', 'One file has not arrived: collective/b.php']

// A program for FTP that takes files for texts changes the ends of their lines:

$put(['collective/a.php' => "a\r", 'collective/b.php' => "b\r", 'runtime/c.php' => "c\r"]);
$say()  →  ['warn', 'Nearly all files have been changed on the way.']

// The source code itself has no list, so nothing is said:

$word->do($word, [], $root)  →  null
foreach (['collective/a.php', 'collective/b.php', 'runtime/c.php', 'runtime/evil.php'] as $name) { unlink("$root/$name"); }
foreach (['collective', 'runtime', ''] as $name) { rmdir("$root/$name"); }
*/
