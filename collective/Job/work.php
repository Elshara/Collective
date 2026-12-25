<?php
namespace Collective;

/**
 * Does the work of a job.
 *
 *     $post = make('post', [], ada());
 *     Job::work('act', ['action' => 'pin', 'things' => [$post->id], 'person' => ada()->id, 'values' => []]);
 *     $post->pinned  →  true
 *     Job::work('no such job', [])  →  throws
 */
return function (string $name, array $data): void {
    Jobs::get($name)->do($data);
};
