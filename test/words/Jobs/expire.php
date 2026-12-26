<?php /* A story after a day, and somebody who was suspended for a week */
$story = make('story', ['published' => time() - 90000, 'ends' => time() - 3600], ada()); Job::work('expire', []);
[ada()->sees(Thing::get($story->id)), ben()->sees(Thing::get($story->id))]  →  [true, false]
Action::run('suspend', ben(), ['why' => 'x', 'until' => date('c', time() + 600)], cora()); Job::work('expire', []);
ben()->state  →  'hidden'
Job::work('expire', ['now' => time() + 700]);
ben()->state  →  'public'
