<?php /* Deleted ideas stay for 30 days */
$post = make('post', [], ada()); Action::run('delete', $post, [], ada()); Job::work('clean', []);
Idea::get($post->id) !== null  →  true
Job::work('clean', ['now' => time() + 31 * 86400]);
Idea::get($post->id)  →  null
