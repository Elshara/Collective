<?php
/**
 * Uses a whole network as its members do: sign up, post, upload, comment, moderate, manage …
 *
 *   php test/site/run.php
 *       makes a temporary network with SQLite and PHP's own web server, and removes it afterwards
 *
 *   php test/site/run.php --url=https://network.example --owner=E-MAIL --password=PASSWORD
 *       uses a network that is installed already. It must be a test network: the test adds members and content
 *
 *   --only=forum,photos   runs only these parts (and those they need)
 *   --keep                keeps the temporary network running until Enter is pressed
 */
if (PHP_SAPI !== 'cli') { exit; }
error_reporting(E_ALL);
require __DIR__ . '/Visitor.php';
require __DIR__ . '/scenario.php';

$options = getopt('', array('url:', 'owner:', 'password:', 'only:', 'keep'));
if (isset($options['url'])) {
    $network = array('url' => rtrim($options['url'], '/'), 'email' => $options['owner'] ?? '', 'password' => $options['password'] ?? '');
} else {
    require __DIR__ . '/TemporaryNetwork.php';
    $temporary = new TemporaryNetwork();
    $network = $temporary->start();
}

$scenario = new Scenario($network['url'], $network['email'], $network['password']);
$failures = $scenario->run(isset($options['only']) ? explode(',', $options['only']) : null);
if (isset($temporary)) {
    foreach ($temporary->problems() as $problem) { $failures++; echo "LOG    $problem\n"; }
    if (isset($options['keep'])) { echo "The network is running at $network[url]. Press Enter to end it.\n"; fgets(STDIN); }
}
echo $failures ? "\n$failures FAILED\n" : "\nAll passed\n";
exit($failures ? 1 : 0);
