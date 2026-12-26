<?php /* One e-mail in the morning */
$post = make('post', ['title' => 'Roses'], ada()); Action::run('like', $post, [], ben()); Db::exec('DELETE FROM {mail_queue}'); $day = intdiv(time(), 86400) * 86400;
Job::work('digest', ['now' => $day + 3 * 3600]);
(int) Db::value('SELECT COUNT(*) FROM {mail_queue}')  →  0
Job::work('digest', ['now' => $day + 9 * 3600]);
(int) Db::value('SELECT COUNT(*) FROM {mail_queue}')  →  1
Action::run('like', $post, [], cora()); Job::work('digest', ['now' => $day + 12 * 3600]);
(int) Db::value('SELECT COUNT(*) FROM {mail_queue}')  →  1
