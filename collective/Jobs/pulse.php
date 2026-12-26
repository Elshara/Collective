<?php
namespace Collective;

/** What has to be done every few minutes: scheduled posts appear, counters are brought up to date. */
return ['title' => 'Regular work', 'every' => 300, 'do' => static function (array $data): void {
    foreach (Db::column('SELECT id FROM {idea} WHERE state = \'scheduled\' AND published <= ? ORDER BY published LIMIT 100', [time()]) as $id) {
        $idea = Idea::get((int) $id);
        $idea->state = 'public';
        $idea->active = time();
        $idea->save();
        $author = $idea->author();
        Happening::tell(Actions::get('publish'), $idea, $author ?? Person::guest(), [], 'schedule');
    }
}];
