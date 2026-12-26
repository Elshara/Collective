<?php
namespace Collective;

return ['title' => 'Work in the background', 'icon' => 'activity', 'order' => 14, 'do' => static function (): array {
    $last = (int) \Collective_Settings::get('jobs.last_run');
    $waiting = (int) Db::value('SELECT COUNT(*) FROM {job} WHERE run_after <= ?', [time() - 900]);
    if ($waiting > 20) { return ['warn', Text::count($waiting, 'One task has been waiting for a while.', '{n} tasks have been waiting for a while.'), Host::says('cron')]; }
    if ($last && $last < time() - 7200) { return ['warn', t('Nothing has been done in the background since {time}.', ['time' => Time::date($last, t('j F, H:i'))]), Host::says('cron')]; }
    return ['good', (int) \Collective_Settings::get('jobs.last_cron') > time() - 86400 ? t('The host starts it regularly.') : t('It is done while people use the network.')];
}];
