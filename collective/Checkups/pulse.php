<?php
namespace Collective;

return ['title' => 'Work in the background', 'icon' => 'activity', 'order' => 5, 'do' => static function (): array {
    $last = (int) \Collective_Settings::get('jobs.last_run');
    $waiting = (int) Db::value('SELECT COUNT(*) FROM {job} WHERE run_after <= ?', [time() - 900]);
    if ($waiting > 20) { return ['warn', Text::count($waiting, 'One task has been waiting for a while.', '{n} tasks have been waiting for a while.') . ' ' . t('Set up the cron job; it takes two minutes.')]; }
    return $last && $last < time() - 7200 ? ['warn', t('Nothing has been done in the background since {time}. Set up the cron job; it takes two minutes.', ['time' => Time::date($last, t('j F, H:i'))])] : ['good', $last ? t('Last run: {time}', ['time' => Time::date($last, t('j F, H:i'))]) : t('Work is done while people use the network.')];
}];
