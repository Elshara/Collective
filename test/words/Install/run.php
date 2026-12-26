<?php /* Sets up a whole network in a folder of its own, and goes back to the network of the tests afterwards. */
putenv('COLLECTIVE_CONFIG=' . ($folder = $GLOBALS['directory'] . '/run' . bin2hex(random_bytes(3))) . '/config.php'); Config::reload();
Db::disconnect(); Settings::forget(); \Collective_Settings::forget(); Idea::forget();
$answers = ['name' => 'Garden Friends', 'owner' => 'Ada Lovelace', 'email' => 'ada@example.com', 'password' => 'violets and roses', 'look' => 'berry', 'time_zone' => 'Europe/Rome'];
$told = [];
$tell = function (string $step) use (&$told): void { $told[] = $step; };
Install::run(['name' => ''] + $answers, 'https://garden.example')  →  ['name' => 'This is needed.']
Install::run(['password' => 'short', 'email' => 'ada'] + $answers, 'https://garden.example')  →  ['email' => 'Please enter an e-mail address like ada@example.com.', 'password' => 'The password needs at least 8 characters.']
array_keys(Install::run($answers, 'garden.example/folder'))  →  ['url']
array_keys(Install::run(['data' => 'mysql', 'host' => '127.0.0.1:1', 'database' => 'x', 'user' => 'x'] + $answers, 'https://garden.example'))  →  ['host']
array_keys(Install::run(['data' => 'mysql'] + $answers, 'https://garden.example'))  →  ['database', 'user']
Config::installed()  →  false
Install::run($answers, 'https://Garden.example/', $tell)  →  []
$told  →  ['Looking at the place for the data', 'Making the tables', 'Making your account and the first pages', 'Finding out what this host can do']
[Config::installed(), Config::get('url'), Config::get('started'), Config::get('db.dsn')]  →  [true, 'https://garden.example', false, 'sqlite:network.sqlite']
[(bool) glob("$folder/data-*/network.sqlite"), glob("$folder/data-*/try-*"), is_file("$folder/install-code.php")]  →  [true, [], false]
[Setting::get('name'), Setting::get('owner'), Setting::get('time_zone'), Setting::get('look')['theme'], \Collective_Settings::isClassic()]  →  ['Garden Friends', 'adalovelace', 'Europe/Rome', 'berry', false]
(bool) Account::open('ada@example.com', 'violets and roses')  →  true
Checkup::last()['data'][0]  →  'good'
Install::run($answers, 'https://garden.example')  →  ['' => 'There is a network here already.']
/* An installation that was interrupted begins again with an empty network */
Config::save(['installed' => false, 'started' => true]);
Install::run(['name' => 'Second attempt'] + $answers, 'https://garden.example')  →  []
[(string) Setting::get('name'), (int) Db::value('SELECT COUNT(*) FROM {account}')]  →  ['Second attempt', 1]
/* A database with a finished network is not touched */
Config::save(['installed' => false, 'started' => false]);
array_keys(Install::run($answers, 'https://garden.example'))  →  ['prefix']
(int) Db::value('SELECT COUNT(*) FROM {account}')  →  1
/* The database of the host */
$dsn = (string) getenv('TEST_DSN');
$server = preg_match('/host=([^;]+);port=(\d+);dbname=([^;]+)/', $dsn, $match) ? ['data' => 'mysql', 'host' => "$match[1]:$match[2]", 'database' => $match[3], 'user' => (string) getenv('TEST_USER'), 'secret' => (string) getenv('TEST_PASSWORD'), 'prefix' => 'install' . (getenv('TEST_PREFIX') ?: '_')] : null;
$server ? array_keys(Install::run(['secret' => 'wrong'] + $server + $answers, 'https://garden.example')) : ['user']  →  ['user']
$server ? Install::run($server + $answers, 'https://garden.example') : []  →  []
$server ? [Config::installed(), Db::isMysql(), Database::size() > 0] : [true, true, true]  →  [true, true, true]
if ($server) { Schema::drop(); }
putenv('COLLECTIVE_CONFIG=' . $GLOBALS['directory'] . '/config.php'); Db::disconnect(); \fresh_network(); Person::forgetRoles();
