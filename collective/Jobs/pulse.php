<?php
namespace Collective;

/** What has to be done every few minutes: scheduled posts appear, counters are brought up to date. */
return ['title' => 'Regular work', 'every' => 300, 'do' => static function (array $data): void {
    foreach (Db::column('SELECT id FROM {thing} WHERE state = \'scheduled\' AND published <= ? ORDER BY published LIMIT 100', [time()]) as $id) {
        $thing = Thing::get((int) $id);
        $thing->state = 'public';
        $thing->active = time();
        $thing->save();
        $author = $thing->author();
        Happening::tell(Actions::get('publish'), $thing, $author ?? Person::guest(), [], 'schedule');
    }
}];
