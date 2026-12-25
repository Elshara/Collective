<?php
namespace Collective;

/**
 * Looks at a file before it is kept. The checks are in Checks/; each returns notes about what it has found. Returns
 * "problem" (why the file cannot be accepted, or null), "state" ("checked" or "waiting"), notes and the hash.
 *
 *     File::check(picture(), 'roses.png', ada())['problem']  →  null
 *     is_string(File::check(empty_file(), 'roses.png', ada())['problem'])  →  true
 */
return function (string $path, string $name, Person $person): array {
    $report = ['problem' => null, 'state' => 'checked', 'notes' => [], 'hash' => hash_file('sha256', $path) ?: ''];
    foreach (Checks::all() as $id => $check) {
        $found = $check->do($path, $name, $person, $report);
        if (! $found) { continue; }
        $report = array_merge($report, array_diff_key($found, ['note' => 1]));
        if (isset($found['note'])) { $report['notes'][$id] = $found['note']; }
        if ($report['problem']) { $report['notes'][$id] = $report['problem']; break; }
    }
    return $report;
};
