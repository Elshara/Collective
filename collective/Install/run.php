<?php
namespace Collective;

/**
 * Sets up the network with the answers that somebody has given, and tells each step to a function. Returns what is wrong,
 * by field, or [] if the network is there now.
 *
 *     Install::run(['name' => 'Gardeners'], 'https://garden.example')  →  ['' => 'There is a network here already.']
 */
return function (array $sent, string $address, ?\Closure $tell = null): array {
    $tell ??= static function (string $step): void { };
    if (Config::installed()) { return ['' => t('There is a network here already.')]; }
    if (($problem = Install::begin()) !== '') { return ['' => $problem]; }
    $address = strtolower(rtrim(trim($address), '/'));
    if (! preg_match('@^https?://[a-z0-9.:\[\]_-]+$@D', $address)) { return ['url' => t('Please enter the address of the website, such as https://example.com, without a folder.')]; }
    $places = Install::places();
    if (! $places) { return ['' => Databases::get('mysql')->works()]; }

    $isOriginal = Install::isOriginal();
    [$values, $problems] = Form::read(Install::fields($places, false, $isOriginal), $sent);
    if (! isset($problems['password'])) { try { Account::check((string) $values['password'], (string) $values['email']); } catch (Problem $problem) { $problems['password'] = $problem->getMessage(); } }
    if ($problems) { return $problems; }

    $tell(t('Looking at the place for the data'));
    $place = $places[$values['data'] ?? ''] ?? reset($places);
    [$database, $problem] = Database::try($place['kind'], $place['values'] ?? $values);
    if ($problem) { return [$problem->field => $problem->getMessage()]; }
    $wasInterrupted = Config::get('started') === true && Config::get('db.dsn') === $database['dsn'] && Config::get('db.prefix') === $database['prefix'];
    if (! $wasInterrupted && Database::isUsed($database)) { return ['prefix' => t('There is a network in this database already. To keep both, let the names of the tables begin with something else.')]; }

    $tell(t('Making the tables'));
    Config::save(['installed' => false, 'started' => true, 'db' => $database, 'url' => $address]);
    Db::connect($database);
    if (! Db::lock('install', 0)) { return ['' => t('Somebody is setting up the network at this very moment.')]; }
    if ($wasInterrupted) { Schema::drop(); }
    Schema::install();
    \Collective_Settings::forget();
    Package::keep();
    foreach (['app.id' => 'n' . bin2hex(random_bytes(6)), 'app.created' => time(), 'code.version' => COLLECTIVE_VERSION . '/' . Schema::VERSION] as $name => $value) { \Collective_Settings::set($name, $value); }

    $tell(t('Making your account and the first pages'));
    try { $isOriginal ? Install::original($values) : Network::found($values); }
    catch (Problem $problem) { return [['title' => 'owner'][$problem->field] ?? $problem->field => $problem->getMessage()]; }
    Config::save(['installed' => true, 'started' => false]);
    if (is_file(Install::codePath())) { unlink(Install::codePath()); }

    // The network is there now. If the server cannot be asked, that is for later
    $tell(t('Finding out what this host can do'));
    try {
        if (PHP_SAPI !== 'cli') { \Collective_Jobs::testLoopback(); }
        if (! $isOriginal) { Checkup::watch(); }
    } catch (\Throwable $e) { Errors::log($e); }
    Db::unlock('install');
    return [];
};
