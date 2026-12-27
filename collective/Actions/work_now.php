<?php
namespace Collective;

return ['title' => 'Do the work now', 'said' => 'Done', 'icon' => 'activity', 'isFinal' => true, 'group' => 'network', 'on' => 'nothing', 'who' => ['administrator'], 'inner' => true, 'isNetwork' => true,
    'do' => static function (mixed $nothing, array $values, Person $person, Outcome $outcome): void { \Collective_Jobs::run(15, true); $left = (int) Db::value('SELECT COUNT(*) FROM {job} WHERE run_after <= ?', [time()]); $outcome->message = $left ? Text::count($left, 'One task is left.', '{n} tasks are left.') : t('Everything is done.'); $outcome->go = '/manage/system'; }];
