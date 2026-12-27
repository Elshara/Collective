<?php
/** Runs a piece of code in an empty network in the memory, with ada(), ben(), cora(), olivia() and make(): php test/bench/try.php 'echo make("post", ["title" => "Roses"], ada())->url();' */
error_reporting(E_ALL);
require dirname(__DIR__) . '/network.php';
require dirname(__DIR__, 2) . '/collective/start.php';
require dirname(__DIR__) . '/makers.php';
fresh_network();
Collective\clear();
eval('namespace Collective; ' . (is_file($argv[1]) ? preg_replace('/^<\?php/', '', file_get_contents($argv[1])) : $argv[1]));
echo "\n";
