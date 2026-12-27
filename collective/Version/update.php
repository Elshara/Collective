<?php
namespace Collective;

/**
 * Gets the newest state of the program from where this one has come, and puts it in place. Returns what has changed, or null
 * if this is the newest already. The next page that somebody opens begins with it.
 *
 * Whoever has taken the program from somewhere else, such as a ZIP file, decides alone what comes next.
 *
 *     Version::update()  →  throws
 */
return function (): ?array {
    [$source, $state] = Fetch::origin(NF_APP_BASE);
    if ($source === '') { throw new Problem(t('This program was uploaded, so new versions have to be uploaded as well. Only a network that was set up with the file install.php alone can get them itself.')); }
    if (! Db::lock('update', 0)) { throw new Problem(t('The new version is just being fetched.')); }
    try {
        $newest = Fetch::newest($source);
        if ($newest === '') { throw new Problem(t('{place} does not answer at the moment. Please try again later.', ['place' => 'GitHub'])); }
        if ($newest === $state) { return null; }
        $before = Version::news();
        $what = Fetch::bring(NF_APP_BASE, $source);
        return $what + ['news' => array_values(array_diff(Version::news(), $before))];
    } catch (\RuntimeException $problem) {
        throw $problem instanceof Problem ? $problem : new Problem($problem->getMessage());
    } finally { Db::unlock('update'); }
};
