<?php
namespace Collective;

/**
 * Plans the work that has to be done again and again: each word in Jobs/ with the fact "every" (seconds) when its time
 * has come.
 *
 *     Db::exec('DELETE FROM {job}'); Settings::forget(); \Collective_Settings::set('every.pulse', null);
 *     Job::plan();
 *     Job::planned('pulse')  →  true
 *     Db::exec('DELETE FROM {job}'); Job::plan();
 *     Job::planned('pulse')  →  false
 */
return function (): void {
    foreach (Jobs::all() as $name => $word) {
        if (! $word->every || (int) \Collective_Settings::get("every.$name") > time() - (int) $word->every) { continue; }
        \Collective_Settings::set("every.$name", (string) time());
        if (! Job::planned($name)) { Job::add($name); }
    }
};
