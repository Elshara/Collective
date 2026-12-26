<?php
/**
 * Prints what the server tells the editor about its tools, and answers for test/editor.js: "tools" gives the list, "try" what
 * the tools say about themselves, "ask <address> <file>" the answer of a page to what has been sent (JSON in the file).
 *
 *     php test/tools.php tools
 */
namespace Collective;

require __DIR__ . '/network.php';
require dirname(__DIR__) . '/collective/start.php';
require __DIR__ . '/makers.php';
fresh_network();
clear();
Person::current(olivia());
$what = $argv[1] ?? 'tools';
if ($what === 'tools') { echo json_encode(['groups' => Tool::groups(), 'tools' => Tool::list()], 320); }
if ($what === 'try') { echo json_encode(array_filter(array_map(static fn ($tool) => $tool->try, Tools::all())), 320); }
if ($what === 'ask') {
    $_POST = json_decode(file_get_contents($argv[3]), true);
    $_SERVER['REQUEST_METHOD'] = 'POST';
    [, , $name, $rest] = explode('/', $argv[2]) + [3 => null];
    $page = Page::find($argv[2]);
    try { $made = ($page->word->show)($page); echo is_array($made) ? json_encode($made, 320) : (string) $made; } catch (Problem $problem) { echo json_encode(['error' => $problem->getMessage()]); }
}
