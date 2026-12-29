<?php
// Sets up a network without contents, with its data in the data base of start.sh
define('NF_APP_BASE', $argv[1] ?? '/tmp/collective-bench/site');
shell_exec('find ' . NF_APP_BASE . '/files -mindepth 1 -not -name .gitkeep -delete; find ' . NF_APP_BASE . '/private -mindepth 2 -delete; rm -f ' . NF_APP_BASE . '/private/config.php');
require NF_APP_BASE . '/runtime/bootstrap.php';
require NF_APP_BASE . '/collective/start.php';
$db = ['data' => 'mysql', 'host' => '127.0.0.1:33306', 'database' => 'site', 'user' => 'site', 'secret' => 'sitepw', 'prefix' => 'bench_'];
[$settings, $problem] = Collective\Database::try(Collective\Databases::get('mysql'), $db);
if ($problem) die("DB: {$problem->getMessage()}\n");
Collective\Db::with($settings, fn () => Collective_Schema::drop());
$start = microtime(true);
$problems = Collective\Install::run($db + ['name' => 'Garden Friends', 'owner' => 'Olivia Owner', 'email' => 'owner@example.com', 'password' => 'correct horse', 'time_zone' => 'Europe/Berlin', 'language' => 'en', 'formats' => 'all'], 'http://localhost:8084', fn ($step) => print("  $step\n"));
if (! $problems) { Collective\Setting::set('description', 'People who love gardens, balconies and wild flowers'); Collective\Setting::set('privacy', 'everyone'); Collective_Config::save(['mail' => ['transport' => 'log']]); }
printf("%s in %.2fs\n", $problems ? json_encode($problems) : 'installed', microtime(true) - $start);
shell_exec('chown -R www-data:www-data ' . NF_APP_BASE . '/private ' . NF_APP_BASE . '/files');
