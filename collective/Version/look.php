<?php
namespace Collective;

/**
 * Looks for a new version, and gets it or tells the owner, as the setting "updates" says. Called by a job every few minutes.
 *
 *     Version::look()  →  false
 */
return function (?int $now = null): bool {
    $now ??= time();
    $how = Setting::get('updates');
    [$source, $state] = Fetch::origin(NF_APP_BASE);
    if ($how === 'off' || $source === '') { return false; }
    // Whoever wants to decide is asked once a day at most
    if ($how === 'ask' && (int) \Collective_Settings::get('updates.asked', 0) > $now - 86400) { return false; }
    \Collective_Settings::set('updates.asked', $now);
    $owner = Idea::called('person', (string) Setting::get('owner'));
    if ($how === 'ask') {
        $newest = Fetch::newest($source);
        if ($newest === '' || $newest === $state || $newest === \Collective_Settings::get('updates.told')) { return false; }
        \Collective_Settings::set('updates.told', $newest);
        if ($owner instanceof Person) { Notice::send($owner, 'updated', null, null, ['message' => t('There is a new version of the program. You can get it with one click.'), 'address' => '/manage/system#version']); }
        return true;
    }
    $what = Version::update();
    if (! $what) { return false; }
    if ($owner instanceof Person) { Notice::send($owner, 'updated', null, null, ['message' => $what['news'] ? t('New on your network: {news}', ['news' => implode(' ', array_slice($what['news'], 0, 3))]) : t('Your network has a new version, with small corrections.'), 'address' => '/manage/news']); }
    return true;
};
